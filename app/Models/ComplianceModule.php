<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplianceModule extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
    }
}
