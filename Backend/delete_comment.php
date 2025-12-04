<?php
session_start();
require 'db.php'; // expects $mysqli

// Always return JSON
header('Content-Type: application/json');

// --- Must be logged in ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "status"  => "error",
        "message" => "You must be logged in to delete comments."
    ]);
    exit;
}

// --- Only allow POST ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "status"  => "error",
        "message" => "Invalid request method."
    ]);
    exit;
}

// --- Validate input ---
$comment_id = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
$user_id    = (int)$_SESSION['user_id'];

if ($comment_id <= 0) {
    echo json_encode([
        "status"  => "error",
        "message" => "Invalid comment ID."
    ]);
    exit;
}

// --- Delete comment (owner only) ---
$stmt = $mysqli->prepare("DELETE FROM comments WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $comment_id, $user_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    echo json_encode([
        "status" => "success"
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Failed to delete comment."
    ]);
}
