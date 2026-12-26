<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

/** Asks a URL whether the Monitor agent answers there, before the site is added. */
class SystemProbe
{
    /** @return array{ok: bool, message: string, name: ?string} */
    public function check(string $baseUrl): array
    {
        try {
            $response = Http::timeout((int) config('systems.http_timeout', 12))->acceptJson()
                ->get(rtrim($baseUrl, '/').'/monitor/api/status');
        } catch (Throwable) {
            return $this->result(false, 'تعذر الاتصال بالموقع. تأكد من الرابط.');
        }

        if ($response->status() === 404) {
            return $this->result(false, 'الموقع يرد، لكن حزمة المونيتور غير مركّبة عليه.');
        }

        if (! $response->successful() || ! is_array($response->json('status'))) {
            return $this->result(false, 'الرد ليس من المونيتور (HTTP '.$response->status().').');
        }

        $name = trim((string) $response->json('project'));
        $database = $response->json('status.error') ? ' لكن قاعدة بيانات الموقع فيها خطأ.' : '';

        return $this->result(true, 'المونيتور شغال على هذا الرابط.'.$database, $name === '' ? null : mb_substr($name, 0, 120));
    }

    /** @return array{ok: bool, message: string, name: ?string} */
    private function result(bool $ok, string $message, ?string $name = null): array
    {
        return compact('ok', 'message', 'name');
    }
}
