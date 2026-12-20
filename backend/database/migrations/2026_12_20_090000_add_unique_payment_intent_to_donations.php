<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A Stripe payment intent pays for exactly one donation. Existing rows already satisfy
 * this (each charge, including the duplicate ones, has its own intent id), and NULLs
 * for unpaid donations don't conflict.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->unique('stripe_payment_intent_id');
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropUnique(['stripe_payment_intent_id']);
        });
    }
};
