

<?php $__env->startSection('title', 'مراقبة الأنظمة المركزية'); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $totals = $snapshot['totals'] ?? ['total' => 0, 'online' => 0, 'offline' => 0];
        $systems = $snapshot['systems'] ?? [];
        $alerts = array_slice($snapshot['alerts'] ?? [], 0, 10);
        $polledAt = $snapshot['polled_at'] ?? null;
    ?>

    <div class="header">
        <div>
            <h1>مراقبة الأنظمة المركزية</h1>
            <div class="meta">
                آخر تحديث:
                <?php echo e($polledAt ? \Illuminate\Support\Carbon::parse($polledAt)->timezone(config('app.timezone'))->format('Y-m-d H:i:s') : '—'); ?>

            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn" href="<?php echo e(route('hub.dashboard', ['refresh' => 1])); ?>">تحديث الآن</a>
            <a class="btn btn-ghost" href="<?php echo e(route('hub.systems.index')); ?>">إدارة الروابط</a>
            <a class="btn btn-ghost" href="<?php echo e(route('hub.api.snapshot', ['refresh' => 1])); ?>" target="_blank">JSON</a>
        </div>
    </div>

    <div class="stats">
        <div class="stat">
            <div class="label">إجمالي الأنظمة</div>
            <div class="value"><?php echo e($totals['total']); ?></div>
        </div>
        <div class="stat online">
            <div class="label">Online</div>
            <div class="value"><?php echo e($totals['online']); ?></div>
        </div>
        <div class="stat offline">
            <div class="label">Offline</div>
            <div class="value"><?php echo e($totals['offline']); ?></div>
        </div>
    </div>

    <?php if(count($alerts) > 0): ?>
        <div class="alerts">
            <h2>تنبيهات عاجلة</h2>
            <?php $__currentLoopData = $alerts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $alert): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="alert-row">
                    <span class="badge" style="border-color: <?php echo e($alert['system_color'] ?? '#38bdf8'); ?>;">
                        <?php echo e($alert['system_name'] ?? $alert['system_id'] ?? '—'); ?>

                    </span>
                    <span>
                        <strong><?php echo e($alert['metric'] ?? 'alert'); ?></strong>
                        — قيمة <?php echo e($alert['value'] ?? '—'); ?>

                        <?php if(isset($alert['threshold'])): ?>
                            / حد <?php echo e($alert['threshold']); ?>

                        <?php endif; ?>
                        <?php if(!empty($alert['url'])): ?>
                            <span class="meta"> · <?php echo e(\Illuminate\Support\Str::limit($alert['url'], 60)); ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="meta"><?php echo e($alert['timestamp'] ?? ''); ?></span>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>

    <?php if(count($systems) === 0): ?>
        <div class="empty">
            لا توجد أنظمة مفعّلة.
            <a href="<?php echo e(route('hub.systems.index')); ?>">أضف أو فعّل URL من إدارة الأنظمة</a>.
        </div>
    <?php else: ?>
        <div class="grid">
            <?php $__currentLoopData = $systems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $system): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $summary = data_get($system, 'metrics.summary', []);
                    $status = $system['status'] ?? [];
                    $ok = (bool) ($system['ok'] ?? false);
                    $avgMs = $summary['avg_response_ms'] ?? null;
                ?>
                <a class="card" href="<?php echo e(route('hub.system', $system['system_id'])); ?>"
                   style="--accent-color: <?php echo e($system['color'] ?? '#38bdf8'); ?>">
                    <div class="card-head">
                        <div>
                            <h3><?php echo e($system['name']); ?></h3>
                            <div class="meta"><?php echo e($system['project'] ?? $system['hostname'] ?? '—'); ?></div>
                        </div>
                        <span class="status-pill <?php echo e($ok ? 'ok' : 'bad'); ?>">
                            <?php echo e($ok ? 'Online' : 'Offline'); ?>

                        </span>
                    </div>

                    <div class="kv">
                        <div>
                            <div class="k">Threads</div>
                            <div><?php echo e($status['threads_connected'] ?? '—'); ?></div>
                        </div>
                        <div>
                            <div class="k">Memory</div>
                            <div><?php echo e($status['memory'] ?? '—'); ?></div>
                        </div>
                        <div>
                            <div class="k">طلبات اليوم</div>
                            <div><?php echo e($summary['total_requests'] ?? '—'); ?></div>
                        </div>
                        <div>
                            <div class="k">متوسط الاستجابة</div>
                            <div>
                                <?php if($avgMs === null): ?>
                                    —
                                <?php elseif($avgMs >= 1000): ?>
                                    <?php echo e(number_format($avgMs / 1000, 2)); ?>s
                                <?php else: ?>
                                    <?php echo e(number_format((float) $avgMs, 0)); ?>ms
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <div class="k">تنبيهات</div>
                            <div><?php echo e($system['alerts_count'] ?? 0); ?></div>
                        </div>
                        <div>
                            <div class="k">Latency</div>
                            <div><?php echo e($system['latency_ms'] !== null ? $system['latency_ms'].'ms' : '—'); ?></div>
                        </div>
                    </div>

                    <?php if(!empty($system['error'])): ?>
                        <div class="error-line"><?php echo e(\Illuminate\Support\Str::limit($system['error'], 120)); ?></div>
                    <?php endif; ?>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.hub', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Monitor\hub\resources\views/hub/dashboard.blade.php ENDPATH**/ ?>