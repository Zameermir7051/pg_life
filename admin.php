<?php
require_once __DIR__ . '/includes/db_connect.php';
if (file_exists(__DIR__ . '/includes/notify.php')) {
    require_once __DIR__ . '/includes/notify.php';
}

// Uses the same owner password from includes/notify.php ($ADMIN_LEADS_PASSWORD),
// or falls back to this default if notify.php is not configured.
$ADMIN_PANEL_PASSWORD = (isset($ADMIN_LEADS_PASSWORD) && $ADMIN_LEADS_PASSWORD !== '')
    ? $ADMIN_LEADS_PASSWORD
    : 'PGLifeAdmin@2026';

// CSRF token
if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(24));
}
$csrfToken = $_SESSION['admin_csrf'];

// Logout
if (isset($_GET['logout'])) {
    unset($_SESSION['is_owner_admin']);
    header('Location: admin.php');
    exit;
}

// Login
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'admin_login') {
    $pass = (string) ($_POST['admin_pass'] ?? '');
    if (hash_equals($ADMIN_PANEL_PASSWORD, $pass)) {
        $_SESSION['is_owner_admin'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $loginError = 'Incorrect admin password.';
    }
}

$isAuthed = !empty($_SESSION['is_owner_admin']);
$allowedTabs = ['overview', 'properties', 'cities', 'amenities', 'users', 'leads'];
$tab = in_array($_GET['tab'] ?? 'overview', $allowedTabs, true) ? ($_GET['tab'] ?? 'overview') : 'overview';

function admin_flash(string $type, string $msg): void {
    $_SESSION['admin_flash'] = ['type' => $type, 'msg' => $msg];
}

function admin_redirect(string $tab): void {
    header('Location: admin.php?tab=' . urlencode($tab));
    exit;
}

// Handle all authenticated POST CRUD actions
if ($isAuthed && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'admin_login') {
    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        admin_flash('danger', 'Security token expired. Please try again.');
        admin_redirect($tab);
    }

    $action = $_POST['action'] ?? '';
    $returnTab = in_array($_POST['return_tab'] ?? $tab, $allowedTabs, true) ? ($_POST['return_tab'] ?? $tab) : 'overview';

    try {
        // ==================== PROPERTIES CRUD ====================
        if ($action === 'save_property') {
            $id           = (int) ($_POST['id'] ?? 0);
            $name         = trim($_POST['name'] ?? '');
            $city         = trim($_POST['city'] ?? '');
            $customCity   = trim($_POST['custom_city'] ?? '');
            if ($city === '__custom__' && $customCity !== '') {
                $city = $customCity;
            }
            $address      = trim($_POST['address'] ?? '');
            $description  = trim($_POST['description'] ?? '');
            $price        = max(0, (int) ($_POST['price'] ?? 0));
            $gender       = in_array($_POST['gender'] ?? '', ['male', 'female', 'unisex'], true) ? $_POST['gender'] : 'unisex';
            $ratingClean  = max(1.0, min(5.0, (float) ($_POST['rating_clean'] ?? 4.5)));
            $ratingFood   = max(1.0, min(5.0, (float) ($_POST['rating_food'] ?? 4.5)));
            $ratingSafety = max(1.0, min(5.0, (float) ($_POST['rating_safety'] ?? 4.5)));
            $rating       = isset($_POST['rating']) && $_POST['rating'] !== ''
                ? max(1.0, min(5.0, (float) $_POST['rating']))
                : round(($ratingClean + $ratingFood + $ratingSafety) / 3, 1);

            $imageUrl = trim($_POST['image_url'] ?? '');

            // Optional direct image upload from device
            if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
                $tmpPath = $_FILES['image_file']['tmp_name'];
                $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
                $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
                if (!in_array($ext, $allowedExts, true)) {
                    throw new RuntimeException('Only JPG, PNG, or WEBP images are allowed.');
                }
                if ($_FILES['image_file']['size'] > 5 * 1024 * 1024) {
                    throw new RuntimeException('Image must be under 5 MB.');
                }
                $uploadDir = __DIR__ . '/uploads/properties';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $newFilename = 'pg_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (!move_uploaded_file($tmpPath, $uploadDir . '/' . $newFilename)) {
                    throw new RuntimeException('Failed to save uploaded image.');
                }
                $imageUrl = 'uploads/properties/' . $newFilename;
            }

            if ($imageUrl === '') {
                $imageUrl = 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
            }

            // Gallery URLs (one per line -> JSON array)
            $galleryRaw = trim($_POST['gallery_images'] ?? '');
            $galleryArr = [];
            if ($galleryRaw !== '') {
                foreach (preg_split('/\r\n|\r|\n/', $galleryRaw) as $line) {
                    $line = trim($line);
                    if ($line !== '') {
                        $galleryArr[] = $line;
                    }
                }
            }
            $galleryJson = $galleryArr ? json_encode($galleryArr, JSON_UNESCAPED_SLASHES) : null;

            if ($name === '' || $city === '' || $address === '' || $price <= 0) {
                throw new RuntimeException('Property name, city, address, and valid rent are required.');
            }
            if ($description === '') {
                $description = "Comfortable student PG accommodation in {$city} with modern amenities.";
            }

            $amenityIds = array_map('intval', $_POST['amenities'] ?? []);

            $pdo->beginTransaction();
            if ($id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE properties
                    SET name = ?, city = ?, address = ?, description = ?, price = ?, gender = ?,
                        rating = ?, rating_clean = ?, rating_food = ?, rating_safety = ?,
                        image_url = ?, gallery_images = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $name, $city, $address, $description, $price, $gender,
                    $rating, $ratingClean, $ratingFood, $ratingSafety,
                    $imageUrl, $galleryJson, $id
                ]);
                $propId = $id;
                $msg = "Updated property \"{$name}\".";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO properties
                    (name, city, address, description, price, gender, rating, rating_clean, rating_food, rating_safety, image_url, gallery_images)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $name, $city, $address, $description, $price, $gender,
                    $rating, $ratingClean, $ratingFood, $ratingSafety,
                    $imageUrl, $galleryJson
                ]);
                $propId = (int) $pdo->lastInsertId();
                $msg = "Added new property \"{$name}\".";
            }

            // Sync amenities
            $pdo->prepare("DELETE FROM property_amenities WHERE property_id = ?")->execute([$propId]);
            if ($amenityIds) {
                $insAm = $pdo->prepare("INSERT IGNORE INTO property_amenities (property_id, amenity_id) VALUES (?, ?)");
                foreach ($amenityIds as $aid) {
                    if ($aid > 0) {
                        $insAm->execute([$propId, $aid]);
                    }
                }
            }
            $pdo->commit();
            admin_flash('success', $msg);
        } elseif ($action === 'delete_property') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM properties WHERE id = ?")->execute([$id]);
                admin_flash('success', 'Property deleted.');
            }
        }

        // ==================== CITIES CRUD ====================
        elseif ($action === 'save_city') {
            $id       = (int) ($_POST['id'] ?? 0);
            $name     = trim($_POST['name'] ?? '');
            $subtitle = trim($_POST['subtitle'] ?? '');
            $icon     = trim($_POST['icon'] ?? 'bi-buildings');
            $isActive = !empty($_POST['is_active']) ? 1 : 0;

            if ($name === '') {
                throw new RuntimeException('City name is required.');
            }

            if ($id > 0) {
                // Check old city name to cascade rename into properties table
                $oldStmt = $pdo->prepare("SELECT name FROM cities WHERE id = ?");
                $oldStmt->execute([$id]);
                $oldName = $oldStmt->fetchColumn();

                $pdo->beginTransaction();
                $stmt = $pdo->prepare("UPDATE cities SET name = ?, subtitle = ?, icon = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$name, $subtitle, $icon, $isActive, $id]);
                if ($oldName && $oldName !== $name) {
                    $pdo->prepare("UPDATE properties SET city = ? WHERE city = ?")->execute([$name, $oldName]);
                }
                $pdo->commit();
                admin_flash('success', "Updated city \"{$name}\".");
            } else {
                $stmt = $pdo->prepare("INSERT INTO cities (name, subtitle, icon, is_active) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $subtitle, $icon, $isActive]);
                admin_flash('success', "Added city \"{$name}\".");
            }
        } elseif ($action === 'delete_city') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM cities WHERE id = ?")->execute([$id]);
                admin_flash('success', 'City removed from city directory.');
            }
        }

        // ==================== AMENITIES CRUD ====================
        elseif ($action === 'save_amenity') {
            $id   = (int) ($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $type = in_array($_POST['type'] ?? '', ['Building', 'Common Area', 'Bedroom', 'Washroom'], true)
                ? $_POST['type'] : 'Common Area';
            $icon = trim($_POST['icon'] ?? 'bi-check-circle');

            if ($name === '') {
                throw new RuntimeException('Amenity name is required.');
            }
            if ($id > 0) {
                $pdo->prepare("UPDATE amenities SET name = ?, type = ?, icon = ? WHERE id = ?")
                    ->execute([$name, $type, $icon, $id]);
                admin_flash('success', "Updated amenity \"{$name}\".");
            } else {
                $pdo->prepare("INSERT INTO amenities (name, type, icon) VALUES (?, ?, ?)")
                    ->execute([$name, $type, $icon]);
                admin_flash('success', "Added amenity \"{$name}\".");
            }
        } elseif ($action === 'delete_amenity') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM amenities WHERE id = ?")->execute([$id]);
                admin_flash('success', 'Amenity deleted.');
            }
        }

        // ==================== USERS CRUD ====================
        elseif ($action === 'save_user') {
            $id      = (int) ($_POST['id'] ?? 0);
            $name    = trim($_POST['name'] ?? '');
            $email   = strtolower(trim($_POST['email'] ?? ''));
            $phone   = trim($_POST['phone'] ?? '');
            $college = trim($_POST['college_name'] ?? '');
            $gender  = in_array($_POST['gender'] ?? '', ['male', 'female', 'other'], true) ? $_POST['gender'] : null;
            $pass    = (string) ($_POST['password'] ?? '');

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
                throw new RuntimeException('Valid name, email, and phone number are required.');
            }

            if ($id > 0) {
                if ($pass !== '') {
                    if (strlen($pass) < 6) {
                        throw new RuntimeException('New password must be at least 6 characters.');
                    }
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $pdo->prepare("
                        UPDATE users SET name = ?, email = ?, phone = ?, college_name = ?, gender = ?, password = ?
                        WHERE id = ?
                    ")->execute([$name, $email, $phone, $college !== '' ? $college : null, $gender, $hash, $id]);
                } else {
                    $pdo->prepare("
                        UPDATE users SET name = ?, email = ?, phone = ?, college_name = ?, gender = ?
                        WHERE id = ?
                    ")->execute([$name, $email, $phone, $college !== '' ? $college : null, $gender, $id]);
                }
                admin_flash('success', "Updated user \"{$name}\".");
            } else {
                if (strlen($pass) < 6) {
                    throw new RuntimeException('Password (min 6 characters) is required when creating a new user.');
                }
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare("
                    INSERT INTO users (name, email, password, phone, college_name, gender)
                    VALUES (?, ?, ?, ?, ?, ?)
                ")->execute([$name, $email, $hash, $phone, $college !== '' ? $college : null, $gender]);
                admin_flash('success', "Created user \"{$name}\".");
            }
        } elseif ($action === 'delete_user') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
                admin_flash('success', 'User deleted.');
            }
        }

        // ==================== LEADS (VISITS & SHORTLISTS) ====================
        elseif ($action === 'delete_visit') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $pdo->prepare("DELETE FROM visit_requests WHERE id = ?")->execute([$id]);
                admin_flash('success', 'Visit request deleted.');
            }
        } elseif ($action === 'delete_interest') {
            $uid = (int) ($_POST['user_id'] ?? 0);
            $pid = (int) ($_POST['property_id'] ?? 0);
            if ($uid > 0 && $pid > 0) {
                $pdo->prepare("DELETE FROM interested_users WHERE user_id = ? AND property_id = ?")->execute([$uid, $pid]);
                admin_flash('success', 'Shortlist entry removed.');
            }
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        admin_flash('danger', $e->getMessage());
    }

    admin_redirect($returnTab);
}

$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

// Load dashboard data when authenticated
$stats = ['properties' => 0, 'cities' => 0, 'users' => 0, 'visits' => 0, 'shortlists' => 0, 'amenities' => 0];
$citiesTableMissing = false;
$visitsTableMissing = false;
$allCities = [];
$cityNamesForSelect = [];
$allAmenities = [];
$propertiesList = [];
$propAmenityMap = [];
$usersList = [];
$visitsList = [];
$interestsList = [];

if ($isAuthed) {
    $stats['properties'] = (int) $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
    $stats['users']      = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['shortlists'] = (int) $pdo->query("SELECT COUNT(*) FROM interested_users")->fetchColumn();
    $stats['amenities']  = (int) $pdo->query("SELECT COUNT(*) FROM amenities")->fetchColumn();

    // Cities
    try {
        $allCities = $pdo->query("
            SELECT c.*, (SELECT COUNT(*) FROM properties p WHERE p.city = c.name) AS property_count
            FROM cities c
            ORDER BY c.id ASC
        ")->fetchAll();
        $stats['cities'] = count($allCities);
        $cityNamesForSelect = array_column($allCities, 'name');
    } catch (PDOException $e) {
        $citiesTableMissing = true;
        $propCities = $pdo->query("SELECT DISTINCT city FROM properties ORDER BY city ASC")->fetchAll(PDO::FETCH_COLUMN);
        $stats['cities'] = count($propCities);
        $cityNamesForSelect = $propCities;
    }

    // Merge any city names already used in properties
    $existingPropCities = $pdo->query("SELECT DISTINCT city FROM properties ORDER BY city ASC")->fetchAll(PDO::FETCH_COLUMN);
    $cityNamesForSelect = array_values(array_unique(array_merge($cityNamesForSelect, $existingPropCities)));
    sort($cityNamesForSelect);

    // Visits count
    try {
        $stats['visits'] = (int) $pdo->query("SELECT COUNT(*) FROM visit_requests")->fetchColumn();
    } catch (PDOException $e) {
        $visitsTableMissing = true;
    }

    // Amenities
    $allAmenities = $pdo->query("
        SELECT a.*, (SELECT COUNT(*) FROM property_amenities pa WHERE pa.amenity_id = a.id) AS used_count
        FROM amenities a
        ORDER BY a.type ASC, a.name ASC
    ")->fetchAll();

    // Tab-specific queries
    if ($tab === 'properties' || $tab === 'overview') {
        $pSearch = trim($_GET['q'] ?? '');
        $pCity   = trim($_GET['city'] ?? '');
        $where = [];
        $params = [];
        if ($pSearch !== '') {
            $where[] = "(p.name LIKE ? OR p.address LIKE ? OR p.city LIKE ?)";
            $like = '%' . $pSearch . '%';
            $params = array_merge($params, [$like, $like, $like]);
        }
        if ($pCity !== '') {
            $where[] = "p.city = ?";
            $params[] = $pCity;
        }
        $wSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $pStmt = $pdo->prepare("
            SELECT p.*,
              (SELECT COUNT(*) FROM interested_users iu WHERE iu.property_id = p.id) AS interested_count
            FROM properties p
            {$wSql}
            ORDER BY p.id DESC
        ");
        $pStmt->execute($params);
        $propertiesList = $pStmt->fetchAll();

        $paRows = $pdo->query("SELECT property_id, amenity_id FROM property_amenities")->fetchAll();
        foreach ($paRows as $r) {
            $propAmenityMap[(int)$r['property_id']][] = (int)$r['amenity_id'];
        }
    }

    if ($tab === 'users' || $tab === 'overview') {
        $uSearch = trim($_GET['uq'] ?? '');
        if ($uSearch !== '') {
            $uStmt = $pdo->prepare("
                SELECT u.*, (SELECT COUNT(*) FROM interested_users iu WHERE iu.user_id = u.id) AS shortlist_count
                FROM users u
                WHERE u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?
                ORDER BY u.id DESC
            ");
            $like = '%' . $uSearch . '%';
            $uStmt->execute([$like, $like, $like]);
            $usersList = $uStmt->fetchAll();
        } else {
            $limitSql = ($tab === 'overview') ? 'LIMIT 5' : '';
            $usersList = $pdo->query("
                SELECT u.*, (SELECT COUNT(*) FROM interested_users iu WHERE iu.user_id = u.id) AS shortlist_count
                FROM users u
                ORDER BY u.id DESC
                {$limitSql}
            ")->fetchAll();
        }
    }

    if ($tab === 'leads' || $tab === 'overview') {
        if (!$visitsTableMissing) {
            $limitSql = ($tab === 'overview') ? 'LIMIT 5' : '';
            $visitsList = $pdo->query("
                SELECT vr.*, p.name AS property_name, p.city
                FROM visit_requests vr
                INNER JOIN properties p ON p.id = vr.property_id
                ORDER BY vr.created_at DESC
                {$limitSql}
            ")->fetchAll();
        }
        if ($tab === 'leads') {
            $interestsList = $pdo->query("
                SELECT iu.user_id, iu.property_id, iu.created_at,
                       u.name AS student_name, u.email, u.phone,
                       p.name AS property_name, p.city
                FROM interested_users iu
                INNER JOIN users u ON u.id = iu.user_id
                INNER JOIN properties p ON p.id = iu.property_id
                ORDER BY iu.created_at DESC
            ")->fetchAll();
        }
    }
}

$iconChoices = [
    'bi-buildings' => 'Buildings',
    'bi-bank' => 'Heritage / Campus',
    'bi-water' => 'Coastal / Lake',
    'bi-cpu' => 'Tech Hub',
    'bi-gem' => 'Metro / Gem',
    'bi-mortarboard' => 'University',
    'bi-tree' => 'Green / Hills',
    'bi-geo-alt' => 'Location Pin',
    'bi-house-heart' => 'Student Home',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Control Panel | PG Life</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Inter', sans-serif; background: #f4f6fb; }
    .admin-sidebar {
      width: 250px; min-height: 100vh; background: #0f172a; color: #cbd5e1;
      position: fixed; top: 0; left: 0; z-index: 1030;
    }
    .admin-sidebar .nav-link {
      color: #cbd5e1; border-radius: 10px; padding: 10px 14px; font-weight: 500;
      display: flex; align-items: center; gap: 10px; margin-bottom: 4px;
    }
    .admin-sidebar .nav-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
    .admin-sidebar .nav-link.active { background: #2563eb; color: #fff; }
    .admin-main { margin-left: 250px; padding: 24px; }
    .mobile-topbar { display: none; background: #0f172a; color: #fff; }
    .mobile-tabs { display: none; overflow-x: auto; white-space: nowrap; background: #1e293b; padding: 8px 12px; gap: 6px; }
    .mobile-tabs a { color: #cbd5e1; text-decoration: none; padding: 6px 12px; border-radius: 999px; font-size: 0.85rem; font-weight: 500; display: inline-block; }
    .mobile-tabs a.active { background: #2563eb; color: #fff; }
    .kpi-card { border: 0; border-radius: 16px; box-shadow: 0 4px 16px rgba(15,23,42,0.05); }
    .thumb-img { width: 58px; height: 42px; object-fit: cover; border-radius: 8px; }
    @media (max-width: 991.98px) {
      .admin-sidebar { display: none; }
      .mobile-topbar { display: flex; }
      .mobile-tabs { display: flex; }
      .admin-main { margin-left: 0; padding: 16px; }
    }
  </style>
</head>
<body>

<?php if (!$isAuthed): ?>
  <div class="container min-vh-100 d-flex align-items-center justify-content-center py-5">
    <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5" style="max-width: 430px; width: 100%;">
      <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-4 bg-primary text-white mb-3" style="width:56px;height:56px;font-size:1.5rem;">
          <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h1 class="h4 fw-bold mb-1">PG Life Control Panel</h1>
        <p class="text-muted small mb-0">Sign in with your owner password to manage properties, cities, amenities, users, and leads.</p>
      </div>
      <?php if ($loginError): ?>
        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($loginError) ?></div>
      <?php endif; ?>
      <form method="POST">
        <input type="hidden" name="action" value="admin_login" />
        <div class="mb-3">
          <label class="form-label small fw-semibold">Owner Password</label>
          <input type="password" name="admin_pass" class="form-control form-control-lg" placeholder="Enter admin password" required autofocus />
          <div class="form-text">Uses <code>$ADMIN_LEADS_PASSWORD</code> from <code>includes/notify.php</code>.</div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
          <i class="bi bi-box-arrow-in-right me-1"></i>Unlock Control Panel
        </button>
      </form>
      <div class="text-center mt-3">
        <a href="index.php" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Website</a>
      </div>
    </div>
  </div>
<?php else: ?>

  <!-- Desktop Sidebar -->
  <aside class="admin-sidebar d-flex flex-column p-3">
    <div class="d-flex align-items-center gap-2 px-2 py-2 mb-3 border-bottom border-secondary border-opacity-25">
      <span class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;">
        <i class="bi bi-houses-fill"></i>
      </span>
      <div>
        <div class="fw-bold text-white lh-1">PG Life</div>
        <small class="text-secondary">Admin Panel</small>
      </div>
    </div>

    <nav class="nav flex-column flex-grow-1">
      <a class="nav-link <?= $tab === 'overview' ? 'active' : '' ?>" href="admin.php?tab=overview"><i class="bi bi-speedometer2"></i>Overview</a>
      <a class="nav-link <?= $tab === 'properties' ? 'active' : '' ?>" href="admin.php?tab=properties"><i class="bi bi-building"></i>Properties <span class="badge bg-light text-dark ms-auto"><?= $stats['properties'] ?></span></a>
      <a class="nav-link <?= $tab === 'cities' ? 'active' : '' ?>" href="admin.php?tab=cities"><i class="bi bi-geo-alt"></i>Cities <span class="badge bg-light text-dark ms-auto"><?= $stats['cities'] ?></span></a>
      <a class="nav-link <?= $tab === 'amenities' ? 'active' : '' ?>" href="admin.php?tab=amenities"><i class="bi bi-stars"></i>Amenities <span class="badge bg-light text-dark ms-auto"><?= $stats['amenities'] ?></span></a>
      <a class="nav-link <?= $tab === 'users' ? 'active' : '' ?>" href="admin.php?tab=users"><i class="bi bi-people"></i>Users <span class="badge bg-light text-dark ms-auto"><?= $stats['users'] ?></span></a>
      <a class="nav-link <?= $tab === 'leads' ? 'active' : '' ?>" href="admin.php?tab=leads"><i class="bi bi-calendar-check"></i>Visits &amp; Leads <span class="badge bg-light text-dark ms-auto"><?= $stats['visits'] ?></span></a>
    </nav>

    <div class="pt-3 border-top border-secondary border-opacity-25 d-grid gap-2">
      <a href="index.php" target="_blank" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>View Live Site</a>
      <a href="admin.php?logout=1" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
    </div>
  </aside>

  <!-- Mobile Top Bar & Tabs -->
  <div class="mobile-topbar justify-content-between align-items-center px-3 py-2">
    <div class="fw-bold"><i class="bi bi-houses-fill text-primary me-2"></i>PG Life Admin</div>
    <div class="d-flex gap-2">
      <a href="index.php" class="btn btn-outline-light btn-sm py-1 px-2"><i class="bi bi-globe"></i></a>
      <a href="admin.php?logout=1" class="btn btn-danger btn-sm py-1 px-2"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </div>
  <div class="mobile-tabs">
    <a class="<?= $tab === 'overview' ? 'active' : '' ?>" href="admin.php?tab=overview">Overview</a>
    <a class="<?= $tab === 'properties' ? 'active' : '' ?>" href="admin.php?tab=properties">Properties (<?= $stats['properties'] ?>)</a>
    <a class="<?= $tab === 'cities' ? 'active' : '' ?>" href="admin.php?tab=cities">Cities (<?= $stats['cities'] ?>)</a>
    <a class="<?= $tab === 'amenities' ? 'active' : '' ?>" href="admin.php?tab=amenities">Amenities</a>
    <a class="<?= $tab === 'users' ? 'active' : '' ?>" href="admin.php?tab=users">Users (<?= $stats['users'] ?>)</a>
    <a class="<?= $tab === 'leads' ? 'active' : '' ?>" href="admin.php?tab=leads">Visits &amp; Leads</a>
  </div>

  <!-- Main Content -->
  <main class="admin-main">
    <?php if ($flash): ?>
      <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <?= htmlspecialchars($flash['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if ($citiesTableMissing): ?>
      <div class="alert alert-warning rounded-3 shadow-sm small">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        <strong>Cities table not created yet:</strong> Run <code>database/add_cities_table.sql</code> in phpMyAdmin so you can add, edit, and delete cities directly from this panel.
      </div>
    <?php endif; ?>

    <!-- ==================== OVERVIEW TAB ==================== -->
    <?php if ($tab === 'overview'): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
          <h1 class="h4 fw-bold mb-0">Dashboard Overview</h1>
          <p class="text-muted small mb-0">Live statistics and quick actions for mirzameer.site.je</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <a href="admin.php?tab=properties" class="btn btn-primary btn-sm fw-semibold"><i class="bi bi-plus-lg me-1"></i>Manage Properties</a>
          <a href="admin.php?tab=cities" class="btn btn-outline-primary btn-sm fw-semibold"><i class="bi bi-geo-alt me-1"></i>Manage Cities</a>
          <a href="admin.php?tab=users" class="btn btn-outline-dark btn-sm fw-semibold"><i class="bi bi-people me-1"></i>Manage Users</a>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl">
          <div class="card kpi-card p-3">
            <div class="text-muted small">Properties</div>
            <div class="fs-3 fw-bold text-primary"><?= $stats['properties'] ?></div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
          <div class="card kpi-card p-3">
            <div class="text-muted small">Cities</div>
            <div class="fs-3 fw-bold text-success"><?= $stats['cities'] ?></div>
          </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
          <div class="card kpi-card p-3">
            <div class="text-muted small">Registered Users</div>
            <div class="fs-3 fw-bold text-dark"><?= $stats['users'] ?></div>
          </div>
        </div>
        <div class="col-6 col-md-6 col-xl">
          <div class="card kpi-card p-3">
            <div class="text-muted small">Scheduled Visits</div>
            <div class="fs-3 fw-bold text-warning"><?= $stats['visits'] ?></div>
          </div>
        </div>
        <div class="col-12 col-md-6 col-xl">
          <div class="card kpi-card p-3">
            <div class="text-muted small">Shortlisted Leads</div>
            <div class="fs-3 fw-bold text-danger"><?= $stats['shortlists'] ?></div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-6">
          <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2 class="h6 fw-bold mb-0"><i class="bi bi-calendar-check text-primary me-1"></i>Recent Visit Requests</h2>
              <a href="admin.php?tab=leads" class="small text-decoration-none">View all</a>
            </div>
            <?php if (!$visitsList): ?>
              <p class="text-muted small mb-0">No scheduled visits yet.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light"><tr><th>Visitor</th><th>PG</th><th>Date</th></tr></thead>
                  <tbody>
                    <?php foreach ($visitsList as $v): ?>
                      <tr>
                        <td>
                          <div class="fw-semibold small"><?= htmlspecialchars($v['visitor_name']) ?></div>
                          <a href="tel:<?= htmlspecialchars($v['visitor_phone']) ?>" class="small text-muted text-decoration-none"><?= htmlspecialchars($v['visitor_phone']) ?></a>
                        </td>
                        <td class="small"><?= htmlspecialchars($v['property_name']) ?> <span class="text-muted">(<?= htmlspecialchars($v['city']) ?>)</span></td>
                        <td class="small text-nowrap"><?= htmlspecialchars($v['visit_date']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-plus text-success me-1"></i>Newest Users</h2>
              <a href="admin.php?tab=users" class="small text-decoration-none">View all</a>
            </div>
            <?php if (!$usersList): ?>
              <p class="text-muted small mb-0">No users registered yet.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Phone</th></tr></thead>
                  <tbody>
                    <?php foreach ($usersList as $u): ?>
                      <tr>
                        <td class="fw-semibold small"><?= htmlspecialchars($u['name']) ?></td>
                        <td class="small"><?= htmlspecialchars($u['email']) ?></td>
                        <td class="small"><?= htmlspecialchars($u['phone']) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

    <!-- ==================== PROPERTIES TAB ==================== -->
    <?php elseif ($tab === 'properties'): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h1 class="h4 fw-bold mb-0">Manage Properties</h1>
          <p class="text-muted small mb-0">Add, edit, or delete PG listings and their amenities</p>
        </div>
        <button class="btn btn-primary fw-semibold" onclick="openPropertyModal(null)">
          <i class="bi bi-plus-lg me-1"></i>Add Property
        </button>
      </div>

      <form method="GET" class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <input type="hidden" name="tab" value="properties" />
        <div class="row g-2">
          <div class="col-md-5">
            <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" class="form-control form-control-sm" placeholder="Search by PG name, address, or city..." />
          </div>
          <div class="col-md-4">
            <select name="city" class="form-select form-select-sm">
              <option value="">All Cities</option>
              <?php foreach ($cityNamesForSelect as $cn): ?>
                <option value="<?= htmlspecialchars($cn) ?>" <?= ($_GET['city'] ?? '') === $cn ? 'selected' : '' ?>><?= htmlspecialchars($cn) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-dark btn-sm flex-grow-1">Filter</button>
            <a href="admin.php?tab=properties" class="btn btn-outline-secondary btn-sm">Reset</a>
          </div>
        </div>
      </form>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Property</th>
                <th>City</th>
                <th>Rent</th>
                <th>Gender</th>
                <th>Rating</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$propertiesList): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No properties found.</td></tr>
              <?php else: foreach ($propertiesList as $p):
                $pPayload = [
                    'id' => (int)$p['id'],
                    'name' => $p['name'],
                    'city' => $p['city'],
                    'address' => $p['address'],
                    'description' => $p['description'],
                    'price' => (int)$p['price'],
                    'gender' => $p['gender'],
                    'rating' => (float)$p['rating'],
                    'rating_clean' => (float)$p['rating_clean'],
                    'rating_food' => (float)$p['rating_food'],
                    'rating_safety' => (float)$p['rating_safety'],
                    'image_url' => $p['image_url'],
                    'gallery_images' => $p['gallery_images'] ? implode("\n", json_decode($p['gallery_images'], true) ?: []) : '',
                    'amenities' => $propAmenityMap[(int)$p['id']] ?? [],
                ];
              ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <img src="<?= htmlspecialchars($p['image_url']) ?>" class="thumb-img" alt="" />
                      <div>
                        <div class="fw-semibold small"><?= htmlspecialchars($p['name']) ?></div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars(mb_strimwidth($p['address'], 0, 52, '...')) ?></div>
                      </div>
                    </div>
                  </td>
                  <td class="small"><?= htmlspecialchars($p['city']) ?></td>
                  <td class="small fw-semibold">&#8377;<?= number_format((int)$p['price']) ?></td>
                  <td><span class="badge bg-secondary-subtle text-dark text-capitalize"><?= htmlspecialchars($p['gender']) ?></span></td>
                  <td class="small"><i class="bi bi-star-fill text-warning me-1"></i><?= number_format((float)$p['rating'], 1) ?></td>
                  <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-outline-primary btn-sm"
                      onclick='openPropertyModal(<?= htmlspecialchars(json_encode($pPayload), ENT_QUOTES, "UTF-8") ?>)'>
                      <i class="bi bi-pencil"></i>
                    </button>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this property permanently?');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                      <input type="hidden" name="action" value="delete_property" />
                      <input type="hidden" name="return_tab" value="properties" />
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>" />
                      <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <!-- ==================== CITIES TAB ==================== -->
    <?php elseif ($tab === 'cities'): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h1 class="h4 fw-bold mb-0">Manage Cities</h1>
          <p class="text-muted small mb-0">Cities shown on the homepage, footer, and search filters</p>
        </div>
        <?php if (!$citiesTableMissing): ?>
          <button class="btn btn-primary fw-semibold" onclick="openCityModal(null)">
            <i class="bi bi-plus-lg me-1"></i>Add City
          </button>
        <?php endif; ?>
      </div>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>City</th>
                <th>Popular Areas / Subtitle</th>
                <th>PGs</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$allCities): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No cities found. Run <code>database/add_cities_table.sql</code> in phpMyAdmin first.</td></tr>
              <?php else: foreach ($allCities as $c): ?>
                <tr>
                  <td class="fw-semibold"><i class="bi <?= htmlspecialchars($c['icon']) ?> text-primary me-2"></i><?= htmlspecialchars($c['name']) ?></td>
                  <td class="small text-muted"><?= htmlspecialchars($c['subtitle']) ?></td>
                  <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= (int)$c['property_count'] ?></span></td>
                  <td>
                    <?php if ((int)$c['is_active'] === 1): ?>
                      <span class="badge bg-success-subtle text-success">Active</span>
                    <?php else: ?>
                      <span class="badge bg-secondary-subtle text-secondary">Hidden</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-outline-primary btn-sm"
                      onclick='openCityModal(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, "UTF-8") ?>)'>
                      <i class="bi bi-pencil"></i>
                    </button>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this city from the city list? Existing properties will not be deleted.');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                      <input type="hidden" name="action" value="delete_city" />
                      <input type="hidden" name="return_tab" value="cities" />
                      <input type="hidden" name="id" value="<?= (int)$c['id'] ?>" />
                      <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <!-- ==================== AMENITIES TAB ==================== -->
    <?php elseif ($tab === 'amenities'): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h1 class="h4 fw-bold mb-0">Manage Amenities</h1>
          <p class="text-muted small mb-0">Facilities available to assign to PG properties</p>
        </div>
        <button class="btn btn-primary fw-semibold" onclick="openAmenityModal(null)">
          <i class="bi bi-plus-lg me-1"></i>Add Amenity
        </button>
      </div>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr><th>Amenity</th><th>Category</th><th>Used in PGs</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($allAmenities as $a): ?>
                <tr>
                  <td class="fw-semibold small"><i class="bi <?= htmlspecialchars($a['icon']) ?> text-primary me-2"></i><?= htmlspecialchars($a['name']) ?></td>
                  <td class="small"><?= htmlspecialchars($a['type']) ?></td>
                  <td><span class="badge bg-light text-dark"><?= (int)$a['used_count'] ?></span></td>
                  <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-outline-primary btn-sm"
                      onclick='openAmenityModal(<?= htmlspecialchars(json_encode($a), ENT_QUOTES, "UTF-8") ?>)'>
                      <i class="bi bi-pencil"></i>
                    </button>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this amenity?');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                      <input type="hidden" name="action" value="delete_amenity" />
                      <input type="hidden" name="return_tab" value="amenities" />
                      <input type="hidden" name="id" value="<?= (int)$a['id'] ?>" />
                      <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <!-- ==================== USERS TAB ==================== -->
    <?php elseif ($tab === 'users'): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h1 class="h4 fw-bold mb-0">Manage Users</h1>
          <p class="text-muted small mb-0">Add, edit, reset password, or remove student accounts</p>
        </div>
        <button class="btn btn-primary fw-semibold" onclick="openUserModal(null)">
          <i class="bi bi-person-plus me-1"></i>Add User
        </button>
      </div>

      <form method="GET" class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <input type="hidden" name="tab" value="users" />
        <div class="row g-2">
          <div class="col-md-9">
            <input type="text" name="uq" value="<?= htmlspecialchars($_GET['uq'] ?? '') ?>" class="form-control form-control-sm" placeholder="Search by name, email, or phone..." />
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-dark btn-sm flex-grow-1">Search</button>
            <a href="admin.php?tab=users" class="btn btn-outline-secondary btn-sm">Reset</a>
          </div>
        </div>
      </form>

      <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr><th>User</th><th>Phone</th><th>College</th><th>Shortlists</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              <?php if (!$usersList): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No users found.</td></tr>
              <?php else: foreach ($usersList as $u):
                $uPayload = [
                    'id' => (int)$u['id'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'phone' => $u['phone'],
                    'college_name' => $u['college_name'] ?? '',
                    'gender' => $u['gender'] ?? '',
                ];
              ?>
                <tr>
                  <td>
                    <div class="fw-semibold small"><?= htmlspecialchars($u['name']) ?></div>
                    <div class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($u['email']) ?></div>
                  </td>
                  <td class="small"><?= htmlspecialchars($u['phone']) ?></td>
                  <td class="small text-muted"><?= htmlspecialchars($u['college_name'] ?: '—') ?></td>
                  <td><span class="badge bg-danger-subtle text-danger rounded-pill"><?= (int)$u['shortlist_count'] ?></span></td>
                  <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-outline-primary btn-sm"
                      onclick='openUserModal(<?= htmlspecialchars(json_encode($uPayload), ENT_QUOTES, "UTF-8") ?>)'>
                      <i class="bi bi-pencil"></i>
                    </button>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this user account permanently?');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                      <input type="hidden" name="action" value="delete_user" />
                      <input type="hidden" name="return_tab" value="users" />
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>" />
                      <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <!-- ==================== LEADS TAB ==================== -->
    <?php elseif ($tab === 'leads'): ?>
      <h1 class="h4 fw-bold mb-1">Scheduled Visits &amp; Shortlisted Leads</h1>
      <p class="text-muted small mb-4">Manage incoming visit requests and student shortlists</p>

      <div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-calendar-check text-primary me-1"></i>Scheduled Visits (<?= count($visitsList) ?>)</h2>
        <?php if (!$visitsList): ?>
          <p class="text-muted small mb-0">No scheduled visits yet.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr><th>Visitor</th><th>Property</th><th>Visit Date</th><th>Notes</th><th class="text-end">Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($visitsList as $v): ?>
                  <tr>
                    <td>
                      <div class="fw-semibold small"><?= htmlspecialchars($v['visitor_name']) ?></div>
                      <a href="tel:<?= htmlspecialchars($v['visitor_phone']) ?>" class="small text-primary text-decoration-none">
                        <i class="bi bi-telephone me-1"></i><?= htmlspecialchars($v['visitor_phone']) ?>
                      </a>
                    </td>
                    <td class="small"><?= htmlspecialchars($v['property_name']) ?> <span class="text-muted">(<?= htmlspecialchars($v['city']) ?>)</span></td>
                    <td class="small fw-semibold text-nowrap"><?= htmlspecialchars($v['visit_date']) ?></td>
                    <td class="small text-muted"><?= htmlspecialchars($v['notes'] ?: '—') ?></td>
                    <td class="text-end">
                      <form method="POST" class="d-inline" onsubmit="return confirm('Delete this visit request?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                        <input type="hidden" name="action" value="delete_visit" />
                        <input type="hidden" name="return_tab" value="leads" />
                        <input type="hidden" name="id" value="<?= (int)$v['id'] ?>" />
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="card border-0 shadow-sm rounded-4 p-3">
        <h2 class="h6 fw-bold mb-3"><i class="bi bi-heart-fill text-danger me-1"></i>Shortlisted / Interested Students (<?= count($interestsList) ?>)</h2>
        <?php if (!$interestsList): ?>
          <p class="text-muted small mb-0">No shortlists yet.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr><th>Student</th><th>Contact</th><th>Property</th><th>Saved On</th><th class="text-end">Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($interestsList as $i): ?>
                  <tr>
                    <td class="fw-semibold small"><?= htmlspecialchars($i['student_name']) ?></td>
                    <td class="small">
                      <div><?= htmlspecialchars($i['email']) ?></div>
                      <a href="tel:<?= htmlspecialchars($i['phone']) ?>" class="text-muted text-decoration-none"><?= htmlspecialchars($i['phone']) ?></a>
                    </td>
                    <td class="small"><?= htmlspecialchars($i['property_name']) ?> <span class="text-muted">(<?= htmlspecialchars($i['city']) ?>)</span></td>
                    <td class="small text-muted text-nowrap"><?= htmlspecialchars(substr($i['created_at'], 0, 10)) ?></td>
                    <td class="text-end">
                      <form method="POST" class="d-inline" onsubmit="return confirm('Remove this shortlist entry?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
                        <input type="hidden" name="action" value="delete_interest" />
                        <input type="hidden" name="return_tab" value="leads" />
                        <input type="hidden" name="user_id" value="<?= (int)$i['user_id'] ?>" />
                        <input type="hidden" name="property_id" value="<?= (int)$i['property_id'] ?>" />
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </main>

  <!-- ==================== MODALS ==================== -->
  <!-- Property Modal -->
  <div class="modal fade" id="propertyModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <form method="POST" enctype="multipart/form-data" class="modal-content rounded-4 border-0">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="propModalTitle">Add Property</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
          <input type="hidden" name="action" value="save_property" />
          <input type="hidden" name="return_tab" value="properties" />
          <input type="hidden" name="id" id="prop_id" value="0" />

          <div class="row g-3">
            <div class="col-md-7">
              <label class="form-label small fw-semibold">Property Name *</label>
              <input type="text" name="name" id="prop_name" class="form-control" required />
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-semibold">City *</label>
              <select name="city" id="prop_city" class="form-select" onchange="toggleCustomCity(this.value)" required>
                <?php foreach ($cityNamesForSelect as $cn): ?>
                  <option value="<?= htmlspecialchars($cn) ?>"><?= htmlspecialchars($cn) ?></option>
                <?php endforeach; ?>
                <option value="__custom__">+ Type New City...</option>
              </select>
              <input type="text" name="custom_city" id="prop_custom_city" class="form-control mt-2 d-none" placeholder="Enter new city name" />
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Full Address *</label>
              <input type="text" name="address" id="prop_address" class="form-control" required />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Monthly Rent (&#8377;) *</label>
              <input type="number" name="price" id="prop_price" class="form-control" min="500" required />
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Gender *</label>
              <select name="gender" id="prop_gender" class="form-select">
                <option value="male">Male PG</option>
                <option value="female">Female PG</option>
                <option value="unisex">Unisex / Co-Living</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold">Overall Rating (1–5)</label>
              <input type="number" step="0.1" min="1" max="5" name="rating" id="prop_rating" class="form-control" value="4.5" />
            </div>
            <div class="col-4">
              <label class="form-label small fw-semibold">Cleanliness</label>
              <input type="number" step="0.1" min="1" max="5" name="rating_clean" id="prop_rating_clean" class="form-control" value="4.5" />
            </div>
            <div class="col-4">
              <label class="form-label small fw-semibold">Food</label>
              <input type="number" step="0.1" min="1" max="5" name="rating_food" id="prop_rating_food" class="form-control" value="4.4" />
            </div>
            <div class="col-4">
              <label class="form-label small fw-semibold">Safety</label>
              <input type="number" step="0.1" min="1" max="5" name="rating_safety" id="prop_rating_safety" class="form-control" value="4.6" />
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Description *</label>
              <textarea name="description" id="prop_description" rows="3" class="form-control" required></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Main Image URL</label>
              <input type="text" name="image_url" id="prop_image_url" class="form-control" placeholder="https://..." />
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Or Upload Photo (JPG/PNG/WEBP)</label>
              <input type="file" name="image_file" class="form-control" accept=".jpg,.jpeg,.png,.webp" />
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold">Gallery Image URLs (optional, one URL per line)</label>
              <textarea name="gallery_images" id="prop_gallery" rows="2" class="form-control" placeholder="https://..."></textarea>
            </div>
            <div class="col-12">
              <label class="form-label small fw-semibold d-block">Amenities</label>
              <div class="row g-2 border rounded-3 p-2 bg-light">
                <?php foreach ($allAmenities as $a): ?>
                  <div class="col-6 col-md-4">
                    <label class="form-check small mb-0">
                      <input type="checkbox" class="form-check-input prop-amenity-cb" name="amenities[]" value="<?= (int)$a['id'] ?>" />
                      <span class="form-check-label"><?= htmlspecialchars($a['name']) ?></span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary fw-semibold">Save Property</button>
        </div>
      </form>
    </div>
  </div>

  <!-- City Modal -->
  <div class="modal fade" id="cityModal" tabindex="-1">
    <div class="modal-dialog">
      <form method="POST" class="modal-content rounded-4 border-0">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="cityModalTitle">Add City</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
          <input type="hidden" name="action" value="save_city" />
          <input type="hidden" name="return_tab" value="cities" />
          <input type="hidden" name="id" id="city_id" value="0" />
          <div class="mb-3">
            <label class="form-label small fw-semibold">City Name *</label>
            <input type="text" name="name" id="city_name" class="form-control" placeholder="e.g., Srinagar" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Popular Areas / Subtitle</label>
            <input type="text" name="subtitle" id="city_subtitle" class="form-control" placeholder="e.g., Hazratbal, Rajbagh, Lal Chowk" />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Icon</label>
            <select name="icon" id="city_icon" class="form-select">
              <?php foreach ($iconChoices as $ic => $lbl): ?>
                <option value="<?= $ic ?>"><?= $lbl ?> (<?= $ic ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-check">
            <input type="checkbox" class="form-check-input" name="is_active" id="city_active" value="1" checked />
            <label class="form-check-label small" for="city_active">Show on homepage &amp; filters</label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary fw-semibold">Save City</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Amenity Modal -->
  <div class="modal fade" id="amenityModal" tabindex="-1">
    <div class="modal-dialog">
      <form method="POST" class="modal-content rounded-4 border-0">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="amenityModalTitle">Add Amenity</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
          <input type="hidden" name="action" value="save_amenity" />
          <input type="hidden" name="return_tab" value="amenities" />
          <input type="hidden" name="id" id="amenity_id" value="0" />
          <div class="mb-3">
            <label class="form-label small fw-semibold">Amenity Name *</label>
            <input type="text" name="name" id="amenity_name" class="form-control" placeholder="e.g., High-Speed Wi-Fi" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Category</label>
            <select name="type" id="amenity_type" class="form-select">
              <option value="Building">Building</option>
              <option value="Common Area">Common Area</option>
              <option value="Bedroom">Bedroom</option>
              <option value="Washroom">Washroom</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Bootstrap Icon Class</label>
            <input type="text" name="icon" id="amenity_icon" class="form-control" value="bi-check-circle" />
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary fw-semibold">Save Amenity</button>
        </div>
      </form>
    </div>
  </div>

  <!-- User Modal -->
  <div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
      <form method="POST" class="modal-content rounded-4 border-0">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="userModalTitle">Add User</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>" />
          <input type="hidden" name="action" value="save_user" />
          <input type="hidden" name="return_tab" value="users" />
          <input type="hidden" name="id" id="user_id" value="0" />
          <div class="mb-3">
            <label class="form-label small fw-semibold">Full Name *</label>
            <input type="text" name="name" id="user_name" class="form-control" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Email *</label>
            <input type="email" name="email" id="user_email" class="form-control" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Phone *</label>
            <input type="text" name="phone" id="user_phone" class="form-control" required />
          </div>
          <div class="row g-2 mb-3">
            <div class="col-7">
              <label class="form-label small fw-semibold">College / Institute</label>
              <input type="text" name="college_name" id="user_college" class="form-control" />
            </div>
            <div class="col-5">
              <label class="form-label small fw-semibold">Gender</label>
              <select name="gender" id="user_gender" class="form-select">
                <option value="">Not set</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
              </select>
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold" id="user_pass_label">Password *</label>
            <input type="password" name="password" id="user_password" class="form-control" placeholder="Min 6 characters" />
            <div class="form-text" id="user_pass_hint">Leave blank when editing to keep the user's current password.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary fw-semibold">Save User</button>
        </div>
      </form>
    </div>
  </div>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleCustomCity(val) {
  const inp = document.getElementById('prop_custom_city');
  if (!inp) return;
  if (val === '__custom__') {
    inp.classList.remove('d-none');
    inp.required = true;
  } else {
    inp.classList.add('d-none');
    inp.required = false;
  }
}

function openPropertyModal(p) {
  document.getElementById('propModalTitle').textContent = p ? 'Edit Property' : 'Add New Property';
  document.getElementById('prop_id').value = p ? p.id : 0;
  document.getElementById('prop_name').value = p ? p.name : '';
  document.getElementById('prop_address').value = p ? p.address : '';
  document.getElementById('prop_price').value = p ? p.price : '';
  document.getElementById('prop_gender').value = p ? p.gender : 'unisex';
  document.getElementById('prop_rating').value = p ? p.rating : 4.5;
  document.getElementById('prop_rating_clean').value = p ? p.rating_clean : 4.5;
  document.getElementById('prop_rating_food').value = p ? p.rating_food : 4.4;
  document.getElementById('prop_rating_safety').value = p ? p.rating_safety : 4.6;
  document.getElementById('prop_description').value = p ? p.description : '';
  document.getElementById('prop_image_url').value = p ? p.image_url : '';
  document.getElementById('prop_gallery').value = p ? p.gallery_images : '';

  const citySel = document.getElementById('prop_city');
  if (p && p.city) {
    let found = false;
    for (const opt of citySel.options) {
      if (opt.value === p.city) { found = true; break; }
    }
    if (found) {
      citySel.value = p.city;
      toggleCustomCity(p.city);
    } else {
      citySel.value = '__custom__';
      toggleCustomCity('__custom__');
      document.getElementById('prop_custom_city').value = p.city;
    }
  } else {
    citySel.selectedIndex = 0;
    toggleCustomCity(citySel.value);
  }

  const selectedIds = new Set((p && p.amenities) ? p.amenities : []);
  document.querySelectorAll('.prop-amenity-cb').forEach(cb => {
    cb.checked = selectedIds.has(parseInt(cb.value, 10));
  });

  bootstrap.Modal.getOrCreateInstance(document.getElementById('propertyModal')).show();
}

function openCityModal(c) {
  document.getElementById('cityModalTitle').textContent = c ? 'Edit City' : 'Add New City';
  document.getElementById('city_id').value = c ? c.id : 0;
  document.getElementById('city_name').value = c ? c.name : '';
  document.getElementById('city_subtitle').value = c ? c.subtitle : '';
  document.getElementById('city_icon').value = c ? c.icon : 'bi-buildings';
  document.getElementById('city_active').checked = c ? (parseInt(c.is_active, 10) === 1) : true;
  bootstrap.Modal.getOrCreateInstance(document.getElementById('cityModal')).show();
}

function openAmenityModal(a) {
  document.getElementById('amenityModalTitle').textContent = a ? 'Edit Amenity' : 'Add Amenity';
  document.getElementById('amenity_id').value = a ? a.id : 0;
  document.getElementById('amenity_name').value = a ? a.name : '';
  document.getElementById('amenity_type').value = a ? a.type : 'Common Area';
  document.getElementById('amenity_icon').value = a ? a.icon : 'bi-check-circle';
  bootstrap.Modal.getOrCreateInstance(document.getElementById('amenityModal')).show();
}

function openUserModal(u) {
  document.getElementById('userModalTitle').textContent = u ? 'Edit User' : 'Add New User';
  document.getElementById('user_id').value = u ? u.id : 0;
  document.getElementById('user_name').value = u ? u.name : '';
  document.getElementById('user_email').value = u ? u.email : '';
  document.getElementById('user_phone').value = u ? u.phone : '';
  document.getElementById('user_college').value = u ? u.college_name : '';
  document.getElementById('user_gender').value = u ? u.gender : '';
  const passInp = document.getElementById('user_password');
  passInp.value = '';
  passInp.required = !u;
  document.getElementById('user_pass_label').textContent = u ? 'Reset Password (optional)' : 'Password *';
  bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal')).show();
}
</script>
</body>
</html>
