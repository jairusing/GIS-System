<?php
declare(strict_types=1);

/**
 * TulongGIS — Coordinator Dashboard.
 *
 * Dashboard content remains fictional demonstration data. Staff access is
 * protected by the Stage 2 authentication layer.
 */

require __DIR__ . '/../includes/auth.php';

auth_require_staff();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$data = require __DIR__ . '/../includes/data/sample-data.php';

$pageTitle = 'Coordinator Dashboard';
$activeNav = 'dashboard';

require __DIR__ . '/../includes/head.php';
?>
<div class="app-shell">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-body">
        <?php require __DIR__ . '/../includes/topbar.php'; ?>

        <main class="app-main" id="main">
            <div class="demo-strip" role="note">
                <i class="bi bi-info-square" aria-hidden="true"></i>
                <span><strong>Preview build.</strong> All names, figures, activities, and timestamps below are fictional demonstration data. They are not official Barangay Balele records.</span>
            </div>

            <div class="dashboard-grid">
                <?php
                require __DIR__ . '/../includes/sections/overview-stats.php';
                require __DIR__ . '/../includes/sections/upcoming-activities.php';
                require __DIR__ . '/../includes/sections/pending-registrations.php';
                require __DIR__ . '/../includes/sections/attendance-summary.php';
                require __DIR__ . '/../includes/sections/recent-activity.php';
                ?>
            </div>
        </main>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
