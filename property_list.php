<?php
require_once __DIR__ . '/includes/db_connect.php';
$pageTitle = 'Explore Student PGs | PG Life';
$activePage = 'listings';

$initialCity = trim($_GET['city'] ?? '');
$initialGender = trim($_GET['gender'] ?? '');
$isLoggedIn = !empty($_SESSION['user_id']);

require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-light border-bottom py-4">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-1">
        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">PG Listings</li>
      </ol>
    </nav>
    <h1 class="h3 fw-bold mb-1">Student PG Accommodations</h1>
    <p class="text-muted small mb-0">Filter by city, budget, and gender instantly with AJAX — powered by React components.</p>
  </div>
</section>

<!-- React Component Mount Point -->
<section class="py-4">
  <div class="container">
    <div
      id="react-property-list-root"
      data-initial-city="<?= htmlspecialchars($initialCity) ?>"
      data-initial-gender="<?= htmlspecialchars($initialGender) ?>"
      data-logged-in="<?= $isLoggedIn ? '1' : '0' ?>"
    >
      <div class="text-center py-5">
        <div class="spinner-border text-primary" role="status"></div>
        <p class="text-muted mt-2">Loading PG listings...</p>
      </div>
    </div>
  </div>
</section>

<!-- React 18 & Babel Standalone (Zero-build CDN integration for PHP hosting) -->
<script crossorigin src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
<script crossorigin src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
<script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
<script type="text/babel" src="js/components/PropertyListApp.jsx"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
