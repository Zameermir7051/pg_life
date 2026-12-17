<?php
require_once __DIR__ . '/includes/db_connect.php';
$activePage = 'listings';

$propertyId = (int) ($_GET['id'] ?? 0);
if ($propertyId <= 0) {
    header('Location: property_list.php');
    exit;
}

$userId = $_SESSION['user_id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT p.*,
      (SELECT COUNT(*) FROM interested_users iu WHERE iu.property_id = p.id) AS interested_count,
      EXISTS(SELECT 1 FROM interested_users iu2 WHERE iu2.property_id = p.id AND iu2.user_id = ?) AS is_interested
    FROM properties p
    WHERE p.id = ?
    LIMIT 1
");
$stmt->execute([$userId, $propertyId]);
$property = $stmt->fetch();

if (!$property) {
    http_response_code(404);
    $pageTitle = 'Property Not Found | PG Life';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container py-5 text-center"><h2>Property not found</h2><a href="property_list.php" class="btn btn-primary mt-3">Back to Listings</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$aStmt = $pdo->prepare("
    SELECT a.name, a.type, a.icon
    FROM property_amenities pa
    INNER JOIN amenities a ON a.id = pa.amenity_id
    WHERE pa.property_id = ?
    ORDER BY a.type, a.name
");
$aStmt->execute([$propertyId]);
$amenities = $aStmt->fetchAll();

$groupedAmenities = [];
foreach ($amenities as $am) {
    $groupedAmenities[$am['type']][] = $am;
}

$gallery = json_decode($property['gallery_images'] ?? '[]', true);
if (!is_array($gallery) || empty($gallery)) {
    $gallery = [$property['image_url']];
}

$pageTitle = $property['name'] . ' | PG Life';
require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-light border-bottom py-3">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
        <li class="breadcrumb-item"><a href="property_list.php?city=<?= urlencode($property['city']) ?>" class="text-decoration-none"><?= htmlspecialchars($property['city']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($property['name']) ?></li>
      </ol>
    </nav>
  </div>
</section>

<section class="py-4">
  <div class="container">
    <div class="row g-4">
      <!-- Left Column: Gallery, Overview, Amenities -->
      <div class="col-lg-8">
        <!-- Bootstrap Image Carousel -->
        <div id="propertyCarousel" class="carousel slide rounded-4 overflow-hidden shadow-sm mb-3" data-bs-ride="carousel">
          <div class="carousel-inner">
            <?php foreach ($gallery as $idx => $imgUrl): ?>
              <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
                <img src="<?= htmlspecialchars($imgUrl) ?>" class="d-block w-100 detail-hero-img" alt="Property photo <?= $idx + 1 ?>" />
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($gallery) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#propertyCarousel" data-bs-slide="prev">
              <span class="carousel-control-prev-icon"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#propertyCarousel" data-bs-slide="next">
              <span class="carousel-control-next-icon"></span>
            </button>
          <?php endif; ?>
        </div>

        <!-- Thumbnail Strip -->
        <?php if (count($gallery) > 1): ?>
          <div class="d-flex gap-2 mb-4 overflow-auto pb-1">
            <?php foreach ($gallery as $idx => $imgUrl): ?>
              <img
                src="<?= htmlspecialchars($imgUrl) ?>"
                class="gallery-thumb rounded-3 <?= $idx === 0 ? 'active' : '' ?>"
                data-bs-target="#propertyCarousel"
                data-bs-slide-to="<?= $idx ?>"
                alt="Thumbnail <?= $idx + 1 ?>"
              />
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- Title & Description -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div>
              <span class="badge gender-badge gender-<?= htmlspecialchars($property['gender']) ?> text-capitalize mb-2">
                <?= htmlspecialchars($property['gender']) ?> PG
              </span>
              <h1 class="h3 fw-bold mb-1"><?= htmlspecialchars($property['name']) ?></h1>
              <p class="text-muted mb-0"><i class="bi bi-geo-alt-fill text-primary me-1"></i><?= htmlspecialchars($property['address']) ?></p>
            </div>
            <div class="text-end">
              <div class="badge bg-warning-subtle text-dark fs-6 px-3 py-2 rounded-3">
                <i class="bi bi-star-fill text-warning me-1"></i><?= number_format((float)$property['rating'], 1) ?> / 5.0
              </div>
            </div>
          </div>
          <hr />
          <h2 class="h5 fw-bold mb-2">About This Property</h2>
          <p class="text-secondary mb-0 lh-lg"><?= nl2br(htmlspecialchars($property['description'])) ?></p>
        </div>

        <!-- Amenities -->
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
          <h2 class="h5 fw-bold mb-3">Amenities & Facilities</h2>
          <div class="row g-3">
            <?php foreach ($groupedAmenities as $category => $items): ?>
              <div class="col-md-6">
                <h6 class="text-uppercase text-muted small fw-bold mb-2"><?= htmlspecialchars($category) ?></h6>
                <ul class="list-unstyled mb-0">
                  <?php foreach ($items as $item): ?>
                    <li class="d-flex align-items-center gap-2 py-1">
                      <i class="bi <?= htmlspecialchars($item['icon']) ?> text-primary"></i>
                      <span><?= htmlspecialchars($item['name']) ?></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Rating Breakdown -->
        <div class="card border-0 shadow-sm rounded-4 p-4">
          <h2 class="h5 fw-bold mb-3">Student Rating Breakdown</h2>
          <?php
            $metrics = [
              ['label' => 'Cleanliness', 'val' => (float)$property['rating_clean']],
              ['label' => 'Food Quality', 'val' => (float)$property['rating_food']],
              ['label' => 'Safety & Security', 'val' => (float)$property['rating_safety']],
            ];
            foreach ($metrics as $m):
              $pct = min(100, max(0, ($m['val'] / 5.0) * 100));
          ?>
            <div class="mb-3">
              <div class="d-flex justify-content-between small fw-semibold mb-1">
                <span><?= $m['label'] ?></span>
                <span><?= number_format($m['val'], 1) ?> / 5.0</span>
              </div>
              <div class="progress" style="height: 8px;">
                <div class="progress-bar bg-primary" style="width: <?= $pct ?>%"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Right Sticky Sidebar: Price & AJAX Interest Action -->
      <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 84px;">
          <div class="d-flex justify-content-between align-items-baseline mb-1">
            <div>
              <span class="fs-2 fw-bold text-dark">&#8377;<?= number_format((int)$property['price']) ?></span>
              <span class="text-muted">/ month</span>
            </div>
            <span class="badge bg-success-subtle text-success">Available</span>
          </div>
          <p class="small text-muted mb-4">Zero brokerage &middot; Direct student booking</p>

          <!-- AJAX Mark Interested / Shortlist Button -->
          <button
            type="button"
            id="detailInterestBtn"
            data-property-id="<?= (int)$property['id'] ?>"
            class="btn <?= $property['is_interested'] ? 'btn-danger' : 'btn-outline-danger' ?> w-100 py-2 fw-semibold mb-2 d-flex align-items-center justify-content-center gap-2"
          >
            <i class="bi <?= $property['is_interested'] ? 'bi-heart-fill' : 'bi-heart' ?>" id="detailInterestIcon"></i>
            <span id="detailInterestText"><?= $property['is_interested'] ? 'Shortlisted (Interested)' : 'Mark as Interested' ?></span>
            <span class="spinner-border spinner-border-sm d-none" id="detailInterestSpinner"></span>
          </button>

          <div class="text-center small text-muted mb-4">
            <i class="bi bi-people me-1"></i>
            <span id="detailInterestedCount"><?= (int)$property['interested_count'] ?></span> students interested
          </div>

          <button type="button" class="btn btn-primary w-100 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#visitModal">
            <i class="bi bi-calendar-check me-1"></i>Schedule a Free Visit
          </button>

          <div class="mt-4 pt-3 border-top small text-muted">
            <div class="d-flex align-items-center gap-2 mb-2">
              <i class="bi bi-shield-check text-success"></i> Verified student accommodation
            </div>
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-lightning-charge text-primary"></i> Instant shortlist sync across devices
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Schedule Visit Modal -->
<div class="modal fade" id="visitModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-bottom-0">
        <h5 class="modal-title fw-bold">Schedule a Visit</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted">Request a guided tour of <strong><?= htmlspecialchars($property['name']) ?></strong>.</p>
        <div id="visitAlert" class="alert d-none py-2 small" role="alert"></div>
        <form id="visitForm">
          <input type="hidden" name="property_id" value="<?= (int)$property['id'] ?>" />
          <div class="mb-3">
            <label class="form-label small fw-semibold">Your Full Name</label>
            <input type="text" name="visitor_name" class="form-control" placeholder="e.g. Rohan Kumar" value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Preferred Date</label>
            <input type="date" name="visit_date" class="form-control" required min="<?= date('Y-m-d') ?>" />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Your Contact Phone</label>
            <input type="tel" name="visitor_phone" class="form-control" placeholder="10-digit mobile number" pattern="[0-9+\-\s]{10,16}" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Notes (Optional)</label>
            <input type="text" name="notes" class="form-control" placeholder="e.g. Morning visit around 11 AM" maxlength="255" />
          </div>
          <button type="submit" class="btn btn-primary w-100 fw-semibold" id="visitSubmitBtn">
            <span class="btn-text">Confirm Visit Request</span>
            <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="js/property_detail.js?v=2"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
