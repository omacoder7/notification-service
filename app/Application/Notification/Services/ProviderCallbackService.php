<?php

namespace App\Application\Notification\Services;

use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Domain\Notification\Enums\NotificationStatus;
use App\Infrastructure\Persistence\Models\Notification;
use DomainException;

class ProviderCallbackService
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
    ) {
    }

    public function handle(string $externalId, NotificationStatus $status, ?string $failureReason = null): Notification
    {
        $notification = $this->notifications->findByExternalId($externalId);

        if ($notification === null) {
            throw new DomainException("Notification with external_id [{$externalId}] not found.");
        }

        if ($notification->status === NotificationStatus::Delivered) {
            return $notification;
        }

        if ($notification->status === NotificationStatus::Dropped && $status === NotificationStatus::Dropped) {
            return $notification;
        }

        if ($notification->status !== NotificationStatus::Sent) {
            throw new DomainException(
                "Invalid status transition from [{$notification->status->value}] via webhook."
            );
        }

        return match ($status) {
            NotificationStatus::Delivered => $this->notifications->markDelivered($notification),
            NotificationStatus::Dropped => $this->notifications->markDropped(
                $notification,
                $failureReason ?? 'Provider reported delivery failure'
            ),
            default => throw new DomainException("Webhook status [{$status->value}] is not supported."),
        };
    }
}
