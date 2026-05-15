<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Domain\Notification\Enums\NotificationStatus;
use App\Infrastructure\Persistence\Models\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentNotificationRepository implements NotificationRepositoryInterface
{
    public function createMany(array $rows): Collection
    {
        $created = collect();

        foreach ($rows as $row) {
            $created->push(Notification::query()->create($row));
        }

        return $created;
    }

    public function find(string $id): ?Notification
    {
        return Notification::query()->find($id);
    }

    public function findByExternalId(string $externalId): ?Notification
    {
        return Notification::query()->where('external_id', $externalId)->first();
    }

    public function findByIdempotencyKey(string $idempotencyKey): Collection
    {
        return Notification::query()
            ->where('idempotency_key', $idempotencyKey)
            ->orderBy('created_at')
            ->get();
    }

    public function markSent(Notification $notification, string $externalId): Notification
    {
        $notification->fill([
            'status' => NotificationStatus::Sent,
            'external_id' => $externalId,
            'sent_at' => now(),
        ])->save();

        return $notification->refresh();
    }

    public function markDelivered(Notification $notification): Notification
    {
        $notification->fill([
            'status' => NotificationStatus::Delivered,
            'delivered_at' => now(),
        ])->save();

        return $notification->refresh();
    }

    public function markDropped(Notification $notification, string $reason): Notification
    {
        $notification->fill([
            'status' => NotificationStatus::Dropped,
            'failure_reason' => $reason,
            'dropped_at' => now(),
        ])->save();

        return $notification->refresh();
    }

    public function paginateBySubscriber(string $subscriberId, int $perPage = 15): LengthAwarePaginator
    {
        return Notification::query()
            ->where('subscriber_id', $subscriberId)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
