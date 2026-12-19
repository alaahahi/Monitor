<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramNotifier
{
    public function configured(): bool
    {
        return $this->credentials() !== null;
    }

    /**
     * From .env when set there, otherwise what was saved on the settings page.
     *
     * @return array{bot_token: string, chat_id: string}|null
     */
    public function credentials(): ?array
    {
        $env = (array) config('services.telegram');
        if (filled($env['bot_token'] ?? null) && filled($env['chat_id'] ?? null)) {
            return ['bot_token' => (string) $env['bot_token'], 'chat_id' => (string) $env['chat_id']];
        }

        try {
            $saved = is_file($this->path())
                ? json_decode(Crypt::decryptString((string) file_get_contents($this->path())), true)
                : null;
        } catch (Throwable) {
            return null; // APP_KEY changed: the token has to be entered again.
        }

        return isset($saved['bot_token'], $saved['chat_id']) ? $saved : null;
    }

    public function save(string $token, string $chatId): void
    {
        @mkdir(dirname($this->path()), 0700, true);
        file_put_contents($this->path(), Crypt::encryptString(json_encode(['bot_token' => $token, 'chat_id' => $chatId])));
        @chmod($this->path(), 0600);
    }

    /** The chat that last wrote to the bot, so its number does not have to be looked up by hand. */
    public function latestChatId(string $token): ?string
    {
        try {
            $updates = Http::timeout(10)->get('https://api.telegram.org/bot'.$token.'/getUpdates')->json('result');
        } catch (Throwable) {
            return null; // The exception text carries the token, so it is not logged.
        }

        foreach (array_reverse(is_array($updates) ? $updates : []) as $update) {
            $id = data_get($update, 'message.chat.id')
                ?? data_get($update, 'channel_post.chat.id')
                ?? data_get($update, 'my_chat_member.chat.id');
            if ($id !== null) {
                return (string) $id;
            }
        }

        return null;
    }

    protected function path(): string
    {
        return (string) config('systems.telegram_path', storage_path('app/private/telegram.json'));
    }

    public function send(string $text): bool
    {
        if (! $credentials = $this->credentials()) {
            return false;
        }

        try {
            $response = Http::timeout(10)->asJson()->post(
                'https://api.telegram.org/bot'.$credentials['bot_token'].'/sendMessage',
                [
                    'chat_id' => $credentials['chat_id'],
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
