<?php

namespace App\Application\Notification\Services;

use App\Domain\Notification\Contracts\IdempotencyStoreInterface;
use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Infrastructure\Persistence\Models\IdempotencyRecord;
use Illuminate\Support\Facades\DB;

class IdempotencyService
{
    public function __construct(
        private readonly IdempotencyStoreInterface $store,
        private readonly NotificationRepositoryInterface $notifications,
    ) {
    }

    public function acquireOrReplay(string $key): array
    {
        $cached = $this->store->getPayload($key);

        if ($cached !== null) {
            if (($cached['state'] ?? null) === 'processing') {
                $dbPayload = $this->loadFromDatabase($key);

                if ($dbPayload !== null) {
                    return ['replay' => true, 'payload' => $dbPayload];
                }

                return ['replay' => true, 'payload' => null];
            }

            return ['replay' => true, 'payload' => $cached];
        }

        $dbPayload = $this->loadFromDatabase($key);

        if ($dbPayload !== null) {
            $this->store->complete($key, $dbPayload);

            return ['replay' => true, 'payload' => $dbPayload];
        }

        if (! $this->store->acquire($key)) {
            $cached = $this->store->getPayload($key);
            $dbPayload = $this->loadFromDatabase($key);

            return [
                'replay' => true,
                'payload' => is_array($cached) && ! isset($cached['state']) ? $cached : $dbPayload,
            ];
        }

        return ['replay' => false, 'payload' => null];
    }

    public function complete(string $key, array $payload): void
    {
        $this->store->complete($key, $payload);

        IdempotencyRecord::query()->updateOrCreate(
            ['key' => $key],
            [
                'scope' => 'bulk',
                'response_payload' => $payload,
                'expires_at' => now()->addDay(),
            ]
        );
    }

    public function release(string $key): void
    {
        $this->store->release($key);
    }

    private function loadFromDatabase(string $key): ?array
    {
        $existing = $this->notifications->findByIdempotencyKey($key);

        if ($existing->isEmpty()) {
            return null;
        }

        return [
            'idempotency_key' => $key,
            'notification_ids' => $existing->pluck('id')->values()->all(),
            'notifications' => $existing->map(fn ($n) => [
                'id' => $n->id,
                'subscriber_id' => $n->subscriber_id,
                'status' => $n->status->value,
            ])->values()->all(),
        ];
    }
}
