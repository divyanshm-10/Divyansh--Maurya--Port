<?php
declare(strict_types=1);

define('PORTFOLIO_ADMIN', true);
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Contact Messages';
$activeNav = 'messages';

$search = trim(str_replace("\0", '', (string) ($_GET['q'] ?? '')));
$statusRaw = trim((string) ($_GET['status'] ?? 'all'));
$statusFilter = in_array($statusRaw, ADMIN_ALLOWED_STATUSES, true) ? $statusRaw : 'all';
$page = max(1, (int) ($_GET['page'] ?? 1));

$pdo = getDatabaseConnection();
$dbConnected = $pdo instanceof PDO;

$noticeMessage = '';
$errorMessage = '';

if (isset($_GET['notice'])) {
    if ($_GET['notice'] === 'updated') $noticeMessage = 'Message status updated successfully.';
    elseif ($_GET['notice'] === 'deleted') $noticeMessage = 'Message deleted successfully.';
}
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'csrf') $errorMessage = 'Security token mismatch. Please try again.';
    elseif ($_GET['error'] === 'invalid') $errorMessage = 'Invalid message identifier or status requested.';
    elseif ($_GET['error'] === 'db') $errorMessage = 'Unable to update message in database right now.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
    $action = (string) ($_POST['action'] ?? '');
    $messageId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    $redirectParams = [];
    if ($search !== '') $redirectParams['q'] = $search;
    if ($statusFilter !== 'all') $redirectParams['status'] = $statusFilter;
    if ($page > 1) $redirectParams['page'] = $page;

    $buildRedirect = static function (array $extra) use ($redirectParams): string {
        $qs = http_build_query(array_merge($redirectParams, $extra));
        return 'messages.php' . ($qs !== '' ? '?' . $qs : '');
    };

    if (!verifyAdminCsrfToken($submittedCsrf)) {
        header('Location: ' . $buildRedirect(['error' => 'csrf']));
        exit;
    }

    if (!$dbConnected || !is_int($messageId) || $messageId <= 0) {
        header('Location: ' . $buildRedirect(['error' => 'invalid']));
        exit;
    }

    try {
        if ($action === 'update_status') {
            $nextStatus = trim((string) ($_POST['status'] ?? ''));
            if (!in_array($nextStatus, ADMIN_ALLOWED_STATUSES, true)) {
                header('Location: ' . $buildRedirect(['error' => 'invalid']));
                exit;
            }
            updateContactMessageStatus($pdo, $messageId, $nextStatus);
            header('Location: ' . $buildRedirect(['notice' => 'updated']));
            exit;
        }

        if ($action === 'delete') {
            deleteContactMessage($pdo, $messageId);
            header('Location: ' . $buildRedirect(['notice' => 'deleted']));
            exit;
        }

        header('Location: ' . $buildRedirect(['error' => 'invalid']));
        exit;
    } catch (PDOException $e) {
        portfolioLog('error', 'Admin messages POST action failed.', ['sqlstate' => (string) $e->getCode()]);
        header('Location: ' . $buildRedirect(['error' => 'db']));
        exit;
    }
}

$listResult = [
    'items' => [],
    'total' => 0,
    'page' => $page,
    'per_page' => 10,
    'total_pages' => 1,
];
$queryError = '';

if ($dbConnected) {
    try {
        $listResult = listContactMessages($pdo, $search, $statusFilter, $page, 10);
    } catch (PDOException $e) {
        portfolioLog('error', 'Admin messages query failed.', ['sqlstate' => (string) $e->getCode()]);
        $queryError = 'Unable to load messages from database.';
    }
}

$buildPageUrl = static function (int $targetPage) use ($search, $statusFilter): string {
    $params = [];
    if ($search !== '') $params['q'] = $search;
    if ($statusFilter !== 'all') $params['status'] = $statusFilter;
    if ($targetPage > 1) $params['page'] = $targetPage;
    $qs = http_build_query($params);
    return 'messages.php' . ($qs !== '' ? '?' . $qs : '');
};

require __DIR__ . '/includes/header.php';
?>

<?php if ($noticeMessage !== ''): ?>
  <div class="alert alert-success" role="status"><?= e($noticeMessage) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
  <div class="alert alert-error" role="alert"><?= e($errorMessage) ?></div>
<?php endif; ?>

<?php if (!$dbConnected): ?>
  <div class="alert alert-warning" role="status">
    <i class="fas fa-database" aria-hidden="true"></i>
    <div><strong>Database unavailable.</strong> Connect WampServer MySQL 8.4.7 to browse and manage contact messages.</div>
  </div>
<?php elseif ($queryError !== ''): ?>
  <div class="alert alert-error" role="alert"><?= e($queryError) ?></div>
<?php endif; ?>

<section class="panel-card" aria-label="Filter and manage contact messages">
  <form action="messages.php" method="GET" class="filter-bar">
    <div class="filter-search">
      <label for="searchMessages" class="sr-only">Search by name, email, or subject</label>
      <input id="searchMessages" name="q" type="search" value="<?= e($search) ?>"
        placeholder="Search by name, email, or subject…">
    </div>
    <div class="filter-status">
      <label for="statusSelect" class="sr-only">Filter by status</label>
      <select id="statusSelect" name="status">
        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Statuses</option>
        <?php foreach (ADMIN_ALLOWED_STATUSES as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
      <?php if ($search !== '' || $statusFilter !== 'all'): ?>
        <a href="messages.php" class="btn btn-outline btn-sm">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="results-meta">
    <span>Showing <?= e(count($listResult['items'])) ?> of <?= e($listResult['total']) ?> messages</span>
    <span>Page <?= e($listResult['page']) ?> of <?= e($listResult['total_pages']) ?></span>
  </div>

  <?php if (!$dbConnected || $queryError !== ''): ?>
    <div class="empty-state">
      <i class="fas fa-server" aria-hidden="true"></i>
      <h3>Database Offline</h3>
      <p>Message management requires an active connection to WampServer MySQL 8.4.7.</p>
    </div>
  <?php elseif ($listResult['items'] === []): ?>
    <div class="empty-state">
      <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
      <h3>No Matching Messages</h3>
      <p>Try adjusting your search keywords or clearing the status filter.</p>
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
            <th class="col-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($listResult['items'] as $msg): ?>
            <tr>
              <td>
                <div class="cell-primary"><?= e($msg['name']) ?></div>
                <div class="cell-secondary"><?= e($msg['email']) ?></div>
              </td>
              <td>
                <a href="message-view.php?id=<?= e($msg['id']) ?>" class="table-subject-link">
                  <?= e($msg['subject']) ?>
                </a>
              </td>
              <td>
                <form action="<?= e($buildPageUrl($listResult['page'])) ?>" method="POST" class="inline-status-form">
                  <input type="hidden" name="_csrf" value="<?= e($adminCsrf) ?>">
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="id" value="<?= e($msg['id']) ?>">
                  <label for="status-<?= e($msg['id']) ?>" class="sr-only">Update status for <?= e($msg['name']) ?></label>
                  <select id="status-<?= e($msg['id']) ?>" name="status" class="status-select status-<?= e($msg['status']) ?>">
                    <?php foreach (ADMIN_ALLOWED_STATUSES as $st): ?>
                      <option value="<?= e($st) ?>" <?= $msg['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-outline btn-xs">Save</button>
                </form>
              </td>
              <td class="cell-mono"><?= e($msg['created_at']) ?></td>
              <td class="col-actions">
                <div class="row-actions">
                  <a href="message-view.php?id=<?= e($msg['id']) ?>" class="btn btn-outline btn-xs">View</a>
                  <form action="<?= e($buildPageUrl($listResult['page'])) ?>" method="POST" class="admin-delete-form"
                    data-confirm-label="<?= e($msg['name'] . ' — ' . $msg['subject']) ?>">
                    <input type="hidden" name="_csrf" value="<?= e($adminCsrf) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= e($msg['id']) ?>">
                    <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($listResult['total_pages'] > 1): ?>
      <nav class="pagination" aria-label="Messages pagination">
        <?php if ($listResult['page'] > 1): ?>
          <a href="<?= e($buildPageUrl($listResult['page'] - 1)) ?>" class="btn btn-outline btn-sm">Previous</a>
        <?php else: ?>
          <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Previous</span>
        <?php endif; ?>

        <span class="pagination-info">Page <?= e($listResult['page']) ?> of <?= e($listResult['total_pages']) ?></span>

        <?php if ($listResult['page'] < $listResult['total_pages']): ?>
          <a href="<?= e($buildPageUrl($listResult['page'] + 1)) ?>" class="btn btn-outline btn-sm">Next</a>
        <?php else: ?>
          <span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Next</span>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
