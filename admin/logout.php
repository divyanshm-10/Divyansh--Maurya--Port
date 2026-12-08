<?php
declare(strict_types=1);

define('PORTFOLIO_APP', true);

require_once dirname(__DIR__) . '/backend/config/app.php';
require_once dirname(__DIR__) . '/backend/helpers/admin.php';

getAppConfig();
sendAdminPageHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
    if (verifyAdminCsrfToken($submittedCsrf)) {
        destroyAdminSession();
        header('Location: login.php?logged_out=1');
        exit;
    }
}

$sessionState = checkAdminSessionState();
header('Location: ' . ($sessionState['authenticated'] ? 'index.php' : 'login.php'));
exit;
