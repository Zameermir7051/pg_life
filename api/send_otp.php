<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$purpose = trim($_POST['purpose'] ?? '');
if (!in_array($purpose, ['signup', 'reset', 'change', 'email_old', 'email_new'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid OTP purpose.']);
    exit;
}

try {
    $userId = null;
    $targetEmail = '';
    $targetName = 'Student';

    if (in_array($purpose, ['change', 'email_old', 'email_new'], true)) {
        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Please login first.']);
            exit;
        }
        $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User account not found.']);
            exit;
        }
        $userId = (int) $user['id'];
        $targetName = $user['name'];

        if ($purpose === 'email_new') {
            $newEmail = strtolower(trim($_POST['email'] ?? ''));
            if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Please enter a valid new email address.']);
                exit;
            }
            if ($newEmail === strtolower($user['email'])) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'New email must be different from your current email.']);
                exit;
            }
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $chk->execute([$newEmail]);
            if ($chk->fetch()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'That email address is already used by another account.']);
                exit;
            }
            $targetEmail = $newEmail;
        } else {
            $targetEmail = $user['email'];
        }
    } elseif ($purpose === 'reset') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Please enter a valid registered email address.']);
            exit;
        }
        $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'No account found with that email address.']);
            exit;
        }
        $userId = (int) $user['id'];
        $targetEmail = $user['email'];
        $targetName = $user['name'];
    } else {
        // signup
        $email = strtolower(trim($_POST['email'] ?? ''));
        $name  = trim($_POST['name'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Please enter a valid email address first.']);
            exit;
        }
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'This email is already registered. Please login instead.']);
            exit;
        }
        $targetEmail = $email;
        $targetName = $name !== '' ? $name : 'Student';
    }

    // 45-second resend cooldown per (email, purpose)
    $cool = $pdo->prepare('
        SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed
        FROM email_otps
        WHERE email = ? AND purpose = ?
        ORDER BY id DESC LIMIT 1
    ');
    $cool->execute([$targetEmail, $purpose]);
    $last = $cool->fetch();
    if ($last && (int)$last['elapsed'] < 45) {
        $wait = 45 - (int)$last['elapsed'];
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => "Please wait {$wait} seconds before requesting another OTP."]);
        exit;
    }

    $inv = $pdo->prepare('UPDATE email_otps SET used = 1 WHERE email = ? AND purpose = ? AND used = 0');
    $inv->execute([$targetEmail, $purpose]);

    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);

    $ins = $pdo->prepare('
        INSERT INTO email_otps (user_id, email, otp_hash, purpose, expires_at)
        VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))
    ');
    $ins->execute([$userId, $targetEmail, $otpHash, $purpose]);

    $mailerPurpose = in_array($purpose, ['email_old', 'email_new'], true) ? 'signup' : $purpose;
    [$sent, $errMsg] = send_otp_email($targetEmail, $targetName, $otp, $mailerPurpose);
    if (!$sent) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $errMsg]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'A 6-digit OTP has been sent to ' . $targetEmail . '. It expires in 10 minutes.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Make sure database/update_email_otps_enum.sql has been run in phpMyAdmin.']);
}
