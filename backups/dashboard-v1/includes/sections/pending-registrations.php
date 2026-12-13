<?php
declare(strict_types=1);

$registrations = $data['pending_registrations'];
$totalPending = (int) $data['stats']['pending_registrations'];
?>
<section class="dashboard-cell cell--5 panel" aria-labelledby="pending-heading">
    <div class="panel-head">
        <div>
            <h2 class="panel-title" id="pending-heading">Pending registrations</h2>
        </div>
        <span class="panel-head-meta">Showing <?= count($registrations) ?> of <?= e((string) $totalPending) ?></span>
    </div>

    <div class="reg-list">
        <?php foreach ($registrations as $registration): ?>
            <?php
            $parts = preg_split('/\s+/', trim($registration['name'])) ?: [$registration['name']];
            $firstInitial = strtoupper(substr($parts[0], 0, 1));
            $lastInitial = count($parts) > 1 ? strtoupper(substr($parts[count($parts) - 1], 0, 1)) : '';
            ?>
            <article class="reg-row">
                <span class="reg-avatar" aria-hidden="true"><?= e($firstInitial . $lastInitial) ?></span>

                <div class="reg-main">
                    <p class="reg-name"><?= e($registration['name']) ?></p>
                    <p class="reg-meta">
                        <?= e($registration['activity']) ?> · <?= e($registration['type']) ?>
                        · <?= e($registration['purok']) ?>
                    </p>
                    <p class="reg-ref"><?= e($registration['reference']) ?> · <?= e($registration['submitted']) ?></p>
                </div>

                <span class="badge-pending">Pending</span>

                <div class="reg-actions">
                    <button class="icon-btn" type="button" disabled title="Approve (inactive in preview)"
                            aria-label="Approve registration (inactive in preview)">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                    </button>
                    <button class="icon-btn icon-btn--muted" type="button" disabled title="Reject (inactive in preview)"
                            aria-label="Reject registration (inactive in preview)">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <p class="panel-footnote">Approval and rejection actions are inactive in this UI preview.</p>
</section>
