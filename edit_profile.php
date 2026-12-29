<?php
require_once __DIR__ . '/includes/db_connect.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Edit Profile Details | PG Life';
$activePage = 'dashboard';

$stmt = $pdo->prepare('SELECT id, name, email, phone, college_name, gender FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-light border-bottom py-4">
  <div class="container">
    <a href="dashboard.php" class="text-decoration-none small fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to Dashboard</a>
    <h1 class="h3 fw-bold mt-2 mb-1">Edit Profile Details</h1>
    <p class="text-muted small mb-0">Update your name, phone number, or change your email address with dual-email OTP verification.</p>
  </div>
</section>

<section class="py-4">
  <div class="container">
    <div class="row g-4">
      <!-- Card 1: Name, Phone, College, Gender -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
          <h2 class="h5 fw-bold mb-3"><i class="bi bi-person-vcard text-primary me-2"></i>Personal Details</h2>
          <div id="editProfileAlert" class="alert d-none py-2 small" role="alert"></div>
          <form id="editProfileForm">
            <div class="mb-3">
              <label class="form-label small fw-semibold">Full Name</label>
              <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Phone Number</label>
              <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>" pattern="[0-9+\-\s]{10,16}" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">College / Institute</label>
              <input type="text" name="college_name" class="form-control" value="<?= htmlspecialchars($user['college_name'] ?? '') ?>" placeholder="Optional" />
            </div>
            <div class="mb-4">
              <label class="form-label small fw-semibold">Gender</label>
              <select name="gender" class="form-select">
                <option value="male" <?= ($user['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= ($user['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                <option value="other" <?= ($user['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold" id="editProfileBtn">
              <span class="btn-text">Save Details</span>
              <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
            </button>
          </form>
        </div>
      </div>

      <!-- Card 2: Dual-Email OTP Verification for Email Update -->
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
          <h2 class="h5 fw-bold mb-1"><i class="bi bi-envelope-check text-primary me-2"></i>Update Email Address</h2>
          <p class="text-muted small mb-3">For security, changing your email requires verifying OTPs sent to <strong>both</strong> your current email and your new email.</p>

          <div id="updateEmailAlert" class="alert d-none py-2 small" role="alert"></div>

          <form id="updateEmailForm" autocomplete="off">
            <!-- Current Email OTP -->
            <div class="mb-3">
              <label class="form-label small fw-semibold">Current Email</label>
              <div class="input-group">
                <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($user['email']) ?>" readonly />
                <button type="button" class="btn btn-outline-primary fw-semibold" id="sendOldEmailOtpBtn">
                  <span class="btn-text">Send OTP</span>
                  <span class="spinner-border spinner-border-sm d-none ms-1" role="status"></span>
                </button>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">OTP from Current Email</label>
              <input type="text" name="old_otp" class="form-control fw-bold" placeholder="6-digit OTP from current email" maxlength="6" inputmode="numeric" pattern="\d{6}" autocomplete="one-time-code" required />
            </div>

            <hr class="my-3" />

            <!-- New Email OTP -->
            <div class="mb-3">
              <label class="form-label small fw-semibold">New Email Address</label>
              <div class="input-group">
                <input type="email" name="new_email" id="newEmailInput" class="form-control" placeholder="newemail@example.com" required />
                <button type="button" class="btn btn-outline-primary fw-semibold" id="sendNewEmailOtpBtn">
                  <span class="btn-text">Send OTP</span>
                  <span class="spinner-border spinner-border-sm d-none ms-1" role="status"></span>
                </button>
              </div>
            </div>
            <div class="mb-4">
              <label class="form-label small fw-semibold">OTP from New Email</label>
              <input type="text" name="new_otp" class="form-control fw-bold" placeholder="6-digit OTP from new email" maxlength="6" inputmode="numeric" pattern="\d{6}" autocomplete="one-time-code" required />
            </div>

            <button type="submit" class="btn btn-primary w-100 fw-semibold" id="updateEmailBtn">
              <span class="btn-text">Verify Both OTPs &amp; Update Email</span>
              <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
