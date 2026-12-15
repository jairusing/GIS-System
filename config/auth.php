<?php
declare(strict_types=1);

$idleTimeout = getenv('TULONGGIS_IDLE_TIMEOUT');
$idleTimeout = is_string($idleTimeout) && ctype_digit($idleTimeout) ? (int) $idleTimeout : 1800;

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';

return [
    'session_name' => 'TULONGGIS_SESSID',
    'idle_timeout' => max(1, $idleTimeout),
    'password_min_length' => 12,
    'cookie_path' => '/',
    'cookie_secure' => $isHttps,
    'barangay' => 'Barangay Balele',
    'allowed_next_pages' => [
        'index.php',
        'activities.php',
        'activity-details.php',
        'activity-create.php',
        'activity-edit.php',
        'registrations.php',
        'attendance.php',
        'reports.php',
        'residents.php',
        'audit-logs.php',
        'password-change.php',
    ],
];
