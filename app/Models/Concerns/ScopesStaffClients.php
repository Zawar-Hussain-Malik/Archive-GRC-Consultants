<?php

namespace App\Models\Concerns;

use App\Models\Client;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait ScopesStaffClients
{
    protected static function bootScopesStaffClients(): void
    {
        static::addGlobalScope('staff_client_assignment', function (Builder $query): void {
            if (! app()->runningInConsole() || app()->runningUnitTests()) {
                if (! request()->is('admin', 'admin/*')) {
                    return;
                }
                $staff = Auth::guard('web')->user();
                if (! $staff || $staff->isAdmin()) {
                    return;
                }
                $model = $query->getModel();
                if (in_array($model->getTable(), ['engagement_milestones', 'engagement_deliverables'], true)) {
                    $query->whereHas('engagement');

                    return;
                }
                if ($model->getTable() === 'document_versions') {
                    $query->whereHas('deliverable.engagement');

                    return;
                }
                $column = $model->qualifyColumn($model instanceof Client ? 'id' : 'client_id');
                $query->where(function (Builder $visible) use ($column, $staff, $model): void {
                    $visible->whereIn($column, fn ($assigned) => $assigned->select('client_id')->from('client_staff_assignments')->where('user_id', $staff->id));
                    if (! $model instanceof Client) {
                        $visible->whereHas('client');
                    }
                    if ($model instanceof Enquiry) {
                        $visible->orWhereNull($column);
                    }
                });
            }
        });
    }
}
