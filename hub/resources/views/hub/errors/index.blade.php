@extends('layouts.hub')

@section('title', 'الأخطاء المجمّعة')

@section('content')
<div class="topbar">
    <div>
        <h1>الأخطاء المجمّعة</h1>
        <div class="meta">من كل الأنظمة، والمتكرر يظهر مرة واحدة. تُجمع مع كل سحب دوري.</div>
    </div>
</div>

<form method="get" class="toolbar panel">
    <div class="field">
        <label>النظام</label>
        <select name="system">
            <option value="">الكل</option>
            @foreach($systems as $system)
                <option value="{{ $system->id }}" @selected(request('system') == $system->id)>{{ $system->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>الحالة</label>
        <select name="status">
            @foreach(['open' => 'غير محلولة', 'resolved' => 'محلولة', 'all' => 'الكل'] as $value => $text)
                <option value="{{ $value }}" @selected($status === $value)>{{ $text }}</option>
            @endforeach
        </select>
    </div>
    <div class="field"><label>بحث</label><input type="text" name="q" value="{{ request('q') }}"></div>
    <button class="btn" type="submit">فلترة</button>
</form>

@forelse($errorGroups as $error)
    <div class="panel">
        <div class="topbar" style="margin-bottom:8px;">
            <div class="actions">
                <span class="pill {{ $error->resolved_at ? 'ok' : 'bad' }}">{{ $error->resolved_at ? 'محلول' : $error->level }}</span>
                <span class="badge">{{ $error->system?->name ?? '—' }}</span>
                <span class="meta">{{ $error->occurrences }} مرة · أول ظهور {{ $error->first_seen_at }} · آخر ظهور {{ $error->last_seen_at }}</span>
            </div>
            <form method="post" action="{{ route('hub.errors.toggle', $error) }}">
                @csrf
                <button class="btn btn-sm {{ $error->resolved_at ? 'btn-ghost' : '' }}" type="submit">{{ $error->resolved_at ? 'إعادة فتح' : 'تم الحل' }}</button>
            </form>
        </div>
        <div class="mono">{{ $error->message }}</div>
        <details style="margin-top:10px;">
            <summary class="meta">التفاصيل (stack trace)</summary>
            <pre class="trace" id="trace-{{ $error->id }}">{{ $error->sample }}</pre>
            <button type="button" class="btn btn-ghost btn-sm" data-copy="trace-{{ $error->id }}">نسخ</button>
        </details>
    </div>
@empty
    <div class="panel empty">لا توجد أخطاء مطابقة. تأكد أن <code>php artisan schedule:work</code> يعمل.</div>
@endforelse

@include('hub.partials.pagination', ['paginator' => $errorGroups])
@endsection
