<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Services\MonitorPoller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HubApiController extends Controller
{
    public function __construct(
        protected MonitorPoller $poller
    ) {}

    public function snapshot(Request $request): JsonResponse
    {
        return response()->json(
            $this->poller->snapshot(force: $request->boolean('refresh'))
        );
    }
}
