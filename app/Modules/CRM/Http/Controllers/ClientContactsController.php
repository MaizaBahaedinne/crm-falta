<?php

declare(strict_types=1);

namespace App\Modules\CRM\Http\Controllers;

use App\Modules\CRM\Http\Requests\StoreClientContactRequest;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\ClientContact;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClientContactsController
{
    use AuthorizesRequests;

    public function store(StoreClientContactRequest $request, Client $client): RedirectResponse
    {
        $client->contacts()->create($request->validated());

        return back()->with('success', 'Contact ajouté.');
    }

    public function update(StoreClientContactRequest $request, Client $client, ClientContact $contact): RedirectResponse
    {
        abort_unless($contact->client_id === $client->id, 404);

        $contact->update($request->validated());

        return back()->with('success', 'Contact mis à jour.');
    }

    public function destroy(Request $request, Client $client, ClientContact $contact): RedirectResponse
    {
        $this->authorize('update', $client);
        abort_unless($contact->client_id === $client->id, 404);

        $contact->delete();

        return back()->with('success', 'Contact supprimé.');
    }
}
