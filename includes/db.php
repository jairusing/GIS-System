<?php

declare(strict_types=1);

if (!function_exists('db')) {
    function db(): PDO
    {
        static $pdo = null;

        if (!$pdo instanceof PDO) {
            $configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

            if (!is_file($configPath)) {
                throw new RuntimeException('Database configuration file is missing.');
            }

            $config = require $configPath;

            if (!is_array($config)) {
                throw new RuntimeException('Database configuration is invalid.');
            }

            foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
                if (!array_key_exists($key, $config) || $config[$key] === '') {
                    throw new RuntimeException('Database configuration is incomplete.');
                }
            }

            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s;connect_timeout=%d',
                $config['host'],
                $config['port'],
                $config['database'],
                $config['sslmode'] ?? 'prefer',
                (int) ($config['connect_timeout'] ?? 5)
            );

            $pdo = new PDO(
                $dsn,
                (string) $config['username'],
                (string) $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            $pdo->exec("SET TIME ZONE 'Asia/Manila'");
        }

        return $pdo;
    }
}
