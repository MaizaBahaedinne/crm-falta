<?php

declare(strict_types=1);

namespace App\Modules\CRM\Http\Controllers;

use App\Core\Tenancy\Rules\TenantMember;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\CRM\Import\CsvReader;
use App\Modules\CRM\Import\Importers\Importer;
use App\Modules\CRM\Import\ImportField;
use App\Modules\CRM\Import\ImportProcessor;
use App\Modules\CRM\Import\ImportRegistry;
use App\Modules\CRM\Jobs\RunImportJob;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Import;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Import CSV de clients et de prospects, en assistant :
 * 1. envoi du fichier (encodage et séparateur détectés) ;
 * 2. correspondance des colonnes (proposée automatiquement) et options ;
 * 3. analyse à blanc : bilan prévisionnel et erreurs ligne par ligne ;
 * 4. import (immédiat jusqu'à SYNC_LIMIT lignes, sinon en file d'attente)
 *    et téléchargement des lignes rejetées.
 */
class ImportsController
{
    /** Au-delà, l'import part en file d'attente (traitée chaque minute). */
    public const SYNC_LIMIT = 500;

    public function index(Request $request): Response
    {
        $user = $this->user($request);
        $entities = ImportRegistry::availableFor($user);
        abort_if($entities === [], 403);

        $imports = Import::query()
            ->with('user:id,name')
            ->whereIn('entity', array_column($entities, 'value'))
            ->latest()
            ->paginate(15)
            ->through(fn (Import $import) => [
                'id' => $import->id,
                'entity' => $import->entity,
                'entity_label' => ImportRegistry::make($import->entity)->label(),
                'status' => $import->status,
                'original_name' => $import->original_name,
                'total_rows' => $import->total_rows,
                'created_count' => $import->created_count,
                'updated_count' => $import->updated_count,
                'skipped_count' => $import->skipped_count,
                'failed_count' => $import->failed_count,
                'user' => $import->user?->name,
                'created_at' => $import->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('crm/imports/Index', [
            'imports' => $imports,
            'entities' => $entities,
            'entity' => in_array($request->query('entity'), array_column($entities, 'value'), true) ? $request->query('entity') : null,
            'maxRows' => ImportProcessor::MAX_ROWS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $validated = $request->validate([
            'entity' => ['required', Rule::in(array_column(ImportRegistry::availableFor($user), 'value'))],
            'file' => ['required', 'file', 'max:10240', 'extensions:csv,txt,tsv'],
        ], [
            'file.extensions' => 'Le fichier doit être au format CSV (dans Excel : Fichier › Enregistrer sous › CSV).',
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
        ]);

        $importer = ImportRegistry::make($validated['entity']);
        $tenantId = app(TenantContext::class)->id();
        $path = $request->file('file')->store("imports/{$tenantId}");

        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'Le fichier n\'a pas pu être enregistré.']);
        }

        try {
            $reader = CsvReader::open(Storage::path($path));
            $headers = $reader->headers();
            $total = $reader->count();
        } catch (Throwable) {
            Storage::delete($path);

            throw ValidationException::withMessages(['file' => 'Ce fichier n\'est pas un CSV lisible.']);
        }

        $error = match (true) {
            count($headers) < 1 => 'Le fichier est vide.',
            $total === 0 => 'Le fichier ne contient aucune ligne de données sous l\'en-tête.',
            $total > ImportProcessor::MAX_ROWS => 'Le fichier contient '.$total.' lignes : la limite est de '.ImportProcessor::MAX_ROWS.' par import. Découpez-le en plusieurs fichiers.',
            default => null,
        };

        if ($error !== null) {
            Storage::delete($path);

            throw ValidationException::withMessages(['file' => $error]);
        }

        $mapping = $importer->guessMapping($headers);

        $import = Import::query()->create([
            'user_id' => $user->id,
            'entity' => $importer->entity(),
            'status' => Import::STATUS_DRAFT,
            'original_name' => mb_substr($request->file('file')->getClientOriginalName(), 0, 255),
            'path' => $path,
            'delimiter' => $reader->delimiter,
            'encoding' => $reader->encoding,
            'headers' => $headers,
            'mapping' => array_map(fn (int $i) => $mapping[$i] ?? null, array_keys($headers)),
            'options' => $this->defaultOptions($importer),
            'total_rows' => $total,
        ]);

        return redirect()->route('crm.imports.show', $import);
    }

    public function show(Request $request, Import $import): Response
    {
        $importer = $this->authorizeImport($request, $import);
        $user = $this->user($request);

        return Inertia::render('crm/imports/Show', [
            'record' => [
                'id' => $import->id,
                'entity' => $import->entity,
                'status' => $import->status,
                'original_name' => $import->original_name,
                'delimiter' => $import->delimiter === "\t" ? 'tabulation' : $import->delimiter,
                'encoding' => $import->encoding,
                'headers' => $import->headers,
                'mapping' => $import->mapping ?? [],
                'options' => $import->options ?? $this->defaultOptions($importer),
                'preview' => $import->preview,
                'total_rows' => $import->total_rows,
                'processed_rows' => $import->processed_rows,
                'created_count' => $import->created_count,
                'updated_count' => $import->updated_count,
                'skipped_count' => $import->skipped_count,
                'failed_count' => $import->failed_count,
                'errors' => $import->errors ?? [],
                'failure' => $import->failure,
                'has_rejected_file' => $import->errors_path !== null,
                'user' => $import->user?->name,
                'created_at' => $import->created_at?->format('d/m/Y H:i'),
                'finished_at' => $import->finished_at?->format('d/m/Y H:i'),
            ],
            'entity' => [
                'label' => $importer->label(),
                'noun' => $importer->noun(),
                'list_url' => $importer->listUrl(),
            ],
            'fields' => array_map(fn (ImportField $f) => $f->toArray(), $importer->fields()),
            'sample' => $import->isDraft() ? $this->sample($import) : [],
            'members' => $import->isDraft() ? $this->members() : [],
            'statuses' => $this->statusOptions($importer),
            'can' => [
                'update' => $user->can($importer->updatePermission()),
            ],
            'syncLimit' => self::SYNC_LIMIT,
        ]);
    }

    /** Enregistre la correspondance et les options, puis analyse à blanc. */
    public function analyse(Request $request, Import $import, ImportProcessor $processor): RedirectResponse
    {
        $importer = $this->authorizeImport($request, $import);
        abort_unless($import->isDraft(), 409, 'Cet import a déjà été lancé.');

        $keys = array_map(fn (ImportField $f) => $f->key, $importer->fields());
        $validated = $request->validate([
            'mapping' => ['required', 'array', 'size:'.count($import->headers)],
            'mapping.*' => ['nullable', 'string', Rule::in($keys)],
            'options' => ['required', 'array'],
            'options.duplicates' => ['required', Rule::in([Import::DUPLICATE_SKIP, Import::DUPLICATE_UPDATE, Import::DUPLICATE_CREATE])],
            'options.default_owner_id' => ['nullable', 'integer', new TenantMember],
            'options.with_automations' => ['boolean'],
            ...collect($importer->optionRules())->mapWithKeys(fn ($rules, $key) => ["options.{$key}" => $rules])->all(),
        ]);

        /** @var list<string|null> $mapping */
        $mapping = array_values($validated['mapping']);
        $mapped = array_values(array_filter($mapping));

        if (count($mapped) !== count(array_unique($mapped))) {
            throw ValidationException::withMessages(['mapping' => 'Un même champ est associé à plusieurs colonnes.']);
        }

        foreach ($importer->fields() as $field) {
            if ($field->required && ! in_array($field->key, $mapped, true)) {
                throw ValidationException::withMessages(['mapping' => "Associez une colonne au champ obligatoire « {$field->label} »."]);
            }
        }

        if ($validated['options']['duplicates'] === Import::DUPLICATE_UPDATE && ! $this->user($request)->can($importer->updatePermission())) {
            throw ValidationException::withMessages(['options.duplicates' => 'Vous n\'avez pas le droit de modifier les fiches existantes.']);
        }

        $import->forceFill(['mapping' => $mapping, 'options' => $validated['options']])->save();
        $import->forceFill(['preview' => $processor->preview($import)])->save();

        return back();
    }

    public function run(Request $request, Import $import): RedirectResponse
    {
        $this->authorizeImport($request, $import);
        abort_unless($import->isDraft(), 409, 'Cet import a déjà été lancé.');

        $preview = $import->preview;

        if ($preview === null) {
            throw ValidationException::withMessages(['import' => 'Analysez le fichier avant de lancer l\'import.']);
        }

        if (($preview['created'] ?? 0) + ($preview['updated'] ?? 0) === 0) {
            throw ValidationException::withMessages(['import' => 'Aucune ligne à importer : corrigez le fichier ou la correspondance des colonnes.']);
        }

        $import->update(['status' => Import::STATUS_QUEUED, 'user_id' => $this->user($request)->id]);

        if ($import->total_rows <= self::SYNC_LIMIT) {
            RunImportJob::dispatchSync($import->id);
            $import->refresh();

            return redirect()->route('crm.imports.show', $import)->with(
                $import->status === Import::STATUS_COMPLETED ? 'success' : 'error',
                $import->status === Import::STATUS_COMPLETED ? 'Import terminé.' : 'L\'import a échoué.',
            );
        }

        RunImportJob::dispatch($import->id);

        return redirect()->route('crm.imports.show', $import)
            ->with('success', 'Import lancé : vous serez notifié à la fin du traitement.');
    }

    public function rejected(Request $request, Import $import): BinaryFileResponse
    {
        $this->authorizeImport($request, $import);
        abort_if($import->errors_path === null || ! Storage::exists($import->errors_path), 404);

        $name = pathinfo($import->original_name, PATHINFO_FILENAME).'-lignes-rejetees.csv';

        return response()->download(Storage::path($import->errors_path), $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Request $request, Import $import): RedirectResponse
    {
        $this->authorizeImport($request, $import);
        abort_if($import->isRunning(), 409, 'Import en cours de traitement.');

        Storage::delete(array_filter([$import->path, $import->errors_path]));
        $import->delete();

        return redirect()->route('crm.imports.index')->with('success', 'Import supprimé (les fiches importées sont conservées).');
    }

    /** Modèle de fichier prêt à remplir (en-têtes reconnus + ligne d'exemple). */
    public function template(Request $request, string $entity): StreamedResponse
    {
        $importer = ImportRegistry::make($entity);
        abort_unless($this->user($request)->can($importer->createPermission()), 403);

        $fields = $importer->fields();
        $example = $importer->example();

        return response()->streamDownload(function () use ($fields, $example): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(fn (ImportField $f) => $f->label, $fields), ';', '"', '');
            fputcsv($out, array_map(fn (ImportField $f) => $example[$f->key] ?? '', $fields), ';', '"', '');
            fclose($out);
        }, "modele-import-{$importer->entity()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function authorizeImport(Request $request, Import $import): Importer
    {
        $importer = ImportRegistry::make($import->entity);
        abort_unless($this->user($request)->can($importer->createPermission()), 403);

        return $importer;
    }

    /** @return array<string, mixed> */
    private function defaultOptions(Importer $importer): array
    {
        $options = [
            'duplicates' => Import::DUPLICATE_SKIP,
            'default_owner_id' => null,
            'with_automations' => false,
            'default_status' => $importer->entity() === 'clients' ? 'active' : 'new',
        ];

        if ($importer->entity() === 'clients') {
            $options['default_type'] = Client::TYPE_COMPANY;
        }

        return $options;
    }

    /** @return list<list<string>> */
    private function sample(Import $import): array
    {
        try {
            return CsvReader::open(Storage::path($import->path), $import->delimiter, $import->encoding)->sample(3);
        } catch (Throwable) {
            return [];
        }
    }

    /** @return list<array{id: int, name: string}> */
    private function members(): array
    {
        return array_values(app(TenantContext::class)->tenant()->users()->orderBy('name')
            ->get(['users.id', 'users.name'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])
            ->all());
    }

    /** @return list<array{value: string, label: string}> */
    private function statusOptions(Importer $importer): array
    {
        return $importer->entity() === 'clients'
            ? [['value' => 'active', 'label' => 'Actif'], ['value' => 'inactive', 'label' => 'Inactif'], ['value' => 'archived', 'label' => 'Archivé']]
            : [['value' => 'new', 'label' => 'Nouveau'], ['value' => 'contacted', 'label' => 'Contacté'], ['value' => 'qualified', 'label' => 'Qualifié']];
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
