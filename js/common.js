/**
 * Common AJAX utilities: Toasts, Signup OTP, Login, Forgot Password OTP, and Change Password OTP.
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
    const toast = new bootstrap.Toast(toastEl, { delay: 3200 });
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
    if (el) bootstrap.Modal.getOrCreateInstance(el).show();
  }
};

document.addEventListener('DOMContentLoaded', () => {
  const showBox = (el, ok, msg) => {
    if (!el) return;
    el.className = `alert alert-${ok ? 'success' : 'danger'} py-2 small`;
    el.textContent = msg;
  };

  const setLoading = (btn, isLoading) => {
    if (!btn) return;
    btn.disabled = isLoading;
    const sp = btn.querySelector('.spinner-border');
    if (sp) sp.classList.toggle('d-none', !isLoading);
  };

  // Signup — Send OTP button
  const signupSendOtpBtn = document.getElementById('signupSendOtpBtn');
  if (signupSendOtpBtn) {
    signupSendOtpBtn.addEventListener('click', async () => {
      const alertBox = document.getElementById('signupAlert');
      const email = (document.getElementById('signupEmailInput')?.value || '').trim();
      const name = (document.getElementById('signupNameInput')?.value || '').trim();
      if (!email) {
        showBox(alertBox, false, 'Please enter your email address first.');
        return;
      }
      setLoading(signupSendOtpBtn, true);
      try {
        const res = await fetch('api/send_otp.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new URLSearchParams({ purpose: 'signup', email, name })
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Could not send OTP.');
      } catch {
        showBox(alertBox, false, 'Network error while sending OTP.');
      } finally {
        setLoading(signupSendOtpBtn, false);
      }
    });
  }

  // Signup & Login form submission
  const bindAuthForm = (formId, endpoint, alertId, btnId) => {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById(alertId);
      const btn = document.getElementById(btnId);
      if (alertBox) alertBox.className = 'alert d-none py-2 small';
      setLoading(btn, true);

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          body: new FormData(form),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Authentication failed.');
        if (data.success) setTimeout(() => window.location.reload(), 650);
      } catch {
        showBox(alertBox, false, 'Network error. Please try again.');
      } finally {
        setLoading(btn, false);
      }
    });
  };

  bindAuthForm('signupForm', 'api/signup_submit.php', 'signupAlert', 'signupBtn');
  bindAuthForm('loginForm', 'api/login_submit.php', 'loginAlert', 'loginBtn');

  // Forgot Password — Step 1: Send OTP
  const forgotSendForm = document.getElementById('forgotSendOtpForm');
  const forgotResetForm = document.getElementById('forgotResetForm');
  if (forgotSendForm) {
    forgotSendForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById('forgotAlert');
      const btn = document.getElementById('forgotSendOtpBtn');
      const email = document.getElementById('forgotEmailInput').value.trim();
      setLoading(btn, true);

      try {
        const res = await fetch('api/send_otp.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new URLSearchParams({ purpose: 'reset', email })
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Could not send OTP.');
        if (data.success && forgotResetForm) {
          forgotResetForm.classList.remove('d-none');
        }
      } catch {
        showBox(alertBox, false, 'Network error while sending OTP.');
      } finally {
        setLoading(btn, false);
      }
    });
  }

  // Forgot Password — Step 2: Verify OTP & Reset
  if (forgotResetForm) {
    forgotResetForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById('forgotAlert');
      const btn = document.getElementById('forgotResetBtn');
      const email = document.getElementById('forgotEmailInput').value.trim();
      const fd = new FormData(forgotResetForm);
      fd.append('email', email);
      setLoading(btn, true);

      try {
        const res = await fetch('api/reset_password.php', {
          method: 'POST',
          body: fd,
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Could not reset password.');
        if (data.success) {
          forgotResetForm.reset();
          forgotResetForm.classList.add('d-none');
          setTimeout(() => {
            bootstrap.Modal.getInstance(document.getElementById('forgotPasswordModal')).hide();
            window.PGLife.openLoginModal();
            window.PGLife.showToast('Password updated! Please login with your new password.', 'success');
          }, 1000);
        }
      } catch {
        showBox(alertBox, false, 'Network error while resetting password.');
      } finally {
        setLoading(btn, false);
      }
    });
  }

  // Dashboard Change Password — Send OTP
  const changeSendBtn = document.getElementById('changeSendOtpBtn');
  if (changeSendBtn) {
    changeSendBtn.addEventListener('click', async () => {
      const alertBox = document.getElementById('changePassAlert');
      setLoading(changeSendBtn, true);
      try {
        const res = await fetch('api/send_otp.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new URLSearchParams({ purpose: 'change' })
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Could not send OTP.');
      } catch {
        showBox(alertBox, false, 'Network error while sending OTP.');
      } finally {
        setLoading(changeSendBtn, false);
      }
    });
  }

  // Dashboard Change Password — Submit
  const changePassForm = document.getElementById('changePasswordForm');
  if (changePassForm) {
    changePassForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById('changePassAlert');
      const btn = document.getElementById('changePassSubmitBtn');
      setLoading(btn, true);

      try {
        const res = await fetch('api/change_password.php', {
          method: 'POST',
          body: new FormData(changePassForm),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Could not change password.');
        if (data.success) {
          changePassForm.reset();
          window.PGLife.showToast('Password changed successfully!', 'success');
        }
      } catch {
        showBox(alertBox, false, 'Network error while changing password.');
      } finally {
        setLoading(btn, false);
      }
    });
  }

  // Edit Profile — Name, Phone, College, Gender
  const editProfileForm = document.getElementById('editProfileForm');
  if (editProfileForm) {
    editProfileForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById('editProfileAlert');
      const btn = document.getElementById('editProfileBtn');
      setLoading(btn, true);
      try {
        const res = await fetch('api/update_profile.php', {
          method: 'POST',
          body: new FormData(editProfileForm),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Could not update details.');
        if (data.success) window.PGLife.showToast(data.message, 'success');
      } catch {
        showBox(alertBox, false, 'Network error while saving profile.');
      } finally {
        setLoading(btn, false);
      }
    });
  }

  // Edit Profile — Send OTP to Current Email
  const sendOldEmailBtn = document.getElementById('sendOldEmailOtpBtn');
  if (sendOldEmailBtn) {
    sendOldEmailBtn.addEventListener('click', async () => {
      const alertBox = document.getElementById('updateEmailAlert');
      setLoading(sendOldEmailBtn, true);
      try {
        const res = await fetch('api/send_otp.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new URLSearchParams({ purpose: 'email_old' })
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Could not send OTP.');
      } catch {
        showBox(alertBox, false, 'Network error while sending OTP.');
      } finally {
        setLoading(sendOldEmailBtn, false);
      }
    });
  }

  // Edit Profile — Send OTP to New Email
  const sendNewEmailBtn = document.getElementById('sendNewEmailOtpBtn');
  if (sendNewEmailBtn) {
    sendNewEmailBtn.addEventListener('click', async () => {
      const alertBox = document.getElementById('updateEmailAlert');
      const newEmail = (document.getElementById('newEmailInput')?.value || '').trim();
      if (!newEmail) {
        showBox(alertBox, false, 'Please enter your new email address first.');
        return;
      }
      setLoading(sendNewEmailBtn, true);
      try {
        const res = await fetch('api/send_otp.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new URLSearchParams({ purpose: 'email_new', email: newEmail })
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Could not send OTP.');
      } catch {
        showBox(alertBox, false, 'Network error while sending OTP.');
      } finally {
        setLoading(sendNewEmailBtn, false);
      }
    });
  }

  // Edit Profile — Verify Both OTPs & Update Email
  const updateEmailForm = document.getElementById('updateEmailForm');
  if (updateEmailForm) {
    updateEmailForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById('updateEmailAlert');
      const btn = document.getElementById('updateEmailBtn');
      setLoading(btn, true);
      try {
        const res = await fetch('api/update_email.php', {
          method: 'POST',
          body: new FormData(updateEmailForm),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showBox(alertBox, data.success, data.message || 'Could not update email.');
        if (data.success) {
          window.PGLife.showToast('Email address updated!', 'success');
          setTimeout(() => window.location.reload(), 1100);
        }
      } catch {
        showBox(alertBox, false, 'Network error while updating email.');
      } finally {
        setLoading(btn, false);
      }
    });
  }
});
