<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'db.php';

if (!defined('TULONGGIS_PRIVACY_NOTICE_VERSION')) {
    define('TULONGGIS_PRIVACY_NOTICE_VERSION', '1.0');
}

function auth_config(?string $key = null): mixed
{
    static $config = null;

    if ($config === null) {
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'auth.php';
        $config = require $path;
    }

    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? null;
}

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $config = auth_config();
    $timeout = (int) $config['idle_timeout'];

    session_name((string) $config['session_name']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => (string) $config['cookie_path'],
        'domain' => '',
        'secure' => (bool) $config['cookie_secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', (string) max(1440, $timeout));

    session_start();
}

function auth_bool(mixed $value): bool
{
    return $value === true || $value === 1 || $value === '1' || $value === 't' || $value === 'true';
}

function auth_fetch_user(int $userId): ?array
{
    $statement = db()->prepare(
        'SELECT user_id, username, full_name, role, is_active, must_change_password, last_login_at, password_changed_at
         FROM staff_users
         WHERE user_id = :user_id'
    );
    $statement->execute(['user_id' => $userId]);
    $row = $statement->fetch();

    if (!is_array($row)) {
        return null;
    }

    return [
        'user_id' => (int) $row['user_id'],
        'username' => (string) $row['username'],
        'full_name' => (string) $row['full_name'],
        'role' => (string) $row['role'],
        'is_active' => auth_bool($row['is_active']),
        'must_change_password' => auth_bool($row['must_change_password']),
        'last_login_at' => $row['last_login_at'],
        'password_changed_at' => $row['password_changed_at'],
    ];
}

function auth_clear_authentication(string $notice = ''): void
{
    auth_start_session();

    unset($_SESSION['auth_user_id'], $_SESSION['auth_last_activity'], $_SESSION['auth_started_at']);
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    if ($notice !== '') {
        auth_flash('error', $notice);
    }

    auth_user(true);
}

function auth_user(bool $refresh = false): ?array
{
    static $cachedUser = null;
    static $loaded = false;

    if ($refresh) {
        $cachedUser = null;
        $loaded = false;
    }

    if ($loaded) {
        return $cachedUser;
    }

    $loaded = true;
    auth_start_session();

    $userId = isset($_SESSION['auth_user_id']) ? (int) $_SESSION['auth_user_id'] : 0;
    if ($userId <= 0) {
        return null;
    }

    $timeout = (int) auth_config('idle_timeout');
    $lastActivity = (int) ($_SESSION['auth_last_activity'] ?? time());

    if ($lastActivity > 0 && (time() - $lastActivity) > $timeout) {
        auth_clear_authentication('Your session expired after a period of inactivity. Please sign in again.');
        return null;
    }

    try {
        $user = auth_fetch_user($userId);
    } catch (Throwable $exception) {
        error_log('TulongGIS auth user lookup failed: ' . $exception->getMessage());
        return null;
    }

    if ($user === null || !$user['is_active']) {
        auth_clear_authentication('Your session is no longer valid. Please sign in again.');
        return null;
    }

    $_SESSION['auth_last_activity'] = time();
    $cachedUser = $user;

    return $cachedUser;
}

function auth_is_staff(): bool
{
    return auth_user() !== null;
}

function auth_is_admin(): bool
{
    $user = auth_user();

    return $user !== null && $user['role'] === 'administrator';
}

function auth_role_label(?string $role = null): string
{
    $role = $role ?? (auth_user()['role'] ?? '');

    return match ($role) {
        'administrator' => 'Administrator',
        'coordinator' => 'Coordinator',
        default => 'Staff',
    };
}

/**
 * Check a permission against an already-authenticated staff record.
 *
 * Kept separate from auth_can() so service-layer operations can use the same
 * authorization rules without starting or depending on an HTTP session.
 *
 * @param array<string, mixed> $user
 */
function auth_user_can(array $user, string $permission): bool
{
    if (empty($user['is_active'])) {
        return false;
    }

    $role = (string) ($user['role'] ?? '');

    return match ($permission) {
        'manage_activities', 'manage_registrations', 'manage_attendance', 'manage_documentation', 'view_reports', 'manage_residents' => in_array($role, ['administrator', 'coordinator'], true),
        'manage_staff', 'view_audit_log', 'manage_settings' => $role === 'administrator',
        default => false,
    };
}

function auth_can(string $permission): bool
{
    $user = auth_user();
    if ($user === null) {
        return false;
    }

    return auth_user_can($user, $permission);
}

function auth_view_user(?array $user = null): ?array
{
    $user = $user ?? auth_user();
    if ($user === null) {
        return null;
    }

    $parts = preg_split('/\s+/', trim($user['full_name'])) ?: [];
    $first = $parts[0] ?? $user['username'];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $initials .= function_exists('mb_substr') ? mb_substr($part, 0, 1) : substr($part, 0, 1);
        }
    }

    return [
        'user_id' => $user['user_id'],
        'username' => $user['username'],
        'first_name' => $first,
        'full_name' => $user['full_name'],
        'initials' => strtoupper($initials !== '' ? $initials : 'S'),
        'role' => auth_role_label($user['role']),
        'role_key' => $user['role'],
        'is_admin' => $user['role'] === 'administrator',
        'must_change_password' => $user['must_change_password'],
        'barangay' => (string) auth_config('barangay'),
    ];
}

function auth_csrf_token(): string
{
    auth_start_session();

    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function auth_csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}

function auth_verify_csrf(?string $token): bool
{
    auth_start_session();

    $stored = $_SESSION['csrf_token'] ?? null;

    return is_string($stored) && is_string($token) && $token !== '' && hash_equals($stored, $token);
}

function auth_flash(string $type, string $message): void
{
    auth_start_session();
    $_SESSION['auth_flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * @return array<int, array{type: string, message: string}>
 */
function auth_take_flashes(): array
{
    auth_start_session();

    $flashes = $_SESSION['auth_flashes'] ?? [];
    unset($_SESSION['auth_flashes']);

    return is_array($flashes) ? $flashes : [];
}

function auth_safe_next(?string $next): string
{
    if ($next === null || trim($next) === '') {
        return 'index.php';
    }

    $parts = parse_url(trim($next));
    if (!is_array($parts) || isset($parts['scheme']) || isset($parts['host'])) {
        return 'index.php';
    }

    $path = (string) ($parts['path'] ?? '');
    $page = basename($path);
    $allowed = (array) auth_config('allowed_next_pages');

    if (!in_array($page, $allowed, true)) {
        return 'index.php';
    }

    $query = isset($parts['query']) ? str_replace(["\r", "\n"], '', (string) $parts['query']) : '';

    return $page . ($query !== '' ? '?' . $query : '');
}

function auth_current_relative_url(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $parts = parse_url($uri);
    if (!is_array($parts)) {
        return 'index.php';
    }

    $page = basename((string) ($parts['path'] ?? ''));
    $query = isset($parts['query']) ? str_replace(["\r", "\n"], '', (string) $parts['query']) : '';

    return $page . ($query !== '' ? '?' . $query : '');
}

function auth_redirect(string $target): void
{
    header('Location: ' . $target);
    exit;
}

function auth_redirect_to_login(?string $next = null): void
{
    $next = auth_safe_next($next ?? auth_current_relative_url());
    $target = 'login.php';

    if ($next !== 'index.php') {
        $target .= '?next=' . urlencode($next);
    }

    auth_redirect($target);
}

function auth_require_login(?string $next = null): array
{
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    $user = auth_user();
    if ($user === null) {
        auth_redirect_to_login($next);
    }

    return $user;
}

/**
 * Server-side login rate limiter (IP + username, 5 failed attempts / 60s).
 */
function auth_throttle_path(string $key): string
{
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tulonggis_auth_throttle';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }

    return $dir . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
}

function auth_throttle_keys(string $username): array
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
    $normUser = strtolower(trim($username));

    return [
        'ip:' . $ip,
        'ip_user:' . $ip . '|' . $normUser,
    ];
}

function auth_throttle_is_limited(string $username): bool
{
    $now = time();
    foreach (auth_throttle_keys($username) as $key) {
        $path = auth_throttle_path($key);
        if (!is_file($path)) {
            continue;
        }
        $raw = @file_get_contents($path);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            continue;
        }
        $blockedUntil = (int) ($data['blocked_until'] ?? 0);
        if ($blockedUntil > $now) {
            return true;
        }
    }

    return false;
}

function auth_throttle_record(string $username, bool $success): void
{
    $now = time();
    $window = 60;
    $maxAttempts = 5;

    foreach (auth_throttle_keys($username) as $key) {
        $path = auth_throttle_path($key);
        if ($success) {
            @unlink($path);
            continue;
        }

        $fp = @fopen($path, 'c+');
        if ($fp === false) {
            continue;
        }
        if (flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            if (!is_array($data) || ($now - (int) ($data['window_start'] ?? 0)) > $window) {
                $data = ['count' => 0, 'window_start' => $now, 'blocked_until' => 0];
            }
            $data['count'] = (int) $data['count'] + 1;
            if ($data['count'] >= $maxAttempts) {
                $data['blocked_until'] = $now + $window;
            }
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($data));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }
}

function auth_require_staff(?string $next = null): array
{
    $user = auth_require_login($next);

    if ($user['must_change_password']) {
        auth_redirect('password-change.php');
    }

    return $user;
}

function auth_require_admin(?string $next = null): array
{
    $user = auth_require_staff($next);

    if ($user['role'] !== 'administrator') {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Forbidden';
        exit;
    }

    return $user;
}

/**
 * @return array{ok: bool, message: string, user?: array<string, mixed>}
 */
function auth_login(string $username, string $password): array
{
    auth_start_session();

    $username = trim($username);
    if ($username === '' || $password === '') {
        return ['ok' => false, 'message' => 'Enter your username and password.'];
    }

    try {
        $statement = db()->prepare(
            'SELECT user_id, username, full_name, password_hash, role, is_active, must_change_password
             FROM staff_users
             WHERE username = :username'
        );
        $statement->execute(['username' => $username]);
        $row = $statement->fetch();
    } catch (Throwable $exception) {
        error_log('TulongGIS login lookup failed: ' . $exception->getMessage());
        return ['ok' => false, 'message' => 'Sign in is temporarily unavailable. Please try again.'];
    }

    if (!is_array($row) || !password_verify($password, (string) $row['password_hash'])) {
        return ['ok' => false, 'message' => 'The username or password is incorrect.'];
    }

    if (!auth_bool($row['is_active'])) {
        return ['ok' => false, 'message' => 'This account is inactive. Contact an administrator.'];
    }

    unset($_SESSION['resident_account_id'], $_SESSION['resident_last_activity']);
    session_regenerate_id(true);
    $_SESSION['auth_user_id'] = (int) $row['user_id'];
    $_SESSION['auth_last_activity'] = time();
    $_SESSION['auth_started_at'] = time();
    unset($_SESSION['csrf_token']);

    try {
        $update = db()->prepare('CALL public.sp_record_staff_login(:user_id)');
        $update->execute(['user_id' => (int) $row['user_id']]);
    } catch (Throwable $exception) {
        error_log('TulongGIS login timestamp update failed: ' . $exception->getMessage());
    }

    auth_audit('login.success', (int) $row['user_id'], (string) $row['username'], [
        'role' => (string) $row['role'],
    ]);

    return [
        'ok' => true,
        'message' => 'Signed in.',
        'user' => auth_user(true),
    ];
}

function auth_logout(): void
{
    $user = auth_user();
    if ($user !== null) {
        auth_audit('logout', $user['user_id'], $user['username']);
    }

    auth_start_session();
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
}

/**
 * @return array{ok: bool, message: string}
 */
function auth_change_password(string $currentPassword, string $newPassword, string $confirmPassword): array
{
    $user = auth_user();
    if ($user === null) {
        return ['ok' => false, 'message' => 'Your session has expired. Please sign in again.'];
    }

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        return ['ok' => false, 'message' => 'Complete all password fields.'];
    }

    $minimum = (int) auth_config('password_min_length');
    $newLength = function_exists('mb_strlen') ? mb_strlen($newPassword) : strlen($newPassword);
    if ($newLength < $minimum) {
        return ['ok' => false, 'message' => 'The new password must be at least ' . $minimum . ' characters.'];
    }

    if ($newPassword !== $confirmPassword) {
        return ['ok' => false, 'message' => 'The new password and confirmation do not match.'];
    }

    try {
        $statement = db()->prepare('SELECT password_hash FROM staff_users WHERE user_id = :user_id');
        $statement->execute(['user_id' => $user['user_id']]);
        $currentHash = $statement->fetchColumn();
    } catch (Throwable $exception) {
        error_log('TulongGIS password lookup failed: ' . $exception->getMessage());
        return ['ok' => false, 'message' => 'The password could not be changed. Please try again.'];
    }

    if (!is_string($currentHash) || !password_verify($currentPassword, $currentHash)) {
        return ['ok' => false, 'message' => 'The current password is incorrect.'];
    }

    if (password_verify($newPassword, $currentHash)) {
        return ['ok' => false, 'message' => 'Choose a new password that is different from the current one.'];
    }

    try {
        $update = db()->prepare('CALL public.sp_change_staff_password(:user_id, :password_hash)');
        $update->execute([
            'user_id' => $user['user_id'],
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);
    } catch (Throwable $exception) {
        error_log('TulongGIS password update failed: ' . $exception->getMessage());
        return ['ok' => false, 'message' => 'The password could not be changed. Please try again.'];
    }

    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['auth_last_activity'] = time();
    auth_user(true);

    auth_audit('password.change', $user['user_id'], $user['username']);

    return ['ok' => true, 'message' => 'Your password has been changed.'];
}

function auth_password_policy_text(): string
{
    return 'Use at least ' . (int) auth_config('password_min_length') . ' characters.';
}

function auth_audit(string $action, ?int $actorUserId, string $actorUsername, array $details = []): void
{
    $actorUsername = trim($actorUsername);
    if ($actorUsername === '') {
        $actorUsername = 'unknown';
    }

    try {
        $statement = db()->prepare(
            'CALL public.sp_write_audit_log(:actor_user_id, :actor_username, :action, :entity_type, :entity_id, CAST(:details AS jsonb))'
        );
        $statement->bindValue(':actor_user_id', $actorUserId, $actorUserId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':actor_username', $actorUsername, PDO::PARAM_STR);
        $statement->bindValue(':action', $action, PDO::PARAM_STR);
        $statement->bindValue(':entity_type', 'staff_users', PDO::PARAM_STR);
        $statement->bindValue(':entity_id', $actorUserId, $actorUserId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':details', json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PDO::PARAM_STR);
        $statement->execute();
    } catch (Throwable $exception) {
        error_log('TulongGIS audit write failed: ' . $exception->getMessage());
    }
}
