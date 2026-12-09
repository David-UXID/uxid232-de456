<?php
declare(strict_types=1);

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function loadDatabaseConfig(): array
{
    $configurations = require __DIR__ . '/config.php';
    if (!is_array($configurations)) {
        throw new RuntimeException('The database configuration must return an array.');
    }

    $serverAddress = $_SERVER['SERVER_ADDR'] ?? null;
    if (!is_string($serverAddress) || filter_var($serverAddress, FILTER_VALIDATE_IP) === false) {
        throw new RuntimeException('Unable to determine the server address for database configuration.');
    }

    $environment = in_array($serverAddress, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
        ? 'local'
        : 'server';
    if (!isset($configurations[$environment]) || !is_array($configurations[$environment])) {
        throw new RuntimeException('Database credentials for the detected environment are missing.');
    }

    $databaseConfig = $configurations[$environment];
    foreach (['db_host', 'db_name', 'db_user', 'db_pass'] as $key) {
        if (!isset($databaseConfig[$key]) || !is_string($databaseConfig[$key])) {
            throw new RuntimeException('Database configuration is missing a valid ' . $key . ' value.');
        }
    }

    if ($databaseConfig['db_host'] === '' || $databaseConfig['db_name'] === '' || $databaseConfig['db_user'] === '') {
        throw new RuntimeException('Database host, name, and user must not be empty.');
    }

    return $databaseConfig;
}
