<?php
declare(strict_types=1);

$stats = $data['stats'];

$total = (int) $stats['total_activities'];
$upcoming = (int) $stats['upcoming_activities'];
$ongoing = (int) $stats['ongoing_activities'];
$completed = (int) $stats['completed_activities'];

$composition = [
    ['label' => 'Upcoming', 'value' => $upcoming, 'key' => 'upcoming'],
    ['label' => 'Ongoing', 'value' => $ongoing, 'key' => 'ongoing'],
    ['label' => 'Completed', 'value' => $completed, 'key' => 'completed'],
];

$figures = [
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
    [
        'label' => 'Attendance rate',
        'value' => number_format((float) $stats['attendance_rate'], 1) . '%',
        'meta'  => number_format((int) $stats['attendance_present']) . ' present · '
                 . number_format((int) $stats['attendance_absent']) . ' absent',
    ],
];
?>
<section class="dashboard-cell cell--12 overview" aria-labelledby="overview-heading">
    <header class="section-head">
        <h2 class="section-title" id="overview-heading">Activity overview</h2>
        <span class="section-note">Demonstration figures</span>
    </header>

    <div class="overview-band">
        <div class="overview-lead">
            <p class="figure-label">Total activities</p>
            <p class="figure-total"><?= e(number_format($total)) ?></p>
            <p class="figure-meta">All recorded activities</p>
        </div>

        <div class="overview-body">
            <p class="figure-label">Activity composition</p>

            <div class="composition" aria-hidden="true">
                <?php foreach ($composition as $segment): ?>
                    <span class="comp-seg comp-seg--<?= e($segment['key']) ?>"
                          style="flex-grow: <?= e((string) $segment['value']) ?>"></span>
                <?php endforeach; ?>
            </div>

            <ul class="composition-legend">
                <?php foreach ($composition as $segment): ?>
                    <li>
                        <span class="legend-key legend-key--<?= e($segment['key']) ?>" aria-hidden="true"></span>
                        <span class="legend-label"><?= e($segment['label']) ?></span>
                        <span class="legend-value"><?= e(number_format($segment['value'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="overview-figures">
                <?php foreach ($figures as $figure): ?>
                    <div class="overview-figure">
                        <p class="figure-label"><?= e($figure['label']) ?></p>
                        <p class="figure-value"><?= e($figure['value']) ?></p>
                        <p class="figure-meta"><?= e($figure['meta']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
