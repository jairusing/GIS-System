<?php
declare(strict_types=1);

/**
 * TulongGIS — Coordinator Dashboard.
 *
 * Displays live PostgreSQL summary metrics, published activities, pending
 * registrations, attendance counts, and recent audit log entries.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/activity-service.php';
require __DIR__ . '/../includes/registration-service.php';

if (auth_user() === null) {
    auth_redirect('activities.php');
}

$authUser = auth_require_staff();

$pdo = db();
$activityService = new ActivityService($pdo);
$registrationService = new RegistrationService($pdo);

$summaryError = false;
$activitiesError = false;
$pendingError = false;
$auditError = false;
$dashboardSummary = [
    'total_activities' => 0,
    'published_activities' => 0,
    'draft_activities' => 0,
    'completed_activities' => 0,
    'pending_registrations' => 0,
    'approved_registrations' => 0,
    'present_count' => 0,
    'absent_count' => 0,
    'dba_synthetic_activities' => 0,
    'dba_synthetic_registrations' => 0,
];
$upcomingActivities = [];
$pendingRegistrations = [];
$recentAudits = [];
$activityFilterOptions = [];

try {
    $summaryRow = $registrationService->operationalDashboardSummary();
    if ($summaryRow !== []) {
        $dashboardSummary = array_merge($dashboardSummary, $summaryRow);
    }
} catch (Throwable $exception) {
    error_log('TulongGIS dashboard summary load failed: ' . $exception->getMessage());
    $summaryError = true;
}

try {
    $upcomingActivities = array_slice(
        array_map(
            static fn (array $activity): array => activity_view($activity),
            $activityService->listActivities(true)
        ),
        0,
        5
    );
} catch (Throwable $exception) {
    error_log('TulongGIS dashboard activities load failed: ' . $exception->getMessage());
    $activitiesError = true;
}

try {
    $pendingRegistrations = $registrationService->operationalPendingRegistrations(5);
} catch (Throwable $exception) {
    error_log('TulongGIS dashboard pending registrations load failed: ' . $exception->getMessage());
    $pendingError = true;
}

try {
    $auditStmt = $pdo->query(
        'SELECT audit_id, actor_username, action, entity_type, entity_id, details, created_at
         FROM public.audit_logs
         ORDER BY created_at DESC
         LIMIT 6'
    );
    $recentAudits = $auditStmt->fetchAll() ?: [];
    $activityFilterOptions = $registrationService->activityFilterOptions(100);
} catch (Throwable $exception) {
    error_log('TulongGIS dashboard audit log load failed: ' . $exception->getMessage());
    $auditError = true;
}

$dbError = $summaryError || $activitiesError || $pendingError || $auditError;

$pageTitle = (($authUser['role'] ?? '') === 'administrator')
    ? 'Administrator Dashboard'
    : 'Coordinator Dashboard';
$topbarTitle = $pageTitle;
$activeNav = 'dashboard';
$dataModeLabel = 'Live records';

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <?php if ($dbError): ?>
                <div class="demo-strip" role="alert">
                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                    <span><strong>Live metrics unavailable.</strong> Some dashboard figures could not be loaded right now. <a href="index.php">Reload</a></span>
                </div>
            <?php endif; ?>

            <div class="dashboard-grid">
                <?php
                require __DIR__ . '/../includes/sections/overview-stats.php';
                require __DIR__ . '/../includes/sections/upcoming-activities.php';
                require __DIR__ . '/../includes/sections/pending-registrations.php';
                require __DIR__ . '/../includes/sections/recent-activity.php';
                require __DIR__ . '/../includes/sections/attendance-summary.php';
                ?>
            </div>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
