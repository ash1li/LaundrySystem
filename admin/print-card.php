<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

$id = intval($_GET['id'] ?? 0);
$user = $conn->query("SELECT * FROM users WHERE id=$id")->fetch_assoc();
if (!$user) { echo "Customer not found."; exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <title>Print Loyalty Card – <?= htmlspecialchars($user['name']) ?></title>
  <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
  <style>
    * { margin:0;padding:0;box-sizing:border-box;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important; }
    body { font-family:'Segoe UI',sans-serif;background:#f0f4f8;display:flex;flex-direction:column;align-items:center;padding:40px 20px;gap:24px; }
    .print-controls { display:flex;gap:12px;align-items:center; }
    .print-controls button { padding:10px 24px;border:none;border-radius:8px;cursor:pointer;font-size:.9rem;font-weight:600; }
    .btn-print { background:#1565c0;color:#fff; }
    .btn-back  { background:#eee;color:#333; }
    .card-wrapper { display:flex;flex-direction:column;align-items:center;gap:8px; }
    .card-label { font-size:.75rem;color:#888;letter-spacing:.5px; }
    .loyalty-card {
      width:340px;height:214px;border-radius:16px;
      background:linear-gradient(135deg,#1565c0 0%,#00838f 100%);
      color:#fff;padding:18px 14px;display:flex;gap:10px;align-items:center;
      box-shadow:0 6px 24px rgba(0,0,0,.25);position:relative;overflow:hidden;
    }
    .loyalty-card::before { content:'';position:absolute;top:-40px;right:-40px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.07); }
    .loyalty-card::after  { content:'';position:absolute;bottom:-50px;left:-30px;width:180px;height:180px;border-radius:50%;background:rgba(255,255,255,.05); }
    .card-qr { flex-shrink:0;background:#fff;border-radius:10px;padding:8px;width:100px;height:100px;display:flex;align-items:center;justify-content:center; }
    .card-info { flex:1;display:flex;flex-direction:column;justify-content:space-between;height:110px;z-index:1; }
    .card-brand { font-size:.95rem;font-weight:900;letter-spacing:.5px; }
    .card-brand span { opacity:.75;font-weight:400;font-size:.65rem;display:block;margin-top:2px; }
    .card-qr-text { font-size:.55rem;letter-spacing:2px;opacity:.8; }
    .card-name { font-size:.85rem;font-weight:700;text-transform:uppercase;letter-spacing:1px; }
    .card-points { font-size:.75rem;color:#ffd54f;font-weight:700; }
    .card-joined { font-size:.6rem;opacity:.65; }
    .card-mascot { flex-shrink:0;width:90px;height:90px;z-index:1; }
    .loyalty-card-back {
      width:340px;height:214px;border-radius:16px;
      background:linear-gradient(135deg,#00838f 0%,#1565c0 100%);
      color:#fff;box-shadow:0 6px 24px rgba(0,0,0,.25);overflow:hidden;display:flex;flex-direction:column;
    }
    .card-back-stripe { background:#111;height:44px;margin-top:28px; }
    .card-back-body { padding:12px 20px;display:flex;flex-direction:column;gap:6px;flex:1; }
    .card-back-row { display:flex;justify-content:space-between;font-size:.72rem; }
    .card-back-row span { opacity:.75; }
    .card-back-row strong { font-weight:700; }
    .card-back-info { font-size:.62rem;opacity:.7;margin-top:auto;line-height:1.6;border-top:1px solid rgba(255,255,255,.2);padding-top:8px; }
    @media print {
      body { background:#fff;padding:10mm;gap:12mm;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;color-adjust:exact!important; }
      .print-controls { display:none; }
      .loyalty-card,.loyalty-card-back { box-shadow:none;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;color-adjust:exact!important; }
      .loyalty-card { background:linear-gradient(135deg,#1565c0 0%,#00838f 100%)!important; }
      .loyalty-card-back { background:linear-gradient(135deg,#00838f 0%,#1565c0 100%)!important; }
      .card-back-stripe { background:#111!important; }
      .card-qr { background:#fff!important; }
    }
  </style></style>
</head>
<body>

<div class="print-controls">
  <button class="btn-back" onclick="window.close()">← Back</button>
  <button class="btn-print" onclick="window.print()">🖨️ Print Card</button>
</div>

<div class="card-wrapper">
  <div class="card-label">FRONT</div>
  <div class="loyalty-card">
    <div class="card-qr" id="qrcode"></div>
    <div class="card-info">
      <div>
        <div class="card-brand">LoyalWash <span>Loyalty Card</span></div>
      </div>
      <div class="card-qr-text"><?= htmlspecialchars($user['qr_code']) ?></div>
      <div>
        <div class="card-name"><?= htmlspecialchars($user['name']) ?></div>
        <div class="card-joined">Member since <?= date('M Y', strtotime($user['created_at'])) ?></div>
        <div style="font-size:0.52rem;color:#ffd54f;margin-top:4px;letter-spacing:0.5px;">🌐 jcklaundry-shop.infinityfreeapp.com</div>
      </div>
    </div>
  </div>
</div>

<div class="card-wrapper">
  <div class="card-label">BACK</div>
  <div class="loyalty-card-back">
    <div class="card-back-stripe"></div>
    <div class="card-back-body">
      <div class="card-back-row">
        <span>Member Name</span>
        <strong><?= htmlspecialchars($user['name']) ?></strong>
      </div>
      <div class="card-back-row">
        <span>Card ID</span>
        <strong><?= htmlspecialchars($user['qr_code']) ?></strong>
      </div>
      <div class="card-back-row">
        <span>Phone</span>
        <strong><?= htmlspecialchars($user['phone'] ?? '—') ?></strong>
      </div>
      <div class="card-back-row">
        <span>Security PIN</span>
        <strong style="letter-spacing:4px;font-size:1rem;color:#ffd54f;"><?= htmlspecialchars($user['pin'] ?? '—') ?></strong>
      </div>
      <div class="card-back-info">
        This card is the property of LoyalWash Laundry Shop. Earn 10 points per order.
        Present this card at the counter or scan QR to login. Lost cards: visit our shop.<br>
        🌐 jcklaundry-shop.infinityfreeapp.com<br>
        © LoyalWash – Daet, Camarines Norte
      </div>
    </div>
  </div>
</div>

<script>
new QRCode(document.getElementById("qrcode"), {
  text: "<?= htmlspecialchars($user['qr_code']) ?>",
  width: 84, height: 84,
  colorDark: "#1565c0", colorLight: "#ffffff"
});
</script>
</body>
</html>
