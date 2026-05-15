<?php

namespace App\Domain\Notification\Contracts;

interface IdempotencyStoreInterface
{
    public function acquire(string $key, int $ttlSeconds = 86400): bool;

    public function getPayload(string $key): ?array;

    public function complete(string $key, array $payload, int $ttlSeconds = 86400): void;

    public function release(string $key): void;
}
