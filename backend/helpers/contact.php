<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_APP')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

require_once dirname(__DIR__) . '/config/app.php';

/**
 * Starts a hardened session for same-origin CSRF token verification.
 */
function startContactSession(): void
{
    if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    session_name('dm_portfolio_sid');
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
 * Generates or reuses a valid CSRF token bound to the current visitor session.
 *
 * @return array{token: string, expires_in: int}
 */
function issueContactCsrfToken(int $ttlSeconds = 7200): array
{
    startContactSession();

    $now = time();
    $existing = $_SESSION['contact_csrf_token'] ?? null;
    $expiresAt = (int) ($_SESSION['contact_csrf_expires'] ?? 0);

    if (is_string($existing) && strlen($existing) === 64 && $expiresAt > ($now + 300)) {
        return [
            'token' => $existing,
            'expires_in' => $expiresAt - $now,
        ];
    }

    $token = bin2hex(random_bytes(32));
    $_SESSION['contact_csrf_token'] = $token;
    $_SESSION['contact_csrf_expires'] = $now + $ttlSeconds;

    return [
        'token' => $token,
        'expires_in' => $ttlSeconds,
    ];
}

function verifyContactCsrfToken(?string $submittedToken): bool
{
    startContactSession();

    if (!is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    $sessionToken = $_SESSION['contact_csrf_token'] ?? null;
    $expiresAt = (int) ($_SESSION['contact_csrf_expires'] ?? 0);

    if (!is_string($sessionToken) || $sessionToken === '' || $expiresAt < time()) {
        return false;
    }

    return hash_equals($sessionToken, trim($submittedToken));
}

/**
 * Validates same-origin Origin / Referer headers when supplied by browsers.
 */
function verifySameOriginRequest(): bool
{
    $hostHeader = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    $serverHost = strtolower((string) preg_replace('/:\d+$/', '', $hostHeader));
    if ($serverHost === '') {
        return true;
    }

    $allowedHosts = [$serverHost];
    $appUrlHost = parse_url((string) portfolioEnv('APP_URL', ''), PHP_URL_HOST);
    if (is_string($appUrlHost) && $appUrlHost !== '') {
        $allowedHosts[] = strtolower($appUrlHost);
    }

    $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin !== '') {
        if ($origin === 'null') {
            return false;
        }
        $originHost = parse_url($origin, PHP_URL_HOST);
        return is_string($originHost) && in_array(strtolower($originHost), $allowedHosts, true);
    }

    $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    if ($referer !== '') {
        $refererHost = parse_url($referer, PHP_URL_HOST);
        return is_string($refererHost) && in_array(strtolower($refererHost), $allowedHosts, true);
    }

    return true;
}

/**
 * Computes a salted 64-character SHA-256 hash of the client IP address.
 */
function computeVisitorIpHash(?string $ipOverride = null): string
{
    $ip = $ipOverride ?? (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $envKey = (string) portfolioEnv('APP_KEY', '');
    $salt = ($envKey !== '' && $envKey !== 'CHANGE_TO_RANDOM_64_CHAR_HEX_STRING')
        ? $envKey
        : ('dm-portfolio-' . dirname(__DIR__, 2));

    return hash_hmac('sha256', trim($ip), $salt);
}

/**
 * File-backed per-IP sliding-window rate limiter under backend/logs/ratelimit/.
 *
 * @return array{allowed: bool, remaining: int, retry_after: int}
 */
function checkAndConsumeContactRateLimit(
    string $ipHash,
    int $maxRequests = 5,
    int $windowSeconds = 600
): array {
    $safeKey = preg_replace('/[^a-f0-9]/', '', strtolower($ipHash)) ?: 'unknown';
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'ratelimit';

    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }

    $htaccessPath = $dir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!file_exists($htaccessPath) && is_writable($dir)) {
        @file_put_contents($htaccessPath, "Require all denied\n");
    }

    $file = $dir . DIRECTORY_SEPARATOR . $safeKey . '.json';
    $now = time();

    $fp = @fopen($file, 'c+');
    if ($fp === false) {
        return ['allowed' => true, 'remaining' => $maxRequests, 'retry_after' => 0];
    }

    try {
        if (!flock($fp, LOCK_EX)) {
            return ['allowed' => true, 'remaining' => $maxRequests, 'retry_after' => 0];
        }

        $raw = stream_get_contents($fp);
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        $timestamps = is_array($decoded) ? array_values(array_filter(
            $decoded,
            static fn (mixed $ts): bool => is_int($ts) && $ts >= ($now - $windowSeconds)
        )) : [];

        if (count($timestamps) >= $maxRequests) {
            $oldest = (int) min($timestamps);
            $retryAfter = max(1, ($oldest + $windowSeconds) - $now);
            flock($fp, LOCK_UN);
            return ['allowed' => false, 'remaining' => 0, 'retry_after' => $retryAfter];
        }

        $timestamps[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($timestamps) ?: '[]');
        fflush($fp);
        flock($fp, LOCK_UN);

        return [
            'allowed' => true,
            'remaining' => max(0, $maxRequests - count($timestamps)),
            'retry_after' => 0,
        ];
    } finally {
        fclose($fp);
    }
}

/**
 * Strips null bytes and trims whitespace cleanly.
 */
function sanitizeContactString(mixed $value): string
{
    if (!is_string($value)) {
        return '';
    }

    $clean = str_replace("\0", '', $value);
    return trim($clean);
}

/**
 * Validates and normalizes contact form input server-side.
 *
 * @param array<string, mixed> $payload
 * @return array{
 *   valid: bool,
 *   honeypot: bool,
 *   data: array{name: string, email: string, subject: string, message: string},
 *   errors: array<string, string>
 * }
 */
function validateContactPayload(array $payload): array
{
    $honeypotVal = sanitizeContactString($payload['website'] ?? '');
    if ($honeypotVal !== '') {
        return [
            'valid' => false,
            'honeypot' => true,
            'data' => ['name' => '', 'email' => '', 'subject' => '', 'message' => ''],
            'errors' => ['form' => 'Submission could not be processed.'],
        ];
    }

    $name = sanitizeContactString($payload['name'] ?? '');
    $email = sanitizeContactString($payload['email'] ?? '');
    $subject = sanitizeContactString($payload['subject'] ?? '');
    $message = sanitizeContactString($payload['message'] ?? '');

    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Please enter your name.';
    } elseif (preg_match('/[\r\n]/', $name)) {
        $errors['name'] = 'Name cannot contain line breaks.';
    } elseif (mb_strlen($name, 'UTF-8') < 2) {
        $errors['name'] = 'Name must be at least 2 characters.';
    } elseif (mb_strlen($name, 'UTF-8') > 100) {
        $errors['name'] = 'Name must not exceed 100 characters.';
    }

    if ($email === '') {
        $errors['email'] = 'Please enter your email address.';
    } elseif (preg_match('/[\r\n]/', $email)) {
        $errors['email'] = 'Email address cannot contain line breaks.';
    } elseif (mb_strlen($email, 'UTF-8') > 150) {
        $errors['email'] = 'Email address must not exceed 150 characters.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($subject === '') {
        $errors['subject'] = 'Please enter a subject.';
    } elseif (preg_match('/[\r\n]/', $subject)) {
        $errors['subject'] = 'Subject cannot contain line breaks.';
    } elseif (mb_strlen($subject, 'UTF-8') < 3) {
        $errors['subject'] = 'Subject must be at least 3 characters.';
    } elseif (mb_strlen($subject, 'UTF-8') > 200) {
        $errors['subject'] = 'Subject must not exceed 200 characters.';
    }

    if ($message === '') {
        $errors['message'] = 'Please enter a message.';
    } elseif (mb_strlen($message, 'UTF-8') < 10) {
        $errors['message'] = 'Message must be at least 10 characters.';
    } elseif (mb_strlen($message, 'UTF-8') > 4000) {
        $errors['message'] = 'Message must not exceed 4000 characters.';
    }

    return [
        'valid' => $errors === [],
        'honeypot' => false,
        'data' => [
            'name' => $name,
            'email' => strtolower($email),
            'subject' => $subject,
            'message' => $message,
        ],
        'errors' => $errors,
    ];
}

/**
 * Checks whether an identical contact message from the same email was submitted recently.
 */
function isDuplicateRecentSubmission(
    PDO $pdo,
    string $email,
    string $subject,
    string $message,
    int $windowSeconds = 600
): bool {
    $stmt = $pdo->prepare(
        'SELECT subject, message, created_at FROM contact_messages WHERE email = :email ORDER BY id DESC LIMIT 5'
    );
    $stmt->execute([':email' => $email]);
    $rows = $stmt->fetchAll();

    $cutoff = time() - $windowSeconds;
    foreach ($rows as $row) {
        $createdTs = isset($row['created_at']) ? strtotime((string) $row['created_at']) : false;
        if ($createdTs !== false && $createdTs < $cutoff) {
            continue;
        }
        if (
            isset($row['subject'], $row['message']) &&
            (string) $row['subject'] === $subject &&
            (string) $row['message'] === $message
        ) {
            return true;
        }
    }

    return false;
}

/**
 * Persists a validated contact message using a parameterized PDO prepared statement.
 *
 * @param array{name: string, email: string, subject: string, message: string} $cleanData
 */
function insertContactMessage(PDO $pdo, array $cleanData, ?string $ipHash = null): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO contact_messages (name, email, subject, message, ip_hash, status)
         VALUES (:name, :email, :subject, :message, :ip_hash, :status)'
    );

    $stmt->execute([
        ':name' => $cleanData['name'],
        ':email' => $cleanData['email'],
        ':subject' => $cleanData['subject'],
        ':message' => $cleanData['message'],
        ':ip_hash' => $ipHash,
        ':status' => 'new',
    ]);

    return (int) $pdo->lastInsertId();
}
