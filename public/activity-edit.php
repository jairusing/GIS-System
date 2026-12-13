<?php
declare(strict_types=1);

/**
 * TulongGIS — Edit activity (Phase 2 UI prototype).
 * The form validates in the browser and previews only; nothing is saved.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';

auth_require_staff();

$data = require __DIR__ . '/../includes/data/sample-data.php';
$activities = require __DIR__ . '/../includes/data/activities-data.php';

$activityId = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
$activity = find_activity($activities, $activityId);

$pageDescription = 'Edit a fictional community activity in the TulongGIS UI prototype.';
$activeNav = 'activities';
$pageStyles = ['assets/css/activities.css'];
$pageScripts = ['assets/js/activities.js'];

if ($activity === null) {
    $pageTitle = 'Activity not found';
    $topbarTitle = 'Edit activity';
    $topbarSubtitle = 'The requested demonstration record could not be found.';

    require __DIR__ . '/../includes/head.php';
    ?>
    <div class="app-shell">
        <?php require __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="app-body">
            <?php require __DIR__ . '/../includes/topbar.php'; ?>
            <main class="app-main" id="main">
                <nav class="breadcrumb-line" aria-label="Breadcrumb">
                    <a href="activities.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Activities</a>
                </nav>
                <section class="not-found-panel">
                    <span class="not-found-mark" aria-hidden="true"><i class="bi bi-file-earmark-x"></i></span>
                    <p class="eyebrow">Record unavailable</p>
                    <h2>This activity could not be found</h2>
                    <p>The record may not exist in the demonstration dataset, or the link may be incomplete.</p>
                    <a class="btn btn--primary" href="activities.php">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Return to activities</span>
                    </a>
                </section>
            </main>
        </div>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = 'Edit activity';
$topbarTitle = 'Edit activity';
$topbarSubtitle = 'Adjust the activity record and review the preview. Nothing is saved in this phase.';

$formMode = 'edit';
$categoryOptions = activity_options($activities, 'category');
$officeOptions = activity_options($activities, 'office');

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <div class="demo-strip" role="note">
                <i class="bi bi-info-square" aria-hidden="true"></i>
                <span><strong>Preview build.</strong> Changes made here are not stored. This is a visual demonstration of the edit workflow.</span>
            </div>

            <nav class="breadcrumb-line" aria-label="Breadcrumb">
                <a href="activities.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Activities</a>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <a href="activity-details.php?id=<?= e(urlencode((string) $activity['id'])) ?>"><?= e((string) $activity['id']) ?></a>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <span aria-current="page">Edit</span>
            </nav>

            <header class="page-intro page-intro--form">
                <div class="page-intro-copy">
                    <p class="eyebrow">Edit record</p>
                    <h2 class="page-title"><?= e((string) $activity['title']) ?></h2>
                    <p class="page-copy">Update the visible fields, review the live summary, and check the form. No data leaves this page.</p>
                </div>
                <span class="preview-badge"><i class="bi bi-cone-striped" aria-hidden="true"></i> Preview only</span>
            </header>

            <?php require __DIR__ . '/../includes/activity-form.php'; ?>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
