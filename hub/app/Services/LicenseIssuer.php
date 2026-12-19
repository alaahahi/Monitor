<?php

namespace App\Services;

use RuntimeException;

/**
 * Signs what the Hub sends to a site (server activation) with Ed25519. Only the Hub holds the
 * private key; sites verify with the public key, so a site can never activate itself.
 * Format: <prefix>.<base64url json>.<base64url signature>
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
            throw new RuntimeException('Signing key already exists; replacing it would cut off every site that trusts it.');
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

    /** @param  array<string, mixed>  $data */
    public function sign(string $prefix, array $data): string
    {
        $body = $prefix.'.'.$this->encode(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $body.'.'.$this->encode(sodium_crypto_sign_detached($body, $this->secretKey()));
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
