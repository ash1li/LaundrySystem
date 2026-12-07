<?php
require_once '../config.php';

$error   = '';
$success = '';
$SECRET_PIN = '12345'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pin      = trim($_POST['pin'] ?? '');
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($pin) || empty($new_pass) || empty($confirm)) {
        $error = 'All fields are required.';
    } elseif ($pin !== $SECRET_PIN) {
        $error = '❌ Incorrect PIN. Please try again.';
    } elseif (strlen($new_pass) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new_pass !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $safe  = $conn->real_escape_string($username);
        $res   = $conn->query("SELECT id FROM admins WHERE username='$safe' LIMIT 1");
        $admin = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;

        if (!$admin) {
            $error = 'Admin username not found.';
        } else {
            $hash = password_hash($new_pass, PASSWORD_BCRYPT);
            $id   = (int)$admin['id'];
            $conn->query("UPDATE admins SET password='" . $conn->real_escape_string($hash) . "' WHERE id=$id");
            $success = 'Admin password updated successfully!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Admin Reset Password – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    body { background: #f1f5f9; }
    .auth-wrap { display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px; }
    .auth-card { background:#fff; border-radius:20px; padding:32px 28px; width:100%; max-width:420px; box-shadow:0 4px 24px rgba(0,0,0,.10); }
    .auth-card h2 { font-size:1.4rem; font-weight:900; color:#0f172a; margin-bottom:6px; }
    .auth-card .sub { font-size:0.85rem; color:#64748b; margin-bottom:20px; }
    .form-group { margin-bottom:14px; }
    .form-group label { display:block; font-size:0.82rem; font-weight:700; color:#334155; margin-bottom:6px; }
    .form-group input { width:100%; padding:11px 14px; border:1.5px solid #e2e8f0; border-radius:10px; font-size:0.9rem; outline:none; }
    .form-group input:focus { border-color:#2563eb; }
    .btn-submit { width:100%; padding:13px; background:#2563eb; color:#fff; border:none; border-radius:12px; font-size:1rem; font-weight:700; cursor:pointer; }
    .btn-submit:hover { background:#1d4ed8; }
    .alert { padding:10px 14px; border-radius:8px; font-size:0.85rem; margin-bottom:14px; }
    .alert.error   { background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; }
    .alert.success { background:#dcfce7; color:#16a34a; border:1px solid #86efac; }
    .back-link { text-align:center; font-size:0.82rem; margin-top:14px; }
    .back-link a { color:#1d6fce; text-decoration:none; }
    .pin-note { background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px 14px; font-size:0.82rem; color:#334155; margin-bottom:16px; }
  </style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <h2>🛠️ Admin Reset Password</h2>
    <p class="sub">Enter your admin username and the master security PIN.</p>

    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert success"><?= htmlspecialchars($success) ?></div>
      <a href="admin-login.php" class="btn-submit" style="display:block;text-align:center;text-decoration:none;">
        Go to Admin Login →
      </a>
    <?php else: ?>
      <div class="pin-note">
        🔒 This form requires the <strong>master admin PIN</strong> to authorize the reset. Contact the system owner if you don't have it.
      </div>
      <form method="POST">
        <div class="form-group">
          <label>Admin Username</label>
          <input type="text" name="username" required placeholder="admin"
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"/>
        </div>
        <div class="form-group">
          <label>Master PIN</label>
          <input type="password" name="pin" required placeholder="Enter PIN"
                 maxlength="10" inputmode="numeric"/>
        </div>
        <div class="form-group">
          <label>New Password</label>
          <input type="password" name="new_password" required placeholder="Min 6 characters"/>
        </div>
        <div class="form-group">
          <label>Confirm New Password</label>
          <input type="password" name="confirm_password" required placeholder="Repeat new password"/>
        </div>
        <button type="submit" class="btn-submit">Reset Admin Password</button>
      </form>
    <?php endif; ?>

    <div class="back-link">
      <a href="admin-login.php">← Back to Admin Login</a>
    </div>
  </div>
</div>
</body>
</html>
