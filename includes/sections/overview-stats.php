<?php
declare(strict_types=1);

$isDbError = isset($summaryError) ? (bool) $summaryError : !empty($dbError);
$stats = $dashboardSummary ?? [];

$total = (int) ($stats['total_activities'] ?? 0);
$published = (int) ($stats['published_activities'] ?? 0);
$draft = (int) ($stats['draft_activities'] ?? 0);
$completed = (int) ($stats['completed_activities'] ?? 0);

$other = max(0, $total - $published - $draft - $completed);

$composition = [
    ['label' => 'Published', 'value' => $published, 'key' => 'published'],
    ['label' => 'Drafts', 'value' => $draft, 'key' => 'draft'],
    ['label' => 'Completed', 'value' => $completed, 'key' => 'completed'],
];
if ($other > 0) {
    $composition[] = ['label' => 'Other / Cancelled', 'value' => $other, 'key' => 'other'];
}

$present = (int) ($stats['present_count'] ?? 0);
$absent = (int) ($stats['absent_count'] ?? 0);
$attendanceTotal = $present + $absent;

$figures = [
    [
        'label' => 'Pending registrations',
        'value' => $isDbError ? '—' : number_format((int) ($stats['pending_registrations'] ?? 0)),
        'meta'  => $isDbError ? 'Unavailable right now' : 'Awaiting coordinator review',
        'href'  => 'registrations.php?status=pending',
    ],
    [
        'label' => 'Approved participants',
        'value' => $isDbError ? '—' : number_format((int) ($stats['approved_registrations'] ?? 0)),
        'meta'  => $isDbError ? 'Unavailable right now' : 'Attendees and volunteers',
        'href'  => 'registrations.php?status=approved',
    ],
    [
        'label' => 'Attendance recorded',
        'value' => $isDbError ? '—' : number_format($attendanceTotal),
        'meta'  => $isDbError ? 'Unavailable right now' : 'Present and absent entries',
        'href'  => 'attendance.php',
    ],
];
?>
<section class="dashboard-cell cell--12 overview" aria-labelledby="overview-heading">
    <div class="section-head">
        <h2 class="section-title" id="overview-heading">Operational overview</h2>
        <span class="section-note"><?= $isDbError ? 'Unavailable' : 'Active barangay records' ?></span>
    </div>

    <div class="overview-band">
        <div class="overview-lead">
            <p class="figure-label">Total activities</p>
            <p class="figure-total"><?= $isDbError ? '—' : e(number_format($total)) ?></p>
            <p class="figure-meta"><?= $isDbError ? 'Unavailable right now' : 'All recorded activities' ?></p>
        </div>

        <div class="overview-body">
            <p class="figure-label">Activity composition</p>

            <div class="composition" aria-hidden="true">
                <?php if (!$isDbError && ($published + $draft + $completed + $other > 0)): ?>
                    <?php foreach ($composition as $segment): ?>
                        <?php if ($segment['value'] > 0): ?>
                            <span class="comp-seg comp-seg--<?= e($segment['key']) ?>"
                                  style="flex-grow: <?= e((string) $segment['value']) ?>"></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php if (!$isDbError): ?>
                <p class="visually-hidden">
                    Activity composition: <?= e((string) $published) ?> published, <?= e((string) $draft) ?> drafts, <?= e((string) $completed) ?> completed<?= $other > 0 ? ', ' . e((string) $other) . ' other or cancelled' : '' ?>.
                </p>
            <?php endif; ?>

            <ul class="composition-legend">
                <?php foreach ($composition as $segment): ?>
                    <li>
                        <span class="legend-key legend-key--<?= e($segment['key']) ?>" aria-hidden="true"></span>
                        <span class="legend-label"><?= e($segment['label']) ?></span>
                        <span class="legend-value"><?= $isDbError ? '—' : e(number_format($segment['value'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="overview-figures">
                <?php foreach ($figures as $figure): ?>
                    <div class="overview-figure">
                        <?php if (!$isDbError && !empty($figure['href'])): ?>
                            <a class="overview-figure-link" href="<?= e($figure['href']) ?>">
                                <p class="figure-label"><?= e($figure['label']) ?></p>
                                <p class="figure-value"><?= e($figure['value']) ?></p>
                                <p class="figure-meta"><?= e($figure['meta']) ?></p>
                            </a>
                        <?php else: ?>
                            <p class="figure-label"><?= e($figure['label']) ?></p>
                            <p class="figure-value"><?= e($figure['value']) ?></p>
                            <p class="figure-meta"><?= e($figure['meta']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
