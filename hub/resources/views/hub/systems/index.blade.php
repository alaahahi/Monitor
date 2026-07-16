@extends('layouts.hub')

@section('title', 'إدارة الأنظمة')

@section('content')
    <div class="header">
        <div>
            <h1>إدارة الأنظمة والروابط</h1>
            <div class="meta">كل مشروع يمكنه عدة نسخ (Local / Production / …) كل نسخة بـ URL مستقل</div>
        </div>
        <a class="btn" href="{{ route('hub.systems.create') }}">+ إضافة نسخة / URL</a>
    </div>

    <p class="hint" style="margin-bottom:18px;">
        الموديل مربوط بالكود عبر Git. متغيرات <code>MONITOR_*</code> في كل سيرفر تُضبط يدوياً في <code>.env</code>.
        من هنا تربط فقط الـ URL لكل نسخة وتفعّلها.
    </p>

    @if($groups->isEmpty())
        <div class="empty">لا توجد أنظمة بعد. أضف أول نسخة.</div>
    @else
        @foreach($groups as $projectKey => $items)
            @php
                $template = $templates[$projectKey] ?? null;
                $color = $template['color'] ?? ($items->first()->color ?? '#38bdf8');
            @endphp
            <div class="group-title">
                <span class="badge" style="border-color: {{ $color }};">{{ $projectKey }}</span>
                {{ $template['name'] ?? $projectKey }}
                <span class="meta">({{ $items->count() }} نسخة)</span>
            </div>
            <div class="alerts" style="padding:0; overflow:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>الاسم</th>
                            <th>Slug</th>
                            <th>Base URL</th>
                            <th>الحالة</th>
                            <th>آخر نجاح</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $system)
                            <tr>
                                <td>
                                    <strong>{{ $system->name }}</strong>
                                    @if($system->notes)
                                        <div class="meta">{{ \Illuminate\Support\Str::limit($system->notes, 60) }}</div>
                                    @endif
                                </td>
                                <td><code>{{ $system->slug }}</code></td>
                                <td style="direction:ltr; text-align:left;">{{ $system->base_url }}</td>
                                <td>
                                    <span class="status-pill {{ $system->enabled ? 'ok' : 'bad' }}">
                                        {{ $system->enabled ? 'مفعّل' : 'متوقف' }}
                                    </span>
                                    @if($system->last_error)
                                        <div class="meta" style="color:#fecaca;">{{ \Illuminate\Support\Str::limit($system->last_error, 40) }}</div>
                                    @endif
                                </td>
                                <td class="meta">
                                    {{ $system->last_ok_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') ?? '—' }}
                                </td>
                                <td>
                                    <div class="actions" style="margin:0;">
                                        <a class="btn btn-ghost btn-sm" href="{{ route('hub.systems.edit', $system) }}">تعديل URL</a>
                                        <form method="post" action="{{ route('hub.systems.toggle', $system) }}">
                                            @csrf
                                            <button class="btn btn-sm" type="submit">{{ $system->enabled ? 'إيقاف' : 'تفعيل' }}</button>
                                        </form>
                                        @if($system->enabled)
                                            <a class="btn btn-ghost btn-sm" href="{{ route('hub.system', $system->slug) }}">مراقبة</a>
                                        @endif
                                        <form method="post" action="{{ route('hub.systems.destroy', $system) }}" onsubmit="return confirm('حذف هذه النسخة؟')">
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
            </div>
        @endforeach
    @endif
@endsection
