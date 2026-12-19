@extends('layouts.hub')

@section('title', 'تفعيل السيرفرات')

@section('content')
@php
    $rows = $systems->map(fn ($s) => [$s, \App\Services\ServerActivation::daysLeft($s)]);
    $expired = $rows->filter(fn ($r) => $r[1] !== null && $r[1] < 0)->count();
    $soon = $rows->filter(fn ($r) => $r[1] !== null && $r[1] >= 0 && $r[1] <= \App\Services\ServerActivation::warningDays($r[0]))->count();
@endphp

<div class="topbar">
    <div>
        <h1>تفعيل السيرفرات</h1>
        <div class="meta">اشتراك تشغيل كل موقع (شهري أو سنوي). بعد انتهاء التاريخ يظهر بوب أب قابل للإغلاق. إغلاق الموقع لا يحدث إلا بزر «إغلاق الموقع». هذا غير تراخيص البرامج.</div>
    </div>
</div>

<div class="stats">
    <div class="stat ok"><div class="label">مفعّلة</div><div class="value">{{ $rows->filter(fn ($r) => $r[1] !== null && $r[1] >= 0)->count() }}</div></div>
    <div class="stat warn"><div class="label">تنتهي قريباً</div><div class="value">{{ $soon }}</div></div>
    <div class="stat bad"><div class="label">منتهية</div><div class="value">{{ $expired }}</div></div>
    <div class="stat"><div class="label">بدون تاريخ</div><div class="value">{{ $rows->whereNull('1')->count() }}</div></div>
</div>

<div class="panel">
    <table>
        <thead><tr><th>الموقع</th><th>الحالة</th><th>النوع ومفعّل لغاية</th><th>إجراءات</th><th>على الموقع</th></tr></thead>
        <tbody>
            @foreach($rows as [$system, $days])
                <tr>
                    <td><strong>{{ $system->name }}</strong><div class="meta mono">{{ $system->base_url }}</div></td>
                    <td>
                        @if($system->activation_block)
                            <span class="pill bad">{{ $system->activation_delivered_at ? 'مغلق' : 'بانتظار الإغلاق' }}</span><br>
                        @endif
                        @if($days === null)
                            <span class="meta">غير محدد</span>
                        @elseif($days < 0)
                            <span class="pill bad">منتهي منذ {{ abs($days) }} يوم</span>
                        @elseif($days <= \App\Services\ServerActivation::warningDays($system))
                            <span class="pill warn">{{ $days === 0 ? 'ينتهي اليوم' : 'متبقي '.$days.' يوم' }}</span>
                        @else
                            <span class="pill ok">متبقي {{ $days }} يوم</span>
                        @endif
                    </td>
                    <td>
                        <form method="post" action="{{ route('hub.servers.update', $system) }}" class="actions">
                            @csrf @method('PUT')
                            <select name="activation_cycle" aria-label="نوع الاشتراك">
                                @foreach($cycles as $value => $text)
                                    <option value="{{ $value }}" @selected($system->activation_cycle === $value)>{{ $text }}</option>
                                @endforeach
                            </select>
                            <input type="date" name="activated_until" aria-label="مفعّل لغاية" value="{{ $system->activated_until?->format('Y-m-d') }}">
                            <button class="btn btn-sm" type="submit">حفظ</button>
                        </form>
                    </td>
                    <td>
                        @if($system->activation_cycle)
                            <form method="post" action="{{ route('hub.servers.renew', $system) }}" onsubmit="return confirm('تجديد {{ $cycles[$system->activation_cycle] ?? '' }}؟')">
                                @csrf
                                <button class="btn btn-ghost btn-sm" type="submit">تجديد {{ $system->activation_cycle === 'yearly' ? 'سنة' : 'شهر' }}</button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('hub.servers.close', $system) }}" style="margin-top:6px;"
                              onsubmit="return confirm({{ \Illuminate\Support\Js::from(($system->activation_block ? 'فتح الموقع: ' : 'إغلاق الموقع عن كل الزوار: ').$system->name.'؟') }})">
                            @csrf
                            <input type="hidden" name="closed" value="{{ $system->activation_block ? 0 : 1 }}">
                            <button class="btn btn-sm {{ $system->activation_block ? '' : 'btn-danger' }}" type="submit">{{ $system->activation_block ? 'فتح الموقع' : 'إغلاق الموقع' }}</button>
                        </form>
                    </td>
                    <td>
                        @if($system->activation_delivered_at)
                            <span class="meta">وصل {{ $system->activation_delivered_at->format('Y-m-d H:i') }}</span>
                        @elseif(\App\Services\ServerActivation::pending($system))
                            <div class="error-line">{{ $system->activation_error ?? 'لم يُرسل بعد' }}</div>
                            <form method="post" action="{{ route('hub.servers.push', $system) }}">
                                @csrf
                                <button class="btn btn-ghost btn-sm" type="submit">إعادة الإرسال</button>
                            </form>
                        @else
                            <span class="meta">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="meta">لإيقاف البوب أب: جدّد، أو امسح التاريخ واضغط حفظ. الموقع المغلق يبقى مغلقاً حتى تضغط «فتح الموقع»، ولو جدّدت.</p>
</div>
@endsection
