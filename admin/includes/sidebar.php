<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_ADMIN')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}
?>
<div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Admin navigation">
  <div class="sidebar-brand">
    <span class="brand-mark" aria-hidden="true">DM</span>
    <div>
      <div class="brand-title">Divyansh Admin</div>
      <div class="brand-sub">Portfolio Backend</div>
    </div>
  </div>

  <nav class="sidebar-nav" aria-label="Dashboard sections">
    <a href="index.php" class="nav-link <?= $activeNav === 'overview' ? 'active' : '' ?>"
      <?= $activeNav === 'overview' ? 'aria-current="page"' : '' ?>>
      <i class="fas fa-gauge-high" aria-hidden="true"></i>
      <span>Overview</span>
    </a>
    <a href="messages.php" class="nav-link <?= $activeNav === 'messages' ? 'active' : '' ?>"
      <?= $activeNav === 'messages' ? 'aria-current="page"' : '' ?>>
      <i class="fas fa-inbox" aria-hidden="true"></i>
      <span>Messages</span>
    </a>
    <a href="../index.html" class="nav-link" target="_blank" rel="noopener noreferrer">
      <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
      <span>Public Portfolio</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <form action="logout.php" method="POST" class="logout-form">
      <input type="hidden" name="_csrf" value="<?= e($adminCsrf ?? '') ?>">
      <button type="submit" class="btn btn-outline btn-block">
        <i class="fas fa-right-from-bracket" aria-hidden="true"></i>
        <span>Sign Out</span>
      </button>
    </form>
  </div>
</aside>
