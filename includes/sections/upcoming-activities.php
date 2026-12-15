<?php
declare(strict_types=1);

$activities = $upcomingActivities ?? [];
$totalPublished = (int) ($dashboardSummary['published_activities'] ?? count($activities));

$participationLabels = [
    'both'       => 'Attendees + Volunteers',
    'attendees'  => 'Attendees only',
    'volunteers' => 'Volunteers only',
];
$isActivitiesUnavailable = isset($activitiesError) ? (bool) $activitiesError : !empty($dbError);
?>
<section class="dashboard-cell cell--7 section" aria-labelledby="upcoming-heading">
    <div class="section-head">
        <h2 class="section-title" id="upcoming-heading">Published activities</h2>
        <span class="section-note"><?= $isActivitiesUnavailable ? 'Unavailable' : 'Showing ' . count($activities) . ' of ' . e(number_format($totalPublished)) ?></span>
    </div>

    <?php if ($isActivitiesUnavailable): ?>
        <p class="footnote">Published activities unavailable right now.</p>
    <?php elseif ($activities === []): ?>
        <div class="empty-state">
            <span class="empty-mark" aria-hidden="true"><i class="bi bi-calendar2-week"></i></span>
            <h3>No published activities yet</h3>
            <p>Create or publish an activity to open public browsing and registration.</p>
            <?php if (function_exists('auth_can') && auth_can('manage_activities')): ?>
                <a class="btn btn--primary" href="activity-create.php">New activity</a>
            <?php else: ?>
                <a class="btn btn--quiet" href="activities.php">Open activities</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="activity-list">
            <?php foreach ($activities as $activity): ?>
                <?php
                $firstSession = $activity['sessions'][0] ?? null;
                $startsAt = activity_datetime($firstSession['starts_at'] ?? null);
                $deadline = activity_datetime($activity['deadline'] ?? null);
                $participation = $participationLabels[(string) ($activity['participation'] ?? 'attendees')] ?? 'Attendees';
                $attCap = (int) ($activity['attendees_capacity'] ?? 0);
                $attReg = (int) ($activity['attendees_registered'] ?? 0);
                $volCap = (int) ($activity['volunteers_capacity'] ?? 0);
                $volReg = (int) ($activity['volunteers_registered'] ?? 0);
                $attendeePct = $attCap > 0 ? min(100, (int) round($attReg / $attCap * 100)) : 0;
                $volunteerPct = $volCap > 0 ? min(100, (int) round($volReg / $volCap * 100)) : 0;
                $timeText = $startsAt !== null ? $startsAt->format('g:i A') : 'Schedule TBA';
                ?>
                <article class="activity-row">
                    <div class="activity-date">
                        <span class="date-day"><?= e($startsAt !== null ? $startsAt->format('d') : '--') ?></span>
                        <span class="date-month"><?= e($startsAt !== null ? strtoupper($startsAt->format('M')) : 'TBA') ?></span>
                    </div>

                    <div class="activity-main">
                        <div class="activity-top">
                            <h3 class="activity-title">
                                <a href="activity-details.php?id=<?= (int) $activity['activity_id'] ?>"><?= e((string) $activity['title']) ?></a>
                            </h3>
                            <span class="chip"><?= e((string) ($activity['category'] ?? 'General')) ?></span>
                        </div>

                        <p class="activity-meta">
                            <span><i class="bi bi-clock" aria-hidden="true"></i> <?= e($timeText) ?></span>
                            <span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e((string) ($activity['location'] ?? '')) ?></span>
                        </p>

                        <?php if ($attCap > 0 || $volCap > 0): ?>
                            <div class="cap-grid">
                                <?php if ($attCap > 0): ?>
                                    <div class="cap">
                                        <div class="cap-row">
                                            <span>Attendees</span>
                                            <span class="cap-num"><?= e((string) $attReg) ?>/<?= e((string) $attCap) ?></span>
                                        </div>
                                        <div class="meter" role="presentation">
                                            <span style="width: <?= e((string) $attendeePct) ?>%"></span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($volCap > 0): ?>
                                    <div class="cap">
                                        <div class="cap-row">
                                            <span>Volunteers</span>
                                            <span class="cap-num"><?= e((string) $volReg) ?>/<?= e((string) $volCap) ?></span>
                                        </div>
                                        <div class="meter meter--volunteer" role="presentation">
                                            <span style="width: <?= e((string) $volunteerPct) ?>%"></span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="activity-side">
                        <span class="type-tag"><?= e($participation) ?></span>
                        <span class="deadline">
                            <?php if ($deadline !== null): ?>
                                <?= $deadline < new DateTimeImmutable('now') ? 'Closed ' : 'Closes ' ?><?= e($deadline->format('j M')) ?>
                            <?php else: ?>
                                No deadline
                            <?php endif; ?>
                        </span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="footnote">
            <a href="activities.php">Open Activities</a> to manage schedules, capacity, or publish new events.
        </p>
    <?php endif; ?>
</section>
