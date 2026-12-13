<?php
declare(strict_types=1);

$events = $data['recent_activity'];
?>
<section class="dashboard-cell cell--5 panel" aria-labelledby="recent-heading">
    <div class="panel-head">
        <div>
            <h2 class="panel-title" id="recent-heading">Recent system activity</h2>
        </div>
        <span class="panel-head-meta">Audit feed preview</span>
    </div>

    <ol class="timeline">
        <?php foreach ($events as $event): ?>
            <?php $tone = in_array($event['tone'], ['accent', 'ok', 'warn', 'ink'], true) ? $event['tone'] : 'ink'; ?>
            <li class="timeline-item">
                <span class="timeline-mark timeline-mark--<?= e($tone) ?>" aria-hidden="true">
                    <i class="bi <?= e($event['icon']) ?>"></i>
                </span>
                <div class="timeline-body">
                    <p>
                        <strong><?= e($event['actor']) ?></strong>
                        <?= e($event['action']) ?>
                        <strong><?= e($event['target']) ?></strong>.
                    </p>
                    <p class="timeline-time"><?= e($event['time']) ?></p>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>

    <p class="panel-footnote">Fictional audit entries shown for interface preview only.</p>
</section>
