<?php

namespace App\Domain\Notification\Contracts;

use App\Domain\Notification\ValueObjects\ProviderSendResult;
use App\Infrastructure\Persistence\Models\Notification;

interface NotificationProviderInterface
{
    public function send(Notification $notification): ProviderSendResult;
}
