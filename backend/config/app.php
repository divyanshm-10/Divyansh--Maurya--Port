<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_APP')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/environment.php';

loadPortfolioEnvironment();

/**
 * @return array{
 *   name: string,
 *   env: string,
 *   debug: bool,
 *   timezone: string,
 *   url: string,
 *   log_path: string
 * }
 */
function getAppConfig(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $timezone = (string) portfolioEnv('APP_TIMEZONE', 'Asia/Kolkata');
    if ($timezone === '' || !in_array($timezone, timezone_identifiers_list(), true)) {
        $timezone = 'Asia/Kolkata';
    }
    date_default_timezone_set($timezone);

    $config = [
        'name' => (string) portfolioEnv('APP_NAME', 'Divyansh Portfolio API'),
        'env' => (string) portfolioEnv('APP_ENV', 'local'),
        'debug' => filter_var(portfolioEnv('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'timezone' => $timezone,
        'url' => (string) portfolioEnv('APP_URL', 'http://localhost'),
        'log_path' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'app.log',
    ];

    return $config;
}

/**
 * Writes a sanitized application log entry to backend/logs/app.log without leaking secrets.
 *
 * @param array<string, mixed> $context
 */
function portfolioLog(string $level, string $message, array $context = []): void
{
    $app = getAppConfig();
    $logFile = $app['log_path'];
    $logDir = dirname($logFile);

    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }

    if (!is_writable($logDir) && (!file_exists($logFile) || !is_writable($logFile))) {
        return;
    }

    $sanitized = [];
    foreach ($context as $k => $v) {
        $lower = strtolower((string) $k);
        if (str_contains($lower, 'password') || str_contains($lower, 'secret') || str_contains($lower, 'token')) {
            $sanitized[$k] = '[REDACTED]';
        } elseif (is_scalar($v) || $v === null) {
            $sanitized[$k] = $v;
        } else {
            $sanitized[$k] = get_debug_type($v);
        }
    }

    $timestamp = (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
    $ctxJson = $sanitized !== []
        ? ' ' . (json_encode($sanitized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '')
        : '';

    $entry = sprintf("[%s] [%s] %s%s%s", $timestamp, strtoupper($level), $message, $ctxJson, PHP_EOL);
    @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}
