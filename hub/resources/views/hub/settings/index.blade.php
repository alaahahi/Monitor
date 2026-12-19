@extends('layouts.hub')

@section('title', 'الإعدادات')

@section('content')
@php
    $pending = $migrationStatus['pending'] ?? [];
    $ran = $migrationStatus['ran'] ?? [];
@endphp

<div class="topbar">
    <div>
        <h1>الإعدادات</h1>
        <div class="meta">تشغيل migrations وإعدادات الـ Hub</div>
    </div>
    <a class="btn btn-ghost" href="{{ route('hub.settings') }}">تحديث الحالة</a>
</div>

<div class="stats">
    <div class="stat"><div class="label">Connection</div><div class="value" style="font-size:1.1rem;">{{ $migrationStatus['connection'] }}</div></div>
    <div class="stat"><div class="label">Database</div><div class="value" style="font-size:.95rem; word-break:break-all;">{{ $migrationStatus['database'] ?? '—' }}</div></div>
    <div class="stat ok"><div class="label">Migrations منفّذة</div><div class="value">{{ count($ran) }}</div></div>
    <div class="stat {{ count($pending) ? 'warn' : 'ok' }}"><div class="label">معلّقة</div><div class="value">{{ count($pending) }}</div></div>
</div>

@if(session('migrate_output'))
    <div class="panel">
        <h2>ناتج الأمر</h2>
        <pre class="mono" style="white-space:pre-wrap; margin:0; font-size:.85rem;">{{ session('migrate_output') }}</pre>
    </div>
@endif

<div class="panel">
    <h2>السحب الدوري و Telegram</h2>
    <div class="kv">
        <div><div class="k">آخر سحب دوري</div><div>{{ $lastPollAt ? \Illuminate\Support\Carbon::parse($lastPollAt)->diffForHumans() : 'لم يعمل بعد' }}</div></div>
        <div><div class="k">Telegram</div><div>{{ $telegramReady ? 'معرّف' : 'غير معرّف' }}</div></div>
    </div>
    @if(!$lastPollAt || \Illuminate\Support\Carbon::parse($lastPollAt)->lt(now()->subMinutes(5)))
        <div class="error-line">السحب الدوري متوقف. محلياً شغّل <code>php artisan schedule:work</code>، وعلى الاستضافة أضف cron لـ <code>schedule:run</code>.</div>
    @endif
    @if($errors->any())
        <div class="flash bad" style="margin-top:12px;" role="alert">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="{{ route('hub.settings.telegram.save') }}" class="toolbar" style="margin:14px 0 8px;">
        @csrf
        <div class="field" style="flex:1; min-width:220px;">
            <label for="bot_token">توكن البوت {{ $telegramReady ? '(محفوظ، اكتب جديداً لتغييره)' : '' }}</label>
            <input type="password" name="bot_token" id="bot_token" dir="ltr" autocomplete="new-password" required>
        </div>
        <div class="field">
            <label for="chat_id">رقم المحادثة (اختياري)</label>
            <input type="text" name="chat_id" id="chat_id" dir="ltr" autocomplete="off">
        </div>
        <button class="btn" type="submit">حفظ وإرسال تجربة</button>
    </form>
    <p class="meta">أنشئ بوت من <code>@BotFather</code> وانسخ التوكن، وابعت للبوت أي رسالة، ثم احفظ. رقم المحادثة يُكتشف وحده.</p>
    @if($telegramReady)
        <form method="post" action="{{ route('hub.settings.telegram') }}">
            @csrf
            <button class="btn btn-ghost" type="submit">رسالة تجريبية</button>
        </form>
    @endif
</div>

<div class="panel">
    <h2>المفتاح العام للمواقع</h2>
    @if($publicKey)
        <p class="meta">لتفعيل السيرفر ضع هذه القيمة في <code>.env</code> للموقع باسم <code>MONITOR_HUB_PUBLIC_KEY</code>:</p>
        <textarea id="public-key" class="mono" style="width:100%; min-height:48px;" readonly>{{ $publicKey }}</textarea>
        <button type="button" class="btn btn-ghost btn-sm" data-copy="public-key">نسخ</button>
    @else
        <p class="meta">لم يُنشأ مفتاح التوقيع بعد: <code>php artisan hub:license-keys</code></p>
    @endif
</div>

<div class="panel">
    <h2>تشغيل Migrations</h2>
    <p class="meta" style="margin-top:0;">
        يشغّل migrations على قاعدة الـ Hub فقط (SQLite/MySQL المحلي) — لا يمس أنظمة shipping وغيرها.
    </p>

    @if(count($pending) > 0)
        <div class="flash warn" style="background:rgba(230,180,80,.12);border:1px solid rgba(230,180,80,.35);color:#f0d78c;">
            يوجد {{ count($pending) }} migration معلّق — شغّل migrate لتطبيقها.
        </div>
        <ul class="meta" style="margin:0 0 14px; padding-inline-start:18px;">
            @foreach($pending as $name)
                <li><code>{{ $name }}</code></li>
            @endforeach
        </ul>
    @else
        <div class="flash ok" style="margin-bottom:14px;">كل الـ migrations منفّذة — لا يوجد معلّق.</div>
    @endif

    <form method="post" action="{{ route('hub.settings.migrate') }}" class="form-grid" onsubmit="return confirm(document.getElementById('mode').value.includes('fresh') ? 'تحذير: migrate:fresh يحذف كل الجداول ثم يعيدها، ومنها حساب الدخول. متابعة؟' : 'تأكيد تشغيل migrate؟')">
        @csrf
        <div class="form-grid two">
            <div class="field">
                <label>الوضع</label>
                <select name="mode" id="mode">
                    <option value="migrate">migrate (آمن — يطبّق المعلّق فقط)</option>
                    <option value="fresh">migrate:fresh (يحذف البيانات)</option>
                    <option value="fresh_seed">migrate:fresh --seed</option>
                </select>
            </div>
            <div class="field" style="justify-content:end;">
                <label class="check" style="margin-top:22px;">
                    <input type="checkbox" name="confirm" value="1" required>
                    أؤكد تشغيل الأمر
                </label>
            </div>
        </div>
        <div class="actions">
            <button class="btn" type="submit">تشغيل</button>
        </div>
    </form>
</div>

<div class="panel" style="overflow:auto;">
    <h2>سجل Migrations المنفّذة</h2>
    @if(count($ran) === 0)
        <div class="empty">لا يوجد سجل بعد</div>
    @else
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>الاسم</th>
                    <th>Batch</th>
                </tr>
            </thead>
            <tbody>
                @foreach(array_reverse($ran) as $i => $row)
                    <tr>
                        <td class="meta">{{ count($ran) - $i }}</td>
                        <td><code>{{ $row['name'] }}</code></td>
                        <td>{{ $row['batch'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

<div class="panel">
    <h2>معلومات التطبيق</h2>
    <div class="kv">
        <div><div class="k">APP_NAME</div><div>{{ $app['name'] }}</div></div>
        <div><div class="k">APP_ENV</div><div>{{ $app['env'] }}</div></div>
        <div><div class="k">APP_URL</div><div class="mono">{{ $app['url'] }}</div></div>
        <div><div class="k">Timezone</div><div>{{ $app['timezone'] }}</div></div>
        <div><div class="k">Debug</div><div>{{ $app['debug'] ? 'ON' : 'OFF' }}</div></div>
        <div><div class="k">HUB_CLEAR_TOKEN</div><div>{{ $hub['clear_token_set'] ? 'معرّف' : 'غير معرّف' }}</div></div>
        <div><div class="k">Poll interval</div><div>{{ $hub['poll_interval'] }}s</div></div>
        <div><div class="k">HTTP timeout</div><div>{{ $hub['http_timeout'] }}s</div></div>
    </div>
</div>
@endsection
