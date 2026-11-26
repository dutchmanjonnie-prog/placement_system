<?php
// Database settings: change these to match your MySQL installation.
$DB_HOST = 'localhost';
$DB_NAME = 'placement';
$DB_USER = 'root';
$DB_PASS = '';

session_start();
try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Could not connect to the database. Check config.php and that schema.sql was imported.');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf_token'] ?? '')) {
            http_response_code(400);
            exit('Invalid form token.');
        }
    }
}
function flash($msg, $type = 'error') { $_SESSION['flash'][] = [$type, $msg]; }

function require_role($role) {
    if (empty($_SESSION['uid'])) { flash('Please log in first.'); header('Location: login.php'); exit; }
    if ($_SESSION['role'] !== $role) { http_response_code(403); exit('Forbidden'); }
}

// Turns a MySQL error into a plain message for the user.
function db_message(PDOException $e) {
    $m = $e->errorInfo[2] ?? $e->getMessage();
    $code = $e->errorInfo[1] ?? 0;
    if ($code == 1062) {
        if (stripos($m, 'uq_student_opportunity') !== false) return 'You already applied for this opportunity.';
        if (stripos($m, 'admission') !== false) return 'Admission number already registered.';
        if (stripos($m, 'email') !== false) return 'Email already registered.';
        return 'Duplicate record.';
    }
    if ($code == 3819 || $code == 4025) return 'A value is outside the allowed range.';
    return $m;
}
