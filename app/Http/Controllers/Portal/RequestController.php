<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePortalEnquiryRequest;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function create(): View
    {
        abort_if(auth('client')->user()->role === 'viewer', 403);

        return view('portal.request', [
            'frameworkOptions' => Enquiry::frameworkOptions(),
            'serviceOptions' => Enquiry::serviceOptions(),
            'companySizeOptions' => Enquiry::COMPANY_SIZE_OPTIONS,
            'complianceStateOptions' => Enquiry::COMPLIANCE_STATE_OPTIONS,
            'needDriverOptions' => Enquiry::NEED_DRIVER_OPTIONS,
        ]);
    }

    public function store(StorePortalEnquiryRequest $request): RedirectResponse
    {
        $clientUser = $request->user('client');
        abort_if($clientUser->role === 'viewer', 403);

        $client = $clientUser->client;
        $validated = $request->validated();

        $enquiry = Enquiry::create([
            ...$validated,
            'name' => $clientUser->name,
            'email' => $clientUser->email,
            'phone' => $client->phone,
            'company' => $client->company,
            'source' => 'portal',
            'source_page' => 'client-portal',
            'status' => 'new',
            'priority' => 'medium',
            'client_id' => $client->id,
            'client_user_id' => $clientUser->id,
            'tags' => ['portal'],
        ]);

        $enquiry->activities()->create([
            'type' => 'created',
            'body' => "Request submitted from the client portal by {$clientUser->name}.",
            'author' => $clientUser->name,
        ]);

        return redirect()
            ->route('portal.dashboard')
            ->with('success', 'Your request has been submitted.');
    }
}
