<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Model;

class AuditPackRevision extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'number' => 'integer'];
    }

    public function pack()
    {
        return $this->belongsTo(AuditPack::class, 'pack_id');
    }

    public function decisions()
    {
        return $this->hasMany(AuditPackDecision::class, 'revision_id');
    }

    public function approval()
    {
        return $this->hasOne(AuditPackDecision::class, 'revision_id')->where('action', 'approve');
    }

    public function isApproved(): bool
    {
        return $this->approval()->exists() && ! $this->decisions()->where('action', 'withdraw')->exists();
    }
}
