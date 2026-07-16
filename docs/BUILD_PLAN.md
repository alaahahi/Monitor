# خطة البناء — Monitor Hub

ابنِ على مراحل. لا تبدأ بالكود الكامل دفعة واحدة.

---

## المرحلة 0 — تجهيز (يوم 1)

- [ ] قراءة `ARCHITECTURE.md` و `API_CONTRACT.md`
- [ ] التأكد أن نظام واحد على الأقل (مثل Shipping) يرد على `/monitor/api/overview`
- [ ] نسخ `config/systems.example.json` → `config/systems.json` وتعبئة `base_url` الحقيقي
- [ ] تشغيل `examples/poll-overview.js` أو curl يدوي لكل نظام

**معيار النجاح:** تحصل على JSON فيه `project` و `metrics.summary` من نظام واحد على الأقل.

---

## المرحلة 1 — MVP (لوحة مركزية بسيطة)

### الهدف

صفحة واحدة تعرض بطاقة لكل نظام: Online / Offline + Threads + Memory + متوسط الاستجابة + عدد التنبيهات.

### خطوات البناء

1. إنشاء مشروع Laravel جديد داخل هذا المجلد (أو مجلد فرعي `hub/`):

```bash
cd C:\xampp\htdocs\Monitor
composer create-project laravel/laravel hub
```

2. إضافة:
   - `config/systems.php` يقرأ `systems.json`
   - `App\Services\MonitorPoller` — HTTP client يستدعي overview لكل نظام
   - `App\Http\Controllers\HubController` — صفحة dashboard
   - Route: `GET /` و `GET /api/hub/snapshot`

3. الواجهة (Blade أولاً مقبول):
   - شبكة بطاقات من نتيجة الـ poller
   - زر «تحديث الآن»
   - لون أحمر إذا `ok === false`

4. لا تخزّن تاريخ بعد — فقط آخر snapshot في cache/session.

**معيار النجاح:** تفتح `http://localhost/Monitor/hub/public` وترى كل الأنظمة المسجّلة.

---

## المرحلة 2 — تنبيهات و Laravel Logs موحّدة

- [ ] تبويب **Alerts**: دمج `alerts[]` من كل الأنظمة مع عمود `system`
- [ ] تبويب **Laravel Errors**: لكل نظام `GET .../laravel-logs?level=ERROR&limit=30`
- [ ] فلتر حسب النظام / المستوى
- [ ] تنسيق الوقت والقيم مثل لوحة shipping المحسّنة

**معيار النجاح:** خطأ ERROR في أي نظام يظهر في Hub خلال دقيقة.

---

## المرحلة 3 — Polling خلفية + تخزين

- [ ] `php artisan schedule:work` أو Job كل دقيقة يستدعي Poller
- [ ] حفظ آخر N snapshots في SQLite/MySQL للـ Hub فقط
- [ ] رسم بياني بسيط: أنظمة Down خلال 24 ساعة
- [ ] صفحة تفاصيل نظام: تعرض بيانات overview كاملة (مثل dashboard المحلي)

---

## المرحلة 4 — إشعارات وأمان

- [ ] Telegram/Slack عند: نظام down، أو `threads_connected` فوق حد، أو ERROR جديد
- [ ] حماية لوحة الـ Hub بـ login (الـ Hub نفسه محمي — APIs الطرفيات تبقى كما هي أو خلف VPN)
- [ ] قفل الشبكة: Hub فقط من IP داخلي يصل لـ `/monitor/api` على السيرفرات

---

## ترتيب الملفات المقترح داخل `hub/`

```text
hub/
  app/Services/MonitorPoller.php
  app/Services/SystemsRegistry.php
  app/Http/Controllers/HubDashboardController.php
  app/Http/Controllers/HubApiController.php
  config/systems.php
  storage/app/systems.json          ← أو config/systems.json
  resources/views/hub/dashboard.blade.php
  routes/web.php
```

---

## ما لا تضعه في المرحلة الأولى

- لا تعِد بناء موديل Agent داخل Hub
- لا تربط DB الأنظمة
- لا تبنِ package Composer قبل أن تعمل اللوحة
- لا تضف WebSockets — polling كافي في البداية

---

## بعد كل مرحلة

حدّث `CHECKLIST.md` ووثّق أي انحراف عن `API_CONTRACT` (مثلاً نظام قديم بدون `laravel-logs`).
