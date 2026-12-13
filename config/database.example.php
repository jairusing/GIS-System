<?php

declare(strict_types=1);

// Copy to config/database.php and replace the password locally.
// Do not commit the real configuration file.
return [
    'host' => '127.0.0.1',
    'port' => '5432',
    'database' => 'tulonggis',
    'username' => 'tulonggis_app',
    'password' => 'replace-with-a-local-password',
    'sslmode' => 'prefer',
    'connect_timeout' => 5,
];
