<?php

use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\CardController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\SharedCardController;
use App\Http\Controllers\Api\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('health');

Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
Route::get('/campaigns/{campaign:slug}', [CampaignController::class, 'show'])->name('campaigns.show');

Route::post('/cards', [CardController::class, 'store'])->name('cards.store');
Route::get('/cards/{card}', [CardController::class, 'show'])->name('cards.show');
Route::patch('/cards/{card}', [CardController::class, 'update'])->name('cards.update');

Route::get('/shared-cards/{token}', SharedCardController::class)
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:60,1')
    ->name('shared-cards.show');

Route::post('/donations', [DonationController::class, 'store'])->name('donations.store');

Route::post('/webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');
