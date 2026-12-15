<?php
declare(strict_types=1);

/**
 * TulongGIS — Administrator Read-Only Audit Logs.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/audit-log-service.php';

$authUser = auth_require_staff();

if (!auth_user_can($authUser, 'view_audit_log')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit;
}

$service = new AuditLogService(db());

$filterSearch = trim((string) ($_GET['search'] ?? ''));
$filterAction = trim((string) ($_GET['action'] ?? ''));
$filterDateFrom = trim((string) ($_GET['date_from'] ?? ''));
$filterDateTo = trim((string) ($_GET['date_to'] ?? ''));

if ($filterDateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDateFrom) !== 1) {
    $filterDateFrom = '';
}
if ($filterDateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDateTo) !== 1) {
    $filterDateTo = '';
}

$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$actions = $service->distinctActions();
$totalCount = $service->countLogs(
    $filterSearch !== '' ? $filterSearch : null,
    $filterAction !== '' ? $filterAction : null,
    $filterDateFrom !== '' ? $filterDateFrom : null,
    $filterDateTo !== '' ? $filterDateTo : null
);
$totalPages = max(1, (int) ceil($totalCount / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$rows = $service->listLogs(
    $filterSearch !== '' ? $filterSearch : null,
    $filterAction !== '' ? $filterAction : null,
    $filterDateFrom !== '' ? $filterDateFrom : null,
    $filterDateTo !== '' ? $filterDateTo : null,
    $perPage,
    $offset
);

$pageTitle = 'Audit Logs';
$pageDescription = 'Read-only system audit trail for TulongGIS administrators.';
$activeNav = 'audit-logs';
$topbarTitle = 'Audit Logs';
$topbarSubtitle = 'Read-only trail of authentication, activity, registration, and attendance events.';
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
                    <p class="eyebrow">Administration</p>
                    <h1 class="page-title">System audit log</h1>
                    <p class="page-copy">Chronological, append-only record of system actions. Sensitive credentials and contact details are omitted.</p>
                </div>
            </div>

            <section class="ledger-section" aria-labelledby="audit-log-title">
                <div class="section-head">
                    <h2 class="section-title" id="audit-log-title">Audit events</h2>
                    <span class="section-note"><?= number_format($totalCount) ?> record<?= $totalCount === 1 ? '' : 's' ?><?= $totalPages > 1 ? ' · Page ' . $page . ' of ' . $totalPages : '' ?></span>
                </div>

                <form class="activity-filters" method="get" action="audit-logs.php" role="search">
                    <div class="filter-field filter-field--search">
                        <label class="field-label" for="auditSearch">Search</label>
                        <div class="field-control field-control--search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input class="form-input" type="search" id="auditSearch" name="search"
                                   value="<?= e($filterSearch) ?>" placeholder="Actor, action, entity, or ID">
                        </div>
                    </div>
                    <div class="filter-field">
                        <label class="field-label" for="auditAction">Action</label>
                        <select class="form-select" id="auditAction" name="action">
                            <option value="">All actions</option>
                            <?php foreach ($actions as $act): ?>
                                <option value="<?= e($act) ?>"<?= $filterAction === $act ? ' selected' : '' ?>><?= e($act) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label class="field-label" for="auditDateFrom">From</label>
                        <input class="form-input" type="date" id="auditDateFrom" name="date_from" value="<?= e($filterDateFrom) ?>">
                    </div>
                    <div class="filter-field">
                        <label class="field-label" for="auditDateTo">To</label>
                        <input class="form-input" type="date" id="auditDateTo" name="date_to" value="<?= e($filterDateTo) ?>">
                    </div>
                    <button class="btn btn--primary" type="submit">Apply</button>
                    <a class="btn btn--quiet" href="audit-logs.php">Reset</a>
                </form>

                <?php if ($rows === []): ?>
                    <div class="empty-state">
                        <span class="empty-mark" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                        <h3>No matching audit entries</h3>
                        <p>Adjust your search or date filters to view recorded events.</p>
                        <a class="btn btn--quiet" href="audit-logs.php">Clear filters</a>
                    </div>
                <?php else: ?>
                    <div class="report-table-wrap">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th scope="col">Timestamp</th>
                                    <th scope="col">Actor</th>
                                    <th scope="col">Action</th>
                                    <th scope="col">Entity</th>
                                    <th scope="col">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <?php $createdAt = activity_datetime($row['created_at'] ?? null); ?>
                                    <tr>
                                        <td class="mono-num"><?= e($createdAt?->format('j M Y · g:i A') ?? '') ?></td>
                                        <td><?= e((string) ($row['actor_username'] ?: 'system')) ?></td>
                                        <td><span class="chip"><?= e((string) $row['action']) ?></span></td>
                                        <td class="mono-num">
                                            <?= e((string) $row['entity_type']) ?><?= $row['entity_id'] !== null ? ' #' . (int) $row['entity_id'] : '' ?>
                                        </td>
                                        <td><?= e((string) $row['summary']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <?php
                        $baseQuery = array_filter([
                            'search' => $filterSearch,
                            'action' => $filterAction,
                            'date_from' => $filterDateFrom,
                            'date_to' => $filterDateTo,
                        ], static fn (string $v): bool => $v !== '');
                        ?>
                        <nav class="pagination-nav" style="display:flex; align-items:center; justify-content:space-between; margin-top:1.25rem; gap:1rem;" aria-label="Audit log pagination">
                            <span class="section-note">Page <?= $page ?> of <?= $totalPages ?></span>
                            <div style="display:flex; gap:0.5rem;">
                                <?php if ($page > 1): ?>
                                    <a class="btn btn--quiet" href="audit-logs.php?<?= e(http_build_query($baseQuery + ['page' => $page - 1])) ?>">Previous</a>
                                <?php endif; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a class="btn btn--quiet" href="audit-logs.php?<?= e(http_build_query($baseQuery + ['page' => $page + 1])) ?>">Next</a>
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
