@extends('layouts.hub')

@section('title', 'تراخيص البرامج')

@section('content')
@php
    $totals = $snapshot['totals'] ?? [];
    $polledAt = $snapshot['polled_at'] ?? null;
    $typeLabels = ['trial' => 'تجريبي', 'standard' => 'قياسي', 'premium' => 'مميز'];
    $stateLabels = [
        'valid' => 'مفعّل وصالح',
        'expiring' => 'قرب الانتهاء',
        'expired' => 'منتهي',
        'inactive' => 'غير مفعّل',
        'unsupported' => 'بدون نظام ترخيص',
    ];
@endphp

<div class="topbar">
    <div>
        <h1>تراخيص البرامج</h1>
        <div class="meta">
            مفاتيح ترخيص البرنامج. اشتراك السيرفر في صفحة <a href="{{ route('hub.servers') }}">تفعيل السيرفرات</a>
            @if($polledAt)
                · آخر فحص:
                {{ \Illuminate\Support\Carbon::parse($polledAt)->timezone(config('app.timezone'))->format('Y-m-d H:i:s') }}
            @endif
        </div>
    </div>
    <div class="actions">
        <a class="btn" href="{{ route('hub.activations', array_merge(request()->query(), ['refresh' => 1, 'tab' => $tab])) }}">تحديث الآن</a>
        <a class="btn btn-ghost" href="{{ route('hub.licenses.create') }}">+ ترخيص زبون</a>
    </div>
</div>

<div class="tabs">
    <a href="{{ route('hub.activations', ['tab' => 'activations']) }}" class="{{ $tab === 'activations' ? 'active' : '' }}">حالة ترخيص الأنظمة</a>
    <a href="{{ route('hub.activations', ['tab' => 'customers']) }}" class="{{ $tab === 'customers' ? 'active' : '' }}">تراخيص الزبائن</a>
</div>

@if($tab === 'activations')
    <div class="stats">
        <div class="stat"><div class="label">أنظمة مفحوصة</div><div class="value">{{ $totals['total'] ?? 0 }}</div></div>
        <div class="stat ok"><div class="label">مفعّلة وصالحة</div><div class="value">{{ $totals['valid'] ?? 0 }}</div></div>
        <div class="stat warn"><div class="label">قرب الانتهاء</div><div class="value">{{ $totals['expiring'] ?? 0 }}</div></div>
        <div class="stat bad"><div class="label">منتهية / غير مفعّلة</div><div class="value">{{ ($totals['expired'] ?? 0) + ($totals['inactive'] ?? 0) }}</div></div>
    </div>

    <form method="get" class="toolbar panel">
        <input type="hidden" name="tab" value="activations">
        <div class="field">
            <label>المشروع</label>
            <select name="project">
                <option value="">الكل</option>
                @foreach($projects as $project)
                    <option value="{{ $project }}" @selected(($filters['project'] ?? '') === $project)>{{ $project }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>الحالة</label>
            <select name="state">
                <option value="">الكل</option>
                @foreach($stateLabels as $k => $v)
                    <option value="{{ $k }}" @selected(($filters['state'] ?? '') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>لكل صفحة</label>
            <select name="per_page">
                @foreach([10,15,25,50] as $n)
                    <option value="{{ $n }}" @selected((int)($filters['per_page'] ?? 15) === $n)>{{ $n }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn" type="submit">فلترة</button>
    </form>

    <div class="panel" style="overflow:auto;">
        @if($activations->total() === 0)
            <div class="empty">لا توجد أنظمة مفعّلة للمراقبة — أضف/فعّل أنظمة أولاً</div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>النظام</th>
                        <th>Domain</th>
                        <th>النوع</th>
                        <th>التفعيل</th>
                        <th>ينتهي</th>
                        <th>المتبقي</th>
                        <th>الحالة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($activations as $row)
                        @php
                            $pill = match($row['state'] ?? '') {
                                'valid' => 'ok',
                                'expiring' => 'warn',
                                'expired', 'inactive' => 'bad',
                                default => 'warn',
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $row['name'] }}</strong>
                                <div class="meta">
                                    <span class="badge" style="border-color:{{ $row['color'] ?? '#39bae6' }}">{{ $row['project_key'] ?? '—' }}</span>
                                    <span class="mono">{{ $row['base_url'] }}</span>
                                </div>
                            </td>
                            <td>
                                {{ $row['domain'] ?? $row['server_domain'] ?? '—' }}
                                @if(!empty($row['server_domain']) && ($row['domain'] ?? null) && $row['domain'] !== $row['server_domain'])
                                    <div class="meta">server: {{ $row['server_domain'] }}</div>
                                @endif
                            </td>
                            <td>{{ $typeLabels[$row['type'] ?? ''] ?? ($row['type'] ?? '—') }}</td>
                            <td class="meta">{{ $row['activated_at'] ?? '—' }}</td>
                            <td>
                                @if(empty($row['expires_at']) && ($row['activated'] ?? false))
                                    دائم
                                @else
                                    {{ $row['expires_at'] ?? '—' }}
                                @endif
                            </td>
                            <td>
                                @if(($row['state'] ?? '') === 'unsupported')
                                    —
                                @elseif($row['days_remaining'] === null && ($row['activated'] ?? false) && empty($row['expires_at']))
                                    دائم
                                @elseif($row['days_remaining'] !== null)
                                    {{ $row['days_remaining'] }} يوم
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="pill {{ $pill }}">{{ $stateLabels[$row['state'] ?? ''] ?? ($row['state'] ?? '—') }}</span>
                                @if(!empty($row['message']))
                                    <div class="meta">{{ $row['message'] }}</div>
                                @endif
                                @if(!empty($row['error']))
                                    <div class="error-line">{{ \Illuminate\Support\Str::limit($row['error'], 80) }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-ghost btn-sm" href="{{ route('hub.system', $row['system_id']) }}">مراقبة</a>
                                    @if(($row['state'] ?? '') !== 'unsupported')
                                        <a class="btn btn-ghost btn-sm" href="{{ $row['status_url'] }}" target="_blank" rel="noopener">حالة</a>
                                        <a class="btn btn-sm" href="{{ $row['activate_url'] }}" target="_blank" rel="noopener">تفعيل</a>
                                    @endif
                                    @if(!empty($row['db_id']))
                                        <a class="btn btn-ghost btn-sm" href="{{ route('hub.licenses.create', ['system' => $row['db_id']]) }}">ترخيص زبون</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('hub.partials.pagination', ['paginator' => $activations])
        @endif
    </div>
@endif

@if($tab === 'customers')
    <div class="stats">
        <div class="stat"><div class="label">الإجمالي</div><div class="value">{{ $customerStats['total'] ?? 0 }}</div></div>
        <div class="stat ok"><div class="label">نشط</div><div class="value">{{ $customerStats['active'] ?? 0 }}</div></div>
        <div class="stat warn"><div class="label">قرب التجديد</div><div class="value">{{ $customerStats['expiring'] ?? 0 }}</div></div>
        <div class="stat bad"><div class="label">منتهي</div><div class="value">{{ $customerStats['expired'] ?? 0 }}</div></div>
    </div>

    <form method="get" class="toolbar panel">
        <input type="hidden" name="tab" value="customers">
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
            <label>بحث زبون</label>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}">
        </div>
        <button class="btn" type="submit">فلترة</button>
        <a class="btn btn-ghost" href="{{ route('hub.licenses.create') }}">+ إضافة</a>
    </form>

    <div class="panel" style="overflow:auto;">
        @if(!$customerLicenses || $customerLicenses->total() === 0)
            <div class="empty">لا توجد تراخيص زبائن — أضف ترخيصاً مرتبطاً بنظام</div>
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
                    @foreach($customerLicenses as $license)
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
                                    <form method="post" action="{{ route('hub.licenses.destroy', $license) }}" onsubmit="return confirm('حذف؟')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('hub.partials.pagination', ['paginator' => $customerLicenses])
        @endif
    </div>
@endif
@endsection
