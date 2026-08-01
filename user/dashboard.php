<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$name = $_SESSION['user_name'];
$first_name = explode(' ', $name)[0];

$quick_rides = [
    ['title' => 'Global Group to Golden Temple', 'pickup' => 'Global Group of Institutes', 'drop' => 'Golden Temple', 'meta' => 'Popular student route'],
    ['title' => 'Global Group to Railway Station', 'pickup' => 'Global Group of Institutes', 'drop' => 'Railway Station', 'meta' => 'For train pickup and drop'],
    ['title' => 'Chheharta to Bus Stand', 'pickup' => 'Chheharta', 'drop' => 'Bus Stand', 'meta' => 'Near Global Group area'],
    ['title' => 'GNDU to Airport', 'pickup' => 'Guru Nanak Dev University', 'drop' => 'Airport', 'meta' => 'Campus to Raja Sansi'],
    ['title' => 'Amritsar to Wagah Border', 'pickup' => 'Amritsar', 'drop' => 'Wagah Border', 'meta' => 'Tour and travel ride'],
    ['title' => 'Ranjit Avenue to Mall', 'pickup' => 'Ranjit Avenue', 'drop' => 'Mall of Amritsar', 'meta' => 'City shopping route'],
];

$popular_places = [
    [
        'name' => 'Global Group Of Institute',
        'pickup' => 'Amritsar',
        'drop' => 'Global Group of Institutes',
        'image' => 'images/global.jpg'
    ],
    [
        'name' => 'Golden Temple',
        'pickup' => 'Global Group of Institutes',
        'drop' => 'Golden Temple',
        'image' => 'images/golden_temple.jpg'
    ],
    [
        'name' => 'Railway Station',
        'pickup' => 'Global Group of Institutes',
        'drop' => 'Railway Station',
        'image' => 'images/railway_station.jpg'
    ],
    [
        'name' => 'Wagah Border',
        'pickup' => 'Amritsar',
        'drop' => 'Wagah Border',
        'image' => 'images/wagah_border.jpg'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RideBook - Home</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #eef1f5;
            color: #222;
            min-height: 100vh;
        }
        .app-shell {
            width: min(1180px, calc(100% - 32px));
            margin: 0 auto;
            padding: 24px 0 96px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            background: #fff;
            border: 1px solid #e7e9ee;
            border-radius: 8px;
            padding: 20px 22px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }
        .header h2 { font-size: 24px; color: #222; }
        .header span { display: block; font-size: 14px; color: #6b7280; margin-top: 4px; }
        .profile-icon {
            width: 44px;
            height: 44px;
            background: #f5a623;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 17px;
            flex-shrink: 0;
        }
        .search-bar {
            margin: 20px 0 0;
            display: flex;
            align-items: center;
            background: #fff;
            border: 1px solid #e7e9ee;
            border-radius: 8px;
            padding: 16px 18px;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        }
        .search-bar span { color: #6b7280; font-size: 16px; margin-left: 10px; }
        .search-icon { font-size: 18px; color: #888; }
        .content-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(300px, 0.85fr);
            gap: 22px;
            margin-top: 22px;
            align-items: start;
        }
        .panel {
            background: #fff;
            border: 1px solid #e7e9ee;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }
        .section-title,
        .popular-title,
        .explore-title {
            padding: 18px 20px 12px;
            font-size: 16px;
            color: #222;
            font-weight: bold;
        }
        .quick-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 0 20px 20px;
        }
        .recent-item {
            display: flex;
            align-items: center;
            padding: 14px;
            border: 1px solid #edf0f5;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            min-height: 86px;
        }
        .recent-item:hover { border-color: #f5a623; background: #fffaf3; }
        .recent-icon {
            width: 38px;
            height: 38px;
            background: #f0f2f5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-right: 12px;
            flex-shrink: 0;
        }
        .recent-text h4 { font-size: 14px; color: #222; font-weight: 700; line-height: 1.25; }
        .recent-text p { font-size: 12px; color: #7b8494; margin-top: 4px; }
        .popular-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 0 20px 20px;
        }
        .popular-card {
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #eee;
            cursor: pointer;
            background: #fff;
            color: inherit;
            text-decoration: none;
            display: block;
        }
        .popular-card-top {
            padding: 11px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
        }
        .popular-card-top span { font-size: 14px; font-weight: 700; color: #222; }
        .arrow-btn {
            width: 28px;
            height: 28px;
            background: #f5a623;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }
        .popular-card img {
            width: 100%;
            height: 132px;
            object-fit: cover;
            display: block;
            background: #f0f2f5;
        }
        .explore-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 0 20px 20px;
        }
        .explore-item {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            background: #f9fafb;
            border: 1px solid #edf0f5;
            border-radius: 8px;
            padding: 14px 12px;
            text-decoration: none;
        }
        .explore-item:hover { background: #fff3e0; border-color: #f5a623; }
        .explore-item .emoji { font-size: 25px; flex-shrink: 0; }
        .explore-item span:last-child { font-size: 13px; color: #333; font-weight: 700; }
        .bottom-nav {
            position: fixed;
            bottom: 16px;
            left: 50%;
            transform: translateX(-50%);
            width: min(720px, calc(100% - 32px));
            background: white;
            border: 1px solid #e7e9ee;
            border-radius: 8px;
            display: flex;
            justify-content: space-around;
            padding: 10px 0;
            z-index: 100;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14);
        }
        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
            text-decoration: none;
            min-width: 82px;
        }
        .nav-item .nav-icon { font-size: 21px; }
        .nav-item span { font-size: 11px; color: #777; margin-top: 3px; }
        .nav-item.active span { color: #f5a623; font-weight: 700; }
        @media (max-width: 900px) {
            .content-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .app-shell { width: 100%; padding: 0 0 86px; }
            .header { border-radius: 0; border-left: none; border-right: none; box-shadow: none; }
            .search-bar { margin: 14px; }
            .content-grid { margin: 14px; }
            .quick-grid,
            .popular-grid,
            .explore-grid { grid-template-columns: 1fr; }
            .bottom-nav { bottom: 0; width: 100%; border-radius: 0; border-left: none; border-right: none; }
            .nav-item { min-width: auto; }
        }
    </style>
</head>
<body>
<main class="app-shell">
    <div class="header">
        <div>
            <h2>Hello, <?= htmlspecialchars($first_name) ?>!</h2>
            <span>Book rides across Amritsar, including Global Group of Institutes.</span>
        </div>
        <div class="profile-icon">
            <?= strtoupper(substr($first_name, 0, 1)) ?>
        </div>
    </div>

    <a href="booking.php" class="search-bar">
        <span class="search-icon">&#128269;</span>
        <span>Choose pickup and drop location</span>
    </a>

    <div class="content-grid">
        <section class="panel">
            <div class="section-title">Quick Amritsar Rides</div>
            <div class="quick-grid">
                <?php foreach ($quick_rides as $ride): ?>
                    <a href="booking.php?pickup=<?= urlencode($ride['pickup']) ?>&drop=<?= urlencode($ride['drop']) ?>" class="recent-item">
                        <div class="recent-icon">&#128205;</div>
                        <div class="recent-text">
                            <h4><?= htmlspecialchars($ride['title']) ?></h4>
                            <p><?= htmlspecialchars($ride['meta']) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel">
            <div class="explore-title">Explore Vehicle Types</div>
            <div class="explore-grid">
                <a href="booking.php?type=erickshaw&pickup=Global+Group+of+Institutes" class="explore-item">
                    <span class="emoji">&#128762;</span>
                    <span>E Rickshaw</span>
                </a>
                <a href="booking.php?type=bike&pickup=Global+Group+of+Institutes" class="explore-item">
                    <span class="emoji">&#127949;</span>
                    <span>Bike Lite</span>
                </a>
                <a href="booking.php?type=car&pickup=Global+Group+of+Institutes" class="explore-item">
                    <span class="emoji">&#128663;</span>
                    <span>Cab Economy</span>
                </a>
                <a href="booking.php?pickup=Chheharta&drop=Global+Group+of+Institutes" class="explore-item">
                    <span class="emoji">&#128205;</span>
                    <span>Near Global Group</span>
                </a>
            </div>
        </section>
    </div>

    <section class="panel" style="margin-top:22px;">
        <div class="popular-title">Popular Places</div>
        <div class="popular-grid">
            <?php foreach ($popular_places as $place): ?>
                <a href="booking.php?pickup=<?= urlencode($place['pickup']) ?>&drop=<?= urlencode($place['drop']) ?>" class="popular-card">
                    <div class="popular-card-top">
                        <span><?= htmlspecialchars($place['name']) ?></span>
                        <div class="arrow-btn">&rsaquo;</div>
                    </div>
                    <img src="<?= htmlspecialchars($place['image']) ?>" alt="<?= htmlspecialchars($place['name']) ?>">
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<div class="bottom-nav">
    <a href="dashboard.php" class="nav-item active">
        <div class="nav-icon">🏠</div>
        <span>Ride</span>
    </a>
    <a href="history.php" class="nav-item">
        <div class="nav-icon">📋</div>
        <span>My Rides</span>
    </a>
    <a href="#" class="nav-item">
        <div class="nav-icon">✈️</div>
        <span>Travel</span>
    </a>
    <a href="logout.php" class="nav-item">
        <div class="nav-icon">🚪</div>
        <span>Logout</span>
    </a>
</div>
</body>
</html>
