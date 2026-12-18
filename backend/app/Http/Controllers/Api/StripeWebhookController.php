<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        Log::info('Stripe webhook received', [
            'type' => $request->input('type'),
            'id' => $request->input('id'),
            'payload' => $request->all(),
        ]);

        // TODO: handle payment_intent events

        return response()->json(['received' => true]);
    }
}
