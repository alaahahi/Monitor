@extends('layouts.hub')

@section('title', 'إدارة الأنظمة')

@section('content')
<div class="topbar">
    <div>
        <h1>إدارة الأنظمة والروابط</h1>
        <div class="meta">عدة نسخ لنفس المشروع — كل نسخة بـ URL مستقل</div>
    </div>
    <a class="btn" href="{{ route('hub.systems.create') }}">+ إضافة نسخة / URL</a>
</div>

@if($groups->isEmpty())
    <div class="empty">لا توجد أنظمة بعد</div>
@else
    @foreach($groups as $projectKey => $items)
        @php
            $template = $templates[$projectKey] ?? null;
            $color = $template['color'] ?? ($items->first()->color ?? '#39bae6');
        @endphp
        <div class="panel">
            <h2>
                <span class="badge" style="border-color:{{ $color }}">{{ $projectKey }}</span>
                {{ $template['name'] ?? $projectKey }}
                <span class="meta">({{ $items->count() }} في الصفحة)</span>
            </h2>
            <div style="overflow:auto;">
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
                                        <div class="meta">{{ \Illuminate\Support\Str::limit($system->notes, 50) }}</div>
                                    @endif
                                </td>
                                <td><code>{{ $system->slug }}</code></td>
                                <td class="mono">{{ $system->base_url }}</td>
                                <td>
                                    <span class="pill {{ $system->enabled ? 'ok' : 'bad' }}">{{ $system->enabled ? 'مفعّل' : 'متوقف' }}</span>
                                </td>
                                <td class="meta">{{ $system->last_ok_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') ?? '—' }}</td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-ghost btn-sm" href="{{ route('hub.systems.edit', $system) }}">تعديل</a>
                                        <a class="btn btn-ghost btn-sm" href="{{ route('hub.licenses.create', ['system' => $system->id]) }}">ترخيص</a>
                                        <form method="post" action="{{ route('hub.systems.toggle', $system) }}">@csrf<button class="btn btn-sm" type="submit">{{ $system->enabled ? 'إيقاف' : 'تفعيل' }}</button></form>
                                        @if($system->enabled)
                                            <a class="btn btn-ghost btn-sm" href="{{ route('hub.system', $system->slug) }}">مراقبة</a>
                                        @endif
                                        <form method="post" action="{{ route('hub.systems.destroy', $system) }}" onsubmit="return confirm('حذف؟')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">حذف</button></form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
    @include('hub.partials.pagination', ['paginator' => $paginator])
@endif
@endsection
