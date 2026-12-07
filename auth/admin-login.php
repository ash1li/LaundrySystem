<?php require_once '../config.php';
if (isAdmin()) redirect('../admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pass     = $_POST['password'] ?? '';

    $safe  = $conn->real_escape_string($username);
    $res   = $conn->query("SELECT id, username, password FROM admins WHERE username='$safe' LIMIT 1");
    $admin = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;

    if (!$admin) {
        $error = 'Invalid admin credentials.';
    } else {
        $stored = $admin['password'];
        $plain_match  = ($pass === $stored);
        $bcrypt_match = (strlen($stored) >= 60 && password_verify($pass, $stored));

        if ($plain_match) {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $conn->query("UPDATE admins SET password='" . $conn->real_escape_string($hash) . "' WHERE id=" . (int)$admin['id']);
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            redirect('../admin/dashboard.php');
        } elseif ($bcrypt_match) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            redirect('../admin/dashboard.php');
        } else {
            $error = 'Invalid admin credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Admin Login – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
</head>
<body class="landing-bg">
<?php include '../includes/nav-guest.php'; ?>
<div class="auth-wrap">
  <div class="auth-card">
    <h2>🛠️ Admin Login</h2>
    <p class="sub">LoyalWash Shop Management</p>
    <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" required placeholder="admin"/>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" required placeholder="••••••••"/>
      </div>
      <button type="submit" class="btn-full">Login as Admin</button>
    </form>
    <div class="auth-footer" style="margin-top:16px;">
      <a href="forgot-password-admin.php">Forgot password?</a>
    </div>
    <div class="admin-login-link">
      <a href="login.php">← Customer Login</a>
    </div>
  </div>
</div>
</body>
</html>
