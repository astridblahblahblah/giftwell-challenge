<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ParsesIncludes;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCardRequest;
use App\Models\Card;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CardController extends Controller
{
    use ParsesIncludes;

    public function store(StoreCardRequest $request): JsonResponse
    {
        $card = Card::create($request->validated());

        return response()->json($card, 201);
    }

    public function show(Request $request, Card $card): JsonResponse
    {
        return response()->json($card->load($this->includes($request)));
    }

    public function update(StoreCardRequest $request, Card $card): JsonResponse
    {
        $card->update($request->all());

        return response()->json($card);
    }
}
