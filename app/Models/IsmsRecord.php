<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IsmsRecord extends Model
{
    public const KINDS = ['assets' => 'Asset inventory', 'risks' => 'Risk register', 'treatments' => 'Risk treatment plans', 'observations' => 'Observed residual assessments'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'version' => 'integer'];
    }

    public function latestRevision()
    {
        return $this->belongsTo(IsmsRevision::class, 'latest_revision_id');
    }

    public function approvedRevision()
    {
        return $this->belongsTo(IsmsRevision::class, 'approved_revision_id');
    }

    public function revisions()
    {
        return $this->hasMany(IsmsRevision::class, 'record_id')->orderByDesc('number');
    }

    public function programme()
    {
        return $this->belongsTo(ClientModule::class, 'client_module_id');
    }
}
