<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Monitor Hub'); ?> — <?php echo e(config('app.name', 'Monitor Hub')); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0a1018;
            --bg-2: #101826;
            --panel: #141e2e;
            --panel-2: #1a2538;
            --border: #2a3a52;
            --text: #edf2f7;
            --muted: #8fa3bf;
            --ok: #3dd68c;
            --bad: #f07178;
            --warn: #e6b450;
            --accent: #39bae6;
            --accent-2: #59c2ff;
            --sidebar: #0d1522;
            --radius: 10px;
            --shadow: 0 8px 24px rgba(0,0,0,.28);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif;
            background:
                radial-gradient(900px 420px at 100% -10%, rgba(57,186,230,.12), transparent 55%),
                radial-gradient(700px 380px at 0% 100%, rgba(61,214,140,.06), transparent 50%),
                var(--bg);
            color: var(--text);
        }
        a { color: inherit; text-decoration: none; }
        .shell { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
        .sidebar {
            background: linear-gradient(180deg, var(--sidebar), #0b121c);
            border-left: 1px solid var(--border);
            padding: 20px 14px;
            position: sticky; top: 0; height: 100vh;
        }
        .brand { padding: 8px 10px 22px; }
        .brand-name { font-size: 1.15rem; font-weight: 700; letter-spacing: .2px; }
        .brand-sub { color: var(--muted); font-size: .8rem; margin-top: 4px; }
        .side-nav { display: grid; gap: 4px; }
        .side-nav a {
            display: flex; align-items: center; gap: 10px;
            padding: 11px 12px; border-radius: 8px; color: var(--muted);
            transition: background .15s, color .15s;
        }
        .side-nav a:hover, .side-nav a.active {
            background: rgba(57,186,230,.12); color: var(--text);
        }
        .side-nav .dot {
            width: 8px; height: 8px; border-radius: 50%; background: currentColor; opacity: .7;
        }
        .main { padding: 22px 22px 48px; min-width: 0; }
        .topbar {
            display: flex; flex-wrap: wrap; gap: 12px;
            align-items: center; justify-content: space-between;
            margin-bottom: 18px;
        }
        .topbar h1 { margin: 0; font-size: 1.35rem; font-weight: 700; }
        .meta { color: var(--muted); font-size: .9rem; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            background: #0d6efd; color: #fff; border: 0; border-radius: 8px;
            padding: 9px 14px; cursor: pointer; font: inherit; font-size: .9rem;
            transition: filter .15s, transform .15s;
        }
        .btn:hover { filter: brightness(1.08); }
        .btn:active { transform: translateY(1px); }
        .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
        .btn-danger { background: #b42318; }
        .btn-warn { background: #9a6700; }
        .btn-sm { padding: 6px 10px; font-size: .8rem; }
        .stats {
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px; margin-bottom: 18px;
        }
        .stat {
            background: var(--panel); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 14px 16px; box-shadow: var(--shadow);
        }
        .stat .label { color: var(--muted); font-size: .82rem; }
        .stat .value { font-size: 1.55rem; font-weight: 700; margin-top: 4px; }
        .stat.ok .value { color: var(--ok); }
        .stat.bad .value { color: var(--bad); }
        .stat.warn .value { color: var(--warn); }
        .panel {
            background: var(--panel); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 14px 16px; margin-bottom: 16px;
            box-shadow: var(--shadow);
        }
        .panel h2 { margin: 0 0 12px; font-size: 1rem; }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
            gap: 12px;
        }
        .card {
            background: var(--panel-2); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 14px; position: relative; overflow: hidden;
            transition: border-color .15s, transform .15s;
        }
        .card:hover { border-color: var(--accent); transform: translateY(-2px); }
        .card::before {
            content: ""; position: absolute; inset: 0 auto 0 0; width: 3px;
            background: var(--accent-color, var(--accent));
        }
        .card-head { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
        .card-head h3 { margin: 0; font-size: 1rem; }
        .pill {
            font-size: .72rem; font-weight: 700; padding: 3px 9px; border-radius: 999px;
        }
        .pill.ok { background: rgba(61,214,140,.15); color: var(--ok); }
        .pill.bad { background: rgba(240,113,120,.15); color: var(--bad); }
        .pill.warn { background: rgba(230,180,80,.15); color: var(--warn); }
        .kv { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: .86rem; }
        .kv > div { background: rgba(10,16,24,.55); border-radius: 8px; padding: 8px 10px; }
        .kv .k { color: var(--muted); font-size: .72rem; margin-bottom: 2px; }
        .badge {
            display: inline-block; padding: 2px 8px; border-radius: 999px;
            font-size: .72rem; border: 1px solid var(--border); background: #132033;
        }
        .flash {
            padding: 10px 12px; border-radius: 8px; margin-bottom: 14px; font-size: .9rem;
        }
        .flash.ok { background: rgba(61,214,140,.12); border: 1px solid rgba(61,214,140,.35); color: #b8f0d3; }
        .flash.bad { background: rgba(240,113,120,.12); border: 1px solid rgba(240,113,120,.35); color: #ffc9cb; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: end; margin-bottom: 14px; }
        .field { display: grid; gap: 4px; }
        .field label { color: var(--muted); font-size: .78rem; }
        input, select, textarea {
            background: #0c1420; border: 1px solid var(--border); color: var(--text);
            border-radius: 8px; padding: 9px 11px; font: inherit; font-size: .9rem;
        }
        textarea { min-height: 84px; resize: vertical; }
        .form-grid { display: grid; gap: 12px; }
        .form-grid.two { grid-template-columns: 1fr 1fr; }
        table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        th, td { padding: 10px 8px; border-bottom: 1px solid var(--border); text-align: right; vertical-align: top; }
        th { color: var(--muted); font-weight: 600; white-space: nowrap; }
        .tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 14px; }
        .tabs a {
            padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border); color: var(--muted);
        }
        .tabs a.active { background: rgba(57,186,230,.14); color: var(--text); border-color: var(--accent); }
        .pager {
            display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between;
            margin-top: 14px; color: var(--muted); font-size: .85rem;
        }
        .pager .links { display: flex; gap: 6px; flex-wrap: wrap; }
        .pager a, .pager span.current {
            padding: 6px 10px; border-radius: 7px; border: 1px solid var(--border);
        }
        .pager span.current { background: rgba(57,186,230,.16); color: var(--text); }
        .empty { color: var(--muted); text-align: center; padding: 36px 12px; }
        .error-line {
            margin-top: 8px; color: #ffc9cb; font-size: .8rem;
            background: rgba(240,113,120,.12); border-radius: 8px; padding: 8px 10px;
        }
        .actions { display: flex; gap: 6px; flex-wrap: wrap; }
        .mono { font-family: ui-monospace, Consolas, monospace; direction: ltr; text-align: left; }
        .check { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
        @media (max-width: 980px) {
            .shell { grid-template-columns: 1fr; }
            .sidebar { position: relative; height: auto; border-left: 0; border-bottom: 1px solid var(--border); }
            .side-nav { grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); }
            .stats { grid-template-columns: 1fr 1fr; }
            .form-grid.two { grid-template-columns: 1fr; }
        }
        @media (max-width: 560px) {
            .stats { grid-template-columns: 1fr; }
            .main { padding: 14px 12px 36px; }
        }
    </style>
    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-name">Monitor Hub</div>
            <div class="brand-sub">مراقبة مركزية للأنظمة</div>
        </div>
        <nav class="side-nav">
            <a href="<?php echo e(route('hub.dashboard')); ?>" class="<?php echo e(request()->routeIs('hub.dashboard') ? 'active' : ''); ?>"><span class="dot"></span>لوحة المراقبة</a>
            <a href="<?php echo e(route('hub.activations')); ?>" class="<?php echo e(request()->routeIs('hub.activations') || request()->routeIs('hub.licenses.*') ? 'active' : ''); ?>"><span class="dot"></span>التفعيلات والتراخيص</a>
            <a href="<?php echo e(route('hub.alerts')); ?>" class="<?php echo e(request()->routeIs('hub.alerts') ? 'active' : ''); ?>"><span class="dot"></span>التنبيهات</a>
            <a href="<?php echo e(route('hub.logs')); ?>" class="<?php echo e(request()->routeIs('hub.logs') ? 'active' : ''); ?>"><span class="dot"></span>Laravel Logs</a>
            <a href="<?php echo e(route('hub.systems.index')); ?>" class="<?php echo e(request()->routeIs('hub.systems.*') ? 'active' : ''); ?>"><span class="dot"></span>إدارة الأنظمة</a>
            <a href="<?php echo e(route('hub.settings')); ?>" class="<?php echo e(request()->routeIs('hub.settings*') ? 'active' : ''); ?>"><span class="dot"></span>الإعدادات</a>
        </nav>
    </aside>
    <main class="main">
        <?php if(session('success')): ?>
            <div class="flash ok"><?php echo e(session('success')); ?></div>
        <?php endif; ?>
        <?php if(session('error')): ?>
            <div class="flash bad"><?php echo e(session('error')); ?></div>
        <?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>
</div>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\Monitor\hub\resources\views/layouts/hub.blade.php ENDPATH**/ ?>