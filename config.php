<?php
// ============================================================
//  CONFIG.PHP — Central configuration
// ============================================================

define('DB_HOST',        'localhost');
define('DB_USER',        'root');
define('DB_PASS',        '');
define('DB_NAME',        'event_db');
define('UPLOAD_DIR',     __DIR__ . '/uploads/');
define('UPLOAD_URL',     'uploads/');
define('MAX_FILE_SIZE',  5 * 1024 * 1024);   // 5 MB
define('ADMIN_SESSION_KEY', 'osa_admin_logged_in');

// ── Singleton DB connection ──────────────────────────────────
function getDB(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            http_response_code(500);
            echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
            exit;
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

// ── Auth helpers ─────────────────────────────────────────────
function isAdminLoggedIn(): bool {
    return !empty($_SESSION[ADMIN_SESSION_KEY]) && $_SESSION[ADMIN_SESSION_KEY] === true;
}

function requireAdmin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isAdminLoggedIn()) {
        header('Location: admin_login.php');
        exit;
    }
}

// ── Utilities ────────────────────────────────────────────────
function generateRegCode(): string {
    return 'OSA-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
}

function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

function jsonResponse(mixed $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
