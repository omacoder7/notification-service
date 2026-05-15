<?php

namespace App\Infrastructure\Idempotency;

use App\Domain\Notification\Contracts\IdempotencyStoreInterface;

class InMemoryIdempotencyStore implements IdempotencyStoreInterface
{
    /** @var array<string, array{state: string, payload?: array}> */
    private static array $store = [];

    public static function reset(): void
    {
        self::$store = [];
    }

    public function acquire(string $key, int $ttlSeconds = 86400): bool
    {
        if (isset(self::$store[$key])) {
            return false;
        }

        self::$store[$key] = ['state' => 'processing'];

        return true;
    }

    public function getPayload(string $key): ?array
    {
        if (! isset(self::$store[$key])) {
            return null;
        }

        $entry = self::$store[$key];

        if ($entry['state'] === 'processing') {
            return ['state' => 'processing'];
        }

        return $entry['payload'] ?? null;
    }

    public function complete(string $key, array $payload, int $ttlSeconds = 86400): void
    {
        self::$store[$key] = [
            'state' => 'completed',
            'payload' => $payload,
        ];
    }

    public function release(string $key): void
    {
        unset(self::$store[$key]);
    }
}
