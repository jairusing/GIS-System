<?php
declare(strict_types=1);

/**
 * TulongGIS — Activity details.
 * Fictional demonstration record. Guests may view published records only.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';

$data = require __DIR__ . '/../includes/data/sample-data.php';
$activities = require __DIR__ . '/../includes/data/activities-data.php';
$authUser = auth_user();

if ($authUser !== null && $authUser['must_change_password']) {
    auth_redirect('password-change.php');
}

$isStaff = $authUser !== null;

$activityId = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
$activity = find_activity($activities, $activityId);

if ($activity !== null && !$isStaff && (string) $activity['status'] !== 'published') {
    $activity = null;
}

$pageDescription = $isStaff
    ? 'Review an activity record in the TulongGIS Coordinator workspace.'
    : 'Review a published community activity for Barangay Balele.';
$activeNav = 'activities';
$pageStyles = ['assets/css/activities.css'];
$pageScripts = ['assets/js/activities.js'];

if ($activity === null) {
    http_response_code(404);
    $pageTitle = 'Activity not found';
    $topbarTitle = 'Activity details';
    $topbarSubtitle = $isStaff
        ? 'The requested demonstration record could not be found.'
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
                    <p>The record may not exist in the demonstration dataset, or the link may be incomplete.</p>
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

$pageTitle = 'Activity details';
$topbarTitle = 'Activity details';
$topbarSubtitle = $isStaff
    ? 'Review the activity record and its available management actions.'
    : 'Review the published schedule, location, and participation details.';

$status = (string) $activity['status'];
$statusActions = $isStaff ? activity_status_actions($activity) : [];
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
                <span><strong>Preview build.</strong> This activity and its people, offices, and figures are fictional demonstration data. <?= $isStaff ? 'Nothing on this page changes a real record.' : 'Only published activities are shown to guests.' ?></span>
            </div>

            <nav class="breadcrumb-line" aria-label="Breadcrumb">
                <a href="activities.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Activities</a>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <span aria-current="page"><?= e((string) $activity['id']) ?></span>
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
                    <?php if ($isStaff): ?>
                        <a class="btn btn--quiet" href="activity-edit.php?id=<?= e(urlencode((string) $activity['id'])) ?>">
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
                            <span class="section-note"><?= e((string) $activity['id']) ?></span>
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
                            <span class="section-note">Local barangay time</span>
                        </div>
                        <div class="fact-grid">
                            <div class="fact">
                                <span class="fact-label">Date</span>
                                <span class="fact-value"><?= e(activity_date_long((string) $activity['start_date'])) ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Time</span>
                                <span class="fact-value"><?= e(activity_time_label($activity)) ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Location</span>
                                <span class="fact-value"><?= e((string) $activity['location']) ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Registration deadline</span>
                                <span class="fact-value"><?= e(activity_date_label((string) $activity['deadline'])) ?></span>
                            </div>
                        </div>
                        <p class="section-footnote">Schedule formatting and timezone handling remain pending clarification. Times are shown as entered for this preview.</p>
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
                                    <span class="fact-value"><?= e((string) $activity['created_by_name']) ?> · Coordinator</span>
                                </div>
                            <?php endif; ?>
                            <div class="fact">
                                <span class="fact-label">Record reference</span>
                                <span class="fact-value mono-value"><?= e((string) $activity['id']) ?></span>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="detail-aside" aria-label="Activity summary and actions">
                    <div class="poster-frame">
                        <?php if (!empty($activity['poster'])): ?>
                            <img src="<?= e((string) $activity['poster']) ?>" alt="Poster for <?= e((string) $activity['title']) ?>">
                        <?php else: ?>
                            <div class="poster-placeholder" aria-label="No poster provided">
                                <span class="poster-date" aria-hidden="true">
                                    <span><?= e($dateParts['day']) ?></span>
                                    <span><?= e($dateParts['month']) ?></span>
                                </span>
                                <i class="bi bi-image" aria-hidden="true"></i>
                                <span class="poster-caption">No poster provided</span>
                            </div>
                        <?php endif; ?>
                        <div class="poster-foot">
                            <span class="type-tag"><?= e(activity_participation_short((string) $activity['participation'])) ?></span>
                            <span class="poster-ref"><?= e((string) $activity['id']) ?></span>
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

                        <?php if ($statusActions !== []): ?>
                            <div class="action-stack" aria-label="Available status actions">
                                <?php foreach ($statusActions as $action): ?>
                                    <button class="btn btn--<?= e($action['tone']) === 'primary' ? 'primary' : (e($action['tone']) === 'danger' ? 'danger' : 'quiet') ?> btn--block"
                                            type="button"
                                            data-activity-action="<?= e($action['key']) ?>"
                                            data-activity-title="<?= e((string) $activity['title']) ?>"
                                            data-activity-ref="<?= e((string) $activity['id']) ?>"
                                            data-action-label="<?= e($action['label']) ?>">
                                        <i class="bi <?= e($action['icon']) ?>" aria-hidden="true"></i>
                                        <span><?= e($action['label']) ?> activity</span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <p class="aside-footnote">Action availability is demonstration behavior. Exact status-transition rules remain pending clarification.</p>
                        <?php else: ?>
                            <p class="aside-copy">No further status actions are available for this record in the preview.</p>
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
                                <dd><?= $status === 'published' ? 'Visible to guests in the full system' : 'Not publicly visible' ?></dd>
                            </div>
                        </dl>
                        <div class="preview-callout">
                            <i class="bi bi-cone-striped" aria-hidden="true"></i>
                            <p><strong>Preview only.</strong> No status change is saved. The backend phase will enforce the approved workflow.</p>
                        </div>
                    </section>
                    <?php endif; ?>
                </aside>
            </div>

            <?php if ($isStaff): ?>
                <div class="inline-notice" id="activityActionNotice" role="status" hidden>
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span></span>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php if ($isStaff): ?>
<dialog class="activity-dialog" id="activityActionDialog" aria-labelledby="actionDialogTitle" aria-describedby="actionDialogBody">
    <div class="dialog-head">
        <span class="dialog-kicker">Preview action</span>
        <button class="dialog-close" type="button" data-dialog-close aria-label="Close action preview">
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
        <textarea class="form-input" id="actionDialogNote" rows="3" placeholder="Add context for the preview (not saved)"></textarea>
    </label>

    <div class="dialog-warning">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span>This is a visual preview. Nothing will be published, postponed, cancelled, or completed.</span>
    </div>

    <div class="dialog-actions">
        <button class="btn btn--quiet" type="button" data-dialog-close>Keep as is</button>
        <button class="btn btn--primary" type="button" id="actionDialogConfirm">Confirm preview</button>
    </div>
</dialog>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
