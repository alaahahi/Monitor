# تسجيل الأنظمة — Systems Registry

الـ Hub يعرف الأنظمة من ملف إعدادات (MVP) أو جدول قاعدة بيانات (لاحقاً).

---

## 1. ملف المثال

انظر: [`../config/systems.example.json`](../config/systems.example.json)

انسخه إلى:

```text
config/systems.json
```

(أو `storage/app/systems.json` إن فضّلت عدم وضعه في git — استخدم `.example` في الريبو.)

---

## 2. الحقول

| الحقل | مطلوب | الوصف |
|-------|--------|--------|
| `id` | نعم | معرّف ثابت لاتيني: `shipping`, `cms` |
| `name` | نعم | اسم العرض بالعربية/الإنجليزية |
| `base_url` | نعم | أصل الموقع بدون slash نهائي |
| `enabled` | نعم | `true/false` — إيقاف مؤقت بدون حذف |
| `poll_interval_sec` | لا | افتراضي 60 |
| `timeout_sec` | لا | افتراضي 12 |
| `tags` | لا | للفلترة في الواجهة |
| `color` | لا | لون البطاقة |
| `notes` | لا | ملاحظات داخلية |

المسارات تُبنى تلقائياً:

```text
{base_url}/monitor/api/overview
{base_url}/monitor/api/status
{base_url}/monitor/api/laravel-logs
```

---

## 3. مثال حقيقي (عدّل حسب أنظمتك)

```json
{
  "poll_defaults": {
    "interval_sec": 60,
    "timeout_sec": 12,
    "overview_path": "/monitor/api/overview",
    "status_path": "/monitor/api/status",
    "laravel_logs_path": "/monitor/api/laravel-logs"
  },
  "systems": [
    {
      "id": "shipping",
      "name": "Shipping ERP",
      "base_url": "https://main.salam-jalal-co.intellij-app.com",
      "enabled": true,
      "tags": ["erp", "production"],
      "color": "#38bdf8",
      "notes": "المصدر الأصلي لموديل Monitor"
    },
    {
      "id": "cms",
      "name": "CMS",
      "base_url": "https://cms.example.com",
      "enabled": false,
      "tags": ["cms"],
      "color": "#a78bfa",
      "notes": "فعّل بعد تثبيت الموديل"
    }
  ]
}
```

---

## 4. قواعد مهمة

1. **`MONITOR_PROJECT_NAME` في كل نظام** يجب أن يطابق تقريباً `name` أو يكون مميزاً — يظهر في JSON.
2. لا تضع slash في نهاية `base_url`.
3. استخدم HTTPS في الإنتاج.
4. الأنظمة المعطّلة `enabled: false` لا تُستدعى في الـ poller.
5. عند إضافة نظام جديد: اختبر الـ curl أولاً (انظر API_CONTRACT) ثم أضفه هنا.

---

## 5. مرحلة لاحقة — جدول DB

عندما يكبر العدد:

```text
systems
  id, name, base_url, enabled, poll_interval_sec, timeout_sec,
  tags JSON, color, last_ok_at, last_error, created_at, updated_at
```

إدارة من واجهة Admin داخل الـ Hub بدل تعديل JSON يدوياً.

---

## 6. متغيرات بيئة مقترحة للـ Hub

```env
HUB_SYSTEMS_CONFIG=config/systems.json
HUB_POLL_INTERVAL=60
HUB_HTTP_TIMEOUT=12
HUB_CACHE_DRIVER=file
```
