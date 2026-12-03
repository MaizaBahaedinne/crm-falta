<?php

declare(strict_types=1);

namespace App\Modules\CRM\Http\Controllers;

use App\Modules\CRM\Models\Client;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export CSV des clients (CDC §7.1) — flux natif, sans dépendance.
 * Le scope tenant global garantit que seuls les clients de l'agence
 * courante sont exportés.
 */
class ClientsExportController
{
    use AuthorizesRequests;

    public function __invoke(): StreamedResponse
    {
        $this->authorize('viewAny', Client::class);

        $filename = 'clients-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            // BOM UTF-8 pour Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nom', 'Type', 'Nom commercial', 'Matricule fiscal', 'Secteur',
                'Email', 'Téléphone', 'Adresse', 'Gouvernorat', 'Ville', 'Statut'], ';');

            Client::query()->orderBy('name')->chunk(500, function ($clients) use ($out): void {
                foreach ($clients as $client) {
                    fputcsv($out, [
                        $client->name, $client->type, $client->trade_name, $client->tax_id,
                        $client->sector, $client->email, $client->phone, $client->address,
                        $client->governorate, $client->city, $client->status,
                    ], ';');
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
