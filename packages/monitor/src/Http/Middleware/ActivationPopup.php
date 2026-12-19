<?php

namespace MonitorHub\Agent\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MonitorHub\Agent\Activation\ServerActivation;

/** A closable popup once the activation ends; a closed site only when the owner closed it in the Hub. */
class ActivationPopup
{
    public function __construct(private ServerActivation $activation) {}

    public function handle(Request $request, Closure $next)
    {
        // The monitor and license endpoints stay open, so the Hub can still see and reopen the site.
        $exempt = $request->is('monitor', 'monitor/*', 'api/license/*');

        // Decided before $next, so a closed site runs no actions.
        if (! $exempt && $this->activation->locked()) {
            return $this->closed($request);
        }

        $response = $next($request);

        if (! $response instanceof Response || $request->ajax() || $request->is('monitor', 'monitor/*')
            || ! str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')) {
            return $response;
        }

        $html = $response->getContent();
        $at = is_string($html) ? strripos($html, '</body>') : false;

        if ($at === false || ! $this->activation->expired()) {
            return $response;
        }

        // setContent() would drop the view data Laravel keeps on the response.
        $original = $response->original ?? null;
        $response->setContent(substr_replace($html, $this->popup(), $at, 0));
        $response->original = $original;
        $response->headers->remove('Content-Length');

        return $response;
    }

    private function closed(Request $request)
    {
        $message = (string) config('monitor.activation.message');

        if ($request->is('api/*') || ($request->expectsJson() && ! $request->header('X-Inertia'))) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        $message = e($message);

        return response(<<<HTML
<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>الموقع مغلق</title></head>
<body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#0b1020;color:#111827;font:600 18px/1.8 Tahoma,sans-serif">
<div id="monitor-locked" style="background:#fff;border-radius:16px;padding:32px;margin:16px;max-width:420px;text-align:center"><div style="font-size:48px">🔒</div><p>{$message}</p></div>
</body></html>
HTML, 403);
    }

    // Plain <dialog>: closes without JavaScript.
    private function popup(): string
    {
        $message = e(config('monitor.activation.message'));

        return <<<HTML
<dialog open id="monitor-activation" dir="rtl" style="position:fixed;inset:0;margin:auto;z-index:2147483647;max-width:min(420px,90vw);height:max-content;border:0;border-radius:16px;padding:28px;text-align:center;background:#fff;color:#111827;box-shadow:0 0 0 100vmax rgba(10,15,30,.6),0 20px 50px rgba(0,0,0,.35);font:600 17px/1.7 Tahoma,sans-serif">
<div style="font-size:42px">⚠️</div>
<p>{$message}</p>
<form method="dialog"><button style="border:0;border-radius:10px;padding:9px 26px;background:#5b4bdb;color:#fff;font:inherit;cursor:pointer">حسناً</button></form>
</dialog>
HTML;
    }
}
