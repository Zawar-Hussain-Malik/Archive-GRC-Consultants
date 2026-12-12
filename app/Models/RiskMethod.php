<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Model;

class RiskMethod extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['low_max' => 'integer', 'medium_max' => 'integer', 'review_months' => 'integer', 'approved_at' => 'datetime'];
    }
}
