@extends('layouts.hub')

@section('title', 'التراخيص')

@section('content')
<div class="topbar">
    <div>
        <h1>تراخيص الزبائن</h1>
        <div class="meta">تتبع التجديد لكل مشروع / نسخة</div>
    </div>
    <a class="btn" href="{{ route('hub.licenses.create') }}">+ ترخيص جديد</a>
</div>

<div class="stats">
    <div class="stat"><div class="label">الإجمالي</div><div class="value">{{ $stats['total'] }}</div></div>
    <div class="stat ok"><div class="label">نشط</div><div class="value">{{ $stats['active'] }}</div></div>
    <div class="stat warn"><div class="label">قرب التجديد</div><div class="value">{{ $stats['expiring'] }}</div></div>
    <div class="stat bad"><div class="label">منتهي</div><div class="value">{{ $stats['expired'] }}</div></div>
</div>

<form method="get" class="toolbar panel">
    <div class="field">
        <label>النظام</label>
        <select name="system">
            <option value="">الكل</option>
            @foreach($systems as $s)
                <option value="{{ $s->id }}" @selected(($filters['system'] ?? '') == $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>الحالة</label>
        <select name="status">
            <option value="">الكل</option>
            @foreach(['active'=>'نشط','expiring'=>'قرب التجديد','expired'=>'منتهي'] as $k=>$v)
                <option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label>بحث زبون / مفتاح</label>
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}">
    </div>
    <div class="field">
        <label>استحقاق قريب</label>
        <select name="due">
            <option value="">—</option>
            <option value="1" @selected(($filters['due'] ?? '') === '1')>خلال 30 يوم</option>
        </select>
    </div>
    <button class="btn" type="submit">فلترة</button>
</form>

<div class="panel" style="overflow:auto;">
    @if($licenses->total() === 0)
        <div class="empty">لا توجد تراخيص بعد</div>
    @else
        <table>
            <thead>
                <tr>
                    <th>الزبون</th>
                    <th>المشروع</th>
                    <th>الخطة</th>
                    <th>تاريخ التجديد</th>
                    <th>المتبقي</th>
                    <th>الحالة</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @foreach($licenses as $license)
                    @php $st = $license->computedStatus(); @endphp
                    <tr>
                        <td>
                            <strong>{{ $license->customer_name }}</strong>
                            @if($license->license_key)
                                <div class="meta mono">{{ $license->license_key }}</div>
                            @endif
                        </td>
                        <td>{{ $license->system?->name ?? '—' }}</td>
                        <td>{{ $license->plan ?? '—' }}</td>
                        <td>{{ $license->renews_at?->format('Y-m-d') }}</td>
                        <td>{{ $license->renewalLabel() }}</td>
                        <td>
                            <span class="pill {{ $st === 'active' ? 'ok' : ($st === 'expiring' ? 'warn' : 'bad') }}">
                                {{ ['active'=>'نشط','expiring'=>'قرب التجديد','expired'=>'منتهي'][$st] ?? $st }}
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-ghost btn-sm" href="{{ route('hub.licenses.edit', $license) }}">تعديل</a>
                                <form method="post" action="{{ route('hub.licenses.destroy', $license) }}" onsubmit="return confirm('حذف الترخيص؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @include('hub.partials.pagination', ['paginator' => $licenses])
    @endif
</div>
@endsection
