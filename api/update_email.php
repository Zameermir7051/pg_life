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

$userId   = (int) $_SESSION['user_id'];
$newEmail = strtolower(trim($_POST['new_email'] ?? ''));
$oldOtp   = trim($_POST['old_otp'] ?? '');
$newOtp   = trim($_POST['new_otp'] ?? '');

if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid new email address.']);
    exit;
}
if (!preg_match('/^\d{6}$/', $oldOtp) || !preg_match('/^\d{6}$/', $newOtp)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter both 6-digit OTPs (from your current email and new email).']);
    exit;
}

try {
    $uStmt = $pdo->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
    $uStmt->execute([$userId]);
    $user = $uStmt->fetch();
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User account not found.']);
        exit;
    }

    $currentEmail = strtolower($user['email']);
    if ($newEmail === $currentEmail) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'New email must be different from your current email.']);
        exit;
    }

    $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $dup->execute([$newEmail]);
    if ($dup->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'That email address is already registered to another account.']);
        exit;
    }

    // Verify Old Email OTP
    $oldStmt = $pdo->prepare('
        SELECT id, otp_hash, attempts FROM email_otps
        WHERE user_id = ? AND email = ? AND purpose = "email_old" AND used = 0 AND expires_at >= NOW()
        ORDER BY id DESC LIMIT 1
    ');
    $oldStmt->execute([$userId, $currentEmail]);
    $oldRow = $oldStmt->fetch();

    if (!$oldRow) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Current email OTP is missing or expired. Click "Send OTP" next to your current email.']);
        exit;
    }
    if ((int)$oldRow['attempts'] >= 5) {
        $pdo->prepare('UPDATE email_otps SET used = 1 WHERE id = ?')->execute([$oldRow['id']]);
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Too many wrong attempts for current email OTP. Request a new one.']);
        exit;
    }
    if (!password_verify($oldOtp, $oldRow['otp_hash'])) {
        $pdo->prepare('UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?')->execute([$oldRow['id']]);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Incorrect OTP for your current email.']);
        exit;
    }

    // Verify New Email OTP
    $newStmt = $pdo->prepare('
        SELECT id, otp_hash, attempts FROM email_otps
        WHERE user_id = ? AND email = ? AND purpose = "email_new" AND used = 0 AND expires_at >= NOW()
        ORDER BY id DESC LIMIT 1
    ');
    $newStmt->execute([$userId, $newEmail]);
    $newRow = $newStmt->fetch();

    if (!$newRow) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'New email OTP is missing or expired. Click "Send OTP" next to your new email.']);
        exit;
    }
    if ((int)$newRow['attempts'] >= 5) {
        $pdo->prepare('UPDATE email_otps SET used = 1 WHERE id = ?')->execute([$newRow['id']]);
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Too many wrong attempts for new email OTP. Request a new one.']);
        exit;
    }
    if (!password_verify($newOtp, $newRow['otp_hash'])) {
        $pdo->prepare('UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?')->execute([$newRow['id']]);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Incorrect OTP for your new email.']);
        exit;
    }

    // Both OTPs verified! Update email and consume both OTPs.
    $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$newEmail, $userId]);
    $pdo->prepare('UPDATE email_otps SET used = 1 WHERE id IN (?, ?)')->execute([$oldRow['id'], $newRow['id']]);
    $_SESSION['user_email'] = $newEmail;

    echo json_encode([
        'success' => true,
        'message' => 'Both emails verified! Your email address has been updated to ' . $newEmail . '.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update email address right now.']);
}
