<?php

namespace MonitorHub\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MonitorHub\Agent\Activation\ServerActivation;

class ActivationController
{
    public function __invoke(Request $request, ServerActivation $activation): JsonResponse
    {
        $token = $request->input('token');
        if (! is_string($token) || strlen($token) > 2000) {
            return response()->json(['success' => false, 'message' => 'token مطلوب'], 422);
        }

        $error = $activation->store($token, $request->getHost());

        return response()->json(['success' => $error === null, 'message' => $error], $error === null ? 200 : 400);
    }
}
