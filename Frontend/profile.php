<?php
// Frontend/profile.php (fixed)
session_start();
require '../backend/db.php'; // expects $mysqli

// Which user profile to show? If ?id= provided show that user, otherwise logged-in user
$viewUserId = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0);
if ($viewUserId <= 0) {
    http_response_code(400);
    echo "Profile not found.";
    exit;
}

/**
 * Check whether a given column exists in the currently-selected database for a table.
 * Uses information_schema (portable + parameterizable).
 */
function column_exists($mysqli, $table, $column) {
    $sql = "SELECT COUNT(*) AS cnt
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return (bool)($row && intval($row['cnt']) > 0);
}

$has_created_at = column_exists($mysqli, 'users', 'created_at');
$has_profile_pic = column_exists($mysqli, 'users', 'profile_pic');
$has_recipes_created_at = column_exists($mysqli, 'recipes', 'created_at');
$has_comments_created_at = column_exists($mysqli, 'comments', 'created_at');

// Build user SELECT fields safely
$userFields = 'id, first_name, last_name, email';
if ($has_profile_pic) $userFields .= ', profile_pic';
if ($has_created_at) $userFields .= ', created_at';

$stmt = $mysqli->prepare("SELECT $userFields FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $viewUserId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    http_response_code(404);
    echo "User not found.";
    exit;
}

// Recipes: fallback order if created_at missing
$recipesOrder = $has_recipes_created_at ? "created_at DESC" : "id DESC";
$rc = $mysqli->prepare("SELECT id, title FROM recipes WHERE user_id = ? ORDER BY $recipesOrder");
$rc->bind_param("i", $viewUserId);
$rc->execute();
$recipes = $rc->get_result();
$rc->close();

// Comments: select created_at if exists, otherwise use id as proxy
$commentDateField = $has_comments_created_at ? "c.created_at" : "c.id";
$ccSql = "SELECT c.id, c.comment, $commentDateField AS created_at, r.id AS recipe_id, r.title AS recipe_title
          FROM comments c
          LEFT JOIN recipes r ON c.recipe_id = r.id
          WHERE c.user_id = ?
          ORDER BY $commentDateField DESC";
$cc = $mysqli->prepare($ccSql);
$cc->bind_param("i", $viewUserId);
$cc->execute();
$comments = $cc->get_result();
$cc->close();

$is_owner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $viewUserId;

function avatar_src($userRow) {
    if (!empty($userRow['profile_pic'])) {
        return htmlspecialchars('../' . ltrim($userRow['profile_pic'], '/'));
    }
    // fallback SVG avatar (single-letter)
    $letter = strtoupper(substr($userRow['first_name'] ?? 'U', 0, 1));
    $svg = "<svg xmlns='http://www.w3.org/2000/svg' width='120' height='120'><rect rx='60' ry='60' width='120' height='120' fill='#e9e9ef'/><text x='50%' y='54%' font-size='36' text-anchor='middle' fill='#777' font-family='sans-serif'>{$letter}</text></svg>";
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?> — Profile | FoodFusion</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .profile-hero { display:flex; gap:1.25rem; align-items:center; }
    .profile-avatar { width:120px; height:120px; border-radius:12px; object-fit:cover; }
    .badge-muted { background:#f1f1f4; color:#333; }
    .section-card { border-radius:10px; box-shadow:0 6px 20px rgba(0,0,0,0.04); }

    
    /* navbar */

    .navbar {
      padding: 0.8rem 1rem;
      transition: background-color 0.3s ease, box-shadow 0.3s ease;
    }

    .navbar-brand {
      font-size: 2.9rem;
      font-weight: 700;
      letter-spacing: 1px;
      transition: color 0.3s ease;
    }

    .navbar-brand:hover {
      color: #88540fbf !important;
    }

    .navbar-nav .nav-link {
      font-size: 1rem;
      font-weight: 500;
      margin-left: 1rem;
      position: relative;
      transition: color 0.3s ease;
    }

    .navbar-nav .nav-link::after {
      content: '';
      display: block;
      height: 2px;
      width: 0;
      background: #f8b400;
      transition: width 0.3s ease;
      margin-top: 3px;
    }

    .navbar-nav .nav-link:hover {
      color: #f8b400 !important;
    }

    .navbar-nav .nav-link:hover::after {
      width: 100%;
    }

    /* Login Button */
    .navbar .btn-outline-primary {
      margin-left: 1.2rem;
      border-radius: 25px;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .navbar .btn-outline-primary:hover {
      background: #f8b600e0;
      border-color: #af6606dc;
      color: #222;
      transform: scale(1.05);
      box-shadow: 0 4px 12px rgba(248, 180, 0, 0.3);
    }

    /* ===== Mobile Responsive ===== */
   /* === Mobile Sidebar Navbar === */
@media (max-width: 991px) {

  .navbar {
    width: 100%;
    justify-content: space-between;
    padding: 1rem 1.5rem;
  }

  .navbar-toggler {
    border: none;
    outline: none;
    z-index: 10001;
  }
  .navbar-toggler:focus { box-shadow: none; }

  /* Hamburger icon animation */
  .navbar-toggler-icon {
    background: none;
    width: 26px; height: 2px;
    background-color: #222;
    position: relative;
    transition: all 0.3s ease;
    display: block;
  }
  .navbar-toggler-icon::before,
  .navbar-toggler-icon::after {
    content: '';
    width: 26px; height: 2px;
    background-color: #222;
    position: absolute;
    left: 0;
    transition: all 0.3s ease;
  }
  .navbar-toggler-icon::before { top: -7px; }
  .navbar-toggler-icon::after  { top: 7px; }
  .navbar-toggler.collapsed .navbar-toggler-icon { background-color: #222; }
  .navbar-toggler:not(.collapsed) .navbar-toggler-icon { background-color: transparent; }
  .navbar-toggler:not(.collapsed) .navbar-toggler-icon::before {
    transform: rotate(45deg) translate(5px, 5px);
  }
  .navbar-toggler:not(.collapsed) .navbar-toggler-icon::after {
    transform: rotate(-45deg) translate(5px, -5px);
  }

  /* Sidebar */
  .navbar-collapse {
    position: fixed;
    top: 0;
    right: -300px;
    width: 260px;
    height: 100vh;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    box-shadow: -4px 0 25px rgba(0,0,0,0.2);
    border-top-left-radius: 20px;
    border-bottom-left-radius: 20px;
    padding: 4rem 2rem;
    display: flex;
    flex-direction: column;
    gap: 1.4rem;
    transition: right 0.4s ease;
    z-index: 10000;
  }

  .navbar-collapse.show {
    right: 0;
  }

  .navbar-nav {
    flex-direction: column;
    gap: 1rem;
    align-items: flex-start;
  }

  .navbar-nav .nav-link {
    color: #fff !important;
    font-size: 1.3rem;
    font-weight: 600;
    opacity: 0;
    transform: translateX(30px);
    animation: slideItem 0.4s forwards;
  }
  .navbar-nav .nav-item:nth-child(1) .nav-link { animation-delay: 0.15s; }
  .navbar-nav .nav-item:nth-child(2) .nav-link { animation-delay: 0.25s; }
  .navbar-nav .nav-item:nth-child(3) .nav-link { animation-delay: 0.35s; }
  .navbar-nav .nav-item:nth-child(4) .nav-link { animation-delay: 0.45s; }

  .navbar-nav .nav-link:hover {
    color: #ff8585 !important;
  }

  @keyframes slideItem {
    to { opacity: 1; transform: translateX(0); }
  }

  /* Background overlay when sidebar is open */
  body.sidebar-open::before {
    content: '';
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    backdrop-filter: blur(2px);
    -webkit-backdrop-filter: blur(2px);
    z-index: 9999;
  }
}
/*  */

/*  Glassmorphic Navbar */
  .navbar {
    position: fixed;
    top: 20px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border-radius: 50px;
    padding: 0.6rem 2rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    z-index: 999;
    width: fit-content;
  }

  /* Center items */
  .navbar-nav {
    display: flex;
    gap: 1.8rem;
    align-items: center;
  }

  /* Nav links */
  .navbar-nav .nav-link {
    position: relative;
    color: #444 !important;
    font-weight: 600;
    padding: 0.6rem 1.4rem;
    border-radius: 40px;
    transition: all 0.3s ease;
  }

  .navbar-nav .nav-link:hover {
    color: #fff !important;
    background: rgba(255, 85, 85, 0.7);
  }

  .navbar-nav .nav-link.active {
    color: #fff !important;
    background: rgba(201, 61, 61, 0.9);
    box-shadow: 0 4px 10px rgba(255, 85, 85, 0.3);
  }

  /* Dropdown inside glass navbar */
  .dropdown-menu {
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(12px);
    border: none;
    border-radius: 15px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.15);
  }

  .dropdown-menu .dropdown-item {
    color: #222;
    transition: background 0.2s;
  }

  .dropdown-menu .dropdown-item:hover {
    background: rgba(255,85,85,0.2);
    color: #222;
  }

  /* Mobile responsive */
  /* Mobile & Tablet Navbar */
  @media (max-width: 991px) {

    .navbar {
      width: 90%;
      padding: 1rem 1.5rem;
    }

  .navbar-collapse {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border-radius: 25px;
    padding: 1.5rem 1.2rem;
    margin-top: 0.8rem;
    animation: slideDown 0.4s ease;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.25);
  }

  .navbar-nav {
    flex-direction: column;
    gap: 0.8rem;
    align-items: flex-start;
  }

  .navbar-nav .nav-link {
    width: 100%;
    text-align: left;
    font-size: 1.2rem;
    padding: 0.8rem 1.2rem;
    border-radius: 15px;
    opacity: 0;
    animation: fadeInItem 0.4s forwards;
    transform: translateY(10px);
  }


  .navbar-nav .nav-item:nth-child(1) .nav-link { animation-delay: 0.1s; }
  .navbar-nav .nav-item:nth-child(2) .nav-link { animation-delay: 0.2s; }
  .navbar-nav .nav-item:nth-child(3) .nav-link { animation-delay: 0.3s; }
  .navbar-nav .nav-item:nth-child(4) .nav-link { animation-delay: 0.4s; }

  .navbar-nav .nav-link:hover {
    background: rgba(255, 85, 85, 0.6);
    color: #fff !important;
  }

  .dropdown-menu {
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(12px);
    border-radius: 12px;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
  }


  .navbar-toggler {
    border: none;
    outline: none;
    z-index: 999;
  }
  .navbar-toggler:focus { box-shadow: none; }

  .navbar-toggler-icon {
    background-image: none;
    width: 24px; height: 2px;
    background-color: #222;
    display: block;
    position: relative;
    transition: all 0.3s;
  }
  .navbar-toggler-icon::before,
  .navbar-toggler-icon::after {
    content: '';
    width: 24px; height: 2px;
    background-color: #222;
    position: absolute;
    left: 0;
    transition: all 0.3s;
  }
  .navbar-toggler-icon::before { top: -7px; }
  .navbar-toggler-icon::after  { top: 7px; }

  .navbar-toggler.collapsed .navbar-toggler-icon {
    background-color: #222;
  }
  .navbar-toggler:not(.collapsed) .navbar-toggler-icon {
    background-color: transparent;
  }
  .navbar-toggler:not(.collapsed) .navbar-toggler-icon::before {
    transform: rotate(45deg) translate(5px, 5px);
  }
  .navbar-toggler:not(.collapsed) .navbar-toggler-icon::after {
    transform: rotate(-45deg) translate(5px, -5px);
  }
}


@keyframes slideDown {
  from { transform: translateY(-15px); opacity: 0; }
  to   { transform: translateY(0); opacity: 1; }
}

@keyframes fadeInItem {
  to { opacity: 1; transform: translateY(0); }
}


/* Mobile Hamburger & Slide Sidebar  */
@media (max-width: 991px) {

  .navbar {
    position: fixed;
    top: 1.2rem;
    right: 1.2rem;
    left: auto;
    transform: none;
    background: transparent;
    box-shadow: none;
    padding: 0;
    width: auto;
    border-radius: 0;
    z-index: 1001;
  }

  .navbar-brand {
    display: none;
  }

  .navbar-toggler {
    display: block;
    border: none;
    background: rgba(255,255,255,0.6);
    padding: 0.6rem;
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    z-index: 1002;
  }
  .navbar-toggler:focus {
    box-shadow: none;
  }

  .navbar-toggler-icon {
    width: 25px;
    height: 2px;
    background-color: #333;
    position: relative;
    transition: all 0.3s;
  }
  .navbar-toggler-icon::before,
  .navbar-toggler-icon::after {
    content: '';
    width: 25px;
    height: 2px;
    background-color: #333;
    position: absolute;
    left: 0;
    transition: all 0.3s;
  }
  .navbar-toggler-icon::before { top: -7px; }
  .navbar-toggler-icon::after  { top: 7px; }

  .navbar-toggler:not(.collapsed) .navbar-toggler-icon {
    background-color: transparent;
  }
  .navbar-toggler:not(.collapsed) .navbar-toggler-icon::before {
    transform: rotate(45deg) translate(5px, 5px);
  }
  .navbar-toggler:not(.collapsed) .navbar-toggler-icon::after {
    transform: rotate(-45deg) translate(5px, -5px);
  }

  .navbar-collapse {
    position: fixed;
    top: 0;
    right: -280px;
    width: 250px;
    height: 100vh;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-top-left-radius: 20px;
    border-bottom-left-radius: 20px;
    box-shadow: -4px 0 25px rgba(0,0,0,0.2);
    display: flex;
    flex-direction: column;
    padding: 5rem 2rem;
    transition: right 0.4s ease;
    z-index: 1000;
  }

  .navbar-collapse.show {
    right: 0;
  }

  .navbar-nav {
    flex-direction: column;
    gap: 1rem;
    align-items: flex-start;
  }

  .navbar-nav .nav-link {
    color: #080707ff !important;
    font-size: 1.2rem;
    font-weight: 600;
    opacity: 0;
    transform: translateX(25px);
    animation: slideInItem 0.4s forwards;
  }
  .navbar-nav .nav-item:nth-child(1) .nav-link { animation-delay: 0.15s; }
  .navbar-nav .nav-item:nth-child(2) .nav-link { animation-delay: 0.25s; }
  .navbar-nav .nav-item:nth-child(3) .nav-link { animation-delay: 0.35s; }
  .navbar-nav .nav-item:nth-child(4) .nav-link { animation-delay: 0.45s; }

  @keyframes slideInItem {
    to { opacity: 1; transform: translateX(0); }
  }

  body::before {
    content: '';
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    backdrop-filter: blur(2px);
    -webkit-backdrop-filter: blur(2px);
    z-index: 999;
  }
  .navbar-collapse.show ~ body::before {
    display: block;
  }
}
/* Mobile Hamburger & Slide Sidebar  */
    /* Navbar close*/
  </style>
</head>
<!-- Navbar -->
<?php include 'navbar.php'; ?>


<?php if ($is_owner): ?>
<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="editProfileForm" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title">Edit Profile</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label">First name</label>
            <input name="first_name" class="form-control" required value="<?= htmlspecialchars($user['first_name']) ?>">
          </div>
          <div class="mb-2">
            <label class="form-label">Last name</label>
            <input name="last_name" class="form-control" required value="<?= htmlspecialchars($user['last_name']) ?>">
          </div>
          <div class="mb-2">
            <label class="form-label">Profile picture (jpg/png, max 2MB)</label>
            <input type="file" name="profile_pic" accept="image/png,image/jpeg" class="form-control">
            <small class="text-muted">Leave empty to keep current image.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Save changes</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('editProfileForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const fd = new FormData(this);

  try {
    const res = await fetch('../backend/update_profile.php', {
      method: 'POST',
      body: fd
    });
    const data = await res.json();

    if (data.status === 'success') {
      // Update UI immediately
      if (data.first_name || data.last_name) {
        document.querySelector('.profile-hero h2').textContent =
          (data.first_name + ' ' + (data.last_name || '')).trim();
      }
      if (data.profile_pic_url) {
        document.getElementById('profileAvatar').src = data.profile_pic_url;
      }
      bootstrap.Modal.getInstance(document.getElementById('editProfileModal')).hide();
      alert('Profile updated successfully!');
    } else {
      alert(data.message || 'Update failed.');
    }
  } catch (err) {
    console.error(err);
    alert('Network error, please try again.');
  }
});
</script>
<?php endif; ?>
<!-- Edit Modal end -->

<!-- change password Modal start -->

 <?php if ($is_owner): ?>
<div class="modal fade" id="changePasswordModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="changePasswordForm">
        <div class="modal-header">
          <h5 class="modal-title">Change Password</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label">Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="mb-2">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control" required minlength="6">
          </div>
          <div class="mb-2">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="6">
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Update Password</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="mt-3">
  <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
    Change Password
  </button>
</div>
<?php endif; ?>
<!-- change password Modal end -->

<body class="bg-light">
<div class="container my-5">

  <div class="d-flex justify-content-between align-items-start mb-4">
    <h1 class="h4 mb-0">Your Profile</h1>
    <?php if ($is_owner): ?>
      <button id="editProfileBtn" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">Edit Profile</button>
    <?php endif; ?>
  </div>

  <div class="card p-4 section-card mb-4">
    <div class="profile-hero">
      <img src="<?= avatar_src($user) ?>" alt="Avatar" class="profile-avatar" id="profileAvatar">
      <div>
        <h2 class="h5 mb-1"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h2>
        <div class="mb-2">
          <span class="badge badge-muted px-2 py-1 me-2">Email: <?= htmlspecialchars($user['email']) ?></span>
          <?php if ($has_created_at && !empty($user['created_at'])): ?>
            <span class="badge badge-muted px-2 py-1">Joined: <?= htmlspecialchars(date('Y-m-d', strtotime($user['created_at']))) ?></span>
          <?php else: ?>
            <span class="badge badge-muted px-2 py-1">Joined: Unknown</span>
          <?php endif; ?>
        </div>
        <?php if ($is_owner): ?><small class="text-muted">This is your public profile.</small><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card p-3 section-card">
        <h5>Recipes by <?= htmlspecialchars($user['first_name']) ?></h5>
        <div class="recipe-list mt-3">
          <?php if ($recipes && $recipes->num_rows > 0): ?>
            <ul class="list-group list-group-flush">
              <?php while ($r = $recipes->fetch_assoc()): ?>
                <li class="list-group-item">
                  <a href="recipe_view.php?id=<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['title']) ?></a>
                </li>
              <?php endwhile; ?>
            </ul>
          <?php else: ?>
            <p class="text-muted mb-0">No recipes yet.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card p-3 section-card">
        <h5>Recent Comments</h5>
        <div class="mt-3">
          <?php if ($comments && $comments->num_rows > 0): ?>
            <?php while ($cm = $comments->fetch_assoc()): ?>
              <div class="mb-3">
                <div class="small text-muted"><?= htmlspecialchars(date('Y-m-d H:i', strtotime($cm['created_at'] ?? ''))) ?></div>
                <div><a href="recipe_view.php?id=<?= (int)$cm['recipe_id'] ?>"><?= htmlspecialchars($cm['recipe_title'] ?? '— recipe removed —') ?></a></div>
                <div class="mt-1"><?= nl2br(htmlspecialchars($cm['comment'])) ?></div>
                <hr />
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <p class="text-muted mb-0">No comments yet.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

</div>

<?php if ($is_owner): ?>
<!-- Modal markup omitted for brevity, keep your current modal & AJAX update_profile logic here -->
<?php endif; ?>

<!-- Change pw start -->
<?php if ($is_owner): ?>
<script>
document.getElementById('changePasswordForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const current = this.current_password.value;
  const newPass = this.new_password.value;
  const confirm = this.confirm_password.value;

  // --- Client-side validation ---
  if (!current || !newPass || !confirm) {
    alert("All fields are required.");
    return;
  }

  if (newPass !== confirm) {
    alert("New passwords do not match.");
    return;
  }

  // Strong password: at least 8 chars, lower+upper+digit+symbol
  const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@#$%^&*!]).{8,}$/;
  if (!passwordRegex.test(newPass)) {
    alert("Password must be at least 8 characters, include lowercase, uppercase, number, and a special character (@#$%^&*!).");
    return;
  }

  const fd = new FormData(this);
  try {
    const res = await fetch('../backend/change_password.php', {
      method: 'POST',
      body: fd,
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const data = await res.json();
    if (data.status === 'success') {
      alert("Password updated successfully!");
      bootstrap.Modal.getInstance(document.getElementById('changePasswordModal')).hide();
      this.reset();
    } else {
      alert(data.message || "Failed to update password.");
    }
  } catch (err) {
    console.error(err);
    alert("Network error. Try again.");
  }
});
</script>
<?php endif; ?>
<!-- Change pw end -->


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
