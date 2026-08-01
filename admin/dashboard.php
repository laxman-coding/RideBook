<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db.php';
require_once '../includes/helpers.php';

// Stats
$total_users = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as cnt FROM users"))['cnt'];

$total_bookings = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as cnt FROM bookings"))['cnt'];

$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT SUM(fare) as total FROM bookings WHERE status='completed'"))['total'];
$total_revenue = $total_revenue ? $total_revenue : 0;

$today_bookings = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as cnt FROM bookings WHERE DATE(created_at) = CURDATE()"))['cnt'];

$pending_count = mysqli_fetch_assoc(mysqli_query($conn, 
    "SELECT COUNT(*) as cnt FROM bookings WHERE status='pending'"))['cnt'];

// Recent 5 bookings
$recent = mysqli_query($conn, 
    "SELECT b.*, u.name as user_name FROM bookings b
     JOIN users u ON b.user_id = u.id
     ORDER BY b.created_at DESC LIMIT 5");

$status_labels = [
    'pending'   => ['⏳ Pending',   '#fff3cd', '#856404'],
    'accepted'  => ['🚗 Accepted',  '#d4edff', '#0c5faa'],
    'completed' => ['✅ Completed', '#d4f8e8', '#1e7e4f'],
    'cancelled' => ['❌ Cancelled', '#ffe5e5', '#c0392b']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - RideBook</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f5f7; }

        .navbar { background: #1a1a2e; padding: 16px 30px;
                  display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { color: white; font-size: 18px; }
        .nav-links a { color: #bbb; text-decoration: none; margin-left: 20px; font-size: 14px; }
        .nav-links a.active { color: #f5a623; font-weight: bold; }
        .nav-links a:hover { color: white; }

        .container { max-width: 1000px; margin: 0 auto; padding: 30px 20px; }

        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr);
                      gap: 18px; margin-bottom: 30px; }
        @media (max-width: 700px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }

        .stat-card { background: white; border-radius: 14px; padding: 20px;
                     box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card .icon { font-size: 26px; margin-bottom: 10px; }
        .stat-card .value { font-size: 26px; font-weight: bold; color: #1a1a2e; }
        .stat-card .label { font-size: 13px; color: #888; margin-top: 4px; }

        .section-title { font-size: 17px; color: #333; margin-bottom: 15px; font-weight: bold; }

        .table-box { background: white; border-radius: 14px; padding: 10px;
                     box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        th { text-align: left; padding: 12px 16px; font-size: 12px;
             color: #999; border-bottom: 2px solid #f0f0f0; text-transform: uppercase; }
        td { padding: 14px 16px; font-size: 14px; color: #333; border-bottom: 1px solid #f5f5f5; }
        .status-badge { font-size: 11px; font-weight: bold; padding: 4px 10px; border-radius: 20px; }
        .fare-val { font-weight: bold; color: #27ae60; }

        .view-all { text-align: center; margin-top: 15px; }
        .view-all a { color: #f5a623; text-decoration: none; font-size: 14px; font-weight: 500; }
    </style>
</head>
<body>

<div class="navbar">
    <h2>🔐 RideBook Admin</h2>
    <div class="nav-links">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="bookings.php">Bookings</a>
        <a href="users.php">Users</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="icon">👥</div>
            <div class="value"><?= (int) $total_users ?></div>
            <div class="label">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="icon">🚗</div>
            <div class="value"><?= (int) $total_bookings ?></div>
            <div class="label">Total Bookings</div>
        </div>
        <div class="stat-card">
            <div class="icon">💰</div>
            <div class="value">₹<?= number_format($total_revenue, 0) ?></div>
            <div class="label">Total Revenue</div>
        </div>
        <div class="stat-card">
            <div class="icon">📅</div>
            <div class="value"><?= (int) $today_bookings ?></div>
            <div class="label">Today's Bookings</div>
        </div>
    </div>

    <!-- Recent Bookings -->
    <div class="section-title">Recent Bookings</div>
    <div class="table-box">
        <table>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Route</th>
                <th>Vehicle</th>
                <th>Fare</th>
                <th>Status</th>
            </tr>
            <?php while ($b = mysqli_fetch_assoc($recent)): 
                list($label, $bg, $color) = $status_labels[$b['status']];
            ?>
            <tr>
                <td>#<?= str_pad($b['id'], 4, '0', STR_PAD_LEFT) ?></td>
                <td><?= h($b['user_name']) ?></td>
                <td><?= h($b['pickup']) ?> → <?= h($b['dropoff']) ?></td>
                <td><?= h(ucfirst($b['vehicle_type'])) ?></td>
                <td class="fare-val">₹<?= number_format($b['fare'], 0) ?></td>
                <td><span class="status-badge" style="background:<?= $bg ?>; color:<?= $color ?>;"><?= $label ?></span></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <div class="view-all">
            <a href="bookings.php">View All Bookings →</a>
        </div>
    </div>

</div>

</body>
</html>