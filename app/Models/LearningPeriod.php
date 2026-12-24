<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LearningPeriod extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['origin' => 'array', 'draft' => 'array', 'sequence' => 'integer', 'version' => 'integer', 'due_date' => 'date:Y-m-d', 'due_at' => 'immutable_datetime'];
    }

    public function requirement()
    {
        return $this->belongsTo(LearningRequirement::class, 'requirement_id');
    }

    public function revision()
    {
        return $this->belongsTo(LearningRevision::class, 'revision_id');
    }

    public function latestSubmission()
    {
        return $this->belongsTo(LearningSubmission::class, 'latest_submission_id');
    }

    public function submissions()
    {
        return $this->hasMany(LearningSubmission::class, 'period_id');
    }

    public function task()
    {
        return $this->hasOne(ComplianceTask::class, 'learning_period_id');
    }

    public function acknowledgement()
    {
        return $this->hasOne(LearningAcknowledgement::class, 'period_id');
    }

    public function scopeCurrentSource(Builder $query): void
    {
        $query->whereHas('requirement', fn ($requirement) => $requirement->whereColumn('approved_revision_id', 'learning_periods.revision_id'));
        $query->whereHas('revision', fn ($q) => $q->currentSource());
    }

    public function effectiveStatus(): string
    {
        return in_array($this->status, ['open', 'in_review'], true) && ($this->requirement?->approved_revision_id !== $this->revision_id || ! $this->revision()->currentSource()->exists()) ? 'superseded' : $this->status;
    }
}
