<?php require_once '../config.php';
if (!isLoggedIn()) redirect('../auth/login.php');

$uid = $_SESSION['user_id'];
$orders = $conn->query("SELECT * FROM orders WHERE user_id=$uid ORDER BY created_at DESC");

$redemptions = $conn->query("SELECT * FROM loyalty_history WHERE user_id=$uid AND points_used>0 ORDER BY created_at DESC");
$redeem_rows = [];
while ($r = $redemptions->fetch_assoc()) $redeem_rows[] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="60"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>My Orders – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-customer.php'; ?>
  <div class="main-content">
    <div class="page-title">📦 My Orders</div>
    <div class="page-subtitle">Track all your laundry orders here.</div>

    <div class="card">
      <?php if ($orders->num_rows === 0): ?>
        <p style="color:#888;font-size:0.85rem;">No orders yet. <a href="inquiry.php">Submit a laundry request →</a></p>
      <?php else: ?>
      <div class="table-wrap">
      <table>
        <thead>
          <tr><th>
        </thead>
        <tbody>
        <?php while($o = $orders->fetch_assoc()): ?>
          <tr>
            <td>#<?= $o['id'] ?></td>
            <td><?= htmlspecialchars($o['service_type']) ?></td>
            <td><?= ucfirst($o['delivery_type']) ?></td>
            <td><span class="badge <?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
            <td><?= $o['points_earned'] > 0 ? '<span class="points-plus">+' . $o['points_earned'] . '</span>' : '—' ?></td>
            <td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
            <td>
              <a href="order-track.php?id=<?= $o['id'] ?>" class="btn sm primary">Track</a>
              <?php if ($o['status'] === 'delivered'): ?>
                <a href="receipt.php?id=<?= $o['id'] ?>" class="btn sm" style="background:#f0fdf4;color:#15803d;border:1px solid #86efac;margin-left:4px;">🧾 Receipt</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
      </div>
      <?php endif; ?>
    </div>

    
    <?php if (!empty($redeem_rows)): ?>
    <div class="card" style="margin-top:20px;">
      <h3 style="margin-bottom:16px;">🧾 Redemption History</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Receipt 
          </thead>
          <tbody>
          <?php foreach($redeem_rows as $r): ?>
            <tr>
              <td style="font-weight:700;color:#64748b;">RD-<?= str_pad($r['id'],6,'0',STR_PAD_LEFT) ?></td>
              <td><?= htmlspecialchars($r['note'] ?? '—') ?></td>
              <td><span class="points-minus">-<?= $r['points_used'] ?> pts</span></td>
              <td style="color:#64748b;white-space:nowrap;"><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
              <td><a href="redemption-receipt.php?id=<?= $r['id'] ?>" style="display:inline-flex;align-items:center;gap:5px;padding:6px 12px;background:#fff0f0;color:#dc2626;border:1px solid #fca5a5;border-radius:8px;font-size:.75rem;font-weight:700;text-decoration:none;">🧾 Receipt</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
