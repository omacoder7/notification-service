<?php

namespace App\Domain\Notification\Contracts;

use App\Infrastructure\Persistence\Models\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface NotificationRepositoryInterface
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return Collection<int, Notification>
     */
    public function createMany(array $rows): Collection;

    public function find(string $id): ?Notification;

    public function findByExternalId(string $externalId): ?Notification;

    /**
     * @return Collection<int, Notification>
     */
    public function findByIdempotencyKey(string $idempotencyKey): Collection;

    public function markSent(Notification $notification, string $externalId): Notification;

    public function markDelivered(Notification $notification): Notification;

    public function markDropped(Notification $notification, string $reason): Notification;

    public function paginateBySubscriber(string $subscriberId, int $perPage = 15): LengthAwarePaginator;
}
