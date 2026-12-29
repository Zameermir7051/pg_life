<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'auth_required' => true,
        'message' => 'Please login to shortlist or mark interest in a property.'
    ]);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$propertyId = (int) ($_POST['property_id'] ?? 0);

if ($propertyId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid property ID.']);
    exit;
}

try {
    $check = $pdo->prepare('SELECT 1 FROM interested_users WHERE user_id = ? AND property_id = ?');
    $check->execute([$userId, $propertyId]);
    $exists = (bool) $check->fetchColumn();

    if ($exists) {
        $del = $pdo->prepare('DELETE FROM interested_users WHERE user_id = ? AND property_id = ?');
        $del->execute([$userId, $propertyId]);
        $isInterested = false;
        $msg = 'Removed from your shortlist.';
    } else {
        $ins = $pdo->prepare('INSERT INTO interested_users (user_id, property_id) VALUES (?, ?)');
        $ins->execute([$userId, $propertyId]);
        $isInterested = true;
        $msg = 'Marked as interested & added to shortlist!';

        // Fetch student + property details and notify site owner
        $uStmt = $pdo->prepare('SELECT name, email, phone FROM users WHERE id = ? LIMIT 1');
        $uStmt->execute([$userId]);
        $u = $uStmt->fetch();

        $pStmt = $pdo->prepare('SELECT name, city, price FROM properties WHERE id = ? LIMIT 1');
        $pStmt->execute([$propertyId]);
        $p = $pStmt->fetch();

        if ($u && $p) {
            $alert = "Property: {$p['name']} ({$p['city']})\n"
                   . "Student: {$u['name']}\n"
                   . "Phone: {$u['phone']}\n"
                   . "Email: {$u['email']}";
            send_owner_notification('New Interested Student', $alert);
        }
    }

    $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM interested_users WHERE property_id = ?');
    $cntStmt->execute([$propertyId]);
    $interestedCount = (int) $cntStmt->fetchColumn();

    $userTotal = get_user_shortlist_count($pdo);

    echo json_encode([
        'success'          => true,
        'property_id'      => $propertyId,
        'is_interested'    => $isInterested,
        'interested_count' => $interestedCount,
        'shortlist_total'  => $userTotal,
        'message'          => $msg,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update interest status.']);
}
