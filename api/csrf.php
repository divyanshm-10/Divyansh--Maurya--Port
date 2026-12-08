<?php
declare(strict_types=1);

define('PORTFOLIO_APP', true);

require_once dirname(__DIR__) . '/backend/config/app.php';
require_once dirname(__DIR__) . '/backend/helpers/response.php';
require_once dirname(__DIR__) . '/backend/helpers/contact.php';

registerSafeApiExceptionHandler();
requireRequestMethod(['GET', 'HEAD']);

getAppConfig();
$csrf = issueContactCsrfToken();

sendSuccessResponse(
    'CSRF token issued',
    [
        'csrf_token' => $csrf['token'],
        'expires_in' => $csrf['expires_in'],
    ],
    200
);
