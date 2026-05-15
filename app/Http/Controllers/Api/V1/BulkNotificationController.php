<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Notification\DTOs\BulkNotificationDTO;
use App\Application\Notification\Services\BulkNotificationService;
use App\Domain\Notification\Enums\Channel;
use App\Domain\Notification\Enums\Priority;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkNotificationRequest;
use App\Http\Resources\BulkNotificationResource;
use Illuminate\Http\JsonResponse;

class BulkNotificationController extends Controller
{
    public function __construct(
        private readonly BulkNotificationService $bulkNotificationService,
    ) {
    }

    public function store(BulkNotificationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $payload = $this->bulkNotificationService->dispatch(
            new BulkNotificationDTO(
                channel: Channel::from($validated['channel']),
                content: $validated['content'],
                priority: Priority::from($validated['priority']),
                recipients: array_values($validated['recipients']),
                idempotencyKey: $validated['idempotency_key'],
            )
        );

        return (new BulkNotificationResource($payload))
            ->response()
            ->setStatusCode(202);
    }
}
