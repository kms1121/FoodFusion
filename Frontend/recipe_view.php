<?php
session_start();
require '../backend/db.php';

// --- validate recipe id ---
if (!isset($_GET['id'])) {
    http_response_code(400);
    echo "Recipe not found.";
    exit;
}
$id = (int)$_GET['id'];

// --- fetch recipe ---
$stmt = $mysqli->prepare("
    SELECT r.*, u.first_name, u.last_name
    FROM recipes r
    JOIN users u ON r.user_id = u.id
    WHERE r.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$recipe = $stmt->get_result()->fetch_assoc();

if (!$recipe) {
    http_response_code(404);
    echo "Recipe not found.";
    exit;
}

// --- fetch comments ---
$comStmt = $mysqli->prepare("
    SELECT c.id, c.comment, c.created_at, c.user_id, u.first_name, u.last_name
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.recipe_id = ?
    ORDER BY c.created_at DESC
");
$comStmt->bind_param("i", $id);
$comStmt->execute();
$commentsResult = $comStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title><?= htmlspecialchars($recipe['title']) ?> | FoodFusion</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .comment-card { border-radius:8px; }
    .comment-author { font-weight:700; }
    .comment-time { font-size:0.9rem; color:#666; margin-left:8px; }
    .btn-primary { background:#0d6efd; border-color:#0d6efd; }
    .sending { opacity: 0.6; font-style: italic; }
  </style>
</head>
<body class="bg-light">
<div class="container my-5">

  <h1><?= htmlspecialchars($recipe['title']) ?></h1>
  <p class="text-muted">
    👨‍🍳 By <?= htmlspecialchars($recipe['first_name'].' '.$recipe['last_name']) ?> |
    <?= htmlspecialchars($recipe['created_at']) ?>
  </p>

  <?php if (!empty($recipe['image'])): ?>
    <img src="../<?= htmlspecialchars($recipe['image']) ?>" class="img-fluid mb-3" style="max-height:400px; object-fit:cover;">
  <?php endif; ?>

  <div class="mb-4"><?= nl2br(htmlspecialchars($recipe['description'])) ?></div>
  <a href="recipes.php" class="btn btn-secondary mb-4">← Back to Recipes</a>

  <!-- Comment form -->
  <div class="mb-4">
  <?php if (isset($_SESSION['user_id'])): ?>
    <div class="card p-3 mb-3">
      <h5 class="mb-2">💬 Leave a Comment</h5>
      <form id="commentForm">
        <textarea name="comment" id="commentText" class="form-control mb-2" rows="3" placeholder="Write your comment..." required></textarea>
        <div class="d-flex gap-2 mt-2">
          <button type="submit" class="btn btn-primary">Post Comment</button>
          <button type="button" id="clearBtn" class="btn btn-outline-secondary">Clear</button>
        </div>
      </form>
      <small class="text-muted mt-2 d-block">
        You are posting as:
        <strong><?= htmlspecialchars($_SESSION['user_name'] ?? 'You') ?></strong>
      </small>
    </div>
  <?php else: ?>
    <div class="alert alert-info">⚠️ Please <a href="login.php">log in</a> to leave a comment.</div>
  <?php endif; ?>
  </div>

  <!-- Comments list -->
  <div id="commentsList">
    <h5>📝 Comments</h5>
    <?php if ($commentsResult && $commentsResult->num_rows > 0): ?>
      <?php while ($c = $commentsResult->fetch_assoc()): ?>
        <div class="card mb-2 comment-card" data-id="<?= $c['id'] ?>">
          <div class="card-body">
            <div class="mb-2 d-flex justify-content-between">
              <div>
                <span class="comment-author"><?= htmlspecialchars($c['first_name']." ".$c['last_name']) ?></span>
                <span class="comment-time"><?= htmlspecialchars($c['created_at']) ?></span>
              </div>
              <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $c['user_id']): ?>
                <div>
                  <button class="btn btn-sm btn-outline-primary edit-btn">Edit</button>
                  <button class="btn btn-sm btn-outline-danger delete-btn">Delete</button>
                </div>
              <?php endif; ?>
            </div>
            <div class="comment-text"><?= nl2br(htmlspecialchars($c['comment'])) ?></div>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p class="text-muted">No comments yet. Be the first!</p>
    <?php endif; ?>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="editForm">
        <div class="modal-header">
          <h5 class="modal-title">Edit Comment</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="comment_id" id="editCommentId">
          <textarea name="comment" id="editCommentText" class="form-control" rows="3"></textarea>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Save changes</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const commentForm   = document.getElementById('commentForm');
const commentText   = document.getElementById('commentText');
const commentsList  = document.getElementById('commentsList');
const clearBtn      = document.getElementById('clearBtn');

// Clear button
clearBtn?.addEventListener('click', () => commentText.value = '');

// Optimistic post
commentForm?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const text = commentText.value.trim();
  if (!text) return alert("Please write a comment.");

  // Optimistic UI
  const tempId = "temp-" + Date.now();
  const html = `
    <div class="card mb-2 comment-card sending" data-id="${tempId}">
      <div class="card-body">
        <div class="mb-2 d-flex justify-content-between">
          <div>
            <span class="comment-author">You</span>
            <span class="comment-time">Sending...</span>
          </div>
        </div>
        <div class="comment-text">${text.replace(/\n/g,'<br>')}</div>
      </div>
    </div>`;
  commentsList.querySelector('h5').insertAdjacentHTML('afterend', html);
  commentText.value = "";

  // Send to backend
  const fd = new FormData();
  fd.append("recipe_id", "<?= (int)$recipe['id'] ?>");
  fd.append("comment", text);

  try {
    const res = await fetch("../backend/add_comment.php", { method:"POST", body:fd });
    const data = await res.json();
    const tempCard = commentsList.querySelector(`[data-id="${tempId}"]`);
    if (data.status === "success") {
      tempCard.dataset.id = data.id;
      tempCard.classList.remove("sending");
      tempCard.querySelector(".comment-author").textContent = data.first_name + " " + data.last_name;
      tempCard.querySelector(".comment-time").textContent   = data.created_at;
      tempCard.querySelector(".comment-text").innerHTML     = data.comment.replace(/\n/g,"<br>");
      // Add buttons for owner
      tempCard.querySelector(".mb-2.d-flex").insertAdjacentHTML("beforeend", `
        <div>
          <button class="btn btn-sm btn-outline-primary edit-btn">Edit</button>
          <button class="btn btn-sm btn-outline-danger delete-btn">Delete</button>
        </div>
      `);
    } else {
      tempCard.remove();
      alert(data.message || "Failed to post comment.");
    }
  } catch {
    commentsList.querySelector(`[data-id="${tempId}"]`)?.remove();
    alert("Network error. Try again.");
  }
});

// Delete comment
commentsList.addEventListener('click', async (e) => {
  if (e.target.classList.contains('delete-btn')) {
    const card = e.target.closest('.comment-card');
    const id = card.dataset.id;
    if (!confirm("Delete this comment?")) return;

    const fd = new FormData();
    fd.append("comment_id", id);
    const res = await fetch("../backend/delete_comment.php", { method:"POST", body:fd });
    const data = await res.json();
    if (data.status === "success") {
      card.remove();
    } else {
      alert(data.message || "Failed to delete");
    }
  }
});

// Edit comment (with modal)
let currentEditCard = null;
commentsList.addEventListener('click', (e) => {
  if (e.target.classList.contains('edit-btn')) {
    currentEditCard = e.target.closest('.comment-card');
    const id   = currentEditCard.dataset.id;
    const text = currentEditCard.querySelector('.comment-text').innerText;

    document.getElementById('editCommentId').value = id;
    document.getElementById('editCommentText').value = text;

    new bootstrap.Modal(document.getElementById('editModal')).show();
  }
});

// Save edit (AJAX)
document.getElementById('editForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id   = document.getElementById('editCommentId').value;
  const text = document.getElementById('editCommentText').value.trim();
  if (!text) return alert("Comment cannot be empty.");

  const fd = new FormData();
  fd.append("comment_id", id);
  fd.append("comment", text);

  const res = await fetch("../backend/edit_comment.php", { method:"POST", body:fd });
  const data = await res.json();
  if (data.status === "success") {
    currentEditCard.querySelector('.comment-text').innerHTML = data.comment.replace(/\n/g,"<br>");
    bootstrap.Modal.getInstance(document.getElementById('editModal')).hide();
  } else {
    alert(data.message || "Failed to update");
  }
});
</script>
</body>
</html>
