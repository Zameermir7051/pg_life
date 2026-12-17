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

<section class="py-4">
  <div class="container">
    <div
      id="react-property-list-root"
      data-initial-city="<?= htmlspecialchars($initialCity) ?>"
      data-initial-gender="<?= htmlspecialchars($initialGender) ?>"
      data-logged-in="<?= $isLoggedIn ? '1' : '0' ?>"
    >
      <div class="row g-4">
        <div class="col-md-6 col-lg-4"><div class="skeleton-card"></div></div>
        <div class="col-md-6 col-lg-4"><div class="skeleton-card"></div></div>
        <div class="col-md-6 col-lg-4"><div class="skeleton-card"></div></div>
      </div>
    </div>
  </div>
</section>

<!-- Fast React 18 from jsDelivr (No Babel runtime compiler needed!) -->
<script crossorigin src="https://cdn.jsdelivr.net/npm/react@18.3.1/umd/react.production.min.js"></script>
<script crossorigin src="https://cdn.jsdelivr.net/npm/react-dom@18.3.1/umd/react-dom.production.min.js"></script>
<script src="js/components/PropertyListApp.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
