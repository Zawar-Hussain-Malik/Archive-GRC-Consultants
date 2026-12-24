<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessReviewScope extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function latestRevision()
    {
        return $this->belongsTo(AccessScopeRevision::class, 'latest_revision_id');
    }

    public function approvedRevision()
    {
        return $this->belongsTo(AccessScopeRevision::class, 'approved_revision_id');
    }

    public function revisions()
    {
        return $this->hasMany(AccessScopeRevision::class, 'scope_id');
    }

    public function periods()
    {
        return $this->hasMany(AccessReviewPeriod::class, 'scope_id');
    }
}
