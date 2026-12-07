<?php
require_once '../config.php';
if (!isAdmin()) { echo '<p>Unauthorized</p>'; exit; }

$uid = intval($_GET['uid'] ?? 0);
if (!$uid) { echo '<p>Invalid user.</p>'; exit; }

$user = $conn->query("SELECT name, loyalty_points, qr_code, email, phone, created_at FROM users WHERE id=$uid")->fetch_assoc();
if (!$user) { echo '<p>User not found.</p>'; exit; }

$history = $conn->query("
  SELECT lh.*, o.service_type
  FROM loyalty_history lh
  LEFT JOIN orders o ON lh.order_id = o.id
  WHERE lh.user_id = $uid
  ORDER BY lh.created_at DESC
  LIMIT 30
");

$total_added  = $conn->query("SELECT SUM(points_added) s FROM loyalty_history WHERE user_id=$uid")->fetch_assoc()['s'] ?? 0;
$total_used   = $conn->query("SELECT SUM(points_used)  s FROM loyalty_history WHERE user_id=$uid")->fetch_assoc()['s'] ?? 0;
$total_orders = $conn->query("SELECT COUNT(*) c FROM orders WHERE user_id=$uid")->fetch_assoc()['c'];
?>

<div style="background:var(--blue-light);border-radius:10px;padding:12px 14px;margin-bottom:14px;font-size:0.82rem;">
  <div style="font-weight:700;color:var(--blue);font-size:0.95rem;margin-bottom:4px;">👤 <?= htmlspecialchars($user['name']) ?></div>
  <div style="color:#555;line-height:1.8;">
    📧 <?= htmlspecialchars($user['email']) ?> &nbsp;|&nbsp;
    📞 <?= htmlspecialchars($user['phone'] ?? 'N/A') ?><br>
    🪪 <?= htmlspecialchars($user['qr_code']) ?> &nbsp;|&nbsp;
    🗓️ <?= date('M d, Y', strtotime($user['created_at'])) ?>
  </div>
</div>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
  <div style="flex:1;min-width:90px;background:var(--green-light);border-radius:8px;padding:10px 12px;text-align:center;">
    <div style="font-size:1.3rem;font-weight:800;color:var(--green);"><?= $user['loyalty_points'] ?></div>
    <div style="font-size:0.68rem;color:var(--green);font-weight:600;">Current Pts</div>
  </div>
  <div style="flex:1;min-width:90px;background:#e3f2fd;border-radius:8px;padding:10px 12px;text-align:center;">
    <div style="font-size:1.3rem;font-weight:800;color:var(--blue);"><?= $total_added ?></div>
    <div style="font-size:0.68rem;color:var(--blue);font-weight:600;">Total Earned</div>
  </div>
  <div style="flex:1;min-width:90px;background:#fff3e0;border-radius:8px;padding:10px 12px;text-align:center;">
    <div style="font-size:1.3rem;font-weight:800;color:var(--orange);"><?= $total_used ?></div>
    <div style="font-size:0.68rem;color:var(--orange);font-weight:600;">Total Used</div>
  </div>
  <div style="flex:1;min-width:90px;background:#f3e5f5;border-radius:8px;padding:10px 12px;text-align:center;">
    <div style="font-size:1.3rem;font-weight:800;color:#7b1fa2;"><?= $total_orders ?></div>
    <div style="font-size:0.68rem;color:#7b1fa2;font-weight:600;">Orders</div>
  </div>
</div>

<?php if ($history->num_rows === 0): ?>
  <p style="color:#888;font-size:0.83rem;text-align:center;padding:12px;">No points history yet.</p>
<?php else: ?>
<div style="overflow-x:auto;">
  <table style="width:100%;border-collapse:collapse;font-size:0.78rem;min-width:360px;">
    <thead>
      <tr>
        <th style="background:var(--blue-light);padding:8px 10px;text-align:left;color:var(--blue);font-weight:700;">Date &amp; Time</th>
        <th style="background:var(--blue-light);padding:8px 10px;text-align:left;color:var(--blue);font-weight:700;">Note</th>
        <th style="background:var(--blue-light);padding:8px 10px;text-align:center;color:var(--blue);font-weight:700;">Used</th>
        <th style="background:var(--blue-light);padding:8px 10px;text-align:center;color:var(--blue);font-weight:700;">Added</th>
      </tr>
    </thead>
    <tbody>
    <?php while($h = $history->fetch_assoc()): ?>
      <tr style="border-bottom:1px solid #eceff1;">
        <td style="padding:8px 10px;white-space:nowrap;color:#555;"><?= date('M d, Y g:i A', strtotime($h['created_at'])) ?></td>
        <td style="padding:8px 10px;color:#444;"><?= htmlspecialchars($h['note'] ?? $h['service_type'] ?? '—') ?></td>
        <td style="padding:8px 10px;text-align:center;"><?= $h['points_used']  > 0 ? '<span style="color:var(--orange);font-weight:700;">-'.$h['points_used'].'</span>'  : '—' ?></td>
        <td style="padding:8px 10px;text-align:center;"><?= $h['points_added'] > 0 ? '<span style="color:var(--green);font-weight:700;">+'.$h['points_added'].'</span>' : '—' ?></td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<div style="margin-top:14px;text-align:right;">
  <a href="scanner.php?qr=<?= urlencode($user['qr_code']) ?>" class="btn sm primary">📷 Open Scanner for this Customer</a>
</div>
