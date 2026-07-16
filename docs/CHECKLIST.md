# Checklist — قبل الإطلاق وبعد كل نظام جديد

## أ) جاهزية النظام الطرفي (Agent)

- [ ] نسخ موديل Monitor من `shipping` (سكربت أو يدوياً)
- [ ] تسجيل `MonitorServiceProvider` في `config/app.php`
- [ ] ربط `ExceptionMonitor` في `Handler.php`
- [ ] `.env`: `MONITOR_ENABLED=true`
- [ ] `.env`: `MONITOR_PROJECT_NAME="اسم فريد"`
- [ ] `.env`: `MONITOR_CORS_ORIGIN` مناسب للـ Hub
- [ ] `storage/logs/monitor` قابل للكتابة
- [ ] `GET /monitor/api/overview` يعمل
- [ ] `GET /monitor/api/status` يعمل
- [ ] `GET /monitor/api/laravel-logs` يعمل (ليس 404)
- [ ] لوحة محلية `/monitor/dashboard` تعرض بيانات منطقية (متوسط استجابة معقول)

## ب) تسجيل في الـ Hub

- [ ] إضافة السطر في `systems.json`
- [ ] `enabled: true`
- [ ] اختبار poll يدوي (curl أو `examples/poll-overview.js`)
- [ ] البطاقة تظهر Online في اللوحة المركزية

## ج) تشغيل الـ Hub

- [ ] مشروع hub منشأ حسب `BUILD_PLAN` المرحلة 1
- [ ] Poller يعمل (يدوي أو schedule)
- [ ] صفحة `/` تعرض كل الأنظمة
- [ ] صفحة التنبيهات الموحّدة تعمل
- [ ] صفحة Laravel Errors تعمل
- [ ] حماية دخول للوحة Hub (إنتاج)
- [ ] Firewall: فقط Hub يصل لـ `/monitor/api` على السيرفرات

## د) بعد الإطلاق

- [ ] مراجعة تنبيهات كاذبة (thresholds عالية جداً/منخفضة)
- [ ] تنظيف JSONL القديمة على الأنظمة: `php artisan monitor:clean`
- [ ] توثيق أي نظام بنسخة قديمة من الموديل (بدون laravel-logs)
