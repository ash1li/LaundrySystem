<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

$today_rev  = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE DATE(created_at)=CURDATE() AND price>0")->fetch_assoc()['s'];
$week_rev   = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1) AND price>0")->fetch_assoc()['s'];
$month_rev  = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND price>0")->fetch_assoc()['s'];
$year_rev   = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE YEAR(created_at)=YEAR(CURDATE()) AND price>0")->fetch_assoc()['s'];
$total_rev  = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE price>0")->fetch_assoc()['s'];

$today_cnt  = $conn->query("SELECT COUNT(*) c FROM orders WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['c'];
$week_cnt   = $conn->query("SELECT COUNT(*) c FROM orders WHERE YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)")->fetch_assoc()['c'];
$month_cnt  = $conn->query("SELECT COUNT(*) c FROM orders WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['c'];

$by_service = $conn->query("SELECT service_type, COUNT(*) cnt, COALESCE(SUM(price),0) rev FROM orders WHERE price>0 GROUP BY service_type ORDER BY rev DESC");

$daily = $conn->query("SELECT DATE(created_at) d, COALESCE(SUM(price),0) rev, COUNT(*) cnt FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND price>0 GROUP BY DATE(created_at) ORDER BY d ASC");
$daily_rows = [];
while ($r = $daily->fetch_assoc()) $daily_rows[] = $r;

$filter_status   = $_GET['status'] ?? '';
$filter_service  = $_GET['service'] ?? '';
$filter_date_from= $_GET['from'] ?? '';
$filter_date_to  = $_GET['to'] ?? '';
$filter_customer = trim($_GET['customer'] ?? '');

$where = "WHERE 1=1";
if ($filter_status)   $where .= " AND o.status='" . $conn->real_escape_string($filter_status) . "'";
if ($filter_service)  $where .= " AND o.service_type='" . $conn->real_escape_string($filter_service) . "'";
if ($filter_date_from) $where .= " AND DATE(o.created_at) >= '" . $conn->real_escape_string($filter_date_from) . "'";
if ($filter_date_to)   $where .= " AND DATE(o.created_at) <= '" . $conn->real_escape_string($filter_date_to) . "'";
if ($filter_customer) $where .= " AND u.name LIKE '%" . $conn->real_escape_string($filter_customer) . "%'";

$orders = $conn->query("SELECT o.*, u.name, (u.email LIKE '%@walkin.local') AS is_walkin FROM orders o JOIN users u ON o.user_id=u.id $where ORDER BY o.created_at DESC LIMIT 200");
$services = $conn->query("SELECT DISTINCT service_type FROM orders ORDER BY service_type");
$stages   = ['pending','washing','drying','folding','ready','delivered'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Revenue & Orders – Admin LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    .rev-grid {
      display: grid;
      grid-template-columns: repeat(5,1fr);
      gap: 14px;
      margin-bottom: 24px;
    }
    .rev-card {
      background: 
      border-radius: 16px;
      border: 1px solid 
      padding: 18px 16px 14px;
      box-shadow: 0 1px 4px rgba(0,0,0,.06);
      position: relative;
      overflow: hidden;
    }
    .rev-card .rc-lbl { font-size:0.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.6px; color:
    .rev-card .rc-amt { font-size:1.6rem; font-weight:900; line-height:1; margin-bottom:2px; }
    .rev-card .rc-cnt { font-size:0.72rem; color:
    .rev-card .rc-bar { position:absolute; bottom:0; left:0; right:0; height:4px; border-radius:0 0 16px 16px; }

    .chart-wrap { background:
    .chart-title { font-size:0.95rem; font-weight:800; color:
    .bar-chart { display:flex; align-items:flex-end; gap:6px; height:120px; }
    .bar-col { display:flex; flex-direction:column; align-items:center; flex:1; height:100%; justify-content:flex-end; gap:3px; }
    .bar-fill { width:100%; border-radius:6px 6px 0 0; min-height:4px; transition:height .3s; }
    .bar-lbl  { font-size:0.55rem; color:
    .bar-amt  { font-size:0.6rem; font-weight:700; color:

    .filter-bar { background:
    .filter-bar label { font-size:0.72rem; font-weight:700; color:
    .filter-bar input, .filter-bar select { padding:8px 12px; border:1.5px solid 
    .filter-bar input:focus, .filter-bar select:focus { border-color:
    .filter-bar .filter-actions { display:flex; gap:8px; margin-top:auto; }

    @media (max-width:900px) { .rev-grid { grid-template-columns:repeat(3,1fr); } }
    @media (max-width:600px) { .rev-grid { grid-template-columns:1fr 1fr; } }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">
    <div class="page-title">💰 Revenue & Order History</div>
    <div class="page-subtitle">Track income, filter orders by date, service, or customer.</div>

    
    <div class="rev-grid">
      <div class="rev-card">
        <div class="rc-lbl">📅 Today</div>
        <div class="rc-amt" style="color:#f97316;">₱<?= number_format($today_rev, 2) ?></div>
        <div class="rc-cnt"><?= $today_cnt ?> orders</div>
        <div class="rc-bar" style="background:#f97316;"></div>
      </div>
      <div class="rev-card">
        <div class="rc-lbl">📆 This Week</div>
        <div class="rc-amt" style="color:#3b82f6;">₱<?= number_format($week_rev, 2) ?></div>
        <div class="rc-cnt"><?= $week_cnt ?> orders</div>
        <div class="rc-bar" style="background:#3b82f6;"></div>
      </div>
      <div class="rev-card">
        <div class="rc-lbl">🗓️ This Month</div>
        <div class="rc-amt" style="color:#8b5cf6;">₱<?= number_format($month_rev, 2) ?></div>
        <div class="rc-cnt"><?= $month_cnt ?> orders</div>
        <div class="rc-bar" style="background:#8b5cf6;"></div>
      </div>
      <div class="rev-card">
        <div class="rc-lbl">📊 This Year</div>
        <div class="rc-amt" style="color:#16a34a;">₱<?= number_format($year_rev, 2) ?></div>
        <div class="rc-cnt">all orders</div>
        <div class="rc-bar" style="background:#16a34a;"></div>
      </div>
      <div class="rev-card">
        <div class="rc-lbl">🏆 All Time</div>
        <div class="rc-amt" style="color:#0f172a;">₱<?= number_format($total_rev, 2) ?></div>
        <div class="rc-cnt">total revenue</div>
        <div class="rc-bar" style="background:#0f172a;"></div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:24px;">
      
      <div class="chart-wrap">
        <div class="chart-title">📈 Daily Revenue — Last 14 Days</div>
        <?php
        $max_rev = max(array_column($daily_rows, 'rev') ?: [1]);
        
        $date_map = [];
        foreach ($daily_rows as $r) $date_map[$r['d']] = $r;
        ?>
        <div class="bar-chart">
          <?php for ($i = 13; $i >= 0; $i--):
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $rev = $date_map[$d]['rev'] ?? 0;
            $cnt = $date_map[$d]['cnt'] ?? 0;
            $pct = $max_rev > 0 ? ($rev / $max_rev * 100) : 0;
            $is_today = $d === date('Y-m-d');
          ?>
          <div class="bar-col">
            <?php if ($rev > 0): ?><div class="bar-amt">₱<?= $rev >= 1000 ? round($rev/1000,1).'k' : number_format($rev) ?></div><?php endif; ?>
            <div class="bar-fill" style="height:<?= max(4, $pct) ?>%;background:<?= $is_today ? '#f97316' : '#3b82f6' ?>;opacity:<?= $rev > 0 ? '1' : '.2' ?>;"></div>
            <div class="bar-lbl"><?= date('M d', strtotime($d)) ?></div>
          </div>
          <?php endfor; ?>
        </div>
      </div>

      
      <div class="chart-wrap">
        <div class="chart-title">🧺 Revenue by Service</div>
        <?php while ($s = $by_service->fetch_assoc()): ?>
        <div style="margin-bottom:12px;">
          <div style="display:flex;justify-content:space-between;font-size:0.8rem;margin-bottom:4px;">
            <span style="font-weight:600;color:#334155;"><?= htmlspecialchars($s['service_type'] ?? 'N/A') ?></span>
            <span style="font-weight:800;color:#0f172a;">₱<?= number_format($s['rev'],2) ?></span>
          </div>
          <div style="background:#f1f5f9;border-radius:4px;height:6px;overflow:hidden;">
            <div style="height:100%;background:#3b82f6;border-radius:4px;width:<?= $total_rev > 0 ? min(100, $s['rev']/$total_rev*100) : 0 ?>%;transition:width .4s;"></div>
          </div>
          <div style="font-size:0.65rem;color:#94a3b8;margin-top:2px;"><?= $s['cnt'] ?> orders</div>
        </div>
        <?php endwhile; ?>
      </div>
    </div>

    
    <div class="chart-wrap" style="padding:0;overflow:hidden;">
      <div style="padding:18px 20px;border-bottom:1px solid #e2e8f0;">
        <div class="chart-title" style="margin-bottom:14px;">🗂️ Order History</div>
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
          <div>
            <label style="font-size:0.72rem;font-weight:700;color:#64748b;display:block;margin-bottom:4px;">Customer</label>
            <input type="text" name="customer" placeholder="Search name…" value="<?= htmlspecialchars($filter_customer) ?>"
              style="padding:8px 12px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:0.82rem;outline:none;"/>
          </div>
          <div>
            <label style="font-size:0.72rem;font-weight:700;color:#64748b;display:block;margin-bottom:4px;">Service</label>
            <select name="service" style="padding:8px 12px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:0.82rem;outline:none;">
              <option value="">All Services</option>
              <?php $services->data_seek(0); while($s = $services->fetch_assoc()): ?>
              <option value="<?= htmlspecialchars($s['service_type']) ?>" <?= $filter_service===$s['service_type']?'selected':'' ?>><?= htmlspecialchars($s['service_type']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div>
            <label style="font-size:0.72rem;font-weight:700;color:#64748b;display:block;margin-bottom:4px;">Status</label>
            <select name="status" style="padding:8px 12px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:0.82rem;outline:none;">
              <option value="">All Status</option>
              <?php foreach($stages as $s): ?>
              <option value="<?= $s ?>" <?= $filter_status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label style="font-size:0.72rem;font-weight:700;color:#64748b;display:block;margin-bottom:4px;">From</label>
            <input type="date" name="from" value="<?= htmlspecialchars($filter_date_from) ?>"
              style="padding:8px 12px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:0.82rem;outline:none;"/>
          </div>
          <div>
            <label style="font-size:0.72rem;font-weight:700;color:#64748b;display:block;margin-bottom:4px;">To</label>
            <input type="date" name="to" value="<?= htmlspecialchars($filter_date_to) ?>"
              style="padding:8px 12px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:0.82rem;outline:none;"/>
          </div>
          <div style="display:flex;gap:8px;">
            <button type="submit" class="btn primary" style="padding:9px 18px;">🔍 Filter</button>
            <a href="revenue.php" class="btn" style="background:#f1f5f9;color:#475569;padding:9px 14px;">✕ Clear</a>
            <button type="button" onclick="window.print()" class="btn" style="background:#1d6fce;color:#fff;padding:9px 14px;">🖨️ Print</button>
          </div>
        </form>
      </div>

      <div style="padding:0 20px 20px;overflow-x:auto;">
        <?php
        $filtered_total = 0;
        $filtered_count = 0;
        $all_rows = [];
        while ($o = $orders->fetch_assoc()) {
            $all_rows[] = $o;
            $filtered_total += $o['price'] ?? 0;
            $filtered_count++;
        }
        ?>
        <?php if (!empty($all_rows)): ?>
        <div style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid #f1f5f9;flex-wrap:wrap;">
          <div style="background:#f0fdf4;border:1px solid #86efac;border-radius:10px;padding:8px 16px;font-size:0.82rem;">
            <span style="color:#64748b;">Filtered Revenue:</span> <strong style="color:#15803d;font-size:1rem;">₱<?= number_format($filtered_total, 2) ?></strong>
          </div>
          <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:8px 16px;font-size:0.82rem;">
            <span style="color:#64748b;">Orders:</span> <strong style="color:#1d4ed8;"><?= $filtered_count ?></strong>
          </div>
        </div>
        <table style="margin-top:8px;">
          <thead>
            <tr>
              <th>
              <th>Load</th><th>Price</th><th>Status</th>
              <th>Points</th><th>Date</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($all_rows as $o): ?>
            <tr>
              <td style="font-weight:600;color:#64748b;">#<?= $o['id'] ?></td>
              <td style="font-weight:600;"><?= htmlspecialchars($o['name']) ?>
                <?php if (!empty($o['is_walkin'])): ?>
                  <span style="font-size:0.62rem;background:#fef9c3;color:#a16207;border:1px solid #fde68a;border-radius:6px;padding:1px 6px;margin-left:4px;font-weight:700;">Walk-in</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($o['service_type'] ?? '—') ?></td>
              <td><?= htmlspecialchars($o['kg_load'] ?? '—') ?></td>
              <td style="font-weight:700;color:#15803d;"><?= $o['price'] > 0 ? '₱'.number_format($o['price'],2) : '—' ?></td>
              <td><span class="badge <?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
              <td><?= $o['points_earned'] > 0 ? '<span class="points-plus">+'.$o['points_earned'].'</span>' : '—' ?></td>
              <td style="color:#64748b;white-space:nowrap;"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
          <p style="padding:20px 0;color:#94a3b8;">No orders match your filters.</p>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>
</body>
</html>
