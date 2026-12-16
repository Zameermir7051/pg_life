/**
 * Common AJAX utilities: Toast notifications, Signup, and Login handlers.
 */
window.PGLife = {
  showToast(message, type = 'primary') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center text-bg-${type} border-0`;
    toastEl.setAttribute('role', 'alert');
    toastEl.innerHTML = `
      <div class="d-flex">
        <div class="toast-body fw-medium">${message}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    `;
    container.appendChild(toastEl);
    const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
    toast.show();
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
  },

  updateNavbarShortlistCount(count) {
    const badge = document.getElementById('navShortlistCount');
    if (badge && typeof count === 'number') {
      badge.textContent = count;
    }
  },

  openLoginModal() {
    const el = document.getElementById('loginModal');
    if (el) {
      bootstrap.Modal.getOrCreateInstance(el).show();
    }
  }
};

document.addEventListener('DOMContentLoaded', () => {
  const bindAuthForm = (formId, endpoint, alertId, btnId) => {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById(alertId);
      const btn = document.getElementById(btnId);
      const spinner = btn.querySelector('.spinner-border');

      alertBox.className = 'alert d-none py-2 small';
      btn.disabled = true;
      spinner.classList.remove('d-none');

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          body: new FormData(form),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();

        if (data.success) {
          alertBox.className = 'alert alert-success py-2 small';
          alertBox.textContent = data.message;
          setTimeout(() => window.location.reload(), 650);
        } else {
          alertBox.className = 'alert alert-danger py-2 small';
          alertBox.textContent = data.message || 'Authentication failed.';
        }
      } catch (err) {
        alertBox.className = 'alert alert-danger py-2 small';
        alertBox.textContent = 'Network error. Please try again.';
      } finally {
        btn.disabled = false;
        spinner.classList.add('d-none');
      }
    });
  };

  bindAuthForm('signupForm', 'api/signup_submit.php', 'signupAlert', 'signupBtn');
  bindAuthForm('loginForm', 'api/login_submit.php', 'loginAlert', 'loginBtn');
});
