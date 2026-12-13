<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';

auth_start_session();

$next = auth_safe_next(isset($_POST['next']) ? (string) $_POST['next'] : (isset($_GET['next']) ? (string) $_GET['next'] : null));
$currentUser = auth_user();

if ($currentUser !== null) {
    if ($currentUser['must_change_password']) {
        auth_redirect('password-change.php');
    }

    auth_redirect($next);
}

$errors = [];
$notices = [];
$username = '';

if (isset($_GET['logged_out'])) {
    $notices[] = 'You have been signed out.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));

    if (!auth_verify_csrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
        $errors[] = 'Your sign-in form expired. Please try again.';
    } else {
        $result = auth_login($username, (string) ($_POST['password'] ?? ''));

        if ($result['ok']) {
            $user = $result['user'] ?? null;

            if (is_array($user) && $user['must_change_password']) {
                auth_redirect('password-change.php');
            }

            auth_redirect($next);
        }

        $errors[] = $result['message'];
    }
}

$flashes = auth_take_flashes();

$pageTitle = 'Staff sign in';
$pageDescription = 'Sign in to the TulongGIS staff workspace for Barangay Balele.';
$pageStyles = ['assets/css/auth.css'];
$bodyClass = 'auth-page';
$showSidebarToggle = false;
$minimalShell = true;

require __DIR__ . '/../includes/head.php';
?>
<main class="auth-shell" id="main">
    <section class="auth-intro" aria-labelledby="auth-intro-title">
        <p class="eyebrow">Barangay Balele</p>
        <h1 class="auth-title" id="auth-intro-title">Staff workspace</h1>
        <p class="auth-copy">Sign in with your individual staff account to manage community activities, registrations, and barangay records.</p>

        <ul class="auth-points">
            <li>
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                <span>Accounts are assigned by a barangay administrator.</span>
            </li>
            <li>
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <span>Inactive sessions sign out automatically.</span>
            </li>
            <li>
                <i class="bi bi-journal-check" aria-hidden="true"></i>
                <span>Staff actions are recorded in the audit trail.</span>
            </li>
        </ul>

        <a class="auth-public-link" href="activities.php">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Browse public activities</span>
        </a>
    </section>

    <section class="auth-panel" aria-labelledby="login-title">
        <div class="auth-panel-head">
            <p class="eyebrow">Secure access</p>
            <h2 class="auth-heading" id="login-title">Sign in</h2>
            <p class="auth-panel-copy">Use the username and password issued for your staff account.</p>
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
                <input class="auth-input" type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </div>

            <button class="auth-submit" type="submit">
                <span>Sign in</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        <p class="auth-footnote">Forgot your password? Ask a barangay administrator to reset your account.</p>
    </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
