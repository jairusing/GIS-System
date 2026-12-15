<?php
declare(strict_types=1);

/**
 * TulongGIS Stage 5 + DBA stored-procedure & least-privilege verification.
 * Runs inside one transaction and rolls back all test fixtures.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'activity-service.php';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'registration-service.php';

$pdo = db();
$checks = [];
$check = static function (string $name, bool $ok) use (&$checks): void {
    $checks[$name] = $ok;
};

$pdo->beginTransaction();

try {
    $staffRow = $pdo->query("SELECT user_id, username, role, is_active FROM staff_users WHERE is_active = TRUE ORDER BY user_id LIMIT 1")->fetch();
    if (!is_array($staffRow)) {
        throw new RuntimeException('No active staff user found for verification.');
    }
    $actor = [
        'user_id' => (int) $staffRow['user_id'],
        'username' => (string) $staffRow['username'],
        'role' => (string) $staffRow['role'],
        'is_active' => true,
    ];

    // 1. Direct CUD denial checks (least privilege)
    $deniedQueries = [
        'direct insert activities denied' => "INSERT INTO activities (title) VALUES ('x')",
        'direct update staff_users denied' => "UPDATE staff_users SET role = 'coordinator' WHERE user_id = " . $actor['user_id'],
        'direct insert registrations denied' => "INSERT INTO registrations (activity_id, resident_id, participation_role) VALUES (1, 1, 'attendee')",
        'direct insert residents denied' => "INSERT INTO residents (full_name, contact_number, normalized_contact) VALUES ('x', '09171234567', '09171234567')",
        'direct insert audit_logs denied' => "INSERT INTO audit_logs (actor_username, action, entity_type) VALUES ('x', 'x', 'x')",
        'direct read reg counter denied' => "SELECT count(*) FROM registration_reference_counters",
    ];
    foreach ($deniedQueries as $label => $sql) {
        $denied = false;
        try {
            $pdo->exec('SAVEPOINT priv_check');
            $pdo->exec($sql);
            $pdo->exec('RELEASE SAVEPOINT priv_check');
        } catch (PDOException $e) {
            $pdo->exec('ROLLBACK TO SAVEPOINT priv_check');
            $pdo->exec('RELEASE SAVEPOINT priv_check');
            $denied = $e->getCode() === '42501';
        }
        $check($label, $denied);
    }

    // 2. Auth procedures
    $pdo->prepare('CALL public.sp_record_staff_login(:id)')->execute(['id' => $actor['user_id']]);
    $check('sp_record_staff_login executes', true);

    // 3. Activity procedures + capacity=1 published activity
    $activityService = new ActivityService($pdo);
    $created = $activityService->createActivity([
        'title' => 'Stage 5 Verification Activity',
        'description' => 'Verification activity for capacity and registration.',
        'category_id' => '1',
        'organizing_office_id' => '1',
        'location' => 'Barangay Hall',
        'participation_type' => 'attendees',
        'attendee_capacity' => '1',
        'volunteer_capacity' => '',
        'registration_deadline' => '2028-12-31',
        'requires_identity_document' => false,
        'creator_name' => 'Verify Team',
        'sessions' => [['starts_at' => '2029-01-10 09:00', 'ends_at' => '2029-01-10 11:00']],
    ], $actor);
    $activityId = (int) $created['activity_id'];
    $published = $activityService->changeStatus($activityId, 'published', 'Open', $actor);
    $check('activity created & published via procedures', $published['status'] === 'published' && $published['is_registration_open'] === true);

    // 4. Public registration + history trigger
    $regService = new RegistrationService($pdo);
    $reg1 = $regService->submitRegistration($activityId, [
        'full_name' => 'Juan Dela Cruz',
        'contact_number' => '0917 111 2222',
        'purok_address' => 'Purok 2',
        'age' => '25',
        'participation_role' => 'attendee',
    ]);
    $check('public registration returns REG reference', preg_match('/^REG-\d{4}-\d{7}$/', (string) $reg1['reference']) === 1 && $reg1['status'] === 'pending');

    $histCount = (int) $pdo->query("SELECT count(*) FROM registration_status_history WHERE registration_id = " . (int) $reg1['registration_id'])->fetchColumn();
    $check('registration history trigger wrote initial row', $histCount === 1);

    // 5. Duplicate prevention
    $dupBlocked = false;
    try {
        $pdo->exec('SAVEPOINT dup_check');
        $regService->submitRegistration($activityId, [
            'full_name' => 'Juan Dela Cruz',
            'contact_number' => '09171112222',
            'participation_role' => 'attendee',
        ]);
        $pdo->exec('RELEASE SAVEPOINT dup_check');
    } catch (RegistrationConflictException) {
        $pdo->exec('ROLLBACK TO SAVEPOINT dup_check');
        $pdo->exec('RELEASE SAVEPOINT dup_check');
        $dupBlocked = true;
    }
    $check('duplicate active registration blocked', $dupBlocked);

    // 6. Second pending registration + approval capacity enforcement
    $reg2 = $regService->submitRegistration($activityId, [
        'full_name' => 'Maria Santos',
        'contact_number' => '0918 333 4444',
        'participation_role' => 'attendee',
    ]);
    $regService->decideRegistration((int) $reg1['registration_id'], 'approved', 'Verified', $actor);
    $lookup1 = $regService->lookupByReference((string) $reg1['reference']);
    $check('registration approved & lookup updated', $lookup1 !== null && $lookup1['status'] === 'approved');

    $refreshedActivity = $activityService->getActivity($activityId);
    $check('activity counts reflect approved registration & closed state', (int) $refreshedActivity['attendees_registered'] === 1 && $refreshedActivity['is_registration_open'] === false);

    $capBlocked = false;
    try {
        $pdo->exec('SAVEPOINT cap_check');
        $regService->decideRegistration((int) $reg2['registration_id'], 'approved', 'Over cap', $actor);
        $pdo->exec('RELEASE SAVEPOINT cap_check');
    } catch (RegistrationConflictException) {
        $pdo->exec('ROLLBACK TO SAVEPOINT cap_check');
        $pdo->exec('RELEASE SAVEPOINT cap_check');
        $capBlocked = true;
    }
    $check('capacity limit blocks over-approval', $capBlocked);

    $regService->decideRegistration((int) $reg2['registration_id'], 'rejected', 'Capacity full', $actor);
    $lookup2 = $regService->lookupByReference((string) $reg2['reference']);
    $check('rejection recorded with note', $lookup2 !== null && $lookup2['status'] === 'rejected' && $lookup2['decision_note'] === 'Capacity full');

    // 7. Walk-in authorization
    $walkInGuestBlocked = false;
    try {
        $regService->submitRegistration($activityId, [
            'full_name' => 'Walk In Guest',
            'contact_number' => '09195556666',
            'participation_role' => 'attendee',
            'is_walk_in' => true,
        ], null);
    } catch (RegistrationAuthorizationException) {
        $walkInGuestBlocked = true;
    }
    $check('guest walk-in rejected', $walkInGuestBlocked);

    // 8. Attendance procedure + approved-only trigger
    $pdo->prepare('CALL public.sp_record_attendance(:id, :status, :uid, :uname)')->execute([
        'id' => (int) $reg1['registration_id'],
        'status' => 'present',
        'uid' => $actor['user_id'],
        'uname' => $actor['username'],
    ]);
    $check('sp_record_attendance succeeds for approved registration', true);

    $attBlocked = false;
    try {
        $pdo->exec('SAVEPOINT att_check');
        $pdo->prepare('CALL public.sp_record_attendance(:id, :status, :uid, :uname)')->execute([
            'id' => (int) $reg2['registration_id'],
            'status' => 'present',
            'uid' => $actor['user_id'],
            'uname' => $actor['username'],
        ]);
        $pdo->exec('RELEASE SAVEPOINT att_check');
    } catch (PDOException) {
        $pdo->exec('ROLLBACK TO SAVEPOINT att_check');
        $pdo->exec('RELEASE SAVEPOINT att_check');
        $attBlocked = true;
    }
    $check('attendance trigger blocks rejected registration', $attBlocked);

    // 9. Dashboard summary & list functions
    $summary = $regService->dashboardSummary();
    $listed = $regService->listRegistrations($activityId, null, 'Maria');
    $check('fn_dashboard_summary & fn_list_registrations return live rows', (int) ($summary['approved_registrations'] ?? 0) >= 1 && count($listed) === 1);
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
