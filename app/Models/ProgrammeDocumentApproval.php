<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Model;

class ProgrammeDocumentApproval extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }
}
