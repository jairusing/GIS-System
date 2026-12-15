<?php
declare(strict_types=1);

$staff = function_exists('auth_view_user') ? auth_view_user() : null;
$resident = ($staff === null && function_exists('resident_user')) ? resident_user() : null;
$activeNav = $activeNav ?? 'dashboard';
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Primary navigation">
    <div class="sidebar-mobile-head">
        <span class="sidebar-mobile-title">Navigation</span>
        <button class="sidebar-close" type="button" id="sidebarClose" aria-label="Close navigation">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
            <span>Close</span>
        </button>
    </div>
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

            <a class="nav-item<?= $activeNav === 'registrations' ? ' is-active' : '' ?>"
               href="registrations.php"
               <?= $activeNav === 'registrations' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                <span>Registrations</span>
            </a>

            <a class="nav-item<?= $activeNav === 'attendance' ? ' is-active' : '' ?>"
               href="attendance.php"
               <?= $activeNav === 'attendance' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-clipboard2-check" aria-hidden="true"></i>
                <span>Attendance</span>
            </a>

            <p class="nav-group-label">Administration</p>

            <a class="nav-item<?= $activeNav === 'residents' ? ' is-active' : '' ?>"
               href="residents.php"
               <?= $activeNav === 'residents' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-people" aria-hidden="true"></i>
                <span>Residents</span>
            </a>

            <a class="nav-item<?= $activeNav === 'reports' ? ' is-active' : '' ?>"
               href="reports.php"
               <?= $activeNav === 'reports' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                <span>Reports</span>
            </a>

            <?php if (function_exists('auth_can') && auth_can('view_audit_log')): ?>
                <a class="nav-item<?= $activeNav === 'audit-logs' ? ' is-active' : '' ?>"
                   href="audit-logs.php"
                   <?= $activeNav === 'audit-logs' ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-shield-check" aria-hidden="true"></i>
                    <span>Audit Log</span>
                </a>
            <?php endif; ?>
        <?php else: ?>
            <p class="nav-group-label">Public</p>

            <a class="nav-item<?= $activeNav === 'activities' ? ' is-active' : '' ?>"
               href="activities.php"
               <?= $activeNav === 'activities' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-calendar2-week" aria-hidden="true"></i>
                <span>Activities</span>
            </a>

            <a class="nav-item<?= $activeNav === 'registration-status' ? ' is-active' : '' ?>"
               href="registration-status.php"
               <?= $activeNav === 'registration-status' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-search" aria-hidden="true"></i>
                <span>Check registration</span>
            </a>

            <a class="nav-item<?= $activeNav === 'privacy-notice' ? ' is-active' : '' ?>"
               href="privacy-notice.php"
               <?= $activeNav === 'privacy-notice' ? 'aria-current="page"' : '' ?>>
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                <span>Privacy notice</span>
            </a>

            <?php if ($resident !== null): ?>
                <a class="nav-item<?= $activeNav === 'my-registrations' ? ' is-active' : '' ?>"
                   href="my-registrations.php"
                   <?= $activeNav === 'my-registrations' ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                    <span>My registrations</span>
                </a>
            <?php else: ?>
                <a class="nav-item" href="login.php">
                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                    <span>Sign in</span>
                </a>
                <a class="nav-item" href="resident-signup.php">
                    <i class="bi bi-person-plus" aria-hidden="true"></i>
                    <span>Create account</span>
                </a>
            <?php endif; ?>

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
        <?php elseif ($resident !== null): ?>
            <div class="staff-card">
                <span class="staff-avatar" aria-hidden="true"><i class="bi bi-person-check"></i></span>
                <span class="staff-meta">
                    <span class="staff-name"><?= e($resident['full_name']) ?></span>
                    <span class="staff-role"><?= !empty($resident['is_demo']) ? 'Demo Resident' : 'Resident' ?></span>
                </span>
            </div>
            <div class="staff-actions">
                <a class="staff-action" href="my-registrations.php">
                    <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                    <span>My registrations</span>
                </a>
                <form method="post" action="resident-logout.php" class="staff-logout">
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
                    <span class="staff-name">Account access</span>
                    <span class="staff-role">Resident &amp; staff portal</span>
                </span>
            </div>
            <div class="staff-actions">
                <a class="staff-action" href="login.php">
                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                    <span>Sign in</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</aside>
