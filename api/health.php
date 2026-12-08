<?php
declare(strict_types=1);

define('PORTFOLIO_APP', true);

require_once dirname(__DIR__) . '/backend/config/app.php';
require_once dirname(__DIR__) . '/backend/helpers/response.php';
require_once dirname(__DIR__) . '/backend/config/database.php';

registerSafeApiExceptionHandler();
requireRequestMethod(['GET', 'HEAD']);

$app = getAppConfig();
$dbHealth = checkDatabaseHealth();
$isConnected = (bool) ($dbHealth['connected'] ?? false);

$topLevel = [
    'application' => $app['name'],
    'php_version' => PHP_VERSION,
    'database' => $isConnected ? 'connected' : 'unavailable',
    'timestamp' => (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM),
];

$data = [
    'status' => $isConnected ? 'healthy' : 'degraded',
    'pdo' => extension_loaded('pdo'),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
];

if ($isConnected) {
    sendJsonResponse(
        true,
        'Portfolio API is healthy and database is connected.',
        $data,
        200,
        $topLevel
    );
}

sendJsonResponse(
    false,
    'Portfolio API is running; database connection is currently unavailable.',
    $data,
    503,
    $topLevel
);
