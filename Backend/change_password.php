<?php
session_start();
require 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$userId  = (int)$_SESSION['user_id'];
$current = $_POST['current_password'] ?? '';
$new     = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if ($current === '' || $new === '' || $confirm === '') {
    echo json_encode(['status' => 'error', 'message' => 'All fields are required.']);
    exit;
}

if ($new !== $confirm) {
    echo json_encode(['status' => 'error', 'message' => 'New passwords do not match.']);
    exit;
}

// Strong password: at least 8 chars, with lowercase, uppercase, digit, special char
if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@#$%^&*!]).{8,}$/', $new)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Password must be at least 8 characters and include lowercase, uppercase, number, and a special character (@#$%^&*!).'
    ]);
    exit;
}

// Fetch current password
$stmt = $mysqli->prepare("SELECT password FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($current, $user['password'])) {
    echo json_encode(['status' => 'error', 'message' => 'Current password is incorrect.']);
    exit;
}

// Update password
$newHash = password_hash($new, PASSWORD_DEFAULT);
$upd = $mysqli->prepare("UPDATE users SET password=? WHERE id=?");
$upd->bind_param("si", $newHash, $userId);

if ($upd->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error.']);
}
exit;
