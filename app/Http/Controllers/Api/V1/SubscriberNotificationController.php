<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubscriberNotificationController extends Controller
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notifications,
    ) {
    }

    public function index(Request $request, string $id): AnonymousResourceCollection
    {
        $perPage = min((int) $request->query('per_page', 15), 100);

        $paginator = $this->notifications->paginateBySubscriber($id, max($perPage, 1));

        return NotificationResource::collection($paginator);
    }
}
