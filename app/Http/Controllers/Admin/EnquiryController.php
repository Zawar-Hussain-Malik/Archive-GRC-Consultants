<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityRequest;
use App\Http\Requests\StoreEnquiryRequest;
use App\Http\Requests\UpdateEnquiryRequest;
use App\Models\Client;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $enquiries = Enquiry::query()
            ->with('client')
            ->search($request->string('search')->toString())
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('priority'), fn ($query) => $query->where('priority', $request->priority))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.enquiries.index', [
            'enquiries' => $enquiries,
            'statuses' => Enquiry::STATUS_LABELS,
            'priorities' => Enquiry::PRIORITIES,
            'filters' => $request->only(['search', 'status', 'priority']),
        ]);
    }

    public function create(): View
    {
        return view('admin.enquiries.create', [
            'statuses' => Enquiry::STATUS_LABELS,
            'priorities' => Enquiry::PRIORITIES,
        ]);
    }

    public function store(StoreEnquiryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $enquiry = Enquiry::create([
            ...$validated,
            'source' => $validated['source'] ?: 'Portal',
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
                'standards' => array_filter([$enquiry->service]),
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
}
