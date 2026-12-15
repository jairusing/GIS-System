<?php
declare(strict_types=1);

$staff = function_exists('auth_view_user') ? auth_view_user() : null;
$today = date('l, j F Y');
$topbarTitle = $topbarTitle ?? 'Overview';
$staffGreetingName = $staff !== null
    ? (strtolower((string) ($staff['first_name'] ?? '')) === 'barangay' ? (string) ($staff['name'] ?? 'Coordinator') : (string) $staff['first_name'])
    : '';
$topbarSubtitle = $topbarSubtitle ?? ($staff !== null
    ? 'Welcome back, ' . $staffGreetingName . '. Here is the current picture of community activities for ' . $staff['barangay'] . '.'
    : 'Browse published community activities for ' . (function_exists('auth_config') ? (string) auth_config('barangay') : 'Barangay Balele') . '.');
$dataModeLabel = $dataModeLabel ?? 'Live records';
$topbarAsParagraph = $topbarAsParagraph ?? false;
$flashes = function_exists('auth_take_flashes') ? auth_take_flashes() : [];
?>
<div class="app-topbar">
    <div class="topbar-copy">
        <?php if ($topbarAsParagraph): ?>
            <p class="topbar-title"><?= e($topbarTitle) ?></p>
        <?php else: ?>
            <h1 class="topbar-title"><?= e($topbarTitle) ?></h1>
        <?php endif; ?>
        <p class="topbar-sub"><?= e($topbarSubtitle) ?></p>
    </div>

    <?php if ($staff !== null && ($activeNav ?? '') === 'dashboard' && function_exists('auth_can') && auth_can('manage_activities')): ?>
        <a class="btn btn--primary topbar-action" href="activity-create.php">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>New activity</span>
        </a>
    <?php endif; ?>

    <div class="topbar-mobile-meta">
        <p class="topbar-date"><?= e($today) ?></p>
        <span class="demo-badge">
            <i class="bi bi-<?= $dataModeLabel === 'Live records' ? 'database-check' : 'cone-striped' ?>" aria-hidden="true"></i>
            <?= e((string) $dataModeLabel) ?>
        </span>
    </div>
</div>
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
