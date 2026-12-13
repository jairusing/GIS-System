<?php
declare(strict_types=1);

/**
 * TulongGIS — Create activity (Phase 2 UI prototype).
 * The form validates in the browser and previews only; nothing is saved.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';

auth_require_staff();

$data = require __DIR__ . '/../includes/data/sample-data.php';
$activities = require __DIR__ . '/../includes/data/activities-data.php';

$pageTitle = 'Create activity';
$pageDescription = 'Create a fictional community activity in the TulongGIS UI prototype.';
$activeNav = 'activities';
$topbarTitle = 'Create activity';
$topbarSubtitle = 'Draft a community activity for review. This prototype does not save records.';
$pageStyles = ['assets/css/activities.css'];
$pageScripts = ['assets/js/activities.js'];

$formMode = 'create';
$activity = null;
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
                <span><strong>Preview build.</strong> This form is a demonstration. It does not create a real activity, upload a poster, or store any information.</span>
            </div>

            <nav class="breadcrumb-line" aria-label="Breadcrumb">
                <a href="activities.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Activities</a>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <span aria-current="page">New activity</span>
            </nav>

            <header class="page-intro page-intro--form">
                <div class="page-intro-copy">
                    <p class="eyebrow">New record</p>
                    <h2 class="page-title">Create an activity</h2>
                    <p class="page-copy">Complete the visible fields, review the live summary, and check the form. No data leaves this page.</p>
                </div>
                <span class="preview-badge"><i class="bi bi-cone-striped" aria-hidden="true"></i> Preview only</span>
            </header>

            <?php require __DIR__ . '/../includes/activity-form.php'; ?>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
