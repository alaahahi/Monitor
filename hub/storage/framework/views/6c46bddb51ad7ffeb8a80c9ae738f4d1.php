

<?php $__env->startSection('title', $mode === 'create' ? 'إضافة نسخة' : 'تعديل النظام'); ?>

<?php $__env->startSection('content'); ?>
    <div class="header">
        <div>
            <div class="meta" style="margin-bottom:6px;"><a href="<?php echo e(route('hub.systems.index')); ?>">← رجوع</a></div>
            <h1><?php echo e($mode === 'create' ? 'إضافة نسخة / URL' : 'تعديل: '.$system->name); ?></h1>
            <div class="meta">نفس المشروع يمكن تكراره: Local + Production + أي سيرفر آخر</div>
        </div>
    </div>

    <div class="form-card">
        <form method="post" action="<?php echo e($mode === 'create' ? route('hub.systems.store') : route('hub.systems.update', $system)); ?>">
            <?php echo csrf_field(); ?>
            <?php if($mode === 'edit'): ?>
                <?php echo method_field('PUT'); ?>
            <?php endif; ?>

            <div class="form-grid two">
                <div>
                    <label>المشروع (project_key)</label>
                    <select name="project_key" id="project_key">
                        <?php $__currentLoopData = $templates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $tpl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($key); ?>" <?php if(old('project_key', $system->project_key) === $key): echo 'selected'; endif; ?>>
                                <?php echo e($tpl['name']); ?> (<?php echo e($key); ?>)
                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <option value="custom" <?php if(! array_key_exists(old('project_key', $system->project_key), $templates) && filled(old('project_key', $system->project_key))): echo 'selected'; endif; ?>>
                            مخصص…
                        </option>
                    </select>
                    <input type="text" name="project_key_custom" id="project_key_custom" class="mt"
                           placeholder="project-key مخصص"
                           value="<?php echo e(array_key_exists(old('project_key', $system->project_key), $templates) ? '' : old('project_key', $system->project_key)); ?>"
                           style="margin-top:8px; <?php echo e(array_key_exists(old('project_key', $system->project_key ?: 'shipping'), $templates) ? 'display:none' : ''); ?>">
                    <?php $__errorArgs = ['project_key'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="error-text"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <?php if($mode === 'create'): ?>
                    <div>
                        <label>تسمية النسخة (اختياري)</label>
                        <input type="text" name="instance_label" value="<?php echo e(old('instance_label')); ?>" placeholder="local / production / kirkuk">
                        <div class="hint">تُستخدم لبناء الـ slug مثل shipping-production</div>
                    </div>
                <?php else: ?>
                    <div>
                        <label>Slug (معرّف ثابت)</label>
                        <input type="text" name="slug" value="<?php echo e(old('slug', $system->slug)); ?>" required>
                        <?php $__errorArgs = ['slug'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="error-text"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                <?php endif; ?>

                <div>
                    <label>اسم العرض</label>
                    <input type="text" name="name" value="<?php echo e(old('name', $system->name)); ?>" required>
                    <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="error-text"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label>Base URL</label>
                    <input type="url" name="base_url" value="<?php echo e(old('base_url', $system->base_url)); ?>" placeholder="https://example.com" required style="direction:ltr; text-align:left;">
                    <div class="hint">بدون slash نهائي — Hub يستدعي /monitor/api/overview</div>
                    <?php $__errorArgs = ['base_url'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <div class="error-text"><?php echo e($message); ?></div> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div>
                    <label>اللون</label>
                    <input type="color" name="color" value="<?php echo e(old('color', $system->color ?: '#38bdf8')); ?>">
                </div>

                <div>
                    <label>Tags (مفصولة بفاصلة)</label>
                    <input type="text" name="tags" value="<?php echo e(old('tags', is_array($system->tags) ? implode(',', $system->tags) : '')); ?>" placeholder="local,production">
                </div>

                <div>
                    <label>Timeout (ث)</label>
                    <input type="number" name="timeout_sec" value="<?php echo e(old('timeout_sec', $system->timeout_sec ?: 12)); ?>" min="3" max="120">
                </div>

                <div>
                    <label>Poll interval (ث)</label>
                    <input type="number" name="poll_interval_sec" value="<?php echo e(old('poll_interval_sec', $system->poll_interval_sec ?: 60)); ?>" min="10" max="3600">
                </div>
            </div>

            <div style="margin-top:12px;">
                <label>ملاحظات</label>
                <textarea name="notes"><?php echo e(old('notes', $system->notes)); ?></textarea>
            </div>

            <label class="check">
                <input type="checkbox" name="enabled" value="1" <?php if(old('enabled', $system->enabled)): echo 'checked'; endif; ?>>
                مفعّل للمراقبة الآن
            </label>

            <div class="actions">
                <button class="btn" type="submit"><?php echo e($mode === 'create' ? 'حفظ النسخة' : 'تحديث'); ?></button>
                <a class="btn btn-ghost" href="<?php echo e(route('hub.systems.index')); ?>">إلغاء</a>
            </div>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
    const select = document.getElementById('project_key');
    const custom = document.getElementById('project_key_custom');
    const templates = <?php echo json_encode($templates, 15, 512) ?>;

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
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.hub', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Monitor\hub\resources\views/hub/systems/form.blade.php ENDPATH**/ ?>