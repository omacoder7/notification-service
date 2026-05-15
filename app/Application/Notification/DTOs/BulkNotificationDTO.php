<?php

namespace App\Application\Notification\DTOs;

use App\Domain\Notification\Enums\Channel;
use App\Domain\Notification\Enums\Priority;

readonly class BulkNotificationDTO
{
    public function __construct(
        public Channel $channel,
        public string $content,
        public Priority $priority,
        public array $recipients,
        public string $idempotencyKey,
    ) {
    }
}
