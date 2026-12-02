<?php

declare(strict_types=1);

/**
 * Small dependency-free helper used by the container entrypoint.
 *
 * Usage:
 *   php docker/db-check.php wait         -> exit 0 when the MySQL server accepts a connection
 *   php docker/db-check.php count-users  -> print the number of rows in the "user" table
 */

$mode = $argv[1] ?? 'wait';

$url = getenv('DATABASE_URL');
if ($url === false || $url === '') {
    fwrite(STDERR, "DATABASE_URL is not set.\n");
    exit(2);
}

$parts = parse_url($url);
if ($parts === false || !isset($parts['host'], $parts['user'])) {
    fwrite(STDERR, "DATABASE_URL cannot be parsed.\n");
    exit(2);
}

$host = $parts['host'];
$port = $parts['port'] ?? 3306;
$user = $parts['user'];
$password = urldecode($parts['pass'] ?? '');
$database = isset($parts['path']) ? ltrim($parts['path'], '/') : '';

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_TIMEOUT => 3,
];

try {
    if ($mode === 'count-users') {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);
        $pdo = new PDO($dsn, $user, $password, $options);
        echo (int) $pdo->query('SELECT COUNT(*) FROM user')->fetchColumn();
    } else {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);
        $pdo = new PDO($dsn, $user, $password, $options);
        $pdo->query('SELECT 1');
    }
} catch (Throwable $e) {
    if ($mode === 'count-users') {
        echo 0;
        exit(0);
    }

    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
