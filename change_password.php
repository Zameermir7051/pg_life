<?php
require_once __DIR__ . '/includes/db_connect.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Change Password | PG Life';
$activePage = 'dashboard';

$stmt = $pdo->prepare('SELECT name, email FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-light border-bottom py-4">
  <div class="container">
    <a href="dashboard.php" class="text-decoration-none small fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to Dashboard</a>
    <h1 class="h3 fw-bold mt-2 mb-1">Change Password</h1>
    <p class="text-muted small mb-0">Verify your identity with a 6-digit Email OTP sent to <strong><?= htmlspecialchars($user['email']) ?></strong>.</p>
  </div>
</section>

<section class="py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4">
          <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
            <h2 class="h5 fw-bold mb-0"><i class="bi bi-shield-lock text-primary me-2"></i>Update Your Password</h2>
            <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" id="changeSendOtpBtn">
              <span class="btn-text"><i class="bi bi-envelope-check me-1"></i>Send OTP</span>
              <span class="spinner-border spinner-border-sm d-none ms-1" role="status"></span>
            </button>
          </div>

          <div id="changePassAlert" class="alert d-none py-2 small" role="alert"></div>

          <form id="changePasswordForm" autocomplete="off">
            <div class="mb-3">
              <label class="form-label small fw-semibold">Current Password</label>
              <input type="password" name="current_password" class="form-control" placeholder="Enter your current password" autocomplete="current-password" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">6-Digit Email OTP</label>
              <input type="text" name="otp" class="form-control fw-bold" placeholder="Enter 6-digit OTP from email" maxlength="6" inputmode="numeric" pattern="\d{6}" autocomplete="one-time-code" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">New Password</label>
              <input type="password" name="new_password" class="form-control" placeholder="Minimum 6 characters" minlength="6" autocomplete="new-password" required />
            </div>
            <div class="mb-4">
              <label class="form-label small fw-semibold">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" minlength="6" autocomplete="new-password" required />
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold" id="changePassSubmitBtn">
              <span class="btn-text">Verify OTP &amp; Change Password</span>
              <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
