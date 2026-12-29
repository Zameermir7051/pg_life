<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db_connect.php';

$city      = trim($_GET['city'] ?? '');
$gender    = trim($_GET['gender'] ?? '');
$minPrice  = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (int) $_GET['min_price'] : null;
$maxPrice  = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (int) $_GET['max_price'] : null;
$search    = trim($_GET['search'] ?? '');
$sort      = trim($_GET['sort'] ?? 'rating_desc');
$userId    = $_SESSION['user_id'] ?? 0;

$where = [];
$params = [];

if ($city !== '' && strtolower($city) !== 'all') {
    $where[] = 'p.city = ?';
    $params[] = $city;
}
if (in_array($gender, ['male', 'female', 'unisex'], true)) {
    $where[] = 'p.gender = ?';
    $params[] = $gender;
}
if ($minPrice !== null) {
    $where[] = 'p.price >= ?';
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = 'p.price <= ?';
    $params[] = $maxPrice;
}
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.address LIKE ? OR p.city LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$orderBy = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'rating_asc' => 'p.rating ASC',
    default      => 'p.rating DESC, p.price ASC',
};

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "
    SELECT
        p.id, p.name, p.city, p.address, p.description, p.price, p.gender,
        p.rating, p.rating_clean, p.rating_food, p.rating_safety, p.image_url,
        (SELECT COUNT(*) FROM interested_users iu WHERE iu.property_id = p.id) AS interested_count,
        EXISTS(SELECT 1 FROM interested_users iu2 WHERE iu2.property_id = p.id AND iu2.user_id = ?) AS is_interested
    FROM properties p
    {$whereSql}
    ORDER BY {$orderBy}
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$userId], $params));
    $properties = $stmt->fetchAll();

    if ($properties) {
        $ids = array_column($properties, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $aStmt = $pdo->prepare("
            SELECT pa.property_id, a.name, a.icon
            FROM property_amenities pa
            INNER JOIN amenities a ON a.id = pa.amenity_id
            WHERE pa.property_id IN ($placeholders)
            ORDER BY a.id ASC
        ");
        $aStmt->execute($ids);
        $amenityMap = [];
        foreach ($aStmt->fetchAll() as $row) {
            $amenityMap[$row['property_id']][] = ['name' => $row['name'], 'icon' => $row['icon']];
        }
        foreach ($properties as &$prop) {
            $prop['id'] = (int) $prop['id'];
            $prop['price'] = (int) $prop['price'];
            $prop['rating'] = (float) $prop['rating'];
            $prop['interested_count'] = (int) $prop['interested_count'];
            $prop['is_interested'] = (bool) $prop['is_interested'];
            $prop['amenities'] = $amenityMap[$prop['id']] ?? [];
        }
        unset($prop);
    }

    // Merge active cities from `cities` table + distinct cities in `properties`
    $propCities = $pdo->query('SELECT DISTINCT city FROM properties ORDER BY city ASC')->fetchAll(PDO::FETCH_COLUMN);
    $tableCities = [];
    try {
        $tableCities = $pdo->query('SELECT name FROM cities WHERE is_active = 1 ORDER BY name ASC')->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $tableCities = [];
    }
    $cities = array_values(array_unique(array_merge($tableCities, $propCities)));
    sort($cities);

    echo json_encode([
        'success'    => true,
        'count'      => count($properties),
        'cities'     => $cities,
        'properties' => $properties,
        'logged_in'  => $userId > 0,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load properties.']);
}
