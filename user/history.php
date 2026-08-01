<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db.php';
require_once '../includes/helpers.php';

$user_id = (int) $_SESSION['user_id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM bookings WHERE user_id = ? ORDER BY created_at DESC"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);

$vehicle_labels = [
    'car'       => '🚗 Cab Economy',
    'bike'      => '🏍️ Bike Lite',
    'erickshaw' => '🛺 E Rickshaw'
];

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
    <title>My Rides - RideBook</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f9f9f9;
               max-width: 480px; margin: 0 auto; min-height: 100vh; }

        .header { display: flex; align-items: center;
                  padding: 18px 20px; background: white;
                  border-bottom: 1px solid #eee; }
        .back-btn { font-size: 22px; margin-right: 15px;
                    text-decoration: none; color: #333; }
        .header h2 { font-size: 18px; color: #333; }

        .list-box { padding: 16px 20px; }

        .ride-card { background: white; border-radius: 14px;
                     padding: 16px 18px; margin-bottom: 14px;
                     box-shadow: 0 2px 10px rgba(0,0,0,0.05); }

        .ride-top { display: flex; justify-content: space-between;
                    align-items: center; margin-bottom: 10px; }
        .ride-id { font-size: 12px; color: #999; }
        .status-badge { font-size: 11px; font-weight: bold;
                        padding: 4px 10px; border-radius: 20px; }

        .route { font-size: 14px; color: #333; margin-bottom: 6px; }
        .route b { color: #f5a623; }

        .ride-bottom { display: flex; justify-content: space-between;
                       align-items: center; margin-top: 10px;
                       padding-top: 10px; border-top: 1px dashed #eee; }
        .ride-meta { font-size: 12px; color: #888; }
        .ride-fare { font-size: 17px; font-weight: bold; color: #27ae60; }

        .empty-box { text-align: center; padding: 80px 20px; color: #999; }
        .empty-box .emoji { font-size: 50px; margin-bottom: 15px; }
        .empty-box a { color: #f5a623; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<div class="header">
    <a href="dashboard.php" class="back-btn">‹</a>
    <h2>My Rides</h2>
</div>

<div class="list-box">
    <?php if (mysqli_num_rows($query) == 0): ?>
        <div class="empty-box">
            <div class="emoji">🚗</div>
            <p>Abhi tak koi ride book nahi hui.</p>
            <p style="margin-top:8px;"><a href="dashboard.php">Pehli ride book karo →</a></p>
        </div>
    <?php else: ?>
        <?php while ($ride = mysqli_fetch_assoc($query)): 
            $status = $ride['status'];
            list($label, $bg, $color) = $status_labels[$status];
            $vname = isset($vehicle_labels[$ride['vehicle_type']]) 
                     ? $vehicle_labels[$ride['vehicle_type']] : $ride['vehicle_type'];
        ?>
        <div class="ride-card">
            <div class="ride-top">
                <span class="ride-id">#<?= str_pad($ride['id'], 6, '0', STR_PAD_LEFT) ?></span>
                <span class="status-badge" style="background:<?= $bg ?>; color:<?= $color ?>;">
                    <?= $label ?>
                </span>
            </div>
            <div class="route">
                📍 <?= h($ride['pickup']) ?>
                → 🏁 <b><?= h($ride['dropoff']) ?></b>
            </div>
            <div class="ride-bottom">
                <span class="ride-meta">
                    <?= h($vname) ?> • <?= h($ride['distance_km']) ?> km •
                    <?= date('d M, h:i A', strtotime($ride['created_at'])) ?>
                </span>
                <span class="ride-fare">₹<?= number_format($ride['fare'], 0) ?></span>
            </div>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

</body>
</html>