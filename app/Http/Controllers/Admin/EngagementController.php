<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEngagementRequest;
use App\Http\Requests\UpdateEngagementRequest;
use App\Models\Client;
use App\Models\Engagement;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EngagementController extends Controller
{
    public function create(Client $client): View
    {
        return view('admin.engagements.create', [
            'client' => $client,
            'engagement' => new Engagement(['status' => 'not_started', 'progress_percentage' => 0]),
            'statuses' => Engagement::STATUS_LABELS,
            'frameworkOptions' => Enquiry::FRAMEWORK_OPTIONS,
            'serviceOptions' => Enquiry::SERVICE_OPTIONS,
        ]);
    }

    public function store(StoreEngagementRequest $request, Client $client): RedirectResponse
    {
        $client->engagements()->create($request->validated());

        return redirect()
            ->route('admin.clients.show', $client)
            ->with('success', 'Engagement created.');
    }

    public function edit(Engagement $engagement): View
    {
        $engagement->load('client');

        return view('admin.engagements.edit', [
            'client' => $engagement->client,
            'engagement' => $engagement,
            'statuses' => Engagement::STATUS_LABELS,
            'frameworkOptions' => Enquiry::FRAMEWORK_OPTIONS,
            'serviceOptions' => Enquiry::SERVICE_OPTIONS,
        ]);
    }

    public function update(UpdateEngagementRequest $request, Engagement $engagement): RedirectResponse
    {
        $engagement->update($request->validated());

        return redirect()
            ->route('admin.clients.show', $engagement->client)
            ->with('success', 'Engagement updated.');
    }
}
