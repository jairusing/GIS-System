<?php
declare(strict_types=1);

/**
 * TulongGIS — Operational Reports & CSV/Print Exports.
 * Excludes [DBA-SYNTHETIC] scale-test records.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/activity-service.php';
require __DIR__ . '/../includes/report-service.php';

$authUser = auth_require_staff();

if (!auth_user_can($authUser, 'view_reports')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit;
}

$pdo = db();
$activityService = new ActivityService($pdo);
$reportService = new ReportService($pdo);

$reportType = strtolower(trim((string) ($_GET['report'] ?? 'activities')));
if (!in_array($reportType, ['activities', 'registrations', 'attendance'], true)) {
    $reportType = 'activities';
}

$filterActivityId = filter_var($_GET['activity_id'] ?? null, FILTER_VALIDATE_INT);
$filterActivityId = is_int($filterActivityId) && $filterActivityId > 0 ? $filterActivityId : null;
$filterCategoryId = filter_var($_GET['category_id'] ?? null, FILTER_VALIDATE_INT);
$filterCategoryId = is_int($filterCategoryId) && $filterCategoryId > 0 ? $filterCategoryId : null;
$filterStatus = strtolower(trim((string) ($_GET['status'] ?? '')));
$filterRole = strtolower(trim((string) ($_GET['role'] ?? '')));
$filterAttStatus = strtolower(trim((string) ($_GET['attendance_status'] ?? '')));

$export = strtolower(trim((string) ($_GET['export'] ?? '')));
$generatedAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('j M Y · g:i A');

if ($export === 'csv') {
    $filename = 'tulonggis-' . $reportType . '-' . date('Ymd-Hi') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");

    $writeRow = static function (array $cells) use ($out): void {
        fputcsv($out, array_map(
            static fn (mixed $v): string => ReportService::sanitizeCsvCell((string) $v),
            $cells
        ));
    };

    if ($reportType === 'activities') {
        $writeRow(['Reference', 'Title', 'Category', 'Organizing Office', 'First Session', 'Sessions', 'Status', 'Registration Deadline', 'Attendees Approved', 'Attendee Capacity', 'Volunteers Approved', 'Volunteer Capacity']);
        foreach ($reportService->activityReport($filterStatus, $filterCategoryId) as $row) {
            $firstAt = activity_datetime($row['first_starts_at'] ?? null);
            $deadline = activity_datetime($row['registration_deadline'] ?? null);
            $writeRow([
                $row['reference'],
                $row['title'],
                $row['category_name'],
                $row['office_name'],
                $firstAt?->format('Y-m-d H:i') ?? 'TBA',
                (int) $row['session_count'],
                ucfirst((string) $row['status']),
                $deadline?->format('Y-m-d H:i') ?? 'None',
                (int) $row['attendees_approved'],
                (int) ($row['attendee_capacity'] ?? 0),
                (int) $row['volunteers_approved'],
                (int) ($row['volunteer_capacity'] ?? 0),
            ]);
        }
    } elseif ($reportType === 'registrations') {
        $writeRow(['Registration Reference', 'Resident Name', 'Activity Reference', 'Activity Title', 'Registration Type', 'Walk-in', 'Status', 'Submitted At']);
        foreach ($reportService->registrationReport($filterActivityId, $filterStatus, $filterRole, null, 0) as $row) {
            $createdAt = activity_datetime($row['created_at'] ?? null);
            $writeRow([
                $row['reference'],
                $row['resident_name'],
                $row['activity_reference'],
                $row['activity_title'],
                ucfirst((string) $row['participation_role']),
                !empty($row['is_walk_in']) ? 'Yes' : 'No',
                ucfirst((string) $row['status']),
                $createdAt?->format('Y-m-d H:i') ?? '',
            ]);
        }
    } else {
        $writeRow(['Activity Reference', 'Activity Title', 'Resident Name', 'Registration Reference', 'Role', 'Attendance Status', 'Recorded At']);
        foreach ($reportService->attendanceReport($filterActivityId, $filterAttStatus, null, 0) as $row) {
            $recordedAt = activity_datetime($row['recorded_at'] ?? null);
            $writeRow([
                $row['activity_reference'],
                $row['activity_title'],
                $row['resident_name'],
                $row['registration_reference'],
                ucfirst((string) $row['participation_role']),
                ucfirst((string) $row['attendance_status']),
                $recordedAt?->format('Y-m-d H:i') ?? '',
            ]);
        }
    }

    fclose($out);
    exit;
}

$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$totalCount = 0;
$totalPages = 1;
$rows = [];
$attendanceTotals = null;

if ($reportType === 'activities') {
    $rows = $reportService->activityReport($filterStatus, $filterCategoryId);
    $totalCount = count($rows);
} elseif ($reportType === 'registrations') {
    $totalCount = $reportService->countRegistrationReport($filterActivityId, $filterStatus, $filterRole);
    $totalPages = max(1, (int) ceil($totalCount / $perPage));
    $page = min($page, $totalPages);
    $rows = $reportService->registrationReport($filterActivityId, $filterStatus, $filterRole, $perPage, ($page - 1) * $perPage);
} else {
    $attendanceTotals = $reportService->attendanceTotals($filterActivityId);
    $totalCount = $reportService->countAttendanceReport($filterActivityId, $filterAttStatus);
    $totalPages = max(1, (int) ceil($totalCount / $perPage));
    $page = min($page, $totalPages);
    $rows = $reportService->attendanceReport($filterActivityId, $filterAttStatus, $perPage, ($page - 1) * $perPage);
}

$categories = $activityService->categories();
$activityOptions = $reportService->operationalActivityFilterOptions();

$csvParams = array_filter([
    'report' => $reportType,
    'activity_id' => $filterActivityId !== null ? (string) $filterActivityId : '',
    'category_id' => $filterCategoryId !== null ? (string) $filterCategoryId : '',
    'status' => $filterStatus,
    'role' => $filterRole,
    'attendance_status' => $filterAttStatus,
    'export' => 'csv',
], static fn (string $v): bool => $v !== '');

$pageTitle = 'Reports';
$pageDescription = 'Operational activity, registration, and attendance reports for Barangay Balele.';
$activeNav = 'reports';
$topbarTitle = 'Reports';
$topbarSubtitle = 'Operational summaries with Excel-compatible CSV export and print-ready PDF layout.';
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
            <div class="print-report-header">
                <p class="eyebrow">TulongGIS · Barangay Balele</p>
                <h2><?= e(ucfirst($reportType)) ?> Report</h2>
                <p>Generated <?= e($generatedAt) ?> · Official Barangay Balele operational records</p>
            </div>

            <div class="page-intro">
                <div class="page-intro-copy">
                    <p class="eyebrow">Operational reporting</p>
                    <h1 class="page-title">Reports &amp; exports</h1>
                    <p class="page-copy">Official Barangay Balele operational records (generated <?= e($generatedAt) ?>).</p>
                </div>
                <div class="report-actions">
                    <a class="btn btn--primary" href="reports.php?<?= e(http_build_query($csvParams)) ?>">
                        <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                        <span>Export CSV</span>
                    </a>
                    <button class="btn btn--quiet" type="button" onclick="window.print()">
                        <i class="bi bi-printer" aria-hidden="true"></i>
                        <span>Print / Save PDF</span>
                    </button>
                </div>
            </div>

            <nav class="report-tabs" aria-label="Report type">
                <a class="report-tab<?= $reportType === 'activities' ? ' is-active' : '' ?>" href="reports.php?report=activities">Activity report</a>
                <a class="report-tab<?= $reportType === 'registrations' ? ' is-active' : '' ?>" href="reports.php?report=registrations">Registration report</a>
                <a class="report-tab<?= $reportType === 'attendance' ? ' is-active' : '' ?>" href="reports.php?report=attendance">Attendance report</a>
            </nav>

            <?php if ($reportType === 'attendance' && $attendanceTotals !== null): ?>
                <section class="activity-summary" aria-label="Attendance report totals">
                    <div class="summary-cell">
                        <span class="summary-label">Approved</span>
                        <span class="summary-value"><?= number_format((int) $attendanceTotals['approved_total']) ?></span>
                        <span class="summary-note">Eligible participants</span>
                    </div>
                    <div class="summary-cell">
                        <span class="summary-label">Present</span>
                        <span class="summary-value"><?= number_format((int) $attendanceTotals['present_count']) ?></span>
                        <span class="summary-note">Marked present</span>
                    </div>
                    <div class="summary-cell">
                        <span class="summary-label">Absent</span>
                        <span class="summary-value"><?= number_format((int) $attendanceTotals['absent_count']) ?></span>
                        <span class="summary-note">Marked absent</span>
                    </div>
                    <div class="summary-cell">
                        <span class="summary-label">Unmarked</span>
                        <span class="summary-value"><?= number_format((int) $attendanceTotals['unmarked_count']) ?></span>
                        <span class="summary-note">Awaiting roll call</span>
                    </div>
                </section>
            <?php endif; ?>

            <section class="ledger-section" aria-labelledby="report-table-title">
                <div class="section-head">
                    <h2 class="section-title" id="report-table-title"><?= e(ucfirst($reportType)) ?> report</h2>
                    <span class="section-note"><?= number_format($totalCount) ?> operational record<?= $totalCount === 1 ? '' : 's' ?><?= $totalPages > 1 ? ' · Page ' . $page . ' of ' . $totalPages : '' ?></span>
                </div>

                <form class="activity-filters" method="get" action="reports.php" role="search">
                    <input type="hidden" name="report" value="<?= e($reportType) ?>">
                    <?php if ($reportType === 'activities'): ?>
                        <div class="filter-field">
                            <label class="field-label" for="repActStatus">Status</label>
                            <select class="form-select" id="repActStatus" name="status">
                                <option value="">All statuses</option>
                                <?php foreach (['draft' => 'Draft', 'published' => 'Published', 'postponed' => 'Postponed', 'cancelled' => 'Cancelled', 'completed' => 'Completed'] as $val => $lbl): ?>
                                    <option value="<?= e($val) ?>"<?= $filterStatus === $val ? ' selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="field-label" for="repActCategory">Category</label>
                            <select class="form-select" id="repActCategory" name="category_id">
                                <option value="">All categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['category_id'] ?>"<?= $filterCategoryId === (int) $cat['category_id'] ? ' selected' : '' ?>><?= e((string) $cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php elseif ($reportType === 'registrations'): ?>
                        <div class="filter-field">
                            <label class="field-label" for="repRegActivity">Activity</label>
                            <select class="form-select" id="repRegActivity" name="activity_id">
                                <option value="">All activities</option>
                                <?php foreach ($activityOptions as $opt): ?>
                                    <option value="<?= (int) $opt['activity_id'] ?>"<?= $filterActivityId === (int) $opt['activity_id'] ? ' selected' : '' ?>><?= e((string) $opt['reference'] . ' — ' . (string) $opt['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="field-label" for="repRegStatus">Status</label>
                            <select class="form-select" id="repRegStatus" name="status">
                                <option value="">All statuses</option>
                                <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $val => $lbl): ?>
                                    <option value="<?= e($val) ?>"<?= $filterStatus === $val ? ' selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="field-label" for="repRegRole">Type</label>
                            <select class="form-select" id="repRegRole" name="role">
                                <option value="">All types</option>
                                <option value="attendee"<?= $filterRole === 'attendee' ? ' selected' : '' ?>>Attendee</option>
                                <option value="volunteer"<?= $filterRole === 'volunteer' ? ' selected' : '' ?>>Volunteer</option>
                            </select>
                        </div>
                    <?php else: ?>
                        <div class="filter-field">
                            <label class="field-label" for="repAttActivity">Activity</label>
                            <select class="form-select" id="repAttActivity" name="activity_id">
                                <option value="">All activities</option>
                                <?php foreach ($activityOptions as $opt): ?>
                                    <option value="<?= (int) $opt['activity_id'] ?>"<?= $filterActivityId === (int) $opt['activity_id'] ? ' selected' : '' ?>><?= e((string) $opt['reference'] . ' — ' . (string) $opt['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-field">
                            <label class="field-label" for="repAttStatus">Attendance</label>
                            <select class="form-select" id="repAttStatus" name="attendance_status">
                                <option value="">All statuses</option>
                                <option value="present"<?= $filterAttStatus === 'present' ? ' selected' : '' ?>>Present</option>
                                <option value="absent"<?= $filterAttStatus === 'absent' ? ' selected' : '' ?>>Absent</option>
                                <option value="unmarked"<?= $filterAttStatus === 'unmarked' ? ' selected' : '' ?>>Unmarked</option>
                            </select>
                        </div>
                    <?php endif; ?>
                    <button class="btn btn--primary" type="submit">Apply</button>
                    <a class="btn btn--quiet" href="reports.php?report=<?= e($reportType) ?>">Reset</a>
                </form>

                <?php if ($rows === []): ?>
                    <div class="empty-state">
                        <span class="empty-mark" aria-hidden="true"><i class="bi bi-bar-chart-line"></i></span>
                        <h3>No matching operational records</h3>
                        <p>Adjust your filters or switch report tabs to view operational records.</p>
                    </div>
                <?php else: ?>
                    <div class="report-table-wrap">
                        <table class="report-table">
                            <?php if ($reportType === 'activities'): ?>
                                <thead>
                                    <tr>
                                        <th>Activity</th>
                                        <th>Category &amp; Office</th>
                                        <th>Schedule</th>
                                        <th>Status</th>
                                        <th>Deadline</th>
                                        <th>Attendees</th>
                                        <th>Volunteers</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php
                                        $firstAt = activity_datetime($row['first_starts_at'] ?? null);
                                        $deadline = activity_datetime($row['registration_deadline'] ?? null);
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="ledger-ref"><?= e((string) $row['reference']) ?></span><br>
                                                <strong><?= e((string) $row['title']) ?></strong>
                                            </td>
                                            <td><?= e((string) $row['category_name']) ?><br><span class="text-muted-sm"><?= e((string) $row['office_name']) ?></span></td>
                                            <td><?= e($firstAt?->format('j M Y · g:i A') ?? 'TBA') ?> (<?= (int) $row['session_count'] ?>)</td>
                                            <td><?= e(ucfirst((string) $row['status'])) ?></td>
                                            <td><?= e($deadline?->format('j M Y · g:i A') ?? 'None') ?></td>
                                            <td class="mono-num"><?= (int) $row['attendees_approved'] ?> / <?= (int) ($row['attendee_capacity'] ?? 0) ?></td>
                                            <td class="mono-num"><?= (int) $row['volunteers_approved'] ?> / <?= (int) ($row['volunteer_capacity'] ?? 0) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            <?php elseif ($reportType === 'registrations'): ?>
                                <thead>
                                    <tr>
                                        <th>Reference</th>
                                        <th>Resident</th>
                                        <th>Activity</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Submitted</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php $createdAt = activity_datetime($row['created_at'] ?? null); ?>
                                        <tr>
                                            <td class="mono-num"><?= e((string) $row['reference']) ?></td>
                                            <td><?= e((string) $row['resident_name']) ?></td>
                                            <td><?= e((string) $row['activity_reference'] . ' — ' . (string) $row['activity_title']) ?></td>
                                            <td><?= e(ucfirst((string) $row['participation_role'])) ?><?= !empty($row['is_walk_in']) ? ' (Walk-in)' : '' ?></td>
                                            <td><?= e(ucfirst((string) $row['status'])) ?></td>
                                            <td><?= e($createdAt?->format('j M Y · g:i A') ?? '') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            <?php else: ?>
                                <thead>
                                    <tr>
                                        <th>Activity</th>
                                        <th>Resident</th>
                                        <th>Registration Ref</th>
                                        <th>Role</th>
                                        <th>Attendance</th>
                                        <th>Recorded</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php $recordedAt = activity_datetime($row['recorded_at'] ?? null); ?>
                                        <tr>
                                            <td><?= e((string) $row['activity_reference'] . ' — ' . (string) $row['activity_title']) ?></td>
                                            <td><?= e((string) $row['resident_name']) ?></td>
                                            <td class="mono-num"><?= e((string) $row['registration_reference']) ?></td>
                                            <td><?= e(ucfirst((string) $row['participation_role'])) ?></td>
                                            <td><?= e(ucfirst((string) $row['attendance_status'])) ?></td>
                                            <td><?= e($recordedAt?->format('j M Y · g:i A') ?? '—') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            <?php endif; ?>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <?php
                        $pageBase = array_filter([
                            'report' => $reportType,
                            'activity_id' => $filterActivityId !== null ? (string) $filterActivityId : '',
                            'category_id' => $filterCategoryId !== null ? (string) $filterCategoryId : '',
                            'status' => $filterStatus,
                            'role' => $filterRole,
                            'attendance_status' => $filterAttStatus,
                        ], static fn (string $v): bool => $v !== '');
                        ?>
                        <nav class="pagination-nav" style="display:flex; align-items:center; justify-content:space-between; margin-top:1.25rem; gap:1rem;" aria-label="Report pagination">
                            <span class="section-note">Page <?= $page ?> of <?= $totalPages ?></span>
                            <div style="display:flex; gap:0.5rem;">
                                <?php if ($page > 1): ?>
                                    <a class="btn btn--quiet" href="reports.php?<?= e(http_build_query($pageBase + ['page' => $page - 1])) ?>">Previous</a>
                                <?php endif; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a class="btn btn--quiet" href="reports.php?<?= e(http_build_query($pageBase + ['page' => $page + 1])) ?>">Next</a>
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
