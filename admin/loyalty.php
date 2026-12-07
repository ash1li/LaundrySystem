<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

$tab = $_GET['tab'] ?? 'loyalty';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $uid  = intval($_POST['user_id']);
    $pts  = intval($_POST['points']);
    $type = $_POST['type'];
    $note = trim($_POST['note'] ?? 'Manual adjustment');
    if ($type === 'add') {
        $conn->query("UPDATE users SET loyalty_points=loyalty_points+$pts WHERE id=$uid");
        $conn->query("INSERT INTO loyalty_history (user_id, points_added, note) VALUES ($uid, $pts, '".addslashes($note)."')");
        $msg = "+$pts points added.";
    } else {
        $conn->query("UPDATE users SET loyalty_points=GREATEST(0,loyalty_points-$pts) WHERE id=$uid");
        $conn->query("INSERT INTO loyalty_history (user_id, points_used, note) VALUES ($uid, $pts, '".addslashes($note)."')");
        $msg = "-$pts points deducted.";
    }
}

$lp_today = $conn->query("SELECT COALESCE(SUM(points_added),0) s FROM loyalty_history WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['s'];
$lp_week  = $conn->query("SELECT COALESCE(SUM(points_added),0) s FROM loyalty_history WHERE YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1)")->fetch_assoc()['s'];
$lp_month = $conn->query("SELECT COALESCE(SUM(points_added),0) s FROM loyalty_history WHERE MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['s'];
$lp_year  = $conn->query("SELECT COALESCE(SUM(points_added),0) s FROM loyalty_history WHERE YEAR(created_at)=YEAR(CURDATE())")->fetch_assoc()['s'];
$lp_period = $_GET['lp_period'] ?? 'all';
$lp_where = '';
if ($lp_period==='today') $lp_where="WHERE DATE(lh.created_at)=CURDATE()";
elseif ($lp_period==='week')  $lp_where="WHERE YEARWEEK(lh.created_at,1)=YEARWEEK(CURDATE(),1)";
elseif ($lp_period==='month') $lp_where="WHERE MONTH(lh.created_at)=MONTH(CURDATE()) AND YEAR(lh.created_at)=YEAR(CURDATE())";
elseif ($lp_period==='year')  $lp_where="WHERE YEAR(lh.created_at)=YEAR(CURDATE())";
$users   = $conn->query("SELECT id, name, loyalty_points FROM users WHERE email NOT LIKE '%@walkin.local' ORDER BY loyalty_points DESC");
$history = $conn->query("SELECT lh.*, u.name FROM loyalty_history lh JOIN users u ON lh.user_id=u.id $lp_where ORDER BY lh.created_at DESC LIMIT 100");

$sr_period = $_GET['period'] ?? 'month';
$from = $_GET['from'] ?? '';
$to   = $_GET['to']   ?? '';
if ($from && $to)             $where_date = "DATE(o.created_at) BETWEEN '$from' AND '$to'";
elseif ($sr_period==='today') $where_date = "DATE(o.created_at)=CURDATE()";
elseif ($sr_period==='week')  $where_date = "YEARWEEK(o.created_at,1)=YEARWEEK(CURDATE(),1)";
elseif ($sr_period==='month') $where_date = "MONTH(o.created_at)=MONTH(CURDATE()) AND YEAR(o.created_at)=YEAR(CURDATE())";
elseif ($sr_period==='year')  $where_date = "YEAR(o.created_at)=YEAR(CURDATE())";
else                          $where_date = "1=1";
$wd = "o.status='delivered' AND $where_date";

$rev_total    = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders o WHERE $wd AND price>0")->fetch_assoc()['s'];
$ord_total    = $conn->query("SELECT COUNT(*) c FROM orders o WHERE $wd")->fetch_assoc()['c'];
$avg_order    = $ord_total > 0 ? round($rev_total/$ord_total,2) : 0;
$walkin_count = $conn->query("SELECT COUNT(*) c FROM orders o JOIN users u ON o.user_id=u.id WHERE $wd AND u.email LIKE '%@walkin.local'")->fetch_assoc()['c'];
$online_count = $conn->query("SELECT COUNT(*) c FROM orders o JOIN users u ON o.user_id=u.id WHERE $wd AND u.email NOT LIKE '%@walkin.local'")->fetch_assoc()['c'];
$rev_today_q  = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE status='delivered' AND DATE(created_at)=CURDATE() AND price>0")->fetch_assoc()['s'];
$rev_week_q   = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE status='delivered' AND YEARWEEK(created_at,1)=YEARWEEK(CURDATE(),1) AND price>0")->fetch_assoc()['s'];
$rev_month_q  = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE status='delivered' AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) AND price>0")->fetch_assoc()['s'];
$rev_alltime  = $conn->query("SELECT COALESCE(SUM(price),0) s FROM orders WHERE status='delivered' AND price>0")->fetch_assoc()['s'];
$by_service   = $conn->query("SELECT service_type, COUNT(*) cnt, COALESCE(SUM(price),0) rev FROM orders o WHERE $wd AND price>0 GROUP BY service_type ORDER BY rev DESC");

if ($from && $to) {
    $daily = $conn->query("SELECT DATE(created_at) d, COALESCE(SUM(price),0) rev, COUNT(*) cnt FROM orders WHERE status='delivered' AND DATE(created_at) BETWEEN '$from' AND '$to' AND price>0 GROUP BY DATE(created_at) ORDER BY d ASC");
} else {
    $daily = $conn->query("SELECT DATE(created_at) d, COALESCE(SUM(price),0) rev, COUNT(*) cnt FROM orders WHERE status='delivered' AND created_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) AND price>0 GROUP BY DATE(created_at) ORDER BY d ASC");
}
$daily_rows=[]; while($r=$daily->fetch_assoc()) $daily_rows[]=$r;
$date_map=[]; foreach($daily_rows as $r) $date_map[$r['d']]=$r;
$max_rev = max(array_column($daily_rows,'rev') ?: [1]);
$dow          = $conn->query("SELECT DAYNAME(created_at) dow, COUNT(*) cnt FROM orders WHERE status='delivered' GROUP BY dow ORDER BY cnt DESC LIMIT 1")->fetch_assoc();
$top_service  = $conn->query("SELECT service_type, COUNT(*) cnt FROM orders WHERE status='delivered' GROUP BY service_type ORDER BY cnt DESC LIMIT 1")->fetch_assoc();
$rf_service   = $_GET['service'] ?? '';
$extra_where  = $rf_service ? " AND o.service_type='".$conn->real_escape_string($rf_service)."'" : '';
$orders       = $conn->query("SELECT o.*, u.name, (u.email LIKE '%@walkin.local') AS is_walkin FROM orders o JOIN users u ON o.user_id=u.id WHERE $wd $extra_where ORDER BY o.created_at DESC LIMIT 300");
$services     = $conn->query("SELECT DISTINCT service_type FROM orders WHERE status='delivered' ORDER BY service_type");
$order_rows=[]; while($r=$orders->fetch_assoc()) $order_rows[]=$r;
$rw = ($from&&$to) ? "DATE(lh.created_at) BETWEEN '$from' AND '$to'"
    : ($sr_period==='today' ? "DATE(lh.created_at)=CURDATE()"
    : ($sr_period==='week'  ? "YEARWEEK(lh.created_at,1)=YEARWEEK(CURDATE(),1)"
    : ($sr_period==='month' ? "MONTH(lh.created_at)=MONTH(CURDATE()) AND YEAR(lh.created_at)=YEAR(CURDATE())"
    : ($sr_period==='year'  ? "YEAR(lh.created_at)=YEAR(CURDATE())" : "1=1"))));
$redemptions  = $conn->query("SELECT lh.*, u.name, u.phone FROM loyalty_history lh JOIN users u ON lh.user_id=u.id WHERE lh.points_used>0 AND $rw ORDER BY lh.created_at DESC LIMIT 300");
$redeem_rows=[]; while($r=$redemptions->fetch_assoc()) $redeem_rows[]=$r;
$total_pts_redeemed = array_sum(array_column($redeem_rows,'points_used'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Loyalty &amp; Sales Report – Admin</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    .tab-switcher { display:flex;background:#f1f5f9;border-radius:14px;padding:4px;margin-bottom:24px;gap:4px;max-width:400px; }
    .tab-btn { flex:1;text-align:center;padding:10px 0;border-radius:11px;font-size:.9rem;font-weight:700;text-decoration:none;color:#64748b;display:flex;align-items:center;justify-content:center;gap:6px;transition:all .2s; }
    .tab-btn.active { background:#1d6fce;color:#fff;box-shadow:0 2px 10px rgba(29,111,206,.3); }
    .sum-grid { display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px; }
    .sum-card { background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:18px 16px 14px;box-shadow:0 1px 4px rgba(0,0,0,.06); }
    .sum-card .sc-lbl { font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin-bottom:6px; }
    .sum-card .sc-num { font-size:2rem;font-weight:900;line-height:1;margin-bottom:2px; }
    .sum-card .sc-sub { font-size:.72rem;color:#94a3b8; }
    .report-grid { display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px; }
    .report-card { border-radius:18px;padding:22px 18px;color:#fff;position:relative;overflow:hidden;box-shadow:0 6px 20px rgba(0,0,0,.12);transition:transform .18s; }
    .report-card:hover { transform:translateY(-3px); }
    .report-card::before { content:'';position:absolute;top:-30px;right:-30px;width:110px;height:110px;border-radius:50%;background:rgba(255,255,255,.12); }
    .report-card::after  { content:'';position:absolute;bottom:-40px;right:20px;width:130px;height:130px;border-radius:50%;background:rgba(255,255,255,.08); }
    .report-card.green  { background:linear-gradient(135deg,#16a34a,#22c55e); }
    .report-card.blue   { background:linear-gradient(135deg,#2563eb,#38bdf8); }
    .report-card.orange { background:linear-gradient(135deg,#f97316,#fb923c); }
    .report-card.purple { background:linear-gradient(135deg,#7c3aed,#a78bfa); }
    .rc-lbl { font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;opacity:.85;margin-bottom:8px;position:relative;z-index:1; }
    .rc-num { font-size:2.2rem;font-weight:900;line-height:1;position:relative;z-index:1; }
    .rc-sub { font-size:.72rem;opacity:.8;margin-top:6px;position:relative;z-index:1; }
    .quick-row { display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px; }
    .quick-box { background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:14px 16px;box-shadow:0 1px 4px rgba(0,0,0,.06);text-align:center; }
    .quick-box .qb-lbl { font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin-bottom:6px; }
    .quick-box .qb-num { font-size:1.5rem;font-weight:900; }
    .period-tabs { display:flex;gap:6px;flex-wrap:wrap;margin-bottom:18px; }
    .period-tab { padding:8px 18px;border-radius:20px;font-size:.8rem;font-weight:700;text-decoration:none;border:1px solid #e2e8f0;color:#64748b;background:#fff;transition:all .15s; }
    .period-tab.active { background:#2563eb;color:#fff;border-color:#2563eb; }
    .bar-chart { display:flex;align-items:flex-end;gap:4px;height:120px; }
    .bar-col { display:flex;flex-direction:column;align-items:center;flex:1;height:100%;justify-content:flex-end;gap:2px; }
    .bar-fill { width:100%;border-radius:5px 5px 0 0;min-height:4px; }
    .bar-lbl { font-size:.48rem;color:#94a3b8;white-space:nowrap;transform:rotate(-45deg);transform-origin:top right;margin-top:2px; }
    .bar-amt { font-size:.52rem;font-weight:700;color:#334155; }
    .svc-bar-wrap { margin-bottom:10px; }
    .svc-bar-top { display:flex;justify-content:space-between;font-size:.8rem;margin-bottom:4px; }
    .svc-bar { background:#f1f5f9;border-radius:4px;height:8px;overflow:hidden; }
    .svc-bar-fill { height:100%;background:linear-gradient(90deg,#2563eb,#0891b2);border-radius:4px; }
    .insights { display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px; }
    .insight-box { background:#fff;border-radius:14px;border:1px solid #e2e8f0;padding:18px 20px;box-shadow:0 1px 4px rgba(0,0,0,.06); }
    .insight-box h4 { font-size:.8rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px;margin-bottom:12px; }
    @media(max-width:900px){ .sum-grid,.report-grid,.quick-row{ grid-template-columns:repeat(2,1fr); } .insights{ grid-template-columns:1fr; } }
    @media print { .no-print{display:none!important;} body{background:#fff;} }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
      <div>
        <div class="page-title">🏅 Loyalty &amp; Sales Report</div>
        <div class="page-subtitle">Manage loyalty points and monitor laundry income.</div>
      </div>
      <?php if($tab==='sales'): ?>
      <div style="display:flex;gap:8px;" class="no-print">
        <button onclick="window.print()" style="padding:10px 20px;background:#2563eb;color:#fff;border:none;border-radius:10px;font-weight:700;font-size:.85rem;cursor:pointer;">🖨️ Print</button>
        <button onclick="window.print()" style="padding:10px 20px;background:#16a34a;color:#fff;border:none;border-radius:10px;font-weight:700;font-size:.85rem;cursor:pointer;">📥 Export PDF</button>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($msg): ?><div class="alert success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    
    <div style="display:flex;gap:12px;margin-bottom:24px;" class="no-print">
      <a href="loyalty.php?tab=loyalty"
        style="display:flex;align-items:center;gap:8px;padding:12px 28px;border-radius:12px;font-size:.95rem;font-weight:800;text-decoration:none;border:2px solid <?= $tab==='loyalty'?'#2563eb':'#e2e8f0' ?>;background:<?= $tab==='loyalty'?'#2563eb':'#fff' ?>;color:<?= $tab==='loyalty'?'#fff':'#64748b' ?>;box-shadow:<?= $tab==='loyalty'?'0 4px 14px rgba(37,99,235,.3)':'none' ?>;transition:all .2s;">
        🏅 Loyalty Points
      </a>
      <a href="loyalty.php?tab=sales"
        style="display:flex;align-items:center;gap:8px;padding:12px 28px;border-radius:12px;font-size:.95rem;font-weight:800;text-decoration:none;border:2px solid <?= $tab==='sales'?'#16a34a':'#e2e8f0' ?>;background:<?= $tab==='sales'?'#16a34a':'#fff' ?>;color:<?= $tab==='sales'?'#fff':'#64748b' ?>;box-shadow:<?= $tab==='sales'?'0 4px 14px rgba(22,163,74,.3)':'none' ?>;transition:all .2s;">
        📊 Sales Report
      </a>
    </div>

    <?php if ($tab === 'loyalty'): ?>
    
    <div class="sum-grid">
      <div class="sum-card" style="border-top:4px solid #f97316;"><div class="sc-lbl">Today</div><div class="sc-num" style="color:#f97316;"><?= number_format($lp_today) ?></div><div class="sc-sub">points earned</div></div>
      <div class="sum-card" style="border-top:4px solid #3b82f6;"><div class="sc-lbl">This Week</div><div class="sc-num" style="color:#3b82f6;"><?= number_format($lp_week) ?></div><div class="sc-sub">points earned</div></div>
      <div class="sum-card" style="border-top:4px solid #8b5cf6;"><div class="sc-lbl">This Month</div><div class="sc-num" style="color:#8b5cf6;"><?= number_format($lp_month) ?></div><div class="sc-sub">points earned</div></div>
      <div class="sum-card" style="border-top:4px solid #16a34a;"><div class="sc-lbl">This Year</div><div class="sc-num" style="color:#16a34a;"><?= number_format($lp_year) ?></div><div class="sc-sub">points earned</div></div>
    </div>

    
    <div class="card" id="history">
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
        <h3>📜 Points History</h3>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
          <?php foreach(['all'=>'All Time','today'=>'Today','week'=>'This Week','month'=>'This Month','year'=>'This Year'] as $k=>$l):
            $a=$lp_period===$k; ?>
          <a href="loyalty.php?tab=loyalty&lp_period=<?= $k ?>#history" style="padding:6px 14px;border-radius:20px;font-size:.75rem;font-weight:700;text-decoration:none;background:<?= $a?'#2563eb':'#f1f5f9' ?>;color:<?= $a?'#fff':'#64748b' ?>;border:1px solid <?= $a?'#2563eb':'#e2e8f0' ?>;"><?= $l ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php $rows=[]; while($h=$history->fetch_assoc()) $rows[]=$h;
      $grouped=[]; foreach($rows as $h){ $d=date('Y-m-d',strtotime($h['created_at'])); $grouped[$d][]=$h; } ?>
      <?php if(empty($rows)): ?><p style="color:#888;font-size:.85rem;">No history found.</p>
      <?php else: ?><div class="table-wrap">
      <?php foreach($grouped as $date=>$items):
        $dayTotal=array_sum(array_column($items,'points_added'));
        if($date===date('Y-m-d')) $dl='📅 Today — '.date('F d, Y',strtotime($date));
        elseif($date===date('Y-m-d',strtotime('-1 day'))) $dl='⬅️ Yesterday — '.date('F d, Y',strtotime($date));
        else $dl='🗓️ '.date('F d, Y',strtotime($date)); ?>
        <div style="display:flex;align-items:center;justify-content:space-between;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 16px;margin:12px 0 4px;">
          <span style="font-weight:700;font-size:.85rem;color:#334155;"><?= $dl ?></span>
          <span style="font-size:.8rem;font-weight:800;color:#16a34a;background:#f0fdf4;padding:4px 12px;border-radius:20px;border:1px solid #bbf7d0;">+<?= number_format($dayTotal) ?> pts</span>
        </div>
        <table><thead><tr><th>Time</th><th>Customer</th><th>Note</th><th>Used</th><th>Added</th></tr></thead><tbody>
        <?php foreach($items as $h): ?>
          <tr>
            <td style="color:#64748b;"><?= date('g:i A',strtotime($h['created_at'])) ?></td>
            <td><?= htmlspecialchars($h['name']) ?></td>
            <td><?= htmlspecialchars($h['note']??'—') ?></td>
            <td><?= $h['points_used']>0?'<span class="points-minus">-'.$h['points_used'].'</span>':'—' ?></td>
            <td><?= $h['points_added']>0?'<span class="points-plus">+'.$h['points_added'].'</span>':'—' ?></td>
          </tr>
        <?php endforeach; ?></tbody></table>
      <?php endforeach; ?></div><?php endif; ?>
    </div>

    
    <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start;margin-top:20px;">
      <div class="card" style="min-width:280px;max-width:340px;">
        <h3>⚙️ Adjust Points</h3>
        <form method="POST" style="margin-top:12px;">
          <div class="form-group"><label>Customer</label>
            <select name="user_id" required>
              <?php $users->data_seek(0); while($u=$users->fetch_assoc()): ?>
              <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name']) ?> (<?= $u['loyalty_points'] ?> pts)</option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="form-group"><label>Points</label><input type="number" name="points" min="1" max="9999" required placeholder="10"/></div>
          <div class="form-group"><label>Action</label>
            <select name="type"><option value="add">Add Points</option><option value="deduct">Deduct Points</option></select>
          </div>
          <div class="form-group"><label>Note</label><input type="text" name="note" placeholder="e.g. Promo redemption"/></div>
          <button type="submit" class="btn-full teal">Apply</button>
        </form>
      </div>
      <div class="card" style="flex:1;min-width:260px;">
        <h3>🏆 Points Leaderboard</h3>
        <table><thead><tr><th>Rank</th><th>Customer</th><th>Points</th></tr></thead><tbody>
        <?php $users->data_seek(0); $rank=1; while($u=$users->fetch_assoc()): ?>
          <tr>
            <td><?= $rank===1?'🥇':($rank===2?'🥈':($rank===3?'🥉':$rank)) ?><?php $rank++; ?></td>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td><span class="points-plus"><?= $u['loyalty_points'] ?> pts</span></td>
          </tr>
        <?php endwhile; ?></tbody></table>
      </div>
    </div>

    <?php else: ?>
    

    
    <div class="period-tabs no-print">
      <?php foreach(['today'=>'Today','week'=>'This Week','month'=>'This Month','year'=>'This Year','all'=>'All Time'] as $k=>$l): ?>
        <a href="loyalty.php?tab=sales&period=<?= $k ?>" class="period-tab <?= $sr_period===$k&&!$from?'active':'' ?>"><?= $l ?></a>
      <?php endforeach; ?>
      <form method="GET" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
        <input type="hidden" name="tab" value="sales"/>
        <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" style="padding:6px 10px;border:1px solid #e2e8f0;border-radius:8px;font-size:.8rem;"/>
        <span style="font-size:.8rem;font-weight:700;color:#64748b;">to</span>
        <input type="date" name="to"   value="<?= htmlspecialchars($to) ?>"   style="padding:6px 10px;border:1px solid #e2e8f0;border-radius:8px;font-size:.8rem;"/>
        <button type="submit" style="padding:7px 14px;background:#0891b2;color:#fff;border:none;border-radius:8px;font-size:.8rem;font-weight:700;cursor:pointer;">Go</button>
        <?php if($from): ?><a href="loyalty.php?tab=sales" style="padding:7px 10px;background:#f1f5f9;color:#64748b;border-radius:8px;font-size:.8rem;font-weight:700;text-decoration:none;">✕</a><?php endif; ?>
      </form>
    </div>

    
    <div class="quick-row">
      <div class="quick-box"><div class="qb-lbl">Today</div><div class="qb-num" style="color:#f97316;">₱<?= number_format($rev_today_q,2) ?></div></div>
      <div class="quick-box"><div class="qb-lbl">This Week</div><div class="qb-num" style="color:#2563eb;">₱<?= number_format($rev_week_q,2) ?></div></div>
      <div class="quick-box"><div class="qb-lbl">This Month</div><div class="qb-num" style="color:#7c3aed;">₱<?= number_format($rev_month_q,2) ?></div></div>
      <div class="quick-box"><div class="qb-lbl">All Time</div><div class="qb-num" style="color:#16a34a;">₱<?= number_format($rev_alltime,2) ?></div></div>
    </div>

    
    <div class="report-grid">
      <div class="report-card green"><div class="rc-lbl">Total Revenue</div><div class="rc-num">₱<?= number_format($rev_total,2) ?></div><div class="rc-sub">from delivered orders</div></div>
      <div class="report-card blue"><div class="rc-lbl">Total Orders</div><div class="rc-num"><?= $ord_total ?></div><div class="rc-sub">completed orders</div></div>
      <div class="report-card orange"><div class="rc-lbl">Avg Order Value</div><div class="rc-num">₱<?= number_format($avg_order,2) ?></div><div class="rc-sub">per order</div></div>
      <div class="report-card purple"><div class="rc-lbl">Walk-in / Online</div><div class="rc-num"><?= $walkin_count ?> / <?= $online_count ?></div><div class="rc-sub">walk-in / online</div></div>
    </div>

    
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:20px;">
      <div class="card">
        <h3 style="margin-bottom:16px;">📈 Daily Revenue — <?= ($from && $to) ? date('M d, Y', strtotime($from)) . ' to ' . date('M d, Y', strtotime($to)) : 'Last 30 Days' ?></h3>
        <div class="bar-chart">
          <?php
          
          if ($from && $to) {
              $start = strtotime($from);
              $end   = strtotime($to);
              $days  = [];
              for ($ts = $start; $ts <= $end; $ts += 86400) $days[] = date('Y-m-d', $ts);
          } else {
              $days = [];
              for ($i = 29; $i >= 0; $i--) $days[] = date('Y-m-d', strtotime("-{$i} days"));
          }
          foreach($days as $d):
            $rev = $date_map[$d]['rev'] ?? 0;
            $pct = $max_rev > 0 ? ($rev/$max_rev*100) : 0;
            $it  = ($d === date('Y-m-d'));
          ?>
          <div class="bar-col" title="<?= date('M d',strtotime($d)) ?>: ₱<?= number_format($rev,2) ?>">
            <?php if($rev>0): ?><div class="bar-amt">₱<?= $rev>=1000?round($rev/1000,1).'k':number_format($rev) ?></div><?php endif; ?>
            <div class="bar-fill" style="height:<?= max(4,$pct) ?>%;background:<?= $it?'#f97316':'#2563eb' ?>;opacity:<?= $rev>0?'1':'.15' ?>;"></div>
            <div class="bar-lbl"><?= date('M d',strtotime($d)) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="card">
        <h3 style="margin-bottom:14px;">🧺 Revenue by Service</h3>
        <?php $svc_rows=[]; while($s=$by_service->fetch_assoc()) $svc_rows[]=$s;
        $ms=max(array_column($svc_rows,'rev')??[1]);
        foreach($svc_rows as $s): ?>
        <div class="svc-bar-wrap">
          <div class="svc-bar-top"><span style="font-weight:600;color:#334155;"><?= htmlspecialchars($s['service_type']??'N/A') ?></span><span style="font-weight:800;">₱<?= number_format($s['rev'],2) ?></span></div>
          <div class="svc-bar"><div class="svc-bar-fill" style="width:<?= $ms>0?min(100,$s['rev']/$ms*100):0 ?>%;"></div></div>
          <div style="font-size:.65rem;color:#94a3b8;margin-top:2px;"><?= $s['cnt'] ?> orders</div>
        </div>
        <?php endforeach; ?>
        <?php if(empty($svc_rows)): ?><p style="color:#94a3b8;font-size:.82rem;">No data yet.</p><?php endif; ?>
      </div>
    </div>

    
    <div class="insights">
      <div class="insight-box"><h4>💡 Busiest Day</h4>
        <?php if($dow): ?><div style="font-size:1.6rem;font-weight:900;color:#2563eb;"><?= htmlspecialchars($dow['dow']) ?></div><div style="font-size:.8rem;color:#64748b;margin-top:4px;"><?= $dow['cnt'] ?> total orders</div>
        <?php else: ?><div style="color:#94a3b8;font-size:.82rem;">Not enough data.</div><?php endif; ?>
      </div>
      <div class="insight-box"><h4>🏆 Most Popular Service</h4>
        <?php if($top_service): ?><div style="font-size:1.2rem;font-weight:900;color:#7c3aed;"><?= htmlspecialchars($top_service['service_type']) ?></div><div style="font-size:.8rem;color:#64748b;margin-top:4px;"><?= $top_service['cnt'] ?> orders</div>
        <?php else: ?><div style="color:#94a3b8;font-size:.82rem;">Not enough data.</div><?php endif; ?>
      </div>
    </div>

    
    <div class="card" style="padding:0;overflow:hidden;margin-bottom:20px;">
      <div style="padding:16px 20px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <h3>📋 Order Details</h3>
        <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;" class="no-print">
          <input type="hidden" name="tab" value="sales"/>
          <input type="hidden" name="period" value="<?= htmlspecialchars($sr_period) ?>"/>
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
      <div style="padding:10px 20px;background:#f0fdf4;border-bottom:1px solid #e2e8f0;display:flex;gap:16px;flex-wrap:wrap;">
        <span style="font-size:.82rem;">Revenue: <strong style="color:#15803d;">₱<?= number_format(array_sum(array_column($order_rows,'price')),2) ?></strong></span>
        <span style="font-size:.82rem;">Orders: <strong style="color:#1d4ed8;"><?= count($order_rows) ?></strong></span>
      </div>
      <div style="overflow-x:auto;"><table>
        <thead><tr><th>
        <tbody>
        <?php foreach($order_rows as $o): ?>
          <tr>
            <td style="color:#64748b;font-weight:600;">#<?= $o['id'] ?></td>
            <td style="white-space:nowrap;color:#64748b;"><?= date('M d, Y',strtotime($o['created_at'])) ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($o['name']) ?><?php if($o['is_walkin']): ?><span style="font-size:.62rem;background:#fef9c3;color:#a16207;border:1px solid #fde68a;border-radius:6px;padding:1px 6px;margin-left:4px;font-weight:700;">Walk-in</span><?php endif; ?></td>
            <td><?= htmlspecialchars($o['service_type']??'—') ?></td>
            <td><?= htmlspecialchars($o['kg_load']??'—') ?></td>
            <td style="font-weight:700;color:#15803d;"><?= $o['price']>0?'₱'.number_format($o['price'],2):'—' ?></td>
            <td><?= $o['points_earned']>0?'<span class="points-plus">+'.$o['points_earned'].'</span>':'—' ?></td>
            <td><span style="font-size:.72rem;color:<?= $o['is_walkin']?'#92400e':'#1d4ed8' ?>;"><?= $o['is_walkin']?'Walk-in':'Online' ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?><p style="padding:20px;color:#94a3b8;">No orders found.</p><?php endif; ?>
    </div>

    
    <div class="card" style="padding:0;overflow:hidden;">
      <div style="padding:16px 20px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <h3>🧾 Redemption Records</h3>
        <div style="background:#fff0f0;border:1px solid #fca5a5;border-radius:10px;padding:8px 16px;font-size:.82rem;">
          Total Redeemed: <strong style="color:#dc2626;"><?= number_format($total_pts_redeemed) ?> pts</strong> &nbsp;•&nbsp; <?= count($redeem_rows) ?> redemptions
        </div>
      </div>
      <?php if(!empty($redeem_rows)): ?>
      <div style="overflow-x:auto;"><table>
        <thead><tr><th>Receipt 
        <tbody>
        <?php foreach($redeem_rows as $r): ?>
          <tr>
            <td style="font-weight:700;color:#64748b;">RD-<?= str_pad($r['id'],6,'0',STR_PAD_LEFT) ?></td>
            <td style="white-space:nowrap;color:#64748b;"><?= date('M d, Y g:i A',strtotime($r['created_at'])) ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($r['name']) ?></td>
            <td><?= htmlspecialchars($r['phone']??'—') ?></td>
            <td><?= htmlspecialchars($r['note']??'—') ?></td>
            <td><span class="points-minus">-<?= $r['points_used'] ?> pts</span></td>
            <td><a href="redemption-print.php?id=<?= $r['id'] ?>" target="_blank" style="display:inline-flex;align-items:center;gap:5px;padding:6px 12px;background:#1d6fce;color:#fff;border-radius:8px;font-size:.75rem;font-weight:700;text-decoration:none;">🖨️ Print</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?><p style="padding:20px;color:#94a3b8;">No redemptions found.</p><?php endif; ?>
    </div>

    <?php endif; ?>
  </div>
</div>
</body>
</html>
