<?php

namespace App\Infrastructure\Jobs;

use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Domain\Notification\Enums\NotificationStatus;
use App\Domain\Notification\Exceptions\ProviderRuntimeException;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Providers\ProviderResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public function backoff(): array
    {
        return [10, 30, 60, 120, 300];
    }

    public function __construct(
        public readonly string $notificationId,
    ) {
    }

    public function handle(
        ProviderResolver $providerResolver,
        NotificationRepositoryInterface $repository,
    ): void {
        $notification = $repository->find($this->notificationId);

        if ($notification === null) {
            Log::warning('Notification not found for job', ['notification_id' => $this->notificationId]);

            return;
        }

        if ($notification->status !== NotificationStatus::Pending) {
            return;
        }

        $result = $providerResolver
            ->for($notification->channel)
            ->send($notification);

        $repository->markSent($notification, $result->externalId);

        Log::info('Notification sent to provider', [
            'notification_id' => $notification->id,
            'external_id' => $result->externalId,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $repository = app(NotificationRepositoryInterface::class);
        $notification = $repository->find($this->notificationId);

        if ($notification === null) {
            return;
        }

        $reason = $exception?->getMessage() ?? 'Unknown failure';

        $repository->markDropped($notification, $reason);

        Log::error('Notification dropped after retries', [
            'notification_id' => $notification->id,
            'reason' => $reason,
            'exception' => $exception instanceof ProviderRuntimeException ? 'provider' : 'system',
        ]);
    }
}
