<?php
declare(strict_types=1);

if (!function_exists('e')) {
    function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

$pageTitle = $pageTitle ?? 'Coordinator Dashboard';
$pageDescription = $pageDescription ?? 'TulongGIS — Barangay Balele community activity and registration management.';
$pageStyles = (array) ($pageStyles ?? []);
$bodyClass = trim((string) ($bodyClass ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#eceae5">
    <title><?= e($pageTitle) ?> - TulongGIS</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css?v=20261215q" rel="stylesheet">
    <?php foreach ($pageStyles as $stylesheet): ?>
        <link href="<?= e((string) $stylesheet) ?>?v=20261215q" rel="stylesheet">
    <?php endforeach; ?>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>
<a class="visually-hidden-focusable skip-link" href="#main">Skip to main content</a>
<?php require __DIR__ . '/masthead.php'; ?>
