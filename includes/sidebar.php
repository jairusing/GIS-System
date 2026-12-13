<?php
declare(strict_types=1);

$staff = function_exists('auth_view_user') ? auth_view_user() : null;
$activeNav = $activeNav ?? 'dashboard';
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Primary navigation">
    <nav class="sidebar-nav">
        <?php if ($staff !== null && $staff['must_change_password']): ?>
            <p class="nav-group-label">Account setup</p>

            <a class="nav-item is-active" href="password-change.php" aria-current="page">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                <span>Set a new password</span>
            </a>

            <p class="nav-note">Change the temporary password to continue to the staff workspace.</p>
        <?php elseif ($staff !== null): ?>
            <p class="nav-group-label">Community work</p>

            <a class="nav-item<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>"
               href="index.php"
               <?= $activeNav === 'dashboard' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-grid-1x2" aria-hidden="true"></i>
                <span>Dashboard</span>
            </a>

            <a class="nav-item<?= $activeNav === 'activities' ? ' is-active' : '' ?>"
               href="activities.php"
               <?= $activeNav === 'activities' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                <span>Activities</span>
            </a>

            <span class="nav-item is-placeholder" aria-disabled="true">
                <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                <span>Registrations</span>
            </span>

            <span class="nav-item is-placeholder" aria-disabled="true">
                <i class="bi bi-clipboard2-check" aria-hidden="true"></i>
                <span>Attendance</span>
            </span>

            <span class="nav-item is-placeholder" aria-disabled="true">
                <i class="bi bi-images" aria-hidden="true"></i>
                <span>Documentation</span>
            </span>

            <p class="nav-group-label">Administration</p>

            <span class="nav-item is-placeholder" aria-disabled="true">
                <i class="bi bi-people" aria-hidden="true"></i>
                <span>Residents</span>
            </span>

            <span class="nav-item is-placeholder" aria-disabled="true">
                <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                <span>Reports</span>
            </span>

            <span class="nav-item is-placeholder" aria-disabled="true">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                <span>Audit Log</span>
            </span>

            <span class="nav-item is-placeholder" aria-disabled="true">
                <i class="bi bi-gear" aria-hidden="true"></i>
                <span>Settings</span>
            </span>

            <p class="nav-note">More sections are planned.</p>
        <?php else: ?>
            <p class="nav-group-label">Public</p>

            <a class="nav-item<?= $activeNav === 'activities' ? ' is-active' : '' ?>"
               href="activities.php"
               <?= $activeNav === 'activities' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                <span>Activities</span>
            </a>

            <a class="nav-item" href="login.php">
                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                <span>Staff sign in</span>
            </a>

            <p class="nav-note">Published community activities are open to everyone.</p>
        <?php endif; ?>
    </nav>

    <div class="sidebar-foot">
        <?php if ($staff !== null): ?>
            <div class="staff-card">
                <span class="staff-avatar" aria-hidden="true"><?= e($staff['initials']) ?></span>
                <span class="staff-meta">
                    <span class="staff-name"><?= e($staff['full_name']) ?></span>
                    <span class="staff-role"><?= e($staff['role']) ?></span>
                </span>
            </div>
            <div class="staff-actions">
                <?php if (!$staff['must_change_password']): ?>
                    <a class="staff-action" href="password-change.php">
                        <i class="bi bi-key" aria-hidden="true"></i>
                        <span>Change password</span>
                    </a>
                <?php endif; ?>
                <form method="post" action="logout.php" class="staff-logout">
                    <?= auth_csrf_input() ?>
                    <button class="staff-action staff-action--button" type="submit">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        <span>Sign out</span>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="staff-card">
                <span class="staff-avatar" aria-hidden="true"><i class="bi bi-person-lock"></i></span>
                <span class="staff-meta">
                    <span class="staff-name">Staff access</span>
                    <span class="staff-role">Sign in to manage</span>
                </span>
            </div>
            <div class="staff-actions">
                <a class="staff-action" href="login.php">
                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                    <span>Staff sign in</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</aside>
