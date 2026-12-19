@php
    $navGroups = [
        'المراقبة' => [
            ['hub.dashboard', 'لوحة المراقبة', 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z', ['hub.dashboard', 'hub.system']],
            ['hub.performance', 'الأداء', 'M4 19h16M5 15l4-5 4 3 6-8', ['hub.performance']],
            ['hub.errors', 'الأخطاء المجمّعة', 'M12 3 2 20h20zM12 10v4M12 17h.01', ['hub.errors*']],
            ['hub.alerts', 'التنبيهات', 'M6 16V11a6 6 0 1 1 12 0v5l2 2H4zM10 21h4', ['hub.alerts']],
            ['hub.logs', 'Laravel Logs', 'M5 5h14M5 10h14M5 15h9M5 20h6', ['hub.logs']],
        ],
        'الإدارة' => [
            ['hub.servers', 'تفعيل السيرفرات', 'M12 3v9M6.5 6.5a8 8 0 1 0 11 0', ['hub.servers*']],
            ['hub.systems.index', 'إدارة الأنظمة', 'M4 5h16v6H4zM4 13h16v6H4zM8 8h.01M8 16h.01', ['hub.systems.*']],
            ['hub.settings', 'الإعدادات', 'M4 7h10M18 7h2M4 17h4M12 17h8M16 5v4M10 15v4', ['hub.settings*']],
        ],
    ];
    $openErrors = rescue(fn () => \App\Models\HubError::query()->whereNull('resolved_at')->count(), 0, false);
    $paletteSystems = rescue(fn () => \App\Models\HubSystem::query()->where('enabled', true)->orderBy('name')->get(['slug', 'name']), collect(), false);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Monitor Hub') — {{ config('app.name', 'Monitor Hub') }}</title>
    <script>document.documentElement.dataset.theme = localStorage.getItem('hub-theme') || 'dark';</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('hub/hub.css') }}?v={{ @filemtime(public_path('hub/hub.css')) }}">
    @stack('styles')
</head>
<body data-refresh="@yield('refresh', 0)">
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-mark">M</div>
            <div>
                <div class="brand-name">Monitor Hub</div>
                <div class="brand-sub">مراقبة مركزية للأنظمة</div>
            </div>
        </div>
        @foreach($navGroups as $label => $items)
            <div class="nav-label">{{ $label }}</div>
            <nav class="side-nav">
                @foreach($items as [$route, $text, $icon, $patterns])
                    <a href="{{ route($route) }}" class="{{ request()->routeIs(...$patterns) ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        {{ $text }}
                        @if($route === 'hub.errors' && $openErrors > 0)<span class="count">{{ $openErrors }}</span>@endif
                    </a>
                @endforeach
            </nav>
        @endforeach
    </aside>
    <main class="main">
        <div class="appbar">
            <button type="button" class="icon-btn menu-btn" data-menu aria-label="القائمة">☰</button>
            <button type="button" class="search-trigger" data-palette><span>ابحث عن نظام أو صفحة…</span><kbd>Ctrl K</kbd></button>
            <button type="button" class="icon-btn" data-theme-toggle aria-label="تبديل الوضع الفاتح والداكن">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M19 5l-1.5 1.5M6.500 17.500 5 19"/></svg>
            </button>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="icon-btn" aria-label="تسجيل الخروج" title="تسجيل الخروج ({{ auth()->user()?->email }})">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/></svg>
                </button>
            </form>
        </div>
        @if(session('success'))
            <div class="flash ok" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="flash bad" role="alert">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
</div>
<dialog class="palette" aria-label="بحث سريع">
    <input type="search" placeholder="اكتب للبحث…" autocomplete="off">
    <div class="palette-list">
        @foreach($navGroups as $items)
            @foreach($items as [$route, $text])
                <a href="{{ route($route) }}">{{ $text }}</a>
            @endforeach
        @endforeach
        @foreach($paletteSystems as $item)
            <a href="{{ route('hub.system', $item->slug) }}">نظام: {{ $item->name }}</a>
        @endforeach
    </div>
</dialog>
<script src="{{ asset('hub/hub.js') }}?v={{ @filemtime(public_path('hub/hub.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
