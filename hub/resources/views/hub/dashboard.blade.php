@extends('layouts.hub')

@section('title', 'مراقبة الأنظمة المركزية')

@section('content')
    @php
        $totals = $snapshot['totals'] ?? ['total' => 0, 'online' => 0, 'offline' => 0];
        $systems = $snapshot['systems'] ?? [];
        $alerts = array_slice($snapshot['alerts'] ?? [], 0, 10);
        $polledAt = $snapshot['polled_at'] ?? null;
    @endphp

    <div class="header">
        <div>
            <h1>مراقبة الأنظمة المركزية</h1>
            <div class="meta">
                آخر تحديث:
                {{ $polledAt ? \Illuminate\Support\Carbon::parse($polledAt)->timezone(config('app.timezone'))->format('Y-m-d H:i:s') : '—' }}
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn" href="{{ route('hub.dashboard', ['refresh' => 1]) }}">تحديث الآن</a>
            <a class="btn btn-ghost" href="{{ route('hub.systems.index') }}">إدارة الروابط</a>
            <a class="btn btn-ghost" href="{{ route('hub.api.snapshot', ['refresh' => 1]) }}" target="_blank">JSON</a>
        </div>
    </div>

    <div class="stats">
        <div class="stat">
            <div class="label">إجمالي الأنظمة</div>
            <div class="value">{{ $totals['total'] }}</div>
        </div>
        <div class="stat online">
            <div class="label">Online</div>
            <div class="value">{{ $totals['online'] }}</div>
        </div>
        <div class="stat offline">
            <div class="label">Offline</div>
            <div class="value">{{ $totals['offline'] }}</div>
        </div>
    </div>

    @if(count($alerts) > 0)
        <div class="alerts">
            <h2>تنبيهات عاجلة</h2>
            @foreach($alerts as $alert)
                <div class="alert-row">
                    <span class="badge" style="border-color: {{ $alert['system_color'] ?? '#38bdf8' }};">
                        {{ $alert['system_name'] ?? $alert['system_id'] ?? '—' }}
                    </span>
                    <span>
                        <strong>{{ $alert['metric'] ?? 'alert' }}</strong>
                        — قيمة {{ $alert['value'] ?? '—' }}
                        @if(isset($alert['threshold']))
                            / حد {{ $alert['threshold'] }}
                        @endif
                        @if(!empty($alert['url']))
                            <span class="meta"> · {{ \Illuminate\Support\Str::limit($alert['url'], 60) }}</span>
                        @endif
                    </span>
                    <span class="meta">{{ $alert['timestamp'] ?? '' }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if(count($systems) === 0)
        <div class="empty">
            لا توجد أنظمة مفعّلة.
            <a href="{{ route('hub.systems.index') }}">أضف أو فعّل URL من إدارة الأنظمة</a>.
        </div>
    @else
        <div class="grid">
            @foreach($systems as $system)
                @php
                    $summary = data_get($system, 'metrics.summary', []);
                    $status = $system['status'] ?? [];
                    $ok = (bool) ($system['ok'] ?? false);
                    $avgMs = $summary['avg_response_ms'] ?? null;
                @endphp
                <a class="card" href="{{ route('hub.system', $system['system_id']) }}"
                   style="--accent-color: {{ $system['color'] ?? '#38bdf8' }}">
                    <div class="card-head">
                        <div>
                            <h3>{{ $system['name'] }}</h3>
                            <div class="meta">{{ $system['project'] ?? $system['hostname'] ?? '—' }}</div>
                        </div>
                        <span class="status-pill {{ $ok ? 'ok' : 'bad' }}">
                            {{ $ok ? 'Online' : 'Offline' }}
                        </span>
                    </div>

                    <div class="kv">
                        <div>
                            <div class="k">Threads</div>
                            <div>
                                @php
                                    $threads = $status['threads_connected'] ?? data_get($summary, 'threads_connected');
                                @endphp
                                {{ $threads === null || $threads === '' ? '—' : $threads }}
                            </div>
                        </div>
                        <div>
                            <div class="k">Memory</div>
                            <div>{{ $status['memory'] ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="k">طلبات اليوم</div>
                            <div>{{ $summary['total_requests'] ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="k">متوسط الاستجابة</div>
                            <div>
                                @if($avgMs === null)
                                    —
                                @elseif($avgMs >= 1000)
                                    {{ number_format($avgMs / 1000, 2) }}s
                                @else
                                    {{ number_format((float) $avgMs, 0) }}ms
                                @endif
                            </div>
                        </div>
                        <div>
                            <div class="k">تنبيهات</div>
                            <div>{{ $system['alerts_count'] ?? 0 }}</div>
                        </div>
                        <div>
                            <div class="k">Latency</div>
                            <div>{{ $system['latency_ms'] !== null ? $system['latency_ms'].'ms' : '—' }}</div>
                        </div>
                    </div>
                    @if(!empty($status['driver']))
                        <div class="meta" style="margin-top:8px;">
                            DB: {{ $status['driver'] }}
                            @if(($status['supported'] ?? true) === false)
                                · Threads غير مدعوم على هذا السائق
                            @endif
                            @if(!empty($status['error']))
                                · {{ \Illuminate\Support\Str::limit($status['error'], 80) }}
                            @endif
                        </div>
                    @endif

                    @if(!empty($system['error']))
                        <div class="error-line">{{ \Illuminate\Support\Str::limit($system['error'], 120) }}</div>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
@endsection
