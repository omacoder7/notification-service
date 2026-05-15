<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('subscriber_id')->index();
            $table->string('channel', 16);
            $table->text('content');
            $table->string('priority', 16);
            $table->string('status', 16)->default('pending')->index();
            $table->string('idempotency_key');
            $table->uuid('message_uuid')->nullable();
            $table->string('external_id')->nullable()->index();
            $table->text('failure_reason')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('dropped_at')->nullable();
            $table->timestamps();

            $table->unique(['subscriber_id', 'idempotency_key']);
            $table->index(['subscriber_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
