<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db_connect.php';

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'auth_required' => true, 'message' => 'Login required.']);
    exit;
}

$userId = (int) $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT
            p.id, p.name, p.city, p.address, p.price, p.gender, p.rating, p.image_url,
            (SELECT COUNT(*) FROM interested_users iu2 WHERE iu2.property_id = p.id) AS interested_count,
            iu.created_at AS shortlisted_at
        FROM interested_users iu
        INNER JOIN properties p ON p.id = iu.property_id
        WHERE iu.user_id = ?
        ORDER BY iu.created_at DESC
    ");
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll();

    foreach ($items as &$item) {
        $item['id'] = (int) $item['id'];
        $item['price'] = (int) $item['price'];
        $item['rating'] = (float) $item['rating'];
        $item['interested_count'] = (int) $item['interested_count'];
    }
    unset($item);

    echo json_encode(['success' => true, 'count' => count($items), 'properties' => $items]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to load shortlist.']);
}
