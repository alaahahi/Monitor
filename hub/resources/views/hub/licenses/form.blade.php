@extends('layouts.hub')

@section('title', $mode === 'create' ? 'ترخيص جديد' : 'تعديل ترخيص')

@section('content')
<div class="topbar">
    <div>
            <div class="meta" style="margin-bottom:6px;"><a href="{{ route('hub.activations', ['tab' => 'customers']) }}">← التراخيص</a></div>
        <h1>{{ $mode === 'create' ? 'إضافة ترخيص' : 'تعديل ترخيص' }}</h1>
    </div>
</div>

<div class="panel" style="max-width:780px;">
    <form method="post" action="{{ $mode === 'create' ? route('hub.licenses.store') : route('hub.licenses.update', $license) }}">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif

        <div class="form-grid two">
            <div class="field">
                <label>النظام / النسخة</label>
                <select name="hub_system_id" required>
                    <option value="">اختر…</option>
                    @foreach($systems as $s)
                        <option value="{{ $s->id }}" @selected(old('hub_system_id', $license->hub_system_id) == $s->id)>
                            {{ $s->name }} ({{ $s->project_key }})
                        </option>
                    @endforeach
                </select>
                @error('hub_system_id') <div class="error-line">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label>اسم الزبون</label>
                <input type="text" name="customer_name" value="{{ old('customer_name', $license->customer_name) }}" required>
                @error('customer_name') <div class="error-line">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label>مفتاح الترخيص (اختياري)</label>
                <input type="text" name="license_key" value="{{ old('license_key', $license->license_key) }}">
            </div>
            <div class="field">
                <label>الخطة</label>
                <input type="text" name="plan" value="{{ old('plan', $license->plan) }}" placeholder="Standard / Pro / …">
            </div>
            <div class="field">
                <label>تاريخ البداية</label>
                <input type="date" name="starts_at" value="{{ old('starts_at', optional($license->starts_at)->format('Y-m-d')) }}">
            </div>
            <div class="field">
                <label>تاريخ التجديد</label>
                <input type="date" name="renews_at" value="{{ old('renews_at', optional($license->renews_at)->format('Y-m-d')) }}" required>
                @error('renews_at') <div class="error-line">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label>تنبيه قبل (أيام)</label>
                <input type="number" name="remind_days" min="1" max="365" value="{{ old('remind_days', $license->remind_days ?: 30) }}">
            </div>
        </div>

        <div class="field" style="margin-top:12px;">
            <label>ملاحظات</label>
            <textarea name="notes">{{ old('notes', $license->notes) }}</textarea>
        </div>

        <div class="actions" style="margin-top:16px;">
            <button class="btn" type="submit">حفظ</button>
            <a class="btn btn-ghost" href="{{ route('hub.activations', ['tab' => 'customers']) }}">إلغاء</a>
        </div>
    </form>
</div>
@endsection
