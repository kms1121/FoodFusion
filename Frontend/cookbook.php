<?php
session_start();
require '../backend/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
$user_id = $_SESSION['user_id'];

// fetch user recipes
$stmt = $mysqli->prepare("SELECT * FROM recipes WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recipes = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Cookbook | FoodFusion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    #recipePopup, #editPopup {
      display:none; position:fixed; inset:0;
      background:rgba(0,0,0,0.6); z-index:9999;
    }
    .popup-form {
      background:white; padding:20px; width:100%; max-width:520px;
      margin:6vh auto; border-radius:12px;
      box-shadow:0 8px 30px rgba(0,0,0,.45);
    }
    .popup-form h4 { margin-top:0; }
    .popup-close { position:absolute; right:18px; top:14px; font-size:1.2rem; cursor:pointer; }

    /* keep your navbar + card styles (omitted here for brevity) */
    body.bg-light { padding-top: 0; }

    /* ensure popup scrollbar on small screens */
    @media (max-width:576px){
      .popup-form { margin: 4vh 12px; }
    }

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
<body class="bg-light">

<?php include 'navbar.php'; ?>

<div class="container py-5">
  <h1 class="mb-4" style="padding-top: 5rem; text-align:center;">Your Cookbook</h1>
  <div class="d-flex justify-content-center mb-3">
    <button class="btn btn-primary" onclick="openRecipePopup()">➕ Add Recipe</button>
  </div>

  <?php while ($row = $recipes->fetch_assoc()): 
    // prepare JSON-safe props for button
    $props = [
      'id' => (int)$row['id'],
      'title' => $row['title'],
      'description' => $row['description'],
      'difficulty' => $row['difficulty'],
      'cuisine' => $row['cuisine'],
      'dietary' => $row['dietary']
    ];
    $data_props = htmlspecialchars(json_encode($props), ENT_QUOTES);
  ?>
    <div class="card mb-3">
      <div class="row g-0">
        <div class="col-md-4">
          <?php if ($row['image']): ?>
            <img src="../<?= htmlspecialchars($row['image']) ?>" class="img-fluid rounded-start" alt="Recipe">
          <?php else: ?>
            <img src="https://via.placeholder.com/300x200" class="img-fluid rounded-start" alt="No Image">
          <?php endif; ?>
        </div>
        <div class="col-md-8">
          <div class="card-body">
            <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
            <p class="card-text"><?= htmlspecialchars(substr($row['description'], 0, 120)) ?>...</p>
            <p class="card-text"><strong>Difficulty:</strong> <?= htmlspecialchars($row['difficulty']) ?><br>
              <strong>Cuisine:</strong> <?= htmlspecialchars($row['cuisine']) ?><br>
              <strong>Dietary:</strong> <?= htmlspecialchars($row['dietary']) ?></p>
            <a href="recipe_view.php?id=<?= $row['id'] ?>" class="btn btn-link p-0">Continue Reading</a>
            <p class="card-text"><small class="text-muted"><?= $row['created_at'] ?></small></p>

            <!-- Edit button now carries JSON props safely in a data-props attribute -->
            <button class="btn btn-sm btn-warning btn-edit"
                    type="button"
                    data-props="<?= $data_props ?>">
              Edit
            </button>

            <a href="../backend/delete_recipe.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this recipe?')">Delete</a>
          </div>
        </div>
      </div>
    </div>
  <?php endwhile; ?>
</div>

<!-- Add Recipe Popup -->
<div id="recipePopup">
  <div class="popup-form position-relative">
    <span class="popup-close" onclick="closeRecipePopup()">✕</span>
    <h4 class="mb-3">Add New Recipe</h4>
    <form action="../backend/add_recipe.php" method="POST" enctype="multipart/form-data">
      <input type="text" name="title" class="form-control mb-2" placeholder="Recipe Title" required>
      <textarea name="description" class="form-control mb-2" placeholder="Description" required></textarea>

      <select name="difficulty" class="form-control mb-2" required>
        <option value="Easy">Easy</option>
        <option value="Medium">Medium</option>
        <option value="Hard">Hard</option>
      </select>

      <select name="cuisine" class="form-control mb-2" required>
        <option value="">Select Cuisine</option>
        <option>Italian</option><option>Chinese</option><option>Indian</option><option>Thai</option>
        <option>Japanese</option><option>French</option><option>Mexican</option><option>Mediterranean</option>
        <option>Middle Eastern</option><option>Other</option>
      </select>

      <select name="dietary" class="form-control mb-3" required>
        <option value="">Select Dietary</option>
        <option>Vegetarian</option><option>Vegan</option><option>Gluten-Free</option>
        <option>Keto</option><option>Paleo</option><option>Halal</option><option>Kosher</option>
        <option>None</option>
      </select>

      <input type="file" name="image" class="form-control mb-3" accept="image/*">
      <div class="d-flex justify-content-between">
        <button type="submit" class="btn btn-success">Save</button>
        <button type="button" class="btn btn-secondary" onclick="closeRecipePopup()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Recipe Popup -->
<div id="editPopup">
  <div class="popup-form position-relative">
    <span class="popup-close" onclick="closeEditPopup()">✕</span>
    <h4 class="mb-3">Edit Recipe</h4>
    <!-- enctype added to allow image replace -->
    <form id="editForm" action="../backend/edit_recipe.php" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="id" id="editId">
      <input type="text" name="title" id="editTitle" class="form-control mb-2" required>
      <textarea name="description" id="editDesc" class="form-control mb-2" required></textarea>

      <select name="difficulty" id="editDifficulty" class="form-control mb-2" required>
        <option>Easy</option><option>Medium</option><option>Hard</option>
      </select>

      <select name="cuisine" id="editCuisine" class="form-control mb-2" required>
        <option>Italian</option><option>Chinese</option><option>Indian</option><option>Thai</option>
        <option>Japanese</option><option>French</option><option>Mexican</option><option>Mediterranean</option>
        <option>Middle Eastern</option><option>Other</option>
      </select>

      <select name="dietary" id="editDietary" class="form-control mb-3" required>
        <option>Vegetarian</option><option>Vegan</option><option>Gluten-Free</option>
        <option>Keto</option><option>Paleo</option><option>Halal</option><option>Kosher</option>
        <option>None</option>
      </select>

      <!-- Optional: change image on edit -->
      <label class="form-label">Replace image (optional)</label>
      <input type="file" name="image" class="form-control mb-3" accept="image/*">

      <div class="d-flex justify-content-between">
        <button type="submit" class="btn btn-success">Update</button>
        <button type="button" class="btn btn-secondary" onclick="closeEditPopup()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openRecipePopup(){ document.getElementById('recipePopup').style.display='block'; }
  function closeRecipePopup(){ document.getElementById('recipePopup').style.display='none'; }

  function closeEditPopup(){ document.getElementById('editPopup').style.display='none'; }

  // attach listeners to all edit buttons (works even after dynamic content if re-run)
  function bindEditButtons() {
    document.querySelectorAll('.btn-edit').forEach(btn => {
      // avoid double-binding
      if (btn.dataset.bound) return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', function() {
        try {
          const props = JSON.parse(this.getAttribute('data-props'));
          // set fields
          document.getElementById('editId').value = props.id || '';
          document.getElementById('editTitle').value = props.title || '';
          document.getElementById('editDesc').value = props.description || '';
          document.getElementById('editDifficulty').value = props.difficulty || 'Easy';
          document.getElementById('editCuisine').value = props.cuisine || '';
          document.getElementById('editDietary').value = props.dietary || '';
          document.getElementById('editPopup').style.display = 'block';
        } catch (e) {
          console.error('Invalid edit props', e);
          alert('Unable to open edit form (data error). Check console.');
        }
      });
    });
  }

  // initial bind
  bindEditButtons();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
