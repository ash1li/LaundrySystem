<?php if (!isLoggedIn()) redirect('../auth/login.php');
$cur = basename($_SERVER['PHP_SELF']);

$script_path = $_SERVER['SCRIPT_NAME'];
if (strpos($script_path, '/loyalty-system/') !== false) {
    $CBASE = '/loyalty-system';
} else {
    $CBASE = '';
}

function csico($file) {
    global $CBASE;
    return '<img src="' . $CBASE . '/images/' . $file . '" style="width:36px;height:36px;object-fit:contain;flex-shrink:0;" />';
}
?>
<div class="mobile-topbar">
  <div class="tb-brand" style="display:flex;align-items:center;gap:8px;">
    <?= csico('dashboard1.png') ?> JCK Laundry
  </div>
  <div style="display:flex;align-items:center;gap:8px;">
    <a href="<?= $CBASE ?>/auth/logout.php" style="background:rgba(220,38,38,.75);color:#fff;padding:6px 14px;border-radius:8px;font-size:0.78rem;font-weight:700;white-space:nowrap;">Logout</a>
    <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</div>

<div class="sidebar-overlay" id="sidebar-overlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand" style="display:flex;align-items:center;gap:10px;">
    <?= csico('admin1.png') ?> <span>JCK Laundry</span>
  </div>
  <nav>
    <a href="<?= $CBASE ?>/customer/dashboard.php" class="<?= $cur==='dashboard.php'?'active':'' ?>">
      <?= csico('dashboard1.png') ?> Dashboard
    </a>
    <a href="<?= $CBASE ?>/customer/inquiry.php" class="<?= $cur==='inquiry.php'?'active':'' ?>">
      <?= csico('inquire1.png') ?> Submit Inquiry
    </a>
    <a href="<?= $CBASE ?>/customer/orders.php" class="<?= $cur==='orders.php'||$cur==='order-track.php'?'active':'' ?>">
      <?= csico('manageorder1.png') ?> My Orders
    </a>
    <a href="<?= $CBASE ?>/customer/loyalty.php" class="<?= $cur==='loyalty.php'?'active':'' ?>">
      <?= csico('rate1.png') ?> Loyalty Account
    </a>
    <a href="<?= $CBASE ?>/customer/qr-card.php" class="<?= $cur==='qr-card.php'?'active':'' ?>">
      <?= csico('qr1.png') ?> My QR Card
    </a>
    <a href="<?= $CBASE ?>/customer/messages.php" class="<?= $cur==='messages.php'?'active':'' ?>" style="display:flex;align-items:center;">
      <?= csico('Chat2.png') ?> Chat Support
      <?php
        $unread_from_admin = $conn->query("SELECT COUNT(*) c FROM messages WHERE user_id={$_SESSION['user_id']} AND sender='admin' AND is_read=0")->fetch_assoc()['c'] ?? 0;
        if ($unread_from_admin > 0):
      ?>
        <span style="display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 5px;background:#dc2626;color:#fff;border-radius:20px;font-size:0.6rem;font-weight:900;margin-left:auto;line-height:1;"><?= $unread_from_admin > 99 ? '99+' : $unread_from_admin ?></span>
      <?php endif; ?>
    </a>
  </nav>
  <div class="sidebar-footer">
    <div style="font-size:0.78rem;color:rgba(255,255,255,.6);margin-bottom:10px;">
      Logged in as<br><strong style="color:#fff;"><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
    </div>
    <a href="<?= $CBASE ?>/auth/logout.php" style="display:flex;align-items:center;gap:8px;background:rgba(255,255,255,.15);color:#fff;padding:10px 14px;border-radius:12px;font-size:0.84rem;font-weight:700;border:1px solid rgba(255,255,255,.25);transition:all .2s;"
       onmouseover="this.style.background='#dc2626';this.style.borderColor='#dc2626';"
       onmouseout="this.style.background='rgba(255,255,255,.15)';this.style.borderColor='rgba(255,255,255,.25)';">
      <img src="<?= $CBASE ?>/images/log out1.png" style="width:22px;height:22px;object-fit:contain;filter:brightness(0) invert(1);flex-shrink:0;"/> Logout
    </a>
  </div>
</aside>

<nav class="bottom-nav">
  <div class="bottom-nav-inner">
    <a href="<?= $CBASE ?>/customer/dashboard.php" class="bn-item <?= $cur==='dashboard.php'?'active':'' ?>">
      <span class="bn-ico"><img src="<?= $CBASE ?>/images/dashboard1.png" style="width:22px;height:22px;object-fit:contain;"/></span> Home
    </a>
    <a href="<?= $CBASE ?>/customer/inquiry.php" class="bn-item <?= $cur==='inquiry.php'?'active':'' ?>">
      <span class="bn-ico"><img src="<?= $CBASE ?>/images/inquire1.png" style="width:22px;height:22px;object-fit:contain;"/></span> Request
    </a>
    <a href="<?= $CBASE ?>/customer/orders.php" class="bn-item <?= $cur==='orders.php'||$cur==='order-track.php'?'active':'' ?>">
      <span class="bn-ico"><img src="<?= $CBASE ?>/images/manageorder1.png" style="width:22px;height:22px;object-fit:contain;"/></span> Orders
    </a>
    <a href="<?= $CBASE ?>/customer/loyalty.php" class="bn-item <?= $cur==='loyalty.php'?'active':'' ?>">
      <span class="bn-ico"><img src="<?= $CBASE ?>/images/rate1.png" style="width:22px;height:22px;object-fit:contain;"/></span> Points
    </a>
    <a href="<?= $CBASE ?>/customer/qr-card.php" class="bn-item <?= $cur==='qr-card.php'?'active':'' ?>">
      <span class="bn-ico"><img src="<?= $CBASE ?>/images/qr1.png" style="width:22px;height:22px;object-fit:contain;"/></span> QR Card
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
  if (page !== 'messages.php') {
    setTimeout(() => window.location.reload(), 60000);
  }
})();
</script>
