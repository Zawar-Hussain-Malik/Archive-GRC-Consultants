<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditPackShare extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime', 'version' => 'integer'];
    }

    public function revision()
    {
        return $this->belongsTo(AuditPackRevision::class, 'revision_id');
    }

    public function pack()
    {
        return $this->belongsTo(AuditPack::class, 'pack_id');
    }

    public function recipient()
    {
        return $this->belongsTo(ClientUser::class, 'recipient_id');
    }

    public function grantor()
    {
        return $this->belongsTo(ClientUser::class, 'granted_by');
    }
}
