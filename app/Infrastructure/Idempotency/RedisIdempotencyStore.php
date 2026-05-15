<?php

namespace App\Infrastructure\Idempotency;

use App\Domain\Notification\Contracts\IdempotencyStoreInterface;
use Illuminate\Support\Facades\Redis;

class RedisIdempotencyStore implements IdempotencyStoreInterface
{
    private function redisKey(string $key): string
    {
        return 'idempotency:'.$key;
    }

    public function acquire(string $key, int $ttlSeconds = 86400): bool
    {
        $result = Redis::set(
            $this->redisKey($key),
            json_encode(['state' => 'processing']),
            'EX',
            $ttlSeconds,
            'NX'
        );

        return $result === true || $result === 'OK';
    }

    public function getPayload(string $key): ?array
    {
        $raw = Redis::get($this->redisKey($key));

        if ($raw === null || $raw === false) {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return null;
        }

        if (($decoded['state'] ?? null) === 'processing') {
            return ['state' => 'processing'];
        }

        return $decoded['payload'] ?? null;
    }

    public function complete(string $key, array $payload, int $ttlSeconds = 86400): void
    {
        Redis::setex(
            $this->redisKey($key),
            $ttlSeconds,
            json_encode(['state' => 'completed', 'payload' => $payload])
        );
    }

    public function release(string $key): void
    {
        Redis::del($this->redisKey($key));
    }
}
