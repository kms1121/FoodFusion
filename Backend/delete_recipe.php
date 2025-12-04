<?php
// backend/delete_recipe.php
require 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized");
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $user_id = (int)$_SESSION['user_id'];

    $stmt = $mysqli->prepare("DELETE FROM recipes WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $user_id);
    if ($stmt->execute()) {
        header("Location: ../frontend/cookbook.php?deleted=1");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
}
