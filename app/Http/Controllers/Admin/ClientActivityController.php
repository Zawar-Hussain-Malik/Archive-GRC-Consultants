<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientActivityRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;

class ClientActivityController extends Controller
{
    public function store(StoreClientActivityRequest $request, Client $client): RedirectResponse
    {
        $validated = $request->validated();

        $client->activities()->create([
            'type' => 'note',
            'subject' => $validated['subject'],
            'body' => $validated['body'] ?? null,
            'author' => auth()->user()->name,
            'occurred_at' => $validated['occurred_at'] ?? now(),
        ]);

        return redirect(route('admin.clients.show', $client).'#activity')->with('success', 'Activity note added.');
    }
}
