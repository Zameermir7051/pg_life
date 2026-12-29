<?php
/**
 * Database Connection (PDO MySQL)
 * Supports local XAMPP defaults and environment variables for live hosting.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Optional lightweight .env loader for local/shared hosting
$envPath = __DIR__ . '/../.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\n\r\0\x0B\"'");
        if (getenv($k) === false) {
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }
}

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'pg_life';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed. Please check your DB credentials.'
        ]);
    } else {
        echo '<div style="font-family:sans-serif;padding:2rem;max-width:600px;margin:2rem auto;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:8px;">';
        echo '<h3>Database Connection Error</h3>';
        echo '<p>Could not connect to MySQL. Import <code>database/pg_life.sql</code> and configure credentials in <code>.env</code> or <code>includes/db_connect.php</code>.</p>';
        echo '</div>';
    }
    exit;
}

/**
 * Helper to fetch the current user's shortlist count for the navbar badge.
 */
function get_user_shortlist_count(PDO $pdo): int {
    if (empty($_SESSION['user_id'])) {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM interested_users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return (int) $stmt->fetchColumn();
}
