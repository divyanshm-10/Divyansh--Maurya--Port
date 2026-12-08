/* ================================================================
   Divyansh Maurya Portfolio — Admin Dashboard Script (Phase 12)
   Theme Switcher, Mobile Sidebar Drawer, Password Toggle & Confirm Modal
   ================================================================ */

(function () {
  'use strict';

  var THEME_STORAGE_KEY = 'portfolioAdminTheme';

  // ----------------------------------------------------------------
  // 1. Light / Dark Theme Toggle
  // ----------------------------------------------------------------
  var themeToggleBtn = document.getElementById('adminThemeToggle');

  function syncThemeButtonState() {
    if (!themeToggleBtn) return;
    var isLight = document.documentElement.classList.contains('light-theme');
    themeToggleBtn.setAttribute('aria-pressed', isLight ? 'true' : 'false');
    themeToggleBtn.setAttribute('aria-label', isLight ? 'Switch to dark theme' : 'Switch to light theme');
  }

  if (themeToggleBtn) {
    syncThemeButtonState();
    themeToggleBtn.addEventListener('click', function () {
      var isLight = document.documentElement.classList.toggle('light-theme');
      try {
        localStorage.setItem(THEME_STORAGE_KEY, isLight ? 'light' : 'dark');
      } catch (e) {}
      syncThemeButtonState();
    });
  }

  // ----------------------------------------------------------------
  // 2. Password Visibility Toggle (Login Page)
  // ----------------------------------------------------------------
  var togglePasswordBtn = document.getElementById('togglePasswordBtn');
  var loginPasswordInput = document.getElementById('loginPassword');

  if (togglePasswordBtn && loginPasswordInput) {
    togglePasswordBtn.addEventListener('click', function () {
      var isHidden = loginPasswordInput.getAttribute('type') === 'password';
      loginPasswordInput.setAttribute('type', isHidden ? 'text' : 'password');
      togglePasswordBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
      togglePasswordBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
      var icon = togglePasswordBtn.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-eye', !isHidden);
        icon.classList.toggle('fa-eye-slash', isHidden);
      }
    });
  }

  // ----------------------------------------------------------------
  // 3. Mobile Sidebar Drawer
  // ----------------------------------------------------------------
  var sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
  var adminSidebar = document.getElementById('adminSidebar');
  var sidebarBackdrop = document.getElementById('sidebarBackdrop');

  function setSidebarOpen(open) {
    if (!adminSidebar || !sidebarToggleBtn) return;
    adminSidebar.classList.toggle('is-open', open);
    if (sidebarBackdrop) {
      sidebarBackdrop.classList.toggle('is-open', open);
    }
    sidebarToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  if (sidebarToggleBtn && adminSidebar) {
    sidebarToggleBtn.addEventListener('click', function () {
      setSidebarOpen(!adminSidebar.classList.contains('is-open'));
    });

    if (sidebarBackdrop) {
      sidebarBackdrop.addEventListener('click', function () {
        setSidebarOpen(false);
      });
    }
  }

  // ----------------------------------------------------------------
  // 4. Accessible Delete Confirmation Dialog
  // ----------------------------------------------------------------
  var confirmModal = document.getElementById('adminConfirmModal');
  var confirmModalDesc = document.getElementById('confirmModalDesc');
  var confirmCancelBtn = document.getElementById('confirmCancelBtn');
  var confirmProceedBtn = document.getElementById('confirmProceedBtn');

  var pendingDeleteForm = null;
  var lastFocusedElement = null;

  function openConfirmModal(form) {
    if (!confirmModal) {
      form.submit();
      return;
    }

    pendingDeleteForm = form;
    lastFocusedElement = document.activeElement;

    var label = form.getAttribute('data-confirm-label') || 'this contact message';
    if (confirmModalDesc) {
      confirmModalDesc.textContent = 'Permanently delete "' + label + '" from the database? This cannot be undone.';
    }

    confirmModal.classList.add('is-open');
    confirmModal.setAttribute('aria-hidden', 'false');

    if (confirmCancelBtn) {
      confirmCancelBtn.focus();
    }
  }

  function closeConfirmModal() {
    if (!confirmModal) return;
    confirmModal.classList.remove('is-open');
    confirmModal.setAttribute('aria-hidden', 'true');
    pendingDeleteForm = null;
    if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
      lastFocusedElement.focus();
      lastFocusedElement = null;
    }
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || !form.classList || !form.classList.contains('admin-delete-form')) {
      return;
    }
    if (form.getAttribute('data-confirmed') === 'true') {
      return;
    }
    event.preventDefault();
    openConfirmModal(form);
  });

  if (confirmCancelBtn) {
    confirmCancelBtn.addEventListener('click', closeConfirmModal);
  }

  if (confirmModal) {
    confirmModal.addEventListener('click', function (event) {
      if (event.target === confirmModal) {
        closeConfirmModal();
      }
    });
  }

  if (confirmProceedBtn) {
    confirmProceedBtn.addEventListener('click', function () {
      if (!pendingDeleteForm) {
        closeConfirmModal();
        return;
      }
      var targetForm = pendingDeleteForm;
      targetForm.setAttribute('data-confirmed', 'true');
      closeConfirmModal();
      targetForm.submit();
    });
  }

  // Close drawer or dialog on Escape
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;

    if (confirmModal && confirmModal.classList.contains('is-open')) {
      event.preventDefault();
      closeConfirmModal();
      return;
    }

    if (adminSidebar && adminSidebar.classList.contains('is-open')) {
      setSidebarOpen(false);
      if (sidebarToggleBtn) {
        sidebarToggleBtn.focus();
      }
    }
  });
})();
