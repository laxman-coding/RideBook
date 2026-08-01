<?php
session_start();

require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../includes/helpers.php';

// Admin credentials come from .env (never committed).
// ADMIN_PASSWORD_HASH is a bcrypt hash, verified with password_verify().
$admin_username      = env('ADMIN_USERNAME', 'admin');
$admin_password_hash = env('ADMIN_PASSWORD_HASH', '');

if (isset($_SESSION['admin_logged_in'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if ($admin_password_hash === '') {
        $error = "Admin credentials configured nahi hain. .env file check karein.";
    } elseif ($username === $admin_username && password_verify($password, $admin_password_hash)) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Username ya password galat hai.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - RideBook</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #1a1a2e;
               display: flex; justify-content: center;
               align-items: center; min-height: 100vh; }
        .card { background: white; padding: 35px; border-radius: 14px;
                width: 360px; box-shadow: 0 4px 25px rgba(0,0,0,0.3); }
        .card h2 { text-align: center; margin-bottom: 5px; color: #1a1a2e; }
        .card p { text-align: center; color: #999; font-size: 13px; margin-bottom: 25px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; margin-bottom: 5px; font-size: 13px; color: #555; }
        input { width: 100%; padding: 11px 14px; border: 1px solid #ddd;
                border-radius: 8px; font-size: 14px; outline: none; }
        input:focus { border-color: #1a1a2e; }
        button { width: 100%; padding: 12px; background: #1a1a2e;
                 color: white; border: none; border-radius: 8px;
                 font-size: 15px; cursor: pointer; margin-top: 8px; font-weight: bold; }
        button:hover { background: #0f0f1a; }
        .error { background: #ffe5e5; color: #c0392b; padding: 10px;
                 border-radius: 8px; margin-bottom: 15px; font-size: 13px; text-align: center; }
    </style>
</head>
<body>
<div class="card">
    <h2>🔐 Admin Panel</h2>
    <p>RideBook Management</p>

    <?php if ($error): ?>
        <div class="error">⚠️ <?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Admin username">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Admin password">
        </div>
        <button type="submit">Login</button>
    </form>
</div>
</body>
</html>