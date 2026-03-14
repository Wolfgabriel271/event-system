<?php
// ============================================================
//  ADMIN_API.PHP — Admin-only AJAX handler
// ============================================================
session_start();
require_once 'config.php';

// ── Logout (before any JSON header) ──────────────────────────
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_login.php');
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if (!isAdminLoggedIn()) {
    jsonResponse(['error' => 'Unauthorized. Please log in again.'], 401);
}

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'stats':               adminStats();               break;
    case 'recent':              adminRecent();              break;
    case 'registrations':       adminRegistrations();       break;
    case 'profile':             adminProfile();             break;
    case 'update_status':       adminUpdateStatus();        break;
    case 'delete_reg':          adminDeleteReg();           break;
    case 'event_stats':         adminEventStats();          break;
    case 'announcements_admin': adminAnnouncements();       break;
    case 'save_announcement':   adminSaveAnnouncement();    break;
    case 'delete_announcement': adminDeleteAnnouncement();  break;
    case 'analytics':           adminAnalytics();           break;
    case 'logs':                adminLogs();                break;
    case 'chart_by_event':      adminChartByEvent();        break;
    case 'chart_trend':         adminChartTrend();          break;
    case 'export_csv':          adminExportCSV();           break;
    default:                    jsonResponse(['error' => 'Unknown action.'], 400);
}

// ── STATS ─────────────────────────────────────────────────────
function adminStats(): void {
    $db        = getDB();
    $total     = (int)$db->query("SELECT COUNT(*) FROM registrations")->fetch_row()[0];
    $confirmed = (int)$db->query("SELECT COUNT(*) FROM registrations WHERE status='confirmed'")->fetch_row()[0];
    $pending   = (int)$db->query("SELECT COUNT(*) FROM registrations WHERE status='pending'")->fetch_row()[0];
    $today     = (int)$db->query("SELECT COUNT(*) FROM registrations WHERE DATE(registered_at)=CURDATE()")->fetch_row()[0];
    jsonResponse(compact('total', 'confirmed', 'pending', 'today'));
}

// ── RECENT ────────────────────────────────────────────────────
function adminRecent(): void {
    $db   = getDB();
    $rows = $db->query(
        "SELECT id, reg_code, full_name, email, student_no, course, event,
                status, profile_photo, registered_at
         FROM registrations
         ORDER BY registered_at DESC
         LIMIT 10"
    )->fetch_all(MYSQLI_ASSOC);
    jsonResponse($rows);
}

// ── ALL REGISTRATIONS ─────────────────────────────────────────
function adminRegistrations(): void {
    $db     = getDB();
    $where  = [];
    $params = [];
    $types  = '';

    if (!empty($_GET['event'])) {
        $where[]  = 'event = ?';
        $params[] = $_GET['event'];
        $types   .= 's';
    }
    if (!empty($_GET['status'])) {
        $where[]  = 'status = ?';
        $params[] = $_GET['status'];
        $types   .= 's';
    }

    $sql = "SELECT id, reg_code, full_name, email, student_no, year_level,
                   course, event, status, profile_photo, registered_at
            FROM registrations";
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY registered_at DESC';

    if ($params) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $rows = $db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    jsonResponse($rows);
}

// ── PROFILE ───────────────────────────────────────────────────
function adminProfile(): void {
    $db   = getDB();
    $id   = (int)($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM registrations WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) jsonResponse(['error' => 'Registration not found.'], 404);
    jsonResponse($row);
}

// ── UPDATE STATUS ─────────────────────────────────────────────
function adminUpdateStatus(): void {
    $db      = getDB();
    $id      = (int)($_POST['id'] ?? 0);
    $status  = $_POST['status'] ?? '';
    $allowed = ['pending', 'confirmed', 'attended', 'cancelled'];

    if (!in_array($status, $allowed, true)) {
        jsonResponse(['error' => 'Invalid status value.'], 422);
    }

    $stmt = $db->prepare("UPDATE registrations SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $id);
    $ok = $stmt->execute();
    $stmt->close();

    // Activity log
    $adminId = (int)$_SESSION['admin_id'];
    $ip      = $_SERVER['REMOTE_ADDR'] ?? '';
    $detail  = "ID $id → $status";
    $log = $db->prepare(
        "INSERT INTO activity_logs (admin_id, action, details, ip_address)
         VALUES (?, 'UPDATE_STATUS', ?, ?)"
    );
    $log->bind_param('iss', $adminId, $detail, $ip);
    $log->execute();
    $log->close();

    jsonResponse(['success' => $ok]);
}

// ── DELETE REGISTRATION ───────────────────────────────────────
function adminDeleteReg(): void {
    $db   = getDB();
    $id   = (int)($_POST['id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM registrations WHERE id = ?");
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();

    // Activity log
    $adminId = (int)$_SESSION['admin_id'];
    $ip      = $_SERVER['REMOTE_ADDR'] ?? '';
    $detail  = "Deleted ID $id";
    $log = $db->prepare(
        "INSERT INTO activity_logs (admin_id, action, details, ip_address)
         VALUES (?, 'DELETE_REG', ?, ?)"
    );
    $log->bind_param('iss', $adminId, $detail, $ip);
    $log->execute();
    $log->close();

    jsonResponse(['success' => $ok]);
}

// ── EVENT STATS ───────────────────────────────────────────────
function adminEventStats(): void {
    $db   = getDB();
    $res  = $db->query(
        "SELECT event, COUNT(*) AS cnt FROM registrations
         WHERE status != 'cancelled'
         GROUP BY event"
    );
    $data = [];
    while ($row = $res->fetch_assoc()) {
        $data[$row['event']] = (int)$row['cnt'];
    }
    jsonResponse($data);
}

// ── ANNOUNCEMENTS ─────────────────────────────────────────────
function adminAnnouncements(): void {
    $db   = getDB();
    $rows = $db->query(
        "SELECT * FROM announcements ORDER BY created_at DESC"
    )->fetch_all(MYSQLI_ASSOC);
    jsonResponse($rows);
}

function adminSaveAnnouncement(): void {
    $db       = getDB();
    $title    = sanitize($_POST['title'] ?? '');
    $body     = sanitize($_POST['body']  ?? '');
    $priority = $_POST['priority'] ?? 'normal';

    if ($title === '' || $body === '') {
        jsonResponse(['error' => 'Title and body are required.'], 422);
    }
    if (!in_array($priority, ['normal', 'important', 'urgent'], true)) {
        $priority = 'normal';
    }

    $stmt = $db->prepare(
        "INSERT INTO announcements (title, body, priority) VALUES (?,?,?)"
    );
    $stmt->bind_param('sss', $title, $body, $priority);
    $ok = $stmt->execute();
    $stmt->close();
    jsonResponse(['success' => $ok]);
}

function adminDeleteAnnouncement(): void {
    $db   = getDB();
    $id   = (int)($_POST['id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM announcements WHERE id = ?");
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    jsonResponse(['success' => $ok]);
}

// ── ANALYTICS ─────────────────────────────────────────────────
function adminAnalytics(): void {
    $db = getDB();

    $courses = [];
    $res = $db->query(
        "SELECT course, COUNT(*) AS c FROM registrations
         GROUP BY course ORDER BY c DESC LIMIT 10"
    );
    while ($row = $res->fetch_assoc()) {
        $courses[$row['course']] = (int)$row['c'];
    }

    $years = [];
    $res = $db->query(
        "SELECT year_level, COUNT(*) AS c FROM registrations
         GROUP BY year_level ORDER BY year_level"
    );
    while ($row = $res->fetch_assoc()) {
        $years[$row['year_level']] = (int)$row['c'];
    }

    $statuses = [];
    $res = $db->query(
        "SELECT status, COUNT(*) AS c FROM registrations GROUP BY status"
    );
    while ($row = $res->fetch_assoc()) {
        $statuses[$row['status']] = (int)$row['c'];
    }

    jsonResponse(compact('courses', 'years', 'statuses'));
}

// ── ACTIVITY LOGS ─────────────────────────────────────────────
function adminLogs(): void {
    $db   = getDB();
    $rows = $db->query(
        "SELECT l.*, a.full_name AS admin_name
         FROM activity_logs l
         LEFT JOIN admins a ON l.admin_id = a.id
         ORDER BY l.created_at DESC
         LIMIT 50"
    )->fetch_all(MYSQLI_ASSOC);
    jsonResponse($rows);
}

// ── CHARTS ────────────────────────────────────────────────────
function adminChartByEvent(): void {
    $db  = getDB();
    $res = $db->query(
        "SELECT event, COUNT(*) AS c FROM registrations
         WHERE status != 'cancelled'
         GROUP BY event"
    );
    $data = [];
    while ($row = $res->fetch_assoc()) {
        $data[str_replace('_', ' ', $row['event'])] = (int)$row['c'];
    }
    jsonResponse($data);
}

function adminChartTrend(): void {
    $db     = getDB();
    $labels = [];
    $values = [];
    for ($i = 6; $i >= 0; $i--) {
        $date   = date('Y-m-d', strtotime("-{$i} days"));
        $stmt   = $db->prepare(
            "SELECT COUNT(*) FROM registrations WHERE DATE(registered_at) = ?"
        );
        $stmt->bind_param('s', $date);
        $stmt->execute();
        $count  = (int)$stmt->get_result()->fetch_row()[0];
        $stmt->close();
        $labels[] = date('M j', strtotime($date));
        $values[] = $count;
    }
    jsonResponse(compact('labels', 'values'));
}

// ── CSV EXPORT ────────────────────────────────────────────────
function adminExportCSV(): void {
    $db = getDB();

    // Override all previously set headers for file download
    while (ob_get_level()) ob_end_clean();
    header_remove();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="registrations_' . date('Ymd_His') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    // UTF-8 BOM so Excel opens it correctly
    fputs($out, "\xEF\xBB\xBF");
    fputcsv($out, [
        'ID', 'Reg Code', 'Full Name', 'Email', 'Student No',
        'Year Level', 'Course', 'Event', 'Status', 'Registered At'
    ]);

    $res = $db->query(
        "SELECT id, reg_code, full_name, email, student_no, year_level,
                course, event, status, registered_at
         FROM registrations
         ORDER BY id ASC"
    );
    while ($row = $res->fetch_assoc()) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}
