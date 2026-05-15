<?php

namespace App\Domain\Notification\Contracts;

interface FailureSimulatorInterface
{
    public function shouldFail(): bool;
}
