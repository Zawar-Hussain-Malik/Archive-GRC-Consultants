<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailDeliveryLog;
use App\Services\EmailDeliveryService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class EmailDeliveryLogController extends Controller
{
    public function __construct(private readonly EmailDeliveryService $deliveryService) {}

    public function index(Request $request): View
    {
        if (! Schema::hasTable('email_delivery_logs')) {
            return view('admin.governance.email', [
                'logs' => new LengthAwarePaginator([], 0, 30),
                'metrics' => ['sent' => 0, 'logged' => 0, 'failed' => 0, 'last_sent' => null],
                'available' => false,
                'transportLabel' => $this->deliveryService->transportLabel(),
                'deliveryConfigured' => $this->deliveryService->isConfiguredForDelivery(),
            ]);
        }

        $logs = EmailDeliveryLog::query()
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()->paginate(30)->withQueryString();
        $metrics = [
            'sent' => EmailDeliveryLog::where('status', 'sent')->count(),
            'logged' => EmailDeliveryLog::where('status', 'logged')->count(),
            'failed' => EmailDeliveryLog::where('status', 'failed')->count(),
            'last_sent' => EmailDeliveryLog::where('status', 'sent')->latest('sent_at')->value('sent_at'),
        ];

        return view('admin.governance.email', [
            'logs' => $logs,
            'metrics' => $metrics,
            'available' => true,
            'transportLabel' => $this->deliveryService->transportLabel(),
            'deliveryConfigured' => $this->deliveryService->isConfiguredForDelivery(),
        ]);
    }
}
