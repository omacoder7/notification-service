<?php

namespace App\Domain\Notification\Enums;

enum Channel: string
{
    case Sms = 'sms';
    case Email = 'email';
}
