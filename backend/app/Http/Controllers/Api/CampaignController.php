<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ParsesIncludes;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    use ParsesIncludes;

    public function index(Request $request): JsonResponse
    {
        $campaigns = Campaign::query()
            ->active()
            ->with($this->includes($request))
            ->orderBy('title')
            ->get();

        return response()->json($campaigns);
    }

    public function show(Request $request, Campaign $campaign): JsonResponse
    {
        return response()->json($campaign->load($this->includes($request)));
    }
}
