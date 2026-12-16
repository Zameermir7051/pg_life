<?php
require_once __DIR__ . '/includes/db_connect.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'My Dashboard | PG Life';
$activePage = 'dashboard';

$stmt = $pdo->prepare('SELECT id, name, email, phone, college_name, gender, created_at FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-light border-bottom py-4">
  <div class="container">
    <h1 class="h3 fw-bold mb-1">My Profile & Shortlist</h1>
    <p class="text-muted small mb-0">Manage your student details and review PGs you marked as interested.</p>
  </div>
</section>

<section class="py-4">
  <div class="container">
    <!-- Profile Card -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
      <div class="row align-items-center g-3">
        <div class="col-auto">
          <div class="avatar-circle bg-primary text-white fw-bold fs-3">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
          </div>
        </div>
        <div class="col">
          <h4 class="fw-bold mb-1"><?= htmlspecialchars($user['name']) ?></h4>
          <div class="d-flex flex-wrap gap-3 small text-muted">
            <span><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($user['email']) ?></span>
            <span><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($user['phone']) ?></span>
            <?php if (!empty($user['college_name'])): ?>
              <span><i class="bi bi-mortarboard me-1"></i><?= htmlspecialchars($user['college_name']) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- React Shortlist Component -->
    <h2 class="h4 fw-bold mb-3">My Interested / Shortlisted PGs</h2>
    <div id="react-shortlist-root">
      <div class="text-center py-4">
        <div class="spinner-border text-primary" role="status"></div>
      </div>
    </div>
  </div>
</section>

<script crossorigin src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
<script crossorigin src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
<script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
<script type="text/babel" src="js/components/ShortlistApp.jsx"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
