<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notification\Contracts\FailureSimulatorInterface;

class NeverFailFailureSimulator implements FailureSimulatorInterface
{
    public function shouldFail(): bool
    {
        return false;
    }
}
