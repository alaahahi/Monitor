<?php

namespace MonitorHub\Agent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MonitorHub\Agent\Licensing\LicenseManager;

class LicenseController
{
    public function status(LicenseManager $license): JsonResponse
    {
        return response()->json([
            'success' => true,
            'license' => $license->status(),
            'server' => ['domain' => $license->domain(), 'fingerprint' => $license->fingerprint()],
        ]);
    }

    public function activate(Request $request, LicenseManager $license): JsonResponse
    {
        $key = $request->input('license_key');
        if (! is_string($key) || strlen($key) > 4000) {
            return response()->json(['success' => false, 'message' => 'license_key مطلوب'], 422);
        }

        $result = $license->activate($key);

        return response()->json($result, $result['success'] ? 200 : 400);
    }
}
