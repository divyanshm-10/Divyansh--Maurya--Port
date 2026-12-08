<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_APP')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once __DIR__ . '/app.php';

/**
 * Returns sanitized MySQL configuration targeting WampServer MySQL 8.4.7.
 *
 * @return array{
 *   host: string,
 *   port: int,
 *   dbname: string,
 *   username: string,
 *   password: string,
 *   charset: string,
 *   expected_version: string
 * }
 */
function getDatabaseConfig(): array
{
    $portRaw = (int) portfolioEnv('DB_PORT', 3306);

    return [
        'host' => trim((string) portfolioEnv('DB_HOST', '127.0.0.1')),
        'port' => $portRaw > 0 && $portRaw <= 65535 ? $portRaw : 3306,
        'dbname' => trim((string) portfolioEnv('DB_NAME', 'divyansh_portfolio_db')),
        'username' => trim((string) portfolioEnv('DB_USER', 'root')),
        'password' => (string) portfolioEnv('DB_PASSWORD', ''),
        'charset' => trim((string) portfolioEnv('DB_CHARSET', 'utf8mb4')) ?: 'utf8mb4',
        'expected_version' => trim((string) portfolioEnv('DB_EXPECTED_VERSION', '8.4')),
    ];
}

/**
 * Determines whether local database credentials have been explicitly supplied.
 * Prevents assuming a blank root password or hitting an unconfigured server.
 *
 * @param array<string, mixed>|null $overrideConfig
 */
function isDatabaseConfigured(?array $overrideConfig = null): bool
{
    if ($overrideConfig !== null) {
        $host = trim((string) ($overrideConfig['host'] ?? ''));
        $dbname = trim((string) ($overrideConfig['dbname'] ?? ''));
        $username = trim((string) ($overrideConfig['username'] ?? ''));
        $password = (string) ($overrideConfig['password'] ?? '');

        return $host !== ''
            && $dbname !== ''
            && $username !== ''
            && $password !== 'YOUR_LOCAL_MYSQL_PASSWORD';
    }

    $hasConfigSource = portfolioEnvFileExists() || portfolioHasEnvKey('DB_PASSWORD');
    if (!$hasConfigSource) {
        return false;
    }

    $cfg = getDatabaseConfig();
    if ($cfg['host'] === '' || $cfg['dbname'] === '' || $cfg['username'] === '') {
        return false;
    }

    if ($cfg['password'] === 'YOUR_LOCAL_MYSQL_PASSWORD') {
        return false;
    }

    return true;
}

/**
 * Tracks last internal connection state without exposing credentials or paths.
 *
 * @return array{connected: bool, status: string, state: string}
 */
function &databaseStatusStore(): array
{
    static $state = [
        'connected' => false,
        'status' => 'unavailable',
        'state' => 'not_checked',
    ];

    return $state;
}

/**
 * Returns a reusable PDO connection configured with utf8mb4, exceptions, and native prepares.
 * Never returns or logs raw credentials or stack traces to callers.
 *
 * @param array<string, mixed>|null $overrideConfig Optional config override for isolated diagnostics/testing.
 */
function getDatabaseConnection(?array $overrideConfig = null): ?PDO
{
    static $cachedPdo = null;
    $status =& databaseStatusStore();

    if ($overrideConfig === null && $cachedPdo instanceof PDO) {
        $status = [
            'connected' => true,
            'status' => 'connected',
            'state' => 'connected',
        ];
        return $cachedPdo;
    }

    if (!extension_loaded('pdo') || !extension_loaded('pdo_mysql')) {
        $status = [
            'connected' => false,
            'status' => 'unavailable',
            'state' => 'extension_missing',
        ];
        portfolioLog('error', 'Required PDO or pdo_mysql PHP extension is not loaded.');
        return null;
    }

    if (!isDatabaseConfigured($overrideConfig)) {
        $status = [
            'connected' => false,
            'status' => 'unavailable',
            'state' => 'not_configured',
        ];
        return null;
    }

    $cfg = $overrideConfig !== null ? array_merge(getDatabaseConfig(), $overrideConfig) : getDatabaseConfig();
    $charset = strtolower((string) ($cfg['charset'] ?? 'utf8mb4'));
    if ($charset !== 'utf8mb4') {
        $charset = 'utf8mb4';
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        (int) $cfg['port'],
        $cfg['dbname'],
        $charset
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 3,
    ];

    try {
        $pdo = new PDO($dsn, (string) $cfg['username'], (string) $cfg['password'], $options);

        // Guard against accidentally connecting to standalone MySQL 8.0 instead of WampServer MySQL 8.4.7
        $expectedPrefix = trim((string) ($cfg['expected_version'] ?? '8.4'));
        $serverVersion = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        if ($expectedPrefix !== '' && !str_starts_with($serverVersion, $expectedPrefix)) {
            $pdo = null;
            $status = [
                'connected' => false,
                'status' => 'unavailable',
                'state' => 'wrong_instance',
            ];
            portfolioLog('warning', 'Database server version mismatch; expected WampServer MySQL instance.', [
                'expected_prefix' => $expectedPrefix,
                'observed_version' => $serverVersion,
            ]);
            return null;
        }

        if ($overrideConfig === null) {
            $cachedPdo = $pdo;
        }

        $status = [
            'connected' => true,
            'status' => 'connected',
            'state' => 'connected',
        ];

        return $pdo;
    } catch (PDOException $e) {
        $status = [
            'connected' => false,
            'status' => 'unavailable',
            'state' => 'connection_failed',
        ];
        portfolioLog('error', 'Database connection failed.', [
            'sqlstate' => (string) $e->getCode(),
            'host' => (string) $cfg['host'],
            'port' => (int) $cfg['port'],
            'dbname' => (string) $cfg['dbname'],
        ]);
        return null;
    }
}

/**
 * Verifies active database connectivity using a lightweight query without exposing sensitive details.
 *
 * @param array<string, mixed>|null $overrideConfig
 * @return array{connected: bool, status: string, state: string}
 */
function checkDatabaseHealth(?array $overrideConfig = null): array
{
    $pdo = getDatabaseConnection($overrideConfig);
    $status =& databaseStatusStore();

    if (!$pdo instanceof PDO) {
        return $status;
    }

    try {
        $stmt = $pdo->query('SELECT 1');
        if ($stmt !== false) {
            $stmt->fetchColumn();
        }
        $status = [
            'connected' => true,
            'status' => 'connected',
            'state' => 'connected',
        ];
    } catch (PDOException $e) {
        $status = [
            'connected' => false,
            'status' => 'unavailable',
            'state' => 'ping_failed',
        ];
        portfolioLog('error', 'Database health ping failed.', [
            'sqlstate' => (string) $e->getCode(),
        ]);
    }

    return $status;
}
