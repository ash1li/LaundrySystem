<?php require_once '../config.php';
if (!isLoggedIn()) redirect('../auth/login.php');

$uid     = $_SESSION['user_id'];
$user    = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
$orders  = $conn->query("SELECT * FROM orders WHERE user_id=$uid ORDER BY created_at DESC LIMIT 5");
$pending = $conn->query("SELECT COUNT(*) c FROM orders WHERE user_id=$uid AND status NOT IN ('delivered')")->fetch_assoc()['c'];
$total   = $conn->query("SELECT COUNT(*) c FROM orders WHERE user_id=$uid")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="60"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Dashboard – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    .dash-stats {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
      margin-bottom: 20px;
    }
    .dash-stat {
      border-radius: 18px;
      padding: 24px 22px 20px;
      position: relative;
      overflow: hidden;
      transition: transform .18s, box-shadow .18s;
      box-shadow: 0 6px 24px rgba(0,0,0,.13);
      color: #fff;
    }
    .dash-stat:hover { transform: translateY(-4px); box-shadow: 0 12px 32px rgba(0,0,0,.18); }
    .dash-stat.gold   { background: linear-gradient(135deg,#f59e0b,#fbbf24); }
    .dash-stat.blue   { background: linear-gradient(135deg,#2563eb,#38bdf8); }
    .dash-stat.teal   { background: linear-gradient(135deg,#0891b2,#22d3ee); }
    .dash-stat::before {
      content: '';
      position: absolute;
      top: -30px; right: -30px;
      width: 110px; height: 110px;
      border-radius: 50%;
      background: rgba(255,255,255,.12);
    }
    .dash-stat::after {
      content: '';
      position: absolute;
      bottom: -40px; right: 20px;
      width: 130px; height: 130px;
      border-radius: 50%;
      background: rgba(255,255,255,.08);
    }
    .dash-stat-icon-wrap {
      position: absolute;
      top: 18px; right: 18px;
      width: 52px; height: 52px;
      background: rgba(255,255,255,.25);
      border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      z-index: 1;
    }
    .dash-stat-icon-wrap img { width: 36px; height: 36px; object-fit: contain; }
    .dash-stat-lbl {
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      color: rgba(255,255,255,.85);
      margin-bottom: 8px;
      position: relative; z-index: 1;
    }
    .dash-stat-num {
      font-size: 2.6rem;
      font-weight: 900;
      line-height: 1;
      color: #fff;
      position: relative; z-index: 1;
    }
    .loyalty-banner {
      border-radius: 18px;
      background: linear-gradient(120deg,#1565c0 0%,#1976d2 40%,#0288d1 70%,#26c6da 100%);
      padding: 28px 28px 28px 32px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      position: relative;
      overflow: hidden;
      box-shadow: 0 6px 24px rgba(21,101,192,.35);
    }
    .loyalty-banner::before {
      content: '';
      position: absolute;
      inset: 0;
      background-image: radial-gradient(circle, rgba(255,255,255,.08) 1px, transparent 1px);
      background-size: 24px 24px;
      pointer-events: none;
    }
    .loyalty-banner::after {
      content: '';
      position: absolute;
      bottom: 0; left: 0; right: 0; height: 60%;
      background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 80'%3E%3Cpath d='M0 40 Q100 10 200 40 Q300 70 400 40 Q500 10 600 40 Q700 70 800 40 L800 80 L0 80Z' fill='rgba(255,255,255,0.05)'/%3E%3C/svg%3E") no-repeat bottom/cover;
      pointer-events: none;
    }
    .lb-left { position: relative; z-index: 1; }
    .lb-label { font-size: 0.8rem; color: rgba(255,255,255,.8); font-weight: 600; margin-bottom: 6px; }
    .lb-pts { font-size: 3.2rem; font-weight: 900; color: #fff; line-height: 1; letter-spacing: -1px; text-shadow: 0 2px 12px rgba(0,0,0,.2); }
    .lb-pts span { font-size: 1.4rem; font-weight: 600; opacity: .85; }
    .lb-sub { font-size: 0.78rem; color: rgba(255,255,255,.7); margin-top: 8px; }
    .lb-sub b { color: #fff; }
    .lb-medal { flex-shrink: 0; font-size: 5.5rem; position: relative; z-index: 1; filter: drop-shadow(0 4px 12px rgba(0,0,0,.3)); animation: medalFloat 3s ease-in-out infinite; }
    @keyframes medalFloat { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
    .recent-card {
      background: #fff;
      border-radius: 16px;
      border: 1px solid #e2e8f0;
      padding: 20px;
      margin-bottom: 20px;
      box-shadow: 0 1px 6px rgba(0,0,0,.06);
    }
    .recent-card h3 { font-size: 1rem; font-weight: 800; color: #0f172a; margin-bottom: 16px; }
    .quick-actions { display: flex; gap: 12px; flex-wrap: wrap; }
    .quick-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 22px;
      border-radius: 12px;
      font-size: 0.88rem;
      font-weight: 700;
      text-decoration: none;
      background: #1e293b;
      color: #cbd5e1;
      border: 1px solid #334155;
      transition: all .18s;
    }
    .quick-btn:hover { background: #334155; color: #fff; transform: translateY(-1px); opacity: 1; }
    .track-btn {
      padding: 6px 16px;
      background: #f1f5f9;
      color: #334155;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      font-size: 0.78rem;
      font-weight: 700;
      text-decoration: none;
      transition: all .15s;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }
    .track-btn:hover { background: #e2e8f0; opacity: 1; }
    @media (max-width: 600px) { .dash-stats { grid-template-columns: 1fr; } .lb-pts { font-size: 2.4rem; } .lb-medal { font-size: 4rem; } }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-customer.php'; ?>
  <div class="main-content">

    
    <div class="page-title">Welcome, <?= htmlspecialchars($user['name']) ?> 👋</div>
    <div class="page-subtitle">Your laundry loyalty overview</div>

    
    <div class="dash-stats">
      <div class="dash-stat gold">
        <div class="dash-stat-icon-wrap"><img src="../images/points1.png"/></div>
        <div class="dash-stat-lbl">Loyalty Points</div>
        <div class="dash-stat-num"><?= $user['loyalty_points'] ?></div>
      </div>
      <div class="dash-stat blue">
        <div class="dash-stat-icon-wrap"><img src="../images/totalorder2.png"/></div>
        <div class="dash-stat-lbl">Total Orders</div>
        <div class="dash-stat-num"><?= $total ?></div>
      </div>
      <div class="dash-stat teal">
        <div class="dash-stat-icon-wrap"><img src="../images/activeorders1.png"/></div>
        <div class="dash-stat-lbl">Active Orders</div>
        <div class="dash-stat-num"><?= $pending ?></div>
      </div>
    </div>

    
    <div class="loyalty-banner">
      <div class="lb-left">
        <div class="lb-label">Loyalty Balance</div>
        <div class="lb-pts"><?= $user['loyalty_points'] ?> <span>pts</span></div>
        <div class="lb-sub">
          Earn <b>10 pts</b> per order &bull; Redeem for promos
        </div>
      </div>
      <div class="lb-medal" style="font-size:5.5rem;">&#127941;</div>
    </div>

    
    <div class="recent-card">
      <h3>Recent Orders</h3>
      <?php if ($total == 0): ?>
        <p style="color:#94a3b8;font-size:0.85rem;">No orders yet. <a href="inquiry.php" style="color:#2563eb;font-weight:600;">Submit your first laundry request →</a></p>
      <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>
              <th>Service</th>
              <th>Status</th>
              <th>Points</th>
              <th>Date</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php $orders->data_seek(0); while($o = $orders->fetch_assoc()): ?>
            <tr>
              <td style="color:#64748b;font-weight:600;">#<?= $o['id'] ?></td>
              <td><?= htmlspecialchars($o['service_type']) ?></td>
              <td><span class="badge <?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
              <td><?= $o['points_earned'] > 0 ? '<span class="points-plus">+'.$o['points_earned'].'</span>' : '<span style="color:#94a3b8;">—</span>' ?></td>
              <td style="color:#64748b;white-space:nowrap;"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
              <td><a href="order-track.php?id=<?= $o['id'] ?>" class="track-btn">Track</a></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    
    <div class="quick-actions">
      <a href="inquiry.php" class="quick-btn">New Request</a>
      <a href="loyalty.php" class="quick-btn">Loyalty Account</a>
      <a href="qr-card.php" class="quick-btn">My QR Card</a>
    </div>

  </div>
</div>
</body>
</html>
