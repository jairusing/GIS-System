<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'activity-service.php';

$failures = [];
$checks = 0;

function stage3_check(bool $condition, string $label): void
{
    global $failures, $checks;
    $checks++;

    if ($condition) {
        fwrite(STDOUT, "[ok] {$label}\n");
        return;
    }

    $failures[] = $label;
    fwrite(STDOUT, "[FAIL] {$label}\n");
}

function stage3_skip(string $label): void
{
    fwrite(STDOUT, "[skip] {$label}\n");
}

function stage3_value(PDO $pdo, string $sql, array $parameters = []): mixed
{
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchColumn();
}

function stage3_flush(PDO $pdo): void
{
    $pdo->exec('SET CONSTRAINTS ALL IMMEDIATE');
    $pdo->exec('SET CONSTRAINTS ALL DEFERRED');
}

function stage3_admin_pdo(): ?PDO
{
    $password = getenv('TULONGGIS_DB_ADMIN_PASSWORD');
    if (!is_string($password) || $password === '') {
        return null;
    }

    $config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
    $username = getenv('TULONGGIS_DB_ADMIN_USER');
    $username = is_string($username) && trim($username) !== '' ? trim($username) : 'postgres';

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;connect_timeout=%d',
        (string) $config['host'],
        (string) $config['port'],
        (string) $config['database'],
        (int) ($config['connect_timeout'] ?? 5)
    );

    $admin = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $admin->exec("SET TIME ZONE 'Asia/Manila'");

    return $admin;
}

function stage3_base_input(int $categoryId, int $officeId, array $overrides = []): array
{
    return array_replace([
        'title' => 'Stage 3 Activity',
        'description' => 'Stage 3 verification activity.',
        'category_id' => $categoryId,
        'organizing_office_id' => $officeId,
        'location' => 'Barangay Hall',
        'participation_type' => 'attendees',
        'attendee_capacity' => 25,
        'volunteer_capacity' => null,
        'registration_deadline' => '2027-02-01',
        'requires_identity_document' => false,
        'creator_name' => null,
        'poster_required' => false,
        'status' => 'draft',
        'sessions' => [
            [
                'starts_at' => '2027-02-10 08:00',
                'ends_at' => '2027-02-10 12:00',
            ],
        ],
    ], $overrides);
}

function stage3_expect_validation(
    callable $operation,
    string $field,
    string $label
): void {
    try {
        $operation();
        stage3_check(false, $label . ' is rejected');
    } catch (ActivityValidationException $exception) {
        $errors = $exception->errors();
        stage3_check(isset($errors[$field]), $label . ' reports the ' . $field . ' field');
    } catch (Throwable $exception) {
        stage3_check(false, $label . ' raises ActivityValidationException; got ' . $exception::class);
    }
}

function stage3_expect_conflict(callable $operation, string $label): void
{
    try {
        $operation();
        stage3_check(false, $label . ' is rejected');
    } catch (ActivityConflictException) {
        stage3_check(true, $label . ' is rejected');
    } catch (Throwable $exception) {
        stage3_check(false, $label . ' raises ActivityConflictException; got ' . $exception::class);
    }
}

$pdo = null;
$adminPdo = null;
$inactiveCategoryId = null;
$inactiveOfficeId = null;
$fixtureSuffix = bin2hex(random_bytes(4));

try {
    $pdo = db();
    $service = new ActivityService($pdo);

    $actorStatement = $pdo->query(
        "SELECT user_id, username, role, is_active
         FROM staff_users
         WHERE role = 'administrator' AND is_active
         ORDER BY user_id
         LIMIT 1"
    );
    $actor = $actorStatement->fetch();

    if (!is_array($actor)) {
        throw new RuntimeException('An active Administrator account is required for verification.');
    }

    $actor['user_id'] = (int) $actor['user_id'];
    $actor['is_active'] = in_array($actor['is_active'], [true, 1, '1', 't', 'true'], true);

    $categories = $service->categories();
    $offices = $service->offices();

    stage3_check(count($categories) >= 4, 'active category lookups are available');
    stage3_check(count($offices) >= 6, 'active organizing-office lookups are available');
    stage3_check(
        array_reduce($categories, static fn (bool $ok, array $row): bool => $ok && $row['is_active'], true),
        'category lookups report active state correctly'
    );
    stage3_check(
        array_reduce($offices, static fn (bool $ok, array $row): bool => $ok && $row['is_active'], true),
        'office lookups report active state correctly'
    );

    $categoryId = (int) $categories[0]['category_id'];
    $secondCategoryId = (int) ($categories[1]['category_id'] ?? $categoryId);
    $officeId = (int) $offices[0]['office_id'];
    $secondOfficeId = (int) ($offices[1]['office_id'] ?? $officeId);

    try {
        $service->createActivity(
            stage3_base_input($categoryId, $officeId),
            ['user_id' => $actor['user_id'], 'username' => 'guest', 'role' => 'guest', 'is_active' => true]
        );
        stage3_check(false, 'guest actors cannot manage activities');
    } catch (ActivityAuthorizationException) {
        stage3_check(true, 'guest actors cannot manage activities');
    }

    try {
        $service->createActivity(
            stage3_base_input($categoryId, $officeId),
            ['user_id' => $actor['user_id'], 'username' => $actor['username'], 'role' => 'administrator', 'is_active' => false]
        );
        stage3_check(false, 'inactive actors cannot manage activities');
    } catch (ActivityAuthorizationException) {
        stage3_check(true, 'inactive actors cannot manage activities');
    }

    $adminPdo = stage3_admin_pdo();
    if ($adminPdo instanceof PDO) {
        $categoryStatement = $adminPdo->prepare(
            'INSERT INTO activity_categories (name, is_active)
             VALUES (:name, FALSE)
             RETURNING category_id'
        );
        $categoryStatement->execute(['name' => '__stage3_inactive_category_' . $fixtureSuffix]);
        $inactiveCategoryId = (int) $categoryStatement->fetchColumn();

        $officeStatement = $adminPdo->prepare(
            'INSERT INTO organizing_offices (name, is_active)
             VALUES (:name, FALSE)
             RETURNING office_id'
        );
        $officeStatement->execute(['name' => '__stage3_inactive_office_' . $fixtureSuffix]);
        $inactiveOfficeId = (int) $officeStatement->fetchColumn();
    }

    $pdo->beginTransaction();

    $draftTitle = 'Stage 3 Draft ' . $fixtureSuffix;
    $draft = $service->createActivity(
        stage3_base_input($categoryId, $officeId, ['title' => $draftTitle]),
        $actor
    );
    stage3_flush($pdo);

    stage3_check($draft['status'] === 'draft', 'activity creation defaults to draft');
    stage3_check(
        preg_match('/^ACT-\d{4}-\d{4}$/', (string) $draft['reference']) === 1,
        'database-generated activity reference has the ACT-YYYY-NNNN format'
    );
    stage3_check(
        str_starts_with((string) $draft['reference'], 'ACT-' . (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y') . '-'),
        'activity reference uses the current Asia/Manila year'
    );
    stage3_check(count($draft['sessions']) === 1, 'draft creation stores one session');

    $initialHistory = $pdo->prepare(
        'SELECT from_status, to_status
         FROM activity_status_history
         WHERE activity_id = :activity_id AND from_status IS NULL'
    );
    $initialHistory->execute(['activity_id' => $draft['activity_id']]);
    $initialRows = $initialHistory->fetchAll();
    stage3_check(count($initialRows) === 1, 'draft creation stores exactly one initial history row');
    stage3_check(
        count($initialRows) === 1
        && $initialRows[0]['from_status'] === null
        && $initialRows[0]['to_status'] === 'draft',
        'draft initial history matches the activity status'
    );
    stage3_check(
        (int) stage3_value(
            $pdo,
            "SELECT count(*) FROM audit_logs
             WHERE entity_type = 'activity' AND entity_id = :activity_id AND action = 'activity.created'",
            ['activity_id' => $draft['activity_id']]
        ) === 1,
        'draft creation writes one activity.created audit record'
    );

    $published = $service->createActivity(
        stage3_base_input($categoryId, $officeId, [
            'title' => 'Stage 3 Published ' . $fixtureSuffix,
            'status' => 'published',
        ]),
        $actor
    );
    stage3_flush($pdo);

    stage3_check($published['status'] === 'published', 'direct publishing during creation is supported');
    $publishedHistory = $pdo->prepare(
        'SELECT count(*) FROM activity_status_history
         WHERE activity_id = :activity_id AND from_status IS NULL AND to_status = :status'
    );
    $publishedHistory->execute(['activity_id' => $published['activity_id'], 'status' => 'published']);
    stage3_check((int) $publishedHistory->fetchColumn() === 1, 'direct publish initial history is published');
    stage3_check($draft['reference'] !== $published['reference'], 'activity references are unique');

    $multi = $service->createActivity(
        stage3_base_input($categoryId, $officeId, [
            'title' => 'Stage 3 Multi-day ' . $fixtureSuffix,
            'participation_type' => 'both',
            'attendee_capacity' => 40,
            'volunteer_capacity' => 20,
            'sessions' => [
                ['starts_at' => '2027-03-01 08:00', 'ends_at' => '2027-03-01 12:00'],
                ['starts_at' => '2027-03-02 09:00', 'ends_at' => '2027-03-02 11:00'],
            ],
        ]),
        $actor
    );
    stage3_flush($pdo);

    stage3_check(count($multi['sessions']) === 2, 'multi-day creation stores multiple sessions');
    stage3_check(
        str_starts_with((string) $multi['sessions'][0]['starts_at'], '2027-03-01')
        && str_starts_with((string) $multi['sessions'][1]['starts_at'], '2027-03-02'),
        'multi-day sessions are stored in chronological order'
    );

    $draftSessionIds = array_column($draft['sessions'], 'session_id');
    $edited = $service->updateActivity(
        (int) $draft['activity_id'],
        stage3_base_input($secondCategoryId, $secondOfficeId, [
            'title' => 'Stage 3 Edited ' . $fixtureSuffix,
            'description' => 'Edited Stage 3 verification activity.',
            'location' => 'Barangay Covered Court',
            'participation_type' => 'both',
            'attendee_capacity' => 30,
            'volunteer_capacity' => 15,
            'registration_deadline' => '2027-02-02',
            'requires_identity_document' => true,
            'creator_name' => 'Stage 3 Verifier',
            'sessions' => [
                ['starts_at' => '2027-02-11 08:00', 'ends_at' => '2027-02-11 11:00'],
                ['starts_at' => '2027-02-12 09:00', 'ends_at' => '2027-02-12 12:00'],
            ],
        ]),
        $actor
    );
    stage3_flush($pdo);

    stage3_check($edited['title'] === 'Stage 3 Edited ' . $fixtureSuffix, 'activity editing updates scalar fields');
    stage3_check($edited['participation_type'] === 'both', 'activity editing updates participation type');
    stage3_check((int) $edited['attendee_capacity'] === 30, 'activity editing updates attendee capacity');
    stage3_check((int) $edited['volunteer_capacity'] === 15, 'activity editing updates volunteer capacity');
    stage3_check(count($edited['sessions']) === 2, 'activity editing synchronizes sessions');
    stage3_check(
        array_intersect($draftSessionIds, array_column($edited['sessions'], 'session_id')) === [],
        'session synchronization replaces the previous session rows'
    );
    stage3_check(
        (bool) stage3_value(
            $pdo,
            "SELECT count(*) FROM audit_logs
             WHERE entity_type = 'activity' AND entity_id = :activity_id
               AND action = 'activity.updated'
               AND jsonb_exists(details->'changed_fields', 'title')
               AND details->>'sessions_changed' = 'true'",
            ['activity_id' => $draft['activity_id']]
        ),
        'activity editing writes changed fields and session changes to audit'
    );

    $synced = $service->updateActivity(
        (int) $multi['activity_id'],
        stage3_base_input($categoryId, $officeId, [
            'title' => 'Stage 3 Multi-day ' . $fixtureSuffix,
            'participation_type' => 'both',
            'attendee_capacity' => 40,
            'volunteer_capacity' => 20,
            'sessions' => [
                ['starts_at' => '2027-03-03 08:00', 'ends_at' => '2027-03-03 12:00'],
            ],
        ]),
        $actor
    );
    stage3_flush($pdo);

    stage3_check(count($synced['sessions']) === 1, 'editing a multi-day activity to one session synchronizes rows');
    stage3_check(
        str_starts_with((string) $synced['sessions'][0]['starts_at'], '2027-03-03'),
        'single remaining session has the updated start date'
    );

    $invalidCases = [
        ['label' => 'attendees with volunteer capacity', 'overrides' => ['participation_type' => 'attendees', 'attendee_capacity' => 10, 'volunteer_capacity' => 5], 'field' => 'volunteer_capacity'],
        ['label' => 'volunteers with attendee capacity', 'overrides' => ['participation_type' => 'volunteers', 'attendee_capacity' => 5, 'volunteer_capacity' => 10], 'field' => 'attendee_capacity'],
        ['label' => 'both without volunteer capacity', 'overrides' => ['participation_type' => 'both', 'attendee_capacity' => 10, 'volunteer_capacity' => null], 'field' => 'volunteer_capacity'],
        ['label' => 'zero attendee capacity', 'overrides' => ['participation_type' => 'attendees', 'attendee_capacity' => 0, 'volunteer_capacity' => null], 'field' => 'attendee_capacity'],
        ['label' => 'no sessions', 'overrides' => ['sessions' => []], 'field' => 'sessions'],
        ['label' => 'session ending before it starts', 'overrides' => ['sessions' => [['starts_at' => '2027-02-10 12:00', 'ends_at' => '2027-02-10 08:00']]], 'field' => 'sessions'],
    ];

    foreach ($invalidCases as $case) {
        stage3_expect_validation(
            static fn () => $service->createActivity(
                stage3_base_input($categoryId, $officeId, $case['overrides']),
                $actor
            ),
            $case['field'],
            $case['label']
        );
    }

    if ($inactiveCategoryId !== null && $inactiveOfficeId !== null) {
        stage3_expect_validation(
            static fn () => $service->createActivity(
                stage3_base_input($inactiveCategoryId, $officeId),
                $actor
            ),
            'category_id',
            'inactive category on creation'
        );

        stage3_expect_validation(
            static fn () => $service->createActivity(
                stage3_base_input($categoryId, $inactiveOfficeId),
                $actor
            ),
            'organizing_office_id',
            'inactive office on creation'
        );

        stage3_expect_validation(
            static fn () => $service->updateActivity(
                (int) $draft['activity_id'],
                stage3_base_input($inactiveCategoryId, $officeId, [
                    'title' => 'Stage 3 Edited ' . $fixtureSuffix,
                    'participation_type' => 'both',
                    'attendee_capacity' => 30,
                    'volunteer_capacity' => 15,
                    'registration_deadline' => '2027-02-02',
                    'requires_identity_document' => true,
                    'creator_name' => 'Stage 3 Verifier',
                    'sessions' => [
                        ['starts_at' => '2027-02-11 08:00', 'ends_at' => '2027-02-11 11:00'],
                    ],
                ]),
                $actor
            ),
            'category_id',
            'inactive category on editing'
        );

        stage3_expect_validation(
            static fn () => $service->updateActivity(
                (int) $draft['activity_id'],
                stage3_base_input($categoryId, $inactiveOfficeId, [
                    'title' => 'Stage 3 Edited ' . $fixtureSuffix,
                    'participation_type' => 'both',
                    'attendee_capacity' => 30,
                    'volunteer_capacity' => 15,
                    'registration_deadline' => '2027-02-02',
                    'requires_identity_document' => true,
                    'creator_name' => 'Stage 3 Verifier',
                    'sessions' => [
                        ['starts_at' => '2027-02-11 08:00', 'ends_at' => '2027-02-11 11:00'],
                    ],
                ]),
                $actor
            ),
            'organizing_office_id',
            'inactive office on editing'
        );
    } else {
        stage3_skip('inactive lookup checks require TULONGGIS_DB_ADMIN_USER and TULONGGIS_DB_ADMIN_PASSWORD');
    }

    $historyCountBefore = (int) stage3_value(
        $pdo,
        'SELECT count(*) FROM activity_status_history WHERE activity_id = :activity_id',
        ['activity_id' => $draft['activity_id']]
    );
    stage3_expect_conflict(
        static fn () => $service->changeStatus((int) $draft['activity_id'], 'completed', null, $actor),
        'draft-to-completed transition'
    );
    $historyCountAfter = (int) stage3_value(
        $pdo,
        'SELECT count(*) FROM activity_status_history WHERE activity_id = :activity_id',
        ['activity_id' => $draft['activity_id']]
    );
    stage3_check($historyCountBefore === $historyCountAfter, 'invalid transition writes no history row');

    stage3_expect_conflict(
        static fn () => $service->changeStatus((int) $published['activity_id'], 'draft', null, $actor),
        'published-to-draft transition'
    );

    $publishedDraft = $service->changeStatus(
        (int) $draft['activity_id'],
        'published',
        'Published during Stage 3 verification.',
        $actor
    );
    stage3_flush($pdo);
    stage3_check($publishedDraft['status'] === 'published', 'draft-to-published transition succeeds');

    $postponed = $service->changeStatus(
        (int) $draft['activity_id'],
        'postponed',
        'Postponed during Stage 3 verification.',
        $actor
    );
    stage3_flush($pdo);
    stage3_check($postponed['status'] === 'postponed', 'published-to-postponed transition succeeds');

    $republished = $service->changeStatus(
        (int) $draft['activity_id'],
        'published',
        null,
        $actor
    );
    stage3_flush($pdo);
    stage3_check($republished['status'] === 'published', 'postponed-to-published transition succeeds');

    $completed = $service->changeStatus(
        (int) $draft['activity_id'],
        'completed',
        null,
        $actor
    );
    stage3_flush($pdo);
    stage3_check($completed['status'] === 'completed', 'published-to-completed transition succeeds');

    $transitionRows = $pdo->prepare(
        'SELECT from_status, to_status, note
         FROM activity_status_history
         WHERE activity_id = :activity_id AND from_status IS NOT NULL
         ORDER BY history_id'
    );
    $transitionRows->execute(['activity_id' => $draft['activity_id']]);
    $transitions = $transitionRows->fetchAll();
    stage3_check(count($transitions) === 4, 'each valid status transition writes one history row');
    stage3_check(
        $transitions[0]['from_status'] === 'draft'
        && $transitions[0]['to_status'] === 'published'
        && $transitions[0]['note'] === 'Published during Stage 3 verification.',
        'transition history records from/to status and note'
    );
    stage3_check(
        (int) stage3_value(
            $pdo,
            "SELECT count(*) FROM audit_logs
             WHERE entity_type = 'activity' AND entity_id = :activity_id
               AND action = 'activity.status_changed'",
            ['activity_id' => $draft['activity_id']]
        ) === 4,
        'each status transition writes an audit record'
    );

    stage3_expect_conflict(
        static fn () => $service->updateActivity(
            (int) $draft['activity_id'],
            stage3_base_input($categoryId, $officeId),
            $actor
        ),
        'editing a completed activity'
    );
    stage3_expect_conflict(
        static fn () => $service->changeStatus((int) $draft['activity_id'], 'cancelled', null, $actor),
        'changing status of a completed activity'
    );

    $cancelled = $service->createActivity(
        stage3_base_input($categoryId, $officeId, ['title' => 'Stage 3 Cancelled ' . $fixtureSuffix]),
        $actor
    );
    stage3_flush($pdo);
    $cancelled = $service->changeStatus(
        (int) $cancelled['activity_id'],
        'cancelled',
        'Cancelled during Stage 3 verification.',
        $actor
    );
    stage3_flush($pdo);
    stage3_check($cancelled['status'] === 'cancelled', 'draft-to-cancelled transition succeeds');
    stage3_expect_conflict(
        static fn () => $service->updateActivity(
            (int) $cancelled['activity_id'],
            stage3_base_input($categoryId, $officeId),
            $actor
        ),
        'editing a cancelled activity'
    );

    $auditCreated = (int) stage3_value(
        $pdo,
        "SELECT count(*) FROM audit_logs WHERE entity_type = 'activity' AND action = 'activity.created'"
    );
    $auditUpdated = (int) stage3_value(
        $pdo,
        "SELECT count(*) FROM audit_logs WHERE entity_type = 'activity' AND action = 'activity.updated'"
    );
    $auditStatus = (int) stage3_value(
        $pdo,
        "SELECT count(*) FROM audit_logs WHERE entity_type = 'activity' AND action = 'activity.status_changed'"
    );
    stage3_check($auditCreated >= 4, 'activity creation audit records exist');
    stage3_check($auditUpdated >= 2, 'activity update audit records exist');
    stage3_check($auditStatus >= 5, 'status transition audit records exist');

    $rollbackTitle = 'Stage 3 Rollback Probe ' . $fixtureSuffix;
    $auditBeforeRollback = (int) stage3_value(
        $pdo,
        "SELECT count(*) FROM audit_logs WHERE entity_type = 'activity' AND action = 'activity.created'"
    );

    try {
        $service->createActivity(
            stage3_base_input($categoryId, $officeId, [
                'title' => $rollbackTitle,
                'sessions' => [
                    ['starts_at' => '2027-04-01 08:00', 'ends_at' => '2027-04-01 10:00'],
                    ['starts_at' => '2027-04-01 08:00', 'ends_at' => '2027-04-01 11:00'],
                ],
            ]),
            $actor
        );
        stage3_check(false, 'duplicate session starts fail the database operation');
    } catch (Throwable $exception) {
        stage3_check($exception instanceof PDOException, 'duplicate session starts fail with a database exception');
    }

    stage3_check(
        (int) stage3_value(
            $pdo,
            'SELECT count(*) FROM activities WHERE title = :title',
            ['title' => $rollbackTitle]
        ) === 0,
        'failed creation rolls back the activity row'
    );
    stage3_check(
        (int) stage3_value(
            $pdo,
            "SELECT count(*) FROM audit_logs WHERE entity_type = 'activity' AND action = 'activity.created'"
        ) === $auditBeforeRollback,
        'failed creation rolls back the audit record'
    );

    $privileges = $pdo->query(
        "SELECT
            current_user AS role_name,
            has_table_privilege(current_user, 'public.activities', 'INSERT') AS activity_insert,
            has_table_privilege(current_user, 'public.activities', 'UPDATE') AS activity_update,
            has_table_privilege(current_user, 'public.activities', 'DELETE') AS activity_delete,
            has_table_privilege(current_user, 'public.activity_sessions', 'INSERT') AS session_insert,
            has_table_privilege(current_user, 'public.activity_sessions', 'DELETE') AS session_delete,
            has_table_privilege(current_user, 'public.activity_status_history', 'INSERT') AS history_insert,
            has_table_privilege(current_user, 'public.activity_status_history', 'UPDATE') AS history_update,
            has_table_privilege(current_user, 'public.audit_logs', 'INSERT') AS audit_insert,
            has_table_privilege(current_user, 'public.audit_logs', 'UPDATE') AS audit_update,
            has_table_privilege(current_user, 'public.audit_logs', 'DELETE') AS audit_delete,
            has_table_privilege(current_user, 'public.activity_reference_counters', 'SELECT') AS counter_select,
            has_column_privilege(current_user, 'public.staff_users', 'role', 'UPDATE') AS staff_role_update,
            has_function_privilege(current_user, 'public.fn_next_activity_reference(integer)', 'EXECUTE') AS reference_execute
         FROM (SELECT 1) AS probe"
    )->fetch();

    stage3_check($privileges['role_name'] === 'tulonggis_app', 'verification runs as tulonggis_app');
    stage3_check($privileges['activity_insert'] === true, 'app can insert activities');
    stage3_check($privileges['activity_update'] === true, 'app can update activities');
    stage3_check($privileges['activity_delete'] === false, 'app cannot delete activities');
    stage3_check($privileges['session_insert'] === true, 'app can insert activity sessions');
    stage3_check($privileges['session_delete'] === true, 'app can synchronize activity sessions');
    stage3_check($privileges['history_insert'] === true, 'app can insert status history');
    stage3_check($privileges['history_update'] === false, 'app cannot update status history');
    stage3_check($privileges['audit_insert'] === true, 'app can insert audit logs');
    stage3_check($privileges['audit_update'] === false, 'app cannot update audit logs');
    stage3_check($privileges['audit_delete'] === false, 'app cannot delete audit logs');
    stage3_check($privileges['counter_select'] === false, 'app cannot read the reference counter');
    stage3_check($privileges['staff_role_update'] === false, 'app cannot update staff roles');
    stage3_check($privileges['reference_execute'] === false, 'app cannot call the reference helper directly');

    $pdo->rollBack();
    fwrite(STDOUT, "\nStage 3 verification data rolled back.\n");
} catch (Throwable $exception) {
    $failures[] = 'unexpected verification failure';
    fwrite(STDERR, "\nUnexpected verification failure: {$exception->getMessage()}\n");
} finally {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($adminPdo instanceof PDO) {
        if ($inactiveCategoryId !== null) {
            $statement = $adminPdo->prepare('DELETE FROM activity_categories WHERE category_id = :id');
            $statement->execute(['id' => $inactiveCategoryId]);
        }

        if ($inactiveOfficeId !== null) {
            $statement = $adminPdo->prepare('DELETE FROM organizing_offices WHERE office_id = :id');
            $statement->execute(['id' => $inactiveOfficeId]);
        }
    }
}

if ($failures !== []) {
    fwrite(STDERR, "\nStage 3 verification failed: " . count($failures) . " of {$checks} check(s).\n");
    exit(1);
}

fwrite(STDOUT, "\nStage 3 verification passed: {$checks} checks.\n");
