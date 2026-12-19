<?php

namespace MonitorHub\Agent\Activation;

use Illuminate\Support\Carbon;

/** The hosting end date pushed by Monitor Hub. Checked locally, so the Hub may be offline. */
class ServerActivation
{
    public function decode(string $token): ?array
    {
        $parts = explode('.', trim($token));
        $public = base64_decode((string) config('monitor.activation.public_key'), true);

        if (count($parts) !== 3 || $parts[0] !== 'MHA1' || $public === false
            || strlen($public) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return null;
        }

        $signature = (string) base64_decode(strtr($parts[2], '-_', '+/'));
        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
            || ! sodium_crypto_sign_verify_detached($signature, $parts[0].'.'.$parts[1], $public)) {
            return null;
        }

        $data = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true);

        return is_array($data) && isset($data['domain'], $data['issued_at']) ? $data : null;
    }

    public function store(string $token, string $host): ?string
    {
        $data = $this->decode($token);
        if ($data === null) {
            return 'توقيع غير صحيح';
        }

        if ($data['domain'] !== preg_replace('/^www\./', '', strtolower($host))) {
            return 'التفعيل لدومين آخر';
        }

        // An older date must never replace a newer one.
        $current = $this->current();
        if ($current && Carbon::parse($data['issued_at'])->lt(Carbon::parse($current['issued_at']))) {
            return 'يوجد تاريخ أحدث';
        }

        return file_put_contents(config('monitor.activation.path'), trim($token), LOCK_EX) === false
            ? 'تعذر الحفظ'
            : null;
    }

    public function current(): ?array
    {
        $path = config('monitor.activation.path');

        return is_file($path) ? $this->decode((string) file_get_contents($path)) : null;
    }

    /** Closed by hand from the Hub. An ended date alone never closes the site. */
    public function locked(): bool
    {
        return ($this->current()['block'] ?? false) === true;
    }

    /** A site that never received a date is not expired. */
    public function expired(): bool
    {
        $until = $this->current()['expires_at'] ?? null;

        return $until !== null && Carbon::parse($until)->isPast();
    }
}
