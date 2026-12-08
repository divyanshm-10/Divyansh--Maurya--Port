<?php
declare(strict_types=1);

define('PORTFOLIO_APP', true);

require_once dirname(__DIR__) . '/backend/config/app.php';
require_once dirname(__DIR__) . '/backend/helpers/response.php';
require_once dirname(__DIR__) . '/backend/config/database.php';
require_once dirname(__DIR__) . '/backend/helpers/contact.php';

registerSafeApiExceptionHandler();
requireRequestMethod('POST');

getAppConfig();

// 1. Validate same-origin Host / Origin headers
if (!verifySameOriginRequest()) {
    portfolioLog('warning', 'Blocked cross-origin contact form submission attempt.');
    sendErrorResponse('Cross-origin requests are not permitted.', 403);
}

// 2. Validate Content-Type header
$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
if (!str_contains($contentType, 'application/json')) {
    sendErrorResponse('Content-Type must be application/json.', 415);
}

// 3. Enforce reasonable raw body size limit (32 KB) and parse JSON strictly
$rawBody = file_get_contents('php://input', false, null, 0, 32769);
if ($rawBody === false || strlen($rawBody) > 32768) {
    sendErrorResponse('Request payload is too large.', 413);
}

try {
    $payload = json_decode($rawBody, true, 16, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    sendErrorResponse('Invalid JSON payload.', 400);
}

if (!is_array($payload) || array_is_list($payload)) {
    sendErrorResponse('JSON body must be an object.', 400);
}

// 4. Verify session-bound CSRF token
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? (is_string($payload['_csrf'] ?? null) ? $payload['_csrf'] : null);
if (!verifyContactCsrfToken(is_string($csrfToken) ? $csrfToken : null)) {
    sendErrorResponse('Security token is missing or expired. Please refresh and try again.', 403, [
        'code' => 'csrf_invalid',
    ]);
}

// 5. Rate-limit by hashed IP prior to database operations
$ipHash = computeVisitorIpHash();
$rate = checkAndConsumeContactRateLimit($ipHash, 5, 600);
if (!$rate['allowed']) {
    if (!headers_sent()) {
        header('Retry-After: ' . $rate['retry_after']);
    }
    portfolioLog('warning', 'Contact form rate limit exceeded.', ['retry_after' => $rate['retry_after']]);
    sendErrorResponse(
        'Too many submissions from your connection. Please wait a few minutes and try again.',
        429,
        ['retry_after' => $rate['retry_after']]
    );
}

// 6. Validate & sanitize payload (including honeypot check)
$validation = validateContactPayload($payload);
if ($validation['honeypot']) {
    portfolioLog('warning', 'Contact submission rejected by honeypot check.');
    sendErrorResponse('Submission could not be processed.', 400);
}

if (!$validation['valid']) {
    $firstError = reset($validation['errors']);
    sendErrorResponse(
        is_string($firstError) ? $firstError : 'Please fix the highlighted form errors.',
        422,
        ['errors' => $validation['errors']]
    );
}

$cleanData = $validation['data'];

// 7. Connect to WampServer MySQL 8.4.7 via reusable PDO helper (version guard enforced)
$pdo = getDatabaseConnection();
if (!$pdo instanceof PDO) {
    sendErrorResponse(
        'The message service is temporarily unavailable. Please email me directly at divyanshm989@gmail.com.',
        503,
        ['code' => 'database_unavailable']
    );
}

// 8. Prevent duplicate submissions & persist using prepared statements
try {
    if (isDuplicateRecentSubmission($pdo, $cleanData['email'], $cleanData['subject'], $cleanData['message'], 600)) {
        sendErrorResponse(
            'A matching message was already submitted recently. Please wait before sending it again.',
            409,
            ['code' => 'duplicate_submission']
        );
    }

    $recordId = insertContactMessage($pdo, $cleanData, $ipHash);

    portfolioLog('info', 'Contact message stored successfully.', ['message_id' => $recordId]);

    sendSuccessResponse(
        'Thank you! Your message has been sent successfully.',
        [
            'id' => $recordId,
            'status' => 'new',
        ],
        201
    );
} catch (PDOException $e) {
    portfolioLog('error', 'Failed to store contact message.', [
        'sqlstate' => (string) $e->getCode(),
    ]);
    sendErrorResponse(
        'Unable to save your message right now. Please try again later or email divyanshm989@gmail.com.',
        500
    );
}
