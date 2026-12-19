<?php

namespace App\Services;

use App\Models\HubSystem;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * The hosting subscription of a site (monthly or yearly). Unrelated to software licenses.
 * The Hub pushes a signed date to the site, which shows its popup on its own once the date passes.
 */
class ServerActivation
{
    public const CYCLES = ['monthly' => 'شهري', 'yearly' => 'سنوي'];

    public function __construct(protected LicenseIssuer $signer) {}

    public function set(HubSystem $system, string $cycle, ?string $until): void
    {
        $system->forceFill([
            'activation_cycle' => $cycle,
            'activated_until' => $until,
            'activation_delivered_at' => null,
            'activation_error' => null,
        ])->save();
    }

    /** One more month or year, counted from the current end date, or from today when expired. */
    public function renew(HubSystem $system): void
    {
        $cycle = $system->activation_cycle;
        if (! isset(self::CYCLES[$cycle])) {
            throw new RuntimeException('حدد نوع الاشتراك أولاً');
        }

        $current = $system->activated_until;
        $from = $current && $current->endOfDay()->isFuture() ? $current->copy() : now();
        $next = $cycle === 'yearly' ? $from->addYearNoOverflow() : $from->addMonthNoOverflow();

        $this->set($system, $cycle, $next->toDateString());
    }

    /** Closing and reopening is only ever done by hand; an ended date never closes a site. */
    public function close(HubSystem $system, bool $closed): void
    {
        $system->forceFill([
            'activation_block' => $closed,
            'activation_delivered_at' => null,
            'activation_error' => null,
        ])->save();
    }

    /** True while the site has not confirmed the latest date or open/closed state. */
    public static function pending(HubSystem $system): bool
    {
        return $system->activation_delivered_at === null
            && ($system->activation_cycle || $system->activation_block || $system->activation_error);
    }

    /** A null date tells the site to stop showing the popup. */
    public function deliver(HubSystem $system): bool
    {
        try {
            $token = $this->token($system);
            $response = Http::timeout(15)->acceptJson()->post(
                $system->normalizedBaseUrl().'/monitor/api/activation',
                ['token' => $token]
            );
            $error = $response->successful() && $response->json('success') === true
                ? null
                : ($response->status() === 404
                    ? 'الموقع لا يحتوي حزمة المونيتور أو المفتاح العام غير مضبوط'
                    : ($response->json('message') ?: 'HTTP '.$response->status()));
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (Throwable) {
            $error = 'تعذر الاتصال بالموقع';
        }

        $system->forceFill([
            'activation_delivered_at' => $error === null ? now() : null,
            'activation_error' => $error,
        ])->save();

        return $error === null;
    }

    public function token(HubSystem $system): string
    {
        $host = preg_replace('/^www\./', '', strtolower((string) parse_url($system->base_url, PHP_URL_HOST)));

        return $this->signer->sign('MHA1', [
            'domain' => $host,
            'cycle' => $system->activation_cycle,
            'block' => (bool) $system->activation_block,
            'expires_at' => $system->activated_until?->copy()->endOfDay()->toIso8601String(),
            'issued_at' => now()->format('Y-m-d\TH:i:s.uP'),
        ]);
    }

    public static function daysLeft(HubSystem $system): ?int
    {
        return $system->activated_until
            ? (int) now()->startOfDay()->diffInDays($system->activated_until->copy()->startOfDay(), false)
            : null;
    }

    public static function warningDays(HubSystem $system): int
    {
        return $system->activation_cycle === 'yearly' ? 30 : 7;
    }
}
