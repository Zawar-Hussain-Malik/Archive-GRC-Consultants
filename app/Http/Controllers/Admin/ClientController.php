<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $clients = Client::query()
            ->withCount('enquiries')
            ->search($request->string('search')->toString())
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.clients.index', [
            'clients' => $clients,
            'statuses' => Client::STATUS_LABELS,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function create(): View
    {
        return view('admin.clients.create', ['statuses' => Client::STATUS_LABELS]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client = Client::create($this->payload($request->validated()));

        $client->contacts()->create([
            'name' => $client->contact_name,
            'email' => $client->email,
            'phone' => $client->phone,
            'is_primary' => true,
        ]);

        return redirect()->route('admin.clients.show', $client)->with('success', 'Client record created.');
    }

    public function show(Client $client): View
    {
        $client->load(['contacts', 'enquiries.activities']);

        return view('admin.clients.show', [
            'client' => $client,
            'statuses' => Client::STATUS_LABELS,
        ]);
    }

    public function edit(Client $client): View
    {
        return view('admin.clients.edit', [
            'client' => $client,
            'statuses' => Client::STATUS_LABELS,
        ]);
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($this->payload($request->validated()));

        return redirect()->route('admin.clients.show', $client)->with('success', 'Client updated.');
    }

    private function payload(array $validated): array
    {
        return [
            ...$validated,
            'standards' => $this->splitList($validated['standards'] ?? ''),
            'tags' => $this->splitList($validated['tags'] ?? ''),
        ];
    }

    private function splitList(?string $value): array
    {
        return collect(preg_split('/[\r\n,]+/', (string) $value))
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }
}
