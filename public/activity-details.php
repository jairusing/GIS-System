<?php
declare(strict_types=1);

/**
 * TulongGIS — Activity details and status actions.
 * Reads from the Stage 3 service and saves approved status transitions.
 */

require __DIR__ . '/../includes/resident-auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/activity-service.php';

$authUser = auth_user();

if ($authUser !== null && $authUser['must_change_password']) {
    auth_redirect('password-change.php');
}

$isStaff = $authUser !== null;
$canManage = $authUser !== null && auth_user_can($authUser, 'manage_activities');
$service = new ActivityService(db());
$activityId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$record = is_int($activityId) && $activityId > 0 ? $service->getActivity($activityId) : null;

if ($record !== null && !$isStaff && (string) $record['status'] !== 'published') {
    $record = null;
}

if ($record !== null && $isStaff && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!auth_user_can($authUser, 'manage_activities')) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    }

    if (!auth_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    }

    $targetStatuses = [
        'publish' => 'published',
        'postpone' => 'postponed',
        'cancel' => 'cancelled',
        'complete' => 'completed',
    ];
    $action = strtolower(trim((string) ($_POST['action'] ?? '')));
    $toStatus = $targetStatuses[$action] ?? '';

    if ($toStatus === '') {
        auth_flash('error', 'Select a valid activity action.');
        auth_redirect('activity-details.php?id=' . (int) $record['activity_id']);
    }

    try {
        $updated = $service->changeStatus(
            (int) $record['activity_id'],
            $toStatus,
            (string) ($_POST['note'] ?? ''),
            $authUser
        );
        auth_flash('success', 'Activity ' . $updated['reference'] . ' is now ' . activity_status_label($toStatus) . '.');
        auth_redirect('activity-details.php?id=' . (int) $updated['activity_id']);
    } catch (ActivityValidationException $exception) {
        $errors = $exception->errors();
        auth_flash('error', (string) reset($errors));
        auth_redirect('activity-details.php?id=' . (int) $record['activity_id']);
    } catch (ActivityConflictException | ActivityNotFoundException $exception) {
        auth_flash('error', $exception->getMessage());
        auth_redirect('activity-details.php?id=' . (int) $record['activity_id']);
    } catch (ActivityAuthorizationException) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    } catch (Throwable $exception) {
        error_log('TulongGIS activity status change failed: ' . $exception->getMessage());
        auth_flash('error', 'The status change could not be saved. Please try again.');
        auth_redirect('activity-details.php?id=' . (int) $record['activity_id']);
    }
}

$pageDescription = $isStaff
    ? 'Review an activity record in the TulongGIS Coordinator workspace.'
    : 'Review a published community activity for Barangay Balele.';
$activeNav = 'activities';
$pageStyles = ['assets/css/activities.css'];
$pageScripts = ['assets/js/activities.js'];
$dataModeLabel = 'Live records';

if ($record === null) {
    http_response_code(404);
    $pageTitle = 'Activity not found';
    $topbarTitle = 'Activity details';
    $topbarSubtitle = $isStaff
        ? 'The requested activity record could not be found.'
        : 'Published activity records are available from the public activities list.';

    require __DIR__ . '/../includes/head.php';
    ?>
    <div class="app-shell">
        <?php require __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="app-body">
            <?php require __DIR__ . '/../includes/topbar.php'; ?>
            <main class="app-main" id="main">
                <nav class="breadcrumb-line" aria-label="Breadcrumb">
                    <a href="activities.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Activities</a>
                </nav>
                <section class="not-found-panel">
                    <span class="not-found-mark" aria-hidden="true"><i class="bi bi-file-earmark-x"></i></span>
                    <p class="eyebrow">Record unavailable</p>
                    <h2>This activity could not be found</h2>
                    <p>The record may not exist, or the link may be incomplete.</p>
                    <a class="btn btn--primary" href="activities.php">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Return to activities</span>
                    </a>
                </section>
            </main>
        </div>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$activity = activity_view($record);
$pageTitle = 'Activity details';
$topbarTitle = 'Activity details';
$topbarSubtitle = $isStaff
    ? 'Review the activity record and its available management actions.'
    : 'Review the published schedule, location, and participation details.';

$status = (string) $activity['status'];
$isTerminal = in_array($status, ['cancelled', 'completed'], true);
$actionCatalogue = [
    'published' => ['key' => 'publish', 'label' => 'Publish', 'icon' => 'bi-megaphone', 'tone' => 'primary'],
    'postponed' => ['key' => 'postpone', 'label' => 'Postpone', 'icon' => 'bi-calendar2-x', 'tone' => 'neutral'],
    'cancelled' => ['key' => 'cancel', 'label' => 'Cancel', 'icon' => 'bi-x-octagon', 'tone' => 'danger'],
    'completed' => ['key' => 'complete', 'label' => 'Complete', 'icon' => 'bi-check2-circle', 'tone' => 'neutral'],
];
$statusActions = [];
if ($canManage) {
    foreach ($service->allowedTransitions($status) as $toStatus) {
        $statusActions[] = $actionCatalogue[$toStatus];
    }
}
$dateParts = activity_date_parts((string) $activity['start_date']);
$attendeePercent = activity_capacity_percent((int) $activity['attendees_registered'], (int) $activity['attendees_capacity']);
$volunteerPercent = activity_capacity_percent((int) $activity['volunteers_registered'], (int) $activity['volunteers_capacity']);
$descriptionParagraphs = preg_split('/\R{2,}/', trim((string) $activity['description'])) ?: [];

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <div class="demo-strip" role="note">
                <i class="bi bi-info-square" aria-hidden="true"></i>
                <span><strong>Live records.</strong> This activity is stored in TulongGIS. <?= $isStaff ? 'Status changes are saved and recorded in the activity history.' : 'Only published activities are shown to guests.' ?></span>
            </div>

            <nav class="breadcrumb-line" aria-label="Breadcrumb">
                <a href="activities.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Activities</a>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <span aria-current="page"><?= e((string) $activity['reference']) ?></span>
            </nav>

            <header class="detail-hero">
                <div class="detail-hero-main">
                    <div class="ledger-kicker">
                        <span class="status-pill status-pill--<?= e(activity_status_class($status)) ?>">
                            <span class="status-dot" aria-hidden="true"></span>
                            <?= e(activity_status_label($status)) ?>
                        </span>
                        <span class="chip"><?= e((string) $activity['category']) ?></span>
                    </div>
                    <h2 class="detail-title"><?= e((string) $activity['title']) ?></h2>
                    <p class="detail-summary"><?= e((string) $activity['summary']) ?></p>
                </div>
                <div class="detail-hero-actions">
                    <?php if (!$isStaff && $status === 'published' && !empty($activity['is_registration_open'])): ?>
                        <a class="btn btn--primary" href="register.php?id=<?= (int) $activity['activity_id'] ?>">
                            <i class="bi bi-person-plus" aria-hidden="true"></i>
                            <span>Register now</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($canManage): ?>
                        <a class="btn btn--quiet" href="registrations.php?activity_id=<?= (int) $activity['activity_id'] ?>">
                            <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                            <span>Registrations</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($canManage && !$isTerminal): ?>
                        <a class="btn btn--quiet" href="activity-edit.php?id=<?= (int) $activity['activity_id'] ?>">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                            <span>Edit activity</span>
                        </a>
                    <?php else: ?>
                        <a class="btn btn--quiet" href="activities.php">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                            <span>Back to activities</span>
                        </a>
                    <?php endif; ?>
                </div>
            </header>

            <div class="detail-grid">
                <div class="detail-main">
                    <section class="detail-section" aria-labelledby="about-activity-title">
                        <div class="section-head">
                            <h3 class="section-title" id="about-activity-title">About this activity</h3>
                            <span class="section-note"><?= e((string) $activity['reference']) ?></span>
                        </div>
                        <div class="prose">
                            <?php foreach ($descriptionParagraphs as $paragraph): ?>
                                <p><?= nl2br(e(trim($paragraph))) ?></p>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="detail-section" aria-labelledby="schedule-title">
                        <div class="section-head">
                            <h3 class="section-title" id="schedule-title">Schedule &amp; location</h3>
                            <span class="section-note">Asia/Manila time</span>
                        </div>
                        <div class="fact-grid">
                            <?php foreach ($activity['sessions'] as $index => $session): ?>
                                <div class="fact">
                                    <span class="fact-label">Session <?= (int) $index + 1 ?></span>
                                    <span class="fact-value"><?= e((string) $session['label']) ?></span>
                                </div>
                            <?php endforeach; ?>
                            <div class="fact">
                                <span class="fact-label">Location</span>
                                <span class="fact-value"><?= e((string) $activity['location']) ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Registration deadline</span>
                                <span class="fact-value"><?= e(activity_date_label((string) $activity['deadline'])) ?></span>
                            </div>
                        </div>
                        <p class="section-footnote">Session times are stored and displayed in Asia/Manila.</p>
                    </section>

                    <section class="detail-section" aria-labelledby="participation-title">
                        <div class="section-head">
                            <h3 class="section-title" id="participation-title">Participation &amp; registration</h3>
                            <span class="section-note"><?= e(activity_participation_label((string) $activity['participation'])) ?></span>
                        </div>

                        <div class="capacity-grid capacity-grid--detail">
                            <?php if (activity_includes_attendees((string) $activity['participation'])): ?>
                                <div class="capacity-item capacity-item--detail">
                                    <div class="capacity-head">
                                        <span>Attendees</span>
                                        <span class="capacity-numbers"><?= (int) $activity['attendees_registered'] ?> / <?= (int) $activity['attendees_capacity'] ?></span>
                                    </div>
                                    <div class="meter meter--tall">
                                        <span style="width: <?= $attendeePercent ?>%"></span>
                                    </div>
                                    <span class="capacity-caption"><?= $attendeePercent ?>% of attendee capacity</span>
                                </div>
                            <?php endif; ?>

                            <?php if (activity_includes_volunteers((string) $activity['participation'])): ?>
                                <div class="capacity-item capacity-item--detail">
                                    <div class="capacity-head">
                                        <span>Volunteers</span>
                                        <span class="capacity-numbers"><?= (int) $activity['volunteers_registered'] ?> / <?= (int) $activity['volunteers_capacity'] ?></span>
                                    </div>
                                    <div class="meter meter--tall meter--volunteer">
                                        <span style="width: <?= $volunteerPercent ?>%"></span>
                                    </div>
                                    <span class="capacity-caption"><?= $volunteerPercent ?>% of volunteer capacity</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="fact-grid fact-grid--tight">
                            <div class="fact">
                                <span class="fact-label">Participation type</span>
                                <span class="fact-value"><?= e(activity_participation_label((string) $activity['participation'])) ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Proof of identity</span>
                                <span class="fact-value"><?= $activity['require_id'] ? 'Required' : 'Not required' ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Registration state</span>
                                <span class="fact-value"><?= e(activity_registration_note($activity)) ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Waitlist</span>
                                <span class="fact-value">None in the initial prototype</span>
                            </div>
                        </div>
                    </section>

                    <section class="detail-section" aria-labelledby="organizer-title">
                        <div class="section-head">
                            <h3 class="section-title" id="organizer-title">Organizer &amp; record</h3>
                            <span class="section-note"><?= $isStaff ? 'Shared across coordinators' : 'Public record' ?></span>
                        </div>
                        <div class="fact-grid">
                            <div class="fact">
                                <span class="fact-label">Organizing office</span>
                                <span class="fact-value"><?= e((string) $activity['office']) ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Activity creator</span>
                                <span class="fact-value"><?= e(activity_creator_credit($activity)) ?></span>
                            </div>
                            <?php if ($isStaff): ?>
                                <div class="fact">
                                    <span class="fact-label">Created by account</span>
                                    <span class="fact-value"><?= e((string) $activity['created_by_name']) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="fact">
                                <span class="fact-label">Record reference</span>
                                <span class="fact-value mono-value"><?= e((string) $activity['reference']) ?></span>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="detail-aside" aria-label="Activity summary and actions">
                    <div class="poster-frame">
                        <div class="poster-placeholder" aria-label="No poster provided">
                            <span class="poster-date" aria-hidden="true">
                                <span><?= e($dateParts['day']) ?></span>
                                <span><?= e($dateParts['month']) ?></span>
                            </span>
                            <i class="bi bi-image" aria-hidden="true"></i>
                            <span class="poster-caption">No poster provided</span>
                        </div>
                        <div class="poster-foot">
                            <span class="type-tag"><?= e(activity_participation_short((string) $activity['participation'])) ?></span>
                            <span class="poster-ref"><?= e((string) $activity['reference']) ?></span>
                        </div>
                    </div>

                    <?php if ($isStaff): ?>
                    <section class="aside-panel" aria-labelledby="status-actions-title">
                        <div class="section-head">
                            <h3 class="section-title" id="status-actions-title">Status</h3>
                            <span class="status-pill status-pill--<?= e(activity_status_class($status)) ?>">
                                <span class="status-dot" aria-hidden="true"></span>
                                <?= e(activity_status_label($status)) ?>
                            </span>
                        </div>

                        <?php if (trim((string) $activity['status_note']) !== ''): ?>
                            <div class="status-note">
                                <span class="fact-label">Latest note</span>
                                <p><?= e((string) $activity['status_note']) ?></p>
                            </div>
                        <?php else: ?>
                            <p class="aside-copy">No status note has been recorded for this activity.</p>
                        <?php endif; ?>

                        <?php if ($canManage && $statusActions !== []): ?>
                            <div class="action-stack" aria-label="Available status actions">
                                <?php foreach ($statusActions as $action): ?>
                                    <button class="btn btn--<?= $action['tone'] === 'primary' ? 'primary' : ($action['tone'] === 'danger' ? 'danger' : 'quiet') ?> btn--block"
                                            type="button"
                                            data-activity-action="<?= e($action['key']) ?>"
                                            data-activity-title="<?= e((string) $activity['title']) ?>"
                                            data-activity-ref="<?= e((string) $activity['reference']) ?>"
                                            data-action-label="<?= e($action['label']) ?>">
                                        <i class="bi <?= e($action['icon']) ?>" aria-hidden="true"></i>
                                        <span><?= e($action['label']) ?> activity</span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <p class="aside-footnote">Only the approved status transitions are offered. Every change is recorded in the activity history.</p>
                        <?php elseif ($canManage): ?>
                            <p class="aside-copy">This record is closed and has no further status actions.</p>
                        <?php else: ?>
                            <p class="aside-copy">Your account cannot change this activity's status.</p>
                        <?php endif; ?>
                    </section>

                    <section class="aside-panel" aria-labelledby="record-meta-title">
                        <div class="section-head">
                            <h3 class="section-title" id="record-meta-title">Record</h3>
                        </div>
                        <dl class="record-list">
                            <div>
                                <dt>Created</dt>
                                <dd><?= e((string) $activity['created_at']) ?></dd>
                            </div>
                            <div>
                                <dt>Last updated</dt>
                                <dd><?= e((string) $activity['updated_at']) ?></dd>
                            </div>
                            <div>
                                <dt>Visibility</dt>
                                <dd><?= $status === 'published' ? 'Visible to guests' : 'Not publicly visible' ?></dd>
                            </div>
                        </dl>
                        <div class="preview-callout">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                            <p><strong>History kept.</strong> Status changes and activity edits are written to the audit history.</p>
                        </div>
                    </section>
                    <?php endif; ?>
                </aside>
            </div>
        </main>
    </div>
</div>

<?php if ($isStaff): ?>
<dialog class="activity-dialog" id="activityActionDialog" aria-labelledby="actionDialogTitle" aria-describedby="actionDialogBody">
    <form method="post" action="activity-details.php?id=<?= (int) $activity['activity_id'] ?>">
        <?= auth_csrf_input() ?>
        <input type="hidden" name="action" id="actionDialogAction" value="">

        <div class="dialog-head">
            <span class="dialog-kicker">Status action</span>
            <button class="dialog-close" type="button" data-dialog-close aria-label="Close status action">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <h2 class="dialog-title" id="actionDialogTitle">Confirm action</h2>
        <p class="dialog-copy" id="actionDialogBody"></p>

        <div class="dialog-record">
            <span class="dialog-record-title" id="actionDialogActivity"></span>
            <span class="dialog-record-ref" id="actionDialogRef"></span>
        </div>

        <label class="dialog-note" id="actionDialogNoteWrap" for="actionDialogNote" hidden>
            <span class="field-label">Optional note</span>
            <textarea class="form-input" id="actionDialogNote" name="note" rows="3" maxlength="1000" placeholder="Add context for this change"></textarea>
        </label>

        <div class="dialog-warning">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <span>This saves the status change and adds it to the activity history.</span>
        </div>

        <div class="dialog-actions">
            <button class="btn btn--quiet" type="button" data-dialog-close>Keep as is</button>
            <button class="btn btn--primary" type="submit" id="actionDialogConfirm">Confirm action</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
