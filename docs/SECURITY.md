# الأمان — Monitor Hub

## 1. واقع الـ Agent الحالي

موديل المراقبة في الأنظمة الطرفيات يعرض API **بدون auth افتراضياً** لتسهيل الربط المركزي.

هذا مناسب لـ:

- شبكة داخلية / VPN
- سيرفرات محمية بـ firewall

**غير مناسب** لتعريض `/monitor/api/*` على الإنترنت العام بدون حماية — قد تحتوي اللوغات على بيانات حساسة.

---

## 2. توصيات للإنتاج

### على كل نظام طرفي

1. قيّد الوصول لـ `/monitor/*` بـ IP الـ Hub فقط (nginx/apache allowlist).
2. أو ضع:

```env
MONITOR_API_MIDDLEWARE=throttle:120,1
MONITOR_CORS_ORIGIN=https://monitor-hub.your-domain.com
```

3. لا تترك `MONITOR_CORS_ORIGIN=*` إذا كانت اللوحة على الإنترنت العام.

### على الـ Hub

1. لوحة الـ Hub محمية بـ login (أو Basic Auth خلف VPN).
2. الاستدعاءات للأنظمة تتم من **سيرفر Hub** وليس من متصفح المستخدم النهائي.
3. لا تخزّن كلمات مرور أنظمة — لا تحتاجها إذا الـ API عام/شبكي.
4. سجلات الـ Hub نفسها: لا تطبع كامل `raw` Laravel logs في ملفات عامة.

---

## 3. HTTPS

استخدم HTTPS لكل `base_url`.  
إذا كان هناك شهادة داخلية، اضبط HTTP client في Poller لقبولها بحذر أو استخدم CA صحيح.

---

## 4. أسرار

لا تضع في git:

- `config/systems.json` الحقيقي إن احتوى عناوين داخلية حساسة (اختياري)
- أي توكنات إشعارات Telegram/Slack → `.env` فقط

---

## 5. مبدأ الحد الأدنى من الصلاحيات

Hub يحتاج فقط:

```http
GET /monitor/api/overview
GET /monitor/api/status
GET /monitor/api/laravel-logs
GET /monitor/api/alerts
```

لا يحتاج كتابة، لا يحتاج DB، لا يحتاج SSH.
