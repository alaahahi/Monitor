<?php

namespace App\Services;

use App\Models\HubSystem;
use Illuminate\Support\Carbon;

/** Turns what the Hub already knows into things worth doing, worst first. */
class Advisor
{
    private const ORDER = ['bad' => 0, 'warn' => 1, 'info' => 2];

    /**
     * @param  iterable<HubSystem>  $systems
     * @param  array<string, bool>  $online  keyed by slug
     * @param  array<int, int>  $latency  average ms of the last day, keyed by system id
     * @return list<array{level: string, title: string, text: string, url: ?string}>
     */
    public function systems(iterable $systems, array $online, array $latency): array
    {
        $advice = [];

        foreach ($systems as $system) {
            $url = route('hub.system', $system->slug);
            $add = function (string $level, string $title, string $text) use (&$advice, $system, $url) {
                $advice[] = ['level' => $level, 'title' => $system->name.': '.$title, 'text' => $text, 'url' => $url];
            };

            if (($online[$system->slug] ?? true) === false) {
                $add('bad', 'الموقع لا يرد', 'افحص السيرفر والدومين وآخر خطأ في السجل.');
            }

            $disk = data_get($system->health, 'disk_used_percent');
            if ($disk !== null && $disk >= 90) {
                $add($disk >= 95 ? 'bad' : 'warn', "القرص ممتلئ {$disk}%", 'احذف السجلات والنسخ القديمة قبل أن تتوقف الكتابة.');
            }

            if ($system->ssl_expires_at) {
                $days = (int) floor(now()->diffInDays($system->ssl_expires_at, false));
                if ($days <= 14) {
                    $add($days <= 3 ? 'bad' : 'warn', $days < 0 ? 'شهادة SSL منتهية' : "SSL تنتهي خلال {$days} يوم", 'جدّد الشهادة (AutoSSL في cPanel).');
                }
            }

            if (is_array($system->health) && array_key_exists('scheduler_last_run', $system->health)) {
                $last = $system->health['scheduler_last_run'];
                if (! $last || Carbon::parse($last)->lt(now()->subMinutes(10))) {
                    $add('warn', 'الـ cron لا يعمل', 'أضف مهمة كل دقيقة تشغّل php artisan schedule:run.');
                }
            }

            if (($latency[$system->id] ?? 0) >= 1500) {
                $add('warn', 'استجابة بطيئة ('.number_format($latency[$system->id]).'ms)', 'افتح تبويب الأداء لمعرفة أبطأ الصفحات والاستعلامات.');
            }

            $left = ServerActivation::daysLeft($system);
            if ($left !== null && $left <= ServerActivation::warningDays($system)) {
                $add($left < 0 ? 'bad' : 'warn', $left < 0 ? 'تفعيل السيرفر منتهٍ' : "تفعيل السيرفر ينتهي خلال {$left} يوم", 'جدّد من صفحة تفعيل السيرفرات.');
            }

            if (is_array($system->health) && ! data_get($system->health, 'last_backup')) {
                $add('info', 'لا توجد نسخة احتياطية معروفة', 'فعّل النسخ وحدد MONITOR_BACKUP_PATH ليظهر تاريخ آخر نسخة.');
            }
        }

        return $this->sort($advice);
    }

    /**
     * Advice about the Hub itself.
     *
     * @return list<array{level: string, title: string, text: string, url: ?string}>
     */
    public function hub(?string $lastPollAt, bool $telegram): array
    {
        $advice = [];

        if (config('app.debug') && ! app()->environment('local', 'testing')) {
            $advice[] = ['level' => 'bad', 'title' => 'APP_DEBUG مفعّل', 'text' => 'صفحات الخطأ تكشف تفاصيل السيرفر. اضبط APP_DEBUG=false.', 'url' => route('hub.settings')];
        }

        if (! $lastPollAt || Carbon::parse($lastPollAt)->lt(now()->subMinutes(5))) {
            $advice[] = ['level' => 'bad', 'title' => 'السحب الدوري متوقف', 'text' => 'الرسوم والتنبيهات تحتاج cron كل دقيقة: php artisan schedule:run.', 'url' => route('hub.settings')];
        }

        if (! $telegram) {
            $advice[] = ['level' => 'info', 'title' => 'تنبيهات Telegram غير مفعّلة', 'text' => 'اضبط TELEGRAM_BOT_TOKEN و TELEGRAM_CHAT_ID ليصلك خبر التوقف فوراً.', 'url' => route('hub.settings')];
        }

        return $advice;
    }

    /** @param  list<array{level: string, title: string, text: string, url: ?string}>  $advice */
    public function sort(array $advice): array
    {
        usort($advice, fn ($a, $b) => self::ORDER[$a['level']] <=> self::ORDER[$b['level']]);

        return $advice;
    }
}
