<?php
declare(strict_types=1);

define('PORTFOLIO_ADMIN', true);
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Message Details';
$activeNav = 'messages';

$messageId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!is_int($messageId) || $messageId <= 0) {
    $postId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $messageId = is_int($postId) && $postId > 0 ? $postId : 0;
}

$pdo = getDatabaseConnection();
$dbConnected = $pdo instanceof PDO;

$noticeMessage = '';
$errorMessage = '';

if (isset($_GET['notice']) && $_GET['notice'] === 'updated') {
    $noticeMessage = 'Message status updated successfully.';
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'csrf') $errorMessage = 'Security token mismatch. Please try again.';
    elseif ($_GET['error'] === 'invalid') $errorMessage = 'Invalid request parameters.';
    elseif ($_GET['error'] === 'db') $errorMessage = 'Database error while updating message.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
    $action = (string) ($_POST['action'] ?? '');

    if (!verifyAdminCsrfToken($submittedCsrf)) {
        header('Location: message-view.php?id=' . $messageId . '&error=csrf');
        exit;
    }

    if (!$dbConnected || $messageId <= 0) {
        header('Location: message-view.php?id=' . $messageId . '&error=invalid');
        exit;
    }

    try {
        if ($action === 'update_status') {
            $nextStatus = trim((string) ($_POST['status'] ?? ''));
            if (!in_array($nextStatus, ADMIN_ALLOWED_STATUSES, true)) {
                header('Location: message-view.php?id=' . $messageId . '&error=invalid');
                exit;
            }
            updateContactMessageStatus($pdo, $messageId, $nextStatus);
            header('Location: message-view.php?id=' . $messageId . '&notice=updated');
            exit;
        }

        if ($action === 'delete') {
            deleteContactMessage($pdo, $messageId);
            header('Location: messages.php?notice=deleted');
            exit;
        }

        header('Location: message-view.php?id=' . $messageId . '&error=invalid');
        exit;
    } catch (PDOException $e) {
        portfolioLog('error', 'Admin message view action failed.', ['sqlstate' => (string) $e->getCode()]);
        header('Location: message-view.php?id=' . $messageId . '&error=db');
        exit;
    }
}

$message = null;
$fetchError = '';

if ($dbConnected && $messageId > 0) {
    try {
        $message = getContactMessageById($pdo, $messageId);
    } catch (PDOException $e) {
        portfolioLog('error', 'Admin message view lookup failed.', ['sqlstate' => (string) $e->getCode()]);
        $fetchError = 'Unable to load message details from database.';
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="view-back-bar">
  <a href="messages.php" class="btn btn-outline btn-sm">
    <i class="fas fa-arrow-left" aria-hidden="true"></i>
    <span>Back to Messages</span>
  </a>
</div>

<?php if ($noticeMessage !== ''): ?>
  <div class="alert alert-success" role="status"><?= e($noticeMessage) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
  <div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div>
<?php endif; ?>

<?php if (!$dbConnected): ?>
  <div class="alert alert-warning" role="status">
    <i class="fas fa-database" aria-hidden="true"></i>
    <div><strong>Database unavailable.</strong> Connect WampServer MySQL 8.4.7 to view individual contact messages.</div>
  </div>
<?php elseif ($fetchError !== ''): ?>
  <div class="alert alert-error" role="alert"><?= e($fetchError) ?></div>
<?php elseif ($message === null): ?>
  <section class="panel-card">
    <div class="empty-state">
      <i class="fas fa-envelope-open" aria-hidden="true"></i>
      <h3>Message Not Found</h3>
      <p>The requested contact message ID is invalid or no longer exists.</p>
    </div>
  </section>
<?php else: ?>
  <section class="panel-card message-detail-card" aria-label="Contact message details">
    <div class="detail-header">
      <div>
        <span class="status-badge status-<?= e($message['status']) ?>"><?= e(ucfirst((string) $message['status'])) ?></span>
        <h2><?= e($message['subject']) ?></h2>
      </div>
      <div class="detail-id">#<?= e($message['id']) ?></div>
    </div>

    <dl class="detail-meta-grid">
      <div>
        <dt>Sender Name</dt>
        <dd><?= e($message['name']) ?></dd>
      </div>
      <div>
        <dt>Sender Email</dt>
        <dd><a href="mailto:<?= e($message['email']) ?>" class="inline-link"><?= e($message['email']) ?></a></dd>
      </div>
      <div>
        <dt>Submitted</dt>
        <dd class="cell-mono"><?= e($message['created_at']) ?></dd>
      </div>
      <div>
        <dt>Last Updated</dt>
        <dd class="cell-mono"><?= e($message['updated_at']) ?></dd>
      </div>
      <div>
        <dt>Anonymized IP Hash</dt>
        <dd class="cell-mono"><?= !empty($message['ip_hash']) ? e(substr((string) $message['ip_hash'], 0, 16) . '…') : 'Not recorded' ?></dd>
      </div>
    </dl>

    <div class="detail-body">
      <h3>Message Content</h3>
      <div class="detail-message-box"><?= nl2br(e($message['message']), false) ?></div>
    </div>

    <div class="detail-actions-bar">
      <form action="message-view.php?id=<?= e($message['id']) ?>" method="POST" class="detail-status-form">
        <input type="hidden" name="_csrf" value="<?= e($adminCsrf) ?>">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="id" value="<?= e($message['id']) ?>">
        <label for="detailStatusSelect">Status</label>
        <select id="detailStatusSelect" name="status">
          <?php foreach (ADMIN_ALLOWED_STATUSES as $st): ?>
            <option value="<?= e($st) ?>" <?= $message['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
      </form>

      <div class="detail-right-actions">
        <a href="mailto:<?= e($message['email']) ?>?subject=<?= e('Re: ' . $message['subject']) ?>"
          class="btn btn-outline btn-sm">
          <i class="fas fa-reply" aria-hidden="true"></i>
          <span>Reply via Email App</span>
        </a>

        <form action="message-view.php?id=<?= e($message['id']) ?>" method="POST" class="admin-delete-form"
          data-confirm-label="<?= e($message['name'] . ' — ' . $message['subject']) ?>">
          <input type="hidden" name="_csrf" value="<?= e($adminCsrf) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= e($message['id']) ?>">
          <button type="submit" class="btn btn-danger btn-sm">
            <i class="fas fa-trash" aria-hidden="true"></i>
            <span>Delete Message</span>
          </button>
        </form>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
