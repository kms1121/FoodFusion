<!DOCTYPE html>
<?php
session_start();
?>

<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>FoodFusion | Home</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- <link rel="stylesheet" href="style.css" /> -->

  <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    #joinPopup {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0, 0, 0, 0.6);
      z-index: 9999;
    }

    .popup-form {
      background: white;
      padding: 20px;
      width: 320px;
      margin: 100px auto;
      border-radius: 12px;
      box-shadow: 0 0 15px #333;
    }

    /* Navbar open */
    /* ===== Navbar Custom Styles ===== */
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


    /* hello Dropdown */
    /* Dropdown custom look */
    .dropdown-menu {
      border-radius: 10px;
      box-shadow: 0 6px 18px rgba(0,0,0,0.15);
      animation: dropdownFade 0.25s ease;
    }

    .dropdown-menu .dropdown-item {
      font-weight: 500;
      transition: background 0.2s, transform 0.15s;
    }

    .dropdown-menu .dropdown-item:hover {
      background: #f8b400;
      color: #222 !important;
      transform: translateX(4px);
    }

    /* Smooth dropdown animation */
    @keyframes dropdownFade {
      from { opacity: 0; transform: translateY(-5px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* hello dropdown */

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



    /* Navbar close*/


    .carousel-img {
      height: 300px; /* or 300px */
      object-fit: cover;
    }


    /*Start hero section :) */
    .hero-section {
      position: relative;
      height: 100vh;
      background: #fff9f4;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      text-align: center;
      padding: 2rem;
    }
    .hero-content {
      position: relative;
      z-index: 2;
      max-width: 600px;
      color: #222;
    }
    .hero-content h1 {
      font-size: 2.6rem;
      margin-bottom: 1rem;
      color: #ffffff;
    }
    .hero-content p {
      font-size: 1.15rem;
      color: #444;
      margin-bottom: 1.5rem;
    }

    /* Animated Blob */
    .blob-bg {
      position: absolute;
      width: 600px;
      height: 600px;
      background: linear-gradient(135deg, #00000093 0%, #2f0e01ff 100%);
      border-radius: 50%;
      filter: blur(100px);
      opacity: 0.7;
      animation: blob 18s ease-in-out infinite;
      z-index: 1;
    }

    @keyframes blob {
      0%,
      100% {
        transform: translate(0, 0) scale(1);
      }
      25% {
        transform: translate(100px, -80px) scale(1.1);
      }
      50% {
        transform: translate(-120px, 100px) scale(0.9);
      }
      75% {
        transform: translate(60px, 60px) scale(1.05);
      }
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
      .hero-content h1 {
        font-size: 1.9rem;
      }
      .blob-bg {
        width: 400px;
        height: 400px;
      }
    }
    .hero-btn {
      position: relative;
      font-size: 15px;
      text-transform: uppercase;
      text-decoration: none;
      padding: 1em 2.5em;
      display: inline-block;
      cursor: pointer;
      border-radius: 6em;
      transition: all 0.2s;
      border: none;
      font-family: inherit;
      font-weight: 500;
      color: black;
      background-color: white;
    }
    .hero-btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
    }

    .hero-btn:active{
      transform: translateY(-1px);
      box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
    }

    .hero-btn::after {
      content: "";
      display: inline-block;
      height: 100%;
      width: 100%;
      border-radius: 100px;
      position: absolute;
      top: 0;
      left: 0;
      z-index: -1;
      transition: all 0.4s;
      background-color: #fff;
    }

    .hero-btn:hover::after {
      transform: scaleX(1.4) scaleY(1.6);
      opacity: 0;
    }
    /* End hero section */

    /*  Latest Recipes Section  */
    .latest-recipes {
    max-width: 1200px;
    }

    .recipes-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
    }

    .recipe-card {
      background: #fff;
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      text-align: left;
    }

    .recipe-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }

    .recipe-img {
      width: 100%;
      height: 200px;
      object-fit: cover;
      display: block;
    }

    .recipe-body {
      padding: 1.3rem 1.5rem;
    }

    .recipe-title {
      font-size: 1.3rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
      color: #222;
    }

    .recipe-desc {
      font-size: 0.95rem;
      color: #555;
      margin-bottom: 0.8rem;
    }

    .btn-continue {
      text-decoration: none;
      font-weight: 600;
      color: #ff6a88;
      position: relative;
    }

    .btn-continue::after {
      content: '';
      display: block;
      height: 2px;
      width: 0;
      background: #ff6a88;
      transition: width 0.3s;
    }

    .btn-continue:hover::after {
      width: 100%;
    }

    /*  Latest Recipes Section  */

    /* Image Slider */
    @import url('https://fonts.cdnfonts.com/css/ica-rubrik-black');
    @import url('https://fonts.cdnfonts.com/css/poppins');

.banner{
    width: 100%;
    height: 120vh;
    text-align: center;
    overflow: hidden;
    position: relative;

    background: #ffffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Poppins', sans-serif;   
}
.banner .slider{
    position: absolute;
    width: 200px;
    height: 250px;
    top: 10%;
    left: calc(50% - 100px);
    transform-style: preserve-3d;
    transform: perspective(1000px);
    animation: autoRun 20s linear infinite;
    z-index: 2;
}
@keyframes autoRun{
    from{
        transform: perspective(1000px) rotateX(-16deg) rotateY(0deg);
    }to{
        transform: perspective(1000px) rotateX(-16deg) rotateY(360deg);
    }
}

.banner .slider .item{
    position: absolute;
    inset: 0 0 0 0;
    transform: 
        rotateY(calc( (var(--position) - 1) * (360 / var(--quantity)) * 1deg))
        translateZ(550px);
    transition: transform 0.5s ease;
    cursor: pointer;
    opacity: 0.9;
    /* background: #a0a0a0ff; */
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 9px;
    box-sizing: border-box;

}
.banner .slider .item img{
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.banner .content .model{
    background-image: url(assets/chef.jpg);
    width: 100%;
    height: 85vh;
    position: absolute;
    bottom: 0;
    left: 0;
    background-size: auto 130%;
    background-repeat: no-repeat;
    background-position: top center;
    z-index: 1;

    opacity: 0.85;
    filter: grayscale(20%);
    transition: filter 0.3s ease, opacity 0.3s ease;
    border-top-left-radius: 50% 20%;
    border-top-right-radius: 50% 20%;
    box-shadow: 0 -4px 12px rgba(255, 255, 255, 0.1);

}
@media screen and (max-width: 1023px) {
    .banner .slider{
        width: 160px;
        height: 240px;
        left: calc(50% - 80px);
    }
    .banner .slider .item{
        transform: 
            rotateY(calc( (var(--position) - 1) * (360 / var(--quantity)) * 1deg))
            translateZ(300px);
    }
    
}
@media screen and (max-width: 767px) {
    .banner .slider{
        width: 100px;
        height: 180px;
        left: calc(50% - 50px);
        top: 15%;
       
    }
    .banner .slider .item{
        transform: 
            rotateY(calc( (var(--position) - 1) * (360 / var(--quantity)) * 1deg))
            translateZ(180px);
    }   
}
/* image slider */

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
    color: #fff !important;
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

  /* footer style */
  .site-footer {
    background: linear-gradient(135deg, #9c9a9adf, #454545bd, #3c3434de);
    color: #ffffffff;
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

  .card {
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

  .card:hover {
    animation: ease-out 5s;
    background: rgba(173, 173, 173, 0.05);
  }

  .card ul {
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

  .card ul li {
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

  /* Glass popup start*/
  /* === Popup Overlay === */
  #joinPopup, #loginPopup, #successPopup, #authPopup {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.55);
    backdrop-filter: blur(4px);
    z-index: 9999;
    overflow-y: auto;
  }

  /* === Popup Form Glassmorphism === */
  .popup-form {
    background: rgba(202, 198, 192, 0.92);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius: 78px;
    padding: 2rem 1.8rem;
    width: 350px;
    margin: 8% auto;
    box-shadow: 0 12px 40px rgba(255, 255, 255, 1);
    animation: popupFade 0.4s ease;
    text-align: center;
    
  }

  @keyframes popupFade {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
  }

  /* === Input Fields === */
  .popup-form input {
    background: rgba(255,255,255,0.65);
    border: 1px solid rgba(255,255,255,0.35);
    border-radius: 12px;
    padding: 12px;
    margin-bottom: 1rem;
    width: 100%;
    font-size: 0.95rem;
    outline: none;
    transition: 0.3s;
  }
  .popup-form input:focus {
    border-color: #64c9e2db;
    box-shadow: 0 0 8px rgba(115, 179, 189, 0.5);
  }

  /* === Buttons Unified === */
  .popup-form button {
    flex: 1;
    border-radius: 12px;
    padding: 10px 16px;
    font-weight: 600;
    border: none;
    transition: all 0.3s ease;
  }

  .popup-form .btn-primary {
    background: linear-gradient(135deg, #6a5942ff, #917883ff);
    color: #fff;
    box-shadow: 0 6px 16px rgba(255, 118, 136, 0.4);
  }
  .popup-form .btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(255,118,136,0.6);
  }

  .popup-form .btn-secondary {
    background: rgba(225, 225, 225, 0);
    color: #222;
    border: 1px solid rgba(255,255,255,0.6);
  }
  .popup-form .btn-secondary:hover {
    background: rgba(56, 55, 55, 0.7);
    color: #f3f3f3ff;
  }

  /* === Popup Title & Subtitle === */
  .popup-form h4 {
    font-weight: 700;
    margin-bottom: 0.5rem;
    color: #222;
  }
  .popup-form p {
    font-size: 0.95rem;
    margin-bottom: 1rem;
    color: #ffffffff;
  }

  /* === Responsive Popup === */
  @media (max-width: 480px) {
    .popup-form {
      width: 90%;
      margin: 20% auto;
      padding: 1.5rem;
    }
  }

/* Glass popup end */


/* Culinary Trends & Upcoming Events start */
/* Culinary Trends */
  .trends-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.8rem;
  }

  .trend-card {
    background: #fff;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 6px 18px rgba(0,0,0,0.12);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
  }
  .trend-card img {
    width: 100%;
    height: 200px;
    object-fit: cover;
  }
  .trend-card .trend-content {
    padding: 1.2rem;
  }
  .trend-card h3 {
    font-size: 1.2rem;
    margin-bottom: 0.6rem;
  }
  .trend-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 28px rgba(0,0,0,0.18);
  }

  /* Upcoming Events Carousel */
  .event-card {
    background: #fff;
    border-radius: 15px;
    padding: 1.5rem;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    max-width: 600px;
    margin: 0 auto;
    text-align: center;
  }
  .event-card h4 {
    margin-top: 1rem;
    font-weight: 700;
  }
  .event-card p {
    font-size: 0.95rem;
    color: #555;
    margin: 0.8rem 0 1.2rem;
  }
  .event-img {
    width: 100%;
    height: 250px;
    border-radius: 12px;
    object-fit: cover;
  }

/* Culinary Trends & Upcoming Events end */
  </style>
</head>
<body>

<!-- Navigation Bar -->
<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg ">
  <div class="container">
    <!-- <a class="navbar-brand" href="index.php">FoodFusion</a> -->
    <button class="navbar-toggler collapsed" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-expanded="false">
    <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='index.php') echo 'active'; ?>" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='about.php') echo 'active'; ?>" href="about.php">About_Us</a></li>
        <li class="nav-item"><a class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='recipes.php') echo 'active'; ?>" href="recipes.php">Recipes</a></li>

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

        <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF'])=='contact.php'?'active':'' ?>" href="contact.php">Contact</a></li>

        <?php if(isset($_SESSION['user_id'])): ?>
        <li class="nav-item"><a class="nav-link <?php if(basename($_SERVER['PHP_SELF'])=='cookbook.php') echo 'active'; ?>" href="cookbook.php">Cookbook</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            👋 Hello, <?= htmlspecialchars($_SESSION['user_name']); ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
            <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
          </ul>
        </li>
        <?php else: ?>
          <li class="nav-item">
            <button type="button" class="btn btn-outline-primary" onclick="openLogin()">Login</button>
          </li>
        <?php endif; ?>

      </ul>
    </div>
  </div>
</nav>


<!-- Welcome Section -->
<!-- Welcome Section -->
<section class="hero-section">
  <div class="blob-bg"></div>
  <div class="hero-content" data-aos="zoom-in">
    <h1>FoodFusion</h1>
    <h1>Cook with Passion, Share with the World.</h1>
    <p>Join FoodFusion and explore unique recipes, kitchen hacks, and a global food community — all in one place.</p>

    <?php if(!isset($_SESSION['user_id'])): ?>
      <button onclick="openPopup()" class="hero-btn">Join Our Community</button>
    <?php endif; ?>
  </div>
</section>


<!-- Carousel (Static Example) -->
<div id="eventCarousel" class="carousel slide container" data-bs-ride="carousel">
  <div class="carousel-inner">
    <div class="carousel-item active">
      <img src="assets/event1.jpg" class="d-block w-100 carousel-img" alt="Event 1">
      <div class="carousel-caption d-none d-md-block">
        <h5>Summer Cook-Off</h5>
        <p>Live cooking contest for food lovers!</p>
      </div>
    </div>
    <div class="carousel-item">
      <img src="assets/event2.jpg" class="d-block w-100 carousel-img" alt="Event 2">
      <div class="carousel-caption d-none d-md-block">
        <h5>Vegan Fiesta</h5>
        <p>Explore healthy and plant-based recipes.</p>
      </div>
    </div>
  </div>

  <button class="carousel-control-prev" type="button" data-bs-target="#eventCarousel" data-bs-slide="prev">
    <span class="carousel-control-prev-icon"></span>
  </button>
  <button class="carousel-control-next" type="button" data-bs-target="#eventCarousel" data-bs-slide="next">
    <span class="carousel-control-next-icon"></span>
  </button>
</div>


<!-- slider -->
  <div class="banner">
        <div class="slider" style="--quantity: 10">
            <div class="item" style="--position: 1"><img src="assets/Beef Steak.jpg" alt=""></div>
            <div class="item" style="--position: 2"><img src="assets/crab.jpg" alt=""></div>
            <div class="item" style="--position: 3"><img src="assets/creamy milk bread.jpg" alt=""></div>
            <div class="item" style="--position: 4"><img src="assets/Piza.jpg" alt=""></div>
            <div class="item" style="--position: 5"><img src="assets/Sasuage.jpg" alt=""></div>
            <div class="item" style="--position: 6"><img src="assets/Spicy Chicken Shawarma Wrap.jpg" alt=""></div>
            <div class="item" style="--position: 7"><img src="assets/Spicy Chicken.jpg" alt=""></div>
            <div class="item" style="--position: 8"><img src="assets/Sushi.jpg" alt=""></div>
            <div class="item" style="--position: 9"><img src="assets/The Nihari Nectar Cascade.jpg" alt=""></div>
            <div class="item" style="--position: 10"><img src="assets/Burge khalifa burger.jpg" alt=""></div>
        </div>
        <div class="content">
            <div class="model"></div>
        </div>
  </div>
 <!-- slider -->

<!-- Latest Recipes Section -->
<section class="latest-recipes container my-5">
  <h2 class="text-center mb-4">The Latest & Greatest</h2>

  <div class="recipes-grid">
    <!-- Recipe 1 -->
    <div class="recipe-card" data-aos="fade-up">
      <img src="assets/Spaghetti Bolognese.jpg" alt="Spaghetti Bolognese" class="recipe-img">
      <div class="recipe-body">
        <h3 class="recipe-title">Spaghetti Bolognese</h3>
        <p class="recipe-desc">
          Silky, flavorful, and delightfully clingy. Easy enough for my kids to make too!
        </p>
        <a href="recipes.php" class="btn-continue">Continue Reading</a>
      </div>
    </div>

    <!-- Recipe 2 -->
    <div class="recipe-card" data-aos="fade-up" data-aos-delay="150">
      <img src="assets/Chocolate Cherry Smoothie.jpg" alt="Chocolate Cherry Smoothie" class="recipe-img">
      <div class="recipe-body">
        <h3 class="recipe-title">Chocolate Cherry Smoothie</h3>
        <p class="recipe-desc">
          Packed with protein and so delightfully silky and smooth.
        </p>
        <a href="recipes.php" class="btn-continue">Continue Reading</a>
      </div>
    </div>

    <!-- Recipe 3 -->
    <div class="recipe-card" data-aos="fade-up" data-aos-delay="300">
      <img src="assets/Air-Fryer-Chicken-Tenders.webp" alt="Air Fryer Chicken Tenders" class="recipe-img">
      <div class="recipe-body">
        <h3 class="recipe-title">Air Fryer Chicken Tenders</h3>
        <p class="recipe-desc">
          Golden, hot, and crispy with your favorite sauce on the side!
        </p>
        <a href="recipes.php" class="btn-continue">Continue Reading</a>
      </div>
    </div>
  </div>
</section>
<!-- latest recipe end -->


<!-- Culinary Trends & Upcoming Events start -->
<section class="trends-events container my-5">
  <!-- Culinary Trends -->
  <h2 class="text-center mb-4">Culinary Trends</h2>
  <div class="trends-grid">
    <div class="trend-card" data-aos="fade-up">
      <img src="assets/Trend_Burito.jpg" alt="Plant-Based Eating">
      <div class="trend-content">
        <h3>Plant-Based Eating</h3>
        <p>Discover the rise of healthy, sustainable, and plant-forward recipes taking the food world by storm.</p>
      </div>
    </div>
    <div class="trend-card" data-aos="fade-up" data-aos-delay="150">
      <img src="assets/Trend_Dubai_Chocolate.jpg" alt="Global Fusion Flavors">
      <div class="trend-content">
        <h3>Global Fusion Flavors</h3>
        <p>Blending spices and cooking traditions from around the world to create exciting new dishes.</p>
      </div>
    </div>
    <div class="trend-card" data-aos="fade-up" data-aos-delay="300">
      <img src="assets/Trend_beef.jpg" alt="Interactive Dining">
      <div class="trend-content">
        <h3>Interactive Dining</h3>
        <p>From DIY hotpots to live cooking shows — food as an experience is the new trend.</p>
      </div>
    </div>
  </div>

  <!-- Upcoming Events Carousel -->
  <h2 class="text-center my-5">Upcoming Cooking Events</h2>
  <div id="cookingEvents" class="carousel slide" data-bs-ride="carousel">
    <div class="carousel-inner">

      <div class="carousel-item active">
        <div class="event-card d-flex flex-column align-items-center" data-aos="zoom-in">
          <img src="assets/Street Food Festival.jpg" class="event-img" alt="Street Food Festival">
          <h4>Street Food Festival</h4>
          <p>Join us on Oct 15th for a day filled with global street food, music, and live demos!</p>
        </div>
      </div>

      <div class="carousel-item">
        <div class="event-card d-flex flex-column align-items-center" data-aos="zoom-in">
          <img src="assets/Pastry Masterclass.jpg" class="event-img" alt="Pastry Masterclass">
          <h4>Pastry Masterclass</h4>
          <p>Learn French pastries with Chef Marie on Nov 2nd. Spots are limited!</p>
        </div>
      </div>

      <div class="carousel-item">
        <div class="event-card d-flex flex-column align-items-center" data-aos="zoom-in">
          <img src="assets/Holiday Feast Prep.jpg" class="event-img" alt="Holiday Feast Prep">
          <h4>Holiday Feast Prep</h4>
          <p>Get ready for the festive season — Dec 10th, learn the secrets of stress-free holiday cooking.</p>
        </div>
      </div>

    </div>

    <button class="carousel-control-prev" type="button" data-bs-target="#cookingEvents" data-bs-slide="prev">
      <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#cookingEvents" data-bs-slide="next">
      <span class="carousel-control-next-icon"></span>
    </button>
  </div>
</section>
<!-- Culinary Trends & Upcoming Events end -->



<!-- Join Us Popup -->
<?php if(!isset($_SESSION['user_id'])): ?>
<!-- Join Us Popup -->
<div id="joinPopup">
  <div class="popup-form">
    <h4 class="text-center mb-3">Join Us</h4>
    <form id="registerForm" action="../backend/register.php" method="POST" autocomplete="off">
      <input type="text" name="first_name" class="form-control mb-2" placeholder="First Name" required>
      <input type="text" name="last_name" class="form-control mb-2" placeholder="Last Name" required>
      <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
      <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
      <div class="d-flex justify-content-between">
        <button type="submit" class="btn btn-primary">Register</button>
        <button type="button" class="btn btn-secondary" onclick="closePopup()">Cancel</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>


<!-- Success Popup for registeer -->
<div id="successPopup" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.6); z-index: 9999;">
  <div class="popup-form">
    <h4 class="text-center mb-3">Success</h4>
    <p id="successMessage" class="text-center"></p>
    <div class="text-center">
      <button class="btn btn-primary" onclick="closeSuccessPopup()">OK</button>
    </div>
  </div>
</div>

<!-- Auth Feedback Popup for login (Success or Error) -->
<div id="authPopup" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.6); z-index:9999;">
  <div class="popup-form">
    <h4 id="authTitle" class="text-center mb-2">Message</h4>
    <p id="authMessage" class="text-center mb-3"></p>
    <div class="text-center">
      <button class="btn btn-primary" onclick="closeAuthPopup()">OK</button>
    </div>
  </div>
</div>


 <!-- Login Popup -->
<div id="loginPopup" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.6); z-index:9999;">
  <div class="popup-form">
    <h4 class="text-center mb-3">Login</h4>
    <form id="loginForm" action="../backend/login.php" method="POST" autocomplete="off">
      <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
      <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
      <div class="d-flex justify-content-between">
        <button type="submit" class="btn btn-primary">Login</button>
        <button type="button" class="btn btn-secondary" onclick="closeLogin()">Cancel</button>
      </div>
    </form>
  </div>
</div>


<!-- Footer -->
<footer class="site-footer">
  <div class="footer-container">
    <h2 class="footer-logo">FoodFusion</h2>

    <!-- Social Links -->
  <div class="card">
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


<!-- JS Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  function openPopup() {
    document.getElementById("joinPopup").style.display = "block";
  }

  function closePopup() {
    document.getElementById("joinPopup").style.display = "none";
    document.querySelector("#joinPopup form").reset();
  }
</script>

  <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
  <script>
    AOS.init({
    duration: 1000,
    easing: 'ease-out-cubic',
    once: true
    });
  </script>


  <!-- register validation start -->
  <script>
  const form = document.getElementById('registerForm');
  form.addEventListener('submit', async function (e) {
    e.preventDefault(); // Prevent form submission

    const fname = form.first_name.value.trim();
    const lname = form.last_name.value.trim();
    const email = form.email.value.trim();
    const password = form.password.value;

    // --- Name Validation ---
    if (fname.length < 2 || lname.length < 2) {
      alert("First and Last name must be at least 2 characters long.");
      return;
    }

    // --- Email Validation ---
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
      alert("Please enter a valid email address.");
      return;
    }

    // --- Password Validation ---
    // Must be at least 8 chars, contain lowercase, uppercase, number, and special symbol
    const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@#$%^&*!]).{8,}$/;
    if (!passwordRegex.test(password)) {
      alert("Password must be at least 8 characters long and include lowercase, uppercase, number, and a special character (@#$%^&*!).");
      return;
    }

    // --- AJAX Submit ---
    const formData = new FormData(form);
    const response = await fetch(form.action, {
      method: 'POST',
      body: formData
    });

    const result = await response.json();
    if (result.status === 'success') {
      document.getElementById('successMessage').innerText = result.message;
      document.getElementById('successPopup').style.display = 'block';
      closePopup();
    } else {
      alert(result.message);
    }
  });

  function closeSuccessPopup() {
    document.getElementById('successPopup').style.display = 'none';
  }
  </script>
  <!-- register validation end -->



  <!-- open/close login popup below code -->

  <script>
// --- Open/Close Login Popup ---
function openLogin() {
  document.getElementById('loginPopup').style.display = 'block';
}
function closeLogin() {
  document.getElementById('loginPopup').style.display = 'none';
  document.querySelector('#loginPopup form').reset();
}
window.addEventListener('click', (e) => {
  const loginPopup = document.getElementById('loginPopup');
  if (e.target === loginPopup) closeLogin();
  const authPopup = document.getElementById('authPopup');
  if (e.target === authPopup) closeAuthPopup();
});

// --- Auth Feedback Popup ---
function showAuthPopup(title, message) {
  document.getElementById('authTitle').innerText = title;
  document.getElementById('authMessage').innerText = message;
  document.getElementById('authPopup').style.display = 'block';
}
function closeAuthPopup() {
  document.getElementById('authPopup').style.display = 'none';
}

// --- LOGIN via AJAX ---
const loginForm = document.getElementById('loginForm');
loginForm.addEventListener('submit', async function(e) {
  e.preventDefault();

  const formData = new FormData(loginForm);
  try {
    const res = await fetch(loginForm.action, { method: 'POST', body: formData });
    const data = await res.json();

    if (data.status === 'success') {
      closeLogin();
      showAuthPopup('Success ✅', data.message || 'Login successful.');

      setTimeout(() => {
        if (data.role === 'admin') {
          window.location.href = '../Admin/dashboard.php';  // 👈 go to admin
        } else {
          window.location.href = 'index.php'; // 👈 normal user
        }
      }, 1200);

    } else if (data.status === 'locked') {
      closeLogin();
      showAuthPopup('Account Locked 🔒', data.message);
    } else {
      showAuthPopup('Login Failed ❌', data.message || 'Invalid email or password.');
    }
  } catch (err) {
    showAuthPopup('Network Error', 'Please try again.');
  }
});
</script>


  
</body>
</html>
