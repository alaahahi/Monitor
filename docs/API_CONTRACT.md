# عقد الـ API — ما يجب أن يردّه كل نظام طرفي

المصدر المرجعي في الكود: موديل `App\Monitor` داخل مشروع shipping.

كل الاستجابات JSON، ويفضّل بدون مصادقة (أو خلف VPN).

الحقول المشتركة في كل رد:

```json
{
  "project": "Shipping ERP",
  "hostname": "server-1",
  "environment": "production",
  "server_time": "2026-07-16T10:00:00+00:00"
}
```

`MONITOR_PROJECT_NAME` في `.env` لكل نظام يجب أن يكون **فريداً** — يستخدمه Hub للعرض والتمييز.

---

## 1. Overview (الأهم للـ Hub)

```http
GET /monitor/api/overview?date=YYYY-MM-DD&alert_limit=50
```

### الاستجابة المتوقعة

```json
{
  "project": "Shipping ERP",
  "hostname": "...",
  "environment": "production",
  "server_time": "...",
  "date": "2026-07-16",
  "available_dates": ["2026-07-16", "2026-07-15"],
  "status": {
    "database": "shipping_db",
    "threads_connected": 15,
    "threads_running": 2,
    "connections": 120000,
    "max_used_connections": 40,
    "memory": "52.0MB",
    "uptime": 86400
  },
  "metrics": {
    "summary": {
      "total_requests": 500,
      "avg_response_ms": 180.5,
      "slow_requests_count": 4,
      "failed_requests_count": 1,
      "exceptions_count": 2,
      "queue_jobs_count": 10,
      "queue_failed_count": 0,
      "scheduler_runs": 3,
      "threads_connected": 15,
      "max_connections_today": 42
    },
    "requests_per_minute": { "labels": [], "values": [] },
    "memory_trend": { "labels": [], "values": [] },
    "slow_requests": [],
    "slow_queries": [],
    "exceptions": [],
    "queue_jobs": [],
    "scheduler_history": []
  },
  "alerts": [
    {
      "type": "alert",
      "metric": "response_time_ms",
      "value": 8120,
      "threshold": 5000,
      "url": "https://.../api/totalInfo",
      "route": null,
      "timestamp": "..."
    }
  ],
  "laravel_logs": {
    "file": "laravel.log",
    "available_files": [{ "file": "laravel.log", "size": 12345, "modified": "..." }],
    "recent": [
      {
        "timestamp": "2026-07-16 12:00:00",
        "channel": "local",
        "level": "ERROR",
        "message": "...",
        "raw": "..."
      }
    ],
    "levels": { "ERROR": 2, "INFO": 10 },
    "total_matched": 12
  }
}
```

### استخدام Hub

- بطاقة حالة النظام: `status.threads_connected`, `status.memory`, `ok` من HTTP
- ملخص اليوم: `metrics.summary`
- شريط تنبيهات موحّد: ادمج `alerts` من كل الأنظمة مع `system_id`
- أخطاء Laravel: `laravel_logs.recent` حيث `level === ERROR`

---

## 2. Status (صحي خفيف)

```http
GET /monitor/api/status
```

أسرع من overview — مفيد لـ heartbeat كل 30 ثانية بدون تحميل ملفات كبيرة.

---

## 3. Metrics

```http
GET /monitor/api/metrics?date=YYYY-MM-DD
```

نفس كتلة `metrics` بدون status/alerts.

---

## 4. Alerts

```http
GET /monitor/api/alerts?limit=100
```

```json
{ "count": 5, "alerts": [ ... ] }
```

---

## 5. Monitor JSONL logs

```http
GET /monitor/api/logs?date=YYYY-MM-DD&type=exception&limit=500
```

`type` اختياري: `request` | `exception` | `queue` | `queue_failed` | `schedule`

---

## 6. Dates

```http
GET /monitor/api/dates
```

```json
{ "dates": ["2026-07-16", "2026-07-15"] }
```

---

## 7. Laravel Logs

```http
GET /monitor/api/laravel-logs?file=laravel.log&level=ERROR&search=&limit=50
GET /monitor/api/laravel-log-files
```

إذا رجع **404**: الموديل على السيرفر قديم — أعد رفع ملفات Monitor من shipping.

---

## 8. Alias

```http
GET /monitor/status   → نفس status API
GET /monitor/dashboard → واجهة محلية للنظام (اختياري للـ Hub)
```

---

## 9. قواعد التعامل مع الفشل في الـ Hub

| الحالة | سلوك Hub |
|--------|----------|
| HTTP 200 | `ok: true` + حفظ snapshot |
| Timeout | `ok: false`, `error: "timeout"` |
| HTTP 5xx / 404 | `ok: false`, `error: "http_404"` |
| JSON غير صالح | `ok: false`, `error: "invalid_json"` |
| CORS من المتصفح | انقل الطلب إلى backend Hub |

لا تحذف النظام من القائمة عند فشل مؤقت — اعرضه أحمر مع آخر snapshot ناجح إن وُجد.

---

## 10. اختبار يدوي قبل الإضافة للـ Hub

```bash
curl -s "https://SYSTEM/monitor/api/overview" | head
curl -s "https://SYSTEM/monitor/api/status"
curl -s "https://SYSTEM/monitor/api/laravel-logs?level=ERROR&limit=5"
```

يجب أن ترى `project` و `status` و/أو `entries`.
