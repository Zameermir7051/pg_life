<?php
$pageTitle = $pageTitle ?? 'PG Life | Student Accommodation Platform';
$activePage = $activePage ?? '';
$isLoggedIn = !empty($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? '';
$shortlistCount = isset($pdo) ? get_user_shortlist_count($pdo) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <!-- Bootstrap 5 CSS & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <!-- Google Font: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link href="css/style.css" rel="stylesheet" />
</head>
<body class="d-flex flex-column min-vh-100">
  <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
    <div class="container">
      <a class="navbar-brand fw-bold d-flex align-items-center gap-2 text-primary" href="index.php">
        <span class="brand-badge"><i class="bi bi-houses-fill"></i></span>
        <span>PG<span class="text-dark">Life</span></span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link <?= $activePage === 'home' ? 'active fw-semibold' : '' ?>" href="index.php">Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $activePage === 'listings' ? 'active fw-semibold' : '' ?>" href="property_list.php">Explore PGs</a>
          </li>
        </ul>

        <ul class="navbar-nav align-items-lg-center gap-2">
          <?php if ($isLoggedIn): ?>
            <li class="nav-item">
              <a class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1" href="dashboard.php">
                <i class="bi bi-heart-fill text-danger"></i>
                <span>Shortlist</span>
                <span class="badge bg-primary rounded-pill" id="navShortlistCount"><?= $shortlistCount ?></span>
              </a>
            </li>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle fw-medium" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle me-1"></i>Hi, <?= htmlspecialchars(explode(' ', $userName)[0]) ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                <li><a class="dropdown-item" href="dashboard.php"><i class="bi bi-speedometer2 me-2"></i>My Dashboard</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="api/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <button class="btn btn-outline-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#signupModal">
                <i class="bi bi-person-plus me-1"></i>Sign Up
              </button>
            </li>
            <li class="nav-item">
              <button class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#loginModal">
                <i class="bi bi-box-arrow-in-right me-1"></i>Login
              </button>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Global Toast Container for Instant AJAX Feedback -->
  <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

  <main class="flex-grow-1">
