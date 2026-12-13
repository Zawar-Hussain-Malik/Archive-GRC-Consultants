<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Model;

class EvidenceLink extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'entry_version' => 'integer'];
    }

    public function revision()
    {
        return $this->belongsTo(EvidenceRevision::class, 'revision_id');
    }
}
