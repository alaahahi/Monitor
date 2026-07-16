# المعمارية — Monitor Hub

## 1. مبدأ التصميم

| الطبقة | المسؤولية |
|--------|-----------|
| **Agent (موديل في كل نظام)** | يجمع telemetry محلياً → JSONL + Laravel logs → يعرض API |
| **Hub (هذا المشروع)** | يستدعي APIs الأنظمة → يوحّد → يعرض لوحة مركزية |

- Hub **لا** يثبّت middleware على الأنظمة الأخرى.
- Hub **لا** يحتاج وصول DB للأنظمة.
- كل نظام يبقى مستقلاً؛ لو سقط نظام واحد، الباقي يظهر طبيعي.

---

## 2. تدفق البيانات

```mermaid
flowchart LR
  subgraph Agents
    A1[Shipping Monitor API]
    A2[CMS Monitor API]
    A3[Other Laravel Apps]
  end

  subgraph Hub
    R[Systems Registry]
    P[Poller Service]
    C[Cache / Snapshot]
    UI[Central Dashboard]
  end

  R --> P
  P -->|HTTP GET overview| A1
  P -->|HTTP GET overview| A2
  P -->|HTTP GET overview| A3
  P --> C
  C --> UI
```

### دورة polling المقترحة

1. Hub يقرأ قائمة الأنظمة من `config/systems.json` (أو جدول DB).
2. لكل نظام: `GET {base_url}/monitor/api/overview?date=YYYY-MM-DD` مع timeout 8–15 ثانية.
3. النتائج تُخزَّن في cache (Redis/file/array) كمفتاح `hub:snapshot:{system_id}`.
4. الواجهة تقرأ من Hub API الداخلي فقط — لا تستدعي الأنظمة مباشرة من المتصفح (أفضل للأمان والـ CORS).

> مرحلة MVP يمكن أن تستدعي الواجهة الأنظمة مباشرة من المتصفح إذا `MONITOR_CORS_ORIGIN=*`. لاحقاً انقل الاستدعاء إلى الـ backend.

---

## 3. حدود المسؤوليات

### Agent يفعل

- تسجيل الطلبات، الاستعلامات، الـ queue، الـ schedule، الاستثناءات
- تنبيهات محلية في `alerts.log`
- قراءة `laravel.log`
- API عام `/monitor/api/*`

### Hub يفعل

- تسجيل الأنظمة وإدارتها
- polling دوري + health (online / timeout / error)
- توحيد التنبيهات من كل الأنظمة في جدول واحد
- عرض Laravel ERROR من كل نظام في مكان واحد
- (اختياري) إشعارات Telegram/Slack عند خطر

### Hub لا يفعل

- لا يعدّل بيانات الأنظمة
- لا يشغّل migrations على مشاريع أخرى
- لا يعتمد على ملفات `storage/logs` للأنظمة عن بُعد (فقط HTTP API)

---

## 4. نموذج البيانات الداخلي للـ Hub

### System (تسجيل)

```json
{
  "id": "shipping",
  "name": "Shipping ERP",
  "base_url": "https://main.salam-jalal-co.intellij-app.com",
  "enabled": true,
  "poll_interval_sec": 60,
  "timeout_sec": 12,
  "tags": ["erp", "production"],
  "color": "#38bdf8"
}
```

### Snapshot (نتيجة آخر poll)

```json
{
  "system_id": "shipping",
  "ok": true,
  "http_status": 200,
  "latency_ms": 340,
  "polled_at": "2026-07-16T13:20:00+03:00",
  "project": "Shipping ERP",
  "hostname": "s12079.fra1.stableserver.net",
  "environment": "production",
  "status": { "threads_connected": 12, "memory": "48.5MB" },
  "metrics": { "summary": { "total_requests": 120, "avg_response_ms": 210 } },
  "alerts_count": 3,
  "error": null
}
```

---

## 5. اقتراح التقنيات

| الخيار | متى |
|--------|-----|
| **Laravel 10/11 + Vue/Inertia** | إذا الفريق معتاد Laravel (موصى به لتوحيد الستاك) |
| Laravel + Blade فقط | أسرع MVP بدون build frontend |
| Node/Express + Vue | إذا أردت Hub خفيف جداً بدون Eloquent |

**توصية:** Laravel خفيف + SQLite أو MySQL محلي للـ Hub فقط + Vue للوحة.

لا تحتاج نفس موديل Agent داخل Hub إلا إذا أردت مراقبة الـ Hub نفسه.

---

## 6. المجلدات المقترحة عند البناء

```text
Monitor/                    ← أنت هنا (docs أولاً)
  README.md
  docs/
  config/systems.example.json
  examples/

لاحقاً عند إنشاء التطبيق:
  app/
  config/systems.php
  resources/js/Pages/Hub/
  routes/web.php
  ...
```

---

## 7. علاقة هذا المجلد بـ shipping

| المشروع | الدور |
|---------|--------|
| `C:\xampp\htdocs\shipping` | مصدر موديل Agent + `MONITOR_INSTALL.md` |
| `C:\xampp\htdocs\Monitor` | مواصفات وبناء المشروع المركزي Hub |

انسخ الموديل من shipping إلى كل نظام تشغيلي.  
ابنِ الـ Hub هنا وفق `BUILD_PLAN.md`.
