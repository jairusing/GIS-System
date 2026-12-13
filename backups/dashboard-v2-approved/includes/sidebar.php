<?php
declare(strict_types=1);

$staff = $data['coordinator'];
$activeNav = $activeNav ?? 'dashboard';
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Primary navigation">
    <div class="sidebar-brand">
        <span class="brand-mark" aria-hidden="true">TG</span>
        <span class="brand-text">
            <span class="brand-name">TulongGIS</span>
            <span class="brand-sub"><?= e($staff['barangay']) ?></span>
        </span>
    </div>

    <nav class="sidebar-nav">
        <p class="nav-group-label">Workspace</p>

        <a class="nav-item<?= $activeNav === 'dashboard' ? ' is-active' : '' ?>"
           href="index.php"
           <?= $activeNav === 'dashboard' ? 'aria-current="page"' : '' ?>>
            <i class="bi bi-grid-1x2" aria-hidden="true"></i>
            <span>Dashboard</span>
        </a>

        <span class="nav-item is-placeholder" aria-disabled="true">
            <i class="bi bi-calendar2-week" aria-hidden="true"></i>
            <span>Activities</span>
            <span class="nav-soon">Soon</span>
        </span>

        <span class="nav-item is-placeholder" aria-disabled="true">
            <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
            <span>Registrations</span>
            <span class="nav-soon">Soon</span>
        </span>

        <span class="nav-item is-placeholder" aria-disabled="true">
            <i class="bi bi-clipboard2-check" aria-hidden="true"></i>
            <span>Attendance</span>
            <span class="nav-soon">Soon</span>
        </span>

        <span class="nav-item is-placeholder" aria-disabled="true">
            <i class="bi bi-images" aria-hidden="true"></i>
            <span>Documentation</span>
            <span class="nav-soon">Soon</span>
        </span>

        <p class="nav-group-label">Administration</p>

        <span class="nav-item is-placeholder" aria-disabled="true">
            <i class="bi bi-people" aria-hidden="true"></i>
            <span>Residents</span>
            <span class="nav-soon">Soon</span>
        </span>

        <span class="nav-item is-placeholder" aria-disabled="true">
            <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
            <span>Reports</span>
            <span class="nav-soon">Soon</span>
        </span>

        <span class="nav-item is-placeholder" aria-disabled="true">
            <i class="bi bi-shield-check" aria-hidden="true"></i>
            <span>Audit Log</span>
            <span class="nav-soon">Soon</span>
        </span>

        <span class="nav-item is-placeholder" aria-disabled="true">
            <i class="bi bi-gear" aria-hidden="true"></i>
            <span>Settings</span>
            <span class="nav-soon">Soon</span>
        </span>
    </nav>

    <div class="sidebar-foot">
        <div class="staff-card">
            <span class="staff-avatar" aria-hidden="true"><?= e($staff['initials']) ?></span>
            <span class="staff-meta">
                <span class="staff-name"><?= e($staff['full_name']) ?></span>
                <span class="staff-role"><?= e($staff['role']) ?></span>
            </span>
        </div>
    </div>
</aside>
