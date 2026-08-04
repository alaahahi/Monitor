@extends('layouts.hub')

@section('title', 'لوحة المراقبة')

@section('content')
@php
    $totals = $snapshot['totals'] ?? ['total' => 0, 'online' => 0, 'offline' => 0];
    $alerts = array_slice($snapshot['alerts'] ?? [], 0, 8);
    $polledAt = $snapshot['polled_at'] ?? null;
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
        <a class="btn btn-ghost" href="{{ route('hub.licenses.create') }}">+ ترخيص</a>
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="label">الأنظمة المفعّلة</div><div class="value">{{ $totals['total'] }}</div></div>
    <div class="stat ok"><div class="label">Online</div><div class="value">{{ $totals['online'] }}</div></div>
    <div class="stat bad"><div class="label">Offline</div><div class="value">{{ $totals['offline'] }}</div></div>
    <div class="stat warn"><div class="label">تنبيهات حديثة</div><div class="value">{{ count($snapshot['alerts'] ?? []) }}</div></div>
</div>

@if(count($alerts) > 0)
<div class="panel">
    <h2>تنبيهات عاجلة</h2>
    <table>
        <thead>
            <tr><th>النظام</th><th>المقياس</th><th>القيمة / الحد</th><th>الوقت</th></tr>
        </thead>
        <tbody>
            @foreach($alerts as $alert)
                <tr>
                    <td><span class="badge" style="border-color:{{ $alert['system_color'] ?? '#39bae6' }}">{{ $alert['system_name'] ?? '—' }}</span></td>
                    <td>{{ $alert['metric'] ?? 'alert' }}</td>
                    <td>{{ $alert['value'] ?? '—' }} / {{ $alert['threshold'] ?? '—' }}</td>
                    <td class="meta">{{ $alert['timestamp'] ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div style="margin-top:10px;"><a class="btn btn-ghost btn-sm" href="{{ route('hub.alerts') }}">كل التنبيهات</a></div>
</div>
@endif

@if($systemsPage->total() === 0)
    <div class="empty">لا توجد أنظمة مفعّلة. <a href="{{ route('hub.systems.index') }}">إدارة الأنظمة</a></div>
@else
    <div class="grid">
        @foreach($systemsPage as $system)
            @php
                $summary = data_get($system, 'metrics.summary', []);
                $status = $system['status'] ?? [];
                $ok = (bool) ($system['ok'] ?? false);
                $avgMs = $summary['avg_response_ms'] ?? null;
                $threads = $status['threads_connected'] ?? data_get($summary, 'threads_connected');
                $hasAlerts = ($system['alerts_count'] ?? 0) > 0;
            @endphp
            <a class="card" href="{{ route('hub.system', $system['system_id']) }}" style="--accent-color: {{ $system['color'] ?? '#39bae6' }}">
                <div class="card-head">
                    <div>
                        <h3>{{ $system['name'] }}</h3>
                        <div class="meta">{{ $system['project'] ?? ($system['project_key'] ?? '—') }}</div>
                    </div>
                    <span class="pill {{ $ok ? ($hasAlerts ? 'warn' : 'ok') : 'bad' }}">
                        {{ $ok ? ($hasAlerts ? 'تنبيهات' : 'Online') : 'Offline' }}
                    </span>
                </div>
                <div class="kv">
                    <div><div class="k">Threads</div><div>{{ $threads === null || $threads === '' ? '—' : $threads }}</div></div>
                    <div><div class="k">Memory</div><div>{{ $status['memory'] ?? '—' }}</div></div>
                    <div><div class="k">طلبات اليوم</div><div>{{ $summary['total_requests'] ?? '—' }}</div></div>
                    <div>
                        <div class="k">متوسط الاستجابة</div>
                        <div>
                            @if($avgMs === null) —
                            @elseif($avgMs >= 1000) {{ number_format($avgMs / 1000, 2) }}s
                            @else {{ number_format((float) $avgMs, 0) }}ms
                            @endif
                        </div>
                    </div>
                    <div><div class="k">تنبيهات</div><div>{{ $system['alerts_count'] ?? 0 }}</div></div>
                    <div><div class="k">Latency</div><div>{{ $system['latency_ms'] !== null ? $system['latency_ms'].'ms' : '—' }}</div></div>
                </div>
                @if(!empty($system['error']))
                    <div class="error-line">{{ \Illuminate\Support\Str::limit($system['error'], 110) }}</div>
                @endif
            </a>
        @endforeach
    </div>
    @include('hub.partials.pagination', ['paginator' => $systemsPage])
@endif
@endsection
