# Monitor Hub — النظام المركزي لمراقبة كل الأنظمة

هذا المجلد مخصّص لبناء **مشروع مركزي واحد** يجمع بيانات المراقبة من كل أنظمة Laravel التي ثبّت عليها موديل `app/Monitor`.

كل نظام طرفي يعرض API عام تحت `/monitor/api/*`.  
المشروع المركزي **لا يكتب في قواعد بيانات الأنظمة** — يقرأ فقط عبر HTTP ويوحّد العرض.

---

## الفكرة باختصار

```text
┌─────────────┐   GET /monitor/api/overview   ┌──────────────────┐
│ Shipping    │ ─────────────────────────────► │                  │
└─────────────┘                                │   Monitor Hub    │
┌─────────────┐   GET /monitor/api/overview   │   (هذا المشروع)  │
│ CMS         │ ─────────────────────────────► │                  │
└─────────────┘                                │  لوحة واحدة        │
┌─────────────┐   GET /monitor/api/laravel-logs│  لكل الأنظمة     │
│ Contracts   │ ─────────────────────────────► │                  │
└─────────────┘                                └──────────────────┘
```

---

## الوثائق (اتبعها بالترتيب)

| # | الملف | الغرض |
|---|--------|--------|
| 1 | [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | المعمارية، المسؤوليات، ما يفعله Hub وما لا يفعله |
| 2 | [docs/API_CONTRACT.md](docs/API_CONTRACT.md) | عقد الـ API مع كل موديل طرفي (نقاط النهاية + الحقول) |
| 3 | [docs/SYSTEMS_REGISTRY.md](docs/SYSTEMS_REGISTRY.md) | كيف تسجّل الأنظمة في Hub |
| 4 | [docs/BUILD_PLAN.md](docs/BUILD_PLAN.md) | خطة بناء مرحلية (MVP → كامل) |
| 5 | [docs/UI_SPEC.md](docs/UI_SPEC.md) | مواصفات الواجهة المركزية |
| 6 | [docs/SECURITY.md](docs/SECURITY.md) | أمان الشبكة والـ CORS والوصول |
| 7 | [docs/CHECKLIST.md](docs/CHECKLIST.md) | قائمة تحقق قبل الإطلاق |

ملفات مساعدة:

- `config/systems.example.json` — نموذج تسجيل الأنظمة
- `examples/poll-overview.js` — مثال polling بسيط

---

## المتطلبات من كل نظام طرفي

قبل ربط أي نظام بـ Hub، يجب أن يكون مثبتاً عليه موديل المراقبة من مشروع shipping:

- المسار: `app/Monitor` + `config/monitor.php`
- الدليل: `shipping/docs/MONITOR_INSTALL.md`
- نسخ سريع: `shipping/scripts/copy-monitor-module.ps1`

تأكد أن هذه الروابط تعمل بدون مصادقة:

```http
GET https://SYSTEM_URL/monitor/api/overview
GET https://SYSTEM_URL/monitor/api/status
GET https://SYSTEM_URL/monitor/api/laravel-logs?level=ERROR&limit=30
```

وفي `.env` لكل نظام:

```env
MONITOR_ENABLED=true
MONITOR_PROJECT_NAME="اسم فريد للنظام"
MONITOR_CORS_ORIGIN=*
```

---

## ما سنبنيه هنا لاحقاً

1. تطبيق Laravel (أو Node) خفيف اسمه **Monitor Hub**
2. ملف/جدول `systems` فيه قائمة الـ URLs
3. خدمة `Poller` تسحب `overview` من كل نظام كل N ثوانٍ
4. لوحة Vue/Blade واحدة: حالة كل نظام + تنبيهات + Laravel errors
5. (اختياري) تخزين تاريخ محلي في SQLite/MySQL للـ Hub فقط

**ابدأ من:** [docs/BUILD_PLAN.md](docs/BUILD_PLAN.md)
