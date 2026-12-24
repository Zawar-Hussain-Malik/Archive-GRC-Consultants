<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AccessReviewPeriod extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['origin' => 'array', 'draft' => 'array', 'sequence' => 'integer', 'version' => 'integer', 'due_date' => 'date:Y-m-d', 'due_at' => 'immutable_datetime'];
    }

    public function scope()
    {
        return $this->belongsTo(AccessReviewScope::class, 'scope_id');
    }

    public function revision()
    {
        return $this->belongsTo(AccessScopeRevision::class, 'revision_id');
    }

    public function latestSubmission()
    {
        return $this->belongsTo(AccessReviewSubmission::class, 'latest_submission_id');
    }

    public function submissions()
    {
        return $this->hasMany(AccessReviewSubmission::class, 'period_id');
    }

    public function task()
    {
        return $this->hasOne(ComplianceTask::class, 'access_review_period_id');
    }

    public function scopeCurrentSource(Builder $query): void
    {
        $query->whereHas('scope', fn ($scope) => $scope->whereColumn('approved_revision_id', 'access_review_periods.revision_id'));
    }

    public function effectiveStatus(): string
    {
        return in_array($this->status, ['open', 'in_review'], true) && $this->scope?->approved_revision_id !== $this->revision_id ? 'superseded' : $this->status;
    }
}
