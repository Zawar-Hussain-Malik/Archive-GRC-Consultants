<?php

namespace App\Models;

use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Operations\OperationFields;
use Illuminate\Database\Eloquent\Model;

class OperationalCase extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'due_date' => 'date', 'expires_at' => 'immutable_datetime'];
    }

    public function programme()
    {
        return $this->belongsTo(ClientModule::class, 'client_module_id');
    }

    public function latestRevision()
    {
        return $this->belongsTo(OperationalRevision::class, 'latest_revision_id');
    }

    public function approvedRequest()
    {
        return $this->belongsTo(OperationalRevision::class, 'approved_request_id');
    }

    public function closedRevision()
    {
        return $this->belongsTo(OperationalRevision::class, 'closed_revision_id');
    }

    public function revisions()
    {
        return $this->hasMany(OperationalRevision::class, 'case_id');
    }

    public function decisions()
    {
        return $this->hasMany(OperationalDecision::class, 'case_id');
    }

    public function tasks()
    {
        return ComplianceTask::where('client_module_id', $this->client_module_id)->where(fn ($q) => $q->where('operational_case_id', $this->id)->orWhereIn('operational_revision_id', $this->revisions()->select('id')));
    }

    public function authorityEligible(): bool
    {
        $user = ClientUser::whereKey($this->authority_user_id)->first();

        return $user && $user->client_id === $this->client_id && app(ComplianceAccess::class)->canApprove($this->programme, $user);
    }

    public function exceptionEffective(): bool
    {
        return $this->kind === 'exceptions' && $this->effectiveStatus() === 'active';
    }

    public function effectiveStatus(): string
    {
        if ($this->kind !== 'exceptions' || ! in_array($this->status, ['active', 'result_review'], true)) {
            return $this->status;
        }
        if ($this->closed_revision_id) {
            return 'ended_review_reopened';
        }
        if (! $this->expires_at || now()->utc()->gte($this->expires_at)) {
            return 'expired';
        }
        if (! $this->approvedRequest || ! app(OperationFields::class)->sourceMatches($this->programme, $this->approvedRequest)) {
            return 'source_changed';
        }
        foreach (['authority_user_id', 'authority_role', 'authority_basis'] as $key) {
            if ($this->approvedRequest->data['assignment'][$key] !== $this->$key) {
                return 'authority_changed';
            }
        }
        if (! $this->authorityEligible() || $this->programme->access_status !== 'granted' || $this->programme->client->status === 'archived') {
            return 'authority_or_programme_unavailable';
        }
        if (now($this->timezone)->toDateString() < $this->approvedRequest->data['fields']['starts_on']) {
            return 'scheduled';
        }

        return 'active';
    }
}
