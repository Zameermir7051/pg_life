<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/notify.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['is_owner_admin']);
    header('Location: admin_leads.php');
    exit;
}

$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_pass'])) {
    if (hash_equals($ADMIN_LEADS_PASSWORD, $_POST['admin_pass'])) {
        $_SESSION['is_owner_admin'] = true;
        header('Location: admin_leads.php');
        exit;
    } else {
        $loginError = 'Incorrect owner password.';
    }
}

$isAuthed = !empty($_SESSION['is_owner_admin']);
$visits = [];
$interests = [];
$tableError = '';

if ($isAuthed) {
    try {
        $visits = $pdo->query("
            SELECT vr.id, vr.visitor_name, vr.visitor_phone, vr.visit_date, vr.notes, vr.created_at,
                   p.name AS property_name, p.city
            FROM visit_requests vr
            INNER JOIN properties p ON p.id = vr.property_id
            ORDER BY vr.created_at DESC
        ")->fetchAll();
    } catch (PDOException $e) {
        $tableError = 'The visit_requests table is not created yet. Import database/add_visit_requests.sql in phpMyAdmin.';
    }

    $interests = $pdo->query("
        SELECT iu.created_at, u.name AS student_name, u.email, u.phone,
               p.name AS property_name, p.city
        FROM interested_users iu
        INNER JOIN users u ON u.id = iu.user_id
        INNER JOIN properties p ON p.id = iu.property_id
        ORDER BY iu.created_at DESC
    ")->fetchAll();
}

$pageTitle = 'Owner Leads & Visits | PG Life';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-5">
  <div class="container">
    <?php if (!$isAuthed): ?>
      <div class="row justify-content-center">
        <div class="col-md-5">
          <div class="card border-0 shadow-sm rounded-4 p-4">
            <h1 class="h4 fw-bold mb-1">Owner Leads Dashboard</h1>
            <p class="text-muted small mb-3">Enter your owner password from <code>includes/notify.php</code>.</p>
            <?php if ($loginError): ?>
              <div class="alert alert-danger py-2 small"><?= htmlspecialchars($loginError) ?></div>
            <?php endif; ?>
            <form method="POST">
              <div class="mb-3">
                <label class="form-label small fw-semibold">Owner Password</label>
                <input type="password" name="admin_pass" class="form-control" required autofocus />
              </div>
              <button type="submit" class="btn btn-primary w-100 fw-semibold">Unlock Dashboard</button>
            </form>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
          <h1 class="h3 fw-bold mb-0">Owner Leads &amp; Activity</h1>
          <p class="text-muted small mb-0">Live scheduled visits and interested students from MySQL.</p>
        </div>
        <a href="admin_leads.php?logout=1" class="btn btn-outline-danger btn-sm">Lock Dashboard</a>
      </div>

      <?php if ($tableError): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($tableError) ?></div>
      <?php endif; ?>

      <!-- Scheduled Visits -->
      <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h2 class="h5 fw-bold mb-3">Scheduled Visits (<?= count($visits) ?>)</h2>
        <?php if (empty($visits)): ?>
          <p class="text-muted small mb-0">No visits scheduled yet.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Visitor</th>
                  <th>Phone</th>
                  <th>Property</th>
                  <th>Visit Date</th>
                  <th>Notes</th>
                  <th>Submitted</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($visits as $v): ?>
                  <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($v['visitor_name']) ?></td>
                    <td><a href="tel:<?= htmlspecialchars($v['visitor_phone']) ?>"><?= htmlspecialchars($v['visitor_phone']) ?></a></td>
                    <td><?= htmlspecialchars($v['property_name']) ?> <span class="text-muted small">(<?= htmlspecialchars($v['city']) ?>)</span></td>
                    <td><span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($v['visit_date']) ?></span></td>
                    <td class="small text-muted"><?= htmlspecialchars($v['notes'] ?? '—') ?></td>
                    <td class="small text-muted"><?= htmlspecialchars($v['created_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- Interested Students -->
      <div class="card border-0 shadow-sm rounded-4 p-4">
        <h2 class="h5 fw-bold mb-3">Interested Students (<?= count($interests) ?>)</h2>
        <?php if (empty($interests)): ?>
          <p class="text-muted small mb-0">No interested students yet.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Student</th>
                  <th>Phone</th>
                  <th>Email</th>
                  <th>Property</th>
                  <th>Marked At</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($interests as $row): ?>
                  <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($row['student_name']) ?></td>
                    <td><a href="tel:<?= htmlspecialchars($row['phone']) ?>"><?= htmlspecialchars($row['phone']) ?></a></td>
                    <td class="small"><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['property_name']) ?> <span class="text-muted small">(<?= htmlspecialchars($row['city']) ?>)</span></td>
                    <td class="small text-muted"><?= htmlspecialchars($row['created_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
