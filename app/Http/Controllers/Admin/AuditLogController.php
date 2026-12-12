<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        if (! Schema::hasTable('audit_logs')) {
            return view('admin.governance.audit', [
                'logs' => new LengthAwarePaginator([], 0, 30),
                'actions' => collect(),
                'available' => false,
            ]);
        }

        $logs = AuditLog::with('user')
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search').'%';
                $query->where(fn ($inner) => $inner->where('description', 'like', $search)->orWhere('subject_label', 'like', $search));
            })
            ->latest()->paginate(30)->withQueryString();
        $actions = AuditLog::distinct()->orderBy('action')->pluck('action');

        return view('admin.governance.audit', [
            'logs' => $logs,
            'actions' => $actions,
            'available' => true,
        ]);
    }
}
