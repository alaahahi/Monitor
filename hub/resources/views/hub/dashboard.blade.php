@extends('layouts.hub')

@section('title', 'لوحة المراقبة')
@section('refresh', 60)

@section('content')
@php
    $totals = $snapshot['totals'] ?? ['total' => 0, 'online' => 0, 'offline' => 0];
    $polledAt = $snapshot['polled_at'] ?? null;
    $uptimes = collect($history)->pluck('uptime')->filter(fn ($v) => $v !== null);
    $all = $projects->flatten(1);
    $withAlerts = $all->filter(fn ($s) => ($s['ok'] ?? false) && ($s['alerts_count'] ?? 0) > 0)->count();
    $healthy = max(0, $totals['online'] - $withAlerts);
    $points = fn (string $key) => array_map(fn ($row) => ['label' => $row['label'], 'value' => $row[$key]], $series);
@endphp

<div class="topbar">
    <div>
        <h1>لوحة المراقبة</h1>
        <div class="meta">
            آخر تحديث:
            {{ $polledAt ? \Illuminate\Support\Carbon::parse($polledAt)->timezone(config('app.timezone'))->format('Y-m-d H:i:s') : '—' }}
        </div>
    </div>
    <div class="actions">
        <a class="btn" href="{{ route('hub.dashboard', ['refresh' => 1]) }}">تحديث الآن</a>
        <a class="btn btn-ghost" href="{{ route('hub.systems.create') }}">+ نظام</a>
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="label">الأنظمة المفعّلة</div><div class="value">{{ $totals['total'] }}</div></div>
    <div class="stat ok"><div class="label">تعمل</div><div class="value">{{ $totals['online'] }}</div></div>
    <div class="stat {{ $totals['offline'] ? 'bad' : 'ok' }}"><div class="label">متوقفة</div><div class="value">{{ $totals['offline'] }}</div></div>
    <div class="stat"><div class="label">نسبة التشغيل 24 ساعة</div><div class="value">{{ $uptimes->isEmpty() ? '—' : round($uptimes->avg(), 1).'%' }}</div></div>
    <div class="stat warn"><div class="label">تنبيهات حديثة</div><div class="value">{{ count($snapshot['alerts'] ?? []) }}</div></div>
</div>

@include('hub.partials.advice')

<div class="section-head">
    <h2>الرسوم البيانية</h2>
    <div class="seg" role="group" aria-label="الفترة">
        @foreach(\App\Services\HubStats::RANGES as $value => $text)
            <a href="{{ route('hub.dashboard', ['range' => $value]) }}" class="{{ $range === $value ? 'active' : '' }}">{{ $text }}</a>
        @endforeach
    </div>
</div>

<div class="cols wide">
    <div class="panel">
        <h2>متوسط زمن استجابة المواقع <span class="meta">(ms)</span></h2>
        <x-chart :points="$points('latency')" unit="ms" label="زمن الاستجابة"/>
    </div>
    <div class="panel">
        <h2>حالة الأنظمة</h2>
        <x-donut caption="نظام" :segments="[
            ['label' => 'سليم', 'value' => $healthy, 'tone' => 'ok'],
            ['label' => 'عليه تنبيهات', 'value' => $withAlerts, 'tone' => 'warn'],
            ['label' => 'متوقف', 'value' => $totals['offline'], 'tone' => 'bad'],
        ]"/>
    </div>
</div>

<div class="cols">
    <div class="panel">
        <h2>نسبة التشغيل <span class="meta">(%)</span></h2>
        <x-chart :points="$points('uptime')" unit="%" type="bars" tone="ok" :max="100" label="نسبة التشغيل"/>
    </div>
    <div class="panel">
        <h2>الطلبات على المواقع</h2>
        <x-chart :points="$points('requests')" unit="طلب" type="bars" tone="accent" label="عدد الطلبات"/>
    </div>
</div>

<div class="panel">
    <h2>الأخطاء (exceptions) على المواقع</h2>
    <x-chart :points="$points('exceptions')" unit="خطأ" type="bars" tone="bad" label="عدد الأخطاء"/>
</div>

@if($all->count() > 1)
<div class="panel">
    <h2>مقارنة المواقع</h2>
    <table>
        <thead><tr><th>الموقع</th><th>الحالة</th><th>تشغيل 24 ساعة</th><th>الاستجابة</th><th>أخطاء مفتوحة</th><th>القرص</th><th>SSL</th><th>التفعيل</th></tr></thead>
        <tbody>
            @foreach($all->sortBy(fn ($s) => [(int) $s['ok'], $history[$s['db_id'] ?? 0]['uptime'] ?? 101]) as $row)
                @php
                    $id = $row['db_id'] ?? 0;
                    $record = $records[$id] ?? null;
                    $uptime = $history[$id]['uptime'] ?? null;
                    $ms = $latency[$id] ?? null;
                    $errors = (int) ($openErrors[$id] ?? 0);
                    $disk = data_get($record?->health, 'disk_used_percent');
                    $ssl = $record?->ssl_expires_at ? (int) floor(now()->diffInDays($record->ssl_expires_at, false)) : null;
                    $left = $record ? \App\Services\ServerActivation::daysLeft($record) : null;
                @endphp
                <tr>
                    <td><a href="{{ route('hub.system', $row['system_id']) }}">{{ $row['name'] }}</a></td>
                    <td><span class="pill {{ $row['ok'] ? 'ok' : 'bad' }}">{{ $row['ok'] ? 'يعمل' : 'متوقف' }}</span></td>
                    <td class="num">{{ $uptime === null ? '—' : $uptime.'%' }}</td>
                    <td class="num">{{ $ms === null ? '—' : number_format($ms).'ms' }}</td>
                    <td class="num">{{ $errors }}</td>
                    <td class="num">{{ $disk === null ? '—' : $disk.'%' }}</td>
                    <td class="num">{{ $ssl === null ? '—' : $ssl.' يوم' }}</td>
                    <td>{{ $record?->activation_block ? 'مغلق' : ($left === null ? '—' : ($left < 0 ? 'منتهي' : $left.' يوم')) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

@if($slowest->isNotEmpty())
<div class="panel">
    <h2>أبطأ المواقع آخر 24 ساعة</h2>
    <ul class="ranks">
        @foreach($slowest as $row)
            <li>
                <a href="{{ route('hub.performance', ['system' => $row['system']->slug]) }}">{{ $row['system']->name }}</a>
                <div class="meter {{ $row['latency'] >= 1500 ? 'bad' : ($row['latency'] >= 700 ? 'warn' : '') }}"><i style="width: {{ max(3, round($row['latency'] * 100 / max(1, $slowest->max('latency')))) }}%"></i></div>
                <strong class="num">{{ number_format($row['latency']) }}ms</strong>
            </li>
        @endforeach
    </ul>
</div>
@endif

@if($topErrors->isNotEmpty())
<div class="panel">
    <h2>أحدث الأخطاء غير المحلولة</h2>
    <table>
        <thead><tr><th>النظام</th><th>الخطأ</th><th>التكرار</th><th>آخر ظهور</th></tr></thead>
        <tbody>
            @foreach($topErrors as $error)
                <tr>
                    <td><span class="badge">{{ $error->system?->name ?? '—' }}</span></td>
                    <td class="mono">{{ \Illuminate\Support\Str::limit($error->message, 110) }}</td>
                    <td>{{ $error->occurrences }}</td>
                    <td class="meta">{{ $error->last_seen_at }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div style="margin-top:10px;"><a class="btn btn-ghost btn-sm" href="{{ route('hub.errors') }}">كل الأخطاء</a></div>
</div>
@endif

@if($dueServers->isNotEmpty())
<div class="panel">
    <h2>تفعيل سيرفرات منتهٍ أو قريب</h2>
    <table>
        <tbody>
            @foreach($dueServers as $server)
                @php $left = \App\Services\ServerActivation::daysLeft($server); @endphp
                <tr>
                    <td><strong>{{ $server->name }}</strong></td>
                    <td><span class="pill {{ $left < 0 ? 'bad' : 'warn' }}">{{ $left < 0 ? 'منتهي منذ '.abs($left).' يوم' : 'متبقي '.$left.' يوم' }}</span></td>
                    <td><a class="btn btn-ghost btn-sm" href="{{ route('hub.servers') }}">تجديد</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

@if($all->count() > 1)
<div class="section-head">
    <h2>المواقع</h2>
    <div class="actions">
        <div class="seg" role="group" aria-label="تصفية المواقع">
            <button type="button" class="active" data-filter="all">الكل</button>
            <button type="button" data-filter="problem">فيها مشاكل</button>
        </div>
        <input type="search" placeholder="ابحث باسم الموقع…" data-card-search aria-label="ابحث باسم الموقع">
    </div>
</div>
@endif

@forelse($projects as $projectKey => $systems)
    <section data-group>
    <h2 style="font-size:1.02rem; margin:22px 0 12px;">{{ $templates[$projectKey]['name'] ?? $projectKey }} <span class="meta">({{ $systems->count() }})</span></h2>
    <div class="grid">
        @foreach($systems as $system)
            @php
                $summary = data_get($system, 'metrics.summary', []);
                $status = $system['status'] ?? [];
                $ok = (bool) ($system['ok'] ?? false);
                $avgMs = $summary['avg_response_ms'] ?? null;
                $hasAlerts = ($system['alerts_count'] ?? 0) > 0;
                $past = $history[$system['db_id'] ?? 0] ?? ['uptime' => null, 'beats' => [], 'latency' => []];
                $record = $records[$system['db_id'] ?? 0] ?? null;
                $disk = data_get($record?->health, 'disk_used_percent');
                $sslDays = $record?->ssl_expires_at ? (int) floor(now()->diffInDays($record->ssl_expires_at, false)) : null;
            @endphp
            <a data-name="{{ mb_strtolower($system['name'].' '.$system['base_url']) }}" data-problem="{{ ! $ok || $hasAlerts ? 1 : 0 }}" class="card {{ $ok ? '' : 'down' }}" href="{{ route('hub.system', $system['system_id']) }}" style="--accent-color: {{ $system['color'] ?? '#7c6cff' }}">
                <div class="card-head">
                    <div class="actions" style="flex-wrap:nowrap;">
                        <div class="avatar">{{ mb_strtoupper(mb_substr($system['name'], 0, 1)) }}</div>
                        <div>
                            <h3>{{ $system['name'] }}</h3>
                            <div class="meta">{{ $system['environment'] ?? parse_url($system['base_url'], PHP_URL_HOST) }}</div>
                        </div>
                    </div>
                    <span class="pill {{ $ok ? ($hasAlerts ? 'warn' : 'ok') : 'bad' }}">
                        {{ $ok ? ($hasAlerts ? 'تنبيهات' : 'يعمل') : 'متوقف' }}
                    </span>
                </div>
                <div class="kv">
                    <div><div class="k">طلبات اليوم</div><div>{{ $summary['total_requests'] ?? '—' }}</div></div>
                    <div><div class="k">متوسط الاستجابة</div><div>{{ $avgMs === null ? '—' : number_format((float) $avgMs).'ms' }}</div></div>
                    <div><div class="k">الذاكرة</div><div>{{ $status['memory'] ?? '—' }}</div></div>
                    <div><div class="k">SSL</div><div>{{ $sslDays === null ? '—' : $sslDays.' يوم' }}</div></div>
                </div>
                @if($disk !== null)
                    <div class="meta" style="margin:12px 0 4px;">القرص {{ $disk }}%</div>
                    <div class="meter {{ $disk >= 90 ? 'bad' : ($disk >= 75 ? 'warn' : '') }}"><i style="width: {{ min(100, max(0, $disk)) }}%"></i></div>
                @endif
                @if($past['beats'])
                    <div class="beats" style="margin-top:12px;" title="آخر الفحوصات">
                        @foreach($past['beats'] as $beat)<i class="{{ $beat ? '' : 'bad' }}"></i>@endforeach
                    </div>
                @endif
                <div class="card-foot">
                    <div>
                        <div class="meta">تشغيل 24 ساعة</div>
                        <strong>{{ $past['uptime'] === null ? 'لا يوجد سجل' : $past['uptime'].'%' }}</strong>
                    </div>
                    <x-spark :values="$past['latency']" />
                </div>
                @if(!empty($system['error']))
                    <div class="error-line">{{ \Illuminate\Support\Str::limit($system['error'], 110) }}</div>
                @endif
            </a>
        @endforeach
    </div>
    </section>
@empty
    <div class="empty">لا توجد أنظمة مفعّلة. <a href="{{ route('hub.systems.index') }}">إدارة الأنظمة</a></div>
@endforelse
@endsection
