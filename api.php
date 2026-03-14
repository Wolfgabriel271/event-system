<?php
// ============================================================
//  API.PHP — Public AJAX handler
// ============================================================
session_start();
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

switch ($action) {
    case 'register':      handleRegister();      break;
    case 'track':         handleTrack();         break;
    case 'announcements': handleAnnouncements(); break;
    case 'stats':         handleStats();         break;
    case 'events':        handleEvents();        break;
    default:              jsonResponse(['error' => 'Unknown action'], 400);
}

// ── REGISTER ─────────────────────────────────────────────────
function handleRegister(): void {
    $db = getDB();

    // Required field check
    $required = ['fullName', 'email', 'studentNo', 'yearLevel', 'course', 'event'];
    foreach ($required as $field) {
        if (empty(trim($_POST[$field] ?? ''))) {
            jsonResponse(['error' => "Field '$field' is required."], 422);
        }
    }

    // Email validation
    $email = trim($_POST['email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Invalid email address.'], 422);
    }

    // Duplicate check: same student + same event (not cancelled)
    $stmt = $db->prepare(
        "SELECT id FROM registrations WHERE student_no = ? AND event = ? AND status != 'cancelled' LIMIT 1"
    );
    $stmt->bind_param('ss', $_POST['studentNo'], $_POST['event']);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->close();
        jsonResponse(['error' => 'You are already registered for this event.'], 409);
    }
    $stmt->close();

    // Photo upload
    $photoPath = null;
    if (!empty($_FILES['profilePhoto']['tmp_name'])) {
        $file    = $_FILES['profilePhoto'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];

        if (!in_array($file['type'], $allowed, true)) {
            jsonResponse(['error' => 'Invalid photo type. Use JPG, PNG, or WEBP.'], 422);
        }
        if ($file['size'] > MAX_FILE_SIZE) {
            jsonResponse(['error' => 'Photo too large. Maximum is 5 MB.'], 422);
        }
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'photo_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest     = UPLOAD_DIR . $filename;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $photoPath = UPLOAD_URL . $filename;
        }
    }

    $regCode = generateRegCode();

    // Sanitise all text fields
    $fullName         = sanitize($_POST['fullName']);
    $studentNo        = sanitize($_POST['studentNo']);
    $yearLevel        = sanitize($_POST['yearLevel']);
    $course           = sanitize($_POST['course']);
    $event            = sanitize($_POST['event']);
    $accommodations   = sanitize($_POST['accommodations'] ?? '');
    $remarks          = sanitize($_POST['remarks']        ?? '');
    $contactNo        = sanitize($_POST['contactNo']      ?? '');
    $sex              = sanitize($_POST['sex']            ?? '');
    $emergencyContact = sanitize($_POST['emergencyContact'] ?? '');
    $facebook         = sanitize($_POST['facebook']       ?? '');
    $instagram        = sanitize($_POST['instagram']      ?? '');
    $tiktok           = sanitize($_POST['tiktok']         ?? '');
    $hobbies          = sanitize($_POST['hobbies']        ?? '');
    $aboutMe          = sanitize($_POST['aboutMe']        ?? '');
    $age              = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $birthdate        = !empty($_POST['birthdate']) ? $_POST['birthdate'] : null;

    // Validate sex enum
    if (!in_array($sex, ['Male', 'Female', 'Other'], true)) {
        $sex = 'Male';
    }

    $stmt = $db->prepare("
        INSERT INTO registrations
            (reg_code, full_name, email, student_no, year_level, course, event,
             accommodations, remarks, profile_photo, age, contact_no, sex, birthdate,
             emergency_contact, facebook, instagram, tiktok, hobbies, about_me)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");

    // 20 params: s s s s s s s s s s i s s s s s s s s s
    $stmt->bind_param(
        'ssssssssssisssssssss',
        $regCode, $fullName, $email, $studentNo, $yearLevel, $course, $event,
        $accommodations, $remarks, $photoPath,
        $age,
        $contactNo, $sex, $birthdate, $emergencyContact,
        $facebook, $instagram, $tiktok, $hobbies, $aboutMe
    );

    if ($stmt->execute()) {
        $stmt->close();
        jsonResponse(['success' => true, 'reg_code' => $regCode]);
    } else {
        $err = $stmt->error;
        $stmt->close();
        jsonResponse(['error' => 'Database error: ' . $err], 500);
    }
}

// ── TRACK ─────────────────────────────────────────────────────
function handleTrack(): void {
    $db    = getDB();
    $query = trim($_GET['q'] ?? '');

    if ($query === '') {
        jsonResponse(['error' => 'Enter a registration code or student number.'], 400);
    }

    $stmt = $db->prepare("
        SELECT reg_code, full_name, email, student_no, year_level, course, event,
               accommodations, remarks, profile_photo, hobbies, about_me, status, registered_at
        FROM   registrations
        WHERE  reg_code = ? OR student_no = ?
        LIMIT  5
    ");
    $stmt->bind_param('ss', $query, $query);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (empty($rows)) {
        jsonResponse(['found' => false]);
    } else {
        jsonResponse(['found' => true, 'data' => $rows]);
    }
}

// ── ANNOUNCEMENTS ─────────────────────────────────────────────
function handleAnnouncements(): void {
    $db     = getDB();
    $result = $db->query(
        "SELECT title, body, priority FROM announcements
         WHERE is_active = 1
         ORDER BY priority DESC, created_at DESC
         LIMIT 5"
    );
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    jsonResponse($rows);
}

// ── STATS ─────────────────────────────────────────────────────
function handleStats(): void {
    $db    = getDB();
    $total = (int)$db->query(
        "SELECT COUNT(*) FROM registrations WHERE status != 'cancelled'"
    )->fetch_row()[0];
    jsonResponse(['total' => $total, 'slots_left' => max(0, 500 - $total)]);
}

// ── EVENTS ────────────────────────────────────────────────────
function handleEvents(): void {
    $db   = getDB();
    $rows = $db->query(
        "SELECT * FROM events WHERE status = 'open' ORDER BY event_date ASC"
    )->fetch_all(MYSQLI_ASSOC);
    jsonResponse($rows);
}
