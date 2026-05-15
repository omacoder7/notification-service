<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notification\Contracts\FailureSimulatorInterface;
use App\Domain\Notification\Contracts\NotificationProviderInterface;
use App\Domain\Notification\Exceptions\ProviderRuntimeException;
use App\Domain\Notification\ValueObjects\ProviderSendResult;
use App\Infrastructure\Persistence\Models\Notification;
use Illuminate\Support\Str;

abstract class AbstractMockProvider implements NotificationProviderInterface
{
    private static bool $forceFail = false;

    public function __construct(
        protected readonly FailureSimulatorInterface $failureSimulator,
    ) {
    }

    public static function forceFail(bool $force = true): void
    {
        self::$forceFail = $force;
    }

    public static function resetForceFail(): void
    {
        self::$forceFail = false;
    }

    public function send(Notification $notification): ProviderSendResult
    {
        if (self::$forceFail || $this->failureSimulator->shouldFail()) {
            throw new ProviderRuntimeException(
                sprintf('Simulated %s provider failure for notification %s', $this->channelName(), $notification->id)
            );
        }

        return new ProviderSendResult(externalId: (string) Str::uuid());
    }

    abstract protected function channelName(): string;
}
