<?php
declare(strict_types=1);

define('PORTFOLIO_APP', true);

require_once dirname(__DIR__) . '/backend/config/app.php';
require_once dirname(__DIR__) . '/backend/config/database.php';
require_once dirname(__DIR__) . '/backend/helpers/admin.php';

getAppConfig();
sendAdminPageHeaders();

$sessionState = checkAdminSessionState();
if ($sessionState['authenticated']) {
    header('Location: index.php');
    exit;
}

$errorMessage = '';
$infoMessage = '';
$identifierInput = '';

if (isset($_GET['expired']) && $_GET['expired'] === '1') {
    $infoMessage = 'Your admin session expired due to inactivity. Please sign in again.';
} elseif (isset($_GET['logged_out']) && $_GET['logged_out'] === '1') {
    $infoMessage = 'You have been signed out securely.';
}

$dbHealth = checkDatabaseHealth();
$dbReady = (bool) ($dbHealth['connected'] ?? false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifierInput = trim(str_replace("\0", '', (string) ($_POST['identifier'] ?? '')));
    $passwordInput = (string) ($_POST['password'] ?? '');
    $submittedCsrf = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;

    if (!verifyAdminCsrfToken($submittedCsrf)) {
        http_response_code(403);
        $errorMessage = 'Security verification failed. Please reload the page and try again.';
    } else {
        $rate = checkAdminLoginRateLimit();
        if (!$rate['allowed']) {
            http_response_code(429);
            $errorMessage = 'Too many failed sign-in attempts. Please wait a few minutes before trying again.';
        } else {
            $pdo = getDatabaseConnection();
            if (!$pdo instanceof PDO) {
                http_response_code(503);
                $errorMessage = 'Database service is currently unavailable. Please ensure WampServer MySQL 8.4.7 is running.';
            } else {
                $loginResult = attemptAdminLogin($pdo, $identifierInput, $passwordInput);
                if ($loginResult['success']) {
                    clearAdminLoginFailures();
                    header('Location: index.php');
                    exit;
                }
                recordAdminLoginFailure();
                http_response_code(401);
                $errorMessage = $loginResult['error'];
            }
        }
    }
}

$csrfToken = getAdminCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Sign In | Divyansh Portfolio</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="assets/admin.css">
  <script>
    try {
      if (localStorage.getItem('portfolioAdminTheme') === 'light') {
        document.documentElement.classList.add('light-theme');
      }
    } catch (e) {}
  </script>
</head>
<body class="login-body">
  <main class="login-shell">
    <div class="login-card">
      <div class="login-top-row">
        <div class="login-brand">
          <span class="brand-mark" aria-hidden="true">DM</span>
          <div>
            <h1>Portfolio Admin</h1>
            <p>Contact Inbox &amp; Message Console</p>
          </div>
        </div>
        <button type="button" class="icon-btn theme-btn" id="adminThemeToggle"
          aria-label="Switch color theme" aria-pressed="false">
          <i class="fas fa-moon" aria-hidden="true"></i>
          <i class="fas fa-sun" aria-hidden="true"></i>
        </button>
      </div>

      <div class="login-db-status <?= $dbReady ? 'is-ready' : 'is-pending' ?>">
        <span class="status-dot" aria-hidden="true"></span>
        <span><?= $dbReady ? 'WampServer MySQL 8.4 Connected' : 'Database Unavailable (Pending Local MySQL 8.4)' ?></span>
      </div>

      <?php if ($infoMessage !== ''): ?>
        <div class="alert alert-info" role="status"><?= e($infoMessage) ?></div>
      <?php endif; ?>

      <?php if ($errorMessage !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div>
      <?php endif; ?>

      <form action="login.php" method="POST" class="login-form" autocomplete="on">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div class="form-field">
          <label for="loginIdentifier">Username or Email</label>
          <input id="loginIdentifier" name="identifier" type="text" required autocomplete="username"
            value="<?= e($identifierInput) ?>" placeholder="Enter admin username or email">
        </div>

        <div class="form-field">
          <label for="loginPassword">Password</label>
          <div class="password-wrap">
            <input id="loginPassword" name="password" type="password" required autocomplete="current-password"
              placeholder="Enter admin password">
            <button type="button" class="password-toggle" id="togglePasswordBtn"
              aria-label="Show password" aria-pressed="false">
              <i class="fas fa-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
          <i class="fas fa-lock" aria-hidden="true"></i>
          <span>Sign In to Dashboard</span>
        </button>
      </form>

      <div class="login-footer">
        <a href="../index.html"><i class="fas fa-arrow-left" aria-hidden="true"></i>Back to Portfolio</a>
        <span class="login-cli-hint">Accounts provisioned via CLI only</span>
      </div>
    </div>
  </main>

  <script src="assets/admin.js"></script>
</body>
</html>
