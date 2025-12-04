<?php
// /admin/dashboard.php
session_start();

// Protect the page: only allow admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../frontend/index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard | FoodFusion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
      font-family: "Segoe UI", Arial, sans-serif;
      display: flex;
      margin: 0;
    }

    /* Sidebar */
    .sidebar {
      width: 240px;
      background: #2c3e50;
      color: #fff;
      flex-shrink: 0;
      display: flex;
      flex-direction: column;
      padding-top: 1rem;
      position: fixed;
      top: 0; left: 0;
      bottom: 0;
            transition: transform 0.3s ease;
      z-index: 1000;
    }
    .sidebar h2 {
      text-align: center;
      margin-bottom: 1.5rem;
      font-size: 1.5rem;
      font-weight: 700;
      color: #f8b400;
    }
    .sidebar a {
      color: #ddd;
      padding: 12px 20px;
      display: block;
      text-decoration: none;
      transition: background 0.3s, padding-left 0.3s;
      border-radius: 5px;
      margin: 5px 10px;
    }
    .sidebar a:hover {
      background: #34495e;
      color: #fff;
      padding-left: 25px;
    }

    /* Sidebar toggle (mobile) */
    .sidebar-toggle {
      display: none;
      position: fixed;
      top: 15px
            ; left: 15px;
      font-size: 1.8rem;
      color: #2c3e50;
      background: #f8f9fa;
      border: none;
      padding: 5px 10px;
      border-radius: 6px;
      cursor: pointer;
      z-index: 1100;
    }

    /* Main content */
    .main {
      flex: 1;
      margin-left: 240px;
      padding: 2rem;
      background: #f8f9fa;
      transition: margin-left 0.3s ease;
    }

    .card {
      margin-bottom: 1.5rem;
      border: none;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }

    /* Responsive */
    @media (max-width: 991px) {
      .sidebar {
        transform: translateX(-100%);
      }
      .sidebar.active {
        transform: translateX(0);
      }
      .main {
        margin-left: 0;
        padding-top: 70px;
      }
      .sidebar-toggle {
        display: block;
      }
    }
  </style>
</head>
<body>

<!-- Toggle button for mobile -->
<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
  <h2>Admin Panel</h2>
  <a href="dashboard.php">Dashboard</a>
  <a href="users.php">Manage Users</a>
  <a href="recipes.php">Manage Recipes</a>
  <a href="contact_messages.php">Contact</a>
  <a href="culinary_resources.php">Culinary Resources</a>
  <a href="educational_resources.php">Educational Resources</a>
  <a href="../frontend/index.php" target="_blank">View Site</a>
  <a href="../frontend/logout.php" class="text-danger">Logout</a>
</div>

<!-- Main content -->
<div class="main">
  <h1>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?> 👋</h1>
  <p class="lead">Here’s your admin dashboard overview.</p>

  <div class="row">
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body text-center">
          <h5 class="card-title">Users</h5>
          <p class="card-text">Manage registered users, roles and status.</p>
          <a href="users.php" class="btn btn-primary btn-sm">Go</a>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body text-center">
          <h5 class="card-title">Recipes</h5>
          <p class="card-text">Approve or remove user-submitted recipes.</p>
          <a href="recipes.php" class="btn btn-primary btn-sm">Go</a>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body text-center">
          <h5 class="card-title">Contact</h5>
          <p class="card-text">Read & Improve user's feedback</p>
          <a href="contact_messages.php" class="btn btn-primary btn-sm">Go</a>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="card-body text-center">
          <h5 class="card-title">Culinary Resources</h5>
          <p class="card-text">Upload recipe cards, tutorials, and videos.</p>
          <a href="culinary_resources.php" class="btn btn-primary btn-sm">Go</a>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="card-body text-center">
          <h5 class="card-title">Educational Resources</h5>
          <p class="card-text">Upload infographics and renewable energy materials.</p>
          <a href="educational_resources.php" class="btn btn-primary btn-sm">Go</a>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
  function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("active");
  }
</script>

</body>
</html>


     
