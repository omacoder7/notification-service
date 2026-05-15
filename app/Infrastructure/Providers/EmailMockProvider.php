<?php

namespace App\Infrastructure\Providers;

class EmailMockProvider extends AbstractMockProvider
{
    protected function channelName(): string
    {
        return 'email';
    }
}
