<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained();
            $table->foreignId('card_id')->nullable()->constrained();
            $table->string('donor_name');
            $table->string('donor_email');
            $table->double('amount');
            $table->double('tip_amount')->default(0);
            $table->double('total');
            $table->char('currency', 3)->default('AUD');
            $table->string('status', 16)->default('pending');
            $table->string('stripe_payment_intent_id')->nullable();
            $table->timestamps();
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->foreign('donation_id')->references('id')->on('donations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropForeign(['donation_id']);
        });

        Schema::dropIfExists('donations');
    }
};
