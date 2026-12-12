<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\StoreEnquiryRequest;
use App\Http\Requests\UpdateEnquiryRequest;
use App\Models\Client;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $enquiries = $this->filteredQuery($request)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.enquiries.index', [
            'enquiries' => $enquiries,
            'statuses' => Enquiry::STATUS_LABELS,
            'priorities' => Enquiry::PRIORITIES,
            'frameworkOptions' => Enquiry::frameworkOptions(),
            'serviceOptions' => Enquiry::serviceOptions(),
            'companySizeOptions' => Enquiry::COMPANY_SIZE_OPTIONS,
            'complianceStateOptions' => Enquiry::COMPLIANCE_STATE_OPTIONS,
            'needDriverOptions' => Enquiry::NEED_DRIVER_OPTIONS,
            'sourceOptions' => Enquiry::SOURCE_FILTERS,
            'filters' => $request->only(['search', 'framework', 'service', 'company_size', 'current_compliance_state', 'need_driver', 'source', 'status', 'priority']),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $enquiries = $this->filteredQuery($request)->latest();

        return response()->streamDownload(function () use ($enquiries): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Reference',
                'Name',
                'Email',
                'Phone',
                'Company',
                'Framework',
                'Service',
                'Company Size',
                'Compliance State',
                'Need Driver',
                'Status',
                'Priority',
                'Source',
                'Source Page',
                'Tags',
                'Next Action',
                'Last Contact',
                'Created At',
            ]);

            $enquiries->chunk(100, function ($rows) use ($handle): void {
                foreach ($rows as $enquiry) {
                    fputcsv($handle, [
                        $enquiry->reference,
                        $enquiry->name,
                        $enquiry->email,
                        $enquiry->phone,
                        $enquiry->company,
                        $enquiry->framework,
                        $enquiry->service,
                        $enquiry->companySizeLabel(),
                        $enquiry->complianceStateLabel(),
                        $enquiry->needDriverLabel(),
                        $enquiry->statusLabel(),
                        ucfirst($enquiry->priority),
                        $enquiry->source,
                        $enquiry->source_page,
                        implode(', ', $enquiry->tags ?? []),
                        optional($enquiry->next_action_at)->toDateString(),
                        optional($enquiry->last_contact_at)->toDateString(),
                        optional($enquiry->created_at)->toDateTimeString(),
                    ]);
                }
            });

            fclose($handle);
        }, 'requests.csv', ['Content-Type' => 'text/csv']);
    }

    public function create(): View
    {
        return view('admin.enquiries.create', [
            'statuses' => Enquiry::STATUS_LABELS,
            'priorities' => Enquiry::PRIORITIES,
            'frameworkOptions' => Enquiry::frameworkOptions(),
            'serviceOptions' => Enquiry::serviceOptions(),
            'companySizeOptions' => Enquiry::COMPANY_SIZE_OPTIONS,
            'complianceStateOptions' => Enquiry::COMPLIANCE_STATE_OPTIONS,
            'needDriverOptions' => Enquiry::NEED_DRIVER_OPTIONS,
            'sourceOptions' => Enquiry::SOURCE_FILTERS,
        ]);
    }

    public function store(StoreEnquiryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $enquiry = Enquiry::create([
            ...$validated,
            'source' => $validated['source'] ?: 'Manual',
            'status' => $validated['status'] ?: 'new',
            'tags' => $this->splitList($validated['tags'] ?? ''),
        ]);

        $enquiry->activities()->create([
            'type' => 'created',
            'body' => 'Request added manually in the portal.',
            'author' => auth()->user()->name,
        ]);

        return redirect()->route('admin.requests.show', $enquiry)->with('success', 'Request created.');
    }

    public function show(Enquiry $enquiry): View
    {
        $enquiry->load(['client', 'activities']);

        return view('admin.enquiries.show', [
            'enquiry' => $enquiry,
            'clients' => Client::orderBy('company')->get(['id', 'company', 'reference']),
            'statuses' => Enquiry::STATUS_LABELS,
            'priorities' => Enquiry::PRIORITIES,
            'frameworkOptions' => Enquiry::frameworkOptions([$enquiry->framework]),
            'serviceOptions' => Enquiry::serviceOptions([$enquiry->service]),
            'companySizeOptions' => Enquiry::COMPANY_SIZE_OPTIONS,
            'complianceStateOptions' => Enquiry::COMPLIANCE_STATE_OPTIONS,
            'needDriverOptions' => Enquiry::NEED_DRIVER_OPTIONS,
            'sourceOptions' => Enquiry::SOURCE_FILTERS,
        ]);
    }

    public function edit(Enquiry $enquiry): RedirectResponse
    {
        return redirect()->route('admin.requests.show', $enquiry);
    }

    public function update(UpdateEnquiryRequest $request, Enquiry $enquiry): RedirectResponse
    {
        $validated = $request->validated();
        $previousStatus = $enquiry->status;

        $enquiry->update([
            ...$validated,
            'client_id' => $validated['client_id'] ?: null,
            'tags' => $this->splitList($validated['tags'] ?? ''),
        ]);

        if ($validated['status'] !== $previousStatus) {
            $enquiry->activities()->create([
                'type' => 'status_changed',
                'body' => "Status changed from {$previousStatus} to {$validated['status']}.",
                'author' => auth()->user()->name,
            ]);
        }

        return redirect()->route('admin.requests.show', $enquiry)->with('success', 'Request updated.');
    }

    public function activity(StoreActivityRequest $request, Enquiry $enquiry): RedirectResponse
    {
        $validated = $request->validated();

        $enquiry->activities()->create([
            ...$validated,
            'author' => auth()->user()->name,
        ]);

        if (in_array($validated['type'], ['email', 'call'], true)) {
            $enquiry->forceFill(['last_contact_at' => now()])->save();
        }

        return redirect()->route('admin.requests.show', $enquiry)->with('success', 'Activity added.');
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();

        return redirect()->route('admin.requests.index')->with('success', 'Request deleted.');
    }

    public function convert(Enquiry $enquiry): RedirectResponse
    {
        $client = Client::query()
            ->where('email', $enquiry->email)
            ->orWhere('company', $enquiry->company)
            ->first();

        if (! $client) {
            $client = Client::create([
                'company' => $enquiry->company ?: $enquiry->name,
                'contact_name' => $enquiry->name,
                'email' => $enquiry->email,
                'phone' => $enquiry->phone,
                'industry' => 'Not specified',
                'location' => 'Not specified',
                'status' => 'active',
                'owner' => $enquiry->assignee ?: auth()->user()->name,
                'source' => $enquiry->source,
                'standards' => array_filter([$enquiry->framework]),
                'tags' => $enquiry->tags ?? [],
                'notes' => "Converted from {$enquiry->reference}.",
                'last_contact_at' => $enquiry->last_contact_at,
            ]);

            $client->contacts()->create([
                'name' => $client->contact_name,
                'email' => $client->email,
                'phone' => $client->phone,
                'is_primary' => true,
            ]);
        }

        $enquiry->update([
            'client_id' => $client->id,
            'status' => 'onboarding',
        ]);

        $enquiry->activities()->create([
            'type' => 'assignment',
            'body' => "Linked to client {$client->reference}.",
            'author' => auth()->user()->name,
        ]);

        return redirect()->route('admin.clients.show', $client)->with('success', 'Request converted to a client.');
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
        return Enquiry::query()
            ->with('client')
            ->search($request->string('search')->toString())
            ->when($request->filled('framework'), fn ($query) => $query->where('framework', $request->framework))
            ->when($request->filled('service'), fn ($query) => $query->where('service', $request->service))
            ->when($request->filled('company_size'), fn ($query) => $query->where('company_size', $request->company_size))
            ->when($request->filled('current_compliance_state'), fn ($query) => $query->where('current_compliance_state', $request->current_compliance_state))
            ->when($request->filled('need_driver'), fn ($query) => $query->where('need_driver', $request->need_driver))
            ->when($request->filled('source'), fn ($query) => $query->where('source', $request->source))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('priority'), fn ($query) => $query->where('priority', $request->priority));
    }
}
