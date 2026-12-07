<?php require_once '../config.php';
if (!isLoggedIn()) redirect('../auth/login.php');

$uid = $_SESSION['user_id'];
$id  = intval($_GET['id'] ?? 0);

$rec = $conn->query("SELECT lh.*, u.name, u.phone, u.email FROM loyalty_history lh JOIN users u ON lh.user_id=u.id WHERE lh.id=$id AND lh.user_id=$uid AND lh.points_used>0")->fetch_assoc();
if (!$rec) { echo "<p>Receipt not found.</p>"; exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Redemption Receipt – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    @media print { .no-print { display:none !important; } body { background:#fff; } }
    .receipt-wrap {
      max-width: 380px;
      margin: 30px auto;
      background: #fff;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 4px 20px rgba(0,0,0,.12);
    }
    .receipt-header {
      background: linear-gradient(135deg,#1565c0,#0891b2);
      color: #fff;
      padding: 24px 24px 20px;
      text-align: center;
    }
    .receipt-header h2 { font-size:1.2rem;font-weight:900;margin-bottom:4px; }
    .receipt-header p  { font-size:.78rem;opacity:.85; }
    .receipt-body { padding:24px; }
    .receipt-row {
      display: flex;
      justify-content: space-between;
      padding: 10px 0;
      border-bottom: 1px dashed #e2e8f0;
      font-size: .88rem;
    }
    .receipt-row:last-child { border-bottom: none; }
    .receipt-row .label { color:#64748b;font-weight:600; }
    .receipt-row .value { font-weight:700;color:#0f172a;text-align:right; }
    .receipt-total {
      background: #fff0f0;
      border-radius: 10px;
      padding: 14px 16px;
      margin: 16px 0;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .receipt-total .tl { font-size:.8rem;font-weight:700;color:#dc2626; }
    .receipt-total .tv { font-size:1.6rem;font-weight:900;color:#dc2626; }
    .receipt-footer {
      text-align:center;
      padding:16px 24px 24px;
      font-size:.75rem;
      color:#94a3b8;
      border-top:1px dashed #e2e8f0;
    }
    .receipt-no {
      text-align:center;
      font-size:.72rem;
      color:#94a3b8;
      letter-spacing:1px;
      margin-bottom:16px;
    }
  </style>
</head>
<body style="background:#f1f5f9;padding:20px;">

<div class="no-print" style="max-width:380px;margin:0 auto 16px;display:flex;gap:10px;">
  <a href="orders.php" style="padding:10px 18px;background:#e2e8f0;color:#334155;border-radius:8px;font-weight:700;text-decoration:none;font-size:.85rem;">← Back</a>
  <button onclick="window.print()" style="padding:10px 18px;background:#2563eb;color:#fff;border:none;border-radius:8px;font-weight:700;font-size:.85rem;cursor:pointer;">🖨️ Print</button>
</div>

<div class="receipt-wrap">
  <div class="receipt-header">
    <div style="font-size:2rem;margin-bottom:8px;">🧾</div>
    <h2>Redemption Receipt</h2>
    <p>JCK Laundry Shop — Daet, Camarines Norte</p>
    <p>jcklaundry-shop.infinityfreeapp.com</p>
  </div>

  <div class="receipt-body">
    <div class="receipt-no">Receipt # RD-<?= str_pad($rec['id'],6,'0',STR_PAD_LEFT) ?></div>

    <div class="receipt-row">
      <span class="label">Customer</span>
      <span class="value"><?= htmlspecialchars($rec['name']) ?></span>
    </div>
    <div class="receipt-row">
      <span class="label">Redeemed For</span>
      <span class="value"><?= htmlspecialchars($rec['note'] ?? '—') ?></span>
    </div>
    <div class="receipt-row">
      <span class="label">Date & Time</span>
      <span class="value"><?= date('M d, Y g:i A', strtotime($rec['created_at'])) ?></span>
    </div>

    <div class="receipt-total">
      <span class="tl">Points Used</span>
      <span class="tv">-<?= $rec['points_used'] ?> pts</span>
    </div>
  </div>

  <div class="receipt-footer">
    Thank you for your loyalty!<br>
    Present this receipt at the shop if needed.
  </div>
</div>
</body>
</html>
