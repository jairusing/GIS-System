<?php
declare(strict_types=1);

$pageScripts = (array) ($pageScripts ?? []);
$minimalShell = $minimalShell ?? false;
?>
<?php if (!$minimalShell): ?>
<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="assets/js/dashboard.js"></script>
<?php foreach ($pageScripts as $script): ?>
    <script src="<?= e((string) $script) ?>"></script>
<?php endforeach; ?>
<?php endif; ?>
</body>
</html>
