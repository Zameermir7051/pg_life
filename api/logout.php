<?php
session_start();
$_SESSION = [];
session_destroy();

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Logged out.']);
    exit;
}

header('Location: ../index.php');
exit;
