/**
 * Property Detail Page: AJAX interest toggle, thumbnail sync, and real visit booking.
 */
document.addEventListener('DOMContentLoaded', () => {
  const btn = document.getElementById('detailInterestBtn');
  if (btn) {
    btn.addEventListener('click', async () => {
      const propertyId = btn.dataset.propertyId;
      const icon = document.getElementById('detailInterestIcon');
      const text = document.getElementById('detailInterestText');
      const spinner = document.getElementById('detailInterestSpinner');
      const countEl = document.getElementById('detailInterestedCount');

      btn.disabled = true;
      spinner.classList.remove('d-none');

      try {
        const body = new URLSearchParams({ property_id: propertyId });
        const res = await fetch('api/toggle_interest.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body
        });
        const data = await res.json();

        if (data.auth_required) {
          window.PGLife.showToast(data.message, 'warning');
          window.PGLife.openLoginModal();
          return;
        }

        if (data.success) {
          if (data.is_interested) {
            btn.classList.remove('btn-outline-danger');
            btn.classList.add('btn-danger');
            icon.className = 'bi bi-heart-fill';
            text.textContent = 'Shortlisted (Interested)';
          } else {
            btn.classList.remove('btn-danger');
            btn.classList.add('btn-outline-danger');
            icon.className = 'bi bi-heart';
            text.textContent = 'Mark as Interested';
          }
          if (countEl) countEl.textContent = data.interested_count;
          window.PGLife.updateNavbarShortlistCount(data.shortlist_total);
          window.PGLife.showToast(data.message, data.is_interested ? 'success' : 'secondary');
        } else {
          window.PGLife.showToast(data.message || 'Action failed.', 'danger');
        }
      } catch (err) {
        window.PGLife.showToast('Network error while updating shortlist.', 'danger');
      } finally {
        btn.disabled = false;
        spinner.classList.add('d-none');
      }
    });
  }

  // Thumbnail active indicator sync
  const carousel = document.getElementById('propertyCarousel');
  const thumbs = document.querySelectorAll('.gallery-thumb');
  if (carousel && thumbs.length) {
    carousel.addEventListener('slid.bs.carousel', (ev) => {
      thumbs.forEach((t, idx) => t.classList.toggle('active', idx === ev.to));
    });
  }

  // Real AJAX Schedule Visit handler
  const visitForm = document.getElementById('visitForm');
  if (visitForm) {
    visitForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const alertBox = document.getElementById('visitAlert');
      const submitBtn = document.getElementById('visitSubmitBtn');
      const spinner = submitBtn ? submitBtn.querySelector('.spinner-border') : null;

      if (alertBox) alertBox.className = 'alert d-none py-2 small';
      if (submitBtn) submitBtn.disabled = true;
      if (spinner) spinner.classList.remove('d-none');

      try {
        const res = await fetch('api/book_visit.php', {
          method: 'POST',
          body: new FormData(visitForm),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();

        if (data.success) {
          bootstrap.Modal.getInstance(document.getElementById('visitModal')).hide();
          visitForm.reset();
          window.PGLife.showToast(data.message, 'success');
        } else if (alertBox) {
          alertBox.className = 'alert alert-danger py-2 small';
          alertBox.textContent = data.message || 'Could not schedule visit.';
        }
      } catch (err) {
        if (alertBox) {
          alertBox.className = 'alert alert-danger py-2 small';
          alertBox.textContent = 'Network error. Please try again.';
        }
      } finally {
        if (submitBtn) submitBtn.disabled = false;
        if (spinner) spinner.classList.add('d-none');
      }
    });
  }
});
