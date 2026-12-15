<?php
declare(strict_types=1);

/**
 * TulongGIS — Coordinator attendance management.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/registration-service.php';
require __DIR__ . '/../includes/attendance-service.php';

$authUser = auth_require_staff();

if (!auth_user_can($authUser, 'manage_attendance')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit;
}

$pdo = db();
$registrationService = new RegistrationService($pdo);
$attendanceService = new AttendanceService($pdo);

$activities = $registrationService->activityFilterOptions(100);
$defaultActivityId = null;
foreach ($activities as $item) {
    if ((string) ($item['status'] ?? '') === 'published') {
        $defaultActivityId = (int) $item['activity_id'];
        break;
    }
}
if ($defaultActivityId === null && $activities !== []) {
    $defaultActivityId = (int) $activities[0]['activity_id'];
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!auth_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    }

    $registrationId = (int) ($_POST['registration_id'] ?? 0);
    $status = strtolower(trim((string) ($_POST['attendance_status'] ?? '')));

    try {
        $result = $attendanceService->recordAttendance($registrationId, $status, $authUser);
        auth_flash(
            'success',
            'Marked ' . $result['resident_name'] . ' (' . $result['reference'] . ') as ' . $result['status'] . '.'
        );
    } catch (AttendanceValidationException | AttendanceConflictException | AttendanceNotFoundException $exception) {
        auth_flash('error', $exception->getMessage());
    } catch (AttendanceAuthorizationException) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    } catch (Throwable $exception) {
        error_log('TulongGIS attendance recording failed: ' . $exception->getMessage());
        auth_flash('error', 'The attendance record could not be saved.');
    }

    $redirectParams = array_filter([
        'activity_id' => $_POST['filter_activity_id'] ?? '',
        'search' => $_POST['filter_search'] ?? '',
        'page' => $_POST['filter_page'] ?? '',
    ], static fn (string $v): bool => trim($v) !== '');
    $query = $redirectParams !== [] ? '?' . http_build_query($redirectParams) : '';
    auth_redirect('attendance.php' . $query);
}

$requestedActivityId = filter_var($_GET['activity_id'] ?? null, FILTER_VALIDATE_INT);
$selectedActivityId = is_int($requestedActivityId) && $requestedActivityId > 0
    ? $requestedActivityId
    : $defaultActivityId;
$filterSearch = trim((string) ($_GET['search'] ?? ''));
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));

$totals = $selectedActivityId !== null
    ? $attendanceService->activityAttendanceTotals($selectedActivityId)
    : ['approved_total' => 0, 'present_count' => 0, 'absent_count' => 0, 'unmarked_count' => 0];
$totalCount = $selectedActivityId !== null
    ? $attendanceService->countApprovedForActivity($selectedActivityId, $filterSearch !== '' ? $filterSearch : null)
    : 0;
$totalPages = max(1, (int) ceil($totalCount / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$rows = $selectedActivityId !== null
    ? $attendanceService->listApprovedForActivity(
        $selectedActivityId,
        $filterSearch !== '' ? $filterSearch : null,
        $perPage,
        $offset
    )
    : [];

$pageTitle = 'Attendance';
$pageDescription = 'Record present and absent attendance for approved participants in TulongGIS.';
$activeNav = 'attendance';
$topbarTitle = 'Attendance';
$topbarSubtitle = 'Mark approved participants present or absent for each community activity.';
$pageStyles = ['assets/css/activities.css'];
$dataModeLabel = 'Live records';
$topbarAsParagraph = true;

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <div class="page-intro">
                <div class="page-intro-copy">
                    <p class="eyebrow">Session roll call</p>
                    <h1 class="page-title">Participant attendance</h1>
                    <p class="page-copy">Only approved registrations are eligible for attendance. Every mark is recorded in the activity audit log.</p>
                </div>
                <?php if ($selectedActivityId !== null): ?>
                    <a class="btn btn--quiet" href="activity-details.php?id=<?= (int) $selectedActivityId ?>">
                        <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                        <span>View activity</span>
                    </a>
                <?php endif; ?>
            </div>

            <section class="activity-summary" aria-label="Activity attendance totals">
                <div class="summary-cell">
                    <span class="summary-label">Approved</span>
                    <span class="summary-value"><?= number_format((int) $totals['approved_total']) ?></span>
                    <span class="summary-note">Eligible participants</span>
                </div>
                <div class="summary-cell">
                    <span class="summary-label">Present</span>
                    <span class="summary-value"><?= number_format((int) $totals['present_count']) ?></span>
                    <span class="summary-note">Marked present</span>
                </div>
                <div class="summary-cell">
                    <span class="summary-label">Absent</span>
                    <span class="summary-value"><?= number_format((int) $totals['absent_count']) ?></span>
                    <span class="summary-note">Marked absent</span>
                </div>
                <div class="summary-cell">
                    <span class="summary-label">Unmarked</span>
                    <span class="summary-value"><?= number_format((int) $totals['unmarked_count']) ?></span>
                    <span class="summary-note">Awaiting roll call</span>
                </div>
            </section>

            <section class="ledger-section" aria-labelledby="attendance-ledger-title">
                <div class="section-head">
                    <h2 class="section-title" id="attendance-ledger-title">Approved participants</h2>
                    <p class="section-note">Showing <?= count($rows) ?> of <?= number_format($totalCount) ?> approved record<?= $totalCount === 1 ? '' : 's' ?> (Page <?= $page ?> of <?= $totalPages ?>)</p>
                </div>

                <form class="activity-filters" method="get" action="attendance.php" role="search">
                    <div class="filter-field">
                        <label class="field-label" for="attActivityFilter">Activity</label>
                        <select class="form-select" id="attActivityFilter" name="activity_id">
                            <?php foreach ($activities as $item): ?>
                                <option value="<?= (int) $item['activity_id'] ?>"<?= $selectedActivityId === (int) $item['activity_id'] ? ' selected' : '' ?>>
                                    <?= e((string) $item['reference'] . ' — ' . (string) $item['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field filter-field--search">
                        <label class="field-label" for="attSearch">Search</label>
                        <div class="field-control field-control--search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input class="form-input" type="search" id="attSearch" name="search"
                                   value="<?= e($filterSearch) ?>" placeholder="Name, contact, or reference">
                        </div>
                    </div>
                    <button class="btn btn--primary" type="submit">Apply</button>
                    <a class="btn btn--quiet" href="attendance.php<?= $selectedActivityId !== null ? '?activity_id=' . (int) $selectedActivityId : '' ?>">Reset</a>
                </form>

                <?php if ($rows === []): ?>
                    <div class="empty-state">
                        <span class="empty-mark" aria-hidden="true"><i class="bi bi-clipboard2-check"></i></span>
                        <h3>No approved registrations found</h3>
                        <p>Approve resident registrations for this activity before recording attendance.</p>
                    </div>
                <?php else: ?>
                    <div class="activity-ledger">
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $attStatus = isset($row['attendance_status']) ? (string) $row['attendance_status'] : '';
                            $pillClass = match ($attStatus) {
                                'present' => 'published',
                                'absent' => 'cancelled',
                                default => 'postponed',
                            };
                            $pillLabel = $attStatus !== '' ? ucfirst($attStatus) : 'Unmarked';
                            $recordedAt = activity_datetime($row['recorded_at'] ?? null);
                            ?>
                            <article class="ledger-entry ledger-entry--no-date">
                                <div class="ledger-main">
                                    <div class="ledger-kicker">
                                        <span class="status-pill status-pill--<?= e($pillClass) ?>">
                                            <span class="status-dot" aria-hidden="true"></span>
                                            <?= e($pillLabel) ?>
                                        </span>
                                        <span class="chip"><?= e(ucfirst((string) $row['participation_role'])) ?></span>
                                        <?php if (!empty($row['is_walk_in'])): ?>
                                            <span class="chip">Walk-in</span>
                                        <?php endif; ?>
                                    </div>

                                    <h3 class="ledger-title"><?= e((string) $row['resident_name']) ?></h3>

                                    <div class="activity-meta">
                                        <span><i class="bi bi-telephone" aria-hidden="true"></i><?= e((string) $row['contact_number']) ?></span>
                                        <?php if (trim((string) ($row['purok_address'] ?? '')) !== ''): ?>
                                            <span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= e((string) $row['purok_address']) ?></span>
                                        <?php endif; ?>
                                        <?php if ($recordedAt !== null): ?>
                                            <span>
                                                <i class="bi bi-clock-history" aria-hidden="true"></i>
                                                Recorded <?= e($recordedAt->format('j M Y g:i A')) ?><?= !empty($row['recorded_by_username']) ? ' by ' . e((string) $row['recorded_by_username']) : '' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="ledger-side">
                                    <span class="ledger-ref"><?= e((string) $row['reference']) ?></span>

                                    <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-top:0.5rem;">
                                        <form method="post" action="attendance.php">
                                            <?= auth_csrf_input() ?>
                                            <input type="hidden" name="registration_id" value="<?= (int) $row['registration_id'] ?>">
                                            <input type="hidden" name="attendance_status" value="present">
                                            <input type="hidden" name="filter_activity_id" value="<?= (int) $selectedActivityId ?>">
                                            <input type="hidden" name="filter_search" value="<?= e($filterSearch) ?>">
                                            <input type="hidden" name="filter_page" value="<?= (int) $page ?>">
                                            <button class="btn <?= $attStatus === 'present' ? 'btn--selected' : 'btn--primary' ?>"
                                                    type="submit"
                                                    aria-label="Mark <?= e((string) $row['resident_name']) ?> present"
                                                    aria-pressed="<?= $attStatus === 'present' ? 'true' : 'false' ?>">
                                                Present
                                            </button>
                                        </form>
                                        <form method="post" action="attendance.php">
                                            <?= auth_csrf_input() ?>
                                            <input type="hidden" name="registration_id" value="<?= (int) $row['registration_id'] ?>">
                                            <input type="hidden" name="attendance_status" value="absent">
                                            <input type="hidden" name="filter_activity_id" value="<?= (int) $selectedActivityId ?>">
                                            <input type="hidden" name="filter_search" value="<?= e($filterSearch) ?>">
                                            <input type="hidden" name="filter_page" value="<?= (int) $page ?>">
                                            <button class="btn <?= $attStatus === 'absent' ? 'btn--selected' : 'btn--danger' ?>"
                                                    type="submit"
                                                    aria-label="Mark <?= e((string) $row['resident_name']) ?> absent"
                                                    aria-pressed="<?= $attStatus === 'absent' ? 'true' : 'false' ?>">
                                                Absent
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <?php
                        $baseQuery = array_filter([
                            'activity_id' => $selectedActivityId !== null ? (string) $selectedActivityId : '',
                            'search' => $filterSearch,
                        ], static fn (string $v): bool => $v !== '');
                        ?>
                        <nav style="display:flex; align-items:center; justify-content:space-between; margin-top:1.25rem; gap:1rem;" aria-label="Attendance pagination">
                            <span class="section-note">Page <?= $page ?> of <?= $totalPages ?></span>
                            <div style="display:flex; gap:0.5rem;">
                                <?php if ($page > 1): ?>
                                    <a class="btn btn--quiet" href="attendance.php?<?= e(http_build_query($baseQuery + ['page' => $page - 1])) ?>">Previous</a>
                                <?php endif; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a class="btn btn--quiet" href="attendance.php?<?= e(http_build_query($baseQuery + ['page' => $page + 1])) ?>">Next</a>
                                <?php endif; ?>
                            </div>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
