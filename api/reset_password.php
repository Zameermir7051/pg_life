<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$email       = strtolower(trim($_POST['email'] ?? ''));
$otp         = trim($_POST['otp'] ?? '');
$newPass     = $_POST['new_password'] ?? '';
$confirmPass = $_POST['confirm_password'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $otp)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email and 6-digit OTP.']);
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
    $stmt = $pdo->prepare('
        SELECT id, user_id, otp_hash, attempts
        FROM email_otps
        WHERE email = ? AND purpose = "reset" AND used = 0 AND expires_at >= NOW()
        ORDER BY id DESC LIMIT 1
    ');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'OTP is invalid or expired. Please request a new OTP.']);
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
        echo json_encode(['success' => false, 'message' => 'Incorrect OTP. Please check your email and try again.']);
        exit;
    }

    $hash = password_hash($newPass, PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, (int)$row['user_id']]);
    $pdo->prepare('UPDATE email_otps SET used = 1 WHERE id = ?')->execute([$row['id']]);

    echo json_encode([
        'success' => true,
        'message' => 'Password reset successfully! You can now log in with your new password.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not reset password right now.']);
}
