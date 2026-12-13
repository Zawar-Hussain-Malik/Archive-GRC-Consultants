<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Model;

class EvidenceRevision extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'number' => 'integer'];
    }

    public function artifact()
    {
        return $this->belongsTo(EvidenceArtifact::class, 'artifact_id');
    }

    public function item()
    {
        return $this->belongsTo(EvidenceItem::class, 'evidence_item_id');
    }

    public function links()
    {
        return $this->hasMany(EvidenceLink::class, 'revision_id');
    }

    public function decisions()
    {
        return $this->hasMany(EvidenceDecision::class, 'revision_id')->orderBy('id');
    }
}
