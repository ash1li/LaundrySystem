<?php require_once '../config.php';
if (isLoggedIn()) redirect('../customer/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qr = trim($_POST['qr_code'] ?? '');
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE qr_code = ? AND email NOT LIKE '%@walkin.local' LIMIT 1");
    $stmt->bind_param('s', $qr);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($uid2, $uname2);
    $user = $stmt->fetch() ? ['id'=>$uid2,'name'=>$uname2] : null;
    $stmt->close();
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        redirect('../customer/dashboard.php');
    } else {
        $error = 'QR code not recognized. Please try again or login manually.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>QR Login – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body>
<?php include '../includes/nav-guest.php'; ?>
<div class="auth-wrap">
  <div class="auth-card" style="max-width:480px;">
    <h2>📷 QR Card Login</h2>
    <p class="sub">Scan your physical loyalty card to login instantly</p>

    <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    
    <div style="background:#e3f2fd;border-radius:10px;padding:14px 12px;margin-bottom:18px;font-size:0.75rem;">
      <strong style="color:#1565c0;display:block;margin-bottom:8px;">Scanner Features:</strong>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
        <div>🔲 Auto-Focus &amp; Target Recognition</div>
        <div>🔆 Optimal Low-Light Performance</div>
        <div>🔗 Secure Deep-Linking</div>
        <div>🔑 One-Tap Data Input</div>
        <div style="grid-column:span 2;">🔒 End-to-End Encryption</div>
      </div>
    </div>

    
    <div id="reader" style="width:100%;border-radius:10px;overflow:hidden;"></div>
    <div id="scan-status" style="text-align:center;margin:10px 0;font-size:0.85rem;color:#00838f;"></div>

    <p style="text-align:center;font-size:0.78rem;color:#888;margin:12px 0;">— or enter manually —</p>

    <form method="POST">
      <div class="form-group">
        <label>QR Code</label>
        <input type="text" name="qr_code" id="qr-input" placeholder="e.g. QR-001-JUAN" required/>
      </div>
      <button type="submit" class="btn-full teal">Login with QR</button>
    </form>

    <div class="auth-footer"><a href="login.php">← Back to Login</a></div>
  </div>
</div>

<script>
const html5QrcodeScanner = new Html5QrcodeScanner("reader", {
  fps: 10, qrbox: { width: 250, height: 250 }
}, false);

html5QrcodeScanner.render((decodedText) => {
  document.getElementById('qr-input').value = decodedText;
  document.getElementById('scan-status').textContent = '✅ QR Scanned: ' + decodedText;
  html5QrcodeScanner.clear();
  
  document.querySelector('form').submit();
}, (err) => {});
</script>
</body>
</html>
