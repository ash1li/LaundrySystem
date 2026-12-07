<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

try {
    if ($conn->query("SHOW COLUMNS FROM users LIKE 'stamp_count'")->num_rows == 0)
        $conn->query("ALTER TABLE users ADD COLUMN stamp_count INT DEFAULT 0");
    if ($conn->query("SHOW COLUMNS FROM users LIKE 'stamp_redeemed'")->num_rows == 0)
        $conn->query("ALTER TABLE users ADD COLUMN stamp_redeemed TINYINT(1) DEFAULT 0");
} catch (Exception $e) {}

function fetchUser($conn, $field, $value) {
    $sql = $field === 'qr_code'
        ? "SELECT * FROM users WHERE qr_code=? LIMIT 1"
        : "SELECT * FROM users WHERE id=? LIMIT 1";
    $type = $field === 'id' ? 'i' : 's';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($type, $value);
    $stmt->execute();
    $stmt->store_result();
    $meta = $stmt->result_metadata();
    $fields = []; $data = [];
    while ($f = $meta->fetch_field()) { $fields[] = $f->name; $data[$f->name] = null; }
    $refs = []; foreach ($fields as $k) $refs[] = &$data[$k];
    call_user_func_array([$stmt, 'bind_result'], $refs);
    $row = $stmt->fetch() ? $data : null;
    $stmt->close();
    return $row;
}

$customer = null;
$msg = '';
$msg_type = 'success';

$qr_searched = trim($_GET['qr'] ?? '');
if ($qr_searched) {
    $customer = fetchUser($conn, 'qr_code', $qr_searched);
    if (!$customer) { $msg = 'No customer found for this QR code.'; $msg_type = 'error'; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auto_action'])) {
    $qr    = trim($_POST['qr_lookup'] ?? '');
    $pts   = intval($_POST['action_pts'] ?? 0);
    $type  = $_POST['action_type_pre'] ?? '';
    $note  = $conn->real_escape_string(trim($_POST['action_note_pre'] ?? 'Shop scan'));
    $price = floatval($_POST['action_price'] ?? 0);
    $auto_user = fetchUser($conn, 'qr_code', $qr);
    if ($auto_user && $pts > 0) {
        $uid = $auto_user['id'];
        if ($type === 'add') {
            $conn->query("UPDATE users SET loyalty_points = loyalty_points + $pts WHERE id = $uid");
            $lh = $conn->query("INSERT INTO loyalty_history (user_id, points_added, note) VALUES ($uid, $pts, '$note')");
            $lh_id = $conn->insert_id;
            
            try {
                $su = $conn->query("SELECT stamp_count, stamp_redeemed FROM users WHERE id=$uid")->fetch_assoc();
                if ($su && intval($su['stamp_redeemed']) == 0 && intval($su['stamp_count']) < 10) {
                    $conn->query("UPDATE users SET stamp_count = stamp_count + 1 WHERE id = $uid");
                }
            } catch (Exception $e) {}

            
            $order_id = null;
            if ($price > 0) {
                $svc = $conn->real_escape_string($note);
                $conn->query("INSERT INTO orders (user_id, service_type, status, price, points_earned, kg_load, created_at) VALUES ($uid, '$svc', 'delivered', $price, $pts, '', NOW())");
                $order_id = $conn->insert_id;
                
                $conn->query("UPDATE loyalty_history SET order_id=$order_id WHERE id=$lh_id");
            }

            
            $receipt_msg = "=== WASH RECEIPT ===\n"
                . "Customer: {$auto_user['name']}\n"
                . "Service: {$note}\n"
                . ($price > 0 ? "Price: P" . number_format($price, 2) . "\n" : "")
                . "Points Earned: +{$pts} pts\n"
                . "Date: " . date('M d, Y g:i A') . "\n"
                . ($order_id ? "Receipt #: WR-{$order_id}\n" : "")
                . "====================\n"
                . "Thank you for choosing JCK Laundry Shop!";
            $stmt_receipt = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'admin', ?)");
            $stmt_receipt->bind_param('is', $uid, $receipt_msg);
            $stmt_receipt->execute();

            $msg = "+$pts points added to {$auto_user['name']}!" . ($price > 0 ? " ₱{$price} recorded." : "") . " Receipt sent!";
        } elseif ($type === 'deduct') {
            $cur = $conn->query("SELECT loyalty_points FROM users WHERE id=$uid")->fetch_assoc()['loyalty_points'];
            if ($pts > $cur) {
                $msg = "Cannot deduct $pts pts — {$auto_user['name']} only has $cur pts.";
                $msg_type = 'error';
            } else {
                $conn->query("UPDATE users SET loyalty_points = loyalty_points - $pts WHERE id = $uid");
                $conn->query("INSERT INTO loyalty_history (user_id, points_used, note) VALUES ($uid, $pts, '$note')");
                $lh_id = $conn->insert_id;
                
                $receipt_msg = "=== REDEMPTION RECEIPT ===\n"
                    . "Customer: {$auto_user['name']}\n"
                    . "Redeemed: {$note}\n"
                    . "Points Used: -{$pts} pts\n"
                    . "Date: " . date('M d, Y g:i A') . "\n"
                    . "Receipt #: RD-{$lh_id}\n"
                    . "==========================\n"
                    . "Thank you for redeeming at JCK Laundry Shop!";
                $stmt_r = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'admin', ?)");
                $stmt_r->bind_param('is', $uid, $receipt_msg);
                $stmt_r->execute();
                $msg = "-$pts pts redeemed from {$auto_user['name']}. Receipt sent!";
            }
        }
        $customer    = fetchUser($conn, 'id', $uid);
        $qr_searched = $customer['qr_code'];
    } else {
        $msg = 'QR code not found.'; $msg_type = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_stamp'])) {
    try {
        $uid_stamp = intval($_POST['uid_stamp']);
        $su = fetchUser($conn, 'id', $uid_stamp);
        if ($su && intval($su['stamp_redeemed'] ?? 0) == 0 && intval($su['stamp_count'] ?? 0) < 10) {
            $conn->query("UPDATE users SET stamp_count = stamp_count + 1 WHERE id = $uid_stamp");
            $msg = "1 stamp added for " . htmlspecialchars($su['name']) . "!";
        } else {
            $msg = "Cannot add stamp: already at 10 or redeemed.";
            $msg_type = 'error';
        }
        $customer    = fetchUser($conn, 'id', $uid_stamp);
        $qr_searched = $customer['qr_code'];
    } catch (Exception $e) { $msg = 'Stamp error: ' . $e->getMessage(); $msg_type = 'error'; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redeem_stamp'])) {
    $uid_stamp = intval($_POST['uid_stamp']);
    $stamp_u = fetchUser($conn, 'id', $uid_stamp);
    if ($stamp_u && intval($stamp_u['stamp_count'] ?? 0) >= 10 && intval($stamp_u['stamp_redeemed'] ?? 0) == 0) {
        $conn->query("UPDATE users SET stamp_redeemed=1 WHERE id=$uid_stamp");
        $note_msg = "Congratulations! Your 10-stamp free wash has been redeemed! Thank you for your loyalty!";
        $stmt_n = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'admin', ?)");
        $stmt_n->bind_param('is', $uid_stamp, $note_msg);
        $stmt_n->execute();
        $msg = "Free wash stamp redeemed for " . htmlspecialchars($stamp_u['name']) . "!";
    }
    $customer    = fetchUser($conn, 'id', $uid_stamp);
    $qr_searched = $customer['qr_code'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    $uid     = intval($_POST['uid']);
    $pts     = intval($_POST['pts']);
    $note    = $conn->real_escape_string(trim($_POST['note'] ?? 'Shop scan'));
    $type    = $_POST['action_type'];
    $back_qr = $conn->real_escape_string($_POST['back_qr'] ?? '');
    if ($pts < 1) {
        $msg = 'Points must be at least 1.'; $msg_type = 'error';
    } elseif ($type === 'add') {
        $conn->query("UPDATE users SET loyalty_points = loyalty_points + $pts WHERE id = $uid");
        $conn->query("INSERT INTO loyalty_history (user_id, points_added, note) VALUES ($uid, $pts, '$note')");
        
        try {
            $su = $conn->query("SELECT stamp_count, stamp_redeemed FROM users WHERE id=$uid")->fetch_assoc();
            if ($su && intval($su['stamp_redeemed']) == 0 && intval($su['stamp_count']) < 10) {
                $conn->query("UPDATE users SET stamp_count = stamp_count + 1 WHERE id = $uid");
            }
        } catch (Exception $e) {}
        $msg = "+$pts points added successfully!";
    } elseif ($type === 'deduct') {
        $current = $conn->query("SELECT loyalty_points FROM users WHERE id=$uid")->fetch_assoc()['loyalty_points'];
        if ($pts > $current) {
            $msg = "Cannot deduct $pts pts — customer only has $current pts."; $msg_type = 'error';
        } else {
            $conn->query("UPDATE users SET loyalty_points = loyalty_points - $pts WHERE id = $uid");
            $conn->query("INSERT INTO loyalty_history (user_id, points_used, note) VALUES ($uid, $pts, '$note')");
            $lh_id2 = $conn->insert_id;
            $ruser = fetchUser($conn, 'id', $uid);
            
            $receipt_msg2 = "=== REDEMPTION RECEIPT ===\n"
                . "Customer: {$ruser['name']}\n"
                . "Redeemed: {$note}\n"
                . "Points Used: -{$pts} pts\n"
                . "Date: " . date('M d, Y g:i A') . "\n"
                . "Receipt #: RD-{$lh_id2}\n"
                . "==========================\n"
                . "Thank you for redeeming at JCK Laundry Shop!";
            $stmt_r2 = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'admin', ?)");
            $stmt_r2->bind_param('is', $uid, $receipt_msg2);
            $stmt_r2->execute();
            $msg = "-$pts points deducted. Receipt sent!";
        }
    }
    $customer    = fetchUser($conn, 'id', $uid);
    $qr_searched = $customer['qr_code'];
}

$history = [];
if ($customer) {
    $uid = $customer['id'];
    $res = $conn->query("SELECT lh.*, o.service_type FROM loyalty_history lh LEFT JOIN orders o ON lh.order_id = o.id WHERE lh.user_id = $uid ORDER BY lh.created_at DESC LIMIT 20");
    while ($row = $res->fetch_assoc()) $history[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>QR Scanner – LoyalWash Admin</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
  <style>
    .scanner-card { background:#fff; border-radius:14px; box-shadow:var(--shadow); padding:22px 20px; margin-bottom:20px; }
    .scanner-card h2 { font-size:1rem; font-weight:800; color:var(--blue); margin-bottom:14px; display:flex; align-items:center; gap:8px; }

    @keyframes popIn { from { transform:scale(.85); opacity:0; } to { transform:scale(1); opacity:1; } }

    .cam-wrap { position:relative; width:100%; max-width:420px; margin:0 auto; border-radius:16px; overflow:hidden; background:#000; aspect-ratio:1; }
    #cam-video { width:100%; height:100%; object-fit:cover; display:block; }
    .cam-frame { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; pointer-events:none; }
    .cam-box { width:62%; aspect-ratio:1; border:3px solid #fff; border-radius:12px; box-shadow:0 0 0 9999px rgba(0,0,0,.45); position:relative; }
    .cam-box::before,.cam-box::after,.cam-box span::before,.cam-box span::after { content:''; position:absolute; width:22px; height:22px; border-color:#26c6da; border-style:solid; }
    .cam-box::before    { top:-3px; left:-3px;    border-width:4px 0 0 4px; border-radius:6px 0 0 0; }
    .cam-box::after     { top:-3px; right:-3px;   border-width:4px 4px 0 0; border-radius:0 6px 0 0; }
    .cam-box span::before { bottom:-3px; left:-3px;  border-width:0 0 4px 4px; border-radius:0 0 0 6px; }
    .cam-box span::after  { bottom:-3px; right:-3px; border-width:0 4px 4px 0; border-radius:0 0 6px 0; }
    .scan-line { position:absolute; left:4px; right:4px; height:2px; background:linear-gradient(90deg,transparent,#26c6da,transparent); animation:scanMove 1.8s ease-in-out infinite; top:10%; }
    @keyframes scanMove { 0%,100%{top:10%;opacity:1} 50%{top:85%;opacity:1} }
    .cam-controls { display:flex; gap:10px; margin-top:12px; justify-content:center; flex-wrap:wrap; }
    .cam-btn { padding:10px 20px; border-radius:25px; border:none; font-size:0.85rem; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px; transition:opacity .2s; }
    .cam-btn.start { background:var(--blue); color:#fff; }
    .cam-btn.stop  { background:#e53935; color:#fff; }
    .cam-btn.flip  { background:#546e7a; color:#fff; }
    .cam-btn.torch { background:#f9a825; color:#fff; }
    .cam-btn.torch.on { background:#fdd835; color:#333; box-shadow:0 0 12px rgba(253,216,53,.7); }
    .cam-btn:hover { opacity:.85; }
    .cam-overlay-txt { position:absolute; bottom:0; left:0; right:0; background:rgba(0,0,0,.55); color:#fff; text-align:center; padding:9px; font-size:0.82rem; font-weight:600; }
    .scan-status { text-align:center; margin:10px 0 4px; font-size:0.88rem; font-weight:600; min-height:22px; }
    .scan-status.waiting { color:var(--gray); }
    .scan-status.success { color:var(--green); }
    .scan-status.error   { color:#e53935; }

    .cust-profile { display:flex; align-items:center; gap:16px; flex-wrap:wrap; background:linear-gradient(135deg,var(--blue),#1e88e5); border-radius:14px; padding:20px 18px; color:#fff; margin-bottom:18px; }
    .cust-avatar { width:58px; height:58px; border-radius:50%; background:rgba(255,255,255,.25); display:flex; align-items:center; justify-content:center; font-size:1.8rem; flex-shrink:0; }
    .cust-info { flex:1; min-width:140px; }
    .cust-name { font-size:1.15rem; font-weight:800; }
    .cust-meta { font-size:0.78rem; opacity:.85; margin-top:3px; line-height:1.6; }
    .cust-pts { background:rgba(255,255,255,.2); border-radius:12px; padding:12px 18px; text-align:center; flex-shrink:0; }
    .cust-pts .pts-num { font-size:2.2rem; font-weight:900; line-height:1; }
    .cust-pts .pts-lbl { font-size:0.7rem; opacity:.85; margin-top:2px; }

    .quick-actions { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:20px; }
    .action-btn { padding:16px 12px; border-radius:12px; border:none; cursor:pointer; font-size:0.88rem; font-weight:700; display:flex; flex-direction:column; align-items:center; gap:6px; transition:opacity .2s; }
    .action-btn .ab-ico { font-size:1.6rem; }
    .action-btn.add-btn    { background:var(--green-light); color:var(--green); border:2px solid #81c784; }
    .action-btn.deduct-btn { background:#fff3e0; color:var(--orange); border:2px solid #ffb74d; }
    .action-btn:hover { opacity:.8; }

    .stamp-grid { display:grid; grid-template-columns:repeat(5,1fr); gap:8px; margin:14px 0; }
    .stamp { aspect-ratio:1; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:1.2rem; border:2px dashed #b0bec5; background:#f5f5f5; }
    .stamp.filled { background:var(--teal); border-color:var(--teal); }

    .modal-bg { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:300; align-items:center; justify-content:center; padding:16px; }
    .modal-bg.show { display:flex; }
    .modal-box { background:#fff; border-radius:16px; padding:28px 24px; width:100%; max-width:380px; box-shadow:0 8px 30px rgba(0,0,0,.2); max-height:90vh; overflow-y:auto; }
    .modal-box h3 { font-size:1.1rem; font-weight:800; margin-bottom:16px; }
    .modal-close { float:right; background:none; border:none; font-size:1.3rem; cursor:pointer; color:#888; }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">

    <div class="page-title">📷 QR Card Scanner</div>
    <div class="page-subtitle">Scan a customer's loyalty card to add or redeem points.</div>

    <?php if ($msg): ?>
      <div class="alert <?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <?php if (!$customer): ?>
    
    <div class="scanner-card" id="action-picker">
      <h2>⚡ Step 1 — Choose Action</h2>
      <p style="font-size:0.82rem;color:var(--gray);margin-bottom:18px;">Select what you want to do, then scan the customer's QR card.</p>

      
      <div style="font-size:0.8rem;font-weight:700;color:var(--green);margin-bottom:10px;">➕ Add Points — Select Load & Price</div>

      
      <div style="font-size:0.72rem;font-weight:700;color:#64748b;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px;">🔵 +10 Points</div>
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:12px;">
        <button class="preset-btn" onclick="selectAction('add',10,'Standard wash – 5kg (₱150)',this,'150')"
          style="background:#e8f5e9;border:2px solid #a5d6a7;border-radius:12px;padding:12px 8px;cursor:pointer;text-align:center;transition:all .18s;">
          <div style="font-size:1.3rem;font-weight:900;color:var(--green);line-height:1;">+10</div>
          <div style="font-size:0.7rem;color:#555;margin-top:3px;font-weight:700;">5kg / load</div>
          <div style="font-size:0.68rem;color:#16a34a;font-weight:800;">₱150</div>
        </button>
        <button class="preset-btn" onclick="selectAction('add',10,'Standard wash – 6kg (₱160)',this,'160')"
          style="background:#e8f5e9;border:2px solid #a5d6a7;border-radius:12px;padding:12px 8px;cursor:pointer;text-align:center;transition:all .18s;">
          <div style="font-size:1.3rem;font-weight:900;color:var(--green);line-height:1;">+10</div>
          <div style="font-size:0.7rem;color:#555;margin-top:3px;font-weight:700;">6kg / load</div>
          <div style="font-size:0.68rem;color:#16a34a;font-weight:800;">₱160</div>
        </button>
        <button class="preset-btn" onclick="selectAction('add',10,'Standard wash – 6kg Comforter (₱170)',this,'170')"
          style="background:#e8f5e9;border:2px solid #a5d6a7;border-radius:12px;padding:12px 8px;cursor:pointer;text-align:center;transition:all .18s;">
          <div style="font-size:1.3rem;font-weight:900;color:var(--green);line-height:1;">+10</div>
          <div style="font-size:0.7rem;color:#555;margin-top:3px;font-weight:700;">6kg Comforter</div>
          <div style="font-size:0.68rem;color:#16a34a;font-weight:800;">₱170</div>
        </button>
      </div>

      
      <div style="font-size:0.72rem;font-weight:700;color:#64748b;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px;">🟣 +15 Points</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:14px;">
        <button class="preset-btn" onclick="selectAction('add',15,'Premium wash – 7kg (₱170)',this,'170')"
          style="background:#f3e8ff;border:2px solid #d8b4fe;border-radius:12px;padding:12px 8px;cursor:pointer;text-align:center;transition:all .18s;">
          <div style="font-size:1.3rem;font-weight:900;color:#7c3aed;line-height:1;">+15</div>
          <div style="font-size:0.7rem;color:#555;margin-top:3px;font-weight:700;">7kg / load</div>
          <div style="font-size:0.68rem;color:#7c3aed;font-weight:800;">₱170</div>
        </button>
        <button class="preset-btn" onclick="selectAction('add',15,'Premium wash – 8kg (₱180)',this,'180')"
          style="background:#f3e8ff;border:2px solid #d8b4fe;border-radius:12px;padding:12px 8px;cursor:pointer;text-align:center;transition:all .18s;">
          <div style="font-size:1.3rem;font-weight:900;color:#7c3aed;line-height:1;">+15</div>
          <div style="font-size:0.7rem;color:#555;margin-top:3px;font-weight:700;">8kg / load</div>
          <div style="font-size:0.68rem;color:#7c3aed;font-weight:800;">₱180</div>
        </button>
      </div>

      
      <div style="font-size:0.8rem;font-weight:700;color:var(--orange);margin-bottom:10px;">➖ Deduct / Redeem Points</div>

      
      <div style="display:flex;align-items:center;gap:0;background:#fff7ed;border:2px solid #fdba74;border-radius:14px;overflow:hidden;margin-bottom:10px;">
        <button type="button" onclick="changeDeduct(-1)"
          style="width:52px;height:54px;background:#ffedd5;border:none;font-size:1.6rem;font-weight:900;color:#c2410c;cursor:pointer;flex-shrink:0;border-right:2px solid #fdba74;transition:background .15s;"
          onmouseover="this.style.background='#fed7aa'" onmouseout="this.style.background='#ffedd5'">−</button>
        <div style="flex:1;text-align:center;padding:4px 8px;">
          <div id="deduct-stepper-num" style="font-size:2.2rem;font-weight:900;color:#c2410c;line-height:1;">50</div>
          <div style="font-size:0.65rem;color:#ea580c;font-weight:600;">points to deduct</div>
        </div>
        <button type="button" onclick="changeDeduct(1)"
          style="width:52px;height:54px;background:#ffedd5;border:none;font-size:1.6rem;font-weight:900;color:#c2410c;cursor:pointer;flex-shrink:0;border-left:2px solid #fdba74;transition:background .15s;"
          onmouseover="this.style.background='#fed7aa'" onmouseout="this.style.background='#ffedd5'">+</button>
      </div>

      
      <div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;">
        <span style="font-size:0.72rem;color:#64748b;font-weight:600;align-self:center;">Quick:</span>
        <?php foreach([10,25,50,60,70,80,100] as $q): ?>
        <button type="button" onclick="setDeduct(<?= $q ?>)"
          style="padding:5px 14px;border-radius:20px;border:2px solid #fdba74;background:#fff7ed;font-size:0.78rem;font-weight:800;color:#c2410c;cursor:pointer;transition:all .15s;"
          onmouseover="this.style.background='#ffedd5';this.style.borderColor='#f97316';"
          onmouseout="this.style.background='#fff7ed';this.style.borderColor='#fdba74';">-<?= $q ?></button>
        <?php endforeach; ?>
      </div>

      
      <div style="margin-bottom:10px;">
        <input type="text" id="deduct-note-input" placeholder="Note (e.g. Promo redemption)" value="Promo redemption"
          style="width:100%;padding:10px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:0.88rem;outline:none;"/>
      </div>

      
      <button type="button" onclick="confirmDeductPoints()"
        style="width:100%;padding:13px;background:#ea580c;color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:800;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:background .15s;margin-bottom:4px;"
        onmouseover="this.style.background='#c2410c'" onmouseout="this.style.background='#ea580c'">
        ➖ Deduct <span id="deduct-btn-pts">50</span> Points — then scan QR
      </button>

      
      <div id="selected-action-display" style="display:none;margin-top:16px;">
        <div id="points-popup" style="border-radius:16px;padding:18px 20px;display:flex;align-items:center;justify-content:space-between;gap:14px;">
          <div style="display:flex;align-items:center;gap:14px;">
            <div id="pts-icon" style="font-size:2.4rem;line-height:1;"></div>
            <div>
              <div id="pts-big" style="font-size:2.8rem;font-weight:900;line-height:1;letter-spacing:-1px;"></div>
              <div id="pts-desc" style="font-size:0.78rem;font-weight:700;margin-top:3px;opacity:.8;"></div>
            </div>
          </div>
          <button onclick="clearAction()" style="background:rgba(0,0,0,.08);border:none;border-radius:10px;padding:8px 14px;cursor:pointer;font-size:0.78rem;font-weight:700;color:inherit;opacity:.7;flex-shrink:0;">✕ Clear</button>
        </div>
        <div style="text-align:center;font-size:0.78rem;font-weight:600;color:#64748b;margin-top:6px;">👆 Now scan the customer's QR card below</div>
      </div>
    </div>

    
    <div class="scanner-card">
      <h2>📷 Step 2 — Scan Customer QR Card</h2>
      <div id="scan-action-badge" style="display:none;margin-bottom:12px;padding:10px 14px;border-radius:10px;font-size:0.88rem;font-weight:700;text-align:center;"></div>

      <div class="cam-wrap" id="cam-wrap">
        <video id="cam-video" autoplay playsinline muted></video>
        <canvas id="cam-canvas-live" style="display:none;"></canvas>
        <div class="cam-frame">
          <div class="cam-box"><span></span><div class="scan-line"></div></div>
        </div>
        
        <div id="track-box" style="display:none;position:absolute;pointer-events:none;z-index:11;transition:all .08s;">
          <div style="position:absolute;top:0;left:0;width:20px;height:20px;border-top:3px solid #ffd54f;border-left:3px solid #ffd54f;border-radius:2px 0 0 0;"></div>
          <div style="position:absolute;top:0;right:0;width:20px;height:20px;border-top:3px solid #ffd54f;border-right:3px solid #ffd54f;border-radius:0 2px 0 0;"></div>
          <div style="position:absolute;bottom:0;left:0;width:20px;height:20px;border-bottom:3px solid #ffd54f;border-left:3px solid #ffd54f;border-radius:0 0 0 2px;"></div>
          <div style="position:absolute;bottom:0;right:0;width:20px;height:20px;border-bottom:3px solid #ffd54f;border-right:3px solid #ffd54f;border-radius:0 0 2px 0;"></div>
        </div>
        
        <div id="focus-box" style="display:none;position:absolute;pointer-events:none;
          width:100px;height:100px;transform:translate(-50%,-50%);z-index:10;">
          
          <div style="position:absolute;top:0;left:0;width:22px;height:22px;border-top:2.5px solid #ffd54f;border-left:2.5px solid #ffd54f;"></div>
          <div style="position:absolute;top:0;right:0;width:22px;height:22px;border-top:2.5px solid #ffd54f;border-right:2.5px solid #ffd54f;"></div>
          <div style="position:absolute;bottom:0;left:0;width:22px;height:22px;border-bottom:2.5px solid #ffd54f;border-left:2.5px solid #ffd54f;"></div>
          <div style="position:absolute;bottom:0;right:0;width:22px;height:22px;border-bottom:2.5px solid #ffd54f;border-right:2.5px solid #ffd54f;"></div>
          
          <div style="position:absolute;top:-1px;left:50%;transform:translateX(-50%);width:2px;height:8px;background:#ffd54f;"></div>
          <div style="position:absolute;bottom:-1px;left:50%;transform:translateX(-50%);width:2px;height:8px;background:#ffd54f;"></div>
          <div style="position:absolute;left:-1px;top:50%;transform:translateY(-50%);height:2px;width:8px;background:#ffd54f;"></div>
          <div style="position:absolute;right:-1px;top:50%;transform:translateY(-50%);height:2px;width:8px;background:#ffd54f;"></div>
        </div>
        
        <div id="sun-ctrl" style="display:none;position:absolute;right:10px;top:10%;bottom:10%;z-index:10;
          flex-direction:column;align-items:center;justify-content:center;width:20px;">
          
          <div style="position:absolute;left:50%;transform:translateX(-50%);top:0;bottom:0;width:5px;background:#ffd54f;border-radius:4px;"></div>
          
          <input type="range" id="brightness-slider" min="50" max="200" value="100"
            style="writing-mode:vertical-lr;direction:rtl;height:100%;opacity:0;cursor:pointer;position:relative;z-index:2;width:20px;"
            oninput="applyBrightness(this.value)"/>
          
          <div id="brightness-dot" style="position:absolute;left:50%;transform:translate(-50%,-50%);top:50%;
            width:14px;height:14px;border-radius:50%;background:#ffd54f;
            box-shadow:0 0 8px rgba(255,213,79,.9);pointer-events:none;z-index:3;"></div>
        </div>
        
        <div id="qr-confirm-pill" style="display:none;position:absolute;bottom:14px;left:50%;transform:translateX(-50%);
          background:#16a34a;color:#fff;padding:10px 20px;border-radius:30px;
          font-size:.85rem;font-weight:800;white-space:nowrap;
          box-shadow:0 4px 16px rgba(0,0,0,.3);cursor:pointer;z-index:20;
          align-items:center;gap:8px;"
          onclick="confirmQrAction()">
          <span id="qr-pill-text">QR found</span>
          <span style="opacity:.7;font-size:.8rem;margin-left:6px;" onclick="event.stopPropagation();dismissPill()">✕</span>
        </div>
        <div id="cam-overlay-status" class="cam-overlay-txt">Initializing camera…</div>
      </div>

      <div id="cam-error-box" style="display:none;background:#fff3e0;border:2px solid #ffb74d;border-radius:12px;padding:18px;text-align:center;margin-top:10px;">
        <div style="font-size:2rem;">📵</div>
        <div style="font-weight:700;color:#e65100;margin:6px 0 4px;">Camera needs HTTPS</div>
        <div style="font-size:0.8rem;color:#666;line-height:1.6;">
          Mobile browsers block camera on <code>http://</code>.<br>
          Use <strong>ngrok</strong>: <code style="background:#eee;padding:2px 6px;border-radius:4px;">ngrok http 80</code>
        </div>
        <button onclick="tryLiveCamera()" class="cam-btn start" style="margin-top:12px;">🔄 Retry Camera</button>
      </div>

      <canvas id="cam-canvas" style="display:none;"></canvas>
      <div class="scan-status waiting" id="scan-status">Starting camera…</div>

      <div class="cam-controls" id="cam-controls">
        <button class="cam-btn start" id="btn-start" onclick="tryLiveCamera()" style="display:none;">▶ Start Camera</button>
        <button class="cam-btn stop"  id="btn-stop"  onclick="stopCamera()"   style="display:none;">⏹ Stop</button>
        <button class="cam-btn flip"  id="btn-flip"  onclick="flipCamera()"   style="display:none;">🔄 Flip</button>
        <button class="cam-btn torch" id="btn-torch" onclick="toggleTorch()"  style="display:none;">🔦 Flash</button>
      </div>

      <p style="text-align:center;font-size:0.78rem;color:#888;margin:14px 0 10px;">— or enter QR code manually —</p>
      <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
        <input type="text" name="qr" placeholder="e.g. QR-001-JUAN"
               value="<?= htmlspecialchars($qr_searched) ?>"
               style="flex:1;padding:11px 12px;border:1.5px solid #cfd8dc;border-radius:8px;font-size:0.9rem;min-width:180px;"/>
        <button type="submit" class="btn primary" style="white-space:nowrap;">🔍 Look Up</button>
      </form>
    </div>
    <?php endif; ?>

    <?php if ($customer): ?>
    <div style="margin-bottom:14px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
      <a href="scanner.php" class="btn primary">📷 Scan Another Card</a>
      <span style="font-size:0.8rem;color:var(--gray);">Showing: <strong><?= htmlspecialchars($customer['qr_code']) ?></strong></span>
    </div>

    <div class="cust-profile">
      <div class="cust-avatar">👤</div>
      <div class="cust-info">
        <div class="cust-name"><?= htmlspecialchars($customer['name']) ?></div>
        <div class="cust-meta">
          📧 <?= htmlspecialchars($customer['email']) ?><br>
          📞 <?= htmlspecialchars($customer['phone'] ?? 'N/A') ?><br>
          🗓️ Member since <?= date('M d, Y', strtotime($customer['created_at'])) ?>
        </div>
      </div>
      <div class="cust-pts">
        <div class="pts-num"><?= $customer['loyalty_points'] ?></div>
        <div class="pts-lbl">LOYALTY PTS</div>
      </div>
    </div>

    <?php
      $stamp_count    = 0;
      $stamp_redeemed = 0;
      try {
          $stamp_count    = intval($customer['stamp_count'] ?? 0);
          $stamp_redeemed = intval($customer['stamp_redeemed'] ?? 0);
      } catch (Exception $e) {}
    ?>
    <div class="scanner-card">
      <h2>🎟️ Stamp Card <span style="font-size:0.78rem;color:var(--gray);font-weight:400;">(1 stamp per completed wash)</span></h2>

      
      <div class="stamp-grid" style="position:relative;">
        <?php for($i=0;$i<10;$i++): ?>
          <div class="stamp <?= $i < $stamp_count ? 'filled' : '' ?>"><?= $i < $stamp_count ? '⭐' : '' ?></div>
        <?php endfor; ?>

        <?php if ($stamp_redeemed): ?>
          
          <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;">
            <div style="background:rgba(220,38,38,.88);color:#fff;font-size:1.6rem;font-weight:900;padding:12px 32px;border-radius:16px;letter-spacing:4px;box-shadow:0 4px 20px rgba(220,38,38,.4);transform:rotate(-8deg);">
              USED
            </div>
          </div>
        <?php endif; ?>
      </div>

      <p style="font-size:0.8rem;color:var(--gray);margin-top:8px;">
        <strong><?= $stamp_count ?>/10</strong> stamps collected
        <?php if ($stamp_redeemed): ?>
          &nbsp;•&nbsp; <span style="color:#dc2626;font-weight:700;">Free wash redeemed</span>
        <?php elseif ($stamp_count >= 10): ?>
          &nbsp;•&nbsp; <span style="color:#16a34a;font-weight:700;">Ready to redeem!</span>
        <?php endif; ?>
      </p>

      <?php if (!$stamp_redeemed && $stamp_count < 10): ?>
        <form method="POST" style="margin-top:12px;">
          <input type="hidden" name="add_stamp" value="1"/>
          <input type="hidden" name="uid_stamp" value="<?= $customer['id'] ?>"/>
          <button type="submit"
            style="width:100%;padding:13px;background:linear-gradient(135deg,#2563eb,#0891b2);color:#fff;border:none;border-radius:12px;font-size:0.95rem;font-weight:800;cursor:pointer;box-shadow:0 4px 14px rgba(37,99,235,.3);transition:all .18s;"
            onclick="return confirm('Add 1 stamp for <?= htmlspecialchars($customer['name'], ENT_QUOTES) ?>?')">
            ➕ Add Stamp (<?= $stamp_count ?>/10)
          </button>
        </form>
      <?php endif; ?>

      <?php if (!$stamp_redeemed && $stamp_count >= 10): ?>
        <form method="POST" style="margin-top:14px;">
          <input type="hidden" name="redeem_stamp" value="1"/>
          <input type="hidden" name="uid_stamp" value="<?= $customer['id'] ?>"/>
          <button type="submit"
            style="width:100%;padding:14px;background:linear-gradient(135deg,#16a34a,#22c55e);color:#fff;border:none;border-radius:14px;font-size:1rem;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(22,163,74,.35);transition:all .18s;"
            onclick="return confirm('Mark free wash as USED for <?= htmlspecialchars($customer['name'], ENT_QUOTES) ?>?')">
            🎁 Use Free Wash (10 Stamps)
          </button>
        </form>
      <?php endif; ?>
    </div>

    <div class="scanner-card">
      <h2>⚡ Quick Actions</h2>
      <form method="POST">
        <input type="hidden" name="redeem_stamp" value="1"/>
        <input type="hidden" name="uid_stamp" value="<?= $customer['id'] ?>"/>
        <button type="submit"
          <?= (intval($customer['stamp_count'] ?? 0) < 10 || intval($customer['stamp_redeemed'] ?? 0)) ? 'disabled' : '' ?>
          style="width:100%;padding:18px;background:<?= (intval($customer['stamp_count'] ?? 0) >= 10 && !intval($customer['stamp_redeemed'] ?? 0)) ? 'linear-gradient(135deg,#16a34a,#22c55e)' : '#e2e8f0' ?>;color:<?= (intval($customer['stamp_count'] ?? 0) >= 10 && !intval($customer['stamp_redeemed'] ?? 0)) ? '#fff' : '#94a3b8' ?>;border:none;border-radius:14px;font-size:1.1rem;font-weight:800;cursor:<?= (intval($customer['stamp_count'] ?? 0) >= 10 && !intval($customer['stamp_redeemed'] ?? 0)) ? 'pointer' : 'not-allowed' ?>;box-shadow:<?= (intval($customer['stamp_count'] ?? 0) >= 10 && !intval($customer['stamp_redeemed'] ?? 0)) ? '0 4px 16px rgba(22,163,74,.35)' : 'none' ?>;transition:all .18s;"
          onclick="return confirm('Mark free wash as USED for <?= htmlspecialchars($customer['name'], ENT_QUOTES) ?>?')">
          🎟️ Use Stamp
          <?php if (intval($customer['stamp_redeemed'] ?? 0)): ?>
            (Already Used)
          <?php elseif (intval($customer['stamp_count'] ?? 0) < 10): ?>
            (<?= intval($customer['stamp_count'] ?? 0) ?>/10 stamps)
          <?php endif; ?>
        </button>
      </form>
    </div>

    
    <div class="scanner-card">
      <h2>📜 Points History</h2>
      <?php if (empty($history)): ?>
        <p style="color:#888;font-size:0.85rem;">No points history yet.</p>
      <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Date &amp; Time</th><th>Note</th><th>Used</th><th>Added</th><th>Balance</th></tr></thead>
          <tbody>
          <?php $running = $customer['loyalty_points'];
          foreach($history as $h):
            $rd = $running;
            $running += $h['points_used'];
            $running -= $h['points_added'];
          ?>
            <tr>
              <td style="white-space:nowrap;"><?= date('M d, Y g:i A', strtotime($h['created_at'])) ?></td>
              <td><?= htmlspecialchars($h['note'] ?? ($h['service_type'] ?? '—')) ?></td>
              <td><?= $h['points_used']  > 0 ? '<span class="points-minus">-'.$h['points_used'].'</span>'  : '—' ?></td>
              <td><?= $h['points_added'] > 0 ? '<span class="points-plus">+'.$h['points_added'].'</span>' : '—' ?></td>
              <td><strong><?= $rd ?> pts</strong></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    
    <div class="modal-bg" id="pts-modal">
      <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <h3 id="modal-title">Add Points</h3>
        <form method="POST">
          <input type="hidden" name="uid" value="<?= $customer['id'] ?>"/>
          <input type="hidden" name="action_type" id="modal-action" value="add"/>
          <input type="hidden" name="back_qr" value="<?= htmlspecialchars($customer['qr_code']) ?>"/>
          <div class="form-group">
            <label>Points</label>
            <input type="number" name="pts" id="modal-pts" min="1" max="9999" value="10" required/>
          </div>
          <div id="preset-btns" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;"></div>
          <div class="form-group">
            <label>Note / Reason</label>
            <input type="text" name="note" id="modal-note" placeholder="e.g. Laundry service"/>
          </div>
          <button type="submit" class="btn-full green" id="modal-submit-btn">Apply Points</button>
        </form>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>

<?php if (!$customer): ?>
<script>
let stream=null,animFrame=null,facingMode='environment',scanning=false,pendingAction=null,torchOn=false;
const video=document.getElementById('cam-video'),camWrap=document.getElementById('cam-wrap');
const errorBox=document.getElementById('cam-error-box'),status=document.getElementById('scan-status');
const overlayTxt=document.getElementById('cam-overlay-status'),badge=document.getElementById('scan-action-badge');

let addPts = 10;
let deductPts = 50;

function changePoints(delta) {
  addPts = Math.max(1, addPts + delta);
  document.getElementById('pts-stepper-num').textContent = addPts;
  document.getElementById('add-btn-pts').textContent = addPts;
}

function setPoints(val) {
  addPts = val;
  document.getElementById('pts-stepper-num').textContent = addPts;
  document.getElementById('add-btn-pts').textContent = addPts;
}

function confirmAddPoints() {
  const note = document.getElementById('add-note-input').value.trim() || 'Shop scan';
  selectAction('add', addPts, note, null);
}

function changeDeduct(delta) {
  deductPts = Math.max(1, deductPts + delta);
  document.getElementById('deduct-stepper-num').textContent = deductPts;
  document.getElementById('deduct-btn-pts').textContent = deductPts;
}

function setDeduct(val) {
  deductPts = val;
  document.getElementById('deduct-stepper-num').textContent = deductPts;
  document.getElementById('deduct-btn-pts').textContent = deductPts;
}

function confirmDeductPoints() {
  const note = document.getElementById('deduct-note-input').value.trim() || 'Redemption';
  selectAction('deduct', deductPts, note, null);
}

function selectAction(type,pts,note,btn,price){
  pendingAction={type,pts,note,price:price||0};
  document.querySelectorAll('.preset-btn').forEach(b=>{b.style.opacity='0.45';b.style.transform='scale(0.97)';b.style.boxShadow='';b.style.outline='';});
  if(btn){btn.style.opacity='1';btn.style.transform='scale(1.04)';btn.style.boxShadow='0 4px 16px rgba(0,0,0,.18)';btn.style.outline='3px solid #0f172a';}
  const isAdd=type==='add',isAddon=note.includes('Add-on'),isExpress=note.includes('Express');
  const cfg=isAddon?{bg:'#faf5ff',border:'#d8b4fe',text:'#7e22ce'}:isExpress?{bg:'#eff6ff',border:'#bfdbfe',text:'#1d6fce'}:isAdd?{bg:'#f0fdf4',border:'#86efac',text:'#15803d'}:{bg:'#fff7ed',border:'#fdba74',text:'#c2410c'};
  const display=document.getElementById('selected-action-display'),popup=document.getElementById('points-popup');
  display.style.display='block';
  popup.style.background=cfg.bg;popup.style.border=`2px solid ${cfg.border}`;popup.style.color=cfg.text;
  document.getElementById('pts-icon').textContent=isAdd?'➕':(isAddon?'✨':isExpress?'⚡':'➖');
  document.getElementById('pts-big').textContent=(isAdd?'+':'-')+pts+' pts';
  document.getElementById('pts-big').style.color=cfg.text;
  document.getElementById('pts-desc').textContent=note;
  document.getElementById('pts-desc').style.color=cfg.text;
  popup.style.animation='none';popup.offsetHeight;popup.style.animation='popIn .3s cubic-bezier(.34,1.56,.64,1)';
  badge.style.display='block';badge.textContent=(isAdd?'➕ +':'➖ -')+pts+' pts — '+note;
  badge.style.background=cfg.bg;badge.style.color=cfg.text;badge.style.border=`1.5px solid ${cfg.border}`;
  badge.style.fontWeight='700';badge.style.borderRadius='10px';badge.style.padding='10px 14px';
  status.className='scan-status waiting';
  status.textContent=`Ready — scan QR card to ${isAdd?'add +':'deduct -'}${pts} pts`;
  document.getElementById('cam-wrap')?.scrollIntoView({behavior:'smooth',block:'center'});
}

function clearAction(){
  pendingAction=null;
  document.querySelectorAll('.preset-btn').forEach(b=>{b.style.opacity='1';b.style.transform='scale(1)';b.style.boxShadow='';b.style.outline='';});
  document.getElementById('selected-action-display').style.display='none';
  badge.style.display='none';
  status.textContent='Camera active — point at QR card';
}

async function tryLiveCamera(){
  if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia){showError();return;}
  try{
    if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;}
    if(animFrame){cancelAnimationFrame(animFrame);animFrame=null;}
    torchOn=false;
    status.className='scan-status waiting';status.textContent='Starting camera…';
    camWrap.style.display='block';errorBox.style.display='none';
    try{stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:facingMode},width:{ideal:1280},height:{ideal:1280},focusMode:{ideal:'continuous'},advanced:[{focusMode:'continuous'}]},audio:false});}
    catch(e){stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:facingMode}},audio:false});}
    const track=stream.getVideoTracks()[0];
    if(track&&track.getCapabilities){
      const caps=track.getCapabilities();
      if(caps.focusMode&&caps.focusMode.includes('continuous')){try{await track.applyConstraints({advanced:[{focusMode:'continuous'}]});}catch(e){}}
      if(caps.torch){const tb=document.getElementById('btn-torch');tb.style.display='inline-flex';tb.classList.remove('on');tb.textContent='🔦 Flash';}
    }
    video.srcObject=stream;await video.play();
    document.getElementById('btn-start').style.display='none';
    document.getElementById('btn-stop').style.display='inline-flex';
    document.getElementById('btn-flip').style.display='inline-flex';
    overlayTxt.textContent='Point at QR card…';overlayTxt.style.background='rgba(0,0,0,.55)';
    status.className='scan-status waiting';
    status.textContent=pendingAction?`Scan to ${pendingAction.type==='add'?'add +':'deduct -'}${pendingAction.pts} pts`:'Camera active — point at QR card';
    scanning=true;scanLoop();
  }catch(e){showError();}
}

async function toggleTorch(){
  if(!stream)return;const track=stream.getVideoTracks()[0];if(!track)return;
  torchOn=!torchOn;
  try{await track.applyConstraints({advanced:[{torch:torchOn}]});
    const btn=document.getElementById('btn-torch');btn.classList.toggle('on',torchOn);btn.textContent=torchOn?'🔦 Flash ON':'🔦 Flash';
  }catch(e){torchOn=!torchOn;alert('Flash not supported.');}
}

function showError(){camWrap.style.display='none';errorBox.style.display='block';document.getElementById('btn-start').style.display='inline-flex';document.getElementById('btn-stop').style.display='none';document.getElementById('btn-flip').style.display='none';status.className='scan-status error';status.textContent='Camera unavailable — use manual entry below';}

function stopCamera(){scanning=false;torchOn=false;if(animFrame){cancelAnimationFrame(animFrame);animFrame=null;}if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;}video.srcObject=null;camWrap.style.display='none';errorBox.style.display='none';document.getElementById('btn-start').style.display='inline-flex';document.getElementById('btn-stop').style.display='none';document.getElementById('btn-flip').style.display='none';document.getElementById('btn-torch').style.display='none';status.className='scan-status waiting';status.textContent='Camera stopped — press Start to scan again';}

async function flipCamera(){facingMode=facingMode==='environment'?'user':'environment';scanning=false;if(animFrame){cancelAnimationFrame(animFrame);animFrame=null;}if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;}await tryLiveCamera();}

function scanLoop(){
  if(!scanning)return;
  if(video.readyState===video.HAVE_ENOUGH_DATA&&video.videoWidth>0){
    const c=document.getElementById('cam-canvas-live');c.width=video.videoWidth;c.height=video.videoHeight;
    const ctx=c.getContext('2d');ctx.drawImage(video,0,0);

    
    const imgData = ctx.getImageData(0,0,c.width,c.height);
    const pixels  = imgData.data;
    
    let sum=0, count=0;
    for(let i=0;i<pixels.length;i+=4*80){
      sum += pixels[i]*0.299 + pixels[i+1]*0.587 + pixels[i+2]*0.114;
      count++;
    }
    const avgBright = count>0 ? sum/count : 128;

    
    let factor = 1.0;
    if      (avgBright > 200) factor = 0.45;
    else if (avgBright > 180) factor = 0.60;
    else if (avgBright > 160) factor = 0.80;
    else if (avgBright < 40)  factor = 2.00;
    else if (avgBright < 60)  factor = 1.50;
    else if (avgBright < 80)  factor = 1.25;

    if(factor !== 1.0){
      for(let i=0;i<pixels.length;i+=4){
        pixels[i]   = Math.min(255, pixels[i]   * factor);
        pixels[i+1] = Math.min(255, pixels[i+1] * factor);
        pixels[i+2] = Math.min(255, pixels[i+2] * factor);
      }
      ctx.putImageData(imgData,0,0);
      
      video.style.filter = 'brightness(' + factor + ')';
    } else {
      video.style.filter = 'brightness(1)';
    }

    const code=jsQR(imgData.data,c.width,c.height,{inversionAttempts:'attemptBoth'});
    if(code&&code.data&&code.data.trim()){
      const qr=code.data.trim();
      
      if(code.location){
        const vw = video.videoWidth, vh = video.videoHeight;
        const ww = camWrap.offsetWidth, wh = camWrap.offsetHeight;
        
        const videoAspect = vw / vh;
        const wrapAspect  = ww / wh;
        let scaleX, scaleY, offsetX = 0, offsetY = 0;
        if (videoAspect > wrapAspect) {
          scaleY  = wh / vh;
          scaleX  = scaleY;
          offsetX = (ww - vw * scaleX) / 2;
        } else {
          scaleX  = ww / vw;
          scaleY  = scaleX;
          offsetY = (wh - vh * scaleY) / 2;
        }
        const loc = code.location;
        const pts = [loc.topLeftCorner, loc.topRightCorner, loc.bottomRightCorner, loc.bottomLeftCorner];
        const xs  = pts.map(p => p.x * scaleX + offsetX);
        const ys  = pts.map(p => p.y * scaleY + offsetY);
        const x1  = Math.min(...xs) - 10;
        const y1  = Math.min(...ys) - 10;
        const x2  = Math.max(...xs) + 10;
        const y2  = Math.max(...ys) + 10;
        const tb  = document.getElementById('track-box');
        tb.style.left   = x1 + 'px';
        tb.style.top    = y1 + 'px';
        tb.style.width  = (x2 - x1) + 'px';
        tb.style.height = (y2 - y1) + 'px';
        tb.style.display = 'block';
        
        const cx = (x1 + x2) / 2 / ww;
        const cy = (y1 + y2) / 2 / wh;
        const track = stream ? stream.getVideoTracks()[0] : null;
        if (track) {
          try {
            const caps = track.getCapabilities ? track.getCapabilities() : {};
            if (caps.pointsOfInterest) {
              track.applyConstraints({ advanced: [{ focusMode: 'continuous', pointsOfInterest: [{ x: cx, y: cy }] }] });
            }
          } catch(e2) {}
        }
      }
      if (!pillDismissed) {
        if(pendingAction){
          overlayTxt.textContent='QR found — tap button to confirm';
          overlayTxt.style.background='rgba(0,0,0,.6)';
          status.className='scan-status success';
          status.textContent='Tap the green button to confirm action.';
          const actionLabel = (pendingAction.type==='add'?'Add +':'Deduct -')+pendingAction.pts+' pts — tap to confirm';
          showConfirmPill(qr, actionLabel, function(){
            const f=document.createElement('form');f.method='POST';
            [['qr_lookup',qr],['auto_action','1'],['action_pts',pendingAction.pts],['action_type_pre',pendingAction.type],['action_note_pre',pendingAction.note],['action_price',pendingAction.price||0]]
              .forEach(([n,v])=>{const i=document.createElement('input');i.type='hidden';i.name=n;i.value=v;f.appendChild(i);});
            document.body.appendChild(f);f.submit();
          });
        }else{
          overlayTxt.textContent='QR found — tap button to open';
          overlayTxt.style.background='rgba(0,0,0,.6)';
          status.className='scan-status success';
          status.textContent='Tap the green button to load customer.';
          showConfirmPill(qr, 'Open "'+qr+'"', function(){
            window.location.href='scanner.php?qr='+encodeURIComponent(qr);
          });
        }
      }
    } else {
      
      document.getElementById('track-box').style.display = 'none';
    }
  }
  animFrame=requestAnimationFrame(scanLoop);
}
tryLiveCamera();

const _origTry = tryLiveCamera;

document.getElementById('cam-wrap').addEventListener('click', async function(e) {
  if (!stream) return;
  
  if (e.target.closest('#qr-confirm-pill')) return;
  const rect = this.getBoundingClientRect();
  const x = e.clientX - rect.left;
  const y = e.clientY - rect.top;

  
  const fb = document.getElementById('focus-box');
  fb.style.left = x + 'px';
  fb.style.top  = y + 'px';
  fb.style.display = 'block';
  fb.style.opacity = '1';
  fb.style.transition = 'transform .15s, opacity .5s';
  document.getElementById('sun-ctrl').style.display = 'flex';

  
  
  const yRatio = y / rect.height; 
  const brightnessVal = Math.round(170 - (yRatio * 120)); 
  document.getElementById('brightness-slider').value = brightnessVal;
  applyBrightness(brightnessVal);

  setTimeout(() => { fb.style.opacity = '0'; }, 900);
  setTimeout(() => { fb.style.display = 'none'; }, 1400);

  
  try {
    const track = stream.getVideoTracks()[0];
    if (!track) return;
    const caps = track.getCapabilities ? track.getCapabilities() : {};
    if (caps.pointsOfInterest) {
      await track.applyConstraints({
        advanced: [{ focusMode: 'manual', pointsOfInterest: [{ x: (x/rect.width), y: (y/rect.height) }] }]
      });
    }
  } catch(e2) {}
});

function applyBrightness(val) {
  document.getElementById('cam-video').style.filter = 'brightness(' + (val/100) + ')';
  const dot = document.getElementById('brightness-dot');
  if (dot) {
    const pct = 1 - ((val - 50) / 150);
    dot.style.top = (pct * 80 + 10) + '%';
  }
}

let autoBrightness = true;
let autoBrightnessInterval = null;

function getAvgBrightness(canvas, ctx) {
  const data = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
  let sum = 0;
  const step = 40; 
  let count = 0;
  for (let i = 0; i < data.length; i += 4 * step) {
    sum += (data[i] * 0.299 + data[i+1] * 0.587 + data[i+2] * 0.114);
    count++;
  }
  return count > 0 ? sum / count : 128;
}

function startAutoBrightness() {
  if (autoBrightnessInterval) clearInterval(autoBrightnessInterval);
  autoBrightnessInterval = setInterval(() => {
    if (!autoBrightness || !stream) return;
    const c = document.getElementById('cam-canvas-live');
    if (!c || c.width === 0) return;
    const ctx = c.getContext('2d');
    const avg = getAvgBrightness(c, ctx);
    
    let currentVal = parseInt(document.getElementById('brightness-slider').value);
    if (avg > 180) {
      
      currentVal = Math.max(50, currentVal - 8);
      document.getElementById('brightness-slider').value = currentVal;
      applyBrightness(currentVal);
    } else if (avg < 60) {
      
      currentVal = Math.min(200, currentVal + 8);
      document.getElementById('brightness-slider').value = currentVal;
      applyBrightness(currentVal);
    }
  }, 800);
}

const _origScanLoop = scanLoop;
startAutoBrightness();

document.getElementById('brightness-slider').addEventListener('input', function() {
  autoBrightness = false; 
  clearInterval(autoBrightnessInterval);
  
  setTimeout(() => {
    autoBrightness = true;
    startAutoBrightness();
  }, 5000);
});

let pendingQR = null;
let pendingForm = null;
let pillDismissed = false;

function showConfirmPill(qr, labelText, formBuilder) {
  if (pillDismissed) return; 
  pendingQR = qr;
  pendingForm = formBuilder;
  const pill = document.getElementById('qr-confirm-pill');
  document.getElementById('qr-pill-text').textContent = labelText;
  pill.style.display = 'flex';
}

function confirmQrAction() {
  if (!pendingForm) return;
  document.getElementById('qr-confirm-pill').style.display = 'none';
  pendingForm();
  pendingQR = null;
  pendingForm = null;
}

function dismissPill() {
  document.getElementById('qr-confirm-pill').style.display = 'none';
  pendingQR = null;
  pendingForm = null;
  overlayTxt.textContent = 'Point at QR card…';
  overlayTxt.style.background = 'rgba(0,0,0,.55)';
  status.className = 'scan-status waiting';
  status.textContent = pendingAction ? 'Scan to apply points' : 'Camera active — point at QR card';
  
  pillDismissed = true;
  setTimeout(() => { pillDismissed = false; }, 3000);
}
</script>
<script>
function openModal(type){
  document.getElementById('pts-modal').classList.add('show');
  document.getElementById('modal-action').value=type;
  const presets=type==='add'?[10,15]:[50,100];
  const color=type==='add'?'var(--green)':'var(--orange)';
  const bg=type==='add'?'#e8f5e9':'#fff3e0';
  const border=type==='add'?'#a5d6a7':'#ffcc80';
  document.getElementById('preset-btns').innerHTML=presets.map(p=>`<button type="button" onclick="document.getElementById('modal-pts').value=${p}" style="padding:8px 20px;border-radius:20px;border:2px solid ${border};background:${bg};font-size:0.9rem;font-weight:800;cursor:pointer;color:${color};">${type==='add'?'+':'-'}${p} pts</button>`).join('');
  document.getElementById('modal-pts').value=presets[0];
  if(type==='add'){document.getElementById('modal-title').textContent='➕ Add Loyalty Points';document.getElementById('modal-submit-btn').textContent='Add Points';document.getElementById('modal-submit-btn').style.background='var(--green)';}
  else{document.getElementById('modal-title').textContent='➖ Redeem / Deduct Points';document.getElementById('modal-submit-btn').textContent='Deduct Points';document.getElementById('modal-submit-btn').style.background='var(--orange)';}
}
function closeModal(){document.getElementById('pts-modal').classList.remove('show');}
document.getElementById('pts-modal')?.addEventListener('click',function(e){if(e.target===this)closeModal();});
</script>
<?php endif; ?>
</body>
</html>
