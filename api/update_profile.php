<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$userId  = (int) $_SESSION['user_id'];
$name    = trim($_POST['name'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$college = trim($_POST['college_name'] ?? '');
$gender  = $_POST['gender'] ?? null;

if ($name === '' || strlen(preg_replace('/\D/', '', $phone)) < 10) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid name and 10-digit phone number.']);
    exit;
}

if (!in_array($gender, ['male', 'female', 'other'], true)) {
    $gender = null;
}

try {
    $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, college_name = ?, gender = ? WHERE id = ?');
    $stmt->execute([$name, $phone, $college ?: null, $gender, $userId]);
    $_SESSION['user_name'] = $name;

    echo json_encode([
        'success' => true,
        'message' => 'Profile details updated successfully!'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update profile details.']);
}
