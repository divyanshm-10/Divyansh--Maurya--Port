<?php
declare(strict_types=1);

/**
 * CLI-only utility to provision an admin user securely in WampServer MySQL 8.4.7.
 * Public HTTP execution is strictly blocked.
 *
 * Usage:
 *   php backend/cli/create-admin.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden: CLI execution only.');
}

define('PORTFOLIO_APP', true);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';

getAppConfig();

function cliReadLine(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    $line = fgets(STDIN);
    return $line === false ? '' : trim($line);
}

function cliReadPassword(string $prompt): string
{
    if (stripos(PHP_OS_FAMILY, 'Windows') !== false) {
        fwrite(STDOUT, $prompt . ' ');
        $psCmd = 'powershell -NoProfile -Command "$p = Read-Host -AsSecureString; '
            . '[Runtime.InteropServices.Marshal]::PtrToStringAuto('
            . '[Runtime.InteropServices.Marshal]::SecureStringToBSTR($p))"';
        $output = shell_exec($psCmd);
        fwrite(STDOUT, PHP_EOL);
        return is_string($output) ? trim($output, "\r\n") : '';
    }

    fwrite(STDOUT, $prompt . ' ');
    system('stty -echo');
    $line = fgets(STDIN);
    system('stty echo');
    fwrite(STDOUT, PHP_EOL);
    return $line === false ? '' : trim($line, "\r\n");
}

fwrite(STDOUT, "=== Portfolio Admin User Setup (CLI Only) ===" . PHP_EOL);

$pdo = getDatabaseConnection();
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "Error: WampServer MySQL 8.4.7 database connection is unavailable." . PHP_EOL);
    fwrite(STDERR, "Ensure wampmysqld64 is running, database/admin_schema.sql is imported, and .env is configured." . PHP_EOL);
    exit(1);
}

$username = cliReadLine('Admin username (3-60 chars, letters/numbers/._-): ');
if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) {
    fwrite(STDERR, "Error: Invalid username format." . PHP_EOL);
    exit(1);
}

$email = strtolower(cliReadLine('Admin email: '));
if ($email === '' || strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Error: Invalid email address." . PHP_EOL);
    exit(1);
}

$password = cliReadPassword('Admin password (min 12 chars, upper/lower/digit/symbol recommended):');
$confirm = cliReadPassword('Confirm password:');

if ($password !== $confirm) {
    fwrite(STDERR, "Error: Passwords do not match." . PHP_EOL);
    exit(1);
}

if (strlen($password) < 10) {
    fwrite(STDERR, "Error: Password must be at least 10 characters long." . PHP_EOL);
    exit(1);
}

try {
    $check = $pdo->prepare('SELECT id FROM admin_users WHERE username = :username OR email = :email LIMIT 1');
    $check->execute([
        ':username' => $username,
        ':email' => $email,
    ]);

    if ($check->fetch() !== false) {
        fwrite(STDERR, "Error: An admin user with that username or email already exists." . PHP_EOL);
        exit(1);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        'INSERT INTO admin_users (username, email, password_hash) VALUES (:username, :email, :password_hash)'
    );
    $insert->execute([
        ':username' => $username,
        ':email' => $email,
        ':password_hash' => $hash,
    ]);

    $id = (int) $pdo->lastInsertId();
    portfolioLog('info', 'Admin user created via CLI.', ['admin_id' => $id, 'username' => $username]);
    fwrite(STDOUT, "Success: Admin user '{$username}' created with ID {$id}." . PHP_EOL);
    exit(0);
} catch (PDOException $e) {
    portfolioLog('error', 'CLI admin creation failed.', ['sqlstate' => (string) $e->getCode()]);
    fwrite(STDERR, "Error: Failed to create admin user in database." . PHP_EOL);
    exit(1);
}
