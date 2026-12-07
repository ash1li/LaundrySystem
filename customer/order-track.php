<?php require_once '../config.php';
if (!isLoggedIn()) redirect('../auth/login.php');

$uid = $_SESSION['user_id'];
$id  = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$stmt->bind_param('ii', $id, $uid);
$stmt->execute();
$stmt->store_result();
$meta = $stmt->result_metadata();
$fields = []; $data = [];
while ($field = $meta->fetch_field()) { $fields[] = $field->name; $data[$field->name] = null; }
$refs = []; foreach ($fields as $f) $refs[] = &$data[$f];
call_user_func_array([$stmt, 'bind_result'], $refs);
$order = $stmt->fetch() ? $data : null;
$stmt->close();
if (!$order) { echo "Order not found."; exit; }

$stages = ['pending','washing','drying','folding','ready','delivered'];
$icons  = ['⏳','🫧','🌀','👕','✅','🚚'];
$labels = ['Pending','Washing','Drying','Folding','Ready','Delivered'];
$cur    = array_search($order['status'], $stages);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="60"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Order #<?= $order['id'] ?> – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>

    
    .order-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 22px;
    }
    .order-title {
      font-size: 1.6rem;
      font-weight: 900;
      color: #0f172a;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .order-title-ico {
      width: 44px; height: 44px;
      border-radius: 12px;
      background: linear-gradient(135deg,#f97316,#dc2626);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem;
      box-shadow: 0 4px 12px rgba(249,115,22,.35);
    }
    .order-meta {
      font-size: 0.82rem;
      color: #64748b;
      margin-top: 4px;
    }
    .order-meta span { margin: 0 4px; opacity: .4; }

    
    .tracker-card {
      background: #fff;
      border-radius: 18px;
      border: 1px solid #e2e8f0;
      padding: 24px 24px 20px;
      margin-bottom: 18px;
      box-shadow: 0 2px 12px rgba(0,0,0,.06);
    }
    .tracker-card-title {
      font-size: 0.95rem;
      font-weight: 800;
      color: #334155;
      margin-bottom: 24px;
    }

    
    .tracker-new {
      display: flex;
      align-items: center;
      padding: 0 8px;
      overflow-x: auto;
      padding-bottom: 12px;
    }
    .tracker-step-new {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      min-width: 70px;
      position: relative;
    }
    .t-dot {
      width: 48px; height: 48px;
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem;
      font-weight: 700;
      transition: all .3s;
      flex-shrink: 0;
      position: relative;
    }
    .t-dot.done {
      background: #16a34a; color: #fff;
      box-shadow: 0 4px 14px rgba(22,163,74,.35);
    }
    .t-dot.inactive {
      background: #f1f5f9;
      color: #94a3b8;
    }
    .t-dot.active {
      background: #16a34a; color: #fff;
      box-shadow: 0 0 0 0 rgba(22,163,74,.5);
    }
    .t-lbl {
      font-size: 0.68rem;
      font-weight: 700;
      color: #94a3b8;
      text-align: center;
      white-space: nowrap;
      letter-spacing: .3px;
    }
    .t-lbl.done-lbl, .t-lbl.active-lbl { color: #16a34a; }

    
    .t-line {
      flex: 1;
      height: 3px;
      border-radius: 2px;
      background: #e2e8f0;
      min-width: 20px;
      margin-bottom: 28px;
      flex-shrink: 0;
    }
    .t-line.done { background: #16a34a; }
    .t-line.active-next {
      background: linear-gradient(90deg, #16a34a, #e2e8f0);
      background-size: 200% 100%;
      animation: lineShimmer 1.4s linear infinite;
    }
    @keyframes lineShimmer {
      0%   { background-position: -200% center; }
      100% { background-position: 200% center; }
    }

    

    
    @keyframes hourglassSpin {
      0%,40%   { transform: rotate(0deg); }
      50%,90%  { transform: rotate(180deg); }
      100%     { transform: rotate(180deg); }
    }
    @keyframes pendingPulse {
      0%,100% { box-shadow: 0 0 0 0 rgba(234,179,8,.6); transform:scale(1); }
      50%     { box-shadow: 0 0 0 14px rgba(234,179,8,0); transform:scale(1.1); }
    }
    .t-dot.active.s-pending {
      background: #eab308; color: #fff;
      animation: pendingPulse 1.8s ease-in-out infinite;
    }
    .t-dot.active.s-pending .t-ico {
      display: inline-block;
      animation: hourglassSpin 2.4s ease-in-out infinite;
    }

    
    @keyframes washDot {
      0%,100% { box-shadow: 0 0 0 0 rgba(8,145,178,.5), 0 0 0 0 rgba(8,145,178,.3); }
      50%     { box-shadow: 0 0 0 10px rgba(8,145,178,.2), 0 0 0 20px rgba(8,145,178,0); }
    }
    @keyframes washIconWave {
      0%,100% { transform: rotate(-12deg) scale(1); }
      25%     { transform: rotate(0deg) scale(1.15); }
      50%     { transform: rotate(12deg) scale(1); }
      75%     { transform: rotate(0deg) scale(1.15); }
    }
    .t-dot.active.s-washing {
      background: #0891b2; color: #fff;
      animation: washDot 1.2s ease-in-out infinite;
    }
    .t-dot.active.s-washing .t-ico {
      display: inline-block;
      animation: washIconWave .8s ease-in-out infinite;
    }
    
    .t-dot.active.s-washing::before {
      content: '○';
      position: absolute;
      top: -22px; left: 50%;
      transform: translateX(-50%);
      font-size: .7rem;
      color: #0891b2;
      animation: bubbleRise1 1.4s ease-in infinite;
      border: none; background: none; border-radius: 0; inset: unset;
    }
    .t-dot.active.s-washing::after {
      content: '○';
      position: absolute;
      top: -18px; left: 65%;
      font-size: .5rem;
      color: #0891b2;
      animation: bubbleRise2 1.8s ease-in infinite .5s;
      border: none; background: none; border-radius: 0; inset: unset;
    }
    @keyframes bubbleRise1 {
      0%   { top: 4px;   opacity: 0; transform: translateX(-50%) scale(.5); }
      20%  { opacity: 1; }
      100% { top: -28px; opacity: 0; transform: translateX(-60%) scale(1); }
    }
    @keyframes bubbleRise2 {
      0%   { top: 4px;   opacity: 0; }
      20%  { opacity: .8; }
      100% { top: -26px; opacity: 0; }
    }

    
    @keyframes drumSpin {
      from { transform: rotate(0deg); }
      to   { transform: rotate(360deg); }
    }
    @keyframes dryingGlow {
      0%,100% { box-shadow: 0 0 0 0 rgba(99,102,241,.5); }
      50%     { box-shadow: 0 0 8px 8px rgba(99,102,241,.15); }
    }
    .t-dot.active.s-drying {
      background: #6366f1; color: #fff;
      animation: dryingGlow 1s ease-in-out infinite;
    }
    .t-dot.active.s-drying .t-ico {
      display: inline-block;
      animation: drumSpin .6s linear infinite;
    }

    
    @keyframes foldFlip {
      0%,100% { transform: scaleY(1) translateY(0); }
      30%     { transform: scaleY(.3) translateY(6px); }
      60%     { transform: scaleY(1.1) translateY(-2px); }
    }
    @keyframes foldingPulse {
      0%,100% { box-shadow: 0 0 0 0 rgba(16,185,129,.5); }
      50%     { box-shadow: 0 0 0 12px rgba(16,185,129,0); }
    }
    .t-dot.active.s-folding {
      background: #10b981; color: #fff;
      animation: foldingPulse 1.4s ease-in-out infinite;
    }
    .t-dot.active.s-folding .t-ico {
      display: inline-block;
      animation: foldFlip 1.2s ease-in-out infinite;
    }

    
    @keyframes readyBounce {
      0%,100% { transform: scale(1) translateY(0); }
      30%     { transform: scale(1.25) translateY(-5px); }
      60%     { transform: scale(.95) translateY(2px); }
    }
    @keyframes confettiRing {
      0%   { box-shadow: 0 0 0 0 rgba(34,197,94,.7), 0 0 0 0 rgba(34,197,94,.4); }
      60%  { box-shadow: 0 0 0 10px rgba(34,197,94,.1), 0 0 0 20px rgba(34,197,94,0); }
      100% { box-shadow: 0 0 0 14px rgba(34,197,94,0), 0 0 0 28px rgba(34,197,94,0); }
    }
    .t-dot.active.s-ready {
      background: #22c55e; color: #fff;
      animation: confettiRing 1s ease-out infinite;
    }
    .t-dot.active.s-ready .t-ico {
      display: inline-block;
      animation: readyBounce .9s cubic-bezier(.36,.07,.19,.97) infinite;
    }

    
    @keyframes truckDrive {
      0%   { transform: translateX(-6px); opacity: .6; }
      50%  { transform: translateX(6px);  opacity: 1; }
      100% { transform: translateX(-6px); opacity: .6; }
    }
    @keyframes deliveredGlow {
      0%,100% { box-shadow: 0 0 0 0 rgba(22,163,74,.6); }
      50%     { box-shadow: 0 0 16px 6px rgba(22,163,74,.15); }
    }
    .t-dot.active.s-delivered {
      background: #16a34a; color: #fff;
      animation: deliveredGlow 1.4s ease-in-out infinite;
    }
    .t-dot.active.s-delivered .t-ico {
      display: inline-block;
      animation: truckDrive 1s ease-in-out infinite;
    }

    
    .t-dot.active {
      position: relative;
    }
    .t-dot.active .ripple-ring {
      position: absolute;
      inset: -6px;
      border-radius: 50%;
      border: 2px solid currentColor;
      opacity: 0;
      animation: rippleOut 1.6s ease-out infinite;
    }
    .t-dot.active .ripple-ring:nth-child(2) {
      animation-delay: .8s;
    }
    @keyframes rippleOut {
      0%   { transform: scale(.8); opacity: .6; }
      100% { transform: scale(2);  opacity: 0; }
    }

    
    .active-status-banner {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      margin: 18px 0 4px;
      padding: 12px 20px;
      border-radius: 40px;
      font-size: 0.88rem;
      font-weight: 800;
      letter-spacing: .4px;
      animation: bannerPop .4s cubic-bezier(.34,1.56,.64,1) both;
    }
    @keyframes bannerPop {
      from { transform:scale(.85); opacity:0; }
      to   { transform:scale(1);   opacity:1; }
    }
    .banner-pending  { background:#fef9c3;color:#a16207; }
    .banner-washing  { background:#e0f2fe;color:#0891b2; }
    .banner-drying   { background:#ede9fe;color:#6366f1; }
    .banner-folding  { background:#d1fae5;color:#10b981; }
    .banner-ready    { background:#dcfce7;color:#16a34a; }
    .banner-delivered{ background:#f0fdf4;color:#15803d; }

    
    .status-alert {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 14px 18px;
      border-radius: 12px;
      margin-top: 18px;
      font-size: 0.88rem;
      font-weight: 600;
    }
    .status-alert.success {
      background: #dcfce7;
      border: 1px solid #86efac;
      color: #15803d;
    }
    .status-alert.warning {
      background: #fff7ed;
      border: 1px solid #fdba74;
      color: #c2410c;
    }
    .status-alert-ico { font-size: 1.4rem; flex-shrink: 0; }

    
    .details-card {
      background: #fff;
      border-radius: 18px;
      border: 1px solid #e2e8f0;
      padding: 24px;
      max-width: 520px;
      margin-bottom: 20px;
      box-shadow: 0 2px 12px rgba(0,0,0,.06);
    }
    .details-card-title {
      font-size: 0.95rem;
      font-weight: 800;
      color: #334155;
      margin-bottom: 18px;
    }
    .detail-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 11px 0;
      border-bottom: 1px solid #f1f5f9;
      font-size: 0.85rem;
    }
    .detail-row:last-child { border-bottom: none; }
    .detail-key {
      color: #64748b;
      font-weight: 500;
    }
    .detail-val {
      font-weight: 700;
      color: #0f172a;
      text-align: right;
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 22px;
      background: #1e293b;
      color: #cbd5e1;
      border-radius: 12px;
      font-weight: 700;
      font-size: 0.88rem;
      text-decoration: none;
      transition: background .15s, transform .1s;
    }
    .back-btn:hover { background: #334155; }

    @media (max-width: 480px) {
      .t-dot { width: 40px; height: 40px; font-size: 1.1rem; }
      .tracker-step-new { min-width: 54px; }
    }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-customer.php'; ?>
  <div class="main-content">

    
    <div class="order-header">
      <div>
        <div class="order-title">
          <div class="order-title-ico">📦</div>
          Order #<?= $order['id'] ?> Tracker
        </div>
        <div class="order-meta">
          <?= htmlspecialchars($order['service_type']) ?>
          <span>•</span>
          <?= ucfirst($order['delivery_type']) ?>
          <span>•</span>
          <?= date('M d, Y', strtotime($order['created_at'])) ?>
        </div>
      </div>
    </div>

    
    <div class="tracker-card">
      <div class="tracker-card-title">Order Status</div>

      <div class="tracker-new">
        <?php foreach($stages as $i => $s): ?>
          <?php
            $cls = $i < $cur ? 'done' : ($i == $cur ? 'active s-'.$s : 'inactive');
            $lblCls = $i <= $cur ? ($i < $cur ? 'done-lbl' : 'active-lbl') : '';
          ?>
          <div class="tracker-step-new">
            <div class="t-dot <?= $cls ?>">
              <?php if ($i == $cur): ?>
                <div class="ripple-ring"></div>
                <div class="ripple-ring"></div>
              <?php endif; ?>
              <span class="t-ico"><?= $icons[$i] ?></span>
            </div>
            <div class="t-lbl <?= $lblCls ?>"><?= $labels[$i] ?></div>
          </div>
          <?php if ($i < count($stages) - 1): ?>
            <div class="t-line <?= $i < $cur ? 'done' : ($i == $cur ? 'active-next' : '') ?>"></div>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>

      <?php
      $bannerData = [
        'pending'   => ['class'=>'banner-pending',   'ico'=>'⏳', 'msg'=>'We received your order. Preparing to wash…'],
        'washing'   => ['class'=>'banner-washing',   'ico'=>'🫧', 'msg'=>'Your laundry is currently being washed!'],
        'drying'    => ['class'=>'banner-drying',    'ico'=>'🌀', 'msg'=>'Almost done — your clothes are now drying!'],
        'folding'   => ['class'=>'banner-folding',   'ico'=>'👕', 'msg'=>'Looking fresh! Your clothes are being folded.'],
        'ready'     => ['class'=>'banner-ready',     'ico'=>'✅', 'msg'=>'Your laundry is ready for '.($order['delivery_type']==='pickup'?'pickup':'delivery').'!'],
        'delivered' => ['class'=>'banner-delivered', 'ico'=>'🚚', 'msg'=>'Order complete! Thank you for choosing LoyalWash.'],
      ];
      $b = $bannerData[$order['status']] ?? null;
      if ($b):
      ?>
      <div class="active-status-banner <?= $b['class'] ?>">
        <span style="font-size:1.3rem;"><?= $b['ico'] ?></span>
        <?= $b['msg'] ?>
      </div>
      <?php endif; ?>

      <?php if ($order['status'] === 'ready'): ?>
        <div class="status-alert warning">
          <span class="status-alert-ico">🔔</span>
          Your laundry is ready for <?= $order['delivery_type'] === 'pickup' ? 'pickup' : 'delivery' ?>! Please come collect it soon.
        </div>
      <?php elseif ($order['status'] === 'delivered'): ?>
        <div class="status-alert success">
          <span class="status-alert-ico">✅</span>
          Order completed!<?= $order['points_earned'] > 0 ? ' +' . $order['points_earned'] . ' loyalty points earned.' : '' ?>
        </div>
      <?php endif; ?>
    </div>

    
    <div class="details-card">
      <div class="details-card-title">Order Details</div>

      <div class="detail-row">
        <span class="detail-key">Service</span>
        <span class="detail-val"><?= htmlspecialchars($order['service_type']) ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-key">Delivery</span>
        <span class="detail-val"><?= ucfirst($order['delivery_type']) ?></span>
      </div>
      <?php if ($order['address']): ?>
      <div class="detail-row">
        <span class="detail-key">Address</span>
        <span class="detail-val"><?= htmlspecialchars($order['address']) ?></span>
      </div>
      <?php endif; ?>
      <?php if ($order['description']): ?>
      <div class="detail-row">
        <span class="detail-key">Description</span>
        <span class="detail-val" style="max-width:240px;text-align:right;"><?= nl2br(htmlspecialchars($order['description'])) ?></span>
      </div>
      <?php endif; ?>
      <div class="detail-row">
        <span class="detail-key">Status</span>
        <span class="detail-val"><span class="badge <?= $order['status'] ?>"><?= strtoupper($order['status']) ?></span></span>
      </div>
      <div class="detail-row">
        <span class="detail-key">Points Earned</span>
        <span class="detail-val">
          <?= $order['points_earned'] > 0
            ? '<span class="points-plus">+' . $order['points_earned'] . ' pts</span>'
            : '<span style="color:#94a3b8;">—</span>' ?>
        </span>
      </div>
      <?php if ($order['promo_applied']): ?>
      <div class="detail-row">
        <span class="detail-key">Promo</span>
        <span class="detail-val">🎁 <?= htmlspecialchars($order['promo_applied']) ?></span>
      </div>
      <?php endif; ?>
    </div>

    <a href="orders.php" class="back-btn">← Back to Orders</a>
    <?php if ($order['status'] === 'delivered'): ?>
    <a href="receipt.php?id=<?= $order['id'] ?>" class="back-btn" style="background:#16a34a;margin-left:10px;">🧾 View Receipt</a>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
