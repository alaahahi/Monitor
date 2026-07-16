@extends('layouts.hub')

@section('title', $system['name'] ?? 'تفاصيل النظام')

@section('content')
    @php
        $ok = (bool) ($result['ok'] ?? false);
        $summary = data_get($result, 'metrics.summary', []);
        $status = $result['status'] ?? [];
        $alerts = $result['alerts'] ?? [];
    @endphp

    <div class="header">
        <div>
            <div class="meta" style="margin-bottom:6px;">
                <a href="{{ route('hub.dashboard') }}">← العودة للوحة</a>
            </div>
            <h1>{{ $system['name'] }}</h1>
            <div class="meta">
                {{ $result['project'] ?? '—' }}
                · {{ $result['hostname'] ?? '—' }}
                · {{ $result['environment'] ?? '—' }}
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <span class="status-pill {{ $ok ? 'ok' : 'bad' }}">{{ $ok ? 'Online' : 'Offline' }}</span>
            <a class="btn btn-ghost" href="{{ $result['dashboard_url'] ?? ($system['base_url'].'/monitor/dashboard') }}" target="_blank" rel="noopener">
                لوحة النظام
            </a>
            <a class="btn" href="{{ route('hub.system', $system['id']) }}">تحديث</a>
        </div>
    </div>

    @if(!empty($result['error']))
        <div class="alerts" style="border-color:#7f1d1d;margin-bottom:20px;">
            <strong>خطأ الاتصال:</strong> {{ $result['error'] }}
        </div>
    @endif

    <div class="stats" style="margin-bottom:20px;">
        <div class="stat">
            <div class="label">Threads</div>
            <div class="value" style="font-size:1.3rem;">
                @php $threads = $status['threads_connected'] ?? data_get($summary, 'threads_connected'); @endphp
                {{ $threads === null || $threads === '' ? '—' : $threads }}
            </div>
        </div>
        <div class="stat">
            <div class="label">Memory</div>
            <div class="value" style="font-size:1.3rem;">{{ $status['memory'] ?? '—' }}</div>
        </div>
        <div class="stat">
            <div class="label">طلبات / متوسط</div>
            <div class="value" style="font-size:1.3rem;">
                {{ $summary['total_requests'] ?? '—' }}
                /
                {{ isset($summary['avg_response_ms']) ? number_format((float)$summary['avg_response_ms'], 0).'ms' : '—' }}
            </div>
        </div>
    </div>

    <div class="alerts">
        <h2>تنبيهات هذا النظام ({{ count($alerts) }})</h2>
        @if(count($alerts) === 0)
            <div class="meta">لا توجد تنبيهات حالياً.</div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>الوقت</th>
                        <th>المقياس</th>
                        <th>القيمة</th>
                        <th>الحد</th>
                        <th>المصدر</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($alerts as $alert)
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
        @endif
    </div>
@endsection
