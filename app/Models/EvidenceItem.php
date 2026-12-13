<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvidenceItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'on_hold' => 'boolean', 'hold_version' => 'integer'];
    }

    public function latestRevision()
    {
        return $this->belongsTo(EvidenceRevision::class, 'latest_revision_id');
    }

    public function approvedRevision()
    {
        return $this->belongsTo(EvidenceRevision::class, 'approved_revision_id');
    }

    public function revisions()
    {
        return $this->hasMany(EvidenceRevision::class)->orderByDesc('number');
    }
}
