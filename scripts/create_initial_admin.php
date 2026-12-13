<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from the command line.\n");
    exit(1);
}

$root = dirname(__DIR__);
$databaseConfig = require $root . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';
$authConfig = require $root . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'auth.php';

$options = getopt('', ['username:', 'full-name:', 'help', 'password-stdin']);

if (isset($options['help'])) {
    fwrite(STDOUT, "Usage: php scripts/create_initial_admin.php --username=admin --full-name=\"Full Name\"\n");
    fwrite(STDOUT, "Set TULONGGIS_DB_ADMIN_USER and TULONGGIS_DB_ADMIN_PASSWORD for the bootstrap connection.\n");
    fwrite(STDOUT, "Set TULONGGIS_INITIAL_ADMIN_PASSWORD, or use --password-stdin, for the temporary password.\n");
    exit(0);
}

$username = isset($options['username']) ? trim((string) $options['username']) : '';
$fullName = isset($options['full-name']) ? trim((string) $options['full-name']) : '';

if ($username === '') {
    fwrite(STDOUT, 'Username: ');
    $username = trim((string) fgets(STDIN));
}

if ($fullName === '') {
    fwrite(STDOUT, 'Full name: ');
    $fullName = trim((string) fgets(STDIN));
}

$password = getenv('TULONGGIS_INITIAL_ADMIN_PASSWORD');
$password = is_string($password) ? $password : '';

if (in_array('--password-stdin', $argv, true)) {
    $password = rtrim((string) fgets(STDIN), "\r\n");
}

if ($password === '') {
    fwrite(STDOUT, 'Temporary password (input is visible): ');
    $password = rtrim((string) fgets(STDIN), "\r\n");
}

if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) {
    fwrite(STDERR, "Username must be 3-60 characters and use only letters, numbers, dots, underscores, or hyphens.\n");
    exit(1);
}

$nameLength = function_exists('mb_strlen') ? mb_strlen($fullName) : strlen($fullName);
if ($fullName === '' || $nameLength > 120) {
    fwrite(STDERR, "Full name is required and must be 120 characters or fewer.\n");
    exit(1);
}

$passwordLength = function_exists('mb_strlen') ? mb_strlen($password) : strlen($password);
if ($passwordLength < (int) $authConfig['password_min_length']) {
    fwrite(STDERR, "Temporary password must be at least " . (int) $authConfig['password_min_length'] . " characters.\n");
    exit(1);
}

$adminUser = getenv('TULONGGIS_DB_ADMIN_USER');
$adminUser = is_string($adminUser) && trim($adminUser) !== '' ? trim($adminUser) : 'postgres';
$adminPassword = getenv('TULONGGIS_DB_ADMIN_PASSWORD');
$adminPassword = is_string($adminPassword) ? $adminPassword : '';

if ($adminPassword === '') {
    fwrite(STDOUT, "PostgreSQL admin password for {$adminUser} (input is visible): ");
    $adminPassword = rtrim((string) fgets(STDIN), "\r\n");
}

try {
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;connect_timeout=%d',
        (string) ($databaseConfig['host'] ?? '127.0.0.1'),
        (string) ($databaseConfig['port'] ?? '5432'),
        (string) ($databaseConfig['database'] ?? 'tulonggis'),
        (int) ($databaseConfig['connect_timeout'] ?? 5)
    );

    $pdo = new PDO(
        $dsn,
        $adminUser,
        $adminPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec("SET TIME ZONE 'Asia/Manila'");

    $existing = (int) $pdo->query('SELECT count(*) FROM staff_users')->fetchColumn();
    if ($existing > 0) {
        fwrite(STDERR, "Staff accounts already exist. This script only creates the initial administrator.\n");
        exit(1);
    }

    $pdo->beginTransaction();

    $insert = $pdo->prepare(
        'INSERT INTO staff_users (username, full_name, password_hash, role, is_active, must_change_password)
         VALUES (:username, :full_name, :password_hash, :role, TRUE, TRUE)
         RETURNING user_id'
    );
    $insert->execute([
        'username' => $username,
        'full_name' => $fullName,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'administrator',
    ]);
    $userId = (int) $insert->fetchColumn();

    $audit = $pdo->prepare(
        'INSERT INTO audit_logs (actor_user_id, actor_username, action, entity_type, entity_id, details)
         VALUES (NULL, :actor_username, :action, :entity_type, :entity_id, CAST(:details AS jsonb))'
    );
    $audit->execute([
        'actor_username' => 'bootstrap',
        'action' => 'staff.bootstrap_initial_admin',
        'entity_type' => 'staff_users',
        'entity_id' => $userId,
        'details' => json_encode(['username' => $username, 'role' => 'administrator'], JSON_UNESCAPED_SLASHES),
    ]);

    $pdo->commit();

    fwrite(STDOUT, "Initial administrator created: {$username} (user_id {$userId}).\n");
    fwrite(STDOUT, "The account must change its password at first sign-in.\n");
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, 'Initial administrator creation failed: ' . $exception->getMessage() . "\n");
    exit(1);
}
