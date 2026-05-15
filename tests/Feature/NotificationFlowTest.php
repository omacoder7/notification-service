<?php

use App\Domain\Notification\Contracts\FailureSimulatorInterface;
use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Domain\Notification\Enums\NotificationStatus;
use App\Domain\Notification\Exceptions\ProviderRuntimeException;
use App\Infrastructure\Jobs\SendNotificationJob;
use App\Infrastructure\Persistence\Models\Notification;
use App\Infrastructure\Providers\AlwaysFailFailureSimulator;
use App\Infrastructure\Providers\ProviderResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

function bulkPayload(string $idempotencyKey = 'bulk-key-001'): array
{
    return [
        'channel' => 'sms',
        'content' => 'Your OTP code is 123456',
        'priority' => 'high',
        'recipients' => ['subscriber-1', 'subscriber-2'],
        'idempotency_key' => $idempotencyKey,
    ];
}

function processPushedNotificationJobs(): void
{
    $jobs = Queue::pushed(SendNotificationJob::class);

    foreach ($jobs as $job) {
        $job->handle(
            app(ProviderResolver::class),
            app(NotificationRepositoryInterface::class),
        );
    }
}

test('bulk notification flow creates records dispatches jobs and marks sent', function () {
    Queue::fake();

    $response = $this->postJson('/api/v1/notifications/bulk', bulkPayload());

    $response->assertAccepted()
        ->assertJsonStructure([
            'idempotency_key',
            'notification_ids',
            'notifications',
        ]);

    expect($response->json('notification_ids'))->toHaveCount(2);

    $this->assertDatabaseCount('notifications', 2);
    $this->assertDatabaseHas('notifications', [
        'subscriber_id' => 'subscriber-1',
        'status' => NotificationStatus::Pending->value,
    ]);

    Queue::assertPushed(SendNotificationJob::class, 2);
    Queue::assertPushed(SendNotificationJob::class, fn (SendNotificationJob $job) => $job->queue === 'high-priority');

    processPushedNotificationJobs();

    $notification = Notification::query()->where('subscriber_id', 'subscriber-1')->first();

    expect($notification)->not->toBeNull()
        ->and($notification->status)->toBe(NotificationStatus::Sent)
        ->and($notification->external_id)->not->toBeNull();

    $webhook = $this->postJson('/api/v1/providers/webhook', [
        'external_id' => $notification->external_id,
        'status' => 'delivered',
    ]);

    $webhook->assertOk()
        ->assertJsonPath('status', NotificationStatus::Delivered->value);

    $this->assertDatabaseHas('notifications', [
        'id' => $notification->id,
        'status' => NotificationStatus::Delivered->value,
    ]);
});

test('repeated bulk request with same idempotency key is deduplicated', function () {
    Queue::fake();

    $first = $this->postJson('/api/v1/notifications/bulk', bulkPayload('dedup-key-001'));
    $first->assertAccepted();

    processPushedNotificationJobs();

    $second = $this->postJson('/api/v1/notifications/bulk', bulkPayload('dedup-key-001'));
    $second->assertAccepted();

    expect($second->json('notification_ids'))->toEqual($first->json('notification_ids'));

    $this->assertDatabaseCount('notifications', 2);

    Queue::assertPushed(SendNotificationJob::class, 2);
});

test('subscriber notification history supports pagination', function () {
    Queue::fake();

    $this->postJson('/api/v1/notifications/bulk', [
        'channel' => 'email',
        'content' => 'Welcome!',
        'priority' => 'low',
        'recipients' => ['subscriber-history'],
        'idempotency_key' => 'history-key-001',
    ])->assertAccepted();

    $response = $this->getJson('/api/v1/subscribers/subscriber-history/notifications?per_page=10');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                ['id', 'subscriber_id', 'channel', 'status'],
            ],
            'links',
            'meta',
        ]);

    Queue::assertPushed(SendNotificationJob::class, fn (SendNotificationJob $job) => $job->queue === 'low-priority');
});

test('notification is dropped after provider failures exhaust retries', function () {
    $this->instance(FailureSimulatorInterface::class, new AlwaysFailFailureSimulator);

    Queue::fake();

    $response = $this->postJson('/api/v1/notifications/bulk', bulkPayload('retry-key-001'));
    $response->assertAccepted();

    $notificationId = $response->json('notification_ids.0');
    $job = new SendNotificationJob($notificationId);

    $exception = null;

    for ($attempt = 0; $attempt < 5; $attempt++) {
        try {
            $job->handle(
                app(ProviderResolver::class),
                app(NotificationRepositoryInterface::class),
            );
        } catch (ProviderRuntimeException $e) {
            $exception = $e;
        }
    }

    expect($exception)->toBeInstanceOf(ProviderRuntimeException::class);

    $job->failed($exception);

    $this->assertDatabaseHas('notifications', [
        'id' => $notificationId,
        'status' => NotificationStatus::Dropped->value,
    ]);
});
