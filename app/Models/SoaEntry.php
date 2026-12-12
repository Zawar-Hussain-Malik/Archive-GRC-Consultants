<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SoaEntry extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['links' => 'array', 'is_custom' => 'boolean', 'version' => 'integer', 'evidence_date' => 'date', 'evidence_review_due' => 'date'];
    }
}
