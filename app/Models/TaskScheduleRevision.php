<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Model;

class TaskScheduleRevision extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'number' => 'integer'];
    }
}
