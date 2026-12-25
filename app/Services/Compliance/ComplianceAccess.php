<?php

namespace App\Services\Compliance;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ComplianceAccess
{
    public function canRead(ClientModule $module, ClientUser|User $actor): bool
    {
        if (! ($actor->is_active ?? true) || ! $module->client || $module->client->trashed()) {
            return false;
        }
        if ($actor instanceof User) {
            return $actor->isAdmin() || ($actor->isConsultant() && DB::table('client_staff_assignments')->where('client_id', $module->client_id)->where('user_id', $actor->id)->exists());
        }

        return $actor->role !== 'auditor' && $actor->client_id === $module->client_id && ! in_array($module->access_status, ['blocked', 'requested'], true);
    }

    public function canEdit(ClientModule $module, ClientUser|User $actor): bool
    {
        if (! $this->canRead($module, $actor) || $module->access_status !== 'granted' || $module->client->status === 'archived') {
            return false;
        }
        if ($actor instanceof User) {
            return false;
        }

        return $actor->role === 'account_owner' || ($actor->role !== 'viewer' && $module->members()->where('client_user_id', $actor->id)->whereIn('role', ['manager', 'contributor'])->exists());
    }

    public function canApprove(ClientModule $module, ClientUser|User $actor): bool
    {
        return $actor instanceof ClientUser && $this->canRead($module, $actor) && $module->access_status === 'granted' && $module->client->status !== 'archived' && $actor->role !== 'viewer' && ($actor->role === 'account_owner' || $module->members()->where('client_user_id', $actor->id)->where('role', 'approver')->exists());
    }

    public function canManageMembers(ClientModule $module, ClientUser $actor): bool
    {
        return $actor->role === 'account_owner' && $this->canEdit($module, $actor);
    }
}
