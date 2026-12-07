<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

$total_orders    = $conn->query("SELECT COUNT(*) c FROM orders")->fetch_assoc()['c'];
$pending_orders  = $conn->query("SELECT COUNT(*) c FROM orders WHERE status='pending'")->fetch_assoc()['c'];

$total_customers = $conn->query("SELECT COUNT(*) c FROM users WHERE email NOT LIKE '%@walkin.local'")->fetch_assoc()['c'];
$total_points    = $conn->query("SELECT COALESCE(SUM(loyalty_points),0) s FROM users WHERE email NOT LIKE '%@walkin.local'")->fetch_assoc()['s'];
$recent_orders   = $conn->query("SELECT o.*, u.name, (u.email LIKE '%@walkin.local') AS is_walkin FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 8");
$unread_inquiries = 0;

$tbl_check = $conn->query("SHOW TABLES LIKE 'inquiries'");
if ($tbl_check && $tbl_check->num_rows > 0) {
    $unread_inquiries = $conn->query("SELECT COUNT(*) c FROM inquiries WHERE status='unread'")->fetch_assoc()['c'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="30"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Dashboard – Admin | LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    
    .quick-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 14px;
      margin-bottom: 20px;
    }
    .quick-card {
      background: #fff;
      border-radius: 16px;
      border: 1px solid #e2e8f0;
      padding: 20px 18px;
      display: flex;
      align-items: center;
      gap: 14px;
      text-decoration: none;
      color: #0f172a;
      box-shadow: 0 1px 4px rgba(0,0,0,.06);
      transition: transform .18s, box-shadow .18s;
      font-weight: 700;
      font-size: 1rem;
    }
    .quick-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,.10); opacity: 1; }
    .quick-card .qico { font-size: 2.6rem; flex-shrink: 0; }
    .stats-grid-new {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 14px;
      margin-bottom: 20px;
    }
    .stat-new {
      border-radius: 18px;
      padding: 24px 22px 20px;
      position: relative;
      overflow: hidden;
      transition: transform .18s, box-shadow .18s;
      box-shadow: 0 6px 24px rgba(0,0,0,.13);
      color: #fff;
    }
    .stat-new:hover { transform: translateY(-4px); box-shadow: 0 12px 32px rgba(0,0,0,.18); }
    .stat-new.orange { background: linear-gradient(135deg,#f97316,#fb923c); }
    .stat-new.blue   { background: linear-gradient(135deg,#2563eb,#38bdf8); }
    .stat-new.purple { background: linear-gradient(135deg,#7c3aed,#a78bfa); }
    .stat-new.green  { background: linear-gradient(135deg,#16a34a,#22c55e); }
    .stat-new::before {
      content: '';
      position: absolute;
      top: -30px; right: -30px;
      width: 110px; height: 110px;
      border-radius: 50%;
      background: rgba(255,255,255,.12);
    }
    .stat-new::after {
      content: '';
      position: absolute;
      bottom: -40px; right: 20px;
      width: 130px; height: 130px;
      border-radius: 50%;
      background: rgba(255,255,255,.08);
    }
    .stat-new .stat-icon-wrap {
      position: absolute;
      top: 18px; right: 18px;
      width: 48px; height: 48px;
      background: rgba(255,255,255,.25);
      border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      z-index: 1;
    }
    .stat-new .stat-icon-wrap img { width: 30px; height: 30px; object-fit: contain; }
    .stat-new .slbl {
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      color: rgba(255,255,255,.85);
      margin-bottom: 8px;
      position: relative; z-index: 1;
    }
    .stat-new .snum {
      font-size: 2.6rem;
      font-weight: 900;
      line-height: 1;
      color: #fff;
      position: relative; z-index: 1;
    }
    .stat-new .sparkline {
      margin-top: 14px;
      width: 100%;
      height: 40px;
      position: relative; z-index: 1;
    }
    .loyalty-banner {
      background: #fff;
      border-radius: 16px;
      border: 1px solid #e2e8f0;
      padding: 18px 24px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      box-shadow: 0 1px 4px rgba(0,0,0,.06);
    }
    .loyalty-banner-text { font-size: 0.9rem; color: #0f172a; }
    .loyalty-banner-text strong { font-weight: 800; }
    .loyalty-banner-text a { color: #2563eb; font-weight: 700; }
    .loyalty-banner-icon { font-size: 3.5rem; flex-shrink: 0; }
    .dash-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 12px;
    }
    .dash-header-right { display: flex; align-items: center; gap: 14px; }
    .admin-avatar {
      width: 42px; height: 42px;
      border-radius: 50%;
      background: linear-gradient(135deg,#2563eb,#0891b2);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem;
      box-shadow: 0 2px 8px rgba(37,99,235,.3);
    }
    .icon-btn {
      position: relative;
      width: 38px; height: 38px;
      border-radius: 10px;
      background: #f1f5f9;
      border: 1px solid #e2e8f0;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem;
      cursor: pointer;
      text-decoration: none;
      color: #334155;
      transition: background .15s;
    }
    .icon-btn:hover { background: #e2e8f0; opacity: 1; }
    .icon-btn .notif-dot {
      position: absolute;
      top: -3px; right: -3px;
      background: #dc2626;
      color: #fff;
      font-size: 0.55rem;
      font-weight: 800;
      width: 16px; height: 16px;
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
    }
    .status-icon { font-size: 1.4rem; }
    .manage-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      background: #2563eb;
      color: #fff;
      border-radius: 9px;
      font-size: 0.78rem;
      font-weight: 700;
      text-decoration: none;
      transition: background .15s, transform .1s;
    }
    .manage-btn:hover { background: #1d4ed8; transform: translateY(-1px); opacity: 1; }
    @media (max-width: 1024px) {
      .quick-grid, .stats-grid-new { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 600px) {
      .quick-grid { grid-template-columns: repeat(2, 1fr); }
      .stats-grid-new { grid-template-columns: repeat(2, 1fr); }
      .loyalty-banner-icon { display: none; }
    }    }
    .stat-new .snum {
      font-size: 2.6rem;
      font-weight: 900;
      line-height: 1;
      color: 
      position: relative; z-index: 1;
    }
    .stat-new .sparkline {
      margin-top: 14px;
      width: 100%;
      height: 40px;
      position: relative; z-index: 1;
    }

    
    .loyalty-banner {
      background: 
      border-radius: 16px;
      border: 1px solid 
      padding: 18px 24px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      box-shadow: 0 1px 4px rgba(0,0,0,.06);
    }
    .loyalty-banner-text { font-size: 0.9rem; color: 
    .loyalty-banner-text strong { font-weight: 800; }
    .loyalty-banner-text a { color: 
    .loyalty-banner-icon { font-size: 3.5rem; flex-shrink: 0; }

    
    .dash-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
      flex-wrap: wrap;
      gap: 12px;
    }
    .dash-header-right {
      display: flex;
      align-items: center;
      gap: 14px;
    }
    .admin-avatar {
      width: 42px; height: 42px;
      border-radius: 50%;
      background: linear-gradient(135deg, 
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem;
      box-shadow: 0 2px 8px rgba(37,99,235,.3);
    }
    .icon-btn {
      position: relative;
      width: 38px; height: 38px;
      border-radius: 10px;
      background: 
      border: 1px solid 
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem;
      cursor: pointer;
      text-decoration: none;
      color: 
      transition: background .15s;
    }
    .icon-btn:hover { background: 
    .icon-btn .notif-dot {
      position: absolute;
      top: -3px; right: -3px;
      background: 
      color: 
      font-size: 0.55rem;
      font-weight: 800;
      width: 16px; height: 16px;
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
    }

    
    .status-icon { font-size: 1.4rem; }
    .manage-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      background: 
      color: 
      border-radius: 9px;
      font-size: 0.78rem;
      font-weight: 700;
      text-decoration: none;
      transition: background .15s, transform .1s;
    }
    .manage-btn:hover { background: 

    @media (max-width: 1024px) {
      .quick-grid, .stats-grid-new { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 600px) {
      .quick-grid { grid-template-columns: repeat(2, 1fr); }
      .stats-grid-new { grid-template-columns: repeat(2, 1fr); }
      .loyalty-banner-icon { display: none; }
    }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">

    
    <div class="dash-header">
      <div>
        <div class="page-title">Admin Dashboard</div>
        <div class="page-subtitle">LoyalWash Laundry Shop — Daet, Camarines Norte</div>
      </div>
      
    </div>

    
    <div class="quick-grid">
      <a href="scanner.php" class="quick-card">
        <img src="../images/qr3.png" style="width:48px;height:48px;object-fit:contain;flex-shrink:0;"/>
        <span>QR Scanner</span>
      </a>
      <a href="customers.php" class="quick-card">
        <img src="../images/customer1.png" style="width:48px;height:48px;object-fit:contain;flex-shrink:0;"/>
        <span>Customers</span>
      </a>
      <a href="inquiries.php" class="quick-card">
        <img src="../images/inquire2.png" style="width:48px;height:48px;object-fit:contain;flex-shrink:0;"/>
        <span>Inquiries</span>
      </a>
      <a href="orders.php" class="quick-card">
        <img src="../images/order1.png" style="width:48px;height:48px;object-fit:contain;flex-shrink:0;"/>
        <span>Orders</span>
      </a>
    </div>

    
    <div class="stats-grid-new">
      <div class="stat-new orange">
        <div class="stat-icon-wrap"><img src="../images/pending1.png"/></div>
        <div class="slbl">Pending Orders</div>
        <div class="snum"><?= $pending_orders ?></div>
        <svg class="sparkline" viewBox="0 0 120 40" preserveAspectRatio="none">
          <polyline points="0,35 20,30 40,32 60,20 80,28 100,18 120,22"
            fill="none" stroke="rgba(255,255,255,.6)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          <polyline points="0,35 20,30 40,32 60,20 80,28 100,18 120,22 120,40 0,40"
            fill="rgba(255,255,255,.15)" stroke="none"/>
        </svg>
      </div>
      <div class="stat-new blue">
        <div class="stat-icon-wrap"><img src="../images/totalorder2.png"/></div>
        <div class="slbl">Total Orders</div>
        <div class="snum"><?= $total_orders ?></div>
        <svg class="sparkline" viewBox="0 0 120 40" preserveAspectRatio="none">
          <polyline points="0,38 20,32 40,28 60,24 80,20 100,16 120,12"
            fill="none" stroke="rgba(255,255,255,.6)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          <polyline points="0,38 20,32 40,28 60,24 80,20 100,16 120,12 120,40 0,40"
            fill="rgba(255,255,255,.15)" stroke="none"/>
        </svg>
      </div>
      <div class="stat-new purple">
        <div class="stat-icon-wrap"><img src="../images/customer1.png"/></div>
        <div class="slbl">Customers</div>
        <div class="snum"><?= $total_customers ?></div>
        <svg class="sparkline" viewBox="0 0 120 40" preserveAspectRatio="none">
          <polyline points="0,36 20,30 40,34 60,22 80,26 100,18 120,14"
            fill="none" stroke="rgba(255,255,255,.6)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          <polyline points="0,36 20,30 40,34 60,22 80,26 100,18 120,14 120,40 0,40"
            fill="rgba(255,255,255,.15)" stroke="none"/>
        </svg>
      </div>
      <div class="stat-new green">
        <div class="stat-icon-wrap"><img src="../images/points1.png"/></div>
        <div class="slbl">Points Issued</div>
        <div class="snum"><?= number_format($total_points) ?></div>
        <svg class="sparkline" viewBox="0 0 120 40" preserveAspectRatio="none">
          <polyline points="0,38 20,34 40,28 60,22 80,16 100,10 120,6"
            fill="none" stroke="rgba(255,255,255,.6)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          <polyline points="0,38 20,34 40,28 60,22 80,16 100,10 120,6 120,40 0,40"
            fill="rgba(255,255,255,.15)" stroke="none"/>
        </svg>
      </div>
    </div>

    
    <div class="loyalty-banner">
      <div class="loyalty-banner-text">
        <strong>Loyalty Program Active!</strong>
        Current Offer: Double Points on all Wash &amp; Fold Services!
        <a href="loyalty.php">[Manage Offer]</a>
      </div>
      <div class="loyalty-banner-icon">🖨️</div>
    </div>

    
    <div class="card">
      <h3>Recent Orders</h3>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>
              <th>Customer</th>
              <th>Service</th>
              <th>Status</th>
              <th></th>
              <th>Date</th>
              <th>Action</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php
          $status_icons = [
            'pending'   => '⏳',
            'washing'   => '🫧',
            'drying'    => '🌀',
            'folding'   => '👕',
            'ready'     => '✅',
            'delivered' => '🚗',
          ];
          while($o = $recent_orders->fetch_assoc()):
            $sico = $status_icons[$o['status']] ?? '📦';
          ?>
            <tr>
              <td style="font-weight:700;color:#64748b;">#<?= $o['id'] ?></td>
              <td style="font-weight:600;"><?= htmlspecialchars($o['name']) ?>
                <?php if ($o['is_walkin']): ?>
                  <span style="font-size:0.65rem;background:#fef9c3;color:#a16207;border:1px solid #fde68a;border-radius:6px;padding:1px 6px;margin-left:4px;font-weight:700;">Walk-in</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($o['service_type'] ?? '—') ?></td>
              <td><span class="badge <?= $o['status'] ?>"><?= strtoupper($o['status']) ?></span></td>
              <td><span class="status-icon"><?= $sico ?></span></td>
              <td style="color:#64748b;white-space:nowrap;"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
              <td>
                <a href="orders.php?id=<?= $o['id'] ?>" class="manage-btn">
                  Manage 🛠️
                </a>
              </td>
              <td>
                <?php if($o['status'] === 'delivered'): ?>
                  <span style="font-size:1.2rem;">📋</span>
                <?php else: ?>
                  <span style="font-size:1.2rem;opacity:.3;">☐</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
</body>
</html>
