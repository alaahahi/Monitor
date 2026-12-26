@extends('layouts.hub')

@section('title', $mode === 'create' ? 'إضافة نسخة' : 'تعديل النظام')

@section('content')
    <div class="header">
        <div>
            <div class="meta" style="margin-bottom:6px;"><a href="{{ route('hub.systems.index') }}">← رجوع</a></div>
            <h1>{{ $mode === 'create' ? 'إضافة نسخة / URL' : 'تعديل: '.$system->name }}</h1>
            <div class="meta">نفس المشروع يمكن تكراره: Local + Production + أي سيرفر آخر</div>
        </div>
    </div>

    <div class="form-card">
        <form method="post" action="{{ $mode === 'create' ? route('hub.systems.store') : route('hub.systems.update', $system) }}">
            @csrf
            @if($mode === 'edit')
                @method('PUT')
            @endif

            <div class="form-grid two">
                <div>
                    <label>المشروع (project_key)</label>
                    <select name="project_key" id="project_key">
                        @foreach($templates as $key => $tpl)
                            <option value="{{ $key }}" @selected(old('project_key', $system->project_key) === $key)>
                                {{ $tpl['name'] }} ({{ $key }})
                            </option>
                        @endforeach
                        <option value="custom" @selected(! array_key_exists(old('project_key', $system->project_key), $templates) && filled(old('project_key', $system->project_key)))>
                            مخصص…
                        </option>
                    </select>
                    <input type="text" name="project_key_custom" id="project_key_custom" class="mt"
                           placeholder="project-key مخصص"
                           value="{{ array_key_exists(old('project_key', $system->project_key), $templates) ? '' : old('project_key', $system->project_key) }}"
                           style="margin-top:8px; {{ array_key_exists(old('project_key', $system->project_key ?: 'shipping'), $templates) ? 'display:none' : '' }}">
                    @error('project_key') <div class="error-text">{{ $message }}</div> @enderror
                </div>

                @if($mode === 'create')
                    <div>
                        <label>تسمية النسخة (اختياري)</label>
                        <input type="text" name="instance_label" value="{{ old('instance_label') }}" placeholder="local / production / kirkuk">
                        <div class="hint">تُستخدم لبناء الـ slug مثل shipping-production</div>
                    </div>
                @else
                    <div>
                        <label>Slug (معرّف ثابت)</label>
                        <input type="text" name="slug" value="{{ old('slug', $system->slug) }}" required>
                        @error('slug') <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                @endif

                <div>
                    <label>اسم العرض</label>
                    <input type="text" name="name" value="{{ old('name', $system->name) }}" required>
                    @error('name') <div class="error-text">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label>Base URL</label>
                    <input type="url" name="base_url" value="{{ old('base_url', $system->base_url) }}" placeholder="https://example.com" required style="direction:ltr; text-align:left;">
                    <div class="actions" style="margin-top:8px;">
                        <button type="button" class="btn btn-ghost btn-sm" id="probe" data-url="{{ route('hub.systems.probe') }}" data-create="{{ $mode === 'create' ? 1 : 0 }}">فحص الرابط</button>
                        <span id="probe_result" role="status"></span>
                    </div>
                    <div class="hint">بدون slash نهائي — Hub يستدعي /monitor/api/overview</div>
                    @error('base_url') <div class="error-text">{{ $message }}</div> @enderror
                </div>

                <div>
                    <label>اللون</label>
                    <input type="color" name="color" value="{{ old('color', $system->color ?: '#38bdf8') }}">
                </div>

                <div>
                    <label>Tags (مفصولة بفاصلة)</label>
                    <input type="text" name="tags" value="{{ old('tags', is_array($system->tags) ? implode(',', $system->tags) : '') }}" placeholder="local,production">
                </div>

                <div>
                    <label>Timeout (ث)</label>
                    <input type="number" name="timeout_sec" value="{{ old('timeout_sec', $system->timeout_sec ?: 12) }}" min="3" max="120">
                </div>

                <div>
                    <label>Poll interval (ث)</label>
                    <input type="number" name="poll_interval_sec" value="{{ old('poll_interval_sec', $system->poll_interval_sec ?: 60) }}" min="10" max="3600">
                </div>
            </div>

            <div style="margin-top:12px;">
                <label>ملاحظات</label>
                <textarea name="notes">{{ old('notes', $system->notes) }}</textarea>
            </div>

            <label class="check">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $system->enabled))>
                مفعّل للمراقبة الآن
            </label>

            <div class="actions">
                <button class="btn" type="submit">{{ $mode === 'create' ? 'حفظ النسخة' : 'تحديث' }}</button>
                <a class="btn btn-ghost" href="{{ route('hub.systems.index') }}">إلغاء</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    const select = document.getElementById('project_key');
    const custom = document.getElementById('project_key_custom');
    const templates = @json($templates);

    function syncProjectKey() {
        if (!select || !custom) return;
        if (select.value === 'custom') {
            custom.style.display = 'block';
            custom.name = 'project_key';
            select.name = 'project_key_select';
        } else {
            custom.style.display = 'none';
            custom.name = 'project_key_custom';
            select.name = 'project_key';
            const tpl = templates[select.value];
            const nameInput = document.querySelector('input[name="name"]');
            const colorInput = document.querySelector('input[name="color"]');
            if (tpl && nameInput && !nameInput.dataset.touched) {
                const label = document.querySelector('input[name="instance_label"]');
                nameInput.value = tpl.name + (label && label.value ? ' (' + label.value + ')' : '');
            }
            if (tpl && colorInput) colorInput.value = tpl.color;
        }
    }

    select?.addEventListener('change', syncProjectKey);
    document.querySelector('input[name="name"]')?.addEventListener('input', function () {
        this.dataset.touched = '1';
    });
    document.querySelector('input[name="instance_label"]')?.addEventListener('input', function () {
        const nameInput = document.querySelector('input[name="name"]');
        if (nameInput) nameInput.dataset.touched = '';
        syncProjectKey();
    });
    syncProjectKey();

    const probe = document.getElementById('probe');
    const urlInput = document.querySelector('input[name="base_url"]');
    const result = document.getElementById('probe_result');

    async function runProbe() {
        const url = urlInput.value.trim();
        if (!url) return;
        probe.disabled = true;
        result.className = 'meta';
        result.textContent = 'جاري الفحص…';
        try {
            const response = await fetch(probe.dataset.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ base_url: url }),
            });
            const data = await response.json();
            if (urlInput.value.trim() !== url) return; // the address changed meanwhile
            result.className = 'pill ' + (data.ok ? 'ok' : 'bad');
            result.textContent = data.message || 'تعذر الفحص';
            // A new site that answers is filled in and monitored right away.
            if (data.ok && probe.dataset.create === '1') {
                document.querySelector('input[name="enabled"]').checked = true;
                const name = document.querySelector('input[name="name"]');
                if (data.name && !name.dataset.touched) {
                    const label = document.querySelector('input[name="instance_label"]')?.value;
                    name.value = data.name + (label ? ' (' + label + ')' : '');
                    name.dataset.touched = '1';
                }
            }
        } catch (e) {
            result.className = 'pill bad';
            result.textContent = 'تعذر الفحص. حدّث الصفحة وحاول مرة ثانية.';
        } finally {
            probe.disabled = false;
        }
    }

    probe?.addEventListener('click', runProbe);
    urlInput?.addEventListener('change', runProbe);
</script>
@endpush
