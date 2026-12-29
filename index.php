<?php
require_once __DIR__ . '/includes/db_connect.php';
$pageTitle = 'PG Life | Find Verified Student PGs Across India';
$activePage = 'home';

// Fetch top 3 highest-rated featured properties
$featured = $pdo->query("
    SELECT p.*,
      (SELECT COUNT(*) FROM interested_users iu WHERE iu.property_id = p.id) AS interested_count
    FROM properties p
    ORDER BY p.rating DESC
    LIMIT 3
")->fetchAll();

// Fetch city counts
$cityCounts = $pdo->query("
    SELECT city, COUNT(*) AS total FROM properties GROUP BY city
")->fetchAll(PDO::FETCH_KEY_PAIR);

// Fetch active cities dynamically from `cities` table (with safe fallback)
$cities = [];
try {
    $cities = $pdo->query("
        SELECT name, subtitle, icon
        FROM cities
        WHERE is_active = 1
        ORDER BY id ASC
    ")->fetchAll();
} catch (PDOException $e) {
    $cities = [];
}

if (!$cities) {
    $cities = [
        ['name' => 'Delhi',     'subtitle' => 'North Campus, Saket, Laxmi Nagar', 'icon' => 'bi-bank'],
        ['name' => 'Mumbai',    'subtitle' => 'Andheri, Powai, Vile Parle',       'icon' => 'bi-water'],
        ['name' => 'Bengaluru', 'subtitle' => 'Koramangala, BTM, Indiranagar',    'icon' => 'bi-cpu'],
        ['name' => 'Hyderabad', 'subtitle' => 'Madhapur, Gachibowli',             'icon' => 'bi-gem'],
        ['name' => 'Pune',      'subtitle' => 'Kothrud, Near MIT-WPU',            'icon' => 'bi-mortarboard'],
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section text-white py-5">
  <div class="container py-lg-5">
    <div class="row justify-content-center text-center">
      <div class="col-lg-8">
        <span class="badge bg-white bg-opacity-25 text-white px-3 py-2 rounded-pill mb-3">
          <i class="bi bi-patch-check-fill me-1"></i>100% Student-Focused PG Listings
        </span>
        <h1 class="display-5 fw-extrabold mb-3">Happiness per Square Foot</h1>
        <p class="lead text-white-50 mb-4">
          Explore verified Paying Guest accommodations near top colleges with transparent pricing, real amenities, and instant shortlisting.
        </p>

        <form action="property_list.php" method="GET" class="hero-search-form bg-white p-2 rounded-4 shadow-lg">
          <div class="row g-2 align-items-center">
            <div class="col-md-5">
              <div class="input-group">
                <span class="input-group-text bg-transparent border-0 text-muted"><i class="bi bi-geo-alt-fill text-primary"></i></span>
                <select name="city" class="form-select border-0 shadow-none">
                  <option value="">All Major Cities</option>
                  <?php foreach ($cities as $c): ?>
                    <option value="<?= htmlspecialchars($c['name']) ?>"><?= htmlspecialchars($c['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <div class="input-group">
                <span class="input-group-text bg-transparent border-0 text-muted"><i class="bi bi-people-fill text-primary"></i></span>
                <select name="gender" class="form-select border-0 shadow-none">
                  <option value="">Any Gender</option>
                  <option value="male">Male PG</option>
                  <option value="female">Female PG</option>
                  <option value="unisex">Unisex / Co-Living</option>
                </select>
              </div>
            </div>
            <div class="col-md-3">
              <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                <i class="bi bi-search me-1"></i>Search PGs
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- Major Cities -->
<section class="py-5">
  <div class="container">
    <div class="text-center mb-4">
      <h2 class="fw-bold">Explore by Student City</h2>
      <p class="text-muted">Jump straight into verified PG accommodations in your university city</p>
    </div>
    <div class="row g-3 justify-content-center">
      <?php foreach ($cities as $c): ?>
        <div class="col-6 col-md-4 col-lg">
          <a href="property_list.php?city=<?= urlencode($c['name']) ?>" class="city-card card h-100 text-decoration-none border-0 shadow-sm text-center p-4">
            <div class="city-icon mx-auto mb-3"><i class="bi <?= htmlspecialchars($c['icon']) ?>"></i></div>
            <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($c['name']) ?></h5>
            <p class="text-muted small mb-2"><?= htmlspecialchars($c['subtitle']) ?></p>
            <span class="badge bg-primary-subtle text-primary rounded-pill">
              <?= (int)($cityCounts[$c['name']] ?? 0) ?> PGs
            </span>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Featured PGs -->
<section class="py-5 bg-light">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
      <div>
        <h2 class="fw-bold mb-1">Top-Rated Student PGs</h2>
        <p class="text-muted mb-0">Highest rated properties for cleanliness, food, and safety</p>
      </div>
      <a href="property_list.php" class="btn btn-outline-primary btn-sm fw-semibold">
        View All Properties <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <div class="row g-4">
      <?php foreach ($featured as $prop): ?>
        <div class="col-md-6 col-lg-4">
          <div class="card property-card h-100 border-0 shadow-sm overflow-hidden">
            <div class="position-relative">
              <img src="<?= htmlspecialchars($prop['image_url']) ?>" class="card-img-top property-img" alt="<?= htmlspecialchars($prop['name']) ?>" loading="lazy" />
              <span class="badge gender-badge gender-<?= htmlspecialchars($prop['gender']) ?> position-absolute top-0 start-0 m-3 text-capitalize">
                <?= htmlspecialchars($prop['gender']) ?>
              </span>
              <span class="badge bg-dark bg-opacity-75 position-absolute top-0 end-0 m-3">
                <i class="bi bi-star-fill text-warning me-1"></i><?= number_format((float)$prop['rating'], 1) ?>
              </span>
            </div>
            <div class="card-body d-flex flex-column">
              <div class="small text-primary fw-semibold mb-1">
                <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($prop['city']) ?>
              </div>
              <h5 class="card-title fw-bold mb-1"><?= htmlspecialchars($prop['name']) ?></h5>
              <p class="text-muted small mb-3 flex-grow-1"><?= htmlspecialchars($prop['address']) ?></p>
              <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <div>
                  <span class="fs-5 fw-bold text-dark">&#8377;<?= number_format((int)$prop['price']) ?></span>
                  <span class="text-muted small">/ month</span>
                </div>
                <a href="property_detail.php?id=<?= (int)$prop['id'] ?>" class="btn btn-primary btn-sm px-3">View Details</a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
