<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db.php';
require_once '../includes/helpers.php';

$allowed_statuses = ['pending', 'accepted', 'completed', 'cancelled'];

// Whitelist the filter before it touches SQL or a redirect header
$filter = $_GET['filter'] ?? 'all';
if (!in_array($filter, $allowed_statuses, true)) {
    $filter = 'all';
}

// Status update handle karo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';

    if (in_array($new_status, $allowed_statuses, true)) {
        $stmt = mysqli_prepare($conn, "UPDATE bookings SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_status, $booking_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: bookings.php" . ($filter !== 'all' ? "?filter=" . urlencode($filter) : ""));
    exit();
}

if ($filter === 'all') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT b.*, u.name AS user_name FROM bookings b
         JOIN users u ON b.user_id = u.id
         ORDER BY b.created_at DESC"
    );
} else {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT b.*, u.name AS user_name FROM bookings b
         JOIN users u ON b.user_id = u.id
         WHERE b.status = ?
         ORDER BY b.created_at DESC"
    );
    mysqli_stmt_bind_param($stmt, "s", $filter);
}
mysqli_stmt_execute($stmt);
$bookings = mysqli_stmt_get_result($stmt);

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
    <title>Manage Bookings - RideBook Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f5f7; }

        .navbar { background: #1a1a2e; padding: 16px 30px;
                  display: flex; justify-content: space-between; align-items: center; }
        .navbar h2 { color: white; font-size: 18px; }
        .nav-links a { color: #bbb; text-decoration: none; margin-left: 20px; font-size: 14px; }
        .nav-links a.active { color: #f5a623; font-weight: bold; }
        .nav-links a:hover { color: white; }

        .container { max-width: 1100px; margin: 0 auto; padding: 30px 20px; }

        .page-header { display: flex; justify-content: space-between;
                       align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .page-header h3 { font-size: 18px; color: #333; }

        .filter-tabs { display: flex; gap: 8px; flex-wrap: wrap; }
        .filter-tabs a { text-decoration: none; padding: 7px 16px; border-radius: 20px;
                         font-size: 13px; color: #555; background: white; border: 1px solid #eee; }
        .filter-tabs a.active { background: #1a1a2e; color: white; border-color: #1a1a2e; }

        .table-box { background: white; border-radius: 14px; padding: 10px;
                     box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 750px; }
        th { text-align: left; padding: 12px 16px; font-size: 12px;
             color: #999; border-bottom: 2px solid #f0f0f0; text-transform: uppercase; }
        td { padding: 14px 16px; font-size: 14px; color: #333; border-bottom: 1px solid #f5f5f5; }
        .status-badge { font-size: 11px; font-weight: bold; padding: 4px 10px; border-radius: 20px; }
        .fare-val { font-weight: bold; color: #27ae60; }

        select.status-select { padding: 6px 10px; border-radius: 8px; border: 1px solid #ddd;
                               font-size: 13px; cursor: pointer; outline: none; }

        .empty-row { text-align: center; padding: 40px; color: #999; }
    </style>
</head>
<body>

<div class="navbar">
    <h2>🔐 RideBook Admin</h2>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="bookings.php" class="active">Bookings</a>
        <a href="users.php">Users</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">

    <div class="page-header">
        <h3>All Bookings</h3>
        <div class="filter-tabs">
            <a href="?filter=all" class="<?= $filter=='all'?'active':'' ?>">All</a>
            <a href="?filter=pending" class="<?= $filter=='pending'?'active':'' ?>">Pending</a>
            <a href="?filter=accepted" class="<?= $filter=='accepted'?'active':'' ?>">Accepted</a>
            <a href="?filter=completed" class="<?= $filter=='completed'?'active':'' ?>">Completed</a>
            <a href="?filter=cancelled" class="<?= $filter=='cancelled'?'active':'' ?>">Cancelled</a>
        </div>
    </div>

    <div class="table-box">
        <table>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Route</th>
                <th>Vehicle</th>
                <th>Distance</th>
                <th>Fare</th>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php if (mysqli_num_rows($bookings) == 0): ?>
                <tr><td colspan="9" class="empty-row">Koi booking nahi mili.</td></tr>
            <?php else: ?>
                <?php while ($b = mysqli_fetch_assoc($bookings)): 
                    list($label, $bg, $color) = $status_labels[$b['status']];
                ?>
                <tr>
                    <td>#<?= str_pad($b['id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td><?= h($b['user_name']) ?></td>
                    <td><?= h($b['pickup']) ?> → <?= h($b['dropoff']) ?></td>
                    <td><?= h(ucfirst($b['vehicle_type'])) ?></td>
                    <td><?= h($b['distance_km']) ?> km</td>
                    <td class="fare-val">₹<?= number_format($b['fare'], 0) ?></td>
                    <td><?= date('d M, h:i A', strtotime($b['created_at'])) ?></td>
                    <td>
                        <span class="status-badge" style="background:<?= $bg ?>; color:<?= $color ?>;">
                            <?= $label ?>
                        </span>
                    </td>
                    <td>
                        <form method="POST" onchange="this.submit()">
                            <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                            <select name="new_status" class="status-select">
                                <option value="pending" <?= $b['status']=='pending'?'selected':'' ?>>Pending</option>
                                <option value="accepted" <?= $b['status']=='accepted'?'selected':'' ?>>Accepted</option>
                                <option value="completed" <?= $b['status']=='completed'?'selected':'' ?>>Completed</option>
                                <option value="cancelled" <?= $b['status']=='cancelled'?'selected':'' ?>>Cancelled</option>
                            </select>
                            <input type="hidden" name="update_status" value="1">
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </table>
    </div>

</div>

</body>
</html>