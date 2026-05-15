<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BulkNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'idempotency_key' => $this->resource['idempotency_key'],
            'notification_ids' => $this->resource['notification_ids'],
            'notifications' => $this->resource['notifications'],
        ];
    }
}
