<?php
// /backend/login.php
require 'db.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(['status' => 'error', 'message' => 'Email and password are required.']);
    exit;
}

$stmt = $mysqli->prepare("SELECT id, first_name, password, role, failed_attempts, last_failed_login 
                          FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo json_encode(['status' => 'error', 'message' => 'Email not found.']);
    exit;
}

$user = $result->fetch_assoc();

// --- Lockout check ---
$lockWindow = 180; // 3 minutes
if ((int)$user['failed_attempts'] >= 3) {
    $lastFail = strtotime($user['last_failed_login'] ?? '');
    if ($lastFail && (time() - $lastFail) < $lockWindow) {
        $remaining = $lockWindow - (time() - $lastFail);
        echo json_encode([
            'status'  => 'locked',
            'message' => "Account locked. Try again after {$remaining} seconds."
        ]);
        exit;
    } else {
        // Reset attempts after lock expires
        $stmt = $mysqli->prepare("UPDATE users SET failed_attempts = 0 WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user['failed_attempts'] = 0;
    }
}

// --- Verify password ---
if (password_verify($password, $user['password'])) {
    // success: reset attempts & set session
    $stmt = $mysqli->prepare("UPDATE users SET failed_attempts = 0 WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['first_name'];
    $_SESSION['role'] = $user['role'];  // store role in session

    echo json_encode([
        'status' => 'success',
        'message' => 'Login successful! Welcome back.',
        'role' => $user['role']   //  send role to frontend
    ]);
    exit;
}

// --- Incorrect password ---
$stmt = $mysqli->prepare("UPDATE users 
                          SET failed_attempts = failed_attempts + 1, last_failed_login = NOW() 
                          WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();

$stmt = $mysqli->prepare("SELECT failed_attempts FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$newRes = $stmt->get_result()->fetch_assoc();
$attempts = (int)$newRes['failed_attempts'];
$left = max(0, 3 - $attempts);

$msg = $left > 0
    ? "Incorrect password. {$left} attempt(s) left."
    : "Too many attempts. Your account is locked for 3 minutes.";

echo json_encode(['status' => $left > 0 ? 'error' : 'locked', 'message' => $msg]);
exit;
