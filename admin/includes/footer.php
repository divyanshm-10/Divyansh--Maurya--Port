<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_ADMIN')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}
?>
      </main>
    </div>
  </div>

  <!-- Accessible Delete Confirmation Dialog -->
  <div class="admin-modal" id="adminConfirmModal" role="alertdialog" aria-modal="true"
    aria-labelledby="confirmModalTitle" aria-describedby="confirmModalDesc" aria-hidden="true">
    <div class="admin-modal-card">
      <div class="admin-modal-icon" aria-hidden="true">
        <i class="fas fa-triangle-exclamation"></i>
      </div>
      <h2 id="confirmModalTitle">Delete Contact Message?</h2>
      <p id="confirmModalDesc">This action permanently removes the selected message from the database.</p>
      <div class="admin-modal-actions">
        <button type="button" class="btn btn-outline" id="confirmCancelBtn">Cancel</button>
        <button type="button" class="btn btn-danger" id="confirmProceedBtn">Delete Message</button>
      </div>
    </div>
  </div>

  <script src="assets/admin.js"></script>
</body>
</html>
