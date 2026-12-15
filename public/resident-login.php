<?php
declare(strict_types=1);

require __DIR__ . '/../includes/auth.php';

$target = 'login.php';
if (isset($_GET['logged_out'])) {
    $target .= '?logged_out=1';
}

auth_redirect($target);
