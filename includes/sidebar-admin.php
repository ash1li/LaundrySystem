<?php if (!isAdmin()) redirect('../auth/admin-login.php');
$cur = basename($_SERVER['PHP_SELF']);

$script_path = $_SERVER['SCRIPT_NAME'];
if (strpos($script_path, '/loyalty-system/') !== false) {
    $BASE = '/loyalty-system';
} else {
    
    $BASE = '';
}

$pending_inquiries = $conn->query("SELECT COUNT(*) c FROM orders WHERE status='pending'")->fetch_assoc()['c'] ?? 0;
$unread_chats      = $conn->query("SELECT COUNT(*) c FROM messages m JOIN users u ON m.user_id=u.id WHERE m.sender='customer' AND m.is_read=0 AND u.email NOT LIKE '%@walkin.local'")->fetch_assoc()['c'] ?? 0;
$total_notifs      = $pending_inquiries + $unread_chats;

function notif_badge($count) {
    if ($count <= 0) return '';
    return '<span style="
        display:inline-flex;align-items:center;justify-content:center;
        min-width:18px;height:18px;padding:0 5px;
        background:#dc2626;color:#fff;
        margin-left:auto;line-height:1;
        animation:notifPulse 1.8s ease-in-out infinite;
    ">' . ($count > 99 ? '99+' : $count) . '</span>';
}

function sico($file) {
    global $BASE;
    return '<img src="' . $BASE . '/images/' . $file . '" style="width:36px;height:36px;object-fit:contain;flex-shrink:0;" />';
}
?>
<style>
@keyframes notifPulse {
  0%,100% { box-shadow: 0 0 0 0 rgba(220,38,38,.5); }
  50%      { box-shadow: 0 0 0 5px rgba(220,38,38,0); }
}
</style>

<div class="mobile-topbar">
  <div class="tb-brand" style="display:flex;align-items:center;gap:8px;">
    <img src="<?= $BASE ?>/images/admin1.png" style="width:30px;height:30px;object-fit:contain;border-radius:6px;"/> Admin Panel
    <?php if ($total_notifs > 0): ?>
      <span style="display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 5px;background:#dc2626;color:#fff;border-radius:20px;font-size:0.6rem;font-weight:900;margin-left:4px;"><?= $total_notifs > 99 ? '99+' : $total_notifs ?></span>
    <?php endif; ?>
  </div>
  <div style="display:flex;align-items:center;gap:8px;">
    <a href="<?= $BASE ?>/auth/logout.php" style="background:rgba(220,38,38,.75);color:#fff;padding:6px 14px;border-radius:8px;font-size:0.78rem;font-weight:700;white-space:nowrap;">Logout</a>
    <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</div>

<div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand" style="display:flex;align-items:center;gap:10px;">
    <img src="<?= $BASE ?>/images/admin1.png" style="width:36px;height:36px;object-fit:contain;border-radius:8px;"/>
    <span>Admin Panel</span>
  </div>
  <nav>
    <a href="<?= $BASE ?>/admin/dashboard.php" class="<?= $cur==='dashboard.php'?'active':'' ?>">
      <?= sico('dashboard1.png') ?> Dashboard
    </a>
    <a href="<?= $BASE ?>/admin/scanner.php" class="<?= $cur==='scanner.php'?'active':'' ?>">
      <?= sico('camera1.png') ?> QR Scanner
    </a>
    <a href="<?= $BASE ?>/admin/customers.php" class="<?= $cur==='customers.php'?'active':'' ?>">
      <?= sico('people1.png') ?> All Customers
    </a>
    <a href="<?= $BASE ?>/admin/records.php" class="<?= $cur==='records.php'?'active':'' ?>">
      <?= sico('list1.png') ?> Customer Records
    </a>
    <a href="<?= $BASE ?>/admin/inquiries.php" class="<?= $cur==='inquiries.php'?'active':'' ?>" style="display:flex;align-items:center;">
      <img src="<?= $BASE ?>/images/inquire1.png" style="width:48px;height:48px;object-fit:contain;flex-shrink:0;"/> Inquiries
      <?= notif_badge($pending_inquiries) ?>
    </a>
    <a href="<?= $BASE ?>/admin/orders.php" class="<?= $cur==='orders.php'?'active':'' ?>">
      <?= sico('manageorder1.png') ?> Manage Orders
    </a>
    <a href="<?= $BASE ?>/admin/walkin-order.php" class="<?= $cur==='walkin-order.php'?'active':'' ?>">
      <?= sico('people1.png') ?> Walk-in Order
    </a>
    <a href="<?= $BASE ?>/admin/loyalty.php" class="<?= ($cur==='loyalty.php'||$cur==='reports.php')?'active':'' ?>">
      <?= sico('rate1.png') ?> Loyalty &amp; Sales
    </a>
    <a href="<?= $BASE ?>/admin/inbox.php" class="<?= $cur==='inbox.php'?'active':'' ?>" style="display:flex;align-items:center;">
      <?= sico('Chat2.png') ?> Customer Chat
      <?= notif_badge($unread_chats) ?>
    </a>
  </nav>
  <div class="sidebar-footer">
    <div style="font-size:0.78rem;color:rgba(255,255,255,.6);margin-bottom:10px;">
      Signed in as<br><strong style="color:#fff;"><?= htmlspecialchars($_SESSION['admin_name']) ?></strong>
    </div>
    <a href="<?= $BASE ?>/auth/logout.php" style="display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.15);color:#fff;padding:10px 14px;border-radius:12px;font-size:0.84rem;font-weight:700;border:1px solid rgba(255,255,255,.25);transition:all .2s;"
       onmouseover="this.style.background='#dc2626';this.style.borderColor='#dc2626';"
       onmouseout="this.style.background='rgba(255,255,255,.15)';this.style.borderColor='rgba(255,255,255,.25)';">
      <img src="<?= $BASE ?>/images/log out1.png" style="width:22px;height:22px;object-fit:contain;filter:brightness(0) invert(1);flex-shrink:0;"/> Logout
    </a>
  </div>
</aside>

<nav class="bottom-nav">
  <div class="bottom-nav-inner">
    <a href="<?= $BASE ?>/admin/dashboard.php" class="bn-item <?= $cur==='dashboard.php'?'active':'' ?>">
      <span class="bn-ico"><img src="<?= $BASE ?>/images/dashboard1.png" style="width:22px;height:22px;object-fit:contain;"/></span> Home
    </a>
    <a href="<?= $BASE ?>/admin/scanner.php" class="bn-item <?= $cur==='scanner.php'?'active':'' ?>">
      <span class="bn-ico"><img src="<?= $BASE ?>/images/camera1.png" style="width:22px;height:22px;object-fit:contain;"/></span> Scanner
    </a>
    <a href="<?= $BASE ?>/admin/inquiries.php" class="bn-item <?= $cur==='inquiries.php'?'active':'' ?>" style="position:relative;">
      <span class="bn-ico"><img src="<?= $BASE ?>/images/inquire1.png" style="width:22px;height:22px;object-fit:contain;filter:brightness(0) invert(1);"/></span> Inquiries
      <?php if ($pending_inquiries > 0): ?>
        <span style="position:absolute;top:2px;right:8px;min-width:16px;height:16px;padding:0 4px;background:#dc2626;color:#fff;border-radius:20px;font-size:0.55rem;font-weight:900;display:flex;align-items:center;justify-content:center;"><?= $pending_inquiries ?></span>
      <?php endif; ?>
    </a>
    <a href="<?= $BASE ?>/admin/orders.php" class="bn-item <?= $cur==='orders.php'?'active':'' ?>">
      <span class="bn-ico"><img src="<?= $BASE ?>/images/manageorder1.png" style="width:22px;height:22px;object-fit:contain;filter:brightness(0) invert(1);"/></span> Orders
    </a>
    <a href="<?= $BASE ?>/admin/walkin-order.php" class="bn-item <?= $cur==='walkin-order.php'?'active':'' ?>">
      <span class="bn-ico"><img src="<?= $BASE ?>/images/people1.png" style="width:22px;height:22px;object-fit:contain;filter:brightness(0) invert(1);"/></span> Walk-in
    </a>
    <a href="<?= $BASE ?>/admin/inbox.php" class="bn-item <?= $cur==='inbox.php'?'active':'' ?>" style="position:relative;">
      <span class="bn-ico"><img src="<?= $BASE ?>/images/Chat2.png" style="width:22px;height:22px;object-fit:contain;filter:brightness(0) invert(1);"/></span> Chat
      <?php if ($unread_chats > 0): ?>
        <span style="position:absolute;top:2px;right:8px;min-width:16px;height:16px;padding:0 4px;background:#dc2626;color:#fff;border-radius:20px;font-size:0.55rem;font-weight:900;display:flex;align-items:center;justify-content:center;"><?= $unread_chats ?></span>
      <?php endif; ?>
    </a>
  </div>
</nav>

<script>
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('sidebar-overlay').classList.toggle('active');
}

(function() {
  const page = window.location.pathname.split('/').pop();
  const skipPages = ['inbox.php', 'scanner.php'];
  if (!skipPages.includes(page)) {
    setTimeout(() => window.location.reload(), 60000);
  }
})();
</script>
