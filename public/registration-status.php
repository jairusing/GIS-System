<?php
declare(strict_types=1);

/**
 * TulongGIS — Public registration status lookup by reference number.
 */

require __DIR__ . '/../includes/resident-auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/registration-service.php';

$authUser = auth_user();
if ($authUser !== null && $authUser['must_change_password']) {
    auth_redirect('password-change.php');
}

$reference = strtoupper(trim((string) ($_GET['ref'] ?? '')));
$submitted = ($_GET['submitted'] ?? '') === '1';
$record = null;

if ($reference !== '') {
    $service = new RegistrationService(db());
    $record = $service->lookupByReference($reference);
}

$pageTitle = 'Registration status';
$pageDescription = 'Check the status of a community activity registration using its reference number.';
$activeNav = 'registration-status';
$topbarTitle = 'Registration status';
$topbarSubtitle = 'Enter your registration reference number to view your current status.';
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
            <nav class="breadcrumb-line" aria-label="Breadcrumb">
                <a href="activities.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Activities</a>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <span aria-current="page">Check registration</span>
            </nav>

            <div class="page-intro">
                <div class="page-intro-copy">
                    <p class="eyebrow">Reference lookup</p>
                    <h1 class="page-title">Check your registration status</h1>
                    <p class="page-copy">Enter the reference number issued when you registered (for example, <code>REG-2026-0000001</code>).</p>
                </div>
                <a class="btn btn--quiet" href="register.php">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    <span>New registration</span>
                </a>
            </div>

            <section class="ledger-section">
                <form class="activity-filters" method="get" action="registration-status.php" role="search">
                    <div class="filter-field filter-field--search">
                        <label class="field-label" for="refLookupInput">Registration reference</label>
                        <div class="field-control field-control--search">
                            <i class="bi bi-hash" aria-hidden="true"></i>
                            <input class="form-input" type="search" id="refLookupInput" name="ref"
                                   value="<?= e($reference) ?>" placeholder="REG-2026-0000001" required>
                        </div>
                    </div>
                    <button class="btn btn--primary" type="submit">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <span>Look up</span>
                    </button>
                </form>

                <?php if ($reference !== '' && $record === null): ?>
                    <div class="empty-state">
                        <span class="empty-mark" aria-hidden="true"><i class="bi bi-search"></i></span>
                        <h3>No registration found for <?= e($reference) ?></h3>
                        <p>Double-check the reference number and try again.</p>
                    </div>
                <?php elseif ($record !== null): ?>
                    <?php
                    $regStatus = (string) $record['status'];
                    $pillClass = match ($regStatus) {
                        'approved' => 'published',
                        'rejected', 'cancelled' => 'cancelled',
                        default => 'postponed',
                    };
                    $startsAt = activity_datetime($record['first_starts_at'] ?? null);
                    $createdAt = activity_datetime($record['created_at'] ?? null);
                    $decidedAt = activity_datetime($record['decided_at'] ?? null);
                    ?>
                    <?php if ($submitted): ?>
                        <div class="demo-strip" role="status">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <span><strong>Save your reference number:</strong> <code><?= e((string) $record['reference']) ?></code>. Coordinators review pending registrations before approval.</span>
                        </div>
                    <?php endif; ?>

                    <section class="detail-section" aria-labelledby="lookup-result-title">
                        <div class="section-head">
                            <h3 class="section-title" id="lookup-result-title"><?= e((string) $record['reference']) ?></h3>
                            <span class="status-pill status-pill--<?= e($pillClass) ?>">
                                <span class="status-dot" aria-hidden="true"></span>
                                <?= e(ucfirst($regStatus)) ?>
                            </span>
                        </div>

                        <div class="fact-grid">
                            <div class="fact">
                                <span class="fact-label">Resident</span>
                                <span class="fact-value"><?= e((string) $record['resident_name']) ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Role</span>
                                <span class="fact-value"><?= e(ucfirst((string) $record['participation_role'])) ?><?= !empty($record['is_walk_in']) ? ' (Walk-in)' : '' ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Activity</span>
                                <span class="fact-value">
                                    <a href="activity-details.php?id=<?= (int) $record['activity_id'] ?>">
                                        <?= e((string) $record['activity_reference'] . ' — ' . (string) $record['activity_title']) ?>
                                    </a>
                                </span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Location</span>
                                <span class="fact-value"><?= e((string) $record['activity_location']) ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">First session</span>
                                <span class="fact-value"><?= e($startsAt?->format('D, j M Y · g:i A') ?? 'See activity details') ?></span>
                            </div>
                            <div class="fact">
                                <span class="fact-label">Submitted</span>
                                <span class="fact-value"><?= e($createdAt?->format('j M Y g:i A') ?? '') ?></span>
                            </div>
                            <?php if ($decidedAt !== null): ?>
                                <div class="fact">
                                    <span class="fact-label">Reviewed</span>
                                    <span class="fact-value"><?= e($decidedAt->format('j M Y g:i A')) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (trim((string) ($record['decision_note'] ?? '')) !== ''): ?>
                                <div class="fact">
                                    <span class="fact-label">Coordinator note</span>
                                    <span class="fact-value"><?= e((string) $record['decision_note']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
