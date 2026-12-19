<?php

namespace MonitorHub\Agent\Services;

class Redactor
{
    /** Masks credentials that often leak into exception messages. */
    public static function clean(string $text): string
    {
        $patterns = [
            '/\bBearer\s+[A-Za-z0-9._~+\/=-]{8,}/i' => 'Bearer [hidden]',
            '/((?:password|passwd|pwd|secret|token|api[_-]?key|authorization)["\']?\s*(?:=>|[:=])\s*)(?!Bearer\b)("[^"]*"|\'[^\']*\'|[^\s,&;}\]]+)/i' => '$1[hidden]',
            '#(\b[a-z][a-z0-9+.-]*://[^\s/:@]+:)[^\s/@]+@#i' => '$1[hidden]@',
        ];

        return preg_replace(array_keys($patterns), array_values($patterns), $text) ?? $text;
    }
}
