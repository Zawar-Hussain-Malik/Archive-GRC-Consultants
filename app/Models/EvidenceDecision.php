<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableContent;
use Illuminate\Database\Eloquent\Model;

class EvidenceDecision extends Model
{
    use HasImmutableContent;

    protected $guarded = ['id'];
}
