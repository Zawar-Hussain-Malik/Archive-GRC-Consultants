<?php

namespace App\Services\Compliance;

use App\Models\ClientUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ComplianceAudit
{
    public function record(int $clientId, ?int $moduleId, ClientUser|User $actor, string $action, array $metadata = []): void
    {
        DB::table('compliance_events')->insert(['client_id' => $clientId, 'client_module_id' => $moduleId, 'actor_type' => $actor instanceof ClientUser ? 'client' : 'staff', 'actor_id' => $actor->id, 'actor_name' => $actor->name, 'action' => $action, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }
}
