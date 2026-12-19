<?php

namespace App\Services;

use App\Models\HubLicense;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Signs license keys with Ed25519. Only the Hub holds the private key; systems verify
 * with the public key, so a system can never create its own license.
 * Format: MH1.<base64url json>.<base64url signature>
 */
class LicenseIssuer
{
    public function keyPath(): string
    {
        return (string) config('systems.license_key_path');
    }

    public function hasKeys(): bool
    {
        return is_file($this->keyPath());
    }

    /** @return string the public key (base64) */
    public function generateKeys(): string
    {
        if ($this->hasKeys()) {
            throw new RuntimeException('Signing key already exists; replacing it would invalidate issued licenses.');
        }

        @mkdir(dirname($this->keyPath()), 0700, true);
        file_put_contents($this->keyPath(), base64_encode(sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair())));
        @chmod($this->keyPath(), 0600);

        return $this->publicKey();
    }

    public function publicKey(): string
    {
        return base64_encode(sodium_crypto_sign_publickey_from_secretkey($this->secretKey()));
    }

    public function issue(HubLicense $license): string
    {
        $host = $license->domain ?: parse_url((string) $license->system?->base_url, PHP_URL_HOST);
        if (! $host) {
            throw new RuntimeException('حدد دومين الترخيص أولاً');
        }
        $host = preg_replace('/^www\./', '', strtolower($host));

        $key = $this->sign('MH1', array_filter([
            'id' => $license->id,
            'customer' => $license->customer_name,
            'domain' => $host,
            'fingerprint' => $license->fingerprint,
            'type' => $license->type ?: 'standard',
            'expires_at' => $license->renews_at->copy()->endOfDay()->toIso8601String(),
            // Microseconds: a system refuses any key older than the one it holds.
            'issued_at' => now()->format('Y-m-d\TH:i:s.uP'),
        ]));

        $license->forceFill(['domain' => $host, 'signed_key' => $key, 'issued_at' => now(), 'delivered_at' => null])->save();

        return $key;
    }

    /** @param  array<string, mixed>  $data */
    public function sign(string $prefix, array $data): string
    {
        $body = $prefix.'.'.$this->encode(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $body.'.'.$this->encode(sodium_crypto_sign_detached($body, $this->secretKey()));
    }

    /** Extends from the current end date, or from today when already expired. */
    public function renew(HubLicense $license, int $months): string
    {
        $from = $license->renews_at->isPast() ? now() : $license->renews_at->copy();
        $license->renews_at = $from->addMonthsNoOverflow($months)->startOfDay();
        $license->status = $license->computedStatus();
        $license->save();

        return $this->issue($license);
    }

    /** @return array{ok: bool, message: string} */
    public function deliver(HubLicense $license): array
    {
        $system = $license->system;
        if (! $system || ! $license->signed_key) {
            return ['ok' => false, 'message' => 'لا يوجد مفتاح صادر أو نظام مربوط'];
        }

        try {
            $response = Http::timeout(15)->acceptJson()->post(
                $system->normalizedBaseUrl().'/api/license/activate',
                ['license_key' => $license->signed_key]
            );
        } catch (Throwable) {
            return ['ok' => false, 'message' => 'تعذر الاتصال بالنظام'];
        }

        if (! $response->successful() || $response->json('success') !== true) {
            return ['ok' => false, 'message' => $response->json('message') ?: 'HTTP '.$response->status()];
        }

        $license->forceFill(['delivered_at' => now()])->save();

        return ['ok' => true, 'message' => 'تم التفعيل على النظام'];
    }

    protected function secretKey(): string
    {
        if (! $this->hasKeys()) {
            throw new RuntimeException('لا يوجد مفتاح توقيع. شغّل: php artisan hub:license-keys');
        }

        return base64_decode(trim((string) file_get_contents($this->keyPath())));
    }

    protected function encode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }
}
