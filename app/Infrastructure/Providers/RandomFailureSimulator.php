<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notification\Contracts\FailureSimulatorInterface;

class RandomFailureSimulator implements FailureSimulatorInterface
{
    public function __construct(
        private readonly int $failureRatePercent = 10,
    ) {
    }

    public function shouldFail(): bool
    {
        return random_int(1, 100) <= $this->failureRatePercent;
    }
}
