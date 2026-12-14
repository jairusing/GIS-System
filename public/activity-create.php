<?php
declare(strict_types=1);

/**
 * TulongGIS — Create activity.
 * Saves through the Stage 3 ActivityService with CSRF and actor authorization.
 */

require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/activity-ui.php';
require __DIR__ . '/../includes/activity-service.php';

$authUser = auth_require_staff();

if (!auth_user_can($authUser, 'manage_activities')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit;
}

$service = new ActivityService(db());
$categoryOptions = $service->categories();
$officeOptions = $service->offices();
$formValues = null;
$formErrors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!auth_verify_csrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    }

    $sessionRows = activity_session_rows_from_post($_POST);
    $formValues = activity_form_values_from_post($_POST, $sessionRows);

    try {
        $created = $service->createActivity(
            activity_input_from_post($_POST, $sessionRows),
            $authUser
        );
        auth_flash('success', 'Activity ' . $created['reference'] . ' created as a draft.');
        auth_redirect('activity-details.php?id=' . $created['activity_id']);
    } catch (ActivityValidationException $exception) {
        $formErrors = $exception->errors();
    } catch (ActivityAuthorizationException) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    } catch (Throwable $exception) {
        error_log('TulongGIS activity create failed: ' . $exception->getMessage());
        $formErrors['form'] = 'The activity could not be created. Please try again.';
    }
}

$pageTitle = 'Create activity';
$pageDescription = 'Create a community activity in TulongGIS.';
$activeNav = 'activities';
$topbarTitle = 'Create activity';
$topbarSubtitle = 'Draft a community activity. New records start as drafts.';
$pageStyles = ['assets/css/activities.css'];
$pageScripts = ['assets/js/activities.js'];
$dataModeLabel = 'Live records';

$formMode = 'create';
$activity = null;

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <div class="demo-strip" role="note">
                <i class="bi bi-info-square" aria-hidden="true"></i>
                <span><strong>Live records.</strong> Saved activities are stored in TulongGIS. New activities start as drafts and can be published from the activity page.</span>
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
                    <p class="page-copy">Complete the fields, review the live summary, and save the draft. The server validates the record before anything is stored.</p>
                </div>
                <span class="preview-badge"><i class="bi bi-database-check" aria-hidden="true"></i> Live record</span>
            </header>

            <?php require __DIR__ . '/../includes/activity-form.php'; ?>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
