<?php
// backend/update_profile.php
session_start();
require 'db.php'; // expects $mysqli

header('Content-Type: application/json');

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

// Validate names
$first = trim($_POST['first_name'] ?? '');
$last  = trim($_POST['last_name'] ?? '');

if ($first === '' || $last === '') {
    echo json_encode(['status' => 'error', 'message' => 'Name fields cannot be empty.']);
    exit;
}

// Handle file upload if present
$profilePicPath = null;
if (!empty($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['profile_pic'];

    // Basic checks
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Upload failed.']);
        exit;
    }

    // Size limit (2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        echo json_encode(['status' => 'error', 'message' => 'File too large (max 2MB).']);
        exit;
    }

    // Safe mime/type check
    $finfo = @getimagesize($file['tmp_name']);
    if ($finfo === false) {
        echo json_encode(['status' => 'error', 'message' => 'Uploaded file is not a valid image.']);
        exit;
    }

    $mime = $finfo['mime'];
    $ext = '';
    if ($mime === 'image/jpeg') $ext = 'jpg';
    elseif ($mime === 'image/png') $ext = 'png';
    else {
        echo json_encode(['status' => 'error', 'message' => 'Only PNG and JPEG allowed.']);
        exit;
    }

    // create directory ../uploads/profile_pics
    $uploadDir = __DIR__ . '/../uploads/profile_pics/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to create upload directory.']);
            exit;
        }
    }

    // generate safe filename
    try {
        $rnd = bin2hex(random_bytes(10));
    } catch (Exception $e) {
        $rnd = time() . rand(1000,9999);
    }
    $filename = $rnd . '.' . $ext;
    $target = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to move uploaded file.']);
        exit;
    }

    // store relative path for DB (so frontend can build ../ + path)
    $profilePicPath = 'uploads/profile_pics/' . $filename;
}

// Update DB (include profile_pic only if uploaded)
if ($profilePicPath !== null) {
    $stmt = $mysqli->prepare("UPDATE users SET first_name=?, last_name=?, profile_pic=? WHERE id=?");
    $stmt->bind_param("sssi", $first, $last, $profilePicPath, $userId);
} else {
    $stmt = $mysqli->prepare("UPDATE users SET first_name=?, last_name=? WHERE id=?");
    $stmt->bind_param("ssi", $first, $last, $userId);
}

if (!$stmt->execute()) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $stmt->error ]);
    exit;
}

// Optionally update session user_name
$_SESSION['user_name'] = $first;

// Build response
$res = ['status' => 'success', 'first_name' => $first, 'last_name' => $last];

if ($profilePicPath !== null) {
    // return absolute-ish URL to use directly in <img src="...">
    $res['profile_pic_url'] = '../' . $profilePicPath;
}

echo json_encode($res);
exit;
