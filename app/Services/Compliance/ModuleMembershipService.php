<?php

namespace App\Services\Compliance;

use App\Models\ClientModule;
use App\Models\ClientModuleMember;
use App\Models\ClientUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ModuleMembershipService
{
    public function __construct(private readonly ComplianceAccess $access, private readonly ComplianceAudit $audit) {}

    public function assign(ClientModule $module, int $userId, string $role, ClientUser|User $actor): void
    {
        DB::transaction(function () use ($module, $userId, $role, $actor): void {
            $record = ClientModule::whereKey($module->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->access->canRead($record, $actor), 404);
            abort_unless($record->access_status === 'granted' && ($actor instanceof User ? $actor->isAdmin() : $this->access->canManageMembers($record, $actor)), 403);
            $user = ClientUser::where('client_id', $record->client_id)->whereKey($userId)->where('is_active', true)->first();
            if (! $user || $user->role === 'auditor' || ($user->role === 'viewer' && $role !== 'viewer') || ! array_key_exists($role, ClientModuleMember::ROLES)) {
                throw ValidationException::withMessages(['client_user_id' => 'Choose an active user from this organisation. Read-only accounts cannot receive write or approval roles.']);
            }
            $record->members()->updateOrCreate(['client_user_id' => $user->id], ['role' => $role]);
            $this->audit->record($record->client_id, $record->id, $actor, 'module_role_assigned', ['client_user_id' => $user->id, 'role' => $role]);
        }, 3);
    }

    public function remove(ClientModule $module, int $userId, ClientUser|User $actor): void
    {
        DB::transaction(function () use ($module, $userId, $actor): void {
            $record = ClientModule::whereKey($module->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->access->canRead($record, $actor), 404);
            abort_unless($record->access_status === 'granted' && ($actor instanceof User ? $actor->isAdmin() : $this->access->canManageMembers($record, $actor)), 403);
            $membership = $record->members()->where('client_user_id', $userId)->lockForUpdate()->firstOrFail();
            $membership->delete();
            $this->audit->record($record->client_id, $record->id, $actor, 'module_role_removed', ['client_user_id' => $userId]);
        }, 3);
    }
}
