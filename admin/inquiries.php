<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

$cols = $conn->query("SHOW COLUMNS FROM orders LIKE 'kg_load'")->num_rows;
if ($cols == 0) $conn->query("ALTER TABLE orders ADD COLUMN kg_load VARCHAR(20) DEFAULT NULL");
$cols2 = $conn->query("SHOW COLUMNS FROM orders LIKE 'price'")->num_rows;
if ($cols2 == 0) $conn->query("ALTER TABLE orders ADD COLUMN price DECIMAL(10,2) DEFAULT NULL");

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_id'])) {
    $oid      = intval($_POST['confirm_id']);
    $kg_load  = $conn->real_escape_string(trim($_POST['kg_load'] ?? ''));
    $price    = floatval($_POST['price'] ?? 0);
    $pts      = intval($_POST['points_to_add'] ?? 10);
    $note     = "Order #{$oid} confirmed – {$kg_load} @ ₱{$price}";

    
    $order_data = $conn->query("SELECT addons_price FROM orders WHERE id=$oid")->fetch_assoc();
    $addons_price = floatval($order_data['addons_price'] ?? 0);
    $total_price  = $price + $addons_price;

    $conn->query("UPDATE orders SET status='washing', kg_load='$kg_load', price=$total_price WHERE id=$oid AND status='pending'");

    
    $order_info = $conn->query("SELECT o.user_id, o.service_type, o.delivery_type, u.name FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=$oid")->fetch_assoc();
    if ($order_info) {
        $dtype = $order_info['delivery_type'] === 'delivery' ? 'Delivery' : 'Pickup';
        $chatMsg = "Hi {$order_info['name']}! Your Order #{$oid} ({$order_info['service_type']}) has been confirmed!\n\n"
                 . "Load: {$kg_load}\n"
                 . "Base Price: P" . number_format($price, 2) . "\n"
                 . ($addons_price > 0 ? "Add-ons: P" . number_format($addons_price, 2) . "\n" : "")
                 . "Total: P" . number_format($total_price, 2) . "\n"
                 . "Type: {$dtype}\n\n"
                 . "Your laundry is now being washed. We will keep you updated on the progress!";
        $uid_chat = $order_info['user_id'];
        $stmt_chat = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'admin', ?)");
        $stmt_chat->bind_param('is', $uid_chat, $chatMsg);
        $stmt_chat->execute();
    }

    $msg = "Order #$oid confirmed! Moved to Washing. Base: ₱{$price} + Add-ons: ₱{$addons_price} = Total: ₱{$total_price} ({$kg_load}). Points will be awarded when delivered.";
}

$inquiries = $conn->query("SELECT o.*, u.name, u.email, u.phone FROM orders o JOIN users u ON o.user_id=u.id WHERE o.status='pending' ORDER BY o.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="30"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Inquiries – Admin LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">
    <div class="page-title">📥 Customer Inquiries</div>
    <div class="page-subtitle">Review and confirm pending service requests. Select kg load and price before accepting.</div>

    <?php if ($msg): ?><div class="alert success"><?= $msg ?></div><?php endif; ?>

    <?php if ($inquiries->num_rows === 0): ?>
      <div class="card"><p style="color:#888;">No pending inquiries.</p></div>
    <?php else: ?>
    <?php while($o = $inquiries->fetch_assoc()): ?>
    <div class="card" style="max-width:640px;margin-bottom:16px;">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;">
        <div>
          <div style="font-weight:700;font-size:1rem;">Order #<?= $o['id'] ?> — <?= htmlspecialchars($o['service_type']) ?></div>
          <div style="font-size:0.8rem;color:#888;margin-top:2px;"><?= date('M d, Y g:i A', strtotime($o['created_at'])) ?></div>
        </div>
        <span class="badge pending">Pending</span>
      </div>
      <hr style="margin:12px 0;border-color:#eee;"/>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:0.83rem;color:#555;margin-bottom:12px;">
        <div>👤 <strong><?= htmlspecialchars($o['name']) ?></strong></div>
        <div>📧 <?= htmlspecialchars($o['email']) ?></div>
        <div>📞 <?= htmlspecialchars($o['phone'] ?? '—') ?></div>
        <div>🚗 <?= ucfirst($o['delivery_type']) ?></div>
        <?php if ($o['address']): ?>
        <div style="grid-column:span 2;">📍 <?= htmlspecialchars($o['address']) ?></div>
        <?php endif; ?>
        <?php if ($o['description']): ?>
        <div style="grid-column:span 2;">📝 <?= nl2br(htmlspecialchars($o['description'])) ?></div>
        <?php endif; ?>
      </div>
      <form method="POST">
        <input type="hidden" name="confirm_id" value="<?= $o['id'] ?>"/>

        
        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:14px;">
          <div style="font-size:0.82rem;font-weight:800;color:#0f172a;margin-bottom:12px;">⚖️ Select Load Size &amp; Price</div>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;" id="kg-grid-<?= $o['id'] ?>">
            <?php
            $kg_options = [
              ['5kg',  150, 10, '5kg / load'],
              ['6kg',  160, 10, '6kg / load'],
              ['7kg',  170, 15, '7kg / load'],
              ['8kg',  180, 15, '8kg / load'],
              ['6kg-comforter', 170, 10, '6kg max / Comforter'],
              ['4kg-blanket',   160, 10, '4kg – Blanket/Bedsheet/Towel'],
            ];
            foreach ($kg_options as $i => [$kg, $price, $pts, $label]):
              $is_small = in_array($kg, ['5kg','6kg','6kg-comforter','4kg-blanket']);
              $color    = $is_small ? '#1565c0' : '#7c3aed';
              $bg       = $is_small ? '#eff6ff' : '#faf5ff';
              $border   = $is_small ? '#bfdbfe' : '#d8b4fe';
            ?>
            <label style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:2px solid <?= $border ?>;border-radius:10px;background:<?= $bg ?>;cursor:pointer;transition:all .15s;"
                   id="lbl-<?= $o['id'] ?>-<?= $i ?>"
                   onmouseover="this.style.borderColor='<?= $color ?>'"
                   onmouseout="if(!document.getElementById('kg-<?= $o['id'] ?>-<?= $i ?>').checked)this.style.borderColor='<?= $border ?>'">
              <input type="radio" name="kg_load" value="<?= $kg ?>"
                     id="kg-<?= $o['id'] ?>-<?= $i ?>"
                     data-price="<?= $price ?>" data-pts="<?= $pts ?>"
                     onchange="updatePriceDisplay(<?= $o['id'] ?>)"
                     style="accent-color:<?= $color ?>;width:16px;height:16px;flex-shrink:0;"
                     <?= $i === 0 ? 'checked' : '' ?>>
              <div>
                <div style="font-weight:800;font-size:0.85rem;color:<?= $color ?>;"><?= $label ?></div>
                <div style="font-size:0.72rem;color:#64748b;margin-top:1px;">₱<?= $price ?> &nbsp;•&nbsp; +<?= $pts ?> pts</div>
              </div>
            </label>
            <?php endforeach; ?>
          </div>

          
          <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <div style="flex:1;background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;">
              <span style="font-size:0.75rem;color:#64748b;font-weight:600;">💰 Price</span>
              <span id="price-display-<?= $o['id'] ?>" style="font-size:1.1rem;font-weight:900;color:#0f172a;">₱150</span>
            </div>
            <div style="flex:1;background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;">
              <span style="font-size:0.75rem;color:#15803d;font-weight:600;">🏅 Points</span>
              <span id="pts-display-<?= $o['id'] ?>" style="font-size:1.1rem;font-weight:900;color:#15803d;">+10</span>
            </div>
          </div>

          <input type="hidden" name="price" id="price-input-<?= $o['id'] ?>" value="150"/>
          <input type="hidden" name="points_to_add" id="pts-input-<?= $o['id'] ?>" value="10"/>
        </div>

        <button type="submit" class="btn green" style="width:100%;justify-content:center;padding:12px;">
          ✅ Confirm &amp; Start Processing
        </button>
      </form>
    </div>
    <?php endwhile; ?>
    <?php endif; ?>
  </div>
</div>
<script>
function updatePriceDisplay(orderId) {
  const selected = document.querySelector(`
  if (!selected) return;
  const price = selected.dataset.price;
  const pts   = selected.dataset.pts;
  document.getElementById(`price-display-${orderId}`).textContent = '₱' + price;
  document.getElementById(`pts-display-${orderId}`).textContent   = '+' + pts;
  document.getElementById(`price-input-${orderId}`).value = price;
  document.getElementById(`pts-input-${orderId}`).value   = pts;

  
  document.querySelectorAll(`
    l.style.borderWidth = '2px';
    l.style.boxShadow = '';
  });
  const lbl = selected.closest('label');
  if (lbl) { lbl.style.borderWidth = '3px'; lbl.style.boxShadow = '0 2px 10px rgba(0,0,0,.12)'; }
}

document.querySelectorAll('input[type=radio][data-price]').forEach(r => {
  if (r.checked) {
    const id = r.name === 'kg_load' ? r.closest('form').querySelector('[name=confirm_id]').value : null;
    if (id) updatePriceDisplay(id);
  }
});
</script>
</body>
</html>
