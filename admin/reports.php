<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');
redirect('loyalty.php?tab=sales');
$period = $_GET['period'] ?? 'month';
$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';

if ($from && $to) {
    $where_date = "DATE(o.created_at) BETWEEN '$from' AND '$to'";
} elseif ($period === 'today') {
    $where_date = "DATE(o.created_at) = CURDATE()";
} elseif ($period === 'week') {
    $where_date = "YEARWEEK(o.created_at,1) = YEARWEEK(CURDATE(),1)";
} elseif ($period === 'month') {
    $where_date = "MONTH(o.created_at)=MONTH(CURDATE()) AND YEAR(o.created_at)=YEAR(CURDATE())";
} elseif ($period === 'year') {
    $where_date = "YEAR(o.created_at)=YEAR(CURDATE())";
} else {
    $where_date = "1=1";
}

$where_delivered = "o.status='delivered' AND $where_date";

$rev_total    = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders o WHERE $where_delivered AND price>0")->fetch_assoc()['s'];
$ord_total    = $conn->query("SELECT COUNT(*) c FROM orders o WHERE $where_delivered")->fetch_assoc()['c'];
$avg_order    = $ord_total > 0 ? round($rev_total / $ord_total, 2) : 0;
$walkin_count = $conn->query("SELECT COUNT(*) c FROM orders o JOIN users u ON o.user_id=u.id WHERE $where_delivered AND u.email LIKE '%@walkin.local'")->fetch_assoc()['c'];
$online_count = $conn->query("SELECT COUNT(*) c FROM orders o JOIN users u ON o.user_id=u.id WHERE $where_delivered AND u.email NOT LIKE '%@walkin.local'")->fetch_assoc()['c'];

$rev_today = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE status='delivered' AND DATE(created_at)=CURDATE() AND price>0")->fetch_assoc()['s'];
$rev_week  = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE status='delivered' AND YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1) AND price>0")->fetch_assoc()['s'];
$rev_month = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE status='delivered' AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND price>0")->fetch_assoc()['s'];
$rev_alltime = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE status='delivered' AND price>0")->fetch_assoc()['s'];

$by_service = $conn->query("SELECT service_type, COUNT(*) cnt, COALESCE(SUM(price),0) rev FROM orders o WHERE $where_delivered AND price>0 GROUP BY service_type ORDER BY rev DESC");

$daily = $conn->query("SELECT DATE(created_at) d, COALESCE(SUM(price),0) rev, COUNT(*) cnt FROM orders WHERE status='delivered' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND price>0 GROUP BY DATE(created_at) ORDER BY d ASC");
$daily_rows = []; while ($r = $daily->fetch_assoc()) $daily_rows[] = $r;
$date_map = []; foreach ($daily_rows as $r) $date_map[$r['d']] = $r;
$max_rev = max(array_column($daily_rows, 'rev') ?: [1]);

$dow = $conn->query("SELECT DAYNAME(created_at) dow, COUNT(*) cnt FROM orders WHERE status='delivered' GROUP BY dow ORDER BY cnt DESC LIMIT 1")->fetch_assoc();

$top_service = $conn->query("SELECT service_type, COUNT(*) cnt FROM orders WHERE status='delivered' GROUP BY service_type ORDER BY cnt DESC LIMIT 1")->fetch_assoc();

$rf_service = $_GET['service'] ?? '';
$extra_where = $rf_service ? " AND o.service_type='" . $conn->real_escape_string($rf_service) . "'" : '';
$orders = $conn->query("SELECT o.*, u.name, (u.email LIKE '%@walkin.local') AS is_walkin FROM orders o JOIN users u ON o.user_id=u.id WHERE $where_delivered $extra_where ORDER BY o.created_at DESC LIMIT 300");
$services = $conn->query("SELECT DISTINCT service_type FROM orders WHERE status='delivered' ORDER BY service_type");
$order_rows = []; while ($r = $orders->fetch_assoc()) $order_rows[] = $r;

$redeem_where = $from && $to
    ? "DATE(lh.created_at) BETWEEN '$from' AND '$to'"
    : ($period === 'today' ? "DATE(lh.created_at)=CURDATE()"
    : ($period === 'week'  ? "YEARWEEK(lh.created_at,1)=YEARWEEK(CURDATE(),1)"
    : ($period === 'month' ? "MONTH(lh.created_at)=MONTH(CURDATE()) AND YEAR(lh.created_at)=YEAR(CURDATE())"
    : ($period === 'year'  ? "YEAR(lh.created_at)=YEAR(CURDATE())" : "1=1"))));
$redemptions = $conn->query("SELECT lh.*, u.name, u.phone FROM loyalty_history lh JOIN users u ON lh.user_id=u.id WHERE lh.points_used>0 AND $redeem_where ORDER BY lh.created_at DESC LIMIT 300");
$redeem_rows = []; while ($r = $redemptions->fetch_assoc()) $redeem_rows[] = $r;
$total_pts_redeemed = array_sum(array_column($redeem_rows, 'points_used'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Sales Report – Admin LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    
    .report-grid {
      display: grid;
      grid-template-columns: repeat(4,1fr);
      gap: 14px;
      margin-bottom: 20px;
    }
    .report-card {
      border-radius: 18px;
      padding: 22px 18px;
      color: #fff;
      position: relative;
      overflow: hidden;
      box-shadow: 0 6px 20px rgba(0,0,0,.12);
      transition: transform .18s;
    }
    .report-card:hover { transform: translateY(-3px); }
    .report-card::before {
      content:'';position:absolute;top:-30px;right:-30px;
      width:110px;height:110px;border-radius:50%;background:rgba(255,255,255,.12);
    }
    .report-card::after {
      content:'';position:absolute;bottom:-40px;right:20px;
      width:130px;height:130px;border-radius:50%;background:rgba(255,255,255,.08);
    }
    .report-card.green  { background: linear-gradient(135deg,#16a34a,#0891b2); }
    .report-card.blue   { background: linear-gradient(135deg,#2563eb,#7c3aed); }
    .report-card.orange { background: linear-gradient(135deg,#f97316,#dc2626); }
    .report-card.purple { background: linear-gradient(135deg,#7c3aed,#2563eb); }
    .rc-lbl { font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;opacity:.85;margin-bottom:8px;position:relative;z-index:1; }
    .rc-num { font-size:2.2rem;font-weight:900;line-height:1;position:relative;z-index:1; }
    .rc-sub { font-size:.72rem;opacity:.8;margin-top:6px;position:relative;z-index:1; }

    
    .quick-row {
      display: grid;
      grid-template-columns: repeat(4,1fr);
      gap: 12px;
      margin-bottom: 20px;
    }
    .quick-box {
      background:#fff;border-radius:14px;
      padding:14px 16px;box-shadow:0 1px 4px rgba(0,0,0,.06);
      text-align:center;
    }
    .quick-box .qb-lbl { font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin-bottom:4px; }
    .quick-box .qb-num { font-size:1.5rem;font-weight:900; }

    
    .bar-chart { display:flex;align-items:flex-end;gap:4px;height:120px;padding:0 4px; }
    .bar-col   { display:flex;flex-direction:column;align-items:center;flex:1;height:100%;justify-content:flex-end;gap:2px; }
    .bar-fill  { width:100%;border-radius:5px 5px 0 0;min-height:4px; }
    .bar-lbl   { font-size:.48rem;color:#94a3b8; }
    .bar-amt   { font-size:.52rem;font-weight:700;color:#334155; }

    
    .period-tabs { display:flex;gap:6px;flex-wrap:wrap;margin-bottom:18px; }
    .period-tab {
      padding:8px 18px;border-radius:20px;font-size:.8rem;font-weight:700;
      text-decoration:none;border:1px solid #e2e8f0;color:#334155;
      transition:all .15s;
    }
    .period-tab.active { background:#2563eb;color:#fff;border-color:#2563eb; }

    
    .insights { display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px; }
    .insight-box {
      background:#fff;border-radius:14px;
      padding:18px 20px;box-shadow:0 1px 4px rgba(0,0,0,.06);
    }
    .insight-box h4 { font-size:.8rem;font-weight:700;color:#64748b;margin-bottom:10px; }

    
    .svc-bar-wrap { margin-bottom:10px; }
    .svc-bar-top { display:flex;justify-content:space-between;font-size:.8rem;margin-bottom:4px; }
    .svc-bar { background:#f1f5f9;border-radius:4px;height:8px; }
    .svc-bar-fill { height:100%;background:linear-gradient(90deg,#2563eb,#7c3aed);border-radius:4px; }

    @media(max-width:900px){
      .report-grid,.quick-row { grid-template-columns:repeat(2,1fr); }
      .insights { grid-template-columns:1fr; }
    }
    @media(max-width:500px){
      .report-grid,.quick-row { grid-template-columns:1fr 1fr; }
    }

    @media print {
      .no-print { display:none !important; }
      body { background:#fff; }
    }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
      <div>
        <div class="page-title">📊 Sales Report</div>
        <div class="page-subtitle">Monitor your laundry shop income, orders, redemptions and revenue.</div>
      </div>
      <div style="display:flex;gap:8px;" class="no-print">
        <button onclick="window.print()"
          style="padding:10px 20px;background:#2563eb;color:#fff;border:none;border-radius:10px;font-weight:700;font-size:.85rem;cursor:pointer;display:flex;align-items:center;gap:8px;">
          🖨️ Print
        </button>
        <button onclick="exportPDF()"
          style="padding:10px 20px;background:#16a34a;color:#fff;border:none;border-radius:10px;font-weight:700;font-size:.85rem;cursor:pointer;display:flex;align-items:center;gap:8px;">
          📥 Export PDF
        </button>
      </div>
    </div>

    
    <div class="period-tabs no-print">
      <?php foreach(['today'=>'Today','week'=>'This Week','month'=>'This Month','year'=>'This Year','all'=>'All Time'] as $k=>$l): ?>
        <a href="reports.php?period=<?= $k ?>" class="period-tab <?= $period===$k&&!$from?'active':'' ?>"><?= $l ?></a>
      <?php endforeach; ?>
      
      <form method="GET" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
        <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" style="padding:6px 10px;border:1px solid #e2e8f0;border-radius:8px;font-size:.8rem;"/>
        <input type="date" name="to"   value="<?= htmlspecialchars($to) ?>"   style="padding:6px 10px;border:1px solid #e2e8f0;border-radius:8px;font-size:.8rem;"/>
        <button type="submit" style="padding:7px 14px;background:#0891b2;color:#fff;border:none;border-radius:8px;font-size:.8rem;font-weight:700;cursor:pointer;">Go</button>
        <?php if($from): ?><a href="reports.php" style="padding:7px 10px;background:#f1f5f9;color:#64748b;border-radius:8px;font-size:.8rem;font-weight:700;text-decoration:none;">✕</a><?php endif; ?>
      </form>
    </div>

    
    <div class="quick-row">
      <div class="quick-box">
        <div class="qb-lbl">Today</div>
        <div class="qb-num" style="color:#f97316;">₱<?= number_format($rev_today,2) ?></div>
      </div>
      <div class="quick-box">
        <div class="qb-lbl">This Week</div>
        <div class="qb-num" style="color:#2563eb;">₱<?= number_format($rev_week,2) ?></div>
      </div>
      <div class="quick-box">
        <div class="qb-lbl">This Month</div>
        <div class="qb-num" style="color:#7c3aed;">₱<?= number_format($rev_month,2) ?></div>
      </div>
      <div class="quick-box">
        <div class="qb-lbl">All Time</div>
        <div class="qb-num" style="color:#16a34a;">₱<?= number_format($rev_alltime,2) ?></div>
      </div>
    </div>

    
    <div class="report-grid">
      <div class="report-card green">
        <div class="rc-lbl">Total Revenue</div>
        <div class="rc-num">₱<?= number_format($rev_total,2) ?></div>
        <div class="rc-sub">from delivered orders</div>
      </div>
      <div class="report-card blue">
        <div class="rc-lbl">Total Orders</div>
        <div class="rc-num"><?= $ord_total ?></div>
        <div class="rc-sub">completed orders</div>
      </div>
      <div class="report-card orange">
        <div class="rc-lbl">Avg Order Value</div>
        <div class="rc-num">₱<?= number_format($avg_order,2) ?></div>
        <div class="rc-sub">per order</div>
      </div>
      <div class="report-card purple">
        <div class="rc-lbl">Walk-in vs Online</div>
        <div class="rc-num"><?= $walkin_count ?> / <?= $online_count ?></div>
        <div class="rc-sub">walk-in / online</div>
      </div>
    </div>

    
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:20px;">
      
      <div class="card">
        <h3 style="margin-bottom:16px;">📈 Daily Revenue — Last 30 Days</h3>
        <div class="bar-chart">
          <?php for ($i=29;$i>=0;$i--):
            $d   = date('Y-m-d', strtotime("-{$i} days"));
            $rev = $date_map[$d]['rev'] ?? 0;
            $cnt = $date_map[$d]['cnt'] ?? 0;
            $pct = $max_rev > 0 ? ($rev/$max_rev*100) : 0;
            $is_today = ($d === date('Y-m-d'));
          ?>
          <div class="bar-col" title="<?= date('M d', strtotime($d)) ?>: ₱<?= number_format($rev,2) ?> (<?= $cnt ?> orders)">
            <?php if($rev>0): ?><div class="bar-amt">₱<?= $rev>=1000?round($rev/1000,1).'k':number_format($rev) ?></div><?php endif; ?>
            <div class="bar-fill" style="height:<?= max(4,$pct) ?>%;background:<?= $is_today?'#f97316':'#2563eb' ?>;opacity:<?= $rev>0?'1':'.15' ?>;"></div>
            <div class="bar-lbl"><?= date('M d', strtotime($d)) ?></div>
          </div>
          <?php endfor; ?>
        </div>
      </div>

      
      <div class="card">
        <h3 style="margin-bottom:14px;">🧺 Revenue by Service</h3>
        <?php
        $svc_rows = [];
        while ($s = $by_service->fetch_assoc()) $svc_rows[] = $s;
        $max_svc = max(array_column($svc_rows, 'rev') ?: [1]);
        foreach ($svc_rows as $s):
        ?>
        <div class="svc-bar-wrap">
          <div class="svc-bar-top">
            <span style="font-weight:600;color:#334155;font-size:.8rem;"><?= htmlspecialchars($s['service_type'] ?? 'N/A') ?></span>
            <span style="font-weight:800;font-size:.8rem;">₱<?= number_format($s['rev'],2) ?></span>
          </div>
          <div class="svc-bar">
            <div class="svc-bar-fill" style="width:<?= $max_svc>0?min(100,$s['rev']/$max_svc*100):0 ?>%;"></div>
          </div>
          <div style="font-size:.65rem;color:#94a3b8;margin-top:2px;"><?= $s['cnt'] ?> orders</div>
        </div>
        <?php endforeach; ?>
        <?php if(empty($svc_rows)): ?><p style="color:#94a3b8;font-size:.82rem;">No data yet.</p><?php endif; ?>
      </div>
    </div>

    
    <div class="insights">
      <div class="insight-box">
        <h4>💡 Busiest Day</h4>
        <?php if($dow): ?>
          <div style="font-size:1.6rem;font-weight:900;color:#2563eb;"><?= htmlspecialchars($dow['dow']) ?></div>
          <div style="font-size:.8rem;color:#64748b;margin-top:4px;"><?= $dow['cnt'] ?> total orders on this day historically</div>
        <?php else: ?>
          <div style="color:#94a3b8;font-size:.82rem;">Not enough data yet.</div>
        <?php endif; ?>
      </div>
      <div class="insight-box">
        <h4>🏆 Most Popular Service</h4>
        <?php if($top_service): ?>
          <div style="font-size:1.2rem;font-weight:900;color:#7c3aed;"><?= htmlspecialchars($top_service['service_type']) ?></div>
          <div style="font-size:.8rem;color:#64748b;margin-top:4px;"><?= $top_service['cnt'] ?> orders total</div>
        <?php else: ?>
          <div style="color:#94a3b8;font-size:.82rem;">Not enough data yet.</div>
        <?php endif; ?>
      </div>
    </div>

    
    <div class="card" style="padding:0;overflow:hidden;">
      <div style="padding:16px 20px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <h3>📋 Order Details</h3>
        <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;" class="no-print">
          <input type="hidden" name="period" value="<?= htmlspecialchars($period) ?>"/>
          <input type="hidden" name="from" value="<?= htmlspecialchars($from) ?>"/>
          <input type="hidden" name="to" value="<?= htmlspecialchars($to) ?>"/>
          <select name="service" style="padding:7px 10px;border:1px solid #e2e8f0;border-radius:8px;font-size:.8rem;">
            <option value="">All Services</option>
            <?php $services->data_seek(0); while($s=$services->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($s['service_type']) ?>" <?= $rf_service===$s['service_type']?'selected':'' ?>><?= htmlspecialchars($s['service_type']) ?></option>
            <?php endwhile; ?>
          </select>
          <button type="submit" style="padding:7px 14px;background:#2563eb;color:#fff;border:none;border-radius:8px;font-size:.8rem;font-weight:700;cursor:pointer;">Filter</button>
        </form>
      </div>

      <?php if(!empty($order_rows)): ?>
      <div style="padding:12px 20px;background:#f0fdf4;border-bottom:1px solid #e2e8f0;display:flex;gap:16px;flex-wrap:wrap;">
        <span style="font-size:.82rem;">Total: <strong style="color:#15803d;">₱<?= number_format(array_sum(array_column($order_rows,'price')),2) ?></strong></span>
        <span style="font-size:.82rem;">Orders: <strong style="color:#1d4ed8;"><?= count($order_rows) ?></strong></span>
      </div>
      <div style="overflow-x:auto;">
        <table>
          <thead>
            <tr>
              <th>
              <th>Date</th>
              <th>Customer</th>
              <th>Service</th>
              <th>Load</th>
              <th>Price</th>
              <th>Points</th>
              <th>Type</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach($order_rows as $o): ?>
            <tr>
              <td style="color:#64748b;font-weight:600;">#<?= $o['id'] ?></td>
              <td style="white-space:nowrap;color:#64748b;"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
              <td style="font-weight:600;">
                <?= htmlspecialchars($o['name']) ?>
                <?php if($o['is_walkin']): ?>
                  <span style="font-size:.62rem;background:#fef9c3;color:#a16207;border:1px solid #fde68a;border-radius:6px;padding:1px 6px;margin-left:4px;font-weight:700;">Walk-in</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($o['service_type'] ?? '—') ?></td>
              <td><?= htmlspecialchars($o['kg_load'] ?? '—') ?></td>
              <td style="font-weight:700;color:#15803d;"><?= $o['price']>0 ? '₱'.number_format($o['price'],2) : '—' ?></td>
              <td><?= $o['points_earned']>0 ? '<span class="points-plus">+'.$o['points_earned'].'</span>' : '—' ?></td>
              <td>
                <?php if($o['is_walkin']): ?>
                  <span style="font-size:.72rem;color:#92400e;">Walk-in</span>
                <?php else: ?>
                  <span style="font-size:.72rem;color:#1d4ed8;">Online</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <p style="padding:20px;color:#94a3b8;">No completed orders found for this period.</p>
      <?php endif; ?>
    </div>

    
    <div class="card" style="padding:0;overflow:hidden;margin-top:20px;">
      <div style="padding:16px 20px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <h3>🧾 Redemption Records</h3>
        <div style="background:#fff0f0;border:1px solid #fca5a5;border-radius:10px;padding:8px 16px;font-size:.82rem;">
          Total Points Redeemed: <strong style="color:#dc2626;"><?= number_format($total_pts_redeemed) ?> pts</strong>
          &nbsp;•&nbsp; <?= count($redeem_rows) ?> redemptions
        </div>
      </div>
      <?php if(!empty($redeem_rows)): ?>
      <div style="overflow-x:auto;">
        <table>
          <thead>
            <tr><th>Receipt 
          </thead>
          <tbody>
          <?php foreach($redeem_rows as $r): ?>
            <tr>
              <td style="font-weight:700;color:#64748b;">RD-<?= str_pad($r['id'],6,'0',STR_PAD_LEFT) ?></td>
              <td style="white-space:nowrap;color:#64748b;"><?= date('M d, Y g:i A', strtotime($r['created_at'])) ?></td>
              <td style="font-weight:600;"><?= htmlspecialchars($r['name']) ?></td>
              <td><?= htmlspecialchars($r['phone'] ?? '—') ?></td>
              <td><?= htmlspecialchars($r['note'] ?? '—') ?></td>
              <td><span class="points-minus">-<?= $r['points_used'] ?> pts</span></td>
              <td>
                <a href="redemption-print.php?id=<?= $r['id'] ?>" target="_blank"
                  style="display:inline-flex;align-items:center;gap:5px;padding:6px 12px;background:#1d6fce;color:#fff;border-radius:8px;font-size:.75rem;font-weight:700;text-decoration:none;">
                  🖨️ Print
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
        <p style="padding:20px;color:#94a3b8;">No redemptions found for this period.</p>
      <?php endif; ?>
    </div>

    
    <div style="margin-top:28px;">
      <h2 style="font-size:1.1rem;font-weight:800;color:#0f172a;margin-bottom:16px;">💰 Revenue Overview</h2>

      
      <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:12px;margin-bottom:20px;">
        <div class="quick-box"><div class="qb-lbl">Today</div><div class="qb-num" style="color:#f97316;">₱<?= number_format($rev_today,2) ?></div></div>
        <div class="quick-box"><div class="qb-lbl">This Week</div><div class="qb-num" style="color:#2563eb;">₱<?= number_format($rev_week,2) ?></div></div>
        <div class="quick-box"><div class="qb-lbl">This Month</div><div class="qb-num" style="color:#7c3aed;">₱<?= number_format($rev_month,2) ?></div></div>
        <div class="quick-box"><div class="qb-lbl">This Year</div><div class="qb-num" style="color:#16a34a;">₱<?= number_format($rev_alltime,2) ?></div></div>
        <div class="quick-box"><div class="qb-lbl">All Time</div><div class="qb-num" style="color:#0f172a;">₱<?= number_format($conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE status='delivered' AND price>0")->fetch_assoc()['s'],2) ?></div></div>
      </div>

      
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:20px;">
        <div class="card">
          <h3 style="margin-bottom:16px;">📈 Daily Revenue — Last 30 Days</h3>
          <div class="bar-chart">
            <?php for ($i=29;$i>=0;$i--):
              $d   = date('Y-m-d', strtotime("-{$i} days"));
              $rev = $date_map[$d]['rev'] ?? 0;
              $pct = $max_rev > 0 ? ($rev/$max_rev*100) : 0;
              $is_today = ($d === date('Y-m-d'));
            ?>
            <div class="bar-col" title="<?= date('M d', strtotime($d)) ?>: ₱<?= number_format($rev,2) ?>">
              <?php if($rev>0): ?><div class="bar-amt">₱<?= $rev>=1000?round($rev/1000,1).'k':number_format($rev) ?></div><?php endif; ?>
              <div class="bar-fill" style="height:<?= max(4,$pct) ?>%;background:<?= $is_today?'#f97316':'#2563eb' ?>;opacity:<?= $rev>0?'1':'.15' ?>;"></div>
              <div class="bar-lbl"><?= date('M d', strtotime($d)) ?></div>
            </div>
            <?php endfor; ?>
          </div>
        </div>
        <div class="card">
          <h3 style="margin-bottom:14px;">🧺 Revenue by Service</h3>
          <?php
          $svc_rows2 = []; $by_service->data_seek(0);
          while ($s = $by_service->fetch_assoc()) $svc_rows2[] = $s;
          $max_svc2 = max(array_column($svc_rows2, 'rev') ?: [1]);
          foreach ($svc_rows2 as $s):
          ?>
          <div class="svc-bar-wrap">
            <div class="svc-bar-top">
              <span style="font-weight:600;color:#334155;font-size:.8rem;"><?= htmlspecialchars($s['service_type'] ?? 'N/A') ?></span>
              <span style="font-weight:800;font-size:.8rem;">₱<?= number_format($s['rev'],2) ?></span>
            </div>
            <div class="svc-bar"><div class="svc-bar-fill" style="width:<?= $max_svc2>0?min(100,$s['rev']/$max_svc2*100):0 ?>%;"></div></div>
            <div style="font-size:.65rem;color:#94a3b8;margin-top:2px;"><?= $s['cnt'] ?> orders</div>
          </div>
          <?php endforeach; ?>
          <?php if(empty($svc_rows2)): ?><p style="color:#94a3b8;font-size:.82rem;">No data yet.</p><?php endif; ?>
        </div>
      </div>
    </div>

  </div>
</div>
<script>
function exportPDF() {
  window.print();
}
</script>
</body>
</html>
