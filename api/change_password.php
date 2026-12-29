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

$userId      = (int) $_SESSION['user_id'];
$currentPass = $_POST['current_password'] ?? '';
$otp         = trim($_POST['otp'] ?? '');
$newPass     = $_POST['new_password'] ?? '';
$confirmPass = $_POST['confirm_password'] ?? '';

if ($currentPass === '' || !preg_match('/^\d{6}$/', $otp)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter your current password and the 6-digit Email OTP.']);
    exit;
}
if (strlen($newPass) < 6) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']);
    exit;
}
if ($newPass !== $confirmPass) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'New password and confirmation do not match.']);
    exit;
}

try {
    $uStmt = $pdo->prepare('SELECT email, password FROM users WHERE id = ? LIMIT 1');
    $uStmt->execute([$userId]);
    $user = $uStmt->fetch();

    if (!$user || !password_verify($currentPass, $user['password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
        exit;
    }

    $oStmt = $pdo->prepare('
        SELECT id, otp_hash, attempts
        FROM email_otps
        WHERE user_id = ? AND purpose = "change" AND used = 0 AND expires_at >= NOW()
        ORDER BY id DESC LIMIT 1
    ');
    $oStmt->execute([$userId]);
    $row = $oStmt->fetch();

    if (!$row) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'OTP is invalid or expired. Click "Send OTP to Email" first.']);
        exit;
    }

    if ((int)$row['attempts'] >= 5) {
        $pdo->prepare('UPDATE email_otps SET used = 1 WHERE id = ?')->execute([$row['id']]);
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Too many wrong attempts. Please request a new OTP.']);
        exit;
    }

    if (!password_verify($otp, $row['otp_hash'])) {
        $pdo->prepare('UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Incorrect OTP. Please try again.']);
        exit;
    }

    $hash = password_hash($newPass, PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $userId]);
    $pdo->prepare('UPDATE email_otps SET used = 1 WHERE id = ?')->execute([$row['id']]);

    echo json_encode([
        'success' => true,
        'message' => 'Password changed successfully!'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not change password right now.']);
}
