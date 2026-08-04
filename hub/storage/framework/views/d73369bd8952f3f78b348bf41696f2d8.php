

<?php $__env->startSection('title', 'الإعدادات'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $pending = $migrationStatus['pending'] ?? [];
    $ran = $migrationStatus['ran'] ?? [];
?>

<div class="topbar">
    <div>
        <h1>الإعدادات</h1>
        <div class="meta">تشغيل migrations وإعدادات الـ Hub</div>
    </div>
    <a class="btn btn-ghost" href="<?php echo e(route('hub.settings')); ?>">تحديث الحالة</a>
</div>

<div class="stats">
    <div class="stat"><div class="label">Connection</div><div class="value" style="font-size:1.1rem;"><?php echo e($migrationStatus['connection']); ?></div></div>
    <div class="stat"><div class="label">Database</div><div class="value" style="font-size:.95rem; word-break:break-all;"><?php echo e($migrationStatus['database'] ?? '—'); ?></div></div>
    <div class="stat ok"><div class="label">Migrations منفّذة</div><div class="value"><?php echo e(count($ran)); ?></div></div>
    <div class="stat <?php echo e(count($pending) ? 'warn' : 'ok'); ?>"><div class="label">معلّقة</div><div class="value"><?php echo e(count($pending)); ?></div></div>
</div>

<?php if(session('migrate_output')): ?>
    <div class="panel">
        <h2>ناتج الأمر</h2>
        <pre class="mono" style="white-space:pre-wrap; margin:0; font-size:.85rem;"><?php echo e(session('migrate_output')); ?></pre>
    </div>
<?php endif; ?>

<div class="panel">
    <h2>تشغيل Migrations</h2>
    <p class="meta" style="margin-top:0;">
        يشغّل migrations على قاعدة الـ Hub فقط (SQLite/MySQL المحلي) — لا يمس أنظمة shipping وغيرها.
    </p>

    <?php if(count($pending) > 0): ?>
        <div class="flash warn" style="background:rgba(230,180,80,.12);border:1px solid rgba(230,180,80,.35);color:#f0d78c;">
            يوجد <?php echo e(count($pending)); ?> migration معلّق — شغّل migrate لتطبيقها.
        </div>
        <ul class="meta" style="margin:0 0 14px; padding-inline-start:18px;">
            <?php $__currentLoopData = $pending; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><code><?php echo e($name); ?></code></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    <?php else: ?>
        <div class="flash ok" style="margin-bottom:14px;">كل الـ migrations منفّذة — لا يوجد معلّق.</div>
    <?php endif; ?>

    <form method="post" action="<?php echo e(route('hub.settings.migrate')); ?>" class="form-grid" onsubmit="return confirm(document.getElementById('mode').value.includes('fresh') ? 'تحذير: migrate:fresh يحذف كل الجداول ثم يعيدها. متابعة؟' : 'تأكيد تشغيل migrate؟')">
        <?php echo csrf_field(); ?>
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
    <?php if(count($ran) === 0): ?>
        <div class="empty">لا يوجد سجل بعد</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>الاسم</th>
                    <th>Batch</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = array_reverse($ran); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="meta"><?php echo e(count($ran) - $i); ?></td>
                        <td><code><?php echo e($row['name']); ?></code></td>
                        <td><?php echo e($row['batch'] ?? '—'); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="panel">
    <h2>معلومات التطبيق</h2>
    <div class="kv">
        <div><div class="k">APP_NAME</div><div><?php echo e($app['name']); ?></div></div>
        <div><div class="k">APP_ENV</div><div><?php echo e($app['env']); ?></div></div>
        <div><div class="k">APP_URL</div><div class="mono"><?php echo e($app['url']); ?></div></div>
        <div><div class="k">Timezone</div><div><?php echo e($app['timezone']); ?></div></div>
        <div><div class="k">Debug</div><div><?php echo e($app['debug'] ? 'ON' : 'OFF'); ?></div></div>
        <div><div class="k">HUB_CLEAR_TOKEN</div><div><?php echo e($hub['clear_token_set'] ? 'معرّف' : 'غير معرّف'); ?></div></div>
        <div><div class="k">Poll interval</div><div><?php echo e($hub['poll_interval']); ?>s</div></div>
        <div><div class="k">HTTP timeout</div><div><?php echo e($hub['http_timeout']); ?>s</div></div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.hub', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Monitor\hub\resources\views/hub/settings/index.blade.php ENDPATH**/ ?>