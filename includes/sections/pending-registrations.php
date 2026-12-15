<?php
declare(strict_types=1);

$registrations = $pendingRegistrations ?? [];
$totalPending = (int) ($dashboardSummary['pending_registrations'] ?? count($registrations));
$isPendingUnavailable = isset($pendingError) ? (bool) $pendingError : !empty($dbError);
?>
<section class="dashboard-cell cell--5 section" aria-labelledby="pending-heading">
    <div class="section-head">
        <h2 class="section-title" id="pending-heading">Pending registrations</h2>
        <span class="section-note"><?= $isPendingUnavailable ? 'Unavailable' : 'Pending queue: ' . count($registrations) . ' of ' . e(number_format($totalPending)) ?></span>
    </div>

    <?php if ($isPendingUnavailable): ?>
        <p class="footnote">Pending queue unavailable right now.</p>
    <?php elseif ($registrations === []): ?>
        <div class="empty-state">
            <span class="empty-mark" aria-hidden="true"><i class="bi bi-person-lines-fill"></i></span>
            <h3>No pending registrations</h3>
            <p>All submitted registrations have been reviewed.</p>
        </div>
    <?php else: ?>
        <div class="reg-list">
            <?php foreach ($registrations as $registration): ?>
                <?php
                $name = (string) ($registration['resident_name'] ?? 'Resident');
                $cleanName = trim((string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $name));
                $parts = preg_split('/\s+/u', $cleanName) ?: [$name];
                $firstWord = (string) ($parts[0] ?? 'R');
                $lastWord = count($parts) > 1 ? (string) $parts[count($parts) - 1] : '';
                $firstInitial = function_exists('mb_strtoupper') ? mb_strtoupper(mb_substr($firstWord, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($firstWord, 0, 1));
                $lastInitial = $lastWord !== '' ? (function_exists('mb_strtoupper') ? mb_strtoupper(mb_substr($lastWord, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($lastWord, 0, 1))) : '';
                $createdAt = activity_datetime($registration['created_at'] ?? null);
                $ref = (string) ($registration['reference'] ?? '');
                ?>
                <article class="reg-row">
                    <span class="reg-avatar" aria-hidden="true"><?= e($firstInitial . $lastInitial) ?></span>

                    <div class="reg-main">
                        <p class="reg-name"><?= e($name) ?></p>
                        <p class="reg-meta">
                            <?= e((string) ($registration['activity_title'] ?? '')) ?> · <?= e(ucfirst((string) ($registration['participation_role'] ?? ''))) ?>
                            <?php if (trim((string) ($registration['purok_address'] ?? '')) !== ''): ?>
                                · <?= e((string) $registration['purok_address']) ?>
                            <?php endif; ?>
                        </p>
                        <p class="reg-ref"><?= e($ref) ?><?= $createdAt !== null ? ' · ' . e($createdAt->format('j M Y')) : '' ?></p>
                    </div>

                    <div class="reg-actions">
                        <a class="btn btn--quiet reg-review-btn" href="registrations.php?status=pending&search=<?= urlencode($ref) ?>"
                           aria-label="<?= e($ref !== '' ? 'Review registration ' . $ref : 'Review registration') ?>">
                            <span>Review</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!$isPendingUnavailable): ?>
        <p class="footnote">
            <a href="registrations.php?status=pending">Open Registrations</a> to approve or reject pending entries.
        </p>
    <?php endif; ?>
</section>
