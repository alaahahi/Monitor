@extends('layouts.hub')

@section('title', 'Laravel Logs')

@section('content')
<div class="topbar">
    <div>
        <h1>Laravel Logs</h1>
        <div class="meta">قراءة وتفريغ لوغات الأنظمة عن بُعد</div>
    </div>
</div>

<form method="get" class="toolbar panel">
    <div class="field">
        <label>النظام</label>
        <select name="system" required>
            <option value="all" @selected($selectedSlug === 'all')>كل الأنظمة</option>
            @foreach($systems as $s)
                <option value="{{ $s['id'] }}" @selected($selectedSlug === $s['id'])>{{ $s['name'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>Level</label>
        <select name="level">
            @foreach(['ERROR','WARNING','INFO','DEBUG','ALL'] as $lvl)
                <option value="{{ $lvl }}" @selected(($filters['level'] ?? 'ERROR') === $lvl)>{{ $lvl }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>الملف</label>
        <select name="file">
            <option value="">افتراضي</option>
            @foreach(($payload['files'] ?? []) as $f)
                <option value="{{ $f['file'] }}" @selected(($filters['file'] ?? '') === $f['file'])>{{ $f['file'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>التاريخ</label>
        <input type="date" name="date" value="{{ $filters['date'] ?? '' }}">
    </div>
    <div class="field">
        <label>بحث</label>
        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}">
    </div>
    <div class="field">
        <label>لكل صفحة</label>
        <select name="per_page">
            @foreach([10,25,50,100] as $n)
                <option value="{{ $n }}" @selected((int)($filters['per_page'] ?? 25)===$n)>{{ $n }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn" type="submit">عرض</button>
</form>

@if($error)
    <div class="flash bad">{{ $error }}</div>
@endif

<div class="panel">
    <div class="topbar" style="margin-bottom:10px;">
        <h2 style="margin:0;">السجلات {{ isset($payload['total']) ? '('.$payload['total'].')' : '' }}</h2>
        @if($system)
            <form method="post" action="{{ route('hub.logs.clear') }}" class="actions" onsubmit="return confirm('تأكيد تفريغ اللوغات؟')">
                @csrf
                <input type="hidden" name="system" value="{{ $system['id'] }}">
                <label class="check"><input type="checkbox" name="targets[]" value="laravel" checked> Laravel</label>
                <label class="check"><input type="checkbox" name="targets[]" value="monitor" checked> Monitor</label>
                <label class="check"><input type="checkbox" name="targets[]" value="alerts"> Alerts</label>
                <button class="btn btn-danger btn-sm" type="submit">تفريغ</button>
            </form>
        @endif
    </div>

    @if(empty($payload['entries']))
        <div class="empty">لا توجد نتائج</div>
    @else
        <table>
            <thead><tr><th>الوقت</th><th>Level</th><th>الرسالة</th></tr></thead>
            <tbody>
                @foreach($payload['entries'] as $entry)
                    <tr>
                        <td class="meta">{{ $entry['timestamp'] ?? '—' }}</td>
                        <td><span class="pill {{ strtoupper($entry['level'] ?? '') === 'ERROR' ? 'bad' : 'warn' }}">{{ $entry['level'] ?? '—' }}</span></td>
                        <td>
                            @if(!empty($entry['system_name']))<span class="badge">{{ $entry['system_name'] }}</span>@endif
                            {{ \Illuminate\Support\Str::limit($entry['message'] ?? ($entry['raw'] ?? '—'), 220) }}
                            @if(!empty($entry['raw']))
                                <details>
                                    <summary class="meta">التفاصيل</summary>
                                    <pre class="trace" id="log-{{ $loop->index }}">{{ \App\Services\Redactor::clean($entry['raw']) }}</pre>
                                    <button type="button" class="btn btn-ghost btn-sm" data-copy="log-{{ $loop->index }}">نسخ</button>
                                </details>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @php
            $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
                $payload['entries'] ?? [],
                (int) ($payload['total'] ?? 0),
                (int) ($payload['per_page'] ?? 25),
                (int) ($payload['page'] ?? 1),
                ['path' => request()->url(), 'query' => request()->query()]
            );
        @endphp
        @include('hub.partials.pagination', ['paginator' => $paginator])
    @endif
</div>

<div class="panel">
    <h2>إعداد التفريغ</h2>
    <p class="meta">
        على الـ Hub ضع <code>HUB_CLEAR_TOKEN=secret</code> وفي كل نظام هدف
        <code>MONITOR_CLEAR_TOKEN=secret</code> (نفس القيمة، يدوياً في .env).
    </p>
</div>
@endsection
