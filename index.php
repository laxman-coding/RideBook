<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: user/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>RideBook - Home</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; }

        /* Navbar */
        nav { background: #fff; padding: 15px 40px; 
              display: flex; justify-content: space-between; 
              align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        nav h1 { color: #f5a623; font-size: 24px; }
        nav a { text-decoration: none; margin-left: 15px;
                color: #333; font-size: 15px; }
        nav .btn { background: #f5a623; color: white !important;
                   padding: 8px 20px; border-radius: 8px; }
        nav .btn:hover { background: #e0951f; }

        /* Hero Section */
        .hero { text-align: center; padding: 100px 20px; 
                background: linear-gradient(135deg, #f5a623, #f0f2f5); }
        .hero h2 { font-size: 42px; color: #333; margin-bottom: 15px; }
        .hero p { font-size: 18px; color: #555; margin-bottom: 35px; }
        .hero a { background: #f5a623; color: white; 
                  padding: 14px 40px; border-radius: 10px;
                  text-decoration: none; font-size: 18px; 
                  margin: 0 10px; }
        .hero a.outline { background: white; color: #f5a623; 
                          border: 2px solid #f5a623; }
        .hero a:hover { opacity: 0.9; }

        /* Features */
        .features { display: flex; justify-content: center; 
                    gap: 30px; padding: 60px 40px; flex-wrap: wrap; }
        .feature-card { background: white; padding: 30px; 
                        border-radius: 12px; width: 250px; 
                        text-align: center;
                        box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .feature-card .icon { font-size: 40px; margin-bottom: 15px; }
        .feature-card h3 { color: #333; margin-bottom: 10px; }
        .feature-card p { color: #777; font-size: 14px; }

        /* Footer */
        footer { text-align: center; padding: 20px; 
                 background: #333; color: #aaa; font-size: 13px; }
    </style>
</head>
<body>

<!-- Navbar -->
<nav>
    <h1>🚗 RideBook</h1>
    <div>
        <a href="user/login.php">Login</a>
        <a href="user/register.php" class="btn">Register</a>
    </div>
</nav>

<!-- Hero -->
<div class="hero">
    <h2>Book Your Ride</h2>
    <p>Whether by car or bike, we'll take you wherever you need to go</p>
    <a href="user/register.php">Starts Now </a>
    <a href="user/login.php" class="outline">Login</a>
</div>

<!-- Features -->
<div class="features">
    <div class="feature-card">
        <div class="icon">🚗</div>
        <h3>Car Booking</h3>
        <p>Book and Rest in primium cars with AC</p>
    </div>
    <div class="feature-card">
        <div class="icon">🏍️</div>
        <h3>Bike Booking</h3>
        <p>Arrive quickly and save money with Bike Rides</p>
    </div>
    <div class="feature-card">
        <div class="icon">💰</div>
        <h3>Affordable Rides</h3>
        <p>Price according to ride distance</p>
    </div>
    <div class="feature-card">
        <div class="icon">⚡</div>
        <h3>Fast Booking</h3>
        <p>Book your ride in 2 Minutes</p>
    </div>
</div>

<!-- Footer -->
<footer>
    <p>© 2026 RideBook. All rights reserved.</p>
</footer>

</body>
</html>