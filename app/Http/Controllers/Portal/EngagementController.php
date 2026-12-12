<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Engagement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EngagementController extends Controller
{
    public function show(Request $request, Engagement $engagement): View
    {
        abort_unless($engagement->client_id === $request->user('client')->client_id, 404);

        $engagement->load([
            'client',
            'milestones' => fn ($query) => $query->where('client_visible', true),
            'deliverables' => fn ($query) => $query
                ->where('client_visible', true)
                ->with(['versions' => fn ($versions) => $versions->whereIn('scan_status', config('documents.require_malware_scan') ? ['passed'] : ['passed', 'unavailable'])]),
        ]);

        return view('portal.engagement', [
            'client' => $engagement->client,
            'engagement' => $engagement,
        ]);
    }
}
