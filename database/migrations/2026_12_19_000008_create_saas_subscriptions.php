<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_plans', function (Blueprint $table) {
            $table->id();
            $table->string('provider_plan_id')->unique();
            $table->string('name');
            $table->unsignedBigInteger('amount_cents');
            $table->string('currency', 3);
            $table->string('period', 20);
            $table->unsignedInteger('interval');
            $table->unsignedInteger('total_count');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
        Schema::create('saas_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->restrictOnDelete();
            $table->foreignId('saas_plan_id')->constrained()->restrictOnDelete();
            $table->uuid('request_token')->unique();
            $table->string('provider_subscription_id')->nullable()->unique();
            $table->string('checkout_url')->nullable();
            $table->string('status', 30);
            $table->string('operation_state', 30)->default('idle');
            $table->timestamp('current_end')->nullable();
            $table->timestamps();
            $table->index(['institute_id', 'id']);
        });
        Schema::create('saas_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->foreignId('saas_subscription_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_webhook_events');
        Schema::dropIfExists('saas_subscriptions');
        Schema::dropIfExists('saas_plans');
    }
};
