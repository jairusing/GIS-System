<?php
declare(strict_types=1);

/**
 * TulongGIS — Interactive CLI script to create/update the single demo resident account (userpogi).
 * Prompts securely in the local terminal; never stores plaintext passwords.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require __DIR__ . '/../includes/db.php';

$username = 'userpogi';
$fullName = 'Demo Resident (userpogi)';

echo "Creating/updating demo resident account: {$username}\n";
echo "Enter password (min 8 chars): ";
if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
    // Use PowerShell Read-Host -AsSecureString so keystrokes are masked in Windows terminal
    $psCmd = 'powershell -NoProfile -Command "$p = Read-Host -AsSecureString; [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($p))"';
    $password = rtrim((string) shell_exec($psCmd), "\r\n");
    echo PHP_EOL;
} else {
    $password = rtrim((string) fgets(STDIN), "\r\n");
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Error: Password must be at least 8 characters.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$password = null;

$stmt = db()->prepare('CALL public.sp_create_demo_resident_account(:username, :full_name, :password_hash)');
$stmt->execute([
    'username' => $username,
    'full_name' => $fullName,
    'password_hash' => $hash,
]);

echo "Demo resident account '{$username}' saved with secure password hash.\n";
