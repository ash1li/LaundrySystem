<?php require_once '../config.php';
if (!isLoggedIn()) redirect('../auth/login.php');

$uid  = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();

$today  = $conn->query("SELECT COALESCE(SUM(points_added),0) s FROM loyalty_history WHERE user_id=$uid AND DATE(created_at)=CURDATE()")->fetch_assoc()['s'];
$week   = $conn->query("SELECT COALESCE(SUM(points_added),0) s FROM loyalty_history WHERE user_id=$uid AND YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)")->fetch_assoc()['s'];
$month  = $conn->query("SELECT COALESCE(SUM(points_added),0) s FROM loyalty_history WHERE user_id=$uid AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['s'];
$year   = $conn->query("SELECT COALESCE(SUM(points_added),0) s FROM loyalty_history WHERE user_id=$uid AND YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['s'];

$period = $_GET['period'] ?? 'all';
$where  = '';
if ($period === 'today') $where = "AND DATE(lh.created_at)=CURDATE()";
elseif ($period === 'week')  $where = "AND YEARWEEK(lh.created_at,1)=YEARWEEK(CURDATE(),1)";
elseif ($period === 'month') $where = "AND MONTH(lh.created_at)=MONTH(CURDATE()) AND YEAR(lh.created_at)=YEAR(CURDATE())";
elseif ($period === 'year')  $where = "AND YEAR(lh.created_at)=YEAR(CURDATE())";

$history = $conn->query("SELECT lh.*, o.service_type FROM loyalty_history lh LEFT JOIN orders o ON lh.order_id=o.id WHERE lh.user_id=$uid $where ORDER BY lh.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="60"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Loyalty Account – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-customer.php'; ?>
  <div class="main-content">
    <div class="page-title">🏅 Loyalty Account</div>
    <div class="page-subtitle">Track your points, history, and rewards.</div>

    
    <div class="loyalty-card-ui">
      <div>
        <div style="font-size:0.85rem;opacity:.8;margin-bottom:4px;">Total Points Balance</div>
        <div class="lc-pts"><?= $user['loyalty_points'] ?> <span style="font-size:1.2rem;">pts</span></div>
        <div class="lc-lbl">
          <?= floor($user['loyalty_points'] / 50) ?> promos available to redeem
          &nbsp;•&nbsp; 50 pts = 1 promo discount
        </div>
      </div>
      <div class="lc-icon">🏅</div>
    </div>

    
    <div class="card" style="max-width:600px;margin-bottom:16px;">
      <h3>How to Earn &amp; Redeem</h3>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px;font-size:0.82rem;color:#555;">
        <div>🫧 <strong>+10 pts</strong> per laundry order</div>
        <div>🎁 <strong>50 pts</strong> = free promo discount</div>
        <div>📷 <strong>+5 pts</strong> QR code scan bonus</div>
        <div>🔔 Points added automatically</div>
      </div>
    </div>

    
    <div style="background:#fff8e1;border:2px solid #ffd54f;border-radius:10px;padding:14px 16px;margin-bottom:20px;max-width:600px;">
      <div style="display:flex;align-items:center;gap:8px;font-weight:700;color:#5d4037;margin-bottom:4px;">
        <span>⚠️</span> Digital Point Receipt
      </div>
      <p style="font-size:0.78rem;color:#6d4c41;">You receive a digital receipt & points are added to your physical card automatically after every completed order.</p>
      <div style="display:flex;gap:10px;margin-top:10px;">
        <div style="background:#fff;border:1px solid #ffe082;border-radius:6px;padding:6px 14px;font-size:1.2rem;">🧾</div>
        <div style="background:#fff;border:1px solid #ffe082;border-radius:6px;padding:6px 14px;font-size:1.2rem;">💳</div>
      </div>
    </div>

    
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;">
      <div style="background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:16px 14px;box-shadow:0 1px 4px rgba(0,0,0,.06);border-top:4px solid #f97316;">
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin-bottom:5px;">📅 Today</div>
        <div style="font-size:1.8rem;font-weight:900;color:#f97316;line-height:1;"><?= number_format($today) ?></div>
        <div style="font-size:0.7rem;color:#94a3b8;margin-top:3px;">pts earned</div>
      </div>
      <div style="background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:16px 14px;box-shadow:0 1px 4px rgba(0,0,0,.06);border-top:4px solid #3b82f6;">
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin-bottom:5px;">📆 This Week</div>
        <div style="font-size:1.8rem;font-weight:900;color:#3b82f6;line-height:1;"><?= number_format($week) ?></div>
        <div style="font-size:0.7rem;color:#94a3b8;margin-top:3px;">pts earned</div>
      </div>
      <div style="background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:16px 14px;box-shadow:0 1px 4px rgba(0,0,0,.06);border-top:4px solid #8b5cf6;">
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin-bottom:5px;">🗓️ This Month</div>
        <div style="font-size:1.8rem;font-weight:900;color:#8b5cf6;line-height:1;"><?= number_format($month) ?></div>
        <div style="font-size:0.7rem;color:#94a3b8;margin-top:3px;">pts earned</div>
      </div>
      <div style="background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:16px 14px;box-shadow:0 1px 4px rgba(0,0,0,.06);border-top:4px solid #16a34a;">
        <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin-bottom:5px;">📊 This Year</div>
        <div style="font-size:1.8rem;font-weight:900;color:#16a34a;line-height:1;"><?= number_format($year) ?></div>
        <div style="font-size:0.7rem;color:#94a3b8;margin-top:3px;">pts earned</div>
      </div>
    </div>

    
    <div class="card" id="history">
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
        <h3>📜 Points History</h3>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
          <?php
          $periods = ['all'=>'All Time','today'=>'Today','week'=>'This Week','month'=>'This Month','year'=>'This Year'];
          foreach($periods as $key => $label):
            $active = $period === $key;
          ?>
          <a href="loyalty.php?period=<?= $key ?>#history" style="
            padding:5px 12px;border-radius:20px;font-size:0.73rem;font-weight:700;
            text-decoration:none;transition:all .15s;
            background:<?= $active ? '#2563eb' : '#f1f5f9' ?>;
            color:<?= $active ? '#fff' : '#64748b' ?>;
            border:1px solid <?= $active ? '#2563eb' : '#e2e8f0' ?>;
          "><?= $label ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <?php
      $rows = [];
      while ($h = $history->fetch_assoc()) $rows[] = $h;
      $grouped = [];
      foreach ($rows as $h) {
          $date = date('Y-m-d', strtotime($h['created_at']));
          $grouped[$date][] = $h;
      }
      ?>

      <?php if (empty($rows)): ?>
        <p style="color:#888;font-size:0.85rem;">No history found for this period. Complete an order to earn points!</p>
      <?php else: ?>
      <div class="table-wrap">
      <?php foreach ($grouped as $date => $items):
        $dayTotal = array_sum(array_column($items, 'points_added'));
        if ($date === date('Y-m-d'))                       $dayLabel = '📅 Today — ' . date('F d, Y', strtotime($date));
        elseif ($date === date('Y-m-d', strtotime('-1 day'))) $dayLabel = '⬅️ Yesterday — ' . date('F d, Y', strtotime($date));
        else                                                $dayLabel = '🗓️ ' . date('F d, Y', strtotime($date));
      ?>
        <div style="display:flex;align-items:center;justify-content:space-between;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:9px 14px;margin-bottom:4px;margin-top:12px;">
          <span style="font-weight:700;font-size:0.83rem;color:#334155;"><?= $dayLabel ?></span>
          <?php if ($dayTotal > 0): ?>
            <span style="font-size:0.78rem;font-weight:800;color:#16a34a;background:#f0fdf4;padding:3px 10px;border-radius:20px;border:1px solid #bbf7d0;">+<?= number_format($dayTotal) ?> pts</span>
          <?php endif; ?>
        </div>
        <table style="margin-bottom:4px;">
          <thead>
            <tr><th>Time</th><th>Note</th><th>Order</th><th>Used</th><th>Earned</th></tr>
          </thead>
          <tbody>
          <?php foreach ($items as $h): ?>
            <tr>
              <td style="color:#64748b;"><?= date('g:i A', strtotime($h['created_at'])) ?></td>
              <td><?= htmlspecialchars($h['note'] ?? '—') ?></td>
              <td><?= $h['order_id'] ? '#'.$h['order_id'].' '.htmlspecialchars($h['service_type'] ?? '') : '—' ?></td>
              <td><?= $h['points_used'] > 0 ? '<span class="points-minus">-'.$h['points_used'].'</span>' : '—' ?></td>
              <td><?= $h['points_added'] > 0 ? '<span class="points-plus">+'.$h['points_added'].'</span>' : '—' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

  </div>
</div>
</body>
</html>
