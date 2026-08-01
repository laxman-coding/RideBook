<?php
require_once __DIR__ . '/env.php';

$host = env('DB_HOST', 'localhost');
$user = env('DB_USER', 'root');
$pass = env('DB_PASS', '');
$db   = env('DB_NAME', 'ride_booking');

$conn = mysqli_connect($host, $user, $pass, $db);

if(!$conn){
    die("connection failed: ".mysqli_connect_error());

}
?>