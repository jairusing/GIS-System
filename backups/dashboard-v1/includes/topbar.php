<?php
declare(strict_types=1);

$staff = $data['coordinator'];
$today = date('l, j F Y');
?>
<header class="app-topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" type="button"
                aria-label="Open navigation" aria-controls="appSidebar" aria-expanded="false">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>

        <div class="topbar-copy">
            <p class="topbar-date"><?= e($today) ?></p>
            <h1 class="topbar-title">Welcome back, <?= e($staff['first_name']) ?></h1>
            <p class="topbar-sub">Here is the current picture of community activities for <?= e($staff['barangay']) ?>.</p>
        </div>
    </div>

    <div class="topbar-right">
        <span class="demo-badge">
            <i class="bi bi-cone-striped" aria-hidden="true"></i>
            Demonstration data
        </span>
    </div>
</header>
