<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailDeliveryLog extends Model
{
    protected $fillable = [
        'notification_class', 'recipient', 'subject', 'status', 'error', 'sent_at', 'failed_at',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'failed_at' => 'datetime'];
    }
}
