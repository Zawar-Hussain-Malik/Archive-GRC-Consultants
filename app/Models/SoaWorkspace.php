<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SoaWorkspace extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function entries()
    {
        return $this->hasMany(SoaEntry::class, 'workspace_id')->orderBy('id');
    }

    public function latestRevision()
    {
        return $this->belongsTo(SoaRevision::class, 'latest_revision_id');
    }

    public function approvedRevision()
    {
        return $this->belongsTo(SoaRevision::class, 'approved_revision_id');
    }
}
