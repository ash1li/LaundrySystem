<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

$id  = intval($_GET['id'] ?? 0);
$rec = $conn->query("SELECT lh.*, u.name, u.phone, u.email FROM loyalty_history lh JOIN users u ON lh.user_id=u.id WHERE lh.id=$id AND lh.points_used>0")->fetch_assoc();
if (!$rec) { echo "<p>Receipt not found.</p>"; exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <title>Redemption Receipt #RD-<?= str_pad($rec['id'],6,'0',STR_PAD_LEFT) ?></title>
  <style>
    * { margin:0;padding:0;box-sizing:border-box;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important; }
    body { font-family:'Segoe UI',sans-serif;background:#f1f5f9;display:flex;flex-direction:column;align-items:center;padding:30px 20px;gap:20px; }
    .controls { display:flex;gap:10px; }
    .controls button { padding:10px 22px;border:none;border-radius:8px;cursor:pointer;font-size:.9rem;font-weight:600; }
    .btn-print { background:#2563eb;color:#fff; }
    .btn-back  { background:#e2e8f0;color:#334155; }
    .receipt {
      width:320px;background:#fff;border-radius:16px;overflow:hidden;
      box-shadow:0 4px 20px rgba(0,0,0,.12);
    }
    .rh { background:linear-gradient(135deg,#7c3aed,#2563eb);color:#fff;padding:24px 24px 20px;text-align:center; }
    .rh h2 { font-size:1.1rem;font-weight:900;margin-bottom:4px; }
    .rh p  { font-size:.72rem;opacity:.85; }
    .rb { padding:20px; }
    .rrow { display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px dashed #e2e8f0; }
    .rrow:last-child { border:none; }
    .rl { color:#64748b; }
    .rv { font-weight:700;color:#0f172a; }
    .rtotal { background:#f1f5f9;border-radius:10px;padding:14px 16px;margin:16px 0;display:flex;justify-content:space-between;align-items:center; }
    .rtl { font-size:.78rem;font-weight:700;color:#64748b; }
    .rtv { font-size:1.5rem;font-weight:900;color:#7c3aed; }
    .rf { text-align:center;padding:14px 20px;font-size:.7rem;color:#64748b;border-top:1px dashed #e2e8f0; }
    .rno { text-align:center;font-size:.68rem;color:#94a3b8;letter-spacing:1px;margin-bottom:14px; }
    @media print { body{background:#fff;padding:0;} .controls{display:none;} }
  </style>
</head>
<body>
<div class="controls">
  <button class="btn-back" onclick="window.close()">← Back</button>
  <button class="btn-print" onclick="window.print()">🖨️ Print Receipt</button>
</div>

<div class="receipt">
  <div class="rh">
    <div style="font-size:1.8rem;margin-bottom:6px;">🧾</div>
    <h2>Redemption Receipt</h2>
    <p>JCK Laundry Shop — Daet, Camarines Norte</p>
    <p>jcklaundry-shop.infinityfreeapp.com</p>
  </div>
  <div class="rb">
    <div class="rno">Receipt # RD-<?= str_pad($rec['id'],6,'0',STR_PAD_LEFT) ?></div>
    <div class="rrow"><span class="rl">Customer</span><span class="rv"><?= htmlspecialchars($rec['name']) ?></span></div>
    <div class="rrow"><span class="rl">Phone</span><span class="rv"><?= htmlspecialchars($rec['phone'] ?? '—') ?></span></div>
    <div class="rrow"><span class="rl">Redeemed For</span><span class="rv"><?= htmlspecialchars($rec['note'] ?? '—') ?></span></div>
    <div class="rrow"><span class="rl">Date & Time</span><span class="rv"><?= date('M d, Y g:i A', strtotime($rec['created_at'])) ?></span></div>
    <div class="rtotal">
      <span class="rtl">Points Used</span>
      <span class="rtv">-<?= $rec['points_used'] ?> pts</span>
    </div>
  </div>
  <div class="rf">Processed by JCK Laundry Shop Admin<br>Thank you for your loyalty!</div>
</div>
</body>
</html>
