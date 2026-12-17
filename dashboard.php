<?php
require_once __DIR__ . '/includes/db_connect.php';
if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'My Dashboard | PG Life';
$activePage = 'dashboard';
$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT id, name, email, phone, college_name, gender, created_at FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: api/logout.php');
    exit;
}

// Fetch user's shortlisted PGs directly (prevents stuck loading skeletons)
$sStmt = $pdo->prepare("
    SELECT
        p.id, p.name, p.city, p.address, p.price, p.gender, p.rating, p.image_url,
        (SELECT COUNT(*) FROM interested_users iu2 WHERE iu2.property_id = p.id) AS interested_count,
        iu.created_at AS shortlisted_at
    FROM interested_users iu
    INNER JOIN properties p ON p.id = iu.property_id
    WHERE iu.user_id = ?
    ORDER BY iu.created_at DESC
");
$sStmt->execute([$userId]);
$shortlisted = $sStmt->fetchAll();
foreach ($shortlisted as &$item) {
    $item['id'] = (int) $item['id'];
    $item['price'] = (int) $item['price'];
    $item['rating'] = (float) $item['rating'];
    $item['interested_count'] = (int) $item['interested_count'];
}
unset($item);

// Fetch user's scheduled visits (matched by user_id OR phone number)
$scheduledVisits = [];
try {
    $vStmt = $pdo->prepare("
        SELECT vr.id, vr.property_id, vr.visitor_name, vr.visitor_phone, vr.visit_date, vr.notes, vr.created_at,
               p.name AS property_name, p.city, p.address, p.price, p.image_url
        FROM visit_requests vr
        INNER JOIN properties p ON p.id = vr.property_id
        WHERE vr.user_id = ? OR vr.visitor_phone = ?
        ORDER BY vr.visit_date ASC, vr.created_at DESC
    ");
    $vStmt->execute([$userId, $user['phone']]);
    $scheduledVisits = $vStmt->fetchAll();
} catch (PDOException $e) {
    $scheduledVisits = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="bg-light border-bottom py-4">
  <div class="container">
    <h1 class="h3 fw-bold mb-1">My Profile &amp; Activity</h1>
    <p class="text-muted small mb-0">Manage your account details, shortlisted PGs, and scheduled visits.</p>
  </div>
</section>

<section class="py-4">
  <div class="container">
    <!-- Profile Card with Edit Details & Change Password buttons -->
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
        <div class="col-md-auto d-flex flex-wrap gap-2">
          <a href="edit_profile.php" class="btn btn-outline-primary btn-sm fw-semibold px-3">
            <i class="bi bi-pencil-square me-1"></i>Edit Details
          </a>
          <a href="change_password.php" class="btn btn-primary btn-sm fw-semibold px-3">
            <i class="bi bi-shield-lock me-1"></i>Change Password
          </a>
        </div>
      </div>
    </div>

    <!-- My Interested / Shortlisted PGs (React-powered with immediate initial data) -->
    <div class="mb-5">
      <h2 class="h4 fw-bold mb-3">My Interested / Shortlisted PGs</h2>
      <div id="react-shortlist-root">
        <?php if (empty($shortlisted)): ?>
          <div class="text-center py-5 bg-light rounded-4">
            <i class="bi bi-heart fs-1 text-muted"></i>
            <h5 class="fw-bold mt-2">Your shortlist is empty</h5>
            <p class="text-muted small mb-3">Explore PGs and tap the heart icon to save your favorite options.</p>
            <a href="property_list.php" class="btn btn-primary btn-sm">Explore PGs</a>
          </div>
        <?php else: ?>
          <div class="row g-4">
            <?php foreach ($shortlisted as $prop): ?>
              <div class="col-md-6 col-lg-4">
                <div class="card property-card h-100 border-0 shadow-sm overflow-hidden">
                  <img src="<?= htmlspecialchars(str_replace('w=900&q=80', 'w=520&q=70', $prop['image_url'])) ?>" class="card-img-top property-img" alt="<?= htmlspecialchars($prop['name']) ?>" loading="lazy" />
                  <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <span class="small text-primary fw-semibold"><?= htmlspecialchars($prop['city']) ?></span>
                      <span class="badge bg-warning-subtle text-dark">
                        <i class="bi bi-star-fill text-warning me-1"></i><?= number_format($prop['rating'], 1) ?>
                      </span>
                    </div>
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($prop['name']) ?></h5>
                    <p class="text-muted small mb-3 flex-grow-1"><?= htmlspecialchars($prop['address']) ?></p>
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                      <span class="fw-bold">&#8377;<?= number_format($prop['price']) ?>/mo</span>
                      <a href="property_detail.php?id=<?= $prop['id'] ?>" class="btn btn-primary btn-sm">View</a>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- My Scheduled Visits -->
    <div>
      <h2 class="h4 fw-bold mb-3">My Scheduled Visits (<?= count($scheduledVisits) ?>)</h2>
      <?php if (empty($scheduledVisits)): ?>
        <div class="text-center py-5 bg-light rounded-4">
          <i class="bi bi-calendar-event fs-1 text-muted"></i>
          <h5 class="fw-bold mt-2">No scheduled visits yet</h5>
          <p class="text-muted small mb-3">Open any PG property and click "Schedule a Free Visit" to book a tour.</p>
          <a href="property_list.php" class="btn btn-outline-primary btn-sm">Browse PGs</a>
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($scheduledVisits as $v): ?>
            <div class="col-md-6 col-lg-4">
              <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden">
                <img src="<?= htmlspecialchars(str_replace('w=900&q=80', 'w=520&q=70', $v['image_url'])) ?>" class="card-img-top property-img" alt="<?= htmlspecialchars($v['property_name']) ?>" loading="lazy" />
                <div class="card-body d-flex flex-column">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small text-primary fw-semibold"><?= htmlspecialchars($v['city']) ?></span>
                    <span class="badge bg-success-subtle text-success">
                      <i class="bi bi-calendar-check me-1"></i><?= htmlspecialchars($v['visit_date']) ?>
                    </span>
                  </div>
                  <h5 class="fw-bold mb-1"><?= htmlspecialchars($v['property_name']) ?></h5>
                  <p class="text-muted small mb-2"><?= htmlspecialchars($v['address']) ?></p>
                  <?php if (!empty($v['notes'])): ?>
                    <p class="small text-secondary bg-light rounded-3 p-2 mb-3">
                      <i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars($v['notes']) ?>
                    </p>
                  <?php endif; ?>
                  <div class="d-flex justify-content-between align-items-center pt-3 mt-auto border-top">
                    <span class="fw-bold">&#8377;<?= number_format((int)$v['price']) ?>/mo</span>
                    <a href="property_detail.php?id=<?= (int)$v['property_id'] ?>" class="btn btn-outline-primary btn-sm">View Property</a>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<script>
  window.__INITIAL_SHORTLIST__ = <?= json_encode($shortlisted, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script crossorigin src="https://cdn.jsdelivr.net/npm/react@18.3.1/umd/react.production.min.js"></script>
<script crossorigin src="https://cdn.jsdelivr.net/npm/react-dom@18.3.1/umd/react-dom.production.min.js"></script>
<script src="js/components/ShortlistApp.js?v=2"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
