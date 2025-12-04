<?php
session_start();
require 'db.php'; // expects $mysqli

// Always return JSON
header('Content-Type: application/json');

// --- Must be logged in ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "status"  => "error",
        "message" => "You must be logged in to edit comments."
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
$newComment = trim($_POST['comment'] ?? '');
$user_id    = (int)$_SESSION['user_id'];

if ($comment_id <= 0) {
    echo json_encode([
        "status"  => "error",
        "message" => "Invalid comment ID."
    ]);
    exit;
}

if ($newComment === "") {
    echo json_encode([
        "status"  => "error",
        "message" => "Comment cannot be empty."
    ]);
    exit;
}

// --- Update comment (owner only) ---
$stmt = $mysqli->prepare("UPDATE comments SET comment=? WHERE id=? AND user_id=?");
$stmt->bind_param("sii", $newComment, $comment_id, $user_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    echo json_encode([
        "status"  => "success",
        "comment" => htmlspecialchars($newComment)
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Failed to update comment."
    ]);
}
