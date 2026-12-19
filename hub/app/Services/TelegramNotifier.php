<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramNotifier
{
    public function configured(): bool
    {
        return filled(config('services.telegram.bot_token')) && filled(config('services.telegram.chat_id'));
    }

    public function send(string $text): bool
    {
        if (! $this->configured()) {
            return false;
        }

        try {
            $response = Http::timeout(10)->asJson()->post(
                'https://api.telegram.org/bot'.config('services.telegram.bot_token').'/sendMessage',
                [
                    'chat_id' => config('services.telegram.chat_id'),
                    'text' => mb_substr($text, 0, 4000),
                    'disable_web_page_preview' => true,
                ]
            );

            if (! $response->successful()) {
                Log::warning('Telegram send failed', ['status' => $response->status()]);
            }

            return $response->successful();
        } catch (Throwable $e) {
            // The exception text contains the request URL, which carries the bot token.
            Log::warning('Telegram send failed', ['error' => $e::class]);

            return false;
        }
    }

    /** Sends at most one message per key. A failed send is retried on the next call. */
    public function once(string $key, string $text): bool
    {
        if ($this->wasSent($key) || ! $this->send($text)) {
            return false;
        }

        DB::table('hub_notifications')->insertOrIgnore(['key' => $key, 'sent_at' => now()]);

        return true;
    }

    public function wasSent(string $key): bool
    {
        return DB::table('hub_notifications')->where('key', $key)->exists();
    }
}
