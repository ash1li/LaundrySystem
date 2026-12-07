<?php require_once '../config.php';
if (!isLoggedIn()) redirect('../auth/login.php');
$uid  = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
$stamp_count    = intval($user['stamp_count'] ?? 0);
$stamp_redeemed = intval($user['stamp_redeemed'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="60"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>My QR Card – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-customer.php'; ?>
  <div class="main-content">
    <div class="page-title">📷 My QR Loyalty Card</div>
    <div class="page-subtitle">Present or scan this QR code at the shop to earn &amp; redeem points.</div>

    <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start;">
      
      <div style="background:linear-gradient(135deg,#1565c0,#00838f);border-radius:16px;padding:28px 24px;color:#fff;width:280px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,.2);">
        <div style="font-size:1rem;font-weight:800;margin-bottom:4px;">🫧 LoyalWash</div>
        <div style="font-size:0.7rem;opacity:.8;margin-bottom:16px;">Loyalty Card</div>
        <div style="background:#fff;border-radius:10px;padding:12px;display:inline-block;" id="qrcode"></div>
        <div style="margin-top:14px;font-size:0.75rem;opacity:.85;letter-spacing:1px;"><?= htmlspecialchars($user['qr_code']) ?></div>
        <div style="margin-top:10px;font-size:0.9rem;font-weight:700;"><?= htmlspecialchars($user['name']) ?></div>
        <div style="margin-top:6px;font-size:1.2rem;font-weight:900;color:#ffd54f;"><?= $user['loyalty_points'] ?> pts</div>
      </div>

      
      <div style="flex:1;min-width:220px;">
        <div class="card">
          <h3>How to Use Your QR Card</h3>
          <div style="display:flex;flex-direction:column;gap:10px;margin-top:10px;font-size:0.83rem;color:#555;">
            <div>1️⃣ Show this QR code at the laundry shop counter.</div>
            <div>2️⃣ Or scan it on our <a href="../auth/qr-login.php">QR Login page</a> to access your account.</div>
            <div>3️⃣ Points are <strong>automatically added</strong> after each order.</div>
            <div>4️⃣ A <strong>digital receipt</strong> is sent after every completed order.</div>
          </div>
        </div>
        <div class="card" style="margin-top:0;">
          <h3>🔐 Your Security PIN</h3>
          <div style="margin-top:10px;">
            <div style="background:linear-gradient(135deg,#eff6ff,#f0fdf4);border:2px solid #bfdbfe;border-radius:14px;padding:18px 20px;text-align:center;">
              <div style="font-size:0.72rem;color:#64748b;font-weight:600;letter-spacing:1px;text-transform:uppercase;margin-bottom:8px;">Security PIN</div>
              <div style="font-size:2.2rem;font-weight:900;letter-spacing:10px;color:#1d6fce;">
                <?= htmlspecialchars($user['pin'] ?? '—') ?>
              </div>
              <div style="font-size:0.72rem;color:#94a3b8;margin-top:8px;line-height:1.5;">
                Use this PIN to reset your password.<br>Keep it safe and don't share it.
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    
    <div class="card" style="margin-top:20px;">
      <h3 style="margin-bottom:4px;">🎟️ Free Wash Stamp Card</h3>
      <p style="font-size:0.82rem;color:#64748b;margin-bottom:18px;">Complete 10 washes to earn a <strong>FREE wash</strong>. One-time reward.</p>

      <?php if ($stamp_redeemed): ?>
        <div style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:2px solid #86efac;border-radius:14px;padding:20px;text-align:center;">
          <div style="font-size:2.5rem;margin-bottom:8px;">✅</div>
          <div style="font-weight:800;color:#16a34a;font-size:1rem;">Free Wash Redeemed!</div>
          <div style="font-size:0.78rem;color:#64748b;margin-top:6px;">You have already used your free wash reward. Thank you for being a loyal customer!</div>
        </div>
      <?php else: ?>
        
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
          <?php for ($i = 1; $i <= 10; $i++): ?>
            <div style="
              width:52px;height:52px;border-radius:50%;
              display:flex;align-items:center;justify-content:center;
              font-size:1.4rem;
              <?= $i <= $stamp_count
                ? 'background:linear-gradient(135deg,#1d6fce,#0891b2);box-shadow:0 3px 10px rgba(29,111,206,.35);'
                : 'background:#f1f5f9;border:2px dashed #cbd5e1;' ?>
            ">
              <?= $i <= $stamp_count ? '🫧' : '<span style="color:#cbd5e1;font-size:1rem;">'.$i.'</span>' ?>
            </div>
          <?php endfor; ?>
        </div>

        
        <div style="background:#e2e8f0;border-radius:20px;height:10px;margin-bottom:10px;overflow:hidden;">
          <div style="height:100%;width:<?= ($stamp_count/10)*100 ?>%;background:linear-gradient(90deg,#1d6fce,#0891b2);border-radius:20px;transition:width .4s;"></div>
        </div>
        <div style="font-size:0.8rem;color:#64748b;font-weight:600;">
          <?= $stamp_count ?> / 10 stamps collected
          <?php if ($stamp_count >= 10): ?>
            &nbsp;— <span style="color:#16a34a;font-weight:800;">Ready to redeem! Show this to the admin.</span>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
new QRCode(document.getElementById("qrcode"), {
  text: "<?= htmlspecialchars($user['qr_code']) ?>",
  width: 180, height: 180,
  colorDark: "#1565c0", colorLight: "#ffffff"
});
</script>
</body>
</html>
