<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierReviewSubmission extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'number' => 'integer', 'approved_at' => 'datetime'];
    }
}
