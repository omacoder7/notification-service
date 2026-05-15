<?php

namespace App\Infrastructure\Persistence\Models;

use App\Domain\Notification\Enums\Channel;
use App\Domain\Notification\Enums\NotificationStatus;
use App\Domain\Notification\Enums\Priority;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'subscriber_id',
        'channel',
        'content',
        'priority',
        'status',
        'idempotency_key',
        'message_uuid',
        'external_id',
        'failure_reason',
        'sent_at',
        'delivered_at',
        'dropped_at',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'priority' => Priority::class,
            'status' => NotificationStatus::class,
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'dropped_at' => 'datetime',
        ];
    }
}
