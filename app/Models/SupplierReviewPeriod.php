<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SupplierReviewPeriod extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['origin' => 'array', 'sequence' => 'integer', 'version' => 'integer', 'due_date' => 'date:Y-m-d', 'due_at' => 'immutable_datetime'];
    }

    public function supplier()
    {
        return $this->belongsTo(SupplierRecord::class, 'supplier_id');
    }

    public function revision()
    {
        return $this->belongsTo(SupplierRevision::class, 'revision_id');
    }

    public function latestSubmission()
    {
        return $this->belongsTo(SupplierReviewSubmission::class, 'latest_submission_id');
    }

    public function submissions()
    {
        return $this->hasMany(SupplierReviewSubmission::class, 'period_id');
    }

    public function task()
    {
        return $this->hasOne(ComplianceTask::class, 'supplier_review_period_id');
    }

    public function scopeCurrentSource(Builder $query): void
    {
        $query->whereHas('supplier', fn ($supplier) => $supplier->whereColumn('approved_revision_id', 'supplier_review_periods.revision_id'));
    }

    public function effectiveStatus(): string
    {
        return in_array($this->status, ['open', 'in_review'], true) && $this->supplier?->approved_revision_id !== $this->revision_id ? 'superseded' : $this->status;
    }
}
