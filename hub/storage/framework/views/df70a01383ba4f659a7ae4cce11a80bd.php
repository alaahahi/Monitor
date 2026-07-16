

<?php $__env->startSection('title', 'إدارة الأنظمة'); ?>

<?php $__env->startSection('content'); ?>
    <div class="header">
        <div>
            <h1>إدارة الأنظمة والروابط</h1>
            <div class="meta">كل مشروع يمكنه عدة نسخ (Local / Production / …) كل نسخة بـ URL مستقل</div>
        </div>
        <a class="btn" href="<?php echo e(route('hub.systems.create')); ?>">+ إضافة نسخة / URL</a>
    </div>

    <p class="hint" style="margin-bottom:18px;">
        الموديل مربوط بالكود عبر Git. متغيرات <code>MONITOR_*</code> في كل سيرفر تُضبط يدوياً في <code>.env</code>.
        من هنا تربط فقط الـ URL لكل نسخة وتفعّلها.
    </p>

    <?php if($groups->isEmpty()): ?>
        <div class="empty">لا توجد أنظمة بعد. أضف أول نسخة.</div>
    <?php else: ?>
        <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $projectKey => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $template = $templates[$projectKey] ?? null;
                $color = $template['color'] ?? ($items->first()->color ?? '#38bdf8');
            ?>
            <div class="group-title">
                <span class="badge" style="border-color: <?php echo e($color); ?>;"><?php echo e($projectKey); ?></span>
                <?php echo e($template['name'] ?? $projectKey); ?>

                <span class="meta">(<?php echo e($items->count()); ?> نسخة)</span>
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
                        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $system): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td>
                                    <strong><?php echo e($system->name); ?></strong>
                                    <?php if($system->notes): ?>
                                        <div class="meta"><?php echo e(\Illuminate\Support\Str::limit($system->notes, 60)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><code><?php echo e($system->slug); ?></code></td>
                                <td style="direction:ltr; text-align:left;"><?php echo e($system->base_url); ?></td>
                                <td>
                                    <span class="status-pill <?php echo e($system->enabled ? 'ok' : 'bad'); ?>">
                                        <?php echo e($system->enabled ? 'مفعّل' : 'متوقف'); ?>

                                    </span>
                                    <?php if($system->last_error): ?>
                                        <div class="meta" style="color:#fecaca;"><?php echo e(\Illuminate\Support\Str::limit($system->last_error, 40)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="meta">
                                    <?php echo e($system->last_ok_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') ?? '—'); ?>

                                </td>
                                <td>
                                    <div class="actions" style="margin:0;">
                                        <a class="btn btn-ghost btn-sm" href="<?php echo e(route('hub.systems.edit', $system)); ?>">تعديل URL</a>
                                        <form method="post" action="<?php echo e(route('hub.systems.toggle', $system)); ?>">
                                            <?php echo csrf_field(); ?>
                                            <button class="btn btn-sm" type="submit"><?php echo e($system->enabled ? 'إيقاف' : 'تفعيل'); ?></button>
                                        </form>
                                        <?php if($system->enabled): ?>
                                            <a class="btn btn-ghost btn-sm" href="<?php echo e(route('hub.system', $system->slug)); ?>">مراقبة</a>
                                        <?php endif; ?>
                                        <form method="post" action="<?php echo e(route('hub.systems.destroy', $system)); ?>" onsubmit="return confirm('حذف هذه النسخة؟')">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('DELETE'); ?>
                                            <button class="btn btn-danger btn-sm" type="submit">حذف</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.hub', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Monitor\hub\resources\views/hub/systems/index.blade.php ENDPATH**/ ?>