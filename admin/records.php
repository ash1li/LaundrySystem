<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'all'; 

$where = '1';

$where .= " AND u.email NOT LIKE '%@walkin.local'";
if ($search) {
    $s = $conn->real_escape_string($search);
    $where .= " AND (u.name LIKE '%$s%' OR u.email LIKE '%$s%' OR u.phone LIKE '%$s%' OR u.qr_code LIKE '%$s%')";
}

$order = 'u.created_at DESC';
if ($filter === 'top')    $order = 'u.loyalty_points DESC';
if ($filter === 'active') $order = 'last_order DESC';

$customers = $conn->query("
  SELECT u.*,
    (SELECT COUNT(*) FROM orders WHERE user_id=u.id) total_orders,
    (SELECT MAX(created_at) FROM orders WHERE user_id=u.id) last_order,
    (SELECT SUM(points_added) FROM loyalty_history WHERE user_id=u.id) total_earned
  FROM users u
  WHERE $where
  ORDER BY $order
");

$total_customers = $conn->query("SELECT COUNT(*) c FROM users WHERE email NOT LIKE '%@walkin.local'")->fetch_assoc()['c'];
$total_pts_issued = $conn->query("SELECT SUM(loyalty_points) s FROM users WHERE email NOT LIKE '%@walkin.local'")->fetch_assoc()['s'];
$total_orders_all = $conn->query("SELECT COUNT(*) c FROM orders")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="30"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Customer Records – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    .search-bar {
      display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; align-items: center;
    }
    .search-bar input {
      flex: 1; min-width: 200px; padding: 10px 14px;
      border: 1.5px solid #e2e8f0; border-radius: 10px; font-size: 0.88rem; outline: none;
    }
    .filter-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .filter-tab {
      padding: 6px 16px; border-radius: 20px; font-size: 0.78rem; font-weight: 700;
      border: 1.5px solid #e2e8f0; text-decoration: none; color: #334155; background: #fff;
    }
    .filter-tab.active { background: var(--blue); color: #fff; border-color: var(--blue); }

    .cust-row { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 14px 0; border-bottom: 1px solid #e2e8f0; }
    .cust-row:last-child { border-bottom: none; }
    .cust-ava {
      width: 44px; height: 44px; border-radius: 50%;
      background: var(--blue-light); display: flex; align-items: center;
      justify-content: center; font-size: 1.3rem; flex-shrink: 0;
    }
    .cust-details { flex: 1; min-width: 160px; }
    .cust-details .cn { font-weight: 700; font-size: 0.92rem; color: #0f172a; }
    .cust-details .cm { font-size: 0.74rem; color: var(--gray); margin-top: 2px; line-height: 1.6; }
    .cust-pts-badge {
      background: var(--teal-light); color: var(--teal);
      border-radius: 20px; padding: 5px 14px;
      font-size: 0.82rem; font-weight: 800; white-space: nowrap;
    }
    .cust-actions { display: flex; gap: 6px; flex-wrap: wrap; }

    
    .modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:300; align-items:flex-start; justify-content:center; padding:16px; overflow-y:auto; }
    .modal-bg.show { display:flex; }
    .modal-box { background:#fff; border-radius:16px; padding:24px; width:100%; max-width:600px; margin-top:40px; }
    .modal-close { float:right; background:none; border:none; font-size:1.3rem; cursor:pointer; color:#64748b; }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">

    <div class="page-title">👥 Customer Records</div>
    <div class="page-subtitle">All registered loyalty card members — search, filter, and view history.</div>

    
    <div class="stats-grid" style="margin-bottom:20px;">
      <div class="stat-card teal">
        <span class="stat-icon">👥</span>
        <div><div class="stat-num"><?= $total_customers ?></div><div class="stat-lbl">Total Members</div></div>
      </div>
      <div class="stat-card green">
        <span class="stat-icon">🏅</span>
        <div><div class="stat-num"><?= $total_pts_issued ?? 0 ?></div><div class="stat-lbl">Total Points Held</div></div>
      </div>
      <div class="stat-card">
        <span class="stat-icon">📦</span>
        <div><div class="stat-num"><?= $total_orders_all ?></div><div class="stat-lbl">Total Orders</div></div>
      </div>
    </div>

    
    <form method="GET" class="search-bar">
      <input type="text" name="search" placeholder="🔍 Search by name, email, phone, or QR code…" value="<?= htmlspecialchars($search) ?>"/>
      <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>"/>
      <button type="submit" class="btn primary">Search</button>
      <?php if ($search): ?><a href="records.php" class="btn" style="background:#e0e0e0;color:#333;">Clear</a><?php endif; ?>
    </form>

    <div class="filter-tabs">
      <a href="records.php?filter=all&search=<?= urlencode($search) ?>" class="filter-tab <?= $filter==='all'?'active':'' ?>">All Members</a>
      <a href="records.php?filter=top&search=<?= urlencode($search) ?>" class="filter-tab <?= $filter==='top'?'active':'' ?>">🏆 Top Points</a>
      <a href="records.php?filter=active&search=<?= urlencode($search) ?>" class="filter-tab <?= $filter==='active'?'active':'' ?>">🔥 Most Active</a>
    </div>

    
    <div class="card">
      <?php if ($customers->num_rows === 0): ?>
        <p style="color:#888;font-size:0.85rem;">No customers found<?= $search ? ' for "'.htmlspecialchars($search).'"' : '' ?>.</p>
      <?php else: ?>
        <?php while($c = $customers->fetch_assoc()): ?>
        <div class="cust-row">
          <div class="cust-ava">👤</div>
          <div class="cust-details">
            <div class="cn"><?= htmlspecialchars($c['name']) ?></div>
            <div class="cm">
              📧 <?= htmlspecialchars($c['email']) ?>
              &nbsp;|&nbsp; 📞 <?= htmlspecialchars($c['phone'] ?? 'N/A') ?><br>
              🪪 <code style="font-size:0.7rem;background:#f5f5f5;padding:1px 5px;border-radius:3px;"><?= htmlspecialchars($c['qr_code']) ?></code>
              &nbsp;|&nbsp; 📦 <?= $c['total_orders'] ?> orders
              &nbsp;|&nbsp; 🗓️ Joined <?= date('M d, Y', strtotime($c['created_at'])) ?>
            </div>
          </div>
          <div class="cust-pts-badge">🏅 <?= $c['loyalty_points'] ?> pts</div>
          <div class="cust-actions">
            <a href="scanner.php?qr=<?= urlencode($c['qr_code']) ?>" class="btn sm primary">📷 Scan</a>
            <button class="btn sm teal" onclick="loadHistory(<?= $c['id'] ?>, '<?= addslashes(htmlspecialchars($c['name'])) ?>')">📜 History</button>
          </div>
        </div>
        <?php endwhile; ?>
      <?php endif; ?>
    </div>

    
    <div class="modal-bg" id="hist-modal">
      <div class="modal-box">
        <button class="modal-close" onclick="closeHist()">✕</button>
        <h3 id="hist-title" style="font-size:1rem;font-weight:800;margin-bottom:14px;color:#1a1a2e;">Points History</h3>
        <div id="hist-body" style="min-height:80px;">
          <p style="color:#888;text-align:center;padding:20px;">Loading…</p>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
function loadHistory(uid, name) {
  document.getElementById('hist-title').textContent = '📜 ' + name + ' — Points History';
  document.getElementById('hist-body').innerHTML = '<p style="color:#888;text-align:center;padding:20px;">Loading…</p>';
  document.getElementById('hist-modal').classList.add('show');

  fetch('ajax-history.php?uid=' + uid)
    .then(r => r.text())
    .then(html => { document.getElementById('hist-body').innerHTML = html; });
}
function closeHist() {
  document.getElementById('hist-modal').classList.remove('show');
}
document.getElementById('hist-modal').addEventListener('click', function(e){
  if (e.target === this) closeHist();
});
</script>
</body>
</html>
