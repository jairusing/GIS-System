<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';

$user = auth_require_login();
$viewUser = auth_view_user($user);
$mustChange = $user['must_change_password'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_verify_csrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
        $errors[] = 'Your password form expired. Please try again.';
    } else {
        $result = auth_change_password(
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );

        if ($result['ok']) {
            auth_flash('success', 'Your password has been changed.');
            auth_redirect('index.php');
        }

        $errors[] = $result['message'];
    }
}

$pageTitle = $mustChange ? 'Set a new password' : 'Change password';
$pageDescription = 'Update the password for your TulongGIS staff account.';
$activeNav = '';
$topbarTitle = $mustChange ? 'Set a new password' : 'Change password';
$topbarSubtitle = $mustChange
    ? 'Your account requires a new password before you can continue to the staff workspace.'
    : 'Update the password for your individual staff account.';
$pageStyles = ['assets/css/auth.css'];
$dataModeLabel = 'Live records';

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <div class="auth-workspace">
                <section class="auth-panel auth-panel--embedded" aria-labelledby="password-title">
                    <div class="auth-panel-head">
                        <p class="eyebrow"><?= $mustChange ? 'First sign-in' : 'Account security' ?></p>
                        <h2 class="auth-heading" id="password-title"><?= $mustChange ? 'Choose a new password' : 'Change your password' ?></h2>
                        <p class="auth-panel-copy">
                            Signed in as <strong><?= e($viewUser['full_name']) ?></strong> (<?= e($viewUser['username']) ?>).
                        </p>
                    </div>

                    <?php if ($mustChange): ?>
                        <div class="auth-alert auth-alert--warning" role="status">
                            <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
                            <span>A new password is required before you can continue.</span>
                        </div>
                    <?php endif; ?>

                    <?php if ($errors !== []): ?>
                        <div class="auth-alert auth-alert--error" role="alert">
                            <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                            <span><?= e(implode(' ', $errors)) ?></span>
                        </div>
                    <?php endif; ?>

                    <form class="auth-form" method="post" action="password-change.php">
                        <?= auth_csrf_input() ?>

                        <div class="auth-field">
                            <label class="auth-label" for="currentPassword">Current password</label>
                            <input class="auth-input" type="password" id="currentPassword" name="current_password"
                                   autocomplete="current-password" required autofocus>
                        </div>

                        <div class="auth-field">
                            <label class="auth-label" for="newPassword">New password</label>
                            <input class="auth-input" type="password" id="newPassword" name="new_password"
                                   autocomplete="new-password" required aria-describedby="passwordPolicy">
                            <p class="auth-help" id="passwordPolicy"><?= e(auth_password_policy_text()) ?></p>
                        </div>

                        <div class="auth-field">
                            <label class="auth-label" for="confirmPassword">Confirm new password</label>
                            <input class="auth-input" type="password" id="confirmPassword" name="confirm_password"
                                   autocomplete="new-password" required>
                        </div>

                        <div class="auth-actions">
                            <?php if (!$mustChange): ?>
                                <a class="auth-secondary" href="index.php">Cancel</a>
                            <?php endif; ?>
                            <button class="auth-submit" type="submit">
                                <span><?= $mustChange ? 'Save and continue' : 'Save new password' ?></span>
                                <i class="bi bi-check2" aria-hidden="true"></i>
                            </button>
                        </div>
                    </form>
                </section>

                <aside class="auth-guidance" aria-label="Password guidance">
                    <h2>Keep the account secure</h2>
                    <p>Use a password that is unique to this staff account and is not shared with anyone else.</p>
                    <ul>
                        <li>At least <?= (int) auth_config('password_min_length') ?> characters.</li>
                        <li>Different from your current password.</li>
                        <li>Not reused from another service.</li>
                    </ul>
                    <p class="auth-guidance-note">If you did not expect this prompt, sign out and tell a barangay administrator.</p>
                </aside>
            </div>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
