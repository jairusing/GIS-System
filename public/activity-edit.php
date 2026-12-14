<?php
declare(strict_types=1);

/**
 * TulongGIS — Edit activity.
 * Updates through the Stage 3 ActivityService with CSRF and actor authorization.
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
$activityId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!is_int($activityId) || $activityId <= 0) {
    $activity = null;
} else {
    $activity = $service->getActivity($activityId);
}

if ($activity === null) {
    http_response_code(404);
    $pageTitle = 'Activity not found';
    $topbarTitle = 'Edit activity';
    $topbarSubtitle = 'The requested activity record could not be found.';
    $activeNav = 'activities';
    $pageStyles = ['assets/css/activities.css'];
    $dataModeLabel = 'Live records';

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
                    <p>The record may not exist, or the link may be incomplete.</p>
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

$status = (string) $activity['status'];
if (in_array($status, ['cancelled', 'completed'], true)) {
    auth_flash('error', 'Activities that are cancelled or completed cannot be edited.');
    auth_redirect('activity-details.php?id=' . (int) $activity['activity_id']);
}

$categoryOptions = $service->categories();
$officeOptions = $service->offices();
$selectedCategoryId = (int) $activity['category_id'];
$selectedOfficeId = (int) $activity['organizing_office_id'];

if (!in_array($selectedCategoryId, array_column($categoryOptions, 'category_id'), true)) {
    foreach ($service->categories(false) as $category) {
        if ((int) $category['category_id'] === $selectedCategoryId) {
            $categoryOptions[] = $category;
            break;
        }
    }
}

if (!in_array($selectedOfficeId, array_column($officeOptions, 'office_id'), true)) {
    foreach ($service->offices(false) as $office) {
        if ((int) $office['office_id'] === $selectedOfficeId) {
            $officeOptions[] = $office;
            break;
        }
    }
}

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
        $updated = $service->updateActivity(
            (int) $activity['activity_id'],
            activity_input_from_post($_POST, $sessionRows),
            $authUser
        );
        auth_flash('success', 'Activity ' . $updated['reference'] . ' updated.');
        auth_redirect('activity-details.php?id=' . (int) $updated['activity_id']);
    } catch (ActivityValidationException $exception) {
        $formErrors = $exception->errors();
    } catch (ActivityConflictException $exception) {
        auth_flash('error', $exception->getMessage());
        auth_redirect('activity-details.php?id=' . (int) $activity['activity_id']);
    } catch (ActivityAuthorizationException) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    } catch (Throwable $exception) {
        error_log('TulongGIS activity update failed: ' . $exception->getMessage());
        $formErrors['form'] = 'The activity could not be updated. Please try again.';
    }
}

$activity = activity_view($activity);
$pageTitle = 'Edit activity';
$pageDescription = 'Edit a community activity in TulongGIS.';
$activeNav = 'activities';
$topbarTitle = 'Edit activity';
$topbarSubtitle = 'Update the activity record. Changes are validated on the server before saving.';
$pageStyles = ['assets/css/activities.css'];
$pageScripts = ['assets/js/activities.js'];
$dataModeLabel = 'Live records';

$formMode = 'edit';

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <div class="demo-strip" role="note">
                <i class="bi bi-info-square" aria-hidden="true"></i>
                <span><strong>Live records.</strong> Saving changes updates the activity and its history in TulongGIS.</span>
            </div>

            <nav class="breadcrumb-line" aria-label="Breadcrumb">
                <a href="activities.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Activities</a>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <a href="activity-details.php?id=<?= (int) $activity['activity_id'] ?>"><?= e((string) $activity['reference']) ?></a>
                <span class="breadcrumb-sep" aria-hidden="true">/</span>
                <span aria-current="page">Edit</span>
            </nav>

            <header class="page-intro page-intro--form">
                <div class="page-intro-copy">
                    <p class="eyebrow">Edit record</p>
                    <h2 class="page-title"><?= e((string) $activity['title']) ?></h2>
                    <p class="page-copy">Update the fields, review the live summary, and save. The server validates the record before anything is changed.</p>
                </div>
                <span class="preview-badge"><i class="bi bi-database-check" aria-hidden="true"></i> Live record</span>
            </header>

            <?php require __DIR__ . '/../includes/activity-form.php'; ?>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
