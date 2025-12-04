<!DOCTYPE html>
<?php session_start(); ?>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>About Us | FoodFusion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Bootstrap & AOS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">

  <style>
    body { font-family: 'Poppins', sans-serif; }

    /* Hero Section */
    .about-hero {
      position: relative;
      background: url("assets/about-bg.jpg") center/cover no-repeat;
      min-height: 60vh;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: white;
    }
    .about-hero::after {
      content: "";
      position: absolute;
      inset: 0;
      background: rgba(0,0,0,0.55);
    }
    .about-hero-content {
      position: relative;
      z-index: 2;
      max-width: 700px;
    }
    .about-hero h1 {
      font-size: 3rem;
      font-weight: 700;
    }

    /* Philosophy & Values */
    .values-section {
      padding: 4rem 1rem;
      background: #fff9f4;
    }
    .value-card {
      background: #fff;
      border-radius: 15px;
      padding: 2rem;
      text-align: center;
      box-shadow: 0 8px 20px rgba(0,0,0,0.08);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .value-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 12px 28px rgba(0,0,0,0.15);
    }
    .value-card i {
      font-size: 2.5rem;
      margin-bottom: 1rem;
      color: #f86a6a;
    }

    /* Team Section */
    .team-section {
      padding: 4rem 1rem;
      background: #fff;
    }
    .team-card {
      background: #fff;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 6px 18px rgba(0,0,0,0.1);
      text-align: center;
      transition: transform 0.3s ease;
    }
    .team-card:hover {
      transform: translateY(-6px);
    }
    .team-card img {
      width: 100%;
      height: 280px;
      object-fit: cover;
    }
    .team-card h5 {
      margin-top: 1rem;
      font-weight: 600;
    }
    .team-card p {
      font-size: 0.9rem;
      color: #777;
      margin-bottom: 1rem;
    }

    /* CTA Section */
    .cta-section {
      background: linear-gradient(135deg, #bfbfbfff, #787775ff);
      color: white;
      text-align: center;
      padding: 3rem 1rem;
    }
    .cta-section h2 {
      font-weight: 700;
      margin-bottom: 1rem;
    }
    .cta-section .btn {
      font-weight: 600;
      padding: 0.8rem 1.5rem;
      border-radius: 30px;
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
<body>

<!-- Navbar -->
<?php include 'navbar.php'; ?>
<!-- Hero Section -->
<section class="about-hero">
  <div class="about-hero-content" data-aos="zoom-in">
    <h1>About FoodFusion</h1>
    <p class="lead mt-3">Cook with passion, share with the world. We bring food lovers together through creativity, culture, and community.</p>
  </div>
</section>

<!-- Philosophy & Values -->
<section class="values-section container">
  <h2 class="text-center mb-5" data-aos="fade-up">Our Philosophy & Values</h2>
  <div class="row g-4">
    <div class="col-md-4" data-aos="fade-up">
      <div class="value-card">
        <i class="bi bi-heart-fill"></i>
        <h4>Passion</h4>
        <p>We believe cooking is more than just food — it’s an expression of love and creativity.</p>
      </div>
    </div>
    <div class="col-md-4" data-aos="fade-up" data-aos-delay="150">
      <div class="value-card">
        <i class="bi bi-people-fill"></i>
        <h4>Community</h4>
        <p>FoodFusion is built on sharing, learning, and connecting with food enthusiasts worldwide.</p>
      </div>
    </div>
    <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
      <div class="value-card">
        <i class="bi bi-globe"></i>
        <h4>Diversity</h4>
        <p>We embrace global flavors, trends, and traditions to make cooking a truly inclusive experience.</p>
      </div>
    </div>
  </div>
</section>

<!-- Meet the Team -->
<section class="team-section container">
  <h2 class="text-center mb-5" data-aos="fade-up">Meet the Team</h2>
  <div class="row g-4">
    <div class="col-md-4" data-aos="zoom-in">
      <div class="team-card">
        <img src="assets/founder.jpg" alt="Chef Alex" style="height:350px; object-fit:cover;">
        <h5>Chef Alex</h5>
        <p>Founder & Head Chef</p>
      </div>
    </div>
    <div class="col-md-4" data-aos="zoom-in" data-aos-delay="150">
      <div class="team-card">
        <img src="assets/nice_chef.jpg" alt="Chef Marie" style="height:350px; object-fit:cover;">
        <h5>Chef Marie</h5>
        <p>Pastry Specialist</p>
      </div>
    </div>
    <div class="col-md-4" data-aos="zoom-in" data-aos-delay="300">
      <div class="team-card">
        <img src="assets/Trend_researcher.jpg" alt="Chef Omar" style="height:350px; object-fit:cover;">
        <h5>Chef Omar</h5>
        <p>Food Trends Researcher</p>
      </div>
    </div>
  </div>
</section>

<!-- Call to Action -->
<section class="cta-section">
  <h2 data-aos="fade-up">Join Our Food Community</h2>
  <p data-aos="fade-up" data-aos-delay="150">Discover new recipes, share your passion, and celebrate global flavors with FoodFusion.</p>
  <a href="index.php" class="btn btn-light mt-3" data-aos="fade-up" data-aos-delay="300">Get Started</a>
</section>


<!-- Bootstrap & AOS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>AOS.init({ duration: 1000, once: true });</script>

<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

</body>
</html>
