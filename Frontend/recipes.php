<?php
session_start();
require '../backend/db.php';

// --- Filters ---
$search     = $_GET['search'] ?? '';
$difficulty = $_GET['difficulty'] ?? '';
$cuisine    = $_GET['cuisine'] ?? '';
$dietary    = $_GET['dietary'] ?? '';
$sort       = $_GET['sort'] ?? 'latest';

$searchLike = "%" . $search . "%";

// --- Sorting ---
switch ($sort) {
    case 'oldest':
        $orderBy = "r.created_at ASC";
        break;
    case 'author_az':
        $orderBy = "u.first_name ASC, u.last_name ASC";
        break;
    case 'author_za':
        $orderBy = "u.first_name DESC, u.last_name DESC";
        break;
    default:
        $orderBy = "r.created_at DESC";
}

// --- Build SQL with filters ---
$sql = "SELECT r.*, u.first_name, u.last_name 
        FROM recipes r
        JOIN users u ON r.user_id = u.id
        WHERE (r.title LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";

$params = ["sss", $searchLike, $searchLike, $searchLike];

// Add filters
if ($difficulty) {
    $sql .= " AND r.difficulty = ?";
    $params[0] .= "s";
    $params[] = $difficulty;
}
if ($cuisine) {
    $sql .= " AND r.cuisine = ?";
    $params[0] .= "s";
    $params[] = $cuisine;
}
if ($dietary) {
    $sql .= " AND r.dietary = ?";
    $params[0] .= "s";
    $params[] = $dietary;
}

$sql .= " ORDER BY $orderBy";

// Prepare statement dynamically
$stmt = $mysqli->prepare($sql);
$stmt->bind_param(...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Recipes | FoodFusion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .recipe-card {
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      border: none;
      border-radius: 12px;
      overflow: hidden;
      background: #fff;
    }
    .recipe-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.12);
    }
    .recipe-img {
      width: 100%;
      height: 220px;
      object-fit: cover;
    }
    .recipe-title {
      font-size: 1.3rem;
      font-weight: bold;
    }
    .meta-label {
      font-weight: 600;
      font-size: 0.9rem;
      color: #333;
    }
    .meta-value {
      font-size: 0.9rem;
      color: #555;
    }
    .btn-continue {
      text-decoration: none;
      font-weight: 600;
      color: #d68a1f;
      position: relative;
    }
    .btn-continue::after {
      content: '';
      display: block;
      height: 2px;
      width: 0;
      background: #d68a1f;
      transition: width 0.3s;
      margin-top: 2px;
    }
    .btn-continue:hover::after {
      width: 100%;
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

    /* footer style */
.site-footer {
  background: #000;
  color: #fff;
  text-align: center;
  padding: 3rem 1rem 1.5rem;
  margin-top: 4rem;
}

.footer-container {
  max-width: 900px;
  margin: 0 auto;
  align-items: center;
  justify-content: center;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.footer-logo {
  font-size: 2rem;
  font-weight: 700;
  margin-bottom: 1.5rem;
  color: #f3f2f2e8; /* bright blue for highlight */
}

.footer-info {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 2rem;
  margin-top: 1.5rem;
  margin-bottom: 1.5rem;
  font-size: 0.95rem;
}

.footer-bottom {
  margin-top: 1rem;
  font-size: 0.85rem;
  color: #aaa;
}

.footer-card {
  max-width: fit-content;
  border-radius: 15px;
  display: flex;
  flex-direction: column;
  align-content: center;
  justify-content: center;
  gap: 1rem;
  backdrop-filter: blur(15px);
  box-shadow:
    inset 0 0 20px rgba(255, 255, 255, 0.192),
    inset 0 0 5px rgba(255, 255, 255, 0.274),
    0 5px 5px rgba(0, 0, 0, 0.164);
  transition: 0.5s;
}

.footer-card:hover {
  animation: ease-out 5s;
  background: rgba(173, 173, 173, 0.05);
}

.footer-card ul {
  padding: 1rem;
  display: flex;
  list-style: none;
  gap: 1rem;
  align-items: center;
  justify-content: center;
  align-content: center;
  flex-wrap: wrap;
  flex-direction: row;
}

.footer-card ul li {
  cursor: pointer;
}

.svg {
  transition: all 0.3s;
  /* if you find some problems change w - h : 30px*/
  padding: 1rem;
  height: 60px;
  width: 60px;
  border-radius: 100%;
  color: rgb(255, 174, 0);
  fill: currentColor;
  box-shadow:
    inset 0 0 20px rgba(255, 255, 255, 0.3),
    inset 0 0 5px rgba(255, 255, 255, 0.5),
    0 5px 5px rgba(0, 0, 0, 0.164);
}

.text {
  opacity: 0;
  border-radius: 5px;
  padding: 5px;
  transition: all 0.3s;
  color: rgb(255, 174, 0);
  background-color: rgba(255, 255, 255, 0.3);
  position: absolute;
  z-index: 9999;
  box-shadow:
    -5px 0 1px rgba(153, 153, 153, 0.2),
    -10px 0 1px rgba(153, 153, 153, 0.2),
    inset 0 0 20px rgba(255, 255, 255, 0.3),
    inset 0 0 5px rgba(255, 255, 255, 0.5),
    0 5px 5px rgba(0, 0, 0, 0.082);
}

/*isometric prooyection*/
.iso-pro {
  transition: 0.5s;
}
.iso-pro:hover a > .svg {
  transform: translate(15px, -15px);
  border-radius: 100%;
}

.iso-pro:hover .text {
  opacity: 1;
  transform: translate(25px, -2px) skew(-5deg);
}

.iso-pro:hover .svg {
  transform: translate(5px, -5px);
}

.iso-pro span {
  opacity: 0;
  position: absolute;
  color: #1877f2;
  border-color: #1877f2;
  box-shadow:
    inset 0 0 20px rgba(255, 255, 255, 0.3),
    inset 0 0 5px rgba(255, 255, 255, 0.5),
    0 5px 5px rgba(0, 0, 0, 0.164);
  border-radius: 50%;
  transition: all 0.3s;
  height: 60px;
  width: 60px;
}

.iso-pro:hover span {
  opacity: 1;
}

.iso-pro:hover span:nth-child(1) {
  opacity: 0.2;
}

.iso-pro:hover span:nth-child(2) {
  opacity: 0.4;
  transform: translate(5px, -5px);
}

.iso-pro:hover span:nth-child(3) {
  opacity: 0.6;
  transform: translate(10px, -10px);
}
/* footer style */

  </style>
</head>
<body class="bg-light">

<!-- Navbar -->
<?php include 'navbar.php'; ?>

<!-- Hero Section -->
<!-- Hero -->
<div class="container text-center my-5" style="padding-top: 6rem;" >
  <h1 class="fw-bold display-5">Recipe Collection</h1>
  <p class="lead text-muted">
    Discover diverse recipes from around the world. Filter by cuisine, dietary needs, or cooking difficulty.
  </p>
</div>


<!-- Search + Filters -->
<div class="container my-4">
  <form class="row g-2 align-items-end" method="GET" action="">
    <div class="col-12 col-md-3">
      <input type="text" name="search" class="form-control" placeholder="Search recipes or authors..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-6 col-md-2">
      <select name="difficulty" class="form-select">
        <option value="">Difficulty</option>
        <option value="Easy"   <?= $difficulty==='Easy'?'selected':'' ?>>Easy</option>
        <option value="Medium" <?= $difficulty==='Medium'?'selected':'' ?>>Medium</option>
        <option value="Hard"   <?= $difficulty==='Hard'?'selected':'' ?>>Hard</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="cuisine" class="form-select">
        <option value="">Cuisine</option>
        <option value="Italian"  <?= $cuisine==='Italian'?'selected':'' ?>>Italian</option>
        <option value="Chinese"  <?= $cuisine==='Chinese'?'selected':'' ?>>Chinese</option>
        <option value="Indian"   <?= $cuisine==='Indian'?'selected':'' ?>>Indian</option>
        <option value="Mexican"  <?= $cuisine==='Mexican'?'selected':'' ?>>Mexican</option>
        <option value="Thai"     <?= $cuisine==='Thai'?'selected':'' ?>>Thai</option>
        <option value="French"   <?= $cuisine==='French'?'selected':'' ?>>French</option>
        <option value="Japanese" <?= $cuisine==='Japanese'?'selected':'' ?>>Japanese</option>
        <option value="Mediterranean" <?= $cuisine==='Mediterranean'?'selected':'' ?>>Mediterranean</option>
        <option value="Middle Eastern" <?= $cuisine==='Middle Eastern'?'selected':'' ?>>Middle Eastern</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="dietary" class="form-select">
        <option value="">Dietary</option>
        <option value="Vegan"       <?= $dietary==='Vegan'?'selected':'' ?>>Vegan</option>
        <option value="Vegetarian"  <?= $dietary==='Vegetarian'?'selected':'' ?>>Vegetarian</option>
        <option value="Gluten-Free" <?= $dietary==='Gluten-Free'?'selected':'' ?>>Gluten-Free</option>
        <option value="Keto"        <?= $dietary==='Keto'?'selected':'' ?>>Keto</option>
        <option value="Halal"       <?= $dietary==='Halal'?'selected':'' ?>>Halal</option>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <select name="sort" class="form-select">
        <option value="latest"   <?= $sort==='latest'?'selected':'' ?>>Latest</option>
        <option value="oldest"   <?= $sort==='oldest'?'selected':'' ?>>Oldest</option>
        <option value="author_az"<?= $sort==='author_az'?'selected':'' ?>>Author A-Z</option>
        <option value="author_za"<?= $sort==='author_za'?'selected':'' ?>>Author Z-A</option>
      </select>
    </div>
    <div class="col-12 col-md-1 d-grid">
      <button class="btn btn-primary" type="submit">Apply</button>
    </div>
  </form>
</div>

<!-- Recipes Grid -->
<div class="container my-5">
  <div class="row g-4">
    <?php if ($result->num_rows > 0): ?>
      <?php while($row = $result->fetch_assoc()): ?>
        <div class="col-sm-6 col-md-4">
          <div class="card recipe-card h-100">
            <?php if ($row['image']): ?>
              <img src="../<?= htmlspecialchars($row['image']) ?>" class="recipe-img" alt="Recipe">
            <?php else: ?>
              <img src="https://via.placeholder.com/300x200" class="recipe-img" alt="No Image">
            <?php endif; ?>
            <div class="card-body">
              <h5 class="recipe-title"><?= htmlspecialchars($row['title']) ?></h5>
              <p class="text-muted mb-1">👨‍🍳 By <?= htmlspecialchars($row['first_name'].' '.$row['last_name']) ?></p>
              <p><?= htmlspecialchars(substr($row['description'], 0, 100)) ?>...</p>
              <p>
                <span class="meta-label">Difficulty:</span> <span class="meta-value"><?= htmlspecialchars($row['difficulty']) ?></span><br>
                <span class="meta-label">Cuisine:</span> <span class="meta-value"><?= htmlspecialchars($row['cuisine']) ?></span><br>
                <span class="meta-label">Dietary:</span> <span class="meta-value"><?= htmlspecialchars($row['dietary']) ?></span>
              </p>
              <a href="recipe_view.php?id=<?= $row['id'] ?>" class="btn-continue">Continue Reading</a>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p class="text-center text-muted">No recipes found.</p>
    <?php endif; ?>
  </div>
</div>

<!-- Footer -->
<footer class="site-footer">
  <div class="footer-container">
    <h2 class="footer-logo">FoodFusion</h2>

    <!-- Social Links -->
  <div class="footer-card">
    <ul>
      <li class="iso-pro">
        <span></span>
        <span></span>
        <span></span>
        <a href="">
          <svg
            class="svg"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 320 512"
          >
            <path
              d="M279.14 288l14.22-92.66h-88.91v-60.13c0-25.35 12.42-50.06 52.24-50.06h40.42V6.26S260.43 0 225.36 0c-73.22 0-121.08 44.38-121.08 124.72v70.62H22.89V288h81.39v224h100.17V288z"
            ></path></svg>
        </a>
        <div class="text">Facebook</div>
      </li>
      <li class="iso-pro">
        <span></span>
        <span></span>
        <span></span>
        <a href="">
          <svg
            viewBox="0 0 512 512"
            xmlns="http://www.w3.org/2000/svg"
            class="svg"
          >
            <path
              d="M459.37 151.716c.325 4.548.325 9.097.325 13.645 0 138.72-105.583 298.558-298.558 298.558-59.452 0-114.68-17.219-161.137-47.106 8.447.974 16.568 1.299 25.34 1.299 49.055 0 94.213-16.568 130.274-44.832-46.132-.975-84.792-31.188-98.112-72.772 6.498.974 12.995 1.624 19.818 1.624 9.421 0 18.843-1.3 27.614-3.573-48.081-9.747-84.143-51.98-84.143-102.985v-1.299c13.969 7.797 30.214 12.67 47.431 13.319-28.264-18.843-46.781-51.005-46.781-87.391 0-19.492 5.197-37.36 14.294-52.954 51.655 63.675 129.3 105.258 216.365 109.807-1.624-7.797-2.599-15.918-2.599-24.04 0-57.828 46.782-104.934 104.934-104.934 30.213 0 57.502 12.67 76.67 33.137 23.715-4.548 46.456-13.32 66.599-25.34-7.798 24.366-24.366 44.833-46.132 57.827 21.117-2.273 41.584-8.122 60.426-16.243-14.292 20.791-32.161 39.308-52.628 54.253z"
            ></path>
          </svg>
        </a>
        <div class="text">Twitter</div>
      </li>
      <li class="iso-pro">
        <span></span>
        <span></span>
        <span></span>
        <a href="">
          <svg
            viewBox="0 0 448 512"
            xmlns="http://www.w3.org/2000/svg"
            class="svg"
          >
            <path
              d="M224.1 141c-63.6 0-114.9 51.3-114.9 114.9s51.3 114.9 114.9 114.9S339 319.5 339 255.9 287.7 141 224.1 141zm0 189.6c-41.1 0-74.7-33.5-74.7-74.7s33.5-74.7 74.7-74.7 74.7 33.5 74.7 74.7-33.6 74.7-74.7 74.7zm146.4-194.3c0 14.9-12 26.8-26.8 26.8-14.9 0-26.8-12-26.8-26.8s12-26.8 26.8-26.8 26.8 12 26.8 26.8zm76.1 27.2c-1.7-35.9-9.9-67.7-36.2-93.9-26.2-26.2-58-34.4-93.9-36.2-37-2.1-147.9-2.1-184.9 0-35.8 1.7-67.6 9.9-93.9 36.1s-34.4 58-36.2 93.9c-2.1 37-2.1 147.9 0 184.9 1.7 35.9 9.9 67.7 36.2 93.9s58 34.4 93.9 36.2c37 2.1 147.9 2.1 184.9 0 35.9-1.7 67.7-9.9 93.9-36.2 26.2-26.2 34.4-58 36.2-93.9 2.1-37 2.1-147.8 0-184.8zM398.8 388c-7.8 19.6-22.9 34.7-42.6 42.6-29.5 11.7-99.5 9-132.1 9s-102.7 2.6-132.1-9c-19.6-7.8-34.7-22.9-42.6-42.6-11.7-29.5-9-99.5-9-132.1s-2.6-102.7 9-132.1c7.8-19.6 22.9-34.7 42.6-42.6 29.5-11.7 99.5-9 132.1-9s102.7-2.6 132.1 9c19.6 7.8 34.7 22.9 42.6 42.6 11.7 29.5 9 99.5 9 132.1s2.7 102.7-9 132.1z"
            ></path>
          </svg>
        </a>
        <div class="text">Instagram</div>
      </li>
    </ul>
  </div>


    <!-- Contact Info -->
    <div class="footer-info">
      <p>📍 Hobart, Tasmania, Australia</p>
      <p>📞 01 2345 6789</p>
      <p>✉️ info.xyz@gmail.com</p>
    </div>

    <p class="footer-bottom">
      All Rights Reserved | 
      <a href="policy.php" style="color: #f8b400; text-decoration: none;">Cookies Policy</a>
      <br>
      <a href="privacy.php" style="color: #f8b400; text-decoration: none;">Privacy Policy</a> |
      &copy; 2025 FoodFusion
    </p>
  </div>
</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
