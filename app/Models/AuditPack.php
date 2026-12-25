<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditPack extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function programme()
    {
        return $this->belongsTo(ClientModule::class, 'client_module_id');
    }

    public function latestRevision()
    {
        return $this->belongsTo(AuditPackRevision::class, 'latest_revision_id');
    }

    public function approvedRevision()
    {
        return $this->belongsTo(AuditPackRevision::class, 'approved_revision_id');
    }

    public function revisions()
    {
        return $this->hasMany(AuditPackRevision::class, 'pack_id');
    }

    public function decisions()
    {
        return $this->hasMany(AuditPackDecision::class, 'pack_id');
    }

    public function shares()
    {
        return $this->hasMany(AuditPackShare::class, 'pack_id');
    }
}
