<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $clients = $this->filteredQuery($request)
            ->withCount('enquiries')
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.clients.index', [
            'clients' => $clients,
            'statuses' => Client::STATUS_LABELS,
            'filters' => $request->only(['search', 'status', 'case_study_candidate']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $clients = $this->filteredQuery($request)->latest('updated_at');

        return response()->streamDownload(function () use ($clients): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Reference',
                'Company',
                'Primary Contact',
                'Email',
                'Phone',
                'Website',
                'Industry',
                'Location',
                'Status',
                'Owner',
                'Source',
                'Case Study Candidate',
                'Standards',
                'Tags',
                'Last Contact',
                'Next Review',
                'Created At',
            ]);

            $clients->chunk(100, function ($rows) use ($handle): void {
                foreach ($rows as $client) {
                    fputcsv($handle, [
                        $client->reference,
                        $client->company,
                        $client->contact_name,
                        $client->email,
                        $client->phone,
                        $client->website,
                        $client->industry,
                        $client->location,
                        $client->statusLabel(),
                        $client->owner,
                        $client->source,
                        $client->case_study_candidate ? 'Yes' : 'No',
                        implode(', ', $client->standards ?? []),
                        implode(', ', $client->tags ?? []),
                        optional($client->last_contact_at)->toDateString(),
                        optional($client->next_review_at)->toDateString(),
                        optional($client->created_at)->toDateTimeString(),
                    ]);
                }
            });

            fclose($handle);
        }, 'clients.csv', ['Content-Type' => 'text/csv']);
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
        $client->load(['contacts', 'engagements', 'enquiries.activities']);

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

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();

        return redirect()->route('admin.clients.index')->with('success', 'Client deleted.');
    }

    private function payload(array $validated): array
    {
        return [
            ...$validated,
            'case_study_candidate' => (bool) ($validated['case_study_candidate'] ?? false),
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

    private function filteredQuery(Request $request): Builder
    {
        return Client::query()
            ->search($request->string('search')->toString())
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->boolean('case_study_candidate'), fn ($query) => $query->where('case_study_candidate', true));
    }
}
