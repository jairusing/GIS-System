<?php
declare(strict_types=1);

require __DIR__ . '/../includes/resident-auth.php';

auth_start_session();

$next = auth_safe_next(isset($_POST['next']) ? (string) $_POST['next'] : (isset($_GET['next']) ? (string) $_GET['next'] : null));
$currentUser = auth_user();

if ($currentUser !== null) {
    if ($currentUser['must_change_password']) {
        auth_redirect('password-change.php');
    }

    auth_redirect($next);
}

if (resident_user() !== null) {
    auth_redirect('my-registrations.php');
}

$errors = [];
$notices = [];
$username = '';

if (isset($_GET['logged_out'])) {
    $notices[] = 'You have been signed out.';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!auth_verify_csrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
        $errors[] = 'Your sign-in form expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $errors[] = 'Enter your username and password.';
    } elseif (auth_throttle_is_limited($username)) {
        $errors[] = 'Too many failed sign-in attempts. Please wait a minute and try again.';
    } else {
        $staffResult = auth_login($username, $password);

        if ($staffResult['ok']) {
            auth_throttle_record($username, true);
            $user = $staffResult['user'] ?? null;

            if (is_array($user) && $user['must_change_password']) {
                auth_redirect('password-change.php');
            }

            auth_redirect($next);
        }

        $residentResult = resident_login($username, $password);

        if ($residentResult['ok']) {
            auth_throttle_record($username, true);
            auth_redirect('my-registrations.php');
        }

        // Single generic message prevents account-type or inactive-account enumeration.
        if (
            str_contains((string) ($staffResult['message'] ?? ''), 'temporarily unavailable')
            || str_contains((string) ($residentResult['message'] ?? ''), 'temporarily unavailable')
        ) {
            $errors[] = 'Sign in is temporarily unavailable. Please try again.';
        } else {
            auth_throttle_record($username, false);
            $errors[] = 'The username or password is incorrect.';
        }
    }
}

$flashes = auth_take_flashes();

$pageTitle = 'Sign in';
$pageDescription = 'Sign in to TulongGIS for Barangay Balele community activities and records.';
$pageStyles = ['assets/css/auth.css'];
$bodyClass = 'auth-page';
$showSidebarToggle = false;
$minimalShell = true;
$dataModeLabel = 'Live records';

require __DIR__ . '/../includes/head.php';
?>
<main class="auth-shell" id="main">
    <section class="auth-intro" aria-labelledby="auth-intro-title">
        <p class="eyebrow">TulongGIS · Barangay Balele</p>
        <h1 class="auth-title" id="auth-intro-title">Welcome back</h1>
        <p class="auth-copy">Sign in to access your Barangay Balele account, check your activity registrations, or manage community records.</p>

        <ul class="auth-points">
            <li>
                <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                <span>Track your community activity registrations and updates.</span>
            </li>
            <li>
                <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                <span>Coordinate barangay activities, attendance, and schedules.</span>
            </li>
            <li>
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                <span>Protected by role-based access and automatic session timeout.</span>
            </li>
        </ul>

        <a class="auth-public-link" href="activities.php">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Browse public activities</span>
        </a>
    </section>

    <section class="auth-panel" aria-labelledby="login-title">
        <div class="auth-panel-head">
            <p class="eyebrow">Account access</p>
            <h2 class="auth-heading" id="login-title">Sign in</h2>
            <p class="auth-panel-copy">Enter your username and password to continue.</p>
        </div>

        <?php foreach ($flashes as $flash): ?>
            <div class="auth-alert auth-alert--<?= e((string) $flash['type']) ?>" role="status">
                <i class="bi <?= $flash['type'] === 'success' ? 'bi-check2-circle' : 'bi-exclamation-circle' ?>" aria-hidden="true"></i>
                <span><?= e((string) $flash['message']) ?></span>
            </div>
        <?php endforeach; ?>

        <?php foreach ($notices as $notice): ?>
            <div class="auth-alert auth-alert--success" role="status">
                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                <span><?= e($notice) ?></span>
            </div>
        <?php endforeach; ?>

        <?php if ($errors !== []): ?>
            <div class="auth-alert auth-alert--error" role="alert">
                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                <span><?= e(implode(' ', $errors)) ?></span>
            </div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="login.php">
            <?= auth_csrf_input() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="auth-field">
                <label class="auth-label" for="username">Username</label>
                <input class="auth-input" type="text" id="username" name="username"
                       value="<?= e($username) ?>" autocomplete="username" maxlength="60" required autofocus>
            </div>

            <div class="auth-field">
                <label class="auth-label" for="password">Password</label>
                <div class="auth-password-wrap">
                    <input class="auth-input" type="password" id="password" name="password"
                           autocomplete="current-password" required>
                    <button class="auth-password-toggle" type="button" id="togglePasswordBtn"
                            aria-label="Show password" aria-controls="password" aria-pressed="false">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button class="auth-submit" type="submit">
                <span>Sign in</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        <p class="auth-footnote">
            Don't have an account?
            <a href="resident-signup.php" style="color: var(--accent); text-decoration: underline; text-underline-offset: 2px;">Create a Resident Account</a>
        </p>
    </section>
</main>

<script>
(function () {
    var input = document.getElementById('password');
    var toggle = document.getElementById('togglePasswordBtn');
    if (!input || !toggle) {
        return;
    }
    toggle.addEventListener('click', function () {
        var reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', reveal ? 'true' : 'false');
        toggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        var icon = toggle.querySelector('i');
        if (icon) {
            icon.className = reveal ? 'bi bi-eye-slash' : 'bi bi-eye';
        }
    });
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
