<?php

namespace App\Providers;

use App\Domain\Notification\Contracts\FailureSimulatorInterface;
use App\Domain\Notification\Contracts\IdempotencyStoreInterface;
use App\Domain\Notification\Contracts\NotificationRepositoryInterface;
use App\Infrastructure\Idempotency\InMemoryIdempotencyStore;
use App\Infrastructure\Idempotency\RedisIdempotencyStore;
use App\Infrastructure\Persistence\Repositories\EloquentNotificationRepository;
use App\Infrastructure\Providers\NeverFailFailureSimulator;
use App\Infrastructure\Providers\RandomFailureSimulator;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NotificationRepositoryInterface::class, EloquentNotificationRepository::class);

        $this->app->singleton(IdempotencyStoreInterface::class, function () {
            if ($this->app->environment('testing')) {
                return new InMemoryIdempotencyStore;
            }

            return new RedisIdempotencyStore;
        });

        $this->app->singleton(FailureSimulatorInterface::class, function () {
            if ($this->app->environment('testing')) {
                return new NeverFailFailureSimulator;
            }

            return new RandomFailureSimulator;
        });
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();
    }
}
