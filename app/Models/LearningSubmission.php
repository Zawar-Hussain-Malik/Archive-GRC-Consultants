<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningSubmission extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'acknowledgement' => 'array', 'number' => 'integer', 'approved_at' => 'datetime'];
    }
}
