<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/helpers.php';

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $cpass = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($name)) {
        $errors[] = "Name is required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Phone number must be exactly 10 digits.";
    }

    if (strlen($pass) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }

    if ($pass !== $cpass) {
        $errors[] = "Passwords do not match.";
    }

    // Check if email already exists
    if (empty($errors)) {
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $errors[] = "This email is already registered.";
        }

        mysqli_stmt_close($check);
    }

    // Save user
    if (empty($errors)) {
        $hashed = password_hash($pass, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $hashed, $phone);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Account created successfully! You can now log in.";
            // Clear the form so the success page doesn't re-show submitted data
            $_POST = [];
        } else {
            $errors[] = "Something went wrong. Please try again.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - RideBook</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:Arial, sans-serif;
    background:#f0f2f5;
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
}

.card{
    background:white;
    padding:35px;
    border-radius:12px;
    width:420px;
    box-shadow:0 4px 20px rgba(0,0,0,0.1);
}

h2{
    text-align:center;
    margin-bottom:25px;
    color:#333;
}

.form-group{
    margin-bottom:16px;
}

label{
    display:block;
    margin-bottom:5px;
    font-size:14px;
    color:#555;
}

input{
    width:100%;
    padding:10px 14px;
    border:1px solid #ddd;
    border-radius:8px;
    font-size:14px;
    outline:none;
}

input:focus{
    border-color:#f5a623;
}

button{
    width:100%;
    padding:12px;
    background:#f5a623;
    color:white;
    border:none;
    border-radius:8px;
    font-size:16px;
    cursor:pointer;
    margin-top:10px;
}

button:hover{
    background:#e0951f;
}

.error{
    background:#ffe5e5;
    color:#c0392b;
    padding:10px;
    border-radius:8px;
    margin-bottom:15px;
    font-size:13px;
}

.success{
    background:#e5ffe9;
    color:#27ae60;
    padding:10px;
    border-radius:8px;
    margin-bottom:15px;
    font-size:13px;
}

.link{
    text-align:center;
    margin-top:15px;
    font-size:13px;
}

.link a{
    color:#f5a623;
    text-decoration:none;
}

.hint{
    font-size:11px;
    color:#999;
    margin-top:4px;
}
</style>

</head>
<body>

<div class="card">

    <h2>🚗 RideBook — Register</h2>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $e): ?>
                ⚠️ <?= h($e) ?><br>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success">
            ✅ <?= h($success) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Full Name</label>
            <input
                type="text"
                name="name"
                value="<?= h($_POST['name'] ?? '') ?>"
                placeholder="Enter your full name"
            >
        </div>

        <div class="form-group">
            <label>Email Address</label>
            <input
                type="email"
                name="email"
                value="<?= h($_POST['email'] ?? '') ?>"
                placeholder="example@email.com"
            >
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input
                type="text"
                name="phone"
                value="<?= h($_POST['phone'] ?? '') ?>"
                placeholder="Enter 10-digit phone number"
            >
        </div>

        <div class="form-group">
            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Enter password"
            >
            <p class="hint">Minimum 8 characters required</p>
        </div>

        <div class="form-group">
            <label>Confirm Password</label>
            <input
                type="password"
                name="confirm_password"
                placeholder="Confirm password"
            >
        </div>

        <button type="submit">Register</button>

    </form>

    <div class="link">
        Already have an account?
        <a href="login.php">Login</a>
    </div>

</div>

</body>
</html>