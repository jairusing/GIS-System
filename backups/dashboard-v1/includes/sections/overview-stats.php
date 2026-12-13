<?php
declare(strict_types=1);

$stats = $data['stats'];

$primaryStats = [
    [
        'label' => 'Total activities',
        'value' => number_format((int) $stats['total_activities']),
        'meta'  => 'All recorded activities',
    ],
    [
        'label' => 'Upcoming activities',
        'value' => number_format((int) $stats['upcoming_activities']),
        'meta'  => 'Scheduled ahead',
    ],
    [
        'label' => 'Pending registrations',
        'value' => number_format((int) $stats['pending_registrations']),
        'meta'  => 'Awaiting coordinator review',
    ],
    [
        'label' => 'Registered participants',
        'value' => number_format((int) $stats['total_registered_participants']),
        'meta'  => 'Attendees and volunteers',
    ],
];
?>
<section class="dashboard-cell cell--12 panel stats-panel" aria-labelledby="overview-heading">
    <div class="panel-head">
        <div>
            <h2 class="panel-title" id="overview-heading">Overview</h2>
        </div>
        <span class="panel-head-meta">Demonstration figures</span>
    </div>

    <div class="stat-grid">
        <?php foreach ($primaryStats as $stat): ?>
            <div class="stat-cell">
                <p class="stat-label"><?= e($stat['label']) ?></p>
                <p class="stat-value"><?= e($stat['value']) ?></p>
                <p class="stat-meta"><?= e($stat['meta']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="stat-strip">
        <div class="stat-strip-item">
            <span class="strip-label">Ongoing</span>
            <span class="strip-value"><?= e(number_format((int) $stats['ongoing_activities'])) ?></span>
            <span class="strip-sub">activities in progress</span>
        </div>
        <div class="stat-strip-item">
            <span class="strip-label">Completed</span>
            <span class="strip-value"><?= e(number_format((int) $stats['completed_activities'])) ?></span>
            <span class="strip-sub">activities concluded</span>
        </div>
        <div class="stat-strip-item">
            <span class="strip-label">Attendance summary</span>
            <span class="strip-value"><?= e(number_format((float) $stats['attendance_rate'], 1)) ?>%</span>
            <span class="strip-sub">
                <?= e(number_format((int) $stats['attendance_present'])) ?> present ·
                <?= e(number_format((int) $stats['attendance_absent'])) ?> absent
            </span>
        </div>
    </div>
</section>
