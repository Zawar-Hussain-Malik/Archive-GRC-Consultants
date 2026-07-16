<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Engagement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $client = $request->user('client')->client;

        $engagements = Engagement::query()
            ->where('client_id', $client->id)
            ->latest('started_at')
            ->latest('updated_at')
            ->paginate(15);

        return view('portal.history', [
            'client' => $client,
            'engagements' => $engagements,
        ]);
    }
}
