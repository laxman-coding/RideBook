<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}
require_once '../includes/db.php';
require_once '../includes/helpers.php';

$message = "";

// Delete user handle karo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    $user_id = intval($_POST['user_id'] ?? 0);

    // Pehle uski bookings delete karo (foreign key issue se bachne ke liye)
    $stmt = mysqli_prepare($conn, "DELETE FROM bookings WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $message = "User delete ho gaya.";
}

// Saare users with their booking count
$users = mysqli_query($conn, 
    "SELECT u.*, 
     (SELECT COUNT(*) FROM bookings WHERE user_id = u.id) as ride_count,
     (SELECT SUM(fare) FROM bookings WHERE user_id = u.id AND status='completed') as total_spent
     FROM users u
     ORDER BY u.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - RideBook Admin</title>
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
        .page-header h3 { font-size: 18px; color: #333; margin-bottom: 20px; }

        .success-msg { background: #d4f8e8; color: #1e7e4f; padding: 12px 18px;
                       border-radius: 10px; margin-bottom: 18px; font-size: 14px; }

        .table-box { background: white; border-radius: 14px; padding: 10px;
                     box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 700px; }
        th { text-align: left; padding: 12px 16px; font-size: 12px;
             color: #999; border-bottom: 2px solid #f0f0f0; text-transform: uppercase; }
        td { padding: 14px 16px; font-size: 14px; color: #333; border-bottom: 1px solid #f5f5f5; }

        .user-name { font-weight: 600; color: #1a1a2e; }
        .ride-badge { background: #f0f2f5; padding: 4px 12px; border-radius: 20px;
                      font-size: 12px; color: #555; }
        .spent-val { font-weight: bold; color: #27ae60; }

        .delete-btn { background: #ffe5e5; color: #c0392b; border: none;
                      padding: 7px 14px; border-radius: 8px; font-size: 12px;
                      cursor: pointer; font-weight: 500; }
        .delete-btn:hover { background: #ffd0d0; }

        .empty-row { text-align: center; padding: 40px; color: #999; }
    </style>
</head>
<body>

<div class="navbar">
    <h2>🔐 RideBook Admin</h2>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="bookings.php">Bookings</a>
        <a href="users.php" class="active">Users</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">

    <div class="page-header">
        <h3>All Users</h3>
    </div>

    <?php if ($message): ?>
        <div class="success-msg">✅ <?= h($message) ?></div>
    <?php endif; ?>

    <div class="table-box">
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Total Rides</th>
                <th>Total Spent</th>
                <th>Joined</th>
                <th>Action</th>
            </tr>
            <?php if (mysqli_num_rows($users) == 0): ?>
                <tr><td colspan="7" class="empty-row">Koi user nahi mila.</td></tr>
            <?php else: ?>
                <?php while ($u = mysqli_fetch_assoc($users)): ?>
                <tr>
                    <td class="user-name"><?= h($u['name']) ?></td>
                    <td><?= h($u['email']) ?></td>
                    <td><?= h($u['phone']) ?></td>
                    <td><span class="ride-badge"><?= (int) $u['ride_count'] ?> rides</span></td>
                    <td class="spent-val">₹<?= number_format($u['total_spent'] ? $u['total_spent'] : 0, 0) ?></td>
                    <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Pakka delete karna hai? Iski saari bookings bhi delete ho jayengi.')">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" name="delete_user" class="delete-btn">🗑️ Delete</button>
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