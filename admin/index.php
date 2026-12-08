<?php
declare(strict_types=1);

define('PORTFOLIO_ADMIN', true);
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Dashboard Overview';
$activeNav = 'overview';

$pdo = getDatabaseConnection();
$dbConnected = $pdo instanceof PDO;

$stats = null;
$recentMessages = [];
$dbErrorNote = '';

if ($dbConnected) {
    try {
        $stats = getContactMessageStats($pdo);
        $recent = listContactMessages($pdo, '', 'all', 1, 6);
        $recentMessages = $recent['items'];
    } catch (PDOException $e) {
        portfolioLog('error', 'Admin overview query failed.', ['sqlstate' => (string) $e->getCode()]);
        $dbErrorNote = 'Unable to query contact_messages table. Confirm database/schema.sql has been imported.';
        $stats = null;
    }
}

require __DIR__ . '/includes/header.php';
?>

<?php if (!$dbConnected): ?>
  <section class="alert alert-warning" role="status">
    <i class="fas fa-database" aria-hidden="true"></i>
    <div>
      <strong>Database connection unavailable.</strong>
      <span>WampServer MySQL 8.4.7 is currently offline or unconfigured. Live message statistics will appear once connected.</span>
    </div>
  </section>
<?php elseif ($dbErrorNote !== ''): ?>
  <section class="alert alert-error" role="alert">
    <i class="fas fa-circle-exclamation" aria-hidden="true"></i>
    <div><?= e($dbErrorNote) ?></div>
  </section>
<?php endif; ?>

<section class="stats-grid" aria-label="Contact message statistics">
  <article class="stat-card">
    <div class="stat-head">
      <span class="stat-label">Total Messages</span>
      <span class="stat-icon stat-icon--total" aria-hidden="true"><i class="fas fa-envelope-open-text"></i></span>
    </div>
    <div class="stat-value"><?= $stats !== null ? e($stats['total']) : '—' ?></div>
    <div class="stat-meta">All stored inquiries</div>
  </article>

  <article class="stat-card">
    <div class="stat-head">
      <span class="stat-label">New</span>
      <span class="stat-icon stat-icon--new" aria-hidden="true"><i class="fas fa-sparkles"></i></span>
    </div>
    <div class="stat-value"><?= $stats !== null ? e($stats['new']) : '—' ?></div>
    <div class="stat-meta">Awaiting review</div>
  </article>

  <article class="stat-card">
    <div class="stat-head">
      <span class="stat-label">Read</span>
      <span class="stat-icon stat-icon--read" aria-hidden="true"><i class="fas fa-eye"></i></span>
    </div>
    <div class="stat-value"><?= $stats !== null ? e($stats['read']) : '—' ?></div>
    <div class="stat-meta">Reviewed inquiries</div>
  </article>

  <article class="stat-card">
    <div class="stat-head">
      <span class="stat-label">Replied</span>
      <span class="stat-icon stat-icon--replied" aria-hidden="true"><i class="fas fa-reply"></i></span>
    </div>
    <div class="stat-value"><?= $stats !== null ? e($stats['replied']) : '—' ?></div>
    <div class="stat-meta">Follow-up sent</div>
  </article>

  <article class="stat-card">
    <div class="stat-head">
      <span class="stat-label">Archived</span>
      <span class="stat-icon stat-icon--archived" aria-hidden="true"><i class="fas fa-box-archive"></i></span>
    </div>
    <div class="stat-value"><?= $stats !== null ? e($stats['archived']) : '—' ?></div>
    <div class="stat-meta">Closed &amp; archived</div>
  </article>
</section>

<section class="panel-card" aria-label="Recent contact messages">
  <div class="panel-header">
    <div>
      <h2>Recent Contact Messages</h2>
      <p>Latest inquiries submitted through the public portfolio form.</p>
    </div>
    <a href="messages.php" class="btn btn-primary btn-sm">
      <span>Manage All Messages</span>
      <i class="fas fa-arrow-right" aria-hidden="true"></i>
    </a>
  </div>

  <?php if (!$dbConnected || $dbErrorNote !== ''): ?>
    <div class="empty-state">
      <i class="fas fa-server" aria-hidden="true"></i>
      <h3>Waiting for MySQL 8.4 Connection</h3>
      <p>Start WampServer MySQL 8.4.7, import <code>database/schema.sql</code> and <code>database/admin_schema.sql</code>, and configure <code>.env</code> to view live messages.</p>
    </div>
  <?php elseif ($recentMessages === []): ?>
    <div class="empty-state">
      <i class="fas fa-inbox" aria-hidden="true"></i>
      <h3>No Contact Messages Yet</h3>
      <p>Messages submitted from the portfolio contact form will appear here automatically.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Sender</th>
            <th>Subject</th>
            <th>Status</th>
            <th>Received</th>
            <th class="col-actions">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentMessages as $msg): ?>
            <tr>
              <td>
                <div class="cell-primary"><?= e($msg['name']) ?></div>
                <div class="cell-secondary"><?= e($msg['email']) ?></div>
              </td>
              <td><?= e($msg['subject']) ?></td>
              <td><span class="status-badge status-<?= e($msg['status']) ?>"><?= e(ucfirst((string) $msg['status'])) ?></span></td>
              <td class="cell-mono"><?= e($msg['created_at']) ?></td>
              <td class="col-actions">
                <a href="message-view.php?id=<?= e($msg['id']) ?>" class="btn btn-outline btn-sm">View</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
