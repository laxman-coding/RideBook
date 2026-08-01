<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/helpers.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (empty($email) || empty($pass)) {
        $error = "Enter both email and password";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Email or password is incorrect";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - RideBook</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f0f2f5;
               display: flex; justify-content: center;
               align-items: center; min-height: 100vh; }
        .card { background: white; padding: 35px; border-radius: 12px;
                width: 400px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        h2 { text-align: center; margin-bottom: 25px; color: #333; }
        .form-group { margin-bottom: 16px; }
        label { display: block; margin-bottom: 5px; 
                font-size: 14px; color: #555; }
        input { width: 100%; padding: 10px 14px; border: 1px solid #ddd;
                border-radius: 8px; font-size: 14px; outline: none; }
        input:focus { border-color: #f5a623; }
        button { width: 100%; padding: 12px; background: #f5a623;
                 color: white; border: none; border-radius: 8px;
                 font-size: 16px; cursor: pointer; margin-top: 10px; }
        button:hover { background: #e0951f; }
        .error { background: #ffe5e5; color: #c0392b; padding: 10px;
                 border-radius: 8px; margin-bottom: 15px; font-size: 13px; }
        .link { text-align: center; margin-top: 15px; font-size: 13px; }
        .link a { color: #f5a623; text-decoration: none; }
    </style>
</head>
<body>
<div class="card">
    <h2>🚗 RideBook — Login</h2>

    <?php if ($error): ?>
        <div class="error">⚠️ <?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" 
                   value="<?= h($_POST['email'] ?? '') ?>"
                   placeholder="username or email">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" 
                   placeholder="Enter password">
        </div>
        <button type="submit">Login </button>
    </form>

    <div class="link">
        No account? <a href="register.php">Register here </a>
    </div>
</div>
</body>
</html>