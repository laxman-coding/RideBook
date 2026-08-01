<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db.php';
require_once '../includes/helpers.php';
require_once '../includes/fare.php';

// The client supplies only *which* trip this is. Everything with a price on
// it is derived here, from the database.
$from    = $_GET['from'] ?? '';
$to      = $_GET['to'] ?? '';
$vehicle = $_GET['vehicle'] ?? '';
$method  = $_GET['method'] ?? '';
$user_id = (int) $_SESSION['user_id'];

// Validates both cities and the vehicle against the DB, then reprices.
$quote = quote_trip($conn, $from, $to, $vehicle);

if (!$quote['ok']) {
    // Tampered or stale link — send the user back to pick a real route.
    header("Location: booking.php");
    exit();
}

$distance = $quote['distance_km'];
$fare     = $quote['fare'];

// Booking database mein save karo
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO bookings
        (user_id, pickup, dropoff, distance_km, vehicle_type, fare, status)
     VALUES (?, ?, ?, ?, ?, ?, 'pending')"
);
mysqli_stmt_bind_param($stmt, "issdsd", $user_id, $from, $to, $distance, $vehicle, $fare);

$booking_id = null;
if (mysqli_stmt_execute($stmt)) {
    $booking_id = mysqli_insert_id($conn);
}
mysqli_stmt_close($stmt);

// Method label
$method_labels = [
    'card'       => '💳 Debit/Credit Card',
    'upi'        => '📱 UPI',
    'netbanking' => '🏦 Net Banking'
];
$method_name = isset($method_labels[$method]) ? $method_labels[$method] : 'Online Payment';

// Vehicle label
$vehicle_labels = [
    'car'       => '🚗 Cab Economy',
    'bike'      => '🏍️ Bike Lite',
    'erickshaw' => '🛺 E Rickshaw'
];
$vehicle_name = isset($vehicle_labels[$vehicle]) ? $vehicle_labels[$vehicle] : $vehicle;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - RideBook</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #eef1f5;
               min-height: 100vh; }

        /* Overlay */
        .overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5);
                   z-index: 999; display: flex; align-items: center;
                   justify-content: center; opacity: 0;
                   animation: fadeIn 0.3s ease 0.2s forwards; }

        @keyframes fadeIn { to { opacity: 1; } }

        /* Popup */
        .popup { background: white; border-radius: 16px;
                 width: min(420px, calc(100vw - 32px)); text-align: center;
                 padding: 0 0 28px; overflow: hidden;
                 transform: scale(0.7);
                 animation: popIn 0.4s cubic-bezier(0.34,1.56,0.64,1) 0.3s forwards; }

        @keyframes popIn { to { transform: scale(1); } }

        /* Green Top Band */
        .popup-top { background: linear-gradient(135deg, #27ae60, #2ecc71);
                     padding: 35px 20px 25px; }

        /* Animated Checkmark */
        .check-circle { width: 80px; height: 80px; border-radius: 50%;
                        background: white; margin: 0 auto 12px;
                        display: flex; align-items: center; justify-content: center;
                        box-shadow: 0 4px 20px rgba(0,0,0,0.15); }
        .checkmark { width: 40px; height: 40px; stroke: #27ae60;
                     stroke-width: 3; fill: none;
                     stroke-dasharray: 100;
                     stroke-dashoffset: 100;
                     animation: drawCheck 0.6s ease 0.7s forwards; }

        @keyframes drawCheck { to { stroke-dashoffset: 0; } }

        .popup-top h2 { color: white; font-size: 22px; margin-bottom: 4px; }
        .popup-top p  { color: rgba(255,255,255,0.85); font-size: 13px; }

        /* Booking ID Badge */
        .booking-badge { background: rgba(255,255,255,0.2);
                         border-radius: 20px; display: inline-block;
                         padding: 5px 16px; margin-top: 10px;
                         color: white; font-size: 13px; font-weight: bold; }

        /* Details */
        .popup-body { padding: 22px 24px 0; }

        .detail-row { display: flex; justify-content: space-between;
                      align-items: center; padding: 11px 0;
                      border-bottom: 1px solid #f0f0f0; }
        .detail-row:last-of-type { border-bottom: none; }
        .detail-label { font-size: 13px; color: #999; }
        .detail-value { font-size: 14px; color: #333; font-weight: 500;
                        text-align: right; max-width: 180px; }

        /* Amount Row */
        .amount-row { background: #f0fff5; border-radius: 12px;
                      padding: 14px 18px; margin: 14px 0 18px;
                      display: flex; justify-content: space-between;
                      align-items: center; }
        .amount-row span:first-child { font-size: 14px; color: #27ae60; font-weight: 600; }
        .amount-row span:last-child  { font-size: 24px; font-weight: bold; color: #27ae60; }

        /* Status Badge */
        .status-badge { background: #fff3cd; color: #856404;
                        border-radius: 20px; padding: 5px 14px;
                        font-size: 12px; font-weight: 600;
                        display: inline-block; margin-bottom: 18px; }

        /* Buttons */
        .btn-track { width: 100%; padding: 14px; margin: 0 0 10px;
                     background: #27ae60; color: white; border: none;
                     border-radius: 12px; font-size: 15px;
                     font-weight: bold; cursor: pointer; }
        .btn-track:hover { background: #219a52; }
        .btn-home  { width: 100%; padding: 12px; background: #f5f5f5;
                     color: #555; border: none; border-radius: 12px;
                     font-size: 14px; cursor: pointer; }
        .btn-home:hover { background: #eee; }

        .btn-box { padding: 0 24px; }

        /* Confetti Particles */
        .confetti-wrap { position: fixed; inset: 0; pointer-events: none; z-index: 998; }
        .dot { position: absolute; width: 8px; height: 8px;
               border-radius: 50%; opacity: 0;
               animation: fall 1.2s ease forwards; }

        @keyframes fall {
            0%   { opacity: 1; transform: translateY(-20px) rotate(0deg); }
            100% { opacity: 0; transform: translateY(100vh) rotate(720deg); }
        }
    </style>
</head>
<body>

<!-- Confetti -->
<div class="confetti-wrap" id="confetti"></div>

<!-- Success Popup Overlay -->
<div class="overlay">
    <div class="popup">

        <!-- Green Top -->
        <div class="popup-top">
            <div class="check-circle">
                <svg class="checkmark" viewBox="0 0 52 52">
                    <polyline points="14,27 22,35 38,17"/>
                </svg>
            </div>
            <h2>Booking Confirmed!</h2>
            <p>Your ride has been booked</p>
            <?php if ($booking_id): ?>
                <div class="booking-badge"># <?= str_pad($booking_id, 6, '0', STR_PAD_LEFT) ?></div>
            <?php endif; ?>
        </div>

        <!-- Details -->
        <div class="popup-body">
            <div class="detail-row">
                <span class="detail-label">📍 Pickup</span>
                <span class="detail-value"><?= h($from) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">🏁 Drop</span>
                <span class="detail-value"><?= h($to) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">🚗 Vehicle</span>
                <span class="detail-value"><?= h($vehicle_name) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">📏 Distance</span>
                <span class="detail-value"><?= h($distance) ?> km</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">💳 Payment</span>
                <span class="detail-value"><?= h($method_name) ?></span>
            </div>
        </div>

        <!-- Amount -->
        <div style="padding: 0 24px;">
            <div class="amount-row">
                <span>✅ Amount Paid</span>
                <span>₹<?= number_format($fare, 0) ?></span>
            </div>
            <div class="status-badge">⏳ Driver is assigning...</div>
        </div>

        <!-- Buttons -->
        <div class="btn-box">
            <button class="btn-track" onclick="window.location.href='history.php'">
                📋 Watch My Rides
            </button>
            <button class="btn-home" onclick="window.location.href='dashboard.php'">
                🏠 Go to Homepage
            </button>
        </div>

    </div>
</div>

<script>
// Confetti animation
const colors = ['#27ae60','#2ecc71','#f5a623','#3498db','#e74c3c','#9b59b6'];
const wrap   = document.getElementById('confetti');

for (let i = 0; i < 60; i++) {
    const dot = document.createElement('div');
    dot.classList.add('dot');
    dot.style.left            = Math.random() * 100 + 'vw';
    dot.style.top             = Math.random() * 30 + 'vh';
    dot.style.background      = colors[Math.floor(Math.random() * colors.length)];
    dot.style.animationDelay  = (Math.random() * 0.8) + 's';
    dot.style.animationDuration = (1 + Math.random() * 1) + 's';
    dot.style.width = dot.style.height = (6 + Math.random() * 8) + 'px';
    wrap.appendChild(dot);
}
</script>

</body>
</html>
