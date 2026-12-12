<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\Engagement;
use App\Models\Enquiry;
use App\Services\EmailDeliveryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    public function __construct(private readonly EmailDeliveryService $deliveryService) {}

    public function index(Request $request): View
    {
        $clients = $this->filteredQuery($request)
            ->withCount([
                'enquiries',
                'engagements',
                'engagements as active_engagements_count' => fn (Builder $query) => $query->whereIn('status', ['not_started', 'in_progress', 'on_hold']),
            ])
            ->withAvg('engagements as engagement_progress_avg', 'progress_percentage')
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        $metrics = [
            'total' => Client::count(),
            'active' => Client::where('status', 'active')->count(),
            'activeEngagements' => Engagement::whereIn('status', ['not_started', 'in_progress', 'on_hold'])->count(),
            'reviewsDue' => Client::whereNotNull('next_review_at')->where('next_review_at', '<=', now()->addDays(14))->count(),
        ];

        $owners = Client::whereNotNull('owner')->where('owner', '!=', '')->distinct()->orderBy('owner')->pluck('owner');
        $standards = Client::pluck('standards')->flatten()->filter()->unique()->sort()->values();

        return view('admin.clients.index', [
            'clients' => $clients,
            'metrics' => $metrics,
            'statuses' => Client::STATUS_LABELS,
            'owners' => $owners,
            'standards' => $standards,
            'services' => Enquiry::serviceOptions(),
            'filters' => $request->only(['search', 'status', 'owner', 'standard', 'service', 'review', 'case_study_candidate']),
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
        return view('admin.clients.create', $this->formOptions());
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

        $client->activities()->create([
            'type' => 'client_created',
            'subject' => 'Client profile created',
            'body' => 'The client account was added to the operations portal.',
            'author' => auth()->user()->name,
            'occurred_at' => now(),
        ]);

        return redirect()->route('admin.clients.show', $client)->with('success', 'Client record created.');
    }

    public function show(Client $client): View
    {
        $client->load([
            'contacts' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('name'),
            'engagements',
            'enquiries' => fn ($query) => $query->latest(),
            'activities' => fn ($query) => $query->with('engagement')->limit(30),
            'clientUsers' => fn ($query) => $query->orderByDesc('is_active')->orderBy('name'),
            'accessEvents' => fn ($query) => $query->with('clientUser')->limit(30),
            'conversationThreads' => fn ($query) => $query->with('engagement')->limit(10),
        ]);

        $engagements = $client->engagements;
        $profileMetrics = [
            'activeServices' => $engagements->whereIn('status', ['not_started', 'in_progress', 'on_hold'])->count(),
            'completedServices' => $engagements->where('status', 'completed')->count(),
            'overallProgress' => (int) round($engagements->avg('progress_percentage') ?? 0),
            'openRequests' => $client->enquiries->whereNotIn('status', ['completed', 'closed'])->count(),
            'openConversations' => $client->conversationThreads->where('status', '!=', 'resolved')->count(),
        ];

        return view('admin.clients.show', [
            'client' => $client,
            'profileMetrics' => $profileMetrics,
            'statuses' => Client::STATUS_LABELS,
            'accountTiers' => Client::ACCOUNT_TIERS,
            'portalRoles' => ClientUser::ROLE_LABELS,
            'portalUrl' => route('portal.login'),
            'mailDeliveryConfigured' => $this->deliveryService->isConfiguredForDelivery(),
            'mailTransportLabel' => $this->deliveryService->transportLabel(),
        ]);
    }

    public function edit(Client $client): View
    {
        return view('admin.clients.edit', [
            'client' => $client,
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($this->payload($request->validated()));

        $primaryContact = $client->contacts()->where('is_primary', true)->first();

        if ($primaryContact) {
            $primaryContact->update([
                'name' => $client->contact_name,
                'email' => $client->email,
                'phone' => $client->phone,
            ]);
        }

        $client->activities()->create([
            'type' => 'profile_updated',
            'subject' => 'Client profile updated',
            'body' => 'Account details, ownership, standards or review information were updated.',
            'author' => auth()->user()->name,
            'occurred_at' => now(),
        ]);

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
            ->when($request->filled('owner'), fn ($query) => $query->where('owner', $request->owner))
            ->when($request->filled('standard'), fn ($query) => $query->where('standards', 'like', '%'.$request->standard.'%'))
            ->when($request->filled('service'), fn ($query) => $query->whereHas('engagements', fn ($engagements) => $engagements->where('service', $request->service)))
            ->when($request->review === 'overdue', fn ($query) => $query->whereNotNull('next_review_at')->where('next_review_at', '<', today()))
            ->when($request->review === 'upcoming', fn ($query) => $query->whereBetween('next_review_at', [today(), today()->addDays(30)]))
            ->when($request->review === 'unscheduled', fn ($query) => $query->whereNull('next_review_at'))
            ->when($request->boolean('case_study_candidate'), fn ($query) => $query->where('case_study_candidate', true));
    }

    private function formOptions(): array
    {
        return [
            'statuses' => Client::STATUS_LABELS,
            'accountTiers' => Client::ACCOUNT_TIERS,
            'companySizes' => Enquiry::COMPANY_SIZE_OPTIONS,
        ];
    }
}
