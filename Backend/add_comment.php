<?php
session_start();
require 'db.php'; // expects $mysqli

// Always return JSON
header('Content-Type: application/json');

// --- Must be logged in ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "status"  => "error",
        "message" => "You must be logged in to post a comment."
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
$recipe_id = isset($_POST['recipe_id']) ? (int)$_POST['recipe_id'] : 0;
$comment   = trim($_POST['comment'] ?? '');
$user_id   = (int)$_SESSION['user_id'];

if ($recipe_id <= 0) {
    echo json_encode([
        "status"  => "error",
        "message" => "Invalid recipe ID."
    ]);
    exit;
}

if ($comment === "") {
    echo json_encode([
        "status"  => "error",
        "message" => "Comment cannot be empty."
    ]);
    exit;
}

// --- Ensure recipe exists ---
$check = $mysqli->prepare("SELECT id FROM recipes WHERE id = ?");
$check->bind_param("i", $recipe_id);
$check->execute();
$res = $check->get_result();

if ($res->num_rows === 0) {
    echo json_encode([
        "status"  => "error",
        "message" => "Recipe not found."
    ]);
    exit;
}

// --- Insert comment ---
$stmt = $mysqli->prepare("
    INSERT INTO comments (recipe_id, user_id, comment)
    VALUES (?, ?, ?)
");
$stmt->bind_param("iis", $recipe_id, $user_id, $comment);

if ($stmt->execute()) {
    $newCommentId = $mysqli->insert_id;

    // --- Fetch inserted comment with user info ---
    $q = $mysqli->prepare("
        SELECT c.id, c.comment, c.created_at, u.first_name, u.last_name
        FROM comments c
        JOIN users u ON c.user_id = u.id
        WHERE c.id = ?
        LIMIT 1
    ");
    $q->bind_param("i", $newCommentId);
    $q->execute();
    $newRow = $q->get_result()->fetch_assoc();

    if ($newRow) {
        echo json_encode([
            "status"     => "success",
            "comment_id" => (int)$newRow['id'],
            "comment"    => htmlspecialchars($newRow['comment']),
            "first_name" => htmlspecialchars($newRow['first_name']),
            "last_name"  => htmlspecialchars($newRow['last_name']),
            "created_at" => $newRow['created_at']
        ]);
    } else {
        echo json_encode([
            "status"  => "error",
            "message" => "Failed to fetch the new comment."
        ]);
    }

} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Failed to save comment. Please try again."
    ]);
}
