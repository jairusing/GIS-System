<?php
declare(strict_types=1);

/**
 * Stage 4 verification: activity UI service wiring and rendered views.
 * Runs inside one transaction and rolls back all fixtures.
 */

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';

$pdo = db();
$checks = [];
$check = static function (string $name, bool $ok) use (&$checks): void {
    $checks[$name] = $ok;
};

$pdo->beginTransaction();

try {
    $pdo->exec('UPDATE staff_users SET must_change_password = FALSE WHERE user_id = 1');

    $insert = $pdo->prepare(
        "INSERT INTO activities (
            title, description, category_id, organizing_office_id, location,
            participation_type, attendee_capacity, volunteer_capacity,
            registration_deadline, requires_identity_document, creator_name,
            poster_required, status, created_by_user_id, updated_by_user_id
         ) VALUES (
            'Stage 4 Render Fixture', 'Fixture description for render testing.',
            1, 1, 'Purok 1', 'both', 50, 20, '2027-02-01', TRUE,
            'Fixture Team', FALSE, 'published', 1, 1
         ) RETURNING activity_id, reference"
    );
    $insert->execute();
    $fixture = $insert->fetch();
    $fixtureId = (int) $fixture['activity_id'];

    $pdo->prepare(
        "INSERT INTO activity_sessions (activity_id, starts_at, ends_at)
         VALUES (:activity_id, '2027-02-02 08:00:00+08', '2027-02-02 12:00:00+08')"
    )->execute(['activity_id' => $fixtureId]);
    $pdo->prepare(
        "INSERT INTO activity_status_history (activity_id, from_status, to_status, note, changed_by_user_id)
         VALUES (:activity_id, NULL, 'published', NULL, 1)"
    )->execute(['activity_id' => $fixtureId]);

    session_name('TULONGGIS_SESSID');
    session_start();
    $_SESSION['auth_user_id'] = 1;
    $_SESSION['auth_last_activity'] = time();
    $_SESSION['auth_started_at'] = time();

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = 'activity-details.php?id=' . $fixtureId;
    $_GET['id'] = (string) $fixtureId;

    ob_start();
    require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'activity-details.php';
    $details = (string) ob_get_clean();

    $check('details title renders', str_contains($details, 'Stage 4 Render Fixture'));
    $check('details reference renders', str_contains($details, (string) $fixture['reference']));
    $check('details edit link renders', str_contains($details, 'Edit activity'));
    $check('details session renders', str_contains($details, 'Session 1'));
    $check('details status actions render', str_contains($details, 'Postpone activity') && str_contains($details, 'Cancel activity'));
    $check('details has no PHP errors', !preg_match('/Fatal error|Warning|Notice|Deprecated/', $details));

    $formMode = 'edit';
    $formErrors = [];
    $formValues = null;
    $categoryOptions = $service->categories();
    $officeOptions = $service->offices();

    ob_start();
    require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'activity-form.php';
    $form = (string) ob_get_clean();

    $check('form has CSRF token', str_contains($form, 'name="csrf_token"'));
    $check('form category options render', str_contains($form, 'value="1"') && str_contains($form, 'Environment'));
    $check('form session inputs render', str_contains($form, 'name="session_date[]"') && str_contains($form, 'name="session_start[]"'));
    $check('form activity values render', str_contains($form, 'value="Stage 4 Render Fixture"') && str_contains($form, 'value="2027-02-02"'));
    $check('form has no PHP errors', !preg_match('/Fatal error|Warning|Notice|Deprecated/', $form));

    $actor = ['user_id' => 1, 'username' => 'admin', 'role' => 'administrator', 'is_active' => true];
    $input = [
        'title' => 'Stage 4 Service Fixture',
        'description' => 'Service fixture description.',
        'category_id' => '2',
        'organizing_office_id' => '2',
        'location' => 'Health Center',
        'participation_type' => 'attendees',
        'attendee_capacity' => '25',
        'volunteer_capacity' => '',
        'registration_deadline' => '2027-03-01',
        'requires_identity_document' => false,
        'creator_name' => 'Service Team',
        'sessions' => [['starts_at' => '2027-03-02 09:00', 'ends_at' => '2027-03-02 11:00']],
    ];

    $created = $service->createActivity($input, $actor);
    $check('create returns draft and reference', $created['status'] === 'draft' && preg_match('/^ACT-\d{4}-\d{4}$/', $created['reference']) === 1);

    $guestDrafts = $service->listActivities(true, 'Stage 4 Service Fixture');
    $check('guest list hides drafts', $guestDrafts === []);

    $published = $service->changeStatus((int) $created['activity_id'], 'published', 'Open for guests', $actor);
    $check('publish updates status and note', $published['status'] === 'published' && $published['latest_status_note'] === 'Open for guests');

    $guestPublished = $service->listActivities(true, 'Stage 4 Service Fixture');
    $check('guest list shows published', count($guestPublished) === 1);

    $input['title'] = 'Stage 4 Service Fixture Updated';
    $updated = $service->updateActivity((int) $created['activity_id'], $input, $actor);
    $check('update saves changes', $updated['title'] === 'Stage 4 Service Fixture Updated');

    $completed = $service->changeStatus((int) $created['activity_id'], 'completed', 'Done', $actor);
    $check('complete closes activity', $completed['status'] === 'completed');

    $guestCompleted = $service->listActivities(true, 'Stage 4 Service Fixture Updated');
    $check('guest list hides completed', $guestCompleted === []);

    try {
        $service->changeStatus((int) $created['activity_id'], 'published', null, $actor);
        $check('terminal status change blocked', false);
    } catch (ActivityConflictException) {
        $check('terminal status change blocked', true);
    }

    try {
        $service->updateActivity((int) $created['activity_id'], $input, $actor);
        $check('terminal edit blocked', false);
    } catch (ActivityConflictException) {
        $check('terminal edit blocked', true);
    }

    try {
        $service->createActivity($input, ['user_id' => 1, 'username' => 'viewer', 'role' => 'viewer', 'is_active' => true]);
        $check('unauthorized actor blocked', false);
    } catch (ActivityAuthorizationException) {
        $check('unauthorized actor blocked', true);
    }

    try {
        $service->createActivity(['title' => ''], $actor);
        $check('validation errors returned', false);
    } catch (ActivityValidationException $exception) {
        $errors = $exception->errors();
        $check('validation errors returned', isset($errors['title'], $errors['sessions']));
    }
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

$failed = array_keys(array_filter($checks, static fn (bool $ok): bool => !$ok));

foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}

echo 'Checks: ' . count($checks) . ', failed: ' . count($failed) . PHP_EOL;
exit($failed === [] ? 0 : 1);
