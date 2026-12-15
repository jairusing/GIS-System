<?php
declare(strict_types=1);

/**
 * TulongGIS DBA Phase 2: EXPLAIN (ANALYZE, BUFFERS) benchmark for core queries.
 * Read-only: executes EXPLAIN (ANALYZE, BUFFERS) on SELECT queries as tulonggis_app.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'db.php';

$pdo = db();

$sampleRef = (string) ($pdo->query(
    "SELECT reference FROM registrations ORDER BY registration_id DESC LIMIT 1"
)->fetchColumn() ?: 'REG-2026-0000500');

$sampleActivityId = (int) ($pdo->query(
    "SELECT activity_id FROM activities WHERE creator_name = '[DBA-SYNTHETIC]' ORDER BY activity_id DESC LIMIT 1"
)->fetchColumn() ?: 1);

$sampleResidentId = (int) ($pdo->query(
    "SELECT resident_id FROM residents ORDER BY resident_id DESC LIMIT 1"
)->fetchColumn() ?: 1);

$queries = [
    'Q1_lookup_by_reference' => "
        SELECT r.registration_id, r.reference, r.status, res.full_name, a.title
        FROM registrations r
        JOIN residents res ON res.resident_id = r.resident_id
        JOIN activities a ON a.activity_id = r.activity_id
        WHERE upper(btrim(r.reference)) = upper(btrim('{$sampleRef}'))
    ",
    'Q2_coordinator_pending_queue_top50' => "
        SELECT r.registration_id, r.reference, r.status, res.full_name, a.title, r.created_at
        FROM registrations r
        JOIN residents res ON res.resident_id = r.resident_id
        JOIN activities a ON a.activity_id = r.activity_id
        WHERE r.status = 'pending'
        ORDER BY r.created_at DESC, r.registration_id DESC
        LIMIT 50
    ",
    'Q3_coordinator_search_ilike' => "
        SELECT r.registration_id, r.reference, res.full_name, res.contact_number, a.title
        FROM registrations r
        JOIN residents res ON res.resident_id = r.resident_id
        JOIN activities a ON a.activity_id = r.activity_id
        WHERE r.reference ILIKE '%050000%'
           OR res.full_name ILIKE '%Resident 05000%'
           OR res.contact_number ILIKE '%09990005000%'
        ORDER BY r.created_at DESC
        LIMIT 50
    ",
    'Q4_activity_registration_counts_single' => "
        SELECT * FROM public.fn_activity_registration_counts({$sampleActivityId})
    ",
    'Q5_resident_registration_history' => "
        SELECT r.registration_id, r.reference, r.status, r.participation_role, a.title, r.created_at
        FROM registrations r
        JOIN activities a ON a.activity_id = r.activity_id
        WHERE r.resident_id = {$sampleResidentId}
        ORDER BY r.created_at DESC
    ",
];

foreach ($queries as $name => $sql) {
    echo "=== {$name} ===" . PHP_EOL;
    $planLines = $pdo->query("EXPLAIN (ANALYZE, BUFFERS) " . $sql)->fetchAll(PDO::FETCH_COLUMN);
    foreach ($planLines as $line) {
        echo $line . PHP_EOL;
    }
    echo PHP_EOL;
}
