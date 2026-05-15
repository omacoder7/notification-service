<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notification\Contracts\NotificationProviderInterface;
use App\Domain\Notification\Enums\Channel;
use InvalidArgumentException;

class ProviderResolver
{
    public function __construct(
        private readonly SmsMockProvider $smsProvider,
        private readonly EmailMockProvider $emailProvider,
    ) {
    }

    public function for(Channel $channel): NotificationProviderInterface
    {
        return match ($channel) {
            Channel::Sms => $this->smsProvider,
            Channel::Email => $this->emailProvider,
            default => throw new InvalidArgumentException("Unsupported channel: {$channel->value}"),
        };
    }
}
