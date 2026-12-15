<?php
declare(strict_types=1);

/**
 * TulongGIS DBA Phase 2: Read-only verification of the 1,000,000+ dataset.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';

$pdo = db();
$checks = [];
$check = static function (string $name, bool $ok, string $detail = '') use (&$checks): void {
    $checks[$name] = ['ok' => $ok, 'detail' => $detail];
};

$regCount = (int) $pdo->query('SELECT count(*) FROM registrations')->fetchColumn();
$resCount = (int) $pdo->query('SELECT count(*) FROM residents')->fetchColumn();
$actCount = (int) $pdo->query('SELECT count(*) FROM activities')->fetchColumn();
$histCount = (int) $pdo->query('SELECT count(*) FROM registration_status_history')->fetchColumn();

$check('registrations >= 1,000,000', $regCount >= 1000000, (string) $regCount);
$check('residents >= 25,000', $resCount >= 25000, (string) $resCount);
$check('activities >= 2,000 and <= 9,999', $actCount >= 2000 && $actCount <= 9999, (string) $actCount);
$check('registration_status_history >= 1,000,000', $histCount >= 1000000, (string) $histCount);

$dupActive = (int) $pdo->query(
    "SELECT count(*) FROM (
        SELECT activity_id, resident_id
        FROM registrations
        WHERE status IN ('pending', 'approved')
        GROUP BY activity_id, resident_id
        HAVING count(*) > 1
    ) d"
)->fetchColumn();
$check('zero duplicate active registrations', $dupActive === 0, (string) $dupActive);

$overCap = (int) $pdo->query(
    "SELECT count(*) FROM (
        SELECT r.activity_id, r.participation_role, count(*) AS approved_cnt,
               CASE WHEN r.participation_role = 'attendee' THEN a.attendee_capacity ELSE a.volunteer_capacity END AS cap
        FROM registrations r
        JOIN activities a ON a.activity_id = r.activity_id
        WHERE r.status = 'approved'
        GROUP BY r.activity_id, r.participation_role, a.attendee_capacity, a.volunteer_capacity
        HAVING (CASE WHEN r.participation_role = 'attendee' THEN a.attendee_capacity ELSE a.volunteer_capacity END) IS NOT NULL
           AND count(*) > (CASE WHEN r.participation_role = 'attendee' THEN a.attendee_capacity ELSE a.volunteer_capacity END)
    ) o"
)->fetchColumn();
$check('zero capacity overruns', $overCap === 0, (string) $overCap);

$badRefs = (int) $pdo->query(
    "SELECT count(*) FROM registrations WHERE reference !~ '^REG-[0-9]{4}-[0-9]{7}$'"
)->fetchColumn();
$check('all registration references match REG-YYYY-NNNNNNN', $badRefs === 0, (string) $badRefs);

$e2ePreserved = (int) $pdo->query(
    "SELECT count(*) FROM activities WHERE reference = 'ACT-2026-0001'"
)->fetchColumn();
$check('existing E2E activity ACT-2026-0001 preserved', $e2ePreserved === 1, (string) $e2ePreserved);

$statusDist = $pdo->query(
    'SELECT status, count(*) AS cnt FROM registrations GROUP BY status ORDER BY status'
)->fetchAll();

$appDirectInsert = (bool) $pdo->query(
    "SELECT has_table_privilege('tulonggis_app', 'public.registrations', 'INSERT')"
)->fetchColumn();
$check('tulonggis_app still lacks direct INSERT on registrations', $appDirectInsert === false);

$failed = 0;
foreach ($checks as $name => $info) {
    echo ($info['ok'] ? 'PASS ' : 'FAIL ') . $name . ($info['detail'] !== '' ? " ({$info['detail']})" : '') . PHP_EOL;
    if (!$info['ok']) {
        $failed++;
    }
}

echo PHP_EOL . 'Status distribution:' . PHP_EOL;
foreach ($statusDist as $row) {
    echo '  ' . $row['status'] . ': ' . $row['cnt'] . PHP_EOL;
}
echo 'Database size: ' . $pdo->query("SELECT pg_size_pretty(pg_database_size('tulonggis'))")->fetchColumn() . PHP_EOL;
exit($failed === 0 ? 0 : 1);
