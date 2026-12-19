@extends('layouts.hub')

@section('title', $system['name'] ?? 'تفاصيل النظام')

@section('content')
@php
    $ok = (bool) ($result['ok'] ?? false);
    $summary = data_get($result, 'metrics.summary', []);
    $status = $result['status'] ?? [];
    $threads = $status['threads_connected'] ?? data_get($summary, 'threads_connected');
    $points = fn (string $key) => array_map(fn ($row) => ['label' => $row['label'], 'value' => $row[$key]], $series);
    $disk = data_get($record?->health, 'disk_used_percent');
@endphp

<div class="topbar">
    <div>
        <div class="meta" style="margin-bottom:6px;"><a href="{{ route('hub.dashboard') }}">← اللوحة</a></div>
        <h1>{{ $system['name'] }}</h1>
        <div class="meta">{{ $result['project'] ?? '—' }} · {{ $result['hostname'] ?? '—' }} · {{ $result['environment'] ?? '—' }}</div>
    </div>
    <div class="actions">
        <span class="pill {{ $ok ? 'ok' : 'bad' }}">{{ $ok ? 'Online' : 'Offline' }}</span>
        <a class="btn btn-ghost" href="{{ $result['dashboard_url'] ?? ($system['base_url'].'/monitor/dashboard') }}" target="_blank" rel="noopener">لوحة النظام</a>
        <a class="btn" href="{{ route('hub.system', ['slug' => $system['id'], 'tab' => $tab]) }}">تحديث</a>
    </div>
</div>

@if(!empty($result['error']))
    <div class="flash bad">خطأ الاتصال: {{ $result['error'] }}</div>
@endif

<div class="stats">
    <div class="stat"><div class="label">Threads</div><div class="value" style="font-size:1.25rem;">{{ $threads === null || $threads === '' ? '—' : $threads }}</div></div>
    <div class="stat"><div class="label">Memory</div><div class="value" style="font-size:1.25rem;">{{ $status['memory'] ?? '—' }}</div></div>
    <div class="stat"><div class="label">طلبات</div><div class="value" style="font-size:1.25rem;">{{ $summary['total_requests'] ?? '—' }}</div></div>
    <div class="stat"><div class="label">متوسط</div><div class="value" style="font-size:1.25rem;">{{ isset($summary['avg_response_ms']) ? number_format((float)$summary['avg_response_ms'],0).'ms' : '—' }}</div></div>
</div>

<div class="tabs">
    <a href="{{ route('hub.system', [$system['id'], 'tab' => 'overview']) }}" class="{{ $tab === 'overview' ? 'active' : '' }}">Overview</a>
    <a href="{{ route('hub.performance', ['system' => $system['id']]) }}">الأداء</a>
    <a href="{{ route('hub.system', [$system['id'], 'tab' => 'alerts']) }}" class="{{ $tab === 'alerts' ? 'active' : '' }}">Alerts</a>
    <a href="{{ route('hub.system', [$system['id'], 'tab' => 'logs']) }}" class="{{ $tab === 'logs' ? 'active' : '' }}">Laravel Logs</a>
</div>

@if($tab === 'overview')
    @include('hub.partials.advice')

    <div class="section-head">
        <h2>الرسوم البيانية</h2>
        <div class="seg" role="group" aria-label="الفترة">
            @foreach(\App\Services\HubStats::RANGES as $value => $text)
                <a href="{{ route('hub.system', [$system['id'], 'range' => $value]) }}" class="{{ $range === $value ? 'active' : '' }}">{{ $text }}</a>
            @endforeach
        </div>
    </div>
    <div class="cols">
        <div class="panel">
            <h2>زمن الاستجابة <span class="meta">(ms)</span></h2>
            <x-chart :points="$points('latency')" unit="ms" label="زمن الاستجابة"/>
        </div>
        <div class="panel">
            <h2>نسبة التشغيل <span class="meta">(%)</span></h2>
            <x-chart :points="$points('uptime')" unit="%" type="bars" tone="ok" :max="100" label="نسبة التشغيل"/>
        </div>
        <div class="panel">
            <h2>الطلبات</h2>
            <x-chart :points="$points('requests')" unit="طلب" type="bars" label="عدد الطلبات"/>
        </div>
        <div class="panel">
            <h2>الأخطاء البرمجية (Exceptions)</h2>
            <x-chart :points="$points('exceptions')" unit="خطأ" type="bars" tone="bad" label="عدد الأخطاء"/>
        </div>
    </div>

    @if($outages)
        <div class="panel">
            <h2>فترات التوقف</h2>
            <table>
                <thead><tr><th>من</th><th>إلى</th><th>المدة</th><th>السبب</th></tr></thead>
                <tbody>
                    @foreach($outages as $outage)
                        <tr>
                            <td class="meta">{{ $outage['from']->format('m/d H:i') }}</td>
                            <td class="meta">{{ $outage['to']?->format('m/d H:i') ?? 'مستمر' }}</td>
                            <td>{{ (int) $outage['from']->diffInMinutes($outage['to'] ?? now()) }} دقيقة</td>
                            <td class="mono">{{ \Illuminate\Support\Str::limit($outage['error'] ?? '—', 90) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="panel">
        <h2>ملخص</h2>
        <div class="kv">
            <div><div class="k">Driver</div><div>{{ $status['driver'] ?? '—' }}</div></div>
            <div><div class="k">Database</div><div>{{ $status['database'] ?? '—' }}</div></div>
            <div><div class="k">Slow requests</div><div>{{ $summary['slow_requests_count'] ?? 0 }}</div></div>
            <div><div class="k">Exceptions</div><div>{{ $summary['exceptions_count'] ?? 0 }}</div></div>
            <div><div class="k">Queue failed</div><div>{{ $summary['queue_failed_count'] ?? 0 }}</div></div>
            <div><div class="k">Base URL</div><div class="mono">{{ $system['base_url'] }}</div></div>
        </div>
        @if(!empty($record?->health) || $record?->ssl_expires_at)
            <h2 style="margin:16px 0 10px;">صحة السيرفر</h2>
            @if($disk !== null)
                <div class="meta" style="margin-bottom:4px;">القرص {{ $disk }}%</div>
                <div class="meter {{ $disk >= 90 ? 'bad' : ($disk >= 75 ? 'warn' : '') }}" style="margin-bottom:12px;"><i style="width: {{ min(100, max(0, $disk)) }}%"></i></div>
            @endif
            <div class="kv">
                @foreach(['disk_used_percent' => 'القرص المستخدم %', 'disk_free' => 'المساحة الفارغة', 'php' => 'PHP', 'laravel' => 'Laravel', 'commit' => 'نسخة الكود', 'scheduler_last_run' => 'آخر تشغيل للـ cron', 'last_backup' => 'آخر نسخة احتياطية'] as $key => $text)
                    <div><div class="k">{{ $text }}</div><div>{{ data_get($record->health, $key) ?? '—' }}</div></div>
                @endforeach
                <div><div class="k">انتهاء SSL</div><div>{{ $record->ssl_expires_at?->format('Y-m-d') ?? '—' }}</div></div>
            </div>
        @endif
    </div>
@endif

@if($tab === 'alerts')
    <div class="panel">
        <h2>تنبيهات النظام</h2>
        @if(!$alertsPage || $alertsPage->total() === 0)
            <div class="empty">لا توجد تنبيهات</div>
        @else
            <table>
                <thead><tr><th>الوقت</th><th>المقياس</th><th>القيمة</th><th>الحد</th><th>المصدر</th></tr></thead>
                <tbody>
                    @foreach($alertsPage as $alert)
                        <tr>
                            <td>{{ $alert['timestamp'] ?? '—' }}</td>
                            <td>{{ $alert['metric'] ?? '—' }}</td>
                            <td>{{ $alert['value'] ?? '—' }}</td>
                            <td>{{ $alert['threshold'] ?? '—' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($alert['url'] ?? ($alert['route'] ?? '—'), 50) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('hub.partials.pagination', ['paginator' => $alertsPage])
        @endif
    </div>
@endif

@if($tab === 'logs')
    <div class="panel">
        <div class="topbar" style="margin-bottom:12px;">
            <h2 style="margin:0;">Laravel Logs</h2>
            <form method="get" class="toolbar" style="margin:0;">
                <input type="hidden" name="tab" value="logs">
                <div class="field"><label>Level</label>
                    <select name="level">
                        @foreach(['ERROR','WARNING','INFO','DEBUG','ALL'] as $lvl)
                            <option value="{{ $lvl }}" @selected(request('level','ERROR')===$lvl)>{{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>بحث</label><input type="text" name="search" value="{{ request('search') }}"></div>
                <button class="btn" type="submit">فلترة</button>
            </form>
        </div>

        @if($logError)
            <div class="flash bad">{{ $logError }}</div>
        @elseif(empty($logsPayload['entries']))
            <div class="empty">لا توجد سجلات مطابقة</div>
        @else
            <table>
                <thead><tr><th>الوقت</th><th>Level</th><th>الرسالة</th></tr></thead>
                <tbody>
                    @foreach($logsPayload['entries'] as $entry)
                        <tr>
                            <td class="meta">{{ $entry['timestamp'] ?? '—' }}</td>
                            <td><span class="pill {{ strtoupper($entry['level'] ?? '') === 'ERROR' ? 'bad' : 'warn' }}">{{ $entry['level'] ?? '—' }}</span></td>
                            <td>{{ \Illuminate\Support\Str::limit($entry['message'] ?? ($entry['raw'] ?? '—'), 180) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @php
                $logsPaginator = new \Illuminate\Pagination\LengthAwarePaginator(
                    $logsPayload['entries'] ?? [],
                    (int) ($logsPayload['total'] ?? 0),
                    (int) ($logsPayload['per_page'] ?? 20),
                    (int) ($logsPayload['page'] ?? 1),
                    ['path' => request()->url(), 'query' => request()->query()]
                );
            @endphp
            @include('hub.partials.pagination', ['paginator' => $logsPaginator])
        @endif

        <form method="post" action="{{ route('hub.logs.clear') }}" class="toolbar" style="margin-top:16px;" onsubmit="return confirm('تأكيد تفريغ اللوغات لهذا النظام؟')">
            @csrf
            <input type="hidden" name="system" value="{{ $system['id'] }}">
            <label class="check"><input type="checkbox" name="targets[]" value="laravel" checked> Laravel</label>
            <label class="check"><input type="checkbox" name="targets[]" value="monitor" checked> Monitor JSONL</label>
            <label class="check"><input type="checkbox" name="targets[]" value="alerts"> Alerts</label>
            <button class="btn btn-danger" type="submit">تفريغ اللوغات</button>
        </form>
    </div>
@endif
@endsection
