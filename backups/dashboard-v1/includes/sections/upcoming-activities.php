<?php
declare(strict_types=1);

$activities = $data['upcoming_activities'];
$totalUpcoming = (int) $data['stats']['upcoming_activities'];

$participationLabels = [
    'both'       => 'Attendees + Volunteers',
    'attendees'  => 'Attendees only',
    'volunteers' => 'Volunteers only',
];
?>
<section class="dashboard-cell cell--7 panel" aria-labelledby="upcoming-heading">
    <div class="panel-head">
        <div>
            <h2 class="panel-title" id="upcoming-heading">Upcoming activities</h2>
        </div>
        <span class="panel-head-meta">Showing <?= count($activities) ?> of <?= e((string) $totalUpcoming) ?></span>
    </div>

    <div class="activity-list">
        <?php foreach ($activities as $activity): ?>
            <?php
            $date = new DateTimeImmutable($activity['date']);
            $deadline = new DateTimeImmutable($activity['deadline']);
            $participation = $participationLabels[$activity['participation']] ?? 'Attendees';
            $attendeePct = $activity['attendees_capacity'] > 0
                ? (int) round($activity['attendees_registered'] / $activity['attendees_capacity'] * 100)
                : 0;
            $volunteerPct = $activity['volunteers_capacity'] > 0
                ? (int) round($activity['volunteers_registered'] / $activity['volunteers_capacity'] * 100)
                : 0;
            ?>
            <article class="activity-row">
                <div class="activity-date">
                    <span class="date-day"><?= e($date->format('d')) ?></span>
                    <span class="date-month"><?= e(strtoupper($date->format('M'))) ?></span>
                </div>

                <div class="activity-main">
                    <div class="activity-top">
                        <h3 class="activity-title"><?= e($activity['title']) ?></h3>
                        <span class="chip"><?= e($activity['category']) ?></span>
                    </div>

                    <p class="activity-meta">
                        <span><i class="bi bi-clock" aria-hidden="true"></i> <?= e($activity['time']) ?></span>
                        <span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e($activity['location']) ?></span>
                        <span><i class="bi bi-buildings" aria-hidden="true"></i> <?= e($activity['office']) ?></span>
                    </p>

                    <div class="cap-grid">
                        <?php if ($activity['attendees_capacity'] > 0): ?>
                            <div class="cap">
                                <div class="cap-row">
                                    <span>Attendees</span>
                                    <span class="cap-num"><?= e((string) $activity['attendees_registered']) ?>/<?= e((string) $activity['attendees_capacity']) ?></span>
                                </div>
                                <div class="meter" role="presentation">
                                    <span style="width: <?= e((string) $attendeePct) ?>%"></span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($activity['volunteers_capacity'] > 0): ?>
                            <div class="cap">
                                <div class="cap-row">
                                    <span>Volunteers</span>
                                    <span class="cap-num"><?= e((string) $activity['volunteers_registered']) ?>/<?= e((string) $activity['volunteers_capacity']) ?></span>
                                </div>
                                <div class="meter meter--volunteer" role="presentation">
                                    <span style="width: <?= e((string) $volunteerPct) ?>%"></span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="activity-side">
                    <span class="type-tag"><?= e($participation) ?></span>
                    <span class="deadline">Closes <?= e($deadline->format('j M')) ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
