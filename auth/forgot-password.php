<?php
require_once '../config.php';

$error   = '';
$success = '';
$step    = 'verify'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] === 'verify') {
    $email = trim($_POST['email'] ?? '');
    $pin   = trim($_POST['pin'] ?? '');

    if (empty($email) || empty($pin)) {
        $error = 'Please enter your email and PIN.';
    } else {
        $safe_email = $conn->real_escape_string($email);
        $safe_pin   = $conn->real_escape_string($pin);
        $res  = $conn->query("SELECT id, name, pin FROM users WHERE (email='$safe_email' OR phone='$safe_email') AND email NOT LIKE '%@walkin.local' LIMIT 1");
        $user = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;

        if (!$user) {
            $error = 'No account found for that email/phone.';
        } elseif ($user['pin'] !== $pin) {
            $error = '❌ Incorrect PIN. Please try again.';
        } else {
            
            $step = 'reset';
            $_SESSION['reset_user_id'] = $user['id'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step']) && $_POST['step'] === 'reset') {
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $uid      = intval($_SESSION['reset_user_id'] ?? 0);

    if (!$uid) {
        $error = 'Session expired. Please start again.';
        $step = 'verify';
    } elseif (strlen($new_pass) < 6) {
        $error = 'Password must be at least 6 characters.';
        $step = 'reset';
    } elseif ($new_pass !== $confirm) {
        $error = 'Passwords do not match.';
        $step = 'reset';
    } else {
        $hash = password_hash($new_pass, PASSWORD_BCRYPT);
        $conn->query("UPDATE users SET password='" . $conn->real_escape_string($hash) . "' WHERE id=$uid");
        unset($_SESSION['reset_user_id']);
        $success = 'Password reset successfully! You can now login.';
        $step = 'done';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Forgot Password – LoyalWash</title>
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
    .back-link { text-align:center; font-size:0.82rem; }
    .back-link a { color:#1d6fce; text-decoration:none; }
    .pin-note { background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:12px 14px; font-size:0.82rem; color:#334155; margin-bottom:16px; }
    .step-badge { display:inline-flex; align-items:center; gap:6px; background:#dcfce7; color:#16a34a; border-radius:20px; padding:4px 12px; font-size:0.78rem; font-weight:700; margin-bottom:14px; }
  </style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">

    <?php if ($step === 'verify'): ?>
      <h2>🔑 Forgot Password</h2>
      <p class="sub">Enter your email and the 5-digit PIN from your loyalty card.</p>

      <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <div class="pin-note">
        📋 Your PIN is printed on your <strong>loyalty card</strong>. If you don't have your card, visit the shop and the admin can look it up for you.
      </div>

      <form method="POST">
        <input type="hidden" name="step" value="verify"/>
        <div class="form-group">
          <label>Email or Phone Number</label>
          <input type="text" name="email" required placeholder="Enter your email or phone"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
        </div>
        <div class="form-group">
          <label>5-Digit Security PIN</label>
          <input type="password" name="pin" required placeholder="•••••"
                 maxlength="5" inputmode="numeric" pattern="[0-9]{5}"/>
        </div>
        <button type="submit" class="btn-submit">Verify PIN →</button>
      </form>

    <?php elseif ($step === 'reset'): ?>
      <h2>🔒 Set New Password</h2>
      <p class="sub">PIN verified! Enter your new password below.</p>
      <div class="step-badge">✅ Step 2 of 2</div>

      <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

      <form method="POST">
        <input type="hidden" name="step" value="reset"/>
        <div class="form-group">
          <label>New Password</label>
          <input type="password" name="new_password" required placeholder="Min 6 characters"/>
        </div>
        <div class="form-group">
          <label>Confirm New Password</label>
          <input type="password" name="confirm_password" required placeholder="Repeat new password"/>
        </div>
        <button type="submit" class="btn-submit">Reset Password ✓</button>
      </form>

    <?php elseif ($step === 'done'): ?>
      <h2>✅ Password Reset!</h2>
      <div class="alert success"><?= htmlspecialchars($success) ?></div>
      <a href="login.php" class="btn-submit" style="display:block;text-align:center;text-decoration:none;">Go to Login →</a>

    <?php endif; ?>

    <div class="back-link" style="margin-top:16px;">
      <a href="login.php">← Back to Login</a>
      &nbsp;|&nbsp;
      <a href="admin-login.php">Admin Login</a>
    </div>

  </div>
</div>
</body>
</html>
