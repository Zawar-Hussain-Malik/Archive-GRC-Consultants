<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierRecord extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function latestRevision()
    {
        return $this->belongsTo(SupplierRevision::class, 'latest_revision_id');
    }

    public function approvedRevision()
    {
        return $this->belongsTo(SupplierRevision::class, 'approved_revision_id');
    }

    public function revisions()
    {
        return $this->hasMany(SupplierRevision::class, 'supplier_id');
    }

    public function periods()
    {
        return $this->hasMany(SupplierReviewPeriod::class, 'supplier_id');
    }
}
