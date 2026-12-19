# monitorhub/agent

وحدة المراقبة كحزمة Composer بدل نسخ `app/Monitor` بين المشاريع. تدعم Laravel 9–12.

## التركيب والتحديث (أمر واحد)

من مجلد `Monitor`:

```powershell
.\scripts\agent.ps1 D:\Shipping-ERP
```

أكثر من مشروع مرة واحدة:

```powershell
.\scripts\agent.ps1 D:\carsale, D:\wa-queue, D:\vinstack-lite
```

الأمر نفسه يركّب أول مرة ويحدّث بعدها. ماذا يفعل:

1. ينسخ الحزمة إلى `packages/monitor` داخل المشروع، فتُنشر معه ولا يحتاج السيرفر مجلد `Monitor`.
2. يضيفها بـ Composer.
3. ينقل النسخة القديمة (`app/Monitor` و `resources/views/monitor`) وسطر الـ provider.
4. يضيف `MONITOR_HUB_PUBLIC_KEY` إلى `.env`.

لا يحذف شيئاً: القديم يُنقل إلى `storage/app/monitor-backup-<التاريخ>`.

### على الاستضافة

ارفع المشروع ومعه `packages/monitor`، ثم:

```bash
composer install --no-dev --optimize-autoloader
php artisan config:cache
```

وأضف `MONITOR_HUB_PUBLIC_KEY` إلى `.env` على السيرفر.

## تفعيل السيرفر (اشتراك شهري أو سنوي)

منفصل عن ترخيص البرنامج.

1. على الـ Hub: `php artisan hub:license-keys` ثم انسخ المفتاح العام.
2. في `.env` للموقع: `MONITOR_HUB_PUBLIC_KEY=...` (ثم `php artisan config:cache` إن كان مفعّلاً).
3. من صفحة "تفعيل السيرفرات" في الـ Hub حدد النوع والتاريخ.

بعد انتهاء التاريخ يظهر بوب أب يمكن إغلاقه، ويعود مع كل تحميل صفحة.

**إغلاق الموقع** لا يحدث تلقائياً، بل بزر "إغلاق الموقع" في الـ Hub، ويبقى حتى تضغط "فتح الموقع". عندها ترد كل مسارات `web` و `api` بـ 403 ولا تنفّذ شيئاً. مسارات المونيتور والترخيص تبقى تعمل حتى يقدر الـ Hub يفتحه. المسارات المسجلة خارج مجموعتي `web` و `api` لا تُغلق.

نص الرسالة: `MONITOR_ACTIVATION_MESSAGE`.
الموقع يحفظ التاريخ عنده، فيعمل البوب أب حتى لو الـ Hub مطفأ. الموقع الذي لم يصله تاريخ لا يظهر فيه شيء.

## الترخيص

1. على الـ Hub: `php artisan hub:license-keys`.
2. في `.env` للنظام: `MONITOR_LICENSE_PUBLIC_KEY=...`
3. احمِ المسارات بـ middleware اسمه `monitor.license`.
4. من الـ Hub: أنشئ الترخيص، ثم "إصدار مفتاح" و"إرسال للنظام". أو على السيرفر: `php artisan monitor:license <key>`.
5. بعد نجاح التفعيل فقط: `MONITOR_LICENSE_ENABLED=true`.

بعد انتهاء المدة فترة سماح 7 أيام (`MONITOR_LICENSE_GRACE_DAYS`).

إذا كان للمشروع مسارات `/api/license/*` قديمة (مثل `shipping`)، أزلها قبل ضبط المفتاح العام.

## صحة السيرفر

`GET /monitor/api/health`: القرص، نسخ PHP و Laravel، رقم الـ commit، آخر تشغيل للـ cron، وآخر نسخة احتياطية (`MONITOR_BACKUP_PATH`).
