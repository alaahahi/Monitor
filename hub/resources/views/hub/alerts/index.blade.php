@extends('layouts.hub')

@section('title', 'التنبيهات')

@section('content')
<div class="topbar">
    <div>
        <h1>التنبيهات الموحّدة</h1>
        <div class="meta">من كل الأنظمة المفعّلة</div>
    </div>
</div>

<form method="get" class="toolbar panel">
    <div class="field">
        <label>النظام</label>
        <select name="system">
            <option value="">الكل</option>
            @foreach($systems as $s)
                <option value="{{ $s['id'] }}" @selected($selectedSlug === $s['id'])>{{ $s['name'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>لكل صفحة</label>
        <select name="per_page">
            @foreach([10,20,50] as $n)
                <option value="{{ $n }}" @selected((int)request('per_page',20)===$n)>{{ $n }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn" type="submit">تطبيق</button>
</form>

@if($error)
    <div class="flash bad">{{ $error }}</div>
@endif

<div class="panel">
    @if($alerts->total() === 0)
        <div class="empty">لا توجد تنبيهات</div>
    @else
        <table>
            <thead>
                <tr><th>النظام</th><th>الوقت</th><th>المقياس</th><th>القيمة</th><th>الحد</th><th>المصدر</th></tr>
            </thead>
            <tbody>
                @foreach($alerts as $alert)
                    <tr>
                        <td><span class="badge" style="border-color:{{ $alert['system_color'] ?? '#39bae6' }}">{{ $alert['system_name'] ?? '—' }}</span></td>
                        <td class="meta">{{ $alert['timestamp'] ?? '—' }}</td>
                        <td>{{ $alert['metric'] ?? '—' }}</td>
                        <td>{{ $alert['value'] ?? '—' }}</td>
                        <td>{{ $alert['threshold'] ?? '—' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($alert['url'] ?? ($alert['route'] ?? '—'), 40) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @include('hub.partials.pagination', ['paginator' => $alerts])
    @endif
</div>
@endsection
