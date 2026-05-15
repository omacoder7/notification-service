<?php

namespace App\Domain\Notification\Enums;

enum NotificationStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Dropped = 'dropped';
}
