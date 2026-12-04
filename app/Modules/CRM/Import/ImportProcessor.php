<?php

declare(strict_types=1);

namespace App\Modules\CRM\Import;

use App\Core\Notifications\InAppNotification;
use App\Core\Notifications\NotificationCategory;
use App\Core\Notifications\Notifier;
use App\Core\Shared\BulkOperation;
use App\Models\User;
use App\Modules\CRM\Models\Import;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Exécute un import ligne par ligne. Le même parcours sert à l'analyse
 * à blanc (rien n'est écrit) et à l'import réel, pour que l'aperçu
 * annonce exactement ce qui sera fait.
 *
 * Une ligne en erreur n'interrompt jamais l'import : elle est rejetée et
 * recopiée dans un fichier « lignes rejetées » à corriger et réimporter.
 */
final class ImportProcessor
{
    /** Nombre d'erreurs détaillées conservées (le fichier les contient toutes). */
    public const MAX_LISTED_ERRORS = 200;

    public const MAX_ROWS = 10000;

    /** Messages de validation (rapport d'import lisible par l'utilisateur). */
    private const MESSAGES = [
        'required' => ':attribute : valeur obligatoire manquante.',
        'email' => ':attribute : « :input » n\'est pas une adresse email valide.',
        'url' => ':attribute : « :input » n\'est pas une adresse web valide.',
        'string' => ':attribute : texte attendu.',
        'integer' => ':attribute : nombre entier attendu.',
        'numeric' => ':attribute : nombre attendu.',
        'max.string' => ':attribute : :max caractères maximum.',
        'max.numeric' => ':attribute : :max au maximum.',
        'min.numeric' => ':attribute : :min au minimum.',
    ];

    /**
     * Analyse à blanc : bilan prévisionnel, sans rien enregistrer.
     *
     * @return array{total: int, created: int, updated: int, skipped: int, failed: int, errors: list<array{line: int, messages: list<string>}>, new_sources: list<string>, owners: array<int, int>}
     */
    public function preview(Import $import): array
    {
        return $this->process($import, true);
    }

    public function run(Import $import): void
    {
        $import->update([
            'status' => Import::STATUS_PROCESSING,
            'started_at' => now(),
            'processed_rows' => 0,
        ]);

        try {
            $report = BulkOperation::run(
                fn () => $this->process($import, false),
                (bool) ($import->options['with_automations'] ?? false),
            );

            $import->update([
                'status' => Import::STATUS_COMPLETED,
                'total_rows' => $report['total'],
                'processed_rows' => $report['total'],
                'created_count' => $report['created'],
                'updated_count' => $report['updated'],
                'skipped_count' => $report['skipped'],
                'failed_count' => $report['failed'],
                'errors' => $report['errors'],
                'finished_at' => now(),
            ]);

            $this->notify($import, $report['owners']);
        } catch (Throwable $e) {
            report($e);

            $import->update([
                'status' => Import::STATUS_FAILED,
                'failure' => 'Le traitement a été interrompu : '.mb_substr($e->getMessage(), 0, 500),
                'finished_at' => now(),
            ]);

            $this->notify($import, []);
        }
    }

    /**
     * @return array{total: int, created: int, updated: int, skipped: int, failed: int, errors: list<array{line: int, messages: list<string>}>, new_sources: list<string>, owners: array<int, int>}
     */
    private function process(Import $import, bool $dryRun): array
    {
        $importer = ImportRegistry::make($import->entity);
        $importer->boot($import->options ?? []);
        $strategy = $import->options['duplicates'] ?? Import::DUPLICATE_SKIP;
        $reader = CsvReader::open(Storage::path($import->path), $import->delimiter, $import->encoding);

        /** @var array<int, string> $mapping */
        $mapping = collect($import->mapping ?? [])->filter()->mapWithKeys(fn ($field, $index) => [(int) $index => (string) $field])->all();

        /** @var array{total: int, created: int, updated: int, skipped: int, failed: int, errors: list<array{line: int, messages: list<string>}>, new_sources: array<string, true>, owners: array<int, int>} $report */
        $report = ['total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => [], 'new_sources' => [], 'owners' => []];
        $rejected = $dryRun ? null : $this->openRejectedFile($import);
        $pseudoId = -1;
        $labels = [];

        foreach ($importer->fields() as $field) {
            $labels[$field->key] = $field->label;
        }

        foreach ($reader->rows() as $line => $row) {
            $report['total']++;

            if ($report['total'] > self::MAX_ROWS) {
                $report['total']--;

                break;
            }

            $values = [];

            foreach ($mapping as $index => $field) {
                $values[$field] = $row[$index] ?? '';
            }

            try {
                $attributes = $importer->normalize($values);
                $validator = Validator::make($attributes, $importer->rules(), self::MESSAGES, $labels);

                if ($validator->fails()) {
                    throw new RowError(array_values($validator->errors()->all()));
                }

                $keys = $importer->duplicateKeys($attributes);
                $existing = $strategy === Import::DUPLICATE_CREATE ? null : $importer->findDuplicate($keys);

                if ($existing !== null && $strategy === Import::DUPLICATE_SKIP) {
                    $report['skipped']++;
                } elseif ($existing !== null) {
                    if (! $dryRun && $existing > 0) {
                        $importer->persist($attributes, $existing);
                    }
                    $report['updated']++;
                } else {
                    $id = $dryRun ? $pseudoId-- : (int) $importer->persist($attributes, null)->getKey();
                    $importer->remember($keys, $id);
                    $report['created']++;

                    if (isset($attributes['owner_id'])) {
                        $report['owners'][$attributes['owner_id']] = ($report['owners'][$attributes['owner_id']] ?? 0) + 1;
                    }
                }

                if ($dryRun && is_string($attributes['lead_source'] ?? null)) {
                    $report['new_sources'][$attributes['lead_source']] = true;
                }
            } catch (RowError $e) {
                $this->reject($report, $rejected, $line, $row, $e->messages);
            } catch (Throwable $e) {
                if ($dryRun) {
                    throw $e;
                }

                report($e);
                $this->reject($report, $rejected, $line, $row, ['Erreur inattendue à l\'enregistrement de la ligne.']);
            }

            if (! $dryRun && $report['total'] % 50 === 0) {
                $import->forceFill(['processed_rows' => $report['total']])->saveQuietly();
            }
        }

        if ($rejected !== null) {
            fclose($rejected);

            if ($report['failed'] === 0) {
                Storage::delete((string) $import->errors_path);
                $import->errors_path = null;
            }
        }

        return [...$report, 'new_sources' => array_keys($report['new_sources'])];
    }

    /**
     * @param  array{total: int, created: int, updated: int, skipped: int, failed: int, errors: list<array{line: int, messages: list<string>}>, new_sources: array<string, true>, owners: array<int, int>}  $report
     * @param  resource|null  $rejected
     * @param  list<string>  $row
     * @param  list<string>  $messages
     */
    private function reject(array &$report, $rejected, int $line, array $row, array $messages): void
    {
        $report['failed']++;

        if (count($report['errors']) < self::MAX_LISTED_ERRORS) {
            $report['errors'][] = ['line' => $line, 'messages' => $messages];
        }

        if ($rejected !== null) {
            fputcsv($rejected, [...$row, (string) $line, implode(' ', $messages)], ';', '"', '');
        }
    }

    /** @return resource */
    private function openRejectedFile(Import $import)
    {
        $path = dirname($import->path)."/import-{$import->id}-lignes-rejetees.csv";
        Storage::put($path, '');
        $import->errors_path = $path;

        $handle = fopen(Storage::path($path), 'wb');

        if ($handle === false) {
            throw new \RuntimeException('Impossible de créer le fichier des lignes rejetées.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [...$import->headers, 'Ligne', 'Erreurs'], ';', '"', '');

        return $handle;
    }

    /**
     * Récapitulatif : à l'auteur de l'import (s'il n'est plus devant
     * l'écran — import en file d'attente) et aux responsables à qui des
     * fiches ont été attribuées.
     *
     * @param  array<int, int>  $owners  user id => nombre de fiches
     */
    private function notify(Import $import, array $owners): void
    {
        $importer = ImportRegistry::make($import->entity);
        $notifier = app(Notifier::class);
        $url = "/crm/imports/{$import->id}";

        if ($import->user !== null) {
            $ok = $import->status === Import::STATUS_COMPLETED;
            $notifier->send($import->user, new InAppNotification(
                NotificationCategory::Imports,
                $ok ? "Import terminé : {$import->original_name}" : "Échec de l'import : {$import->original_name}",
                $ok
                    ? "{$import->created_count} créé(s), {$import->updated_count} mis à jour, {$import->skipped_count} doublon(s) ignoré(s), {$import->failed_count} ligne(s) rejetée(s)."
                    : $import->failure,
                $url,
                $ok ? ($import->failed_count > 0 ? 'warning' : 'success') : 'danger',
                $import->tenant_id,
            ));
        }

        $label = mb_strtolower($importer->label());

        foreach ($owners as $userId => $count) {
            if ($userId === $import->user_id) {
                continue;
            }

            $notifier->send(User::query()->find($userId), new InAppNotification(
                NotificationCategory::Assignments,
                "{$count} {$label} importé(s) vous ont été attribué(s)",
                "Import « {$import->original_name} »",
                $importer->listUrl(),
                'info',
                $import->tenant_id,
                $import->user?->name,
            ));
        }
    }
}
