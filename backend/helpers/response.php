<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_APP')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

function sendSecurityAndJsonHeaders(): void
{
    if (headers_sent()) {
        return;
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * Emits a standardized JSON API response and terminates execution cleanly.
 *
 * @param array<string, mixed> $data
 * @param array<string, mixed> $extraTopLevel
 */
function sendJsonResponse(
    bool $success,
    string $message,
    array $data = [],
    int $statusCode = 200,
    array $extraTopLevel = []
): never {
    sendSecurityAndJsonHeaders();
    http_response_code($statusCode);

    $payload = array_merge(
        [
            'success' => $success,
            'message' => $message,
        ],
        $extraTopLevel,
        [
            'data' => $data === [] ? (object) [] : $data,
        ]
    );

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'HEAD') {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        echo $json !== false ? $json : '{"success":false,"message":"Response encoding failed","data":{}}';
    }

    exit;
}

/**
 * @param array<string, mixed> $data
 * @param array<string, mixed> $extraTopLevel
 */
function sendSuccessResponse(
    string $message = 'Request completed successfully',
    array $data = [],
    int $statusCode = 200,
    array $extraTopLevel = []
): never {
    sendJsonResponse(true, $message, $data, $statusCode, $extraTopLevel);
}

/**
 * @param array<string, mixed> $data
 * @param array<string, mixed> $extraTopLevel
 */
function sendErrorResponse(
    string $message = 'Request could not be completed',
    int $statusCode = 400,
    array $data = [],
    array $extraTopLevel = []
): never {
    sendJsonResponse(false, $message, $data, $statusCode, $extraTopLevel);
}

/**
 * Validates HTTP method against an allowed allowlist; sends 405 Method Not Allowed otherwise.
 *
 * @param string|list<string> $allowedMethods
 */
function requireRequestMethod(string|array $allowedMethods): void
{
    if (PHP_SAPI === 'cli' && !isset($_SERVER['REQUEST_METHOD'])) {
        return;
    }

    $allowed = array_map(
        static fn (string $m): string => strtoupper(trim($m)),
        is_array($allowedMethods) ? $allowedMethods : [$allowedMethods]
    );

    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, $allowed, true)) {
        if (!headers_sent()) {
            header('Allow: ' . implode(', ', $allowed));
        }
        sendErrorResponse('Method not allowed', 405, ['allowed_methods' => $allowed]);
    }
}

/**
 * Ensures uncaught runtime errors never leak stack traces, paths, or database secrets.
 */
function registerSafeApiExceptionHandler(): void
{
    ini_set('display_errors', '0');

    set_exception_handler(static function (Throwable $e): never {
        if (function_exists('portfolioLog')) {
            portfolioLog('error', 'Unhandled API exception.', [
                'type' => $e::class,
                'code' => (string) $e->getCode(),
            ]);
        }

        sendErrorResponse('An unexpected server error occurred.', 500);
    });
}
