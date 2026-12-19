<?php

namespace MonitorHub\Agent\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use MonitorHub\Agent\Licensing\LicenseManager;

class EnsureLicensed
{
    public function __construct(private LicenseManager $license) {}

    public function handle(Request $request, Closure $next)
    {
        if (! config('monitor.license.enabled') || $this->license->isValid()) {
            return $next($request);
        }

        $message = 'الترخيص غير مفعل أو منتهي الصلاحية';

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        abort(403, $message);
    }
}
