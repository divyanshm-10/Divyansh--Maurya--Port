<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_ADMIN')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

$pageTitle = $pageTitle ?? 'Admin Dashboard';
$activeNav = $activeNav ?? 'overview';
$adminUsername = $currentAdmin['username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle) ?> | Divyansh Portfolio Admin</title>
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
<body>
  <a href="#adminMain" class="skip-link">Skip to dashboard content</a>

  <div class="admin-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="admin-main-wrap">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <button type="button" class="icon-btn mobile-nav-toggle" id="sidebarToggleBtn"
            aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="adminSidebar">
            <i class="fas fa-bars" aria-hidden="true"></i>
          </button>
          <div>
            <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
            <p class="topbar-sub">Portfolio Contact &amp; Inbox Administration</p>
          </div>
        </div>
        <div class="admin-topbar-right">
          <button type="button" class="icon-btn theme-btn" id="adminThemeToggle"
            aria-label="Switch color theme" aria-pressed="false">
            <i class="fas fa-moon" aria-hidden="true"></i>
            <i class="fas fa-sun" aria-hidden="true"></i>
          </button>
          <span class="admin-user-pill" title="Signed in administrator">
            <i class="fas fa-user-shield" aria-hidden="true"></i>
            <span><?= e($adminUsername) ?></span>
          </span>
        </div>
      </header>

      <main id="adminMain" class="admin-main">
