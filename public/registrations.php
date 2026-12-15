<?php
declare(strict_types=1);

/**
 * TulongGIS — Coordinator registration management.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/activity-service.php';
require __DIR__ . '/../includes/registration-service.php';

$authUser = auth_require_staff();

if (!auth_user_can($authUser, 'manage_registrations')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit;
}

$pdo = db();
$activityService = new ActivityService($pdo);
$registrationService = new RegistrationService($pdo);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!auth_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    }

    $registrationId = (int) ($_POST['registration_id'] ?? 0);
    $decision = strtolower(trim((string) ($_POST['decision'] ?? '')));
    $note = (string) ($_POST['note'] ?? '');

    try {
        $registrationService->decideRegistration($registrationId, $decision, $note, $authUser);
        auth_flash('success', 'Registration marked as ' . $decision . '.');
    } catch (RegistrationValidationException $exception) {
        $errors = $exception->errors();
        auth_flash('error', (string) reset($errors));
    } catch (RegistrationConflictException | RegistrationNotFoundException $exception) {
        auth_flash('error', $exception->getMessage());
    } catch (RegistrationAuthorizationException) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    } catch (Throwable $exception) {
        error_log('TulongGIS registration decision failed: ' . $exception->getMessage());
        auth_flash('error', 'The registration decision could not be saved.');
    }

    $redirectParams = array_filter([
        'activity_id' => $_POST['filter_activity_id'] ?? '',
        'status' => $_POST['filter_status'] ?? '',
        'search' => $_POST['filter_search'] ?? '',
        'page' => $_POST['filter_page'] ?? '',
    ], static fn (string $v): bool => trim($v) !== '');
    $query = $redirectParams !== [] ? '?' . http_build_query($redirectParams) : '';
    auth_redirect('registrations.php' . $query);
}

$filterActivityId = filter_var($_GET['activity_id'] ?? null, FILTER_VALIDATE_INT);
$filterActivityId = is_int($filterActivityId) && $filterActivityId > 0 ? $filterActivityId : null;
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterSearch = trim((string) ($_GET['search'] ?? ''));
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));

$activities = $registrationService->activityFilterOptions(100);
$totalCount = $registrationService->countRegistrations(
    $filterActivityId,
    $filterStatus !== '' ? $filterStatus : null,
    $filterSearch !== '' ? $filterSearch : null
);
$totalPages = max(1, (int) ceil($totalCount / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$registrations = $registrationService->listRegistrations(
    $filterActivityId,
    $filterStatus !== '' ? $filterStatus : null,
    $filterSearch !== '' ? $filterSearch : null,
    $perPage,
    $offset
);

$pageTitle = 'Registrations';
$pageDescription = 'Review, approve, or reject resident registrations in TulongGIS.';
$activeNav = 'registrations';
$topbarTitle = 'Registrations';
$topbarSubtitle = 'Review pending resident registrations, verify capacity, and encode walk-ins.';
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
                    <p class="eyebrow">Registration ledger</p>
                    <h1 class="page-title">Activity registrations</h1>
                    <p class="page-copy">Approve or reject pending registrations. Activity capacities are enforced automatically on approval.</p>
                </div>
                <a class="btn btn--primary" href="register.php?walk_in=1<?= $filterActivityId !== null ? '&id=' . $filterActivityId : '' ?>">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Encode walk-in</span>
                </a>
            </div>

            <section class="ledger-section" aria-labelledby="reg-ledger-title">
                <div class="section-head">
                    <h2 class="section-title" id="reg-ledger-title">All registrations</h2>
                    <p class="section-note">Showing <?= count($registrations) ?> of <?= number_format($totalCount) ?> record<?= $totalCount === 1 ? '' : 's' ?> (Page <?= $page ?> of <?= $totalPages ?>)</p>
                </div>

                <form class="activity-filters" method="get" action="registrations.php" role="search">
                    <div class="filter-field filter-field--search">
                        <label class="field-label" for="regSearch">Search</label>
                        <div class="field-control field-control--search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input class="form-input" type="search" id="regSearch" name="search"
                                   value="<?= e($filterSearch) ?>" placeholder="Reference, resident name, or contact">
                        </div>
                    </div>
                    <div class="filter-field">
                        <label class="field-label" for="regActivityFilter">Activity</label>
                        <select class="form-select" id="regActivityFilter" name="activity_id">
                            <option value="">All activities</option>
                            <?php foreach ($activities as $item): ?>
                                <option value="<?= (int) $item['activity_id'] ?>"<?= $filterActivityId === (int) $item['activity_id'] ? ' selected' : '' ?>>
                                    <?= e((string) $item['reference'] . ' — ' . (string) $item['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label class="field-label" for="regStatusFilter">Status</label>
                        <select class="form-select" id="regStatusFilter" name="status">
                            <option value="">All statuses</option>
                            <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $val => $lbl): ?>
                                <option value="<?= e($val) ?>"<?= $filterStatus === $val ? ' selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn--primary" type="submit">Apply</button>
                    <a class="btn btn--quiet" href="registrations.php">Reset</a>
                </form>

                <?php if ($registrations === []): ?>
                    <div class="empty-state">
                        <span class="empty-mark" aria-hidden="true"><i class="bi bi-person-lines-fill"></i></span>
                        <h3>No registrations found</h3>
                        <p>Registrations submitted by residents or encoded as walk-ins will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="activity-ledger">
                        <?php foreach ($registrations as $row): ?>
                            <?php
                            $regStatus = (string) $row['status'];
                            $pillClass = match ($regStatus) {
                                'approved' => 'published',
                                'rejected', 'cancelled' => 'cancelled',
                                default => 'postponed',
                            };
                            $createdAt = activity_datetime($row['created_at'] ?? null);
                            ?>
                            <article class="ledger-entry">
                                <div class="ledger-date" aria-hidden="true">
                                    <span class="ledger-day"><?= e($createdAt?->format('j') ?? '--') ?></span>
                                    <span class="ledger-month"><?= e($createdAt !== null ? strtoupper($createdAt->format('M')) : '---') ?></span>
                                </div>

                                <div class="ledger-main">
                                    <div class="ledger-kicker">
                                        <span class="status-pill status-pill--<?= e($pillClass) ?>">
                                            <span class="status-dot" aria-hidden="true"></span>
                                            <?= e(ucfirst($regStatus)) ?>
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
                                        <span>
                                            <i class="bi bi-calendar-event" aria-hidden="true"></i>
                                            <a href="activity-details.php?id=<?= (int) $row['activity_id'] ?>"><?= e((string) $row['activity_title']) ?></a>
                                        </span>
                                    </div>

                                    <?php if (trim((string) ($row['decision_note'] ?? '')) !== ''): ?>
                                        <p class="section-footnote">Note: <?= e((string) $row['decision_note']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="ledger-side">
                                    <span class="ledger-ref"><?= e((string) $row['reference']) ?></span>
                                    <span class="deadline"><?= e($createdAt?->format('j M Y g:i A') ?? '') ?></span>

                                    <?php if ($regStatus === 'pending'): ?>
                                        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-top:0.5rem;">
                                            <form method="post" action="registrations.php">
                                                <?= auth_csrf_input() ?>
                                                <input type="hidden" name="registration_id" value="<?= (int) $row['registration_id'] ?>">
                                                <input type="hidden" name="decision" value="approved">
                                                <input type="hidden" name="filter_activity_id" value="<?= e((string) ($filterActivityId ?? '')) ?>">
                                                <input type="hidden" name="filter_status" value="<?= e($filterStatus) ?>">
                                                <input type="hidden" name="filter_search" value="<?= e($filterSearch) ?>">
                                                <input type="hidden" name="filter_page" value="<?= (int) $page ?>">
                                                <button class="btn btn--primary" type="submit">Approve</button>
                                            </form>
                                            <form method="post" action="registrations.php">
                                                <?= auth_csrf_input() ?>
                                                <input type="hidden" name="registration_id" value="<?= (int) $row['registration_id'] ?>">
                                                <input type="hidden" name="decision" value="rejected">
                                                <input type="hidden" name="filter_activity_id" value="<?= e((string) ($filterActivityId ?? '')) ?>">
                                                <input type="hidden" name="filter_status" value="<?= e($filterStatus) ?>">
                                                <input type="hidden" name="filter_search" value="<?= e($filterSearch) ?>">
                                                <input type="hidden" name="filter_page" value="<?= (int) $page ?>">
                                                <button class="btn btn--danger" type="submit">Reject</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <?php
                        $baseQuery = array_filter([
                            'activity_id' => $filterActivityId !== null ? (string) $filterActivityId : '',
                            'status' => $filterStatus,
                            'search' => $filterSearch,
                        ], static fn (string $v): bool => $v !== '');
                        ?>
                        <nav style="display:flex; align-items:center; justify-content:space-between; margin-top:1.25rem; gap:1rem;" aria-label="Registration pagination">
                            <span class="section-note">Page <?= $page ?> of <?= $totalPages ?></span>
                            <div style="display:flex; gap:0.5rem;">
                                <?php if ($page > 1): ?>
                                    <a class="btn btn--quiet" href="registrations.php?<?= e(http_build_query($baseQuery + ['page' => $page - 1])) ?>">Previous</a>
                                <?php endif; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a class="btn btn--quiet" href="registrations.php?<?= e(http_build_query($baseQuery + ['page' => $page + 1])) ?>">Next</a>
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
