<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_APP')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/helpers/contact.php';

const ADMIN_ALLOWED_STATUSES = ['new', 'read', 'replied', 'archived'];
const ADMIN_SESSION_IDLE_TTL = 1800;     // 30 minutes
const ADMIN_SESSION_ABSOLUTE_TTL = 28800; // 8 hours
const ADMIN_LOGIN_MAX_ATTEMPTS = 5;
const ADMIN_LOGIN_WINDOW_SECONDS = 900;   // 15 minutes

/**
 * Escapes any string safely for HTML output.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Emits strict admin security & cache-prevention headers for HTML views.
 */
function sendAdminPageHeaders(): void
{
    if (headers_sent()) {
        return;
    }

    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
}

/**
 * Starts a hardened, isolated PHP session for the admin dashboard.
 */
function startAdminSession(): void
{
    if (PHP_SAPI === 'cli' && !isset($_SERVER['REQUEST_METHOD'])) {
        return;
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    session_name('dm_portfolio_admin_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_start();
}

/**
 * Issues or returns the current admin session CSRF token.
 */
function getAdminCsrfToken(): string
{
    startAdminSession();

    $token = $_SESSION['admin_csrf_token'] ?? null;
    if (is_string($token) && strlen($token) === 64) {
        return $token;
    }

    $token = bin2hex(random_bytes(32));
    $_SESSION['admin_csrf_token'] = $token;
    return $token;
}

/**
 * Verifies an admin form CSRF token safely using hash_equals().
 */
function verifyAdminCsrfToken(?string $submittedToken): bool
{
    startAdminSession();

    if (!is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    $expected = $_SESSION['admin_csrf_token'] ?? null;
    if (!is_string($expected) || strlen($expected) !== 64) {
        return false;
    }

    return hash_equals($expected, trim($submittedToken));
}

/**
 * Destroys the active admin session and expires its cookie cleanly.
 */
function destroyAdminSession(): void
{
    startAdminSession();

    $_SESSION = [];

    if (PHP_SAPI !== 'cli' && ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?: '',
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Evaluates current admin authentication state and enforces idle/absolute expiration.
 *
 * @return array{authenticated: bool, expired: bool, user: ?array{id: int, username: string, email: string}}
 */
function checkAdminSessionState(?int $nowOverride = null): array
{
    startAdminSession();

    $auth = $_SESSION['admin_auth'] ?? null;
    if (!is_array($auth) || empty($auth['id']) || empty($auth['username'])) {
        return ['authenticated' => false, 'expired' => false, 'user' => null];
    }

    $now = $nowOverride ?? time();
    $loggedInAt = (int) ($auth['logged_in_at'] ?? 0);
    $lastActivity = (int) ($auth['last_activity'] ?? 0);

    if (
        $loggedInAt <= 0 ||
        $lastActivity <= 0 ||
        ($now - $lastActivity) > ADMIN_SESSION_IDLE_TTL ||
        ($now - $loggedInAt) > ADMIN_SESSION_ABSOLUTE_TTL
    ) {
        destroyAdminSession();
        return ['authenticated' => false, 'expired' => true, 'user' => null];
    }

    $_SESSION['admin_auth']['last_activity'] = $now;

    return [
        'authenticated' => true,
        'expired' => false,
        'user' => [
            'id' => (int) $auth['id'],
            'username' => (string) $auth['username'],
            'email' => (string) ($auth['email'] ?? ''),
        ],
    ];
}

function adminRateLimitPath(string $key): string
{
    $safe = preg_replace('/[^a-f0-9]/', '', strtolower($key)) ?: 'unknown';
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'ratelimit' . DIRECTORY_SEPARATOR . 'admin';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $htaccess = $dir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!file_exists($htaccess) && is_writable($dir)) {
        @file_put_contents($htaccess, "Require all denied\n");
    }
    return $dir . DIRECTORY_SEPARATOR . $safe . '.json';
}

function computeAdminRateLimitKey(?string $ipOverride = null): string
{
    return computeVisitorIpHash($ipOverride);
}

/**
 * Checks whether admin login is temporarily locked out due to repeated failures.
 *
 * @return array{allowed: bool, remaining: int, retry_after: int}
 */
function checkAdminLoginRateLimit(?string $ipOverride = null): array
{
    $file = adminRateLimitPath(computeAdminRateLimitKey($ipOverride));
    $now = time();

    if (!is_file($file)) {
        return ['allowed' => true, 'remaining' => ADMIN_LOGIN_MAX_ATTEMPTS, 'retry_after' => 0];
    }

    $raw = @file_get_contents($file);
    $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
    $attempts = is_array($decoded) ? array_values(array_filter(
        $decoded,
        static fn (mixed $ts): bool => is_int($ts) && $ts >= ($now - ADMIN_LOGIN_WINDOW_SECONDS)
    )) : [];

    if (count($attempts) >= ADMIN_LOGIN_MAX_ATTEMPTS) {
        $oldest = (int) min($attempts);
        return [
            'allowed' => false,
            'remaining' => 0,
            'retry_after' => max(1, ($oldest + ADMIN_LOGIN_WINDOW_SECONDS) - $now),
        ];
    }

    return [
        'allowed' => true,
        'remaining' => max(0, ADMIN_LOGIN_MAX_ATTEMPTS - count($attempts)),
        'retry_after' => 0,
    ];
}

function recordAdminLoginFailure(?string $ipOverride = null): void
{
    $file = adminRateLimitPath(computeAdminRateLimitKey($ipOverride));
    $now = time();

    $fp = @fopen($file, 'c+');
    if ($fp === false) {
        return;
    }

    try {
        if (!flock($fp, LOCK_EX)) {
            return;
        }
        $raw = stream_get_contents($fp);
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        $attempts = is_array($decoded) ? array_values(array_filter(
            $decoded,
            static fn (mixed $ts): bool => is_int($ts) && $ts >= ($now - ADMIN_LOGIN_WINDOW_SECONDS)
        )) : [];

        $attempts[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($attempts) ?: '[]');
        fflush($fp);
        flock($fp, LOCK_UN);
    } finally {
        fclose($fp);
    }
}

function clearAdminLoginFailures(?string $ipOverride = null): void
{
    $file = adminRateLimitPath(computeAdminRateLimitKey($ipOverride));
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Authenticates an admin user using prepared statements and password_verify().
 * Regenerates session ID on success and never exposes password hashes.
 *
 * @return array{success: bool, error: string, user: ?array{id: int, username: string, email: string}}
 */
function attemptAdminLogin(PDO $pdo, string $identifier, string $password): array
{
    $cleanId = trim(str_replace("\0", '', $identifier));
    if ($cleanId === '' || $password === '') {
        return [
            'success' => false,
            'error' => 'Invalid credentials. Please verify your username/email and password.',
            'user' => null,
        ];
    }

    $stmt = $pdo->prepare(
        'SELECT id, username, email, password_hash
         FROM admin_users
         WHERE username = :ident_user OR email = :ident_email
         LIMIT 1'
    );
    $stmt->execute([
        ':ident_user' => $cleanId,
        ':ident_email' => strtolower($cleanId),
    ]);
    $row = $stmt->fetch();

    $valid = is_array($row)
        && isset($row['password_hash'])
        && password_verify($password, (string) $row['password_hash']);

    if (is_array($row)) {
        unset($row['password_hash']);
    }

    if (!$valid) {
        portfolioLog('warning', 'Failed admin login attempt.');
        return [
            'success' => false,
            'error' => 'Invalid credentials. Please verify your username/email and password.',
            'user' => null,
        ];
    }

    $adminId = (int) $row['id'];
    $updateStmt = $pdo->prepare('UPDATE admin_users SET last_login = CURRENT_TIMESTAMP WHERE id = :id');
    $updateStmt->execute([':id' => $adminId]);

    startAdminSession();
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $now = time();
    $_SESSION['admin_auth'] = [
        'id' => $adminId,
        'username' => (string) $row['username'],
        'email' => (string) $row['email'],
        'logged_in_at' => $now,
        'last_activity' => $now,
    ];
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));

    portfolioLog('info', 'Admin login succeeded.', ['admin_id' => $adminId]);

    return [
        'success' => true,
        'error' => '',
        'user' => [
            'id' => $adminId,
            'username' => (string) $row['username'],
            'email' => (string) $row['email'],
        ],
    ];
}

/**
 * Fetches live message counts directly from contact_messages.
 *
 * @return array{total: int, new: int, read: int, replied: int, archived: int}
 */
function getContactMessageStats(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END), 0) AS new_count,
            COALESCE(SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END), 0) AS read_count,
            COALESCE(SUM(CASE WHEN status = 'replied' THEN 1 ELSE 0 END), 0) AS replied_count,
            COALESCE(SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END), 0) AS archived_count
         FROM contact_messages"
    );
    $row = $stmt !== false ? $stmt->fetch() : false;

    if (!is_array($row)) {
        return ['total' => 0, 'new' => 0, 'read' => 0, 'replied' => 0, 'archived' => 0];
    }

    return [
        'total' => (int) ($row['total'] ?? 0),
        'new' => (int) ($row['new_count'] ?? 0),
        'read' => (int) ($row['read_count'] ?? 0),
        'replied' => (int) ($row['replied_count'] ?? 0),
        'archived' => (int) ($row['archived_count'] ?? 0),
    ];
}

/**
 * Lists contact messages with prepared-statement search, status filter, and pagination.
 *
 * @return array{
 *   items: list<array<string, mixed>>,
 *   total: int,
 *   page: int,
 *   per_page: int,
 *   total_pages: int
 * }
 */
function listContactMessages(
    PDO $pdo,
    string $search = '',
    string $statusFilter = 'all',
    int $page = 1,
    int $perPage = 10
): array {
    $cleanSearch = trim(str_replace("\0", '', $search));
    $cleanStatus = in_array($statusFilter, ADMIN_ALLOWED_STATUSES, true) ? $statusFilter : 'all';
    $safePage = max(1, $page);
    $safePerPage = max(1, min(50, $perPage));

    $whereParts = [];
    $params = [];

    if ($cleanStatus !== 'all') {
        $whereParts[] = 'status = :status_filter';
        $params[':status_filter'] = $cleanStatus;
    }

    if ($cleanSearch !== '') {
        $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanSearch);
        $likeVal = '%' . $escapedSearch . '%';
        $whereParts[] = "(name LIKE :q_name ESCAPE '\\' OR email LIKE :q_email ESCAPE '\\' OR subject LIKE :q_subject ESCAPE '\\')";
        $params[':q_name'] = $likeVal;
        $params[':q_email'] = $likeVal;
        $params[':q_subject'] = $likeVal;
    }

    $whereSql = $whereParts !== [] ? ('WHERE ' . implode(' AND ', $whereParts)) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages {$whereSql}");
    foreach ($params as $key => $val) {
        $countStmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    $countStmt->execute();
    $total = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($total / $safePerPage));
    if ($safePage > $totalPages) {
        $safePage = $totalPages;
    }
    $offset = ($safePage - 1) * $safePerPage;

    $dataSql = "SELECT id, name, email, subject, message, status, created_at, updated_at
                FROM contact_messages
                {$whereSql}
                ORDER BY created_at DESC, id DESC
                LIMIT :limit_rows OFFSET :offset_rows";

    $dataStmt = $pdo->prepare($dataSql);
    foreach ($params as $key => $val) {
        $dataStmt->bindValue($key, $val, PDO::PARAM_STR);
    }
    $dataStmt->bindValue(':limit_rows', $safePerPage, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset_rows', $offset, PDO::PARAM_INT);
    $dataStmt->execute();
    $items = $dataStmt->fetchAll();

    return [
        'items' => is_array($items) ? $items : [],
        'total' => $total,
        'page' => $safePage,
        'per_page' => $safePerPage,
        'total_pages' => $totalPages,
    ];
}

/**
 * Fetches a single contact message by positive integer ID.
 *
 * @return array<string, mixed>|null
 */
function getContactMessageById(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id, name, email, subject, message, ip_hash, status, created_at, updated_at
         FROM contact_messages
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch();

    return is_array($row) ? $row : null;
}

/**
 * Updates a contact message status after validating both ID and status enum.
 */
function updateContactMessageStatus(PDO $pdo, int $id, string $newStatus): bool
{
    if ($id <= 0 || !in_array($newStatus, ADMIN_ALLOWED_STATUSES, true)) {
        return false;
    }

    $stmt = $pdo->prepare(
        'UPDATE contact_messages SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
    );
    $stmt->bindValue(':status', $newStatus, PDO::PARAM_STR);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}

/**
 * Deletes a contact message by positive integer ID.
 */
function deleteContactMessage(PDO $pdo, int $id): bool
{
    if ($id <= 0) {
        return false;
    }

    $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}
