<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';

/**
 * Isolated Resident Authentication Helpers.
 *
 * Uses $_SESSION['resident_account_id'] (never $_SESSION['auth_user_id']) so
 * resident sessions can never satisfy auth_user() or auth_require_staff().
 */
function resident_fetch_account(int $residentAccountId): ?array
{
    $stmt = db()->prepare(
        'SELECT resident_account_id, username, full_name, is_active, is_demo, last_login_at,
                verification_status, verified_at, verification_note
         FROM public.resident_accounts
         WHERE resident_account_id = :id'
    );
    $stmt->execute(['id' => $residentAccountId]);
    $row = $stmt->fetch();

    if (!is_array($row)) {
        return null;
    }

    return [
        'resident_account_id' => (int) $row['resident_account_id'],
        'username' => (string) $row['username'],
        'full_name' => (string) $row['full_name'],
        'role' => 'resident',
        'is_active' => auth_bool($row['is_active']),
        'is_demo' => auth_bool($row['is_demo']),
        'last_login_at' => $row['last_login_at'],
        'verification_status' => (string) ($row['verification_status'] ?? 'pending'),
        'verified_at' => $row['verified_at'] ?? null,
        'verification_note' => $row['verification_note'] ?? null,
    ];
}

function resident_is_verified(?array $account): bool
{
    return is_array($account) && (($account['verification_status'] ?? '') === 'verified');
}

function resident_clear_authentication(string $notice = ''): void
{
    auth_start_session();
    unset($_SESSION['resident_account_id'], $_SESSION['resident_last_activity']);
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    if ($notice !== '') {
        auth_flash('error', $notice);
    }

    resident_user(true);
}

function resident_user(bool $refresh = false): ?array
{
    static $cached = null;
    static $loaded = false;

    if ($refresh) {
        $cached = null;
        $loaded = false;
    }

    if ($loaded) {
        return $cached;
    }

    $loaded = true;
    auth_start_session();

    $residentId = isset($_SESSION['resident_account_id']) ? (int) $_SESSION['resident_account_id'] : 0;
    if ($residentId <= 0) {
        return null;
    }

    $timeout = (int) auth_config('idle_timeout');
    $lastActivity = (int) ($_SESSION['resident_last_activity'] ?? time());
    if ($lastActivity > 0 && (time() - $lastActivity) > $timeout) {
        resident_clear_authentication('Your resident session expired due to inactivity. Please sign in again.');
        return null;
    }

    try {
        $account = resident_fetch_account($residentId);
    } catch (Throwable $exception) {
        error_log('TulongGIS resident account lookup failed: ' . $exception->getMessage());
        return null;
    }

    if ($account === null || !$account['is_active'] || in_array($account['verification_status'], ['rejected', 'suspended'], true)) {
        resident_clear_authentication('Your resident session is no longer valid.');
        return null;
    }

    $_SESSION['resident_last_activity'] = time();
    $cached = $account;

    return $cached;
}

function resident_require_login(): array
{
    $account = resident_user();
    if ($account === null) {
        auth_redirect('login.php');
    }

    return $account;
}

function resident_login(string $username, string $password): array
{
    auth_start_session();

    $username = strtolower(trim($username));
    if ($username === '' || $password === '') {
        return ['ok' => false, 'message' => 'Enter both your username and password.'];
    }

    try {
        $stmt = db()->prepare(
            'SELECT resident_account_id, username, full_name, password_hash, is_active, is_demo, verification_status
             FROM public.resident_accounts
             WHERE lower(username) = :username'
        );
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
    } catch (Throwable $exception) {
        error_log('TulongGIS resident login lookup failed: ' . $exception->getMessage());
        return ['ok' => false, 'message' => 'Resident sign-in is temporarily unavailable.'];
    }

    if (!is_array($row) || !password_verify($password, (string) $row['password_hash'])) {
        return ['ok' => false, 'message' => 'The username or password is incorrect.'];
    }

    if (!auth_bool($row['is_active'])) {
        return ['ok' => false, 'message' => 'This resident account is inactive.'];
    }

    $verificationStatus = (string) ($row['verification_status'] ?? 'pending');
    if (in_array($verificationStatus, ['rejected', 'suspended'], true)) {
        return ['ok' => false, 'message' => 'This resident account cannot sign in. Please visit the Barangay Balele office for assistance.'];
    }

    $residentId = (int) $row['resident_account_id'];

    // Ensure staff session keys are cleared if switching to resident in the same browser.
    unset($_SESSION['auth_user_id'], $_SESSION['auth_last_activity'], $_SESSION['auth_started_at']);
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    $_SESSION['resident_account_id'] = $residentId;
    $_SESSION['resident_last_activity'] = time();

    try {
        $update = db()->prepare('CALL public.sp_record_resident_login(:id)');
        $update->execute(['id' => $residentId]);
    } catch (Throwable $exception) {
        error_log('TulongGIS resident login timestamp failed: ' . $exception->getMessage());
    }

    $account = resident_user(true);

    return ['ok' => true, 'resident' => $account];
}

function resident_logout(): void
{
    auth_start_session();
    unset($_SESSION['resident_account_id'], $_SESSION['resident_last_activity']);

    if (empty($_SESSION['auth_user_id'])) {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    } else {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
    }

    resident_user(true);
}

function resident_signup(
    string $fullName,
    string $contactNumber,
    string $username,
    string $password,
    string $confirmPassword,
    bool $privacyConsent = false
): array {
    auth_start_session();

    $errors = [];
    $fullName = trim($fullName);
    $contactNumber = trim($contactNumber);
    $digits = preg_replace('/[^0-9]/', '', $contactNumber) ?? '';
    $usernameClean = strtolower(trim($username));
    $minLen = max(8, (int) auth_config('password_min_length'));

    $strLen = static fn (string $v): int => function_exists('mb_strlen') ? mb_strlen($v) : strlen($v);

    if ($fullName === '') {
        $errors['full_name'] = 'Enter your full name.';
    } elseif ($strLen($fullName) > 120) {
        $errors['full_name'] = 'Full name must be 120 characters or fewer.';
    }

    if ($contactNumber === '' || strlen($digits) < 7) {
        $errors['contact_number'] = 'Enter a valid contact number (at least 7 digits).';
    } elseif ($strLen($contactNumber) > 30) {
        $errors['contact_number'] = 'Contact number must be 30 characters or fewer.';
    }

    if ($usernameClean === '' || preg_match('/^[a-z0-9._-]{3,40}$/', $usernameClean) !== 1) {
        $errors['username'] = 'Username must be 3 to 40 characters using letters, numbers, dots, underscores, or hyphens.';
    } elseif (in_array($usernameClean, ['admin', 'administrator', 'coordinator', 'staff', 'system', 'root'], true)) {
        $errors['username'] = 'That username is reserved. Choose another one.';
    }

    if (strlen($password) < $minLen) {
        $errors['password'] = 'Password must be at least ' . $minLen . ' characters.';
    }

    if ($confirmPassword === '' || !hash_equals($password, $confirmPassword)) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!$privacyConsent) {
        $errors['privacy_consent'] = 'Please confirm that you have read and agree to the Privacy Notice.';
    }

    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo = db();
    $startedTx = false;

    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedTx = true;
        }

        $stmt = $pdo->prepare(
            'CALL public.sp_register_resident_account(:full_name, :contact_number, :username, :password_hash, NULL, NULL)'
        );
        $stmt->execute([
            'full_name' => $fullName,
            'contact_number' => $contactNumber,
            'username' => $usernameClean,
            'password_hash' => $hash,
        ]);
        $row = $stmt->fetch();
        $newId = is_array($row) ? (int) ($row['p_resident_account_id'] ?? 0) : 0;
        if ($newId <= 0) {
            throw new RuntimeException('Resident account ID was not returned.');
        }

        $consentStmt = $pdo->prepare(
            'CALL public.sp_record_privacy_consent(:context, :version, :account_id, NULL)'
        );
        $consentStmt->bindValue(':context', 'resident_signup', PDO::PARAM_STR);
        $consentStmt->bindValue(':version', TULONGGIS_PRIVACY_NOTICE_VERSION, PDO::PARAM_STR);
        $consentStmt->bindValue(':account_id', $newId, PDO::PARAM_INT);
        $consentStmt->execute();

        if ($startedTx && $pdo->inTransaction()) {
            $pdo->commit();
        }
    } catch (Throwable $exception) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $raw = $exception->getMessage();
        if (str_contains($raw, 'username') || str_contains($raw, 'uq_resident_accounts_username_lower')) {
            return ['ok' => false, 'errors' => ['username' => 'That username is already taken.']];
        }
        if (str_contains($raw, 'contact') || str_contains($raw, 'uq_resident_accounts_normalized_contact')) {
            return ['ok' => false, 'errors' => ['contact_number' => 'An account with that contact number already exists.']];
        }
        error_log('TulongGIS resident signup failed: ' . $raw);
        return ['ok' => false, 'errors' => ['_form' => 'Could not create your account right now. Please try again.']];
    }

    unset($_SESSION['auth_user_id'], $_SESSION['auth_last_activity'], $_SESSION['auth_started_at']);
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    $_SESSION['resident_account_id'] = $newId;
    $_SESSION['resident_last_activity'] = time();

    $account = resident_user(true);

    return ['ok' => true, 'resident' => $account];
}
