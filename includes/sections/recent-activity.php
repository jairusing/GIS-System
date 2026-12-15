<?php
declare(strict_types=1);

$events = $recentAudits ?? [];
$activityTitlesById = [];
foreach ($activityFilterOptions ?? [] as $act) {
    $actId = (int) ($act['activity_id'] ?? 0);
    if ($actId > 0 && trim((string) ($act['title'] ?? '')) !== '') {
        $activityTitlesById[$actId] = (string) $act['title'];
    }
}
foreach ($upcomingActivities ?? [] as $act) {
    $actId = (int) ($act['activity_id'] ?? 0);
    if ($actId > 0 && trim((string) ($act['title'] ?? '')) !== '') {
        $activityTitlesById[$actId] = (string) $act['title'];
    }
}
$isAuditUnavailable = isset($auditError) ? (bool) $auditError : !empty($dbError);

$actionLabels = [
    'login.success'           => ['label' => 'signed in', 'icon' => 'bi-box-arrow-in-right', 'tone' => 'accent'],
    'logout'                  => ['label' => 'signed out', 'icon' => 'bi-box-arrow-right', 'tone' => 'ink'],
    'activity.created'        => ['label' => 'created activity', 'icon' => 'bi-calendar2-plus', 'tone' => 'accent'],
    'activity.updated'        => ['label' => 'updated activity', 'icon' => 'bi-pencil-square', 'tone' => 'ink'],
    'activity.status_changed' => ['label' => 'updated status on', 'icon' => 'bi-arrow-repeat', 'tone' => 'warn'],
    'registration.approved'   => ['label' => 'approved registration', 'icon' => 'bi-check2-circle', 'tone' => 'ok'],
    'registration.rejected'   => ['label' => 'rejected registration', 'icon' => 'bi-x-circle', 'tone' => 'warn'],
    'registration.submitted'  => ['label' => 'recorded registration', 'icon' => 'bi-person-plus', 'tone' => 'accent'],
    'attendance.recorded'     => ['label' => 'recorded attendance for', 'icon' => 'bi-clipboard2-check', 'tone' => 'ok'],
    'resident.updated'                      => ['label' => 'updated resident', 'icon' => 'bi-person-gear', 'tone' => 'ink'],
    'resident_account.verification_updated' => ['label' => 'updated verification for', 'icon' => 'bi-person-check', 'tone' => 'accent'],
];
?>
<section class="dashboard-cell cell--7 section" aria-labelledby="recent-heading">
    <div class="section-head">
        <h2 class="section-title" id="recent-heading">Recent system activity</h2>
        <span class="section-note"><?= $isAuditUnavailable ? 'Unavailable' : 'Latest ' . count($events) . ' entries' ?></span>
    </div>

    <?php if ($isAuditUnavailable): ?>
        <p class="footnote">Recent activity unavailable right now.</p>
    <?php elseif ($events === []): ?>
        <div class="empty-state">
            <span class="empty-mark" aria-hidden="true"><i class="bi bi-journal-text"></i></span>
            <h3>No audit entries yet</h3>
            <p>Staff sign-ins, activity edits, and registration decisions will appear here.</p>
        </div>
    <?php else: ?>
        <ol class="timeline">
            <?php foreach ($events as $event): ?>
                <?php
                $actionKey = (string) ($event['action'] ?? '');
                $fallbackAction = ucfirst(str_replace(['.', '_'], ' ', $actionKey));
                $meta = $actionLabels[$actionKey] ?? ['label' => $fallbackAction, 'icon' => 'bi-journal-check', 'tone' => 'ink'];
                $actor = trim((string) ($event['actor_username'] ?? 'system'));
                if ($actor === '') {
                    $actor = 'public';
                }
                $entityLabels = [
                    'staff_users'      => 'Staff account',
                    'resident_account' => 'Resident account',
                    'resident_accounts'=> 'Resident account',
                    'resident'         => 'Resident',
                    'activity'         => 'Activity',
                    'registration'     => 'Registration',
                    'attendance'       => 'Attendance',
                ];
                $rawEntity = trim((string) ($event['entity_type'] ?? ''));
                $entityId = (int) ($event['entity_id'] ?? 0);
                $details = json_decode((string) ($event['details'] ?? ''), true);
                if (!is_array($details)) {
                    $details = [];
                }
                $entityLabel = $entityLabels[$rawEntity] ?? ucfirst(str_replace('_', ' ', $rawEntity));
                $regRef = trim((string) ($details['reference'] ?? ($details['registration_reference'] ?? '')));
                $detailTitle = trim((string) ($details['title'] ?? ''));
                if ($rawEntity === 'activity' && $entityId > 0) {
                    $target = $activityTitlesById[$entityId] ?? ($detailTitle !== '' ? $detailTitle : $entityLabel . ' #' . $entityId);
                } elseif ($rawEntity === 'registration' && $regRef !== '') {
                    $target = 'Registration ' . $regRef;
                } elseif ($rawEntity === 'staff_users') {
                    $target = $entityLabel;
                } else {
                    $target = $entityLabel . ($entityId > 0 ? ' #' . $entityId : '');
                }
                $targetUrl = match ($rawEntity) {
                    'activity' => $entityId > 0 ? 'activity-details.php?id=' . $entityId : null,
                    'resident' => $entityId > 0 ? 'residents.php?id=' . $entityId : null,
                    'resident_account', 'resident_accounts' => 'residents.php#portal-accounts',
                    'registration' => $regRef !== '' ? 'registrations.php?search=' . urlencode($regRef) : 'registrations.php',
                    default => null,
                };
                $createdAt = activity_datetime($event['created_at'] ?? null);
                ?>
                <li class="timeline-item">
                    <span class="timeline-mark timeline-mark--<?= e($meta['tone']) ?>" aria-hidden="true">
                        <i class="bi <?= e($meta['icon']) ?>"></i>
                    </span>
                    <div class="timeline-body">
                        <p><strong><?= e($actor) ?></strong> <?= e($meta['label']) ?> <?php if ($targetUrl !== null): ?><a href="<?= e($targetUrl) ?>"><strong><?= e($target) ?></strong></a><?php else: ?><strong><?= e($target) ?></strong><?php endif; ?>.</p>
                        <p class="timeline-time"><?= e($createdAt !== null ? $createdAt->format('j M Y · g:i A') : '') ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <?php if (!$isAuditUnavailable): ?>
        <p class="footnote">
            Recent staff and registration actions.
            <?php if (function_exists('auth_can') && auth_can('view_audit_log')): ?>
                <a href="audit-logs.php">Open Audit Log</a>.
            <?php endif; ?>
        </p>
    <?php endif; ?>
</section>
