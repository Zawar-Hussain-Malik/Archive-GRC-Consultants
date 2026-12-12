<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientContactRequest;
use App\Models\Client;
use App\Models\ClientContact;
use Illuminate\Http\RedirectResponse;

class ClientContactController extends Controller
{
    public function store(StoreClientContactRequest $request, Client $client): RedirectResponse
    {
        $payload = $request->validated();
        $makePrimary = (bool) ($payload['is_primary'] ?? false) || ! $client->contacts()->exists();
        $payload['is_primary'] = $makePrimary;

        if ($makePrimary) {
            $client->contacts()->update(['is_primary' => false]);
        }

        $contact = $client->contacts()->create($payload);
        $this->syncPrimaryContact($client, $contact);
        $this->recordActivity($client, 'contact_added', 'Contact added', $contact->name.' was added to the client profile.');

        return $this->backToContacts($client, 'Contact added.');
    }

    public function update(StoreClientContactRequest $request, Client $client, ClientContact $contact): RedirectResponse
    {
        $this->ensureContactBelongsToClient($client, $contact);

        $payload = $request->validated();
        $makePrimary = (bool) ($payload['is_primary'] ?? false);

        if ($makePrimary) {
            $client->contacts()->whereKeyNot($contact->id)->update(['is_primary' => false]);
        }

        $contact->update([...$payload, 'is_primary' => $makePrimary]);

        if (! $client->contacts()->where('is_primary', true)->exists()) {
            $contact->update(['is_primary' => true]);
        }

        if ($contact->is_primary) {
            $this->syncPrimaryContact($client, $contact);
        }

        $this->recordActivity($client, 'contact_updated', 'Contact updated', $contact->name.' was updated.');

        return $this->backToContacts($client, 'Contact updated.');
    }

    public function destroy(Client $client, ClientContact $contact): RedirectResponse
    {
        $this->ensureContactBelongsToClient($client, $contact);

        $wasPrimary = $contact->is_primary;
        $name = $contact->name;
        $contact->delete();

        if ($wasPrimary && ($replacement = $client->contacts()->oldest()->first())) {
            $replacement->update(['is_primary' => true]);
            $this->syncPrimaryContact($client, $replacement);
        }

        $this->recordActivity($client, 'contact_removed', 'Contact removed', $name.' was removed from the client profile.');

        return $this->backToContacts($client, 'Contact removed.');
    }

    private function ensureContactBelongsToClient(Client $client, ClientContact $contact): void
    {
        abort_unless($contact->client_id === $client->id, 404);
    }

    private function syncPrimaryContact(Client $client, ClientContact $contact): void
    {
        if (! $contact->is_primary) {
            return;
        }

        $client->update([
            'contact_name' => $contact->name,
            'email' => $contact->email ?: $client->email,
            'phone' => $contact->phone ?: $client->phone,
        ]);
    }

    private function recordActivity(Client $client, string $type, string $subject, string $body): void
    {
        $client->activities()->create([
            'type' => $type,
            'subject' => $subject,
            'body' => $body,
            'author' => auth()->user()->name,
            'occurred_at' => now(),
        ]);
    }

    private function backToContacts(Client $client, string $message): RedirectResponse
    {
        return redirect(route('admin.clients.show', $client).'#contacts')->with('success', $message);
    }
}
