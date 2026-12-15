<?php
declare(strict_types=1);

/**
 * TulongGIS — Authenticated Resident's Own Registration History.
 */

require __DIR__ . '/../includes/resident-auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/registration-service.php';

if (auth_user() !== null) {
    auth_redirect('registrations.php');
}

$resident = resident_require_login();
$isVerified = resident_is_verified($resident);
$service = new RegistrationService(db());
$rows = $service->listForResidentAccount((int) $resident['resident_account_id']);

$pageTitle = 'My registrations';
$pageDescription = 'View your own community activity registrations and approval statuses.';
$activeNav = 'my-registrations';
$topbarTitle = 'My registrations';
$topbarSubtitle = 'Signed in as ' . $resident['full_name'] . '. Showing only registrations submitted under your account.';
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
                <span aria-current="page">My registrations</span>
            </nav>

            <div class="page-intro">
                <div class="page-intro-copy">
                    <p class="eyebrow">
                        Resident portal ·
                        <?= $isVerified ? 'Verified account' : 'Pending verification' ?>
                    </p>
                    <h1 class="page-title">My registrations</h1>
                    <p class="page-copy">Track approval status for activities you registered for while signed in.</p>
                </div>
                <?php if ($isVerified): ?>
                    <a class="btn btn--primary" href="register.php">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        <span>Register for an activity</span>
                    </a>
                <?php else: ?>
                    <a class="btn btn--quiet" href="activities.php">
                        <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                        <span>Browse activities</span>
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!$isVerified): ?>
                <div class="demo-strip" role="status">
                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                    <span>
                        <strong>Verification pending:</strong> Visit the Barangay Balele office for in-person verification before submitting new resident registrations.
                        <?php if (!empty($resident['verification_note'])): ?>
                            Note: <?= e((string) $resident['verification_note']) ?>
                        <?php endif; ?>
                    </span>
                </div>
            <?php endif; ?>

            <section class="ledger-section" aria-labelledby="my-reg-heading">
                <div class="section-head">
                    <h2 class="section-title" id="my-reg-heading">Submitted registrations</h2>
                    <span class="section-note"><?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?></span>
                </div>

                <?php if ($rows === []): ?>
                    <div class="empty-state">
                        <span class="empty-mark" aria-hidden="true"><i class="bi bi-person-lines-fill"></i></span>
                        <h3>No registrations yet</h3>
                        <p>Browse published activities to submit your first registration under this account.</p>
                        <a class="btn btn--primary" href="activities.php">Browse activities</a>
                    </div>
                <?php else: ?>
                    <div class="activity-ledger">
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $regStatus = (string) $row['status'];
                            $pillClass = match ($regStatus) {
                                'approved' => 'published',
                                'rejected', 'cancelled' => 'cancelled',
                                default => 'postponed',
                            };
                            $startsAt = activity_datetime($row['first_starts_at'] ?? null);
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
                                    </div>

                                    <h3 class="ledger-title">
                                        <a href="activity-details.php?id=<?= (int) $row['activity_id'] ?>"><?= e((string) $row['activity_title']) ?></a>
                                    </h3>

                                    <div class="activity-meta">
                                        <span><i class="bi bi-geo-alt" aria-hidden="true"></i><?= e((string) $row['activity_location']) ?></span>
                                        <span><i class="bi bi-clock" aria-hidden="true"></i><?= e($startsAt?->format('D, j M Y · g:i A') ?? 'Schedule TBA') ?></span>
                                    </div>

                                    <?php if (trim((string) ($row['decision_note'] ?? '')) !== ''): ?>
                                        <p class="section-footnote">Coordinator note: <?= e((string) $row['decision_note']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="ledger-side">
                                    <span class="ledger-ref"><?= e((string) $row['reference']) ?></span>
                                    <span class="deadline">Submitted <?= e($createdAt?->format('j M Y g:i A') ?? '') ?></span>
                                    <a class="btn btn--quiet" href="registration-status.php?ref=<?= urlencode((string) $row['reference']) ?>">View status</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
