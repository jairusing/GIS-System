<?php
declare(strict_types=1);

/**
 * TulongGIS — Activity listing.
 * Reads activities from the Stage 3 service. Guests see published activities only.
 */

require __DIR__ . '/../includes/resident-auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/activity-service.php';

$authUser = auth_user();
$residentUser = $authUser === null ? resident_user() : null;

if ($authUser !== null && $authUser['must_change_password']) {
    auth_redirect('password-change.php');
}

$isStaff = $authUser !== null;
$canManage = $authUser !== null && auth_user_can($authUser, 'manage_activities');
$service = new ActivityService(db());

$filterSearch = $isStaff ? trim((string) ($_GET['search'] ?? '')) : '';
$filterStatus = $isStaff ? trim((string) ($_GET['status'] ?? '')) : '';
$filterCategory = $isStaff ? trim((string) ($_GET['category'] ?? '')) : '';
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));

if ($isStaff) {
    $summary = $service->activitySummaryCounts();
    $totalCount = $service->countActivities(
        false,
        $filterSearch !== '' ? $filterSearch : null,
        $filterStatus !== '' ? $filterStatus : null,
        $filterCategory !== '' ? $filterCategory : null
    );
    $totalPages = max(1, (int) ceil($totalCount / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
    $activities = array_map(
        static fn (array $activity): array => activity_view($activity),
        $service->listActivitiesPage(
            false,
            $filterSearch !== '' ? $filterSearch : null,
            $filterStatus !== '' ? $filterStatus : null,
            $filterCategory !== '' ? $filterCategory : null,
            $perPage,
            $offset
        )
    );
} else {
    $activities = array_map(
        static fn (array $activity): array => activity_view($activity),
        $service->listActivities(true)
    );
    $summary = activity_summary($activities);
    $totalCount = count($activities);
    $totalPages = 1;
}

$pageTitle = 'Activities';
$pageDescription = $isStaff
    ? 'Browse and manage community activities in the TulongGIS Coordinator workspace.'
    : 'Browse published community activities for Barangay Balele.';
$activeNav = 'activities';
$topbarTitle = 'Activities';
$topbarSubtitle = $isStaff
    ? 'Plan, publish, and keep track of community activities for ' . (string) auth_config('barangay') . '.'
    : 'Browse the published activities open to residents and volunteers of ' . (string) auth_config('barangay') . '.';
$pageStyles = ['assets/css/activities.css'];
$pageScripts = ['assets/js/activities.js'];
$dataModeLabel = 'Live records';
$topbarAsParagraph = true;

$categoryOptions = $service->categories();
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
                <span><strong>Live records.</strong> Activities are stored in TulongGIS. <?= $isStaff ? 'Staff can review every status; status changes are recorded in the activity history.' : 'Only published activities are shown to guests.' ?></span>
            </div>

            <div class="page-intro">
                <div class="page-intro-copy">
                    <p class="eyebrow"><?= $isStaff ? 'Activity ledger' : 'Public schedule' ?></p>
                    <h1 class="page-title">Community activities</h1>
                    <p class="page-copy"><?= $isStaff ? 'Review the full activity record, narrow the list, and open any entry to manage its details.' : 'Browse published activities and open an entry to view its schedule, location, and participation details.' ?></p>
                </div>
                <?php if ($canManage): ?>
                    <a class="btn btn--primary" href="activity-create.php">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Create activity</span>
                    </a>
                <?php elseif ($residentUser !== null): ?>
                    <a class="btn btn--quiet" href="my-registrations.php">
                        <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                        <span>My registrations</span>
                    </a>
                <?php elseif ($authUser === null): ?>
                    <a class="btn btn--quiet" href="login.php">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Sign in</span>
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($isStaff): ?>
                <section class="activity-summary" aria-label="Activity summary">
                    <div class="summary-cell">
                        <span class="summary-label">Total records</span>
                        <span class="summary-value"><?= (int) $summary['total'] ?></span>
                        <span class="summary-note">Stored activities</span>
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
                    <p class="section-note"><span id="activityResultCount"><?= count($activities) ?></span> of <?= number_format($totalCount) ?> records<?= $isStaff ? ' (Page ' . $page . ' of ' . $totalPages . ')' : '' ?></p>
                </div>

                <form class="activity-filters" id="activityFilters" method="get" action="activities.php" role="search" aria-label="Filter activities"<?= $isStaff ? ' data-server-filters="1"' : '' ?>>
                    <div class="filter-field filter-field--search">
                        <label class="field-label" for="activitySearch">Search</label>
                        <div class="field-control field-control--search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input class="form-input" type="search" id="activitySearch" name="search"
                                   value="<?= e($filterSearch) ?>"
                                   placeholder="Title, office, category, or location" autocomplete="off">
                        </div>
                    </div>
                    <?php if ($isStaff): ?>
                        <div class="filter-field">
                            <label class="field-label" for="statusFilter">Status</label>
                            <select class="form-select" id="statusFilter" name="status">
                                <option value="">All statuses</option>
                                <?php foreach ($statuses as $value => $label): ?>
                                    <option value="<?= e($value) ?>"<?= $filterStatus === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="filter-field">
                        <label class="field-label" for="categoryFilter">Category</label>
                        <select class="form-select" id="categoryFilter" name="category">
                            <option value="">All categories</option>
                            <?php foreach ($categoryOptions as $category): ?>
                                <option value="<?= e((string) $category['name']) ?>"<?= $filterCategory === (string) $category['name'] ? ' selected' : '' ?>><?= e((string) $category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($isStaff): ?>
                        <button class="btn btn--primary" type="submit">Apply</button>
                        <a class="btn btn--quiet" href="activities.php">Reset</a>
                    <?php else: ?>
                        <button class="btn btn--quiet filter-reset" type="reset" id="filterReset">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                            <span>Reset</span>
                        </button>
                    <?php endif; ?>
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
                            (string) $activity['reference'],
                            (string) $activity['description'],
                        ]));
                        ?>
                        <article class="ledger-entry"
                                 data-activity-entry
                                 data-status="<?= e($status) ?>"
                                 data-category="<?= e((string) $activity['category']) ?>"
                                 data-search="<?= e($searchBlob) ?>">
                            <div class="ledger-date">
                                <span class="visually-hidden"><?= e(activity_date_label((string) $activity['start_date'])) ?></span>
                                <span class="ledger-day" aria-hidden="true"><?= e($dateParts['day']) ?></span>
                                <span class="ledger-month" aria-hidden="true"><?= e($dateParts['month']) ?></span>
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
                                    <a href="activity-details.php?id=<?= (int) $activity['activity_id'] ?>">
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
                                <span class="ledger-ref"><?= e((string) $activity['reference']) ?></span>
                                <a class="ledger-link" href="activity-details.php?id=<?= (int) $activity['activity_id'] ?>">
                                    <span>View details</span>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <div class="empty-state" id="activityEmpty"<?= $activities === [] ? '' : ' hidden' ?>>
                        <span class="empty-mark" aria-hidden="true"><i class="bi bi-search"></i></span>
                        <h3><?= $activities === [] ? 'No activities yet' : 'No activities match these filters' ?></h3>
                        <p><?= $activities === []
                            ? ($isStaff ? 'Create the first activity to start the ledger.' : 'Published activities will appear here.')
                            : ($isStaff ? 'Try a different search term, status, or category.' : 'Try a different search term or category.') ?></p>
                        <?php if ($isStaff): ?>
                            <a class="btn btn--quiet" href="activities.php"<?= ($filterSearch === '' && $filterStatus === '' && $filterCategory === '') ? ' hidden' : '' ?>>Clear filters</a>
                        <?php else: ?>
                            <button class="btn btn--quiet" type="button" id="emptyReset"<?= $activities === [] ? ' hidden' : '' ?>>Clear filters</button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($isStaff && $totalPages > 1): ?>
                    <?php
                    $actBaseQuery = array_filter([
                        'search' => $filterSearch,
                        'status' => $filterStatus,
                        'category' => $filterCategory,
                    ], static fn (string $v): bool => $v !== '');
                    ?>
                    <nav style="display:flex; align-items:center; justify-content:space-between; margin-top:1.25rem; gap:1rem;" aria-label="Activity pagination">
                        <span class="section-note">Page <?= $page ?> of <?= $totalPages ?></span>
                        <div style="display:flex; gap:0.5rem;">
                            <?php if ($page > 1): ?>
                                <a class="btn btn--quiet" href="activities.php?<?= e(http_build_query($actBaseQuery + ['page' => $page - 1])) ?>">Previous</a>
                            <?php endif; ?>
                            <?php if ($page < $totalPages): ?>
                                <a class="btn btn--quiet" href="activities.php?<?= e(http_build_query($actBaseQuery + ['page' => $page + 1])) ?>">Next</a>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>
            </section>

            <p class="footnote"><?= $isStaff
                ? 'Search and filters query all stored activities on the server. Open an activity to edit it or change its status.'
                : 'Only published activities are shown. Search and filters work on this page.' ?></p>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
