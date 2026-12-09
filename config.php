<?php
// Use hosting-provided environment variables when available; otherwise use MAMP defaults.
$dbHost = getenv('DB_HOST');
$dbUser = getenv('DB_USER');
$dbPass = getenv('DB_PASS');
$dbName = getenv('DB_NAME');
$databaseSettings = [$dbHost, $dbUser, $dbPass, $dbName];
$configuredSettings = count(array_filter($databaseSettings, static function ($value) {
    return $value !== false;
}));

if ($configuredSettings !== 0 && $configuredSettings !== count($databaseSettings)) {
    throw new RuntimeException('Set all four database environment variables: DB_HOST, DB_USER, DB_PASS, and DB_NAME.');
}

if ($configuredSettings === 0) {
    $dbHost = 'localhost';
    $dbUser = 'root';
    $dbPass = 'root';
    $dbName = 'recipe_db';
}

define('DB_HOST', $dbHost);
define('DB_USER', $dbUser);
define('DB_PASS', $dbPass);
define('DB_NAME', $dbName);

// Enable strict error reporting for database connections
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Helper function to safely escape HTML characters and prevent XSS attacks
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
