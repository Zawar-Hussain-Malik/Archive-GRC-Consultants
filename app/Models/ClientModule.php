<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientModule extends Model
{
    public const ACCESS_LABELS = ['requested' => 'Access requested', 'granted' => 'Access granted', 'suspended' => 'Suspended · Read-only', 'blocked' => 'Security blocked', 'archived' => 'Archived · Read-only'];

    public const ONBOARDING_LABELS = ['not_started' => 'Ready to activate', 'draft' => 'Setup in progress', 'in_review' => 'Awaiting approval', 'active' => 'Active'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['draft' => 'array', 'version' => 'integer', 'granted_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(ComplianceModule::class, 'compliance_module_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ClientModuleMember::class);
    }

    public function activations(): HasMany
    {
        return $this->hasMany(ModuleActivation::class)->orderByDesc('number');
    }

    public function currentActivation(): BelongsTo
    {
        return $this->belongsTo(ModuleActivation::class, 'current_activation_id');
    }

    public function submittedProfile(): BelongsTo
    {
        return $this->belongsTo(CompanyProfileRevision::class, 'submitted_profile_revision_id');
    }

    public function label(): string
    {
        return $this->access_status === 'granted' ? (self::ONBOARDING_LABELS[$this->onboarding_status] ?? 'Setup') : (self::ACCESS_LABELS[$this->access_status] ?? 'Unavailable');
    }
}
