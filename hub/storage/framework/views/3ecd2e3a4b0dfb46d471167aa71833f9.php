<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__env->yieldContent('title', 'مراقبة الأنظمة المركزية'); ?> — <?php echo e(config('app.name')); ?></title>
    <style>
        :root {
            --bg: #0b1220;
            --bg-elevated: #121a2b;
            --bg-card: #162033;
            --border: #243049;
            --text: #e8eef9;
            --muted: #94a3b8;
            --ok: #22c55e;
            --bad: #ef4444;
            --warn: #f59e0b;
            --accent: #38bdf8;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            background: radial-gradient(1200px 600px at 80% -10%, #1a2744 0%, var(--bg) 55%);
            color: var(--text);
            min-height: 100vh;
        }
        a { color: inherit; text-decoration: none; }
        .wrap { max-width: 1280px; margin: 0 auto; padding: 24px 16px 48px; }
        .header {
            display: flex; flex-wrap: wrap; gap: 16px;
            align-items: center; justify-content: space-between;
            margin-bottom: 24px;
        }
        .header h1 { margin: 0; font-size: 1.45rem; font-weight: 700; }
        .meta { color: var(--muted); font-size: 0.9rem; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            background: #1d4ed8; color: #fff; border: 0;
            border-radius: 8px; padding: 10px 16px; cursor: pointer;
            font-size: 0.95rem;
        }
        .btn:hover { filter: brightness(1.08); }
        .btn-ghost {
            background: transparent; border: 1px solid var(--border); color: var(--text);
        }
        .stats {
            display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px; margin-bottom: 20px;
        }
        .stat {
            background: var(--bg-elevated); border: 1px solid var(--border);
            border-radius: 12px; padding: 14px 16px;
        }
        .stat .label { color: var(--muted); font-size: 0.85rem; }
        .stat .value { font-size: 1.6rem; font-weight: 700; margin-top: 4px; }
        .stat.online .value { color: var(--ok); }
        .stat.offline .value { color: var(--bad); }
        .alerts {
            background: var(--bg-elevated); border: 1px solid var(--border);
            border-radius: 12px; padding: 14px 16px; margin-bottom: 20px;
        }
        .alerts h2 { margin: 0 0 12px; font-size: 1rem; }
        .alert-row {
            display: grid; grid-template-columns: 120px 1fr auto;
            gap: 10px; padding: 8px 0; border-top: 1px solid var(--border);
            font-size: 0.9rem;
        }
        .badge {
            display: inline-block; padding: 2px 8px; border-radius: 999px;
            font-size: 0.75rem; background: #1e293b; border: 1px solid var(--border);
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 14px;
        }
        .card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: 14px; padding: 16px; transition: border-color .15s, transform .15s;
            position: relative; overflow: hidden;
        }
        .card:hover { border-color: #3b82f6; transform: translateY(-2px); }
        .card::before {
            content: ""; position: absolute; inset: 0 auto 0 0; width: 4px;
            background: var(--accent-color, var(--accent));
        }
        .card-head {
            display: flex; justify-content: space-between; align-items: flex-start;
            gap: 8px; margin-bottom: 12px;
        }
        .card-head h3 { margin: 0; font-size: 1.05rem; }
        .status-pill {
            font-size: 0.75rem; font-weight: 700; padding: 4px 10px; border-radius: 999px;
        }
        .status-pill.ok { background: rgba(34,197,94,.15); color: var(--ok); }
        .status-pill.bad { background: rgba(239,68,68,.15); color: var(--bad); }
        .kv { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 0.88rem; }
        .kv div {
            background: rgba(15,23,42,.55); border-radius: 8px; padding: 8px 10px;
        }
        .kv .k { color: var(--muted); font-size: 0.75rem; margin-bottom: 2px; }
        .error-line {
            margin-top: 10px; color: #fecaca; font-size: 0.82rem;
            background: rgba(239,68,68,.12); border-radius: 8px; padding: 8px 10px;
        }
        .empty { color: var(--muted); text-align: center; padding: 40px 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 10px 8px; border-bottom: 1px solid var(--border); text-align: right; }
        th { color: var(--muted); font-weight: 600; }
        .nav {
            display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px;
        }
        .nav a {
            padding: 8px 12px; border: 1px solid var(--border); border-radius: 8px;
            color: var(--muted); font-size: 0.9rem;
        }
        .nav a.active, .nav a:hover { color: var(--text); border-color: #3b82f6; }
        .flash {
            background: rgba(34,197,94,.12); border: 1px solid rgba(34,197,94,.35);
            color: #bbf7d0; padding: 10px 12px; border-radius: 8px; margin-bottom: 16px;
        }
        .form-card {
            background: var(--bg-elevated); border: 1px solid var(--border);
            border-radius: 12px; padding: 18px; max-width: 720px;
        }
        .form-grid { display: grid; gap: 12px; }
        .form-grid.two { grid-template-columns: 1fr 1fr; }
        label { display: block; color: var(--muted); font-size: 0.82rem; margin-bottom: 4px; }
        input[type=text], input[type=url], input[type=number], input[type=color], select, textarea {
            width: 100%; background: #0f172a; border: 1px solid var(--border); color: var(--text);
            border-radius: 8px; padding: 10px 12px; font-size: 0.95rem;
        }
        textarea { min-height: 80px; resize: vertical; }
        .check { display: flex; align-items: center; gap: 8px; color: var(--text); margin-top: 18px; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 16px; }
        .btn-danger { background: #b91c1c; }
        .btn-sm { padding: 6px 10px; font-size: 0.82rem; }
        .group-title {
            margin: 22px 0 10px; font-size: 1rem; color: var(--accent);
            display: flex; align-items: center; gap: 8px;
        }
        .hint { color: var(--muted); font-size: 0.85rem; margin-top: 6px; }
        .error-text { color: #fecaca; font-size: 0.8rem; margin-top: 4px; }
        @media (max-width: 720px) {
            .stats { grid-template-columns: 1fr; }
            .alert-row { grid-template-columns: 1fr; }
            .kv { grid-template-columns: 1fr; }
            .form-grid.two { grid-template-columns: 1fr; }
        }
    </style>
    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body>
    <div class="wrap">
        <nav class="nav">
            <a href="<?php echo e(route('hub.dashboard')); ?>" class="<?php echo e(request()->routeIs('hub.dashboard') ? 'active' : ''); ?>">لوحة المراقبة</a>
            <a href="<?php echo e(route('hub.systems.index')); ?>" class="<?php echo e(request()->routeIs('hub.systems.*') ? 'active' : ''); ?>">إدارة الأنظمة / الروابط</a>
        </nav>
        <?php if(session('success')): ?>
            <div class="flash"><?php echo e(session('success')); ?></div>
        <?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </div>
    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\Monitor\hub\resources\views/layouts/hub.blade.php ENDPATH**/ ?>