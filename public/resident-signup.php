<?php
declare(strict_types=1);

require __DIR__ . '/../includes/resident-auth.php';

auth_start_session();

if (auth_user() !== null) {
    auth_redirect('index.php');
}

if (resident_user() !== null) {
    auth_redirect('my-registrations.php');
}

$errors = [];
$values = [
    'full_name' => '',
    'contact_number' => '',
    'username' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = [
        'full_name' => trim((string) ($_POST['full_name'] ?? '')),
        'contact_number' => trim((string) ($_POST['contact_number'] ?? '')),
        'username' => trim((string) ($_POST['username'] ?? '')),
    ];

    if (!auth_verify_csrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
        $errors['_form'] = 'Your sign-up form expired. Please try again.';
    } else {
        $result = resident_signup(
            $values['full_name'],
            $values['contact_number'],
            $values['username'],
            (string) ($_POST['password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? ''),
            (string) ($_POST['privacy_consent'] ?? '') === '1'
        );

        if ($result['ok']) {
            $displayName = is_array($result['resident'] ?? null)
                ? (string) ($result['resident']['full_name'] ?? $values['full_name'])
                : $values['full_name'];
            auth_flash('success', 'Welcome to TulongGIS, ' . $displayName . '. Your resident account is active.');
            auth_redirect('my-registrations.php');
        }

        $errors = $result['errors'] ?? ['_form' => $result['message'] ?? 'Sign-up could not be completed.'];
    }
}

$minLength = (int) auth_config('password_min_length');

$pageTitle = 'Create resident account';
$pageDescription = 'Create a TulongGIS resident account for Barangay Balele.';
$pageStyles = ['assets/css/auth.css'];
$bodyClass = 'auth-page';
$showSidebarToggle = false;
$minimalShell = true;
$dataModeLabel = 'Live records';

require __DIR__ . '/../includes/head.php';
?>
<main class="auth-shell" id="main">
    <section class="auth-intro" aria-labelledby="signup-intro-title">
        <p class="eyebrow">Barangay Balele · Resident Portal</p>
        <h1 class="auth-title" id="signup-intro-title">Create resident account</h1>
        <p class="auth-copy">Register for an account to keep all of your community activity registrations and approval updates in one place.</p>

        <ul class="auth-points">
            <li>
                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                <span>Active immediately after sign-up.</span>
            </li>
            <li>
                <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                <span>Track your own registration history and statuses.</span>
            </li>
            <li>
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                <span>Guest registration remains open even without an account.</span>
            </li>
        </ul>

        <a class="auth-public-link" href="activities.php">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Browse public activities</span>
        </a>
    </section>

    <section class="auth-panel" aria-labelledby="resident-signup-title">
        <div class="auth-panel-head">
            <p class="eyebrow">Resident sign up</p>
            <h2 class="auth-heading" id="resident-signup-title">Your details</h2>
            <p class="auth-panel-copy">All fields are required. Your contact number is used only for barangay activity coordination.</p>
        </div>

        <?php if ($errors !== []): ?>
            <div class="auth-alert auth-alert--error" role="alert">
                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                <span><?= e((string) reset($errors)) ?></span>
            </div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="resident-signup.php" novalidate>
            <?= auth_csrf_input() ?>

            <div class="auth-field">
                <label class="auth-label" for="signupFullName">Full name</label>
                <input class="auth-input" type="text" id="signupFullName" name="full_name"
                       value="<?= e($values['full_name']) ?>" autocomplete="name" maxlength="120" required autofocus>
                <?php if (isset($errors['full_name'])): ?>
                    <p class="auth-help"><?= e($errors['full_name']) ?></p>
                <?php endif; ?>
            </div>

            <div class="auth-field">
                <label class="auth-label" for="signupContact">Contact number</label>
                <input class="auth-input" type="tel" id="signupContact" name="contact_number"
                       value="<?= e($values['contact_number']) ?>" placeholder="0917 000 0000" autocomplete="tel" maxlength="30" required>
                <?php if (isset($errors['contact_number'])): ?>
                    <p class="auth-help"><?= e($errors['contact_number']) ?></p>
                <?php endif; ?>
            </div>

            <div class="auth-field">
                <label class="auth-label" for="signupUsername">Username</label>
                <input class="auth-input" type="text" id="signupUsername" name="username"
                       value="<?= e($values['username']) ?>" autocomplete="username" maxlength="40" required>
                <p class="auth-help">
                    <?= isset($errors['username']) ? e($errors['username']) : '3–40 characters: letters, numbers, dots, underscores, or hyphens.' ?>
                </p>
            </div>

            <div class="auth-field">
                <label class="auth-label" for="signupPassword">Password</label>
                <input class="auth-input" type="password" id="signupPassword" name="password"
                       autocomplete="new-password" required>
                <p class="auth-help">
                    <?= isset($errors['password']) ? e($errors['password']) : 'At least ' . $minLength . ' characters.' ?>
                </p>
            </div>

            <div class="auth-field">
                <label class="auth-label" for="signupConfirmPassword">Confirm password</label>
                <input class="auth-input" type="password" id="signupConfirmPassword" name="confirm_password"
                       autocomplete="new-password" required>
                <?php if (isset($errors['confirm_password'])): ?>
                    <p class="auth-help"><?= e($errors['confirm_password']) ?></p>
                <?php endif; ?>
            </div>

            <div class="auth-field">
                <label class="d-flex align-items-start gap-2" for="signupConsent" style="cursor: pointer; font-size: 13px; line-height: 1.5; color: var(--ink);">
                    <input type="checkbox" id="signupConsent" name="privacy_consent" value="1" required style="margin-top: 3px; accent-color: var(--accent);">
                    <span>I have read and agree to the <a href="privacy-notice.php" target="_blank" rel="noopener" style="color: var(--accent); text-decoration: underline; text-underline-offset: 2px;">Privacy Notice</a> (v<?= e(TULONGGIS_PRIVACY_NOTICE_VERSION) ?>).</span>
                </label>
                <?php if (isset($errors['privacy_consent'])): ?>
                    <p class="auth-help"><?= e($errors['privacy_consent']) ?></p>
                <?php endif; ?>
            </div>

            <button class="auth-submit" type="submit">
                <span>Create account</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        <p class="auth-footnote">Already have a resident account? <a href="login.php">Sign in</a>.</p>
    </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
