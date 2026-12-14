<?php
declare(strict_types=1);

$mastheadUser = function_exists('auth_view_user') ? auth_view_user() : null;
$mastheadStaff = $data['coordinator'] ?? [];
$mastheadBarangay = (string) ($mastheadUser['barangay'] ?? $mastheadStaff['barangay'] ?? 'Barangay Balele');
$mastheadBrandHref = $mastheadUser !== null ? 'index.php' : 'activities.php';
$mastheadToday = date('l, j F Y');
$showSidebarToggle = $showSidebarToggle ?? true;
$dataModeLabel = $dataModeLabel ?? 'Demonstration data';
?>
<header class="app-masthead">
    <div class="masthead-left">
        <?php if ($showSidebarToggle): ?>
        <button class="sidebar-toggle" type="button"
                aria-label="Open navigation" aria-controls="appSidebar" aria-expanded="false">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <?php endif; ?>

        <a class="masthead-brand" href="<?= e($mastheadBrandHref) ?>">
            <span class="masthead-name">TulongGIS</span>
            <span class="masthead-sub"><?= e($mastheadBarangay) ?></span>
        </a>
    </div>

    <div class="masthead-meta">
        <p class="masthead-date"><?= e($mastheadToday) ?></p>
        <span class="demo-badge">
            <i class="bi bi-<?= $dataModeLabel === 'Live records' ? 'database-check' : 'cone-striped' ?>" aria-hidden="true"></i>
            <?= e((string) $dataModeLabel) ?>
        </span>
    </div>
</header>
