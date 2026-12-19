<?php

namespace MonitorHub\Agent\Licensing;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** File based licensing: verifies Ed25519 keys issued by Monitor Hub. No database needed. */
class LicenseManager
{
    public function domain(): string
    {
        $host = app()->runningInConsole() && ! app()->runningUnitTests()
            ? (string) parse_url((string) config('app.url'), PHP_URL_HOST)
            : request()->getHost();

        return preg_replace('/^www\./', '', strtolower($host));
    }

    /** Random per installation, identical for web and CLI. */
    public function fingerprint(): string
    {
        $path = config('monitor.license.install_id_path');
        if (! is_file($path)) {
            file_put_contents($path, (string) Str::uuid(), LOCK_EX);
        }

        return hash('sha256', trim((string) file_get_contents($path)));
    }

    /** @return array<string, mixed>|null the payload, only when the signature is genuine */
    public function decode(string $key): ?array
    {
        $parts = explode('.', trim($key));
        $public = base64_decode((string) config('monitor.license.public_key'), true);

        if (count($parts) !== 3 || $parts[0] !== 'MH1' || $public === false
            || strlen($public) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return null;
        }

        $signature = $this->decodeBase64($parts[2]);
        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || ! sodium_crypto_sign_verify_detached($signature, $parts[0].'.'.$parts[1], $public)) {
            return null;
        }

        $payload = json_decode($this->decodeBase64($parts[1]), true);

        return is_array($payload) && isset($payload['domain'], $payload['expires_at'], $payload['issued_at']) ? $payload : null;
    }

    /** @return array{success: bool, message: string} */
    public function activate(string $key): array
    {
        $payload = $this->decode($key);
        if ($payload === null) {
            return ['success' => false, 'message' => 'مفتاح الترخيص غير صحيح'];
        }

        if ($problem = $this->mismatch($payload)) {
            return ['success' => false, 'message' => $problem];
        }

        if (Carbon::parse($payload['expires_at'])->isPast()) {
            return ['success' => false, 'message' => 'مفتاح الترخيص منتهي الصلاحية'];
        }

        // An older key must not replace a newer one (for example after a plan was shortened).
        $current = $this->current();
        if ($current && Carbon::parse($payload['issued_at'])->lt(Carbon::parse($current['issued_at']))) {
            return ['success' => false, 'message' => 'يوجد مفتاح أحدث مفعّل'];
        }

        if (file_put_contents(config('monitor.license.path'), trim($key), LOCK_EX) === false) {
            return ['success' => false, 'message' => 'تعذر حفظ المفتاح'];
        }
        @touch(config('monitor.license.path'));

        return ['success' => true, 'message' => 'تم تفعيل الترخيص'];
    }

    /** @return array<string, mixed>|null */
    public function current(): ?array
    {
        $path = config('monitor.license.path');

        return is_file($path) ? $this->decode((string) file_get_contents($path)) : null;
    }

    public function isValid(): bool
    {
        $payload = $this->current();

        return $payload !== null
            && $this->mismatch($payload) === null
            && Carbon::parse($payload['expires_at'])
                ->addDays((int) config('monitor.license.grace_days', 7))->isFuture();
    }

    /** Same shape the Hub already reads from older license systems. */
    public function status(): array
    {
        $payload = $this->current();
        if ($payload === null) {
            return ['activated' => false, 'valid' => false, 'message' => 'الترخيص غير مفعل'];
        }

        $expires = Carbon::parse($payload['expires_at']);

        return [
            'activated' => true,
            'valid' => $this->isValid(),
            'type' => $payload['type'] ?? 'standard',
            'domain' => $payload['domain'],
            'expires_at' => $expires->format('Y-m-d H:i:s'),
            'days_remaining' => (int) floor(now()->diffInSeconds($expires, false) / 86400),
            'activated_at' => date('Y-m-d H:i:s', filemtime(config('monitor.license.path'))),
            'last_verified_at' => now()->format('Y-m-d H:i:s'),
            'message' => $this->mismatch($payload),
        ];
    }

    protected function mismatch(array $payload): ?string
    {
        if (preg_replace('/^www\./', '', strtolower($payload['domain'])) !== $this->domain()) {
            return 'المفتاح لدومين آخر';
        }

        if (! empty($payload['fingerprint']) && ! hash_equals($payload['fingerprint'], $this->fingerprint())) {
            return 'المفتاح لسيرفر آخر';
        }

        return null;
    }

    protected function decodeBase64(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'));
    }
}
