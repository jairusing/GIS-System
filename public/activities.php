<?php
declare(strict_types=1);

/**
 * TulongGIS — Activity listing.
 *
 * All records are fictional demonstration data. Guests may view published
 * activities only; staff can review the full demonstration ledger.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';

$data = require __DIR__ . '/../includes/data/sample-data.php';
$allActivities = require __DIR__ . '/../includes/data/activities-data.php';
$authUser = auth_user();

if ($authUser !== null && $authUser['must_change_password']) {
    auth_redirect('password-change.php');
}

$isStaff = $authUser !== null;

$activities = $isStaff
    ? $allActivities
    : array_values(array_filter(
        $allActivities,
        static fn (array $activity): bool => (string) ($activity['status'] ?? '') === 'published'
    ));

$pageTitle = 'Activities';
$pageDescription = $isStaff
    ? 'Browse and manage community activities in the TulongGIS Coordinator workspace.'
    : 'Browse published community activities for Barangay Balele.';
$activeNav = 'activities';
$topbarTitle = 'Activities';
$topbarSubtitle = $isStaff
    ? 'Plan, publish, and keep track of community activities for ' . $data['coordinator']['barangay'] . '.'
    : 'Browse the published activities open to residents and volunteers of ' . $data['coordinator']['barangay'] . '.';
$pageStyles = ['assets/css/activities.css'];
$pageScripts = ['assets/js/activities.js'];

$summary = activity_summary($activities);
$categories = activity_options($activities, 'category');
$statuses = [
    'draft' => 'Draft',
    'published' => 'Published',
    'postponed' => 'Postponed',
    'cancelled' => 'Cancelled',
    'completed' => 'Completed',
];

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <div class="demo-strip" role="note">
                <i class="bi bi-info-square" aria-hidden="true"></i>
                <span><strong>Preview build.</strong> These activities, people, categories, and offices are fictional demonstration data. <?= $isStaff ? 'Category and office options are pending clarification and are not official barangay lists.' : 'Only published activities are shown to guests.' ?></span>
            </div>

            <header class="page-intro">
                <div class="page-intro-copy">
                    <p class="eyebrow"><?= $isStaff ? 'Activity ledger' : 'Public schedule' ?></p>
                    <h2 class="page-title">Community activities</h2>
                    <p class="page-copy"><?= $isStaff ? 'Review the full activity record, narrow the list, and open any entry to manage its details.' : 'Browse published activities and open an entry to view its schedule, location, and participation details.' ?></p>
                </div>
                <?php if ($isStaff): ?>
                    <a class="btn btn--primary" href="activity-create.php">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Create activity</span>
                    </a>
                <?php else: ?>
                    <a class="btn btn--quiet" href="login.php">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Staff sign in</span>
                    </a>
                <?php endif; ?>
            </header>

            <?php if ($isStaff): ?>
                <section class="activity-summary" aria-label="Activity summary">
                    <div class="summary-cell">
                        <span class="summary-label">Total records</span>
                        <span class="summary-value"><?= (int) $summary['total'] ?></span>
                        <span class="summary-note">Demonstration activities</span>
                    </div>
                    <div class="summary-cell">
                        <span class="summary-label">Published</span>
                        <span class="summary-value"><?= (int) $summary['published'] ?></span>
                        <span class="summary-note">Visible to guests</span>
                    </div>
                    <div class="summary-cell">
                        <span class="summary-label">Drafts</span>
                        <span class="summary-value"><?= (int) $summary['draft'] ?></span>
                        <span class="summary-note">Not yet published</span>
                    </div>
                    <div class="summary-cell">
                        <span class="summary-label">Completed</span>
                        <span class="summary-value"><?= (int) $summary['completed'] ?></span>
                        <span class="summary-note">Past activity records</span>
                    </div>
                </section>
            <?php endif; ?>

            <section class="ledger-section" aria-labelledby="activity-ledger-title">
                <div class="section-head">
                    <h2 class="section-title" id="activity-ledger-title">All activities</h2>
                    <p class="section-note"><span id="activityResultCount"><?= count($activities) ?></span> of <?= count($activities) ?> records</p>
                </div>

                <form class="activity-filters" id="activityFilters" role="search" aria-label="Filter activities">
                    <div class="filter-field filter-field--search">
                        <label class="field-label" for="activitySearch">Search</label>
                        <div class="field-control field-control--search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input class="form-input" type="search" id="activitySearch"
                                   placeholder="Title, office, category, or location" autocomplete="off">
                        </div>
                    </div>
                    <?php if ($isStaff): ?>
                        <div class="filter-field">
                            <label class="field-label" for="statusFilter">Status</label>
                            <select class="form-select" id="statusFilter">
                                <option value="">All statuses</option>
                                <?php foreach ($statuses as $value => $label): ?>
                                    <option value="<?= e($value) ?>"><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="filter-field">
                        <label class="field-label" for="categoryFilter">Category</label>
                        <select class="form-select" id="categoryFilter">
                            <option value="">All categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= e($category) ?>"><?= e($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn--quiet filter-reset" type="reset" id="filterReset">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Reset</span>
                    </button>
                </form>

                <div class="activity-ledger" id="activityLedger">
                    <?php foreach ($activities as $activity): ?>
                        <?php
                        $dateParts = activity_date_parts((string) $activity['start_date']);
                        $status = (string) $activity['status'];
                        $searchBlob = strtolower(implode(' ', [
                            (string) $activity['title'],
                            (string) $activity['category'],
                            (string) $activity['office'],
                            (string) $activity['location'],
                            (string) $activity['id'],
                        ]));
                        ?>
                        <article class="ledger-entry"
                                 data-activity-entry
                                 data-status="<?= e($status) ?>"
                                 data-category="<?= e((string) $activity['category']) ?>"
                                 data-search="<?= e($searchBlob) ?>">
                            <div class="ledger-date" aria-hidden="true">
                                <span class="ledger-day"><?= e($dateParts['day']) ?></span>
                                <span class="ledger-month"><?= e($dateParts['month']) ?></span>
                            </div>

                            <div class="ledger-main">
                                <div class="ledger-kicker">
                                    <span class="status-pill status-pill--<?= e(activity_status_class($status)) ?>">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <?= e(activity_status_label($status)) ?>
                                    </span>
                                    <span class="chip"><?= e((string) $activity['category']) ?></span>
                                </div>

                                <h3 class="ledger-title">
                                    <a href="activity-details.php?id=<?= e(urlencode((string) $activity['id'])) ?>">
                                        <?= e((string) $activity['title']) ?>
                                    </a>
                                </h3>

                                <div class="activity-meta">
                                    <span><i class="bi bi-building" aria-hidden="true"></i><?= e((string) $activity['office']) ?></span>
                                    <span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= e((string) $activity['location']) ?></span>
                                    <span><i class="bi bi-clock" aria-hidden="true"></i><?= e(activity_time_label($activity)) ?></span>
                                </div>

                                <div class="ledger-capacities">
                                    <?php if (activity_includes_attendees((string) $activity['participation'])): ?>
                                        <div class="capacity-item">
                                            <div class="capacity-head">
                                                <span>Attendees</span>
                                                <span class="capacity-numbers"><?= (int) $activity['attendees_registered'] ?> / <?= (int) $activity['attendees_capacity'] ?></span>
                                            </div>
                                            <div class="meter">
                                                <span style="width: <?= activity_capacity_percent((int) $activity['attendees_registered'], (int) $activity['attendees_capacity']) ?>%"></span>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (activity_includes_volunteers((string) $activity['participation'])): ?>
                                        <div class="capacity-item">
                                            <div class="capacity-head">
                                                <span>Volunteers</span>
                                                <span class="capacity-numbers"><?= (int) $activity['volunteers_registered'] ?> / <?= (int) $activity['volunteers_capacity'] ?></span>
                                            </div>
                                            <div class="meter meter--volunteer">
                                                <span style="width: <?= activity_capacity_percent((int) $activity['volunteers_registered'], (int) $activity['volunteers_capacity']) ?>%"></span>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="ledger-side">
                                <span class="type-tag"><?= e(activity_participation_short((string) $activity['participation'])) ?></span>
                                <span class="deadline"><?= e(activity_registration_note($activity)) ?></span>
                                <span class="ledger-ref"><?= e((string) $activity['id']) ?></span>
                                <a class="ledger-link" href="activity-details.php?id=<?= e(urlencode((string) $activity['id'])) ?>">
                                    <span>View details</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <div class="empty-state" id="activityEmpty" hidden>
                        <span class="empty-mark" aria-hidden="true"><i class="bi bi-search"></i></span>
                        <h3>No activities match these filters</h3>
                        <p><?= $isStaff ? 'Try a different search term, status, or category. The full demonstration ledger is still available.' : 'Try a different search term or category. All published demonstration activities remain available.' ?></p>
                        <button class="btn btn--quiet" type="button" id="emptyReset">Clear filters</button>
                    </div>
                </div>
            </section>

            <p class="footnote"><?= $isStaff ? 'Preview only. Search and filters work on this page, but no record is changed or saved. Status labels and available actions are demonstration behavior; exact transition rules remain pending clarification.' : 'Preview only. Only published demonstration activities are shown. Search and filters work on this page; no record is changed or saved.' ?></p>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
