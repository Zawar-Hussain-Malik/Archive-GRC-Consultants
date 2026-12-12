<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportSource extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['units' => 'array', 'is_upload' => 'boolean'];
    }
}
