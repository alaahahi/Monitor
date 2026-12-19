@extends('layouts.hub')

@section('title', 'الأداء')

@section('content')
<div class="topbar">
    <div>
        <h1>الأداء</h1>
        <div class="meta">أين يقضي الموقع وقته: الصفحات والاستعلامات البطيئة، من سجل طلبات اليوم المختار.</div>
    </div>
    @if($system)
        <form method="get" class="toolbar" style="margin:0;">
            <div class="field"><label for="system">الموقع</label>
                <select name="system" id="system" onchange="this.form.submit()">
                    @foreach($systems as $item)
                        <option value="{{ $item->slug }}" @selected($item->is($system))>{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label for="date">اليوم</label>
                <input type="date" name="date" id="date" value="{{ $date }}" max="{{ now()->toDateString() }}" onchange="this.form.submit()">
            </div>
            <noscript><button class="btn" type="submit">عرض</button></noscript>
        </form>
    @endif
</div>

@if(! $system)
    <div class="empty">لا توجد أنظمة مفعّلة. <a href="{{ route('hub.systems.index') }}">إدارة الأنظمة</a></div>
@elseif($report['error'])
    <div class="flash bad">تعذر جلب سجل الطلبات من {{ $system->name }}: {{ $report['error'] }}</div>
@elseif(! $report['count'])
    <div class="empty">لا توجد طلبات مسجلة لـ {{ $system->name }} في {{ $date }}.</div>
@else
    @php $ms = fn ($v) => $v === null ? '—' : number_format($v).'ms'; @endphp

    <div class="stats">
        <div class="stat"><div class="label">الطلبات</div><div class="value">{{ $report['total'] }}</div></div>
        <div class="stat {{ $report['apdex'] >= 0.94 ? 'ok' : ($report['apdex'] >= 0.7 ? 'warn' : 'bad') }}">
            <div class="label">Apdex (رضا المستخدم)</div><div class="value">{{ number_format($report['apdex'], 2) }}</div>
            <div class="hint">من 1، والسريع أقل من {{ \App\Services\Performance::APDEX_MS }}ms</div>
        </div>
        <div class="stat"><div class="label">الوسيط P50</div><div class="value num">{{ $ms($report['p50']) }}</div><div class="hint">نصف الطلبات أسرع منه</div></div>
        <div class="stat {{ $report['p95'] >= 2000 ? 'bad' : ($report['p95'] >= 1000 ? 'warn' : '') }}"><div class="label">P95</div><div class="value num">{{ $ms($report['p95']) }}</div><div class="hint">95% من الطلبات أسرع منه</div></div>
        <div class="stat"><div class="label">المتوسط</div><div class="value num">{{ $ms($report['avg']) }}</div></div>
        <div class="stat {{ $report['failed'] ? 'bad' : 'ok' }}"><div class="label">طلبات فاشلة (5xx)</div><div class="value">{{ $report['failed'] }}</div><div class="hint">{{ $report['failure_rate'] }}%</div></div>
    </div>

    @if($report['total'] > $report['count'])
        <div class="flash warn">الأرقام محسوبة من آخر {{ number_format($report['count']) }} طلب من أصل {{ number_format($report['total']) }}.</div>
    @endif

    <div class="cols">
        <div class="panel">
            <h2>الطلبات حسب الساعة</h2>
            <x-chart :points="array_map(fn ($h) => ['label' => $h['label'], 'value' => $h['requests']], $report['hours'])" unit="طلب" type="bars" label="الطلبات حسب الساعة"/>
        </div>
        <div class="panel">
            <h2>متوسط الاستجابة حسب الساعة <span class="meta">(ms)</span></h2>
            <x-chart :points="array_map(fn ($h) => ['label' => $h['label'], 'value' => $h['avg']], $report['hours'])" unit="ms" tone="warn" label="متوسط الاستجابة حسب الساعة"/>
        </div>
    </div>

    <div class="panel">
        <h2>أكثر المسارات استهلاكاً للوقت</h2>
        <table>
            <thead><tr><th>المسار</th><th>الطلبات</th><th>المتوسط</th><th>P95</th><th>الأبطأ</th><th>استعلامات/طلب</th><th>فاشلة</th></tr></thead>
            <tbody>
                @foreach($report['transactions'] as $row)
                    <tr>
                        <td class="mono">{{ $row['name'] }}</td>
                        <td>{{ number_format($row['count']) }}</td>
                        <td class="num">{{ $ms($row['avg']) }}</td>
                        <td class="num"><span class="pill {{ $row['p95'] >= 2000 ? 'bad' : ($row['p95'] >= 1000 ? 'warn' : 'ok') }}">{{ $ms($row['p95']) }}</span></td>
                        <td class="num">{{ $ms($row['max']) }}</td>
                        <td>{{ $row['queries'] }}@if($row['queries'] >= 30) <span class="pill warn">كثيرة</span>@endif</td>
                        <td>{{ $row['failed'] ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="cols">
        <div class="panel">
            <h2>أبطأ الطلبات</h2>
            <table>
                <thead><tr><th>الوقت</th><th>المسار</th><th>المدة</th><th>الحالة</th></tr></thead>
                <tbody>
                    @foreach($report['slowest'] as $row)
                        <tr>
                            <td class="meta">{{ $row['at'] }}</td>
                            <td class="mono">{{ $row['name'] }}</td>
                            <td class="num">{{ $ms($row['ms']) }}</td>
                            <td>{{ $row['status'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="panel">
            <h2>استعلامات قاعدة البيانات البطيئة</h2>
            @forelse($report['slow_queries'] as $query)
                <details>
                    <summary><strong class="num">{{ $ms((int) round($query['ms'])) }}</strong> <span class="meta">{{ $query['name'] }}</span></summary>
                    <pre class="trace">{{ $query['sql'] }}</pre>
                </details>
            @empty
                <div class="empty">لا توجد استعلامات بطيئة</div>
            @endforelse
        </div>
    </div>
@endif
@endsection
