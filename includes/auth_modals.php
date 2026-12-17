<!-- Signup Modal (with Email OTP Verification) -->
<div class="modal fade" id="signupModal" tabindex="-1" aria-labelledby="signupModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-bold" id="signupModalLabel">Create your PG Life account</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pt-3">
        <div id="signupAlert" class="alert d-none py-2 small" role="alert"></div>
        <form id="signupForm" novalidate>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Full Name</label>
            <input type="text" name="name" id="signupNameInput" class="form-control" placeholder="e.g. Rohan Kumar" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Email Address (OTP Verified)</label>
            <div class="input-group">
              <input type="email" name="email" id="signupEmailInput" class="form-control" placeholder="you@college.edu" required />
              <button type="button" class="btn btn-outline-primary fw-semibold" id="signupSendOtpBtn">
                <span class="btn-text">Send OTP</span>
                <span class="spinner-border spinner-border-sm d-none ms-1" role="status"></span>
              </button>
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">6-Digit Email OTP</label>
              <input type="text" name="otp" class="form-control fw-bold" placeholder="Enter 6-digit OTP" maxlength="6" pattern="\d{6}" required />
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Phone Number</label>
              <input type="tel" name="phone" class="form-control" placeholder="10-digit mobile" pattern="[0-9]{10,15}" required />
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-md-6">
              <label class="form-label small fw-semibold">College / Institute</label>
              <input type="text" name="college_name" class="form-control" placeholder="Optional" />
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Gender</label>
              <select name="gender" class="form-select">
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" minlength="6" required />
          </div>
          <button type="submit" class="btn btn-primary w-100 fw-semibold" id="signupBtn">
            <span class="btn-text">Verify OTP &amp; Create Account</span>
            <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
          </button>
        </form>
        <p class="text-center small text-muted mt-3 mb-0">
          Already have an account?
          <a href="#" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#loginModal">Login here</a>
        </p>
      </div>
    </div>
  </div>
</div>

<!-- Login Modal -->
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-bold" id="loginModalLabel">Welcome back to PG Life</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pt-3">
        <div id="loginAlert" class="alert d-none py-2 small" role="alert"></div>
        <form id="loginForm" novalidate>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="you@college.edu" required />
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Enter your password" required />
          </div>
          <div class="text-end mb-3">
            <a href="#" class="small text-decoration-none" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">
              Forgot Password?
            </a>
          </div>
          <button type="submit" class="btn btn-primary w-100 fw-semibold" id="loginBtn">
            <span class="btn-text">Login</span>
            <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
          </button>
        </form>
        <p class="text-center small text-muted mt-3 mb-0">
          New to PG Life?
          <a href="#" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#signupModal">Create an account</a>
        </p>
      </div>
    </div>
  </div>
</div>

<!-- Forgot Password (Email OTP) Modal -->
<div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-bottom-0 pb-0">
        <h5 class="modal-title fw-bold" id="forgotModalLabel">Reset Password via Email OTP</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pt-3">
        <div id="forgotAlert" class="alert d-none py-2 small" role="alert"></div>

        <!-- Step 1: Request OTP -->
        <form id="forgotSendOtpForm" class="mb-3">
          <label class="form-label small fw-semibold">Registered Email Address</label>
          <div class="input-group">
            <input type="email" name="email" id="forgotEmailInput" class="form-control" placeholder="you@college.edu" required />
            <button type="submit" class="btn btn-outline-primary fw-semibold" id="forgotSendOtpBtn">
              <span class="btn-text">Send OTP</span>
              <span class="spinner-border spinner-border-sm d-none ms-1" role="status"></span>
            </button>
          </div>
        </form>

        <!-- Step 2: Verify OTP & Set New Password -->
        <form id="forgotResetForm" class="d-none">
          <div class="mb-3">
            <label class="form-label small fw-semibold">6-Digit Email OTP</label>
            <input type="text" name="otp" class="form-control text-center fw-bold" placeholder="Enter 6-digit OTP" maxlength="6" pattern="\d{6}" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">New Password</label>
            <input type="password" name="new_password" class="form-control" placeholder="Minimum 6 characters" minlength="6" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" minlength="6" required />
          </div>
          <button type="submit" class="btn btn-primary w-100 fw-semibold" id="forgotResetBtn">
            <span class="btn-text">Verify OTP &amp; Reset Password</span>
            <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
          </button>
        </form>

        <p class="text-center small text-muted mt-3 mb-0">
          Remembered your password?
          <a href="#" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#loginModal">Back to Login</a>
        </p>
      </div>
    </div>
  </div>
</div>
