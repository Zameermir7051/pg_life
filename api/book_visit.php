<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$propertyId  = (int) ($_POST['property_id'] ?? 0);
$visitorName = trim($_POST['visitor_name'] ?? '');
$visitorPhone = trim($_POST['visitor_phone'] ?? '');
$visitDate   = trim($_POST['visit_date'] ?? '');
$notes       = trim($_POST['notes'] ?? '');
$userId      = !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

if ($propertyId <= 0 || $visitorName === '' || strlen(preg_replace('/\D/', '', $visitorPhone)) < 10 || $visitDate === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter your name, a valid 10-digit phone number, and a preferred date.']);
    exit;
}

try {
    $pStmt = $pdo->prepare('SELECT name, city, price FROM properties WHERE id = ? LIMIT 1');
    $pStmt->execute([$propertyId]);
    $prop = $pStmt->fetch();

    if (!$prop) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Property not found.']);
        exit;
    }

    $ins = $pdo->prepare('
        INSERT INTO visit_requests (property_id, user_id, visitor_name, visitor_phone, visit_date, notes)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([$propertyId, $userId, $visitorName, $visitorPhone, $visitDate, $notes ?: null]);

    // Send instant notification to site owner
    $msg = "Property: {$prop['name']} ({$prop['city']})\n"
         . "Visitor: {$visitorName}\n"
         . "Phone: {$visitorPhone}\n"
         . "Preferred Date: {$visitDate}"
         . ($notes !== '' ? "\nNotes: {$notes}" : '');
    send_owner_notification('New PG Visit Scheduled', $msg);

    echo json_encode([
        'success' => true,
        'message' => 'Visit scheduled! The PG manager has been notified and will contact you shortly.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not save visit request. Make sure visit_requests table is imported.']);
}
