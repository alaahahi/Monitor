<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class SslChecker
{
    /** Certificate expiry date, or null for plain HTTP and unreachable hosts. */
    public function expiresAt(string $url): ?Carbon
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return null;
        }

        // Verification is off on purpose: an already expired certificate must still be readable.
        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'verify_peer' => false,
            'verify_peer_name' => false,
            'peer_name' => $parts['host'],
        ]]);

        $client = @stream_socket_client(
            'ssl://'.$parts['host'].':'.($parts['port'] ?? 443),
            $errno, $error, 5, STREAM_CLIENT_CONNECT, $context
        );
        if ($client === false) {
            return null;
        }

        $certificate = stream_context_get_params($client)['options']['ssl']['peer_certificate'] ?? null;
        fclose($client);
        $data = $certificate ? openssl_x509_parse($certificate) : false;

        return isset($data['validTo_time_t']) ? Carbon::createFromTimestamp($data['validTo_time_t']) : null;
    }
}
