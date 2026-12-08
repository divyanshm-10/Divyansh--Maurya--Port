<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_ADMIN')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

if (!defined('PORTFOLIO_APP')) {
    define('PORTFOLIO_APP', true);
}

require_once dirname(__DIR__, 2) . '/backend/config/app.php';
require_once dirname(__DIR__, 2) . '/backend/config/database.php';
require_once dirname(__DIR__, 2) . '/backend/helpers/admin.php';

getAppConfig();
sendAdminPageHeaders();

$sessionState = checkAdminSessionState();
if (!$sessionState['authenticated'] || $sessionState['user'] === null) {
    $query = $sessionState['expired'] ? '?expired=1' : '';
    header('Location: login.php' . $query);
    exit;
}

$currentAdmin = $sessionState['user'];
$adminCsrf = getAdminCsrfToken();
