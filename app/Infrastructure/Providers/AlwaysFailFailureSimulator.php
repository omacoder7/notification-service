<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notification\Contracts\FailureSimulatorInterface;

class AlwaysFailFailureSimulator implements FailureSimulatorInterface
{
    public function shouldFail(): bool
    {
        return true;
    }
}
