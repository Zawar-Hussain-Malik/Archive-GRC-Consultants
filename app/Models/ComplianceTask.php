<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ComplianceTask extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'due_at' => 'immutable_datetime', 'version' => 'integer', 'sequence' => 'integer', 'remind_days_before' => 'integer', 'origin' => 'array', 'submission' => 'array', 'completed_at' => 'datetime'];
    }

    public function setDueDateAttribute($value): void
    {
        $this->attributes['due_date'] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : substr((string) $value, 0, 10);
    }

    public function programme()
    {
        return $this->belongsTo(ClientModule::class, 'client_module_id');
    }

    public function owner()
    {
        return $this->belongsTo(ClientUser::class, 'owner_user_id');
    }

    public function evidenceItem()
    {
        return $this->belongsTo(EvidenceItem::class, 'evidence_item_id');
    }

    public function evidenceRevision()
    {
        return $this->belongsTo(EvidenceRevision::class, 'evidence_revision_id');
    }

    public function schedule()
    {
        return $this->belongsTo(TaskSchedule::class, 'schedule_id');
    }

    public function supplierPeriod()
    {
        return $this->belongsTo(SupplierReviewPeriod::class, 'supplier_review_period_id');
    }

    public function accessPeriod()
    {
        return $this->belongsTo(AccessReviewPeriod::class, 'access_review_period_id');
    }

    public function learningPeriod()
    {
        return $this->belongsTo(LearningPeriod::class, 'learning_period_id');
    }

    public function scopeVisibleTo(Builder $q, ClientUser $actor): void
    {
        $q->where('client_id', $actor->client_id)->whereHas('programme', fn ($m) => $m->whereNotIn('access_status', ['blocked', 'requested'])->whereHas('client'));
        if (! $actor->is_active) {
            $q->whereRaw('1=0');
        }
    }

    public function scopeCurrentSource(Builder $q): void
    {
        $q->where(fn ($q) => $q->whereNull('evidence_revision_id')->orWhereHas('evidenceItem', fn ($e) => $e->whereColumn('approved_revision_id', 'compliance_tasks.evidence_revision_id')));
        $q->where(fn ($q) => $q->whereNull('supplier_review_period_id')->orWhereHas('supplierPeriod', fn ($p) => $p->currentSource()));
        $q->where(fn ($q) => $q->whereNull('access_review_period_id')->orWhereHas('accessPeriod', fn ($p) => $p->currentSource()));
        $q->where(fn ($q) => $q->whereNull('learning_period_id')->orWhereHas('learningPeriod', fn ($p) => $p->currentSource()));
    }

    public function scopeOutstanding(Builder $q): void
    {
        $q->whereIn('status', ['open', 'in_review', 'blocked'])->currentSource();
    }

    public function scopeOverdue(Builder $q): void
    {
        $q->outstanding()->whereIn('status', ['open', 'in_review'])->where('due_at', '<=', now()->utc()->toDateTimeString());
    }

    public function effectiveStatus(): string
    {
        if ($this->learning_period_id && in_array($this->status, ['open', 'in_review', 'blocked'], true) && $this->learningPeriod?->effectiveStatus() === 'superseded') {
            return 'superseded';
        }
        if ($this->access_review_period_id && in_array($this->status, ['open', 'in_review', 'blocked'], true) && $this->accessPeriod?->effectiveStatus() === 'superseded') {
            return 'superseded';
        }
        if ($this->supplier_review_period_id && in_array($this->status, ['open', 'in_review', 'blocked'], true) && $this->supplierPeriod?->effectiveStatus() === 'superseded') {
            return 'superseded';
        }
        if ($this->evidence_revision_id && $this->evidenceItem?->approved_revision_id !== $this->evidence_revision_id) {
            return 'superseded';
        }

        return $this->status;
    }

    public function deadline(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->getRawOriginal('due_at'), 'UTC');
    }

    public function isOverdue(): bool
    {
        return in_array($this->effectiveStatus(), ['open', 'in_review'], true) && now()->utc()->gte($this->deadline());
    }
}
