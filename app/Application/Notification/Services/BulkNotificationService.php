<?php

namespace App\Application\Notification\Services;

use App\Application\Notification\DTOs\BulkNotificationDTO;
use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Domain\Notification\Enums\NotificationStatus;
use App\Infrastructure\Jobs\SendNotificationJob;
use Illuminate\Support\Facades\DB;
use Throwable;

class BulkNotificationService
{
    public function __construct(
        private readonly IdempotencyService $idempotency,
        private readonly NotificationRepositoryInterface $notifications,
    ) {
    }

    public function dispatch(BulkNotificationDTO $dto): array
    {
        $acquired = $this->idempotency->acquireOrReplay($dto->idempotencyKey);

        if ($acquired['replay'] && $acquired['payload'] !== null) {
            return $acquired['payload'];
        }

        try {
            $payload = DB::transaction(function () use ($dto) {
                $rows = [];

                foreach ($dto->recipients as $subscriberId) {
                    $rows[] = [
                        'subscriber_id' => $subscriberId,
                        'channel' => $dto->channel,
                        'content' => $dto->content,
                        'priority' => $dto->priority,
                        'status' => NotificationStatus::Pending,
                        'idempotency_key' => $dto->idempotencyKey,
                    ];
                }

                $created = $this->notifications->createMany($rows);

                foreach ($created as $notification) {
                    SendNotificationJob::dispatch($notification->id)
                        ->onQueue($dto->priority->queueName());
                }

                return [
                    'idempotency_key' => $dto->idempotencyKey,
                    'notification_ids' => $created->pluck('id')->values()->all(),
                    'notifications' => $created->map(fn ($n) => [
                        'id' => $n->id,
                        'subscriber_id' => $n->subscriber_id,
                        'status' => $n->status->value,
                    ])->values()->all(),
                ];
            });

            $this->idempotency->complete($dto->idempotencyKey, $payload);

            return $payload;
        } catch (Throwable $e) {
            $this->idempotency->release($dto->idempotencyKey);

            throw $e;
        }
    }
}
