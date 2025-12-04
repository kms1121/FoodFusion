<?php
// backend/edit_recipe.php
require 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'Easy';
    $cuisine = $_POST['cuisine'] ?? '';
    $dietary = $_POST['dietary'] ?? '';
    $user_id = (int)$_SESSION['user_id'];

    if ($id <= 0 || $title === '' || $desc === '') {
        die("Missing data");
    }

    // optional image replacement
    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $fileName = time() . "_" . preg_replace('/[^A-Za-z0-9._-]/', '_', basename($_FILES['image']['name']));
        $targetFile = $uploadDir . $fileName;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            $imagePath = 'uploads/' . $fileName;
        }
    }

    if ($imagePath !== null) {
        $stmt = $mysqli->prepare("UPDATE recipes SET title=?, description=?, difficulty=?, cuisine=?, dietary=?, image=? WHERE id=? AND user_id=?");
        $stmt->bind_param("ssssssii", $title, $desc, $difficulty, $cuisine, $dietary, $imagePath, $id, $user_id);
    } else {
        $stmt = $mysqli->prepare("UPDATE recipes SET title=?, description=?, difficulty=?, cuisine=?, dietary=? WHERE id=? AND user_id=?");
        $stmt->bind_param("sssssii", $title, $desc, $difficulty, $cuisine, $dietary, $id, $user_id);
    }

    if ($stmt->execute()) {
        header("Location: ../frontend/cookbook.php?updated=1");
        exit;
    } else {
        echo "Error: " . $stmt->error;
        exit;
    }
}
