<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stripe_faker_payment_intents', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->string('status', 32);
            $table->string('payment_method', 64);
            $table->json('metadata');
            $table->unsignedInteger('created');
            $table->timestamp('recorded_at', 6)->index();
        });

        Schema::create('stripe_faker_idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->char('request_hash', 64);
            $table->json('response')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('stripe_faker_events', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('type', 64);
            $table->json('data');
            $table->unsignedInteger('created');
            $table->timestamp('recorded_at', 6)->index();
            $table->timestamp('delivered_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_faker_events');
        Schema::dropIfExists('stripe_faker_idempotency_keys');
        Schema::dropIfExists('stripe_faker_payment_intents');
    }
};
