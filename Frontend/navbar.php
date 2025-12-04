<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <!-- <a class="navbar-brand" href="index.php">FoodFusion</a> -->
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-center">
        <li class="nav-item">
          <a class="nav-link <?= $current=='index.php'?'active':'' ?>" href="index.php">Home</a>
        </li>

        <li class="nav-item">
          <a class="nav-link <?= $current=='about.php'?'active':'' ?>" href="about.php">About_Us</a>
        </li>

        <li class="nav-item">
          <a class="nav-link <?= $current=='recipes.php'?'active':'' ?>" href="recipes.php">Recipes</a>
        </li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle <?= in_array($current, ['culinary_resources.php','educational_resources.php'])?'active':'' ?>" 
            href="#" id="resourcesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            Resources
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="resourcesDropdown">
            <li><a class="dropdown-item <?= $current=='culinary_resources.php'?'active':'' ?>" href="culinary_resources.php">Culinary Resources</a></li>
            <li><a class="dropdown-item <?= $current=='educational_resources.php'?'active':'' ?>" href="educational_resources.php">Educational Resources</a></li>
          </ul>
        </li>


        <li class="nav-item">
          <a class="nav-link <?= $current=='contact.php'?'active':'' ?>" href="contact.php">Contact</a>
        </li>

        <?php if (isset($_SESSION['user_id'])): ?>
          <li class="nav-item">
            <a class="nav-link <?= $current=='cookbook.php'?'active':'' ?>" href="cookbook.php">Cookbook</a>
          </li>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle"
               href="#"
               id="userDropdown"
               role="button"
               data-bs-toggle="dropdown"
               aria-expanded="false">
               👋 Hello, <?= htmlspecialchars($_SESSION['user_name']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
              <li><a class="dropdown-item" href="profile.php">Profile</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
            </ul>
          </li>

        <?php else: ?>
          <?php if ($current === 'index.php'): ?>
            <li class="nav-item">
              <button type="button" class="btn btn-outline-primary ms-2" onclick="openLogin()">Login</button>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link btn btn-outline-primary ms-2" href="index.php">Login</a>
            </li>
          <?php endif; ?>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
