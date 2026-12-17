<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$name     = trim($_POST['name'] ?? '');
$email    = strtolower(trim($_POST['email'] ?? ''));
$phone    = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$college  = trim($_POST['college_name'] ?? '');
$gender   = $_POST['gender'] ?? null;
$otp      = trim($_POST['otp'] ?? '');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || strlen(preg_replace('/\D/', '', $phone)) < 10) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter valid name, email, 10-digit phone, and password (6+ chars).']);
    exit;
}

if (!preg_match('/^\d{6}$/', $otp)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Please enter the 6-digit Email OTP sent to your email.']);
    exit;
}

if (!in_array($gender, ['male', 'female', 'other'], true)) {
    $gender = null;
}

try {
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'An account with this email already exists.']);
        exit;
    }

    // Verify Signup Email OTP
    $oStmt = $pdo->prepare('
        SELECT id, otp_hash, attempts
        FROM email_otps
        WHERE email = ? AND purpose = "signup" AND used = 0 AND expires_at >= NOW()
        ORDER BY id DESC LIMIT 1
    ');
    $oStmt->execute([$email]);
    $otpRow = $oStmt->fetch();

    if (!$otpRow) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'OTP is invalid or expired. Click "Send OTP" next to your email first.']);
        exit;
    }

    if ((int)$otpRow['attempts'] >= 5) {
        $pdo->prepare('UPDATE email_otps SET used = 1 WHERE id = ?')->execute([$otpRow['id']]);
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Too many wrong OTP attempts. Please request a new OTP.']);
        exit;
    }

    if (!password_verify($otp, $otpRow['otp_hash'])) {
        $pdo->prepare('UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?')->execute([$otpRow['id']]);
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Incorrect Email OTP. Please check your inbox and try again.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, phone, college_name, gender) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$name, $email, $hash, $phone, $college ?: null, $gender]);

    $userId = (int) $pdo->lastInsertId();
    $pdo->prepare('UPDATE email_otps SET used = 1, user_id = ? WHERE id = ?')->execute([$userId, $otpRow['id']]);

    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;

    echo json_encode([
        'success' => true,
        'message' => 'Email verified and account created! Welcome to PG Life.',
        'user' => ['id' => $userId, 'name' => $name, 'email' => $email]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to complete registration right now.']);
}
