<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantService;
use App\Models\User;
use App\Modules\Automation\Models\AutomationRule;
use App\Modules\Automation\Models\AutomationRun;
use App\Modules\CRM\Import\Values;
use App\Modules\CRM\Jobs\RunImportJob;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Import;
use App\Modules\CRM\Models\Lead;
use App\Modules\CRM\Models\LeadSource;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake());

/**
 * @param  list<list<string>>  $rows
 */
function csvUpload(array $rows, string $name = 'import.csv', string $delimiter = ';', bool $windows1252 = false): UploadedFile
{
    $content = implode("\r\n", array_map(
        fn (array $row) => implode($delimiter, array_map(fn ($v) => str_contains($v, $delimiter) ? '"'.$v.'"' : $v, $row)),
        $rows,
    ))."\r\n";

    if ($windows1252) {
        $content = mb_convert_encoding($content, 'Windows-1252', 'UTF-8');
    }

    return UploadedFile::fake()->createWithContent($name, $content);
}

/** Envoie le fichier et renvoie l'import brouillon créé. */
function uploadImport(string $entity, UploadedFile $file): Import
{
    test()->post('/crm/imports', ['entity' => $entity, 'file' => $file])->assertRedirect();

    return Import::query()->latest('id')->firstOrFail();
}

/**
 * @param  array<string, mixed>  $options
 */
function analyse(Import $import, array $options = [], ?array $mapping = null): Import
{
    test()->put("/crm/imports/{$import->id}", [
        'mapping' => $mapping ?? $import->mapping,
        'options' => [...$import->options, ...$options],
    ])->assertSessionHasNoErrors();

    return $import->refresh();
}

it('importe des clients depuis un CSV Excel (Windows-1252, point-virgule) avec analyse à blanc', function () {
    [$owner, $tenant] = actingAsTenantOwner();
    $sales = tenantMemberWithRole($tenant, 'Commercial');
    Client::factory()->create(['email' => 'deja@client.tn', 'name' => 'Client existant']);

    $file = csvUpload([
        ['Raison sociale', 'Type', 'Matricule fiscal', 'E-mail', 'Tél', 'Ville', 'Commercial', 'Origine', 'Contact', 'Fonction'],
        ['Société Générale Événements', 'Entreprise', '1234567/A', 'contact@sge.tn', '71 000 000', 'Tunis', $sales->email, 'Salon', 'Amel Ben Salah', 'Directrice'],
        ['Hôtel Médina', 'Société', '', 'reservation@medina.tn', '', 'Sousse', '', '', '', ''],
        ['Doublon existant', 'Entreprise', '', 'DEJA@client.tn', '', '', '', '', '', ''],
        ['Email invalide', 'Particulier', '', 'pas-un-email', '', '', '', '', '', ''],
        ['Commercial inconnu', 'Entreprise', '', '', '', '', 'inconnu@nulle-part.tn', '', '', ''],
        ['Type bizarre', 'Coopérative', '', '', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '', '', '', ''],
    ], windows1252: true);

    $import = uploadImport('clients', $file);

    expect($import->status)->toBe(Import::STATUS_DRAFT)
        ->and($import->encoding)->toBe('Windows-1252')
        ->and($import->delimiter)->toBe(';')
        ->and($import->total_rows)->toBe(6) // la ligne vide est ignorée
        ->and($import->headers[0])->toBe('Raison sociale')
        ->and($import->mapping)->toBe(['name', 'type', 'tax_id', 'email', 'phone', 'city', 'owner', 'source', 'contact_name', 'contact_role']);

    $this->get("/crm/imports/{$import->id}")->assertInertia(fn ($page) => $page
        ->component('crm/imports/Show')
        ->where('sample.0.0', 'Société Générale Événements')
        ->has('fields', 19));

    $import = analyse($import, ['default_owner_id' => $owner->id]);

    expect($import->preview)->toMatchArray([
        'total' => 6, 'created' => 2, 'updated' => 0, 'skipped' => 1, 'failed' => 3, 'new_sources' => ['Salon'],
    ])->and(collect($import->preview['errors'])->pluck('line')->all())->toBe([5, 6, 7])
        ->and(Client::query()->count())->toBe(1) // analyse à blanc : rien d'écrit
        ->and(LeadSource::query()->where('name', 'Salon')->exists())->toBeFalse();

    $this->post("/crm/imports/{$import->id}/run")->assertSessionHas('success');
    $import->refresh();

    expect($import->status)->toBe(Import::STATUS_COMPLETED)
        ->and([$import->created_count, $import->skipped_count, $import->failed_count])->toBe([2, 1, 3]);

    $sge = Client::query()->where('email', 'contact@sge.tn')->firstOrFail();
    expect($sge->owner_id)->toBe($sales->id)
        ->and($sge->type)->toBe('company')
        ->and($sge->status)->toBe('active')
        ->and($sge->leadSource?->name)->toBe('Salon')
        ->and($sge->contacts()->first()?->only(['name', 'role', 'is_primary']))->toBe(['name' => 'Amel Ben Salah', 'role' => 'Directrice', 'is_primary' => true])
        ->and(Client::query()->where('name', 'Hôtel Médina')->value('owner_id'))->toBe($owner->id);

    // Lignes rejetées : fichier à corriger et réimporter.
    $download = $this->get("/crm/imports/{$import->id}/rejected")->assertOk();
    $content = file_get_contents($download->baseResponse->getFile()->getPathname());
    expect($content)->toContain('Email invalide')
        ->and($content)->toContain('inconnu@nulle-part.tn')
        ->and($content)->toContain('Coopérative');

    // Pas de notification par fiche : un récapitulatif au commercial attributaire.
    $titles = DatabaseNotification::query()->where('notifiable_id', $sales->id)->pluck('data')->pluck('title')->all();
    expect($titles)->toBe(['1 clients importé(s) vous ont été attribué(s)']);
});

it('met à jour les prospects existants et convertit dates, budgets et statuts', function () {
    actingAsTenantOwner();
    $existing = Lead::factory()->create(['email' => 'karim@atlas.tn', 'phone' => '98 000 000', 'city' => 'Tunis', 'participants' => 10]);

    $file = csvUpload([
        ['Nom', 'Email', 'Téléphone', 'Date souhaitée', 'Budget', 'Participants', 'Statut', 'Ville'],
        ['Karim Trabelsi', '', '+216 98 000 000', '15/03/2027', '45 000,500', '120', 'Qualifié', ''],
        ['Nadia', 'nadia@exemple.tn', '', '2027-06-01', '1.250,75', '', '', 'Djerba'],
        ['Nadia bis', 'NADIA@exemple.tn', '', '', '', '', 'Contacté', ''],
        ['Converti', 'conv@exemple.tn', '', '', '', '', 'Converti', ''],
        ['Date fausse', '', '', '31/02/2027', '', '', '', ''],
    ], name: 'prospects.csv');

    $import = analyse(uploadImport('leads', $file), ['duplicates' => 'update']);

    expect($import->preview)->toMatchArray(['created' => 1, 'updated' => 2, 'failed' => 2]);

    $this->post("/crm/imports/{$import->id}/run")->assertSessionHas('success');

    $existing->refresh();
    expect($existing->desired_date?->toDateString())->toBe('2027-03-15')
        ->and($existing->budget_estimate)->toBe('45000.500')
        ->and($existing->participants)->toBe(120)
        ->and($existing->status)->toBe('qualified')
        ->and($existing->city)->toBe('Tunis'); // cellule vide : champ conservé

    $nadia = Lead::query()->where('email', 'nadia@exemple.tn')->firstOrFail();
    expect($nadia->name)->toBe('Nadia bis') // doublon interne au fichier : mis à jour
        ->and($nadia->status)->toBe('contacted')
        ->and($nadia->budget_estimate)->toBe('1250.750')
        ->and(Lead::query()->count())->toBe(2);
});

it('n\'exécute les automatisations que si l\'utilisateur le demande', function () {
    actingAsTenantOwner();
    AutomationRule::query()->create([
        'name' => 'Bienvenue', 'trigger' => 'lead.created',
        'action' => ['type' => 'task', 'params' => ['title' => 'Rappeler {{label}}', 'due_in_days' => 1]],
    ]);

    $rows = [['Nom', 'Email'], ['Ali', 'ali@exemple.tn']];

    $import = analyse(uploadImport('leads', csvUpload($rows)));
    $this->post("/crm/imports/{$import->id}/run");
    expect(AutomationRun::query()->count())->toBe(0);

    $import = analyse(uploadImport('leads', csvUpload([['Nom', 'Email'], ['Sami', 'sami@exemple.tn']])), ['with_automations' => true]);
    $this->post("/crm/imports/{$import->id}/run");
    expect(AutomationRun::query()->count())->toBe(1);
});

it('réimporte tel quel le fichier exporté des clients', function () {
    actingAsTenantOwner();
    Client::factory()->count(3)->create();

    $export = $this->get('/crm/clients/export');
    $csv = $export->streamedContent();
    Client::query()->get()->each->forceDelete();

    $import = uploadImport('clients', UploadedFile::fake()->createWithContent('clients.csv', $csv));
    expect(array_filter($import->mapping))->toHaveCount(11);

    $import = analyse($import);
    expect($import->preview['created'])->toBe(3)->and($import->preview['failed'])->toBe(0);
});

it('vérifie la correspondance des colonnes et le fichier envoyé', function () {
    actingAsTenantOwner();

    $this->post('/crm/imports', ['entity' => 'clients', 'file' => UploadedFile::fake()->create('base.xlsx', 10)])
        ->assertSessionHasErrors('file');
    $this->post('/crm/imports', ['entity' => 'clients', 'file' => csvUpload([['Nom', 'Email']])])
        ->assertSessionHasErrors('file'); // aucune ligne de données

    $import = uploadImport('clients', csvUpload([['Société', 'Mail'], ['A', 'a@a.tn']]));

    $this->put("/crm/imports/{$import->id}", ['mapping' => [null, 'email'], 'options' => $import->options])
        ->assertSessionHasErrors('mapping'); // nom obligatoire
    $this->put("/crm/imports/{$import->id}", ['mapping' => ['name', 'name'], 'options' => $import->options])
        ->assertSessionHasErrors('mapping'); // même champ deux fois
    $this->post("/crm/imports/{$import->id}/run")->assertSessionHasErrors('import'); // pas encore analysé
});

it('place les gros fichiers en file d\'attente', function () {
    Queue::fake();
    actingAsTenantOwner();

    $rows = [['Nom', 'Email']];
    foreach (range(1, 501) as $i) {
        $rows[] = ["Client {$i}", "client{$i}@exemple.tn"];
    }

    $import = analyse(uploadImport('clients', csvUpload($rows)));
    $this->post("/crm/imports/{$import->id}/run")->assertSessionHas('success');

    Queue::assertPushed(RunImportJob::class, fn (RunImportJob $job) => $job->importId === $import->id);
    expect($import->refresh()->status)->toBe(Import::STATUS_QUEUED);

    // Le job notifie l'auteur à la fin (il n'est plus devant l'écran).
    auth()->logout();
    (new RunImportJob($import->id))->handle();
    expect($import->refresh()->created_count)->toBe(501)
        ->and(DatabaseNotification::query()->where('notifiable_id', $import->user_id)->value('data')['title'])->toContain('Import terminé');
});

it('réserve l\'import aux droits de création et isole les agences', function () {
    [$owner, $tenant] = actingAsTenantOwner();
    $import = uploadImport('clients', csvUpload([['Nom'], ['A']]));

    $collab = tenantMemberWithRole($tenant, 'Collaborateur');
    $this->actingAs($collab)->get('/crm/imports')->assertForbidden();
    $this->actingAs($collab)->get("/crm/imports/{$import->id}")->assertForbidden();
    $this->actingAs($collab)->get('/crm/imports/template/clients')->assertForbidden();

    $other = User::factory()->create();
    app(TenantService::class)->createTenant('Autre agence', $other);
    $this->actingAs($other)->get("/crm/imports/{$import->id}")->assertNotFound();

    $this->actingAs($owner)->get('/crm/imports/template/leads')->assertOk()->assertDownload('modele-import-leads.csv');
});

it('convertit les formats français', function (string $raw, string $expected) {
    expect(Values::decimal($raw, 'Budget'))->toBe($expected);
})->with([
    ['12 500,000', '12500.000'],
    ['12.500,5', '12500.5'],
    ['12,500.50', '12500.50'],
    ['3000 DT', '3000'],
]);
