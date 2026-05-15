<?php

namespace App\Infrastructure\Providers;

class SmsMockProvider extends AbstractMockProvider
{
    protected function channelName(): string
    {
        return 'sms';
    }
}
