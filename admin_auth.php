<?php
// ============================================================
//  ADMIN_AUTH.PHP — Login handler
// ============================================================
session_start();           // MUST be before any header() calls
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    jsonResponse(['error' => 'Username and password are required.'], 422);
}

$db   = getDB();
$stmt = $db->prepare(
    "SELECT id, username, password, full_name, role FROM admins WHERE username = ? LIMIT 1"
);
$stmt->bind_param('s', $username);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

$ip = $_SERVER['REMOTE_ADDR'] ?? '';

if (!$admin || !password_verify($password, $admin['password'])) {
    // Log failed attempt
    $stmt = $db->prepare(
        "INSERT INTO activity_logs (action, details, ip_address) VALUES ('FAILED_LOGIN', ?, ?)"
    );
    $detail = 'User: ' . $username;
    $stmt->bind_param('ss', $detail, $ip);
    $stmt->execute();
    $stmt->close();

    jsonResponse(['error' => 'Invalid username or password.'], 401);
}

// ── Success ──────────────────────────────────────────────────
$_SESSION[ADMIN_SESSION_KEY]  = true;
$_SESSION['admin_id']         = $admin['id'];
$_SESSION['admin_username']   = $admin['username'];
$_SESSION['admin_name']       = $admin['full_name'];
$_SESSION['admin_role']       = $admin['role'];

// Log successful login
$stmt = $db->prepare(
    "INSERT INTO activity_logs (admin_id, action, ip_address) VALUES (?, 'LOGIN', ?)"
);
$stmt->bind_param('is', $admin['id'], $ip);
$stmt->execute();
$stmt->close();

jsonResponse(['success' => true, 'name' => $admin['full_name']]);
