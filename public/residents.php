<?php
declare(strict_types=1);

/**
 * TulongGIS — Staff Resident Directory, Detail History & Correction.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/resident-service.php';

$authUser = auth_require_staff();

if (!auth_user_can($authUser, 'manage_residents')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit;
}

$service = new ResidentService(db());
$residentId = filter_var($_GET['id'] ?? $_POST['resident_id'] ?? null, FILTER_VALIDATE_INT);
$residentId = is_int($residentId) && $residentId > 0 ? $residentId : null;

$formErrors = [];
$conflictMessage = '';
$editValues = null;
$verifyError = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!auth_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    }

    $postAction = (string) ($_POST['action'] ?? 'update_resident');

    if ($postAction === 'verify_account') {
        $accountId = (int) ($_POST['resident_account_id'] ?? 0);
        $status = (string) ($_POST['verification_status'] ?? '');
        $note = (string) ($_POST['verification_note'] ?? '');

        try {
            $service->verifyResidentAccount($accountId, $status, $note, $authUser);
            auth_flash('success', 'Resident account verification updated to ' . $status . '.');
            auth_redirect('residents.php#portal-accounts');
        } catch (ResidentValidationException|ResidentNotFoundException $exception) {
            $verifyError = $exception->getMessage();
        } catch (ResidentAuthorizationException) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Forbidden';
            exit;
        } catch (Throwable $exception) {
            error_log('TulongGIS resident verification failed: ' . $exception->getMessage());
            $verifyError = 'The verification status could not be updated right now.';
        }
    } else {
        $targetId = (int) ($_POST['resident_id'] ?? 0);
        $editValues = [
            'full_name' => (string) ($_POST['full_name'] ?? ''),
            'contact_number' => (string) ($_POST['contact_number'] ?? ''),
            'purok_address' => (string) ($_POST['purok_address'] ?? ''),
        ];

        try {
            $service->updateResident($targetId, $editValues, $authUser);
            auth_flash('success', 'Resident details updated.');
            auth_redirect('residents.php?id=' . $targetId);
        } catch (ResidentValidationException $exception) {
            $formErrors = $exception->errors();
            $residentId = $targetId;
        } catch (ResidentConflictException $exception) {
            $conflictMessage = $exception->getMessage();
            $residentId = $targetId;
        } catch (ResidentNotFoundException) {
            http_response_code(404);
            $residentId = $targetId;
        } catch (ResidentAuthorizationException) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Forbidden';
            exit;
        } catch (Throwable $exception) {
            error_log('TulongGIS resident update failed: ' . $exception->getMessage());
            $conflictMessage = 'The resident record could not be updated right now.';
            $residentId = $targetId;
        }
    }
}

$selectedResident = $residentId !== null ? $service->getResidentWithHistory($residentId) : null;
if ($residentId !== null && $selectedResident === null) {
    http_response_code(404);
}

$filterSearch = trim((string) ($_GET['search'] ?? ''));
$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));
$totalCount = 0;
$totalPages = 1;
$residents = [];
$portalAccounts = [];
$verificationLogs = [];

if ($residentId === null) {
    $totalCount = $service->countOperationalResidents($filterSearch !== '' ? $filterSearch : null);
    $totalPages = max(1, (int) ceil($totalCount / $perPage));
    $page = min($page, $totalPages);
    $residents = $service->listOperationalResidents(
        $filterSearch !== '' ? $filterSearch : null,
        $perPage,
        ($page - 1) * $perPage
    );
    $portalAccounts = $service->listResidentPortalAccounts(50);
    $verificationLogs = $service->listVerificationAuditLogs(10);
}

$pageTitle = $selectedResident !== null ? 'Resident details' : 'Residents';
$pageDescription = 'Search operational resident records, view participation history, and update contact details.';
$activeNav = 'residents';
$topbarTitle = 'Residents';
$topbarSubtitle = 'Operational resident directory and participation history for Barangay Balele.';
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
            <?php if ($residentId !== null): ?>
                <nav class="breadcrumb-line" aria-label="Breadcrumb">
                    <a href="residents.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Residents</a>
                    <span class="breadcrumb-sep" aria-hidden="true">/</span>
                    <span aria-current="page"><?= $selectedResident !== null ? e((string) $selectedResident['full_name']) : 'Not found' ?></span>
                </nav>

                <?php if ($selectedResident === null): ?>
                    <section class="not-found-panel">
                        <span class="not-found-mark" aria-hidden="true"><i class="bi bi-person-x"></i></span>
                        <p class="eyebrow">Record unavailable</p>
                        <h1 class="page-title">Resident not found</h1>
                        <p>The requested resident record could not be found.</p>
                        <a class="btn btn--primary" href="residents.php">Return to residents</a>
                    </section>
                <?php else: ?>
                    <?php
                    $formFullName = $editValues['full_name'] ?? (string) $selectedResident['full_name'];
                    $formContact = $editValues['contact_number'] ?? (string) $selectedResident['contact_number'];
                    $formPurok = $editValues['purok_address'] ?? (string) ($selectedResident['purok_address'] ?? '');
                    $history = (array) ($selectedResident['history'] ?? []);
                    ?>
                    <div class="page-intro">
                        <div class="page-intro-copy">
                            <p class="eyebrow">Resident #<?= (int) $selectedResident['resident_id'] ?></p>
                            <h1 class="page-title"><?= e((string) $selectedResident['full_name']) ?></h1>
                            <p class="page-copy">Review participation history across community activities or update resident contact information.</p>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-main">
                            <section class="ledger-section" aria-labelledby="res-history-title">
                                <div class="section-head">
                                    <h2 class="section-title" id="res-history-title">Participation history</h2>
                                    <span class="section-note"><?= count($history) ?> record<?= count($history) === 1 ? '' : 's' ?></span>
                                </div>

                                <?php if ($history === []): ?>
                                    <div class="empty-state">
                                        <span class="empty-mark" aria-hidden="true"><i class="bi bi-calendar2-x"></i></span>
                                        <h3>No activity history yet</h3>
                                        <p>This resident has no recorded registrations for operational activities.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="report-table-wrap">
                                        <table class="report-table">
                                            <thead>
                                                <tr>
                                                    <th scope="col">Activity</th>
                                                    <th scope="col">Reference</th>
                                                    <th scope="col">Role</th>
                                                    <th scope="col">Registration</th>
                                                    <th scope="col">Attendance</th>
                                                    <th scope="col">Submitted</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($history as $item): ?>
                                                    <?php $createdAt = activity_datetime($item['created_at'] ?? null); ?>
                                                    <tr>
                                                        <td>
                                                            <a href="activity-details.php?id=<?= (int) $item['activity_id'] ?>">
                                                                <strong><?= e((string) $item['activity_title']) ?></strong>
                                                            </a><br>
                                                            <span class="text-muted-sm"><?= e((string) $item['activity_reference']) ?></span>
                                                        </td>
                                                        <td class="mono-num">
                                                            <a href="registration-status.php?ref=<?= urlencode((string) $item['reference']) ?>">
                                                                <?= e((string) $item['reference']) ?>
                                                            </a>
                                                        </td>
                                                        <td><?= e(ucfirst((string) $item['participation_role'])) ?><?= !empty($item['is_walk_in']) ? ' (Walk-in)' : '' ?></td>
                                                        <td><?= e(ucfirst((string) $item['registration_status'])) ?></td>
                                                        <td><?= e(!empty($item['attendance_status']) ? ucfirst((string) $item['attendance_status']) : '—') ?></td>
                                                        <td><?= e($createdAt?->format('j M Y · g:i A') ?? '') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </section>
                        </div>

                        <aside class="form-aside" aria-label="Edit resident details">
                            <form class="form-preview" method="post" action="residents.php?id=<?= (int) $selectedResident['resident_id'] ?>">
                                <?= auth_csrf_input() ?>
                                <input type="hidden" name="resident_id" value="<?= (int) $selectedResident['resident_id'] ?>">

                                <div class="form-preview-head">
                                    <span class="preview-label">Resident record</span>
                                    <span class="ledger-ref">#<?= (int) $selectedResident['resident_id'] ?></span>
                                </div>
                                <h2 class="form-preview-title">Update contact details</h2>

                                <?php if ($conflictMessage !== '' || $formErrors !== []): ?>
                                    <div class="form-alert" role="alert">
                                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                        <span><?= e($conflictMessage !== '' ? $conflictMessage : implode(' ', $formErrors)) ?></span>
                                    </div>
                                <?php endif; ?>

                                <div class="field-grid">
                                    <div class="field field--full">
                                        <label class="field-label" for="resFullName">Full name <span class="required-mark" aria-hidden="true">*</span></label>
                                        <input class="form-input<?= isset($formErrors['full_name']) ? ' is-invalid' : '' ?>" type="text" id="resFullName" name="full_name"
                                               value="<?= e($formFullName) ?>" maxlength="120" required>
                                    </div>
                                    <div class="field field--full">
                                        <label class="field-label" for="resContact">Contact number <span class="required-mark" aria-hidden="true">*</span></label>
                                        <input class="form-input<?= isset($formErrors['contact_number']) ? ' is-invalid' : '' ?>" type="text" id="resContact" name="contact_number"
                                               value="<?= e($formContact) ?>" maxlength="30" required>
                                    </div>
                                    <div class="field field--full">
                                        <label class="field-label" for="resPurok">Purok / address</label>
                                        <input class="form-input<?= isset($formErrors['purok_address']) ? ' is-invalid' : '' ?>" type="text" id="resPurok" name="purok_address"
                                               value="<?= e($formPurok) ?>" maxlength="160">
                                    </div>
                                </div>

                                <div class="form-actions" style="margin-top: 16px;">
                                    <button class="btn btn--primary" type="submit">Save changes</button>
                                </div>
                            </form>
                        </aside>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="page-intro">
                    <div class="page-intro-copy">
                        <p class="eyebrow">Directory</p>
                        <h1 class="page-title">Resident directory</h1>
                        <p class="page-copy">Search operational Barangay Balele residents, review participation counts, and inspect individual history.</p>
                    </div>
                </div>

                <section class="ledger-section" aria-labelledby="res-list-title">
                    <div class="section-head">
                        <h2 class="section-title" id="res-list-title">Operational residents</h2>
                        <span class="section-note"><?= number_format($totalCount) ?> resident<?= $totalCount === 1 ? '' : 's' ?><?= $totalPages > 1 ? ' · Page ' . $page . ' of ' . $totalPages : '' ?></span>
                    </div>

                    <form class="activity-filters" method="get" action="residents.php" role="search">
                        <div class="filter-field filter-field--search">
                            <label class="field-label" for="resSearch">Search</label>
                            <div class="field-control field-control--search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input class="form-input" type="search" id="resSearch" name="search"
                                       value="<?= e($filterSearch) ?>" placeholder="Resident name or contact number">
                            </div>
                        </div>
                        <button class="btn btn--primary" type="submit">Apply</button>
                        <a class="btn btn--quiet" href="residents.php">Reset</a>
                    </form>

                    <?php if ($residents === []): ?>
                        <div class="empty-state">
                            <span class="empty-mark" aria-hidden="true"><i class="bi bi-people"></i></span>
                            <h3>No matching residents found</h3>
                            <p>Try a different name or contact number, or clear your search filter.</p>
                            <a class="btn btn--quiet" href="residents.php">Clear search</a>
                        </div>
                    <?php else: ?>
                        <div class="report-table-wrap">
                            <table class="report-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Resident</th>
                                        <th scope="col">Contact</th>
                                        <th scope="col">Purok / address</th>
                                        <th scope="col">Registrations</th>
                                        <th scope="col">Most recent</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($residents as $row): ?>
                                        <?php $lastAt = activity_datetime($row['last_participated_at'] ?? null); ?>
                                        <tr>
                                            <td>
                                                <strong><?= e((string) $row['full_name']) ?></strong><br>
                                                <span class="text-muted-sm">#<?= (int) $row['resident_id'] ?></span>
                                            </td>
                                            <td class="mono-num"><?= e((string) $row['contact_number']) ?></td>
                                            <td><?= e(trim((string) ($row['purok_address'] ?? '')) !== '' ? (string) $row['purok_address'] : '—') ?></td>
                                            <td class="mono-num"><?= (int) $row['registration_count'] ?></td>
                                            <td><?= e($lastAt?->format('j M Y') ?? 'No activity yet') ?></td>
                                            <td>
                                                <a class="btn btn--quiet" href="residents.php?id=<?= (int) $row['resident_id'] ?>">View history</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($totalPages > 1): ?>
                            <nav class="pagination-nav" style="display:flex; align-items:center; justify-content:space-between; margin-top:1.25rem; gap:1rem;" aria-label="Resident pagination">
                                <span class="section-note">Page <?= $page ?> of <?= $totalPages ?></span>
                                <div style="display:flex; gap:0.5rem;">
                                    <?php if ($page > 1): ?>
                                        <a class="btn btn--quiet" href="residents.php?<?= e(http_build_query(['search' => $filterSearch, 'page' => $page - 1])) ?>">Previous</a>
                                    <?php endif; ?>
                                    <?php if ($page < $totalPages): ?>
                                        <a class="btn btn--quiet" href="residents.php?<?= e(http_build_query(['search' => $filterSearch, 'page' => $page + 1])) ?>">Next</a>
                                    <?php endif; ?>
                                </div>
                            </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>

                <section class="ledger-section" id="portal-accounts" aria-labelledby="portal-accounts-title">
                    <div class="section-head">
                        <h2 class="section-title" id="portal-accounts-title">Resident portal verification</h2>
                        <span class="section-note"><?= count($portalAccounts) ?> account<?= count($portalAccounts) === 1 ? '' : 's' ?></span>
                    </div>

                    <?php if ($verifyError !== ''): ?>
                        <div class="form-alert" role="alert">
                            <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                            <span><?= e($verifyError) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($portalAccounts === []): ?>
                        <div class="empty-state">
                            <span class="empty-mark" aria-hidden="true"><i class="bi bi-person-badge"></i></span>
                            <h3>No resident portal accounts</h3>
                            <p>Resident accounts created through public signup will appear here for in-person verification.</p>
                        </div>
                    <?php else: ?>
                        <div class="report-table-wrap">
                            <table class="report-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Account</th>
                                        <th scope="col">Contact</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Verification details</th>
                                        <th scope="col">Review action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($portalAccounts as $acct): ?>
                                        <?php
                                        $vStatus = (string) ($acct['verification_status'] ?? 'pending');
                                        $vPill = match ($vStatus) {
                                            'verified' => 'published',
                                            'rejected', 'suspended' => 'cancelled',
                                            default => 'postponed',
                                        };
                                        $vAt = activity_datetime($acct['verified_at'] ?? null);
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= e((string) $acct['full_name']) ?></strong><br>
                                                <span class="text-muted-sm mono-num">@<?= e((string) $acct['username']) ?><?= !empty($acct['is_demo']) ? ' · Demo' : '' ?></span>
                                            </td>
                                            <td class="mono-num"><?= e(trim((string) ($acct['contact_number'] ?? '')) !== '' ? (string) $acct['contact_number'] : '—') ?></td>
                                            <td>
                                                <span class="status-pill status-pill--<?= e($vPill) ?>"><?= e(ucfirst($vStatus)) ?></span>
                                            </td>
                                            <td>
                                                <?php if ($vAt !== null): ?>
                                                    <span><?= e($vAt->format('j M Y · g:i A')) ?></span>
                                                    <?php if (!empty($acct['verified_by_username'])): ?>
                                                        <span class="text-muted-sm"> by <?= e((string) $acct['verified_by_username']) ?></span>
                                                    <?php endif; ?>
                                                    <br>
                                                <?php endif; ?>
                                                <span class="text-muted-sm"><?= e(trim((string) ($acct['verification_note'] ?? '')) !== '' ? (string) $acct['verification_note'] : 'No note') ?></span>
                                            </td>
                                            <td>
                                                <form method="post" action="residents.php#portal-accounts" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                                                    <?= auth_csrf_input() ?>
                                                    <input type="hidden" name="action" value="verify_account">
                                                    <input type="hidden" name="resident_account_id" value="<?= (int) $acct['resident_account_id'] ?>">
                                                    <select class="form-select" name="verification_status" aria-label="Verification status for <?= e((string) $acct['username']) ?>" style="width:auto; min-width:120px; padding:6px 10px;">
                                                        <option value="verified"<?= $vStatus === 'verified' ? ' selected' : '' ?>>Verify</option>
                                                        <option value="rejected"<?= $vStatus === 'rejected' ? ' selected' : '' ?>>Reject</option>
                                                        <option value="suspended"<?= $vStatus === 'suspended' ? ' selected' : '' ?>>Suspend</option>
                                                    </select>
                                                    <input class="form-input" type="text" name="verification_note" value="<?= e((string) ($acct['verification_note'] ?? '')) ?>"
                                                           placeholder="Verification note" maxlength="500" aria-label="Verification note for <?= e((string) $acct['username']) ?>"
                                                           style="width:170px; padding:6px 10px;">
                                                    <button class="btn btn--quiet" type="submit">Update</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <?php if ($verificationLogs !== []): ?>
                    <section class="ledger-section" aria-labelledby="verify-history-title">
                        <div class="section-head">
                            <h2 class="section-title" id="verify-history-title">Recent verification activity</h2>
                            <span class="section-note">Latest <?= count($verificationLogs) ?></span>
                        </div>
                        <div class="report-table-wrap">
                            <table class="report-table">
                                <thead>
                                    <tr>
                                        <th scope="col">When</th>
                                        <th scope="col">Staff</th>
                                        <th scope="col">Account</th>
                                        <th scope="col">Transition</th>
                                        <th scope="col">Note</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($verificationLogs as $vLog): ?>
                                        <?php
                                        $vDetails = json_decode((string) ($vLog['details'] ?? '{}'), true) ?: [];
                                        $vLogAt = activity_datetime($vLog['created_at'] ?? null);
                                        ?>
                                        <tr>
                                            <td><?= e($vLogAt?->format('j M Y · g:i A') ?? '') ?></td>
                                            <td class="mono-num"><?= e((string) $vLog['actor_username']) ?></td>
                                            <td class="mono-num">@<?= e((string) ($vDetails['username'] ?? '#' . $vLog['entity_id'])) ?></td>
                                            <td><?= e(ucfirst((string) ($vDetails['from_status'] ?? '—'))) ?> → <?= e(ucfirst((string) ($vDetails['to_status'] ?? '—'))) ?></td>
                                            <td><?= e(trim((string) ($vDetails['note'] ?? '')) !== '' ? (string) $vDetails['note'] : '—') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
