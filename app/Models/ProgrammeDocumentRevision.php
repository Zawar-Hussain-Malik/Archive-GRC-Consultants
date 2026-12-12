<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProgrammeDocumentRevision extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'number' => 'integer'];
    }

    public function approval(): HasOne
    {
        return $this->hasOne(ProgrammeDocumentApproval::class, 'revision_id');
    }
}
