<?php

namespace App\Domain\Notification\Enums;

enum Priority: string
{
    case High = 'high';
    case Low = 'low';

    public function queueName(): string
    {
        return match ($this) {
            self::High => 'high-priority',
            self::Low => 'low-priority',
        };
    }
}
