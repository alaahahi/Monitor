# إضافة Shipping-ERP على Monitor Hub

> **تحديث:** صار المونيتور حزمة Composer والترخيص مبنياً داخلها، فلا حاجة لنقل ملفات الترخيص من `shipping` (القسم 3). اتبع [packages/monitor/README.md](../packages/monitor/README.md). الأقسام أدناه تصف الوضع وقت المراجعة.

مراجعة بتاريخ 2026-12-19. يغطي الملف: قراءة اللوجات والأخطاء، تفعيل الترخيص، التفعيل على الاستضافة، واقتراحات التحسين.

---

## 1. الوضع الحالي

| البند | الحالة |
|---|---|
| موديل `app/Monitor` في `D:\Shipping-ERP` | ✅ موجود ومطابق لنسخة `D:\shipping` |
| `MonitorServiceProvider` وربط الأخطاء في `bootstrap/app.php` | ✅ |
| متغيرات `MONITOR_*` في `.env` و `.env.example` | ✅ (`MONITOR_CLEAR_TOKEN` غير موجود) |
| واجهات `monitor/api/*` | ✅ جُرّبت محلياً على سيرفر PHP مؤقت: `status`, `overview`, `laravel-logs`, `laravel-log-files` كلها 200 |
| الدومين `https://shipping-erp.test` | ❌ لا يفتح على هذا الجهاز (`No such host`) |
| تسجيل النظام في الـ Hub | 🟡 مضاف في `HubSystemSeeder` و `config/systems.php` (غير محفوظ في git) |
| نظام الترخيص | ❌ غير موجود (`/api/license/status` يرجع 404) |
| السيرفر `https://erp.intellij-app.com` | ❔ لم يُفحص |

---

## 2. قراءة اللوجات والأخطاء

### 2.1 التشغيل المحلي

1. في Herd اربط مجلد `D:\Shipping-ERP` حتى يعمل `shipping-erp.test` (أو من داخل المجلد `herd link shipping-erp` ثم `herd secure shipping-erp`).
2. من `D:\Monitor\hub` سجّل النظام:

```powershell
php artisan db:seed --class=HubSystemSeeder
```

> الـ seeder يستخدم `updateOrCreate`، فيعيد كتابة أي تعديل يدوي على الأنظمة المذكورة فيه.

3. افتح الـ Hub: صفحة **Logs** ← اختر `Shipping ERP (Local)`.

### 2.2 ما الذي يُقرأ

| المصدر | المسار على النظام | الواجهة |
|---|---|---|
| لوج Laravel | `storage/logs/laravel*.log` | `GET /monitor/api/laravel-logs?level=ERROR&search=&page=1&per_page=25` |
| قائمة الملفات | | `GET /monitor/api/laravel-log-files` |
| الطلبات والأخطاء والمهام | `storage/logs/monitor/*.log` | `GET /monitor/api/logs?date=&type=exception` |
| التنبيهات | `storage/logs/monitor/alerts.log` | `GET /monitor/api/alerts` |
| الملخص | | `GET /monitor/api/overview` |

`overview` المحلي حجمه حوالي 50KB، والـ Hub يطلبه من كل نظام في كل دورة.

### 2.3 تفريغ اللوجات من الـ Hub

نفس القيمة السرية على الطرفين، وبدونها يرفض النظام الطلب:

```env
# Shipping-ERP
MONITOR_CLEAR_TOKEN=قيمة-طويلة-عشوائية
# Monitor Hub
HUB_CLEAR_TOKEN=نفس-القيمة
```

---

## 3. تفعيل الترخيص

Shipping-ERP لا يحتوي نظام ترخيص. النسخة المرجعية في `D:\shipping`.

### 3.1 أصلح هذه المشاكل قبل النقل

استنتجتها من قراءة الكود، ولم أجرّبها تشغيلياً.

| # | المشكلة | الأثر | الإصلاح |
|---|---|---|---|
| 1 | كلمة مرور الأدمن مكتوبة نصاً في `AdminLicenseController` وتُقبل من رابط الصفحة | أي شخص يرى الكود أو سجلات السيرفر يستطيع إصدار تراخيص | احذفها، وانقل الإصدار إلى الـ Hub خلف تسجيل دخول. غيّر كلمة المرور إن كانت مستعملة بمكان آخر |
| 2 | البصمة (fingerprint) تُحسب من الجهاز الذي **يُصدر** المفتاح | مفتاح صادر من جهازك يُرفض على الاستضافة، وأمر `license:generate` يحسبها بدون `SERVER_SOFTWARE` فلا تطابق بصمة الويب | خذ البصمة من السيرفر الهدف ومرّرها للمولّد (`--fingerprint=`) |
| 3 | المفتاح مشفّر بـ `APP_KEY` | المفتاح لا يعمل إلا على نظام له نفس `APP_KEY` الذي أصدره | استخدم توقيع بمفتاح عام/خاص (Ed25519): الخاص في الـ Hub فقط والعام في النظام |
| 4 | `LICENSE_SECRET_KEY` له قيمة افتراضية معروفة | يمكن تزوير التوقيع إن لم يُضبط | لا قيمة افتراضية، ويتوقف التفعيل إن كان فارغاً |
| 5 | مفتاح الكاش `current_license_{domain}` لكن المسح على `current_license` | بعد التفعيل أو الإلغاء تبقى الحالة القديمة حتى ساعة | وحّد المفتاح |
| 6 | لا يوجد migration لجدول `licenses` | النشر على قاعدة بيانات جديدة يفشل | اكتب migration |

### 3.2 ملفات النقل

```text
app/Services/LicenseService.php
app/Models/License.php
app/Http/Controllers/LicenseController.php
app/Http/Middleware/CheckLicense.php
app/Helpers/LicenseHelper.php          + إضافته في composer.json (autoload.files)
app/Console/Commands/GenerateLicense.php
config/license.php
resources/js/Pages/License/Activate.vue
resources/js/Pages/License/Status.vue
database/migrations/xxxx_create_licenses_table.php   (جديد)
```

ثم:

1. في `bootstrap/app.php` أضف alias: `'check.license' => \App\Http\Middleware\CheckLicense::class` (Laravel 12، لا يوجد `Kernel.php`).
2. انقل مسارات `/license/*` إلى `routes/web.php`، ومسار `/api/license/status` الذي يقرأه الـ Hub. ملف `routes/api.php` يحتاج تسجيله في `withRouting(api: ...)` لأنه غير مسجّل حالياً.
3. أضف `check.license` على مجموعة المسارات المحمية.
4. ابدأ بـ `LICENSE_ENABLED=false`، وفعّله بعد نجاح التفعيل حتى لا يُقفل النظام على المستخدمين.

الحقول التي يقرأها الـ Hub من `/api/license/status`:

```json
{
  "license": { "activated": true, "valid": true, "type": "standard", "expires_at": "2027-01-01 00:00:00", "days_remaining": 13, "domain": "erp.intellij-app.com" },
  "server": { "domain": "erp.intellij-app.com", "fingerprint": "..." }
}
```

---

## 4. التفعيل على الاستضافة

### 4.1 على سيرفر Shipping-ERP

1. ارفع الكود (`app/Monitor`, `config/monitor.php`, `resources/views/monitor`, `bootstrap/`).
2. اضبط `.env`:

```env
APP_ENV=production
APP_DEBUG=false
SESSION_LIFETIME=43200

MONITOR_ENABLED=true
MONITOR_PROJECT_NAME="Shipping ERP"
MONITOR_CORS_ORIGIN=https://عنوان-الـHub
MONITOR_API_MIDDLEWARE=throttle:120,1
MONITOR_CLEAR_TOKEN=قيمة-طويلة-عشوائية
```

> `SESSION_LIFETIME` في المشروع حالياً `525600` (سنة). المعتمد 30 يوماً = `43200`.

3. نفّذ:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
```

4. تأكد أن `storage/logs` قابل للكتابة، وأن الـ cron يشغّل `php artisan schedule:run`.

### 4.2 احمِ واجهات المونيتور (ضروري)

الواجهات حالياً **بدون أي مصادقة**، وتعرض لوج Laravel كاملاً لأي شخص يعرف الرابط. `throttle` و CORS لا يمنعان القراءة المباشرة. اختر أحد الحلين قبل فتحها على الإنترنت:

- **الأبسط:** السماح لـ `/monitor/*` من IP سيرفر الـ Hub فقط (nginx/Apache).
- **الأفضل:** middleware يتحقق من هيدر `X-Monitor-Token` على كل الواجهات، ويرسله الـ Hub لكل نظام (توكن مختلف لكل نظام).

صفحة `/monitor/dashboard` تحتاج نفس الحماية.

### 4.3 على الـ Hub

1. فعّل `Shipping ERP (Production)` من صفحة إدارة الأنظمة بعد نجاح الفحص:

```powershell
curl.exe -s https://erp.intellij-app.com/monitor/api/status
```

2. **لا تنشر الـ Hub على الإنترنت بوضعه الحالي:** لا يوجد تسجيل دخول، وأي زائر يستطيع إضافة وحذف الأنظمة، وتفريغ اللوجات، وتشغيل `migrate` (و `migrate:fresh` إن لم يكن `APP_ENV=production`).

### 4.4 بعد التفعيل

- [ ] `/monitor/api/status` يرد 200 من الـ Hub ويُرفض من غيره
- [ ] خطأ تجريبي يظهر في صفحة Logs
- [ ] حالة الترخيص تظهر في صفحة Activations
- [ ] تسجيل دخول المستخدمين العادي يعمل

---

## 5. اقتراحات التحسين

### أولوية عالية (أمان وأساسيات)

1. تسجيل دخول للـ Hub (جلسة 30 يوماً، حالياً `SESSION_LIFETIME=120`).
2. توكن لكل نظام على واجهات المونيتور.
3. إصلاح مشاكل الترخيص في 3.1.
4. إخفاء البيانات الحساسة (كلمات مرور، توكنات) من اللوج قبل إرساله.

### مميزات جديدة

5. **سحب دوري بالـ scheduler:** حالياً لا يوجد، فالبيانات تُجلب فقط عند فتح الصفحة.
6. **تنبيهات Telegram / واتساب** عند سقوط نظام، أو أخطاء جديدة، أو قرب انتهاء ترخيص أو استضافة.
7. **سجل تاريخي ونسبة التشغيل (uptime)** ورسوم لزمن الاستجابة والأخطاء.
8. **تجميع الأخطاء المتكررة:** خطأ واحد مع عدد مرات ظهوره وأول وآخر مرة، وحالة "تم الحل".
9. **إصدار وتجديد التراخيص من الـ Hub**، مربوطاً بصفحة العملاء الموجودة.
10. **صحة السيرفر:** مساحة القرص، انتهاء SSL والدومين، آخر نسخة احتياطية، آخر تشغيل للـ cron، رقم نسخة الكود المنشور.
11. **موديل المونيتور كـ Composer package** بدل النسخ: هو منسوخ على 7 مشاريع، وأي إصلاح يتكرر 7 مرات.

### الأداء

12. سحب `overview` بالتوازي (`Http::pool`) كما في `LicenseActivationPoller`؛ حالياً نظام بعد نظام، وكل نظام متوقف يؤخّر الصفحة حتى 12 ثانية.

### التصميم

13. لوحة رئيسية تعرض المشاكل أولاً: الأنظمة المتوقفة، ثم الأخطاء الجديدة، ثم التراخيص القريبة من الانتهاء.
14. بطاقة لكل مشروع تجمع نسخه (Local / Production) بدل بطاقات منفصلة.
15. صفحة لوجات موحّدة لكل الأنظمة، مع فلترة بالمستوى والوقت، وفتح تفاصيل الـ stack trace ونسخه.
16. وضع فاتح/داكن، وتناسق على الموبايل، وتحديث تلقائي مع وقت آخر تحديث.

### ترتيب مقترح

الأمان (1-2) ← ربط Shipping-ERP على الإنتاج ← الترخيص (3) ← السحب الدوري والتنبيهات (5-6) ← التصميم (13-16).
