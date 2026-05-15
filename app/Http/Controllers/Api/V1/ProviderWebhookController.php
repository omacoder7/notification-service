<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\Notification\Services\ProviderCallbackService;
use App\Domain\Notification\Enums\NotificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProviderWebhookRequest;
use App\Http\Resources\NotificationResource;
use DomainException;
use Illuminate\Http\JsonResponse;

class ProviderWebhookController extends Controller
{
    public function __construct(
        private readonly ProviderCallbackService $callbackService,
    ) {
    }

    public function store(ProviderWebhookRequest $request): JsonResponse|NotificationResource
    {
        $validated = $request->validated();

        try {
            $notification = $this->callbackService->handle(
                externalId: $validated['external_id'],
                status: NotificationStatus::from($validated['status']),
                failureReason: $validated['failure_reason'] ?? null,
            );
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return new NotificationResource($notification);
    }
}
