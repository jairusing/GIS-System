<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';

$failures = [];

function check(bool $condition, string $label, array &$failures): void
{
    if ($condition) {
        fwrite(STDOUT, "[ok] {$label}\n");
        return;
    }

    $failures[] = $label;
    fwrite(STDOUT, "[FAIL] {$label}\n");
}

try {
    $pdo = db();
} catch (Throwable $exception) {
    fwrite(STDERR, "Database connection failed: {$exception->getMessage()}\n");
    exit(1);
}

$row = $pdo->query(
    "SELECT current_database() AS database, current_user AS username, current_setting('TimeZone') AS timezone"
)->fetch();

check($row['database'] === 'tulonggis', 'connected to tulonggis', $failures);
check($row['username'] === 'tulonggis_app', 'connected as tulonggis_app', $failures);
check($row['timezone'] === 'Asia/Manila', 'session timezone is Asia/Manila', $failures);

$expectedTables = [
    'staff_users',
    'activity_categories',
    'organizing_offices',
    'activity_reference_counters',
    'activities',
    'activity_sessions',
    'activity_status_history',
    'audit_logs',
    'activity_posters',
];

$statement = $pdo->query(
    "SELECT c.relname AS table_name
     FROM pg_class c
     JOIN pg_namespace n ON n.oid = c.relnamespace
     WHERE n.nspname = 'public' AND c.relkind = 'r'"
);
$actualTables = array_column($statement->fetchAll(), 'table_name');
sort($actualTables);
$expectedTablesSorted = $expectedTables;
sort($expectedTablesSorted);
check($actualTables === $expectedTablesSorted, 'expected Stage 1 tables exist', $failures);

$categoryCount = (int) $pdo->query('SELECT count(*) FROM activity_categories')->fetchColumn();
$officeCount = (int) $pdo->query('SELECT count(*) FROM organizing_offices')->fetchColumn();
check($categoryCount === 4, 'four provisional activity categories seeded', $failures);
check($officeCount === 6, 'six provisional organizing offices seeded', $failures);

$activityCount = (int) $pdo->query('SELECT count(*) FROM activities')->fetchColumn();
$staffCount = (int) $pdo->query('SELECT count(*) FROM staff_users')->fetchColumn();
check($activityCount === 0, 'verification did not leave activities behind', $failures);
check($staffCount === 0, 'verification did not leave staff accounts behind', $failures);

$expectedTriggers = [
    'trg_staff_users_set_updated_at',
    'trg_activity_categories_set_updated_at',
    'trg_organizing_offices_set_updated_at',
    'trg_00_activity_terminal_guard',
    'trg_01_activity_reference_immutable',
    'trg_02_activity_status_transition',
    'trg_03_activity_lookup_validation',
    'trg_04_activity_set_updated_at',
    'trg_05_activity_assign_reference',
    'trg_10_activity_initial_history_check',
    'trg_11_activity_requires_session',
    'trg_00_session_terminal_guard',
    'trg_01_session_set_updated_at',
    'trg_10_session_requires_session',
    'trg_00_poster_terminal_guard',
    'trg_01_poster_set_updated_at',
    'trg_00_activity_status_history_append_only',
    'trg_00_audit_logs_append_only',
];

$statement = $pdo->query(
    "SELECT tgname FROM pg_trigger WHERE NOT tgisinternal ORDER BY tgname"
);
$actualTriggers = array_column($statement->fetchAll(), 'tgname');
sort($actualTriggers);
$expectedTriggersSorted = $expectedTriggers;
sort($expectedTriggersSorted);
check($actualTriggers === $expectedTriggersSorted, 'expected Stage 1 triggers exist', $failures);

$statement = $pdo->query(
    "SELECT indexname FROM pg_indexes WHERE schemaname = 'public' AND indexname = 'uq_activity_status_history_initial'"
);
check((bool) $statement->fetch(), 'exactly-one initial history index exists', $failures);

$statement = $pdo->query(
    "SELECT confdeltype FROM pg_constraint WHERE conname = 'fk_audit_logs_actor'"
);
check((string) $statement->fetchColumn() === 'r', 'audit actor delete rule is RESTRICT', $failures);

$statement = $pdo->query(
    "SELECT proname, prosecdef, proconfig::text
     FROM pg_proc
     WHERE pronamespace = 'public'::regnamespace
       AND proname IN ('fn_next_activity_reference', 'fn_assign_activity_reference')"
);
$functions = [];
foreach ($statement->fetchAll() as $function) {
    $functions[$function['proname']] = $function;
}
foreach (['fn_next_activity_reference', 'fn_assign_activity_reference'] as $functionName) {
    $function = $functions[$functionName] ?? null;
    check($function !== null, "{$functionName} exists", $failures);
    if ($function !== null) {
        check($function['prosecdef'] === true, "{$functionName} is SECURITY DEFINER", $failures);
        check(
            str_contains($function['proconfig'] ?? '', 'search_path=pg_catalog'),
            "{$functionName} fixes search_path",
            $failures
        );
    }
}

$privilegeQuery = "
    SELECT
        has_table_privilege(current_user, 'public.staff_users', 'SELECT') AS staff_select,
        has_table_privilege(current_user, 'public.staff_users', 'UPDATE') AS staff_update_all,
        has_column_privilege(current_user, 'public.staff_users', 'last_login_at', 'UPDATE') AS staff_update_last_login,
        has_column_privilege(current_user, 'public.staff_users', 'role', 'UPDATE') AS staff_update_role,
        has_column_privilege(current_user, 'public.staff_users', 'is_active', 'UPDATE') AS staff_update_is_active,
        has_table_privilege(current_user, 'public.activities', 'INSERT') AS activity_insert,
        has_table_privilege(current_user, 'public.activities', 'UPDATE') AS activity_update,
        has_table_privilege(current_user, 'public.activities', 'DELETE') AS activity_delete,
        has_table_privilege(current_user, 'public.activity_reference_counters', 'SELECT') AS counter_select,
        has_table_privilege(current_user, 'public.activity_reference_counters', 'INSERT') AS counter_insert,
        has_table_privilege(current_user, 'public.activity_status_history', 'UPDATE') AS history_update,
        has_table_privilege(current_user, 'public.activity_status_history', 'DELETE') AS history_delete,
        has_table_privilege(current_user, 'public.audit_logs', 'UPDATE') AS audit_update,
        has_table_privilege(current_user, 'public.audit_logs', 'DELETE') AS audit_delete,
        has_schema_privilege(current_user, 'public', 'USAGE') AS schema_usage,
        has_schema_privilege(current_user, 'public', 'CREATE') AS schema_create,
        has_function_privilege(current_user, 'public.fn_next_activity_reference(integer)', 'EXECUTE') AS reference_execute
";
$privileges = $pdo->query($privilegeQuery)->fetch();

check($privileges['staff_select'] === true, 'app can read staff users', $failures);
check($privileges['staff_update_all'] === false, 'app has no table-wide staff UPDATE', $failures);
check($privileges['staff_update_last_login'] === true, 'app can update last_login_at', $failures);
check($privileges['staff_update_role'] === false, 'app cannot update staff role', $failures);
check($privileges['staff_update_is_active'] === false, 'app cannot update staff is_active', $failures);
check($privileges['activity_insert'] === true, 'app can insert activities', $failures);
check($privileges['activity_update'] === true, 'app can update activities', $failures);
check($privileges['activity_delete'] === false, 'app cannot delete activities', $failures);
check($privileges['counter_select'] === false, 'app cannot read the reference counter', $failures);
check($privileges['counter_insert'] === false, 'app cannot write the reference counter', $failures);
check($privileges['history_update'] === false, 'app cannot update status history', $failures);
check($privileges['history_delete'] === false, 'app cannot delete status history', $failures);
check($privileges['audit_update'] === false, 'app cannot update audit logs', $failures);
check($privileges['audit_delete'] === false, 'app cannot delete audit logs', $failures);
check($privileges['schema_usage'] === true, 'app has public schema usage', $failures);
check($privileges['schema_create'] === false, 'app cannot create schema objects', $failures);
check($privileges['reference_execute'] === false, 'app cannot call the reference helper directly', $failures);

if ($failures !== []) {
    fwrite(STDERR, "\nStage 1 verification failed: " . count($failures) . " check(s).\n");
    exit(1);
}

fwrite(STDOUT, "\nStage 1 verification passed.\n");
