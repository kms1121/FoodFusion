<?php
require_once __DIR__ . '/../backend/db.php';
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Educational Resources | FoodFusion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background:#f9fafc; }
    .resource-card {
      border-radius: 12px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.08);
      transition: transform .3s, box-shadow .3s;
      background:#fff;
    }
    .resource-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }
    .resource-type {
      font-size: 0.85rem;
      font-weight: 600;
      color: #fff;
      border-radius: 6px;
      padding: 2px 8px;
    }
    .file-tag { background:#007bff; }
    .video-tag { background:#28a745; }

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

<?php include 'navbar.php'; ?>

<div class="container my-5">
  <h2 class="mb-4 text-center" style="padding-top: 5rem;">Educational Resources</h2>
  <div class="row g-4">
    <?php
    $sql = "SELECT * FROM education_resources ORDER BY created_at DESC";
    $res = $mysqli->query($sql);
    if($res && $res->num_rows > 0){
      while($r = $res->fetch_assoc()){
        echo '<div class="col-md-4">
                <div class="card resource-card p-3 h-100">
                  <h5>'.htmlspecialchars($r['title']).'</h5>';
        if($r['type']=='file' && $r['file_path']){
          echo '<span class="resource-type file-tag">File</span><br>
                <a href="../'.$r['file_path'].'" class="btn btn-outline-primary btn-sm mt-3" target="_blank">Download File</a>';
        } elseif($r['type']=='video' && $r['video_url']){
          echo '<span class="resource-type video-tag">Video</span><br>
                <a href="'.htmlspecialchars($r['video_url']).'" class="btn btn-outline-success btn-sm mt-3" target="_blank">Watch Video</a>';
        }
        echo '<p class="text-muted mt-2"><small>Uploaded '.$r['created_at'].'</small></p>
              </div>
            </div>';
      }
    } else {
      echo '<p class="text-center">No resources uploaded yet.</p>';
    }
    ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
