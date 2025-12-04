<?php
// backend/add_recipe.php
require 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'Easy';
    $cuisine = $_POST['cuisine'] ?? '';
    $dietary = $_POST['dietary'] ?? '';
    $user_id = (int)$_SESSION['user_id'];
    $imagePath = null;

    // Basic validation
    if ($title === '' || $desc === '') {
        die("Missing fields");
    }

    // Handle image upload (optional)
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $fileName = time() . "_" . preg_replace('/[^A-Za-z0-9._-]/', '_', basename($_FILES['image']['name']));
        $targetFile = $uploadDir . $fileName;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            // store web-accessible relative path
            $imagePath = 'uploads/' . $fileName;
        }
    }

    $stmt = $mysqli->prepare("INSERT INTO recipes (user_id, title, description, difficulty, cuisine, dietary, image, created_at) VALUES (?,?,?,?,?,?,?,NOW())");
    $stmt->bind_param("issssss", $user_id, $title, $desc, $difficulty, $cuisine, $dietary, $imagePath);
    if ($stmt->execute()) {
        header("Location: ../frontend/cookbook.php?success=1");
        exit;
    } else {
        echo "Error: " . $stmt->error;
        exit;
    }
}
