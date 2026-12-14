<?php
declare(strict_types=1);

$staff = function_exists('auth_view_user') ? auth_view_user() : null;
$today = date('l, j F Y');
$topbarTitle = $topbarTitle ?? 'Overview';
$topbarSubtitle = $topbarSubtitle ?? ($staff !== null
    ? 'Welcome back, ' . $staff['first_name'] . '. Here is the current picture of community activities for ' . $staff['barangay'] . '.'
    : 'Browse published community activities for ' . (function_exists('auth_config') ? (string) auth_config('barangay') : 'Barangay Balele') . '.');
$dataModeLabel = $dataModeLabel ?? 'Demonstration data';
$flashes = function_exists('auth_take_flashes') ? auth_take_flashes() : [];
?>
<header class="app-topbar">
    <div class="topbar-copy">
        <h1 class="topbar-title"><?= e($topbarTitle) ?></h1>
        <p class="topbar-sub"><?= e($topbarSubtitle) ?></p>
    </div>

    <div class="topbar-mobile-meta">
        <p class="topbar-date"><?= e($today) ?></p>
        <span class="demo-badge">
            <i class="bi bi-<?= $dataModeLabel === 'Live records' ? 'database-check' : 'cone-striped' ?>" aria-hidden="true"></i>
            <?= e((string) $dataModeLabel) ?>
        </span>
    </div>
</header>
<?php if ($flashes !== []): ?>
    <div class="shell-flash-stack" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <div class="shell-flash shell-flash--<?= e((string) $flash['type']) ?>" role="status">
                <i class="bi <?= $flash['type'] === 'success' ? 'bi-check2-circle' : 'bi-exclamation-circle' ?>" aria-hidden="true"></i>
                <span><?= e((string) $flash['message']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
