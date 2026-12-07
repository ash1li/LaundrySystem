<?php require_once '../config.php';
if (!isLoggedIn()) redirect('../auth/login.php');

$uid = $_SESSION['user_id'];
$id  = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT o.*, u.name, u.email, u.phone, u.qr_code, u.loyalty_points FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=? AND o.user_id=?");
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
if (!$order) { echo "Receipt not found."; exit; }

if ($order['status'] !== 'delivered') {
    redirect('order-track.php?id=' . $id);
}

$receipt_no = 'LW-' . str_pad($order['id'], 5, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Receipt 
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    body { background: 

    .receipt-wrap {
      max-width: 480px;
      margin: 30px auto;
      padding: 0 16px 40px;
    }

    
    .receipt-actions {
      display: flex;
      gap: 10px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    .receipt-actions a, .receipt-actions button {
      padding: 9px 18px;
      border-radius: 10px;
      font-size: 0.85rem;
      font-weight: 700;
      text-decoration: none;
      border: none;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .btn-back-r  { background: 
    .btn-print-r { background: 

    
    .receipt-card {
      background: 
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 4px 24px rgba(0,0,0,.10);
    }

    
    .receipt-header {
      background: linear-gradient(135deg, 
      padding: 28px 28px 22px;
      color: 
      text-align: center;
      position: relative;
    }
    .receipt-header .shop-name {
      font-size: 1.4rem;
      font-weight: 900;
      letter-spacing: -0.3px;
      margin-bottom: 2px;
    }
    .receipt-header .shop-sub {
      font-size: 0.78rem;
      opacity: .8;
      margin-bottom: 16px;
    }
    .receipt-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(255,255,255,.2);
      border: 1px solid rgba(255,255,255,.3);
      border-radius: 20px;
      padding: 5px 14px;
      font-size: 0.8rem;
      font-weight: 700;
    }

    
    .receipt-tear {
      height: 16px;
      background: linear-gradient(-135deg, 
                  linear-gradient(135deg, 
      background-color: 
      background-size: 16px 16px;
      background-repeat: repeat-x;
      margin-top: -1px;
    }
    .receipt-tear.bottom {
      background: linear-gradient(-135deg, 
                  linear-gradient(135deg, 
      background-color: 
      background-size: 16px 16px;
      background-repeat: repeat-x;
    }

    
    .receipt-body { padding: 20px 28px; }

    .receipt-no {
      text-align: center;
      font-size: 0.72rem;
      color: 
      font-weight: 600;
      letter-spacing: 1px;
      text-transform: uppercase;
      margin-bottom: 18px;
    }
    .receipt-no strong { color: 

    
    .dash-line {
      border: none;
      border-top: 2px dashed 
      margin: 14px 0;
    }

    
    .r-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      padding: 7px 0;
      font-size: 0.85rem;
    }
    .r-key   { color: 
    .r-val   { font-weight: 700; color: 

    
    .points-box {
      background: linear-gradient(135deg, 
      border: 2px solid 
      border-radius: 14px;
      padding: 16px 20px;
      text-align: center;
      margin: 18px 0;
    }
    .points-box .pts-earned {
      font-size: 2.4rem;
      font-weight: 900;
      color: 
      line-height: 1;
    }
    .points-box .pts-label {
      font-size: 0.78rem;
      color: 
      font-weight: 600;
      margin-top: 4px;
    }
    .points-box .pts-total {
      font-size: 0.72rem;
      color: 
      margin-top: 6px;
    }

    
    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      background: 
      color: 
      border: 1px solid 
      border-radius: 20px;
      padding: 4px 12px;
      font-size: 0.75rem;
      font-weight: 700;
    }

    
    .receipt-footer {
      background: 
      padding: 16px 28px;
      text-align: center;
      font-size: 0.72rem;
      color: 
      line-height: 1.8;
      border-top: 1px solid 
    }
    .receipt-footer strong { color: 

    
    .paid-stamp {
      text-align: center;
      margin: 14px 0 0;
    }
    .paid-stamp span {
      display: inline-block;
      border: 3px solid 
      color: 
      font-size: 1.4rem;
      font-weight: 900;
      padding: 4px 20px;
      border-radius: 8px;
      letter-spacing: 3px;
      transform: rotate(-3deg);
      opacity: .6;
    }

    @media print {
      body { background: 
      .receipt-actions { display: none; }
      .receipt-wrap { margin: 0 auto; padding: 0; }
      .receipt-card { box-shadow: none; border-radius: 0; }
      .receipt-tear, .receipt-tear.bottom { display: none; }
    }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-customer.php'; ?>
  <div class="main-content">

    <div class="receipt-wrap">

      
      <div class="receipt-actions">
        <a href="orders.php" class="btn-back-r">← Back to Orders</a>
        <button onclick="window.print()" class="btn-print-r">🖨️ Print Receipt</button>
      </div>

      <div class="receipt-card">

        
        <div class="receipt-header">
          <div class="shop-name">🧺 LoyalWash</div>
          <div class="shop-sub">Daet, Camarines Norte • Laundry Shop</div>
          <div class="receipt-badge">✅ PAID &amp; DELIVERED</div>
        </div>

        
        <div class="receipt-tear"></div>

        
        <div class="receipt-body">

          <div class="receipt-no">
            Official Receipt
            <strong><?= $receipt_no ?></strong>
          </div>

          
          <div class="r-row"><span class="r-key">Customer</span><span class="r-val"><?= htmlspecialchars($order['name']) ?></span></div>
          <div class="r-row"><span class="r-key">Phone</span><span class="r-val"><?= htmlspecialchars($order['phone'] ?? '—') ?></span></div>
          <div class="r-row"><span class="r-key">Card ID</span><span class="r-val" style="font-family:monospace;"><?= htmlspecialchars($order['qr_code']) ?></span></div>

          <hr class="dash-line"/>

          
          <div class="r-row"><span class="r-key">Order #</span><span class="r-val">#<?= $order['id'] ?></span></div>
          <div class="r-row"><span class="r-key">Service</span><span class="r-val"><?= htmlspecialchars($order['service_type'] ?? '—') ?></span></div>
          <?php if (!empty($order['kg_load'])): ?>
          <div class="r-row"><span class="r-key">Load Size</span><span class="r-val"><?= htmlspecialchars($order['kg_load']) ?></span></div>
          <?php endif; ?>
          <?php
            $base_price   = floatval($order['price'] ?? 0) - floatval($order['addons_price'] ?? 0);
            $addons_price = floatval($order['addons_price'] ?? 0);
            $total_price  = floatval($order['price'] ?? 0);
          ?>
          <?php if ($base_price > 0): ?>
          <div class="r-row"><span class="r-key">Service Price</span><span class="r-val">₱<?= number_format($base_price, 2) ?></span></div>
          <?php endif; ?>
          <?php if ($addons_price > 0): ?>
          <div class="r-row"><span class="r-key">Add-ons</span><span class="r-val">₱<?= number_format($addons_price, 2) ?></span></div>
          <?php endif; ?>
          <?php if ($total_price > 0): ?>
          <div class="r-row" style="border-top:2px solid #e2e8f0;margin-top:4px;padding-top:10px;">
            <span class="r-key" style="font-weight:800;color:#0f172a;">Amount Paid</span>
            <span class="r-val" style="color:#15803d;font-size:1.1rem;font-weight:900;">₱<?= number_format($total_price, 2) ?></span>
          </div>
          <?php endif; ?>
          <div class="r-row"><span class="r-key">Delivery</span><span class="r-val"><?= ucfirst($order['delivery_type']) ?></span></div>
          <?php if ($order['address']): ?>
          <div class="r-row">
            <span class="r-key">Address</span>
            <span class="r-val"><?= htmlspecialchars(preg_replace('/\[LAT:[^\]]+\]/', '', $order['address'])) ?></span>
          </div>
          <?php endif; ?>
          <?php if ($order['description']): ?>
          <div class="r-row">
            <span class="r-key">Description</span>
            <span class="r-val"><?= nl2br(htmlspecialchars($order['description'])) ?></span>
          </div>
          <?php endif; ?>
          <?php if ($order['promo_applied']): ?>
          <div class="r-row"><span class="r-key">Promo Applied</span><span class="r-val">🎁 <?= htmlspecialchars($order['promo_applied']) ?></span></div>
          <?php endif; ?>

          <hr class="dash-line"/>

          
          <div class="r-row"><span class="r-key">Order Date</span><span class="r-val"><?= date('M d, Y g:i A', strtotime($order['created_at'])) ?></span></div>
          <div class="r-row">
            <span class="r-key">Completed</span>
            <span class="r-val"><?= date('M d, Y g:i A', strtotime($order['updated_at'])) ?></span>
          </div>
          <div class="r-row">
            <span class="r-key">Status</span>
            <span class="r-val"><span class="status-pill">✅ Delivered</span></span>
          </div>

          
          <?php if ($order['points_earned'] > 0): ?>
          <hr class="dash-line"/>
          <div class="points-box">
            <div class="pts-earned">+<?= $order['points_earned'] ?></div>
            <div class="pts-label">🏅 Loyalty Points Earned</div>
            <div class="pts-total">Total balance: <strong><?= $order['loyalty_points'] ?? '—' ?> pts</strong></div>
          </div>
          <?php endif; ?>

          
          <div class="paid-stamp"><span>DELIVERED</span></div>

        </div>

        
        <div class="receipt-tear bottom"></div>

        
        <div class="receipt-footer">
          <strong>Thank you for choosing LoyalWash! 💙</strong>
          Earn 10 pts per order • Redeem for free services<br>
          © LoyalWash – Daet, Camarines Norte<br>
          This is your official digital receipt.
        </div>

      </div>
    </div>

  </div>
</div>
</body>
</html>
