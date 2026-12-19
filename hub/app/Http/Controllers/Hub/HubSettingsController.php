<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Services\HubMigrationService;
use App\Services\LicenseIssuer;
use App\Services\TelegramNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HubSettingsController extends Controller
{
    public function __construct(
        protected HubMigrationService $migrations
    ) {}

    public function index(): View
    {
        $status = $this->migrations->status();

        return view('hub.settings.index', [
            'migrationStatus' => $status,
            'telegramReady' => app(TelegramNotifier::class)->configured(),
            'lastPollAt' => Cache::get('hub:last_poll_at'),
            'publicKey' => app(LicenseIssuer::class)->hasKeys() ? app(LicenseIssuer::class)->publicKey() : null,
            'app' => [
                'name' => config('app.name'),
                'env' => config('app.env'),
                'url' => config('app.url'),
                'debug' => (bool) config('app.debug'),
                'timezone' => config('app.timezone'),
            ],
            'hub' => [
                'poll_interval' => config('systems.poll_interval'),
                'http_timeout' => config('systems.http_timeout'),
                'cache_ttl' => config('systems.cache_ttl'),
                'clear_token_set' => filled(config('systems.clear_token')),
            ],
        ]);
    }

    public function telegramSave(Request $request, TelegramNotifier $telegram): RedirectResponse
    {
        $data = $request->validate([
            'bot_token' => ['required', 'regex:/^\d+:[A-Za-z0-9_-]{20,}$/'],
            'chat_id' => ['nullable', 'regex:/^(-?\d+|@\w+)$/'],
        ], [
            'bot_token.required' => 'أدخل توكن البوت',
            'bot_token.regex' => 'التوكن غير صحيح. انسخه كاملاً من BotFather',
            'chat_id.regex' => 'رقم المحادثة غير صحيح',
        ]);

        $chatId = $data['chat_id'] ?? $telegram->latestChatId($data['bot_token']);
        if (! $chatId) {
            return back()->with('error', 'ما لقيت محادثة. ابعت أي رسالة للبوت من Telegram ثم احفظ مرة ثانية');
        }

        $telegram->save($data['bot_token'], $chatId);

        return $this->telegramTest($telegram);
    }

    public function telegramTest(TelegramNotifier $telegram): RedirectResponse
    {
        return $telegram->send('✅ رسالة تجريبية من Monitor Hub')
            ? back()->with('success', 'وصلت الرسالة التجريبية إلى Telegram')
            : back()->with('error', 'فشل الإرسال. تأكد من التوكن ورقم المحادثة');
    }

    public function migrate(Request $request): RedirectResponse
    {
        $request->validate([
            'mode' => ['required', 'in:migrate,fresh,fresh_seed'],
            'confirm' => ['accepted'],
        ], [
            'confirm.accepted' => 'يجب تأكيد العملية قبل التشغيل',
        ]);

        $mode = $request->input('mode');
        $fresh = str_starts_with($mode, 'fresh');
        $seed = $mode === 'fresh_seed';

        if ($fresh && config('app.env') === 'production') {
            return back()->with('error', 'migrate:fresh ممنوع في production');
        }

        $result = $this->migrations->migrate(fresh: $fresh, seed: $seed);

        if (! $result['ok']) {
            return back()->with('error', 'فشل التشغيل: '.($result['error'] ?? 'unknown'))
                ->with('migrate_output', $result['output']);
        }

        $msg = $fresh
            ? ($seed ? 'تم migrate:fresh --seed' : 'تم migrate:fresh')
            : 'تم تشغيل migrate بنجاح';

        return back()
            ->with('success', $msg)
            ->with('migrate_output', $result['output']);
    }
}
