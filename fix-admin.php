<?php

$host = 'sql210.infinityfree.com';
$user = 'if0_43224322';
$pass = '09112156ley';
$db   = 'if0_43224322_loyalty_laundry';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die('DB Error: ' . $conn->connect_error);

$conn->query("DELETE FROM admins");
$conn->query("INSERT INTO admins (username, password) VALUES ('admin', 'admin123')");

$res = $conn->query("SELECT id, username, password FROM admins");
$row = $res->fetch_assoc();

echo '<h2>Done!</h2>';
echo '<p>Username: <b>' . $row['username'] . '</b></p>';
echo '<p>Password stored: <b>' . $row['password'] . '</b></p>';
echo '<p>Now go login with: <b>admin</b> / <b>admin123</b></p>';
echo '<br><a href="auth/admin-login.php" style="padding:12px 24px;background:#1d6fce;color:#fff;border-radius:8px;text-decoration:none;font-weight:700;">Go to Admin Login</a>';
echo '<br><br><b style="color:red">DELETE this file from InfinityFree immediately!</b>';
?>
