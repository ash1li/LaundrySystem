<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

$msg     = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cust_name    = trim($_POST['cust_name']    ?? '');
    $cust_phone   = trim($_POST['cust_phone']   ?? '');
    $service_type = trim($_POST['service_type'] ?? '');
    $kg_load      = trim($_POST['kg_load']      ?? '');
    $addons       = trim($_POST['addons']        ?? '');
    $price        = floatval($_POST['price']     ?? 0);
    $addons_price = floatval($_POST['addons_price'] ?? 0);
    $delivery_type= $_POST['delivery_type']     ?? 'pickup';
    $address      = trim($_POST['address']      ?? '');
    $notes        = trim($_POST['notes']        ?? '');
    $order_status = $_POST['order_status']      ?? 'delivered';

    if (!$cust_name || !$service_type || $price <= 0) {
        $msg      = '⚠️ Please fill in all required fields (Name, Service, Price).';
        $msg_type = 'error';
    } else {
        
        
        $safe_name  = $conn->real_escape_string($cust_name);
        $safe_phone = $conn->real_escape_string($cust_phone);

        
        if ($cust_phone) {
            $dummy_email = 'walkin_' . preg_replace('/\D/', '', $cust_phone) . '@walkin.local';
        } else {
            $dummy_email = 'walkin_' . time() . '_' . rand(100,999) . '@walkin.local';
        }
        $dummy_email_esc = $conn->real_escape_string($dummy_email);

        
        $existing = null;
        if ($cust_phone) {
            $existing = $conn->query("SELECT id FROM users WHERE email='$dummy_email_esc' LIMIT 1")->fetch_assoc();
        }

        if ($existing) {
            $user_id = $existing['id'];
            
            $conn->query("UPDATE users SET name='$safe_name', phone='$safe_phone' WHERE id=$user_id");
        } else {
            
            $dummy_pass = password_hash(uniqid('walkin_', true), PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, qr_code, loyalty_points) VALUES (?, ?, ?, ?, NULL, 0)");
            $stmt->bind_param('ssss', $cust_name, $dummy_email, $cust_phone, $dummy_pass);
            $stmt->execute();
            $user_id = $stmt->insert_id;
            $stmt->close();
        }

        
        $safe_service  = $conn->real_escape_string($service_type);
        $safe_kg       = $conn->real_escape_string($kg_load);
        $safe_addons   = $conn->real_escape_string($addons);
        $safe_address  = $conn->real_escape_string($address);
        $safe_notes    = $conn->real_escape_string($notes);
        $safe_delivery = $conn->real_escape_string($delivery_type);
        $safe_status   = $conn->real_escape_string($order_status);
        $total_price   = $price + $addons_price;

        $conn->query("INSERT INTO orders
            (user_id, service_type, description, status, delivery_type, address,
             kg_load, price, addons_price, points_earned)
            VALUES
            ($user_id, '$safe_service', '$safe_notes', '$safe_status', '$safe_delivery', '$safe_address',
             '$safe_kg', $price, $addons_price, 0)");
        $order_id = $conn->insert_id;

        
        
        
        $real_user = null;
        if ($cust_phone) {
            $ph = $conn->real_escape_string($cust_phone);
            $real_user = $conn->query("SELECT id, name FROM users WHERE phone='$ph' AND email NOT LIKE '%@walkin.local' LIMIT 1")->fetch_assoc();
        }
        if ($real_user && $order_status === 'delivered') {
            $pts = in_array($kg_load, ['7kg','8kg']) ? 15 : 10;
            $rid = $real_user['id'];
            $conn->query("UPDATE users SET loyalty_points=loyalty_points+$pts WHERE id=$rid");
            $note = $conn->real_escape_string('Walk-in Order #' . $order_id . ' – ' . $service_type);
            $conn->query("INSERT INTO loyalty_history (user_id, order_id, points_added, note) VALUES ($rid, $order_id, $pts, '$note')");
            $pts_msg = " +$pts loyalty points awarded to {$real_user['name']}'s account.";
        } else {
            $pts_msg = '';
        }

        $msg = "✅ Walk-in order #$order_id recorded successfully! ₱" . number_format($total_price, 2) . " saved to revenue." . $pts_msg;
        $msg_type = 'success';
    }
}

$service_options = [
    'Regular Wash'   => 'Regular Wash',
    'Wash & Dry'     => 'Wash & Dry',
    'Wash, Dry & Fold' => 'Wash, Dry & Fold',
    'Dry Clean'      => 'Dry Clean',
    'Express Wash'   => 'Express Wash',
    'Bulk Wash'      => 'Bulk Wash',
];

$kg_options = ['3kg','4kg','5kg','6kg','7kg','8kg','9kg','10kg','Bulk'];

$recent = $conn->query("
    SELECT o.*, u.name, u.phone
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE u.email LIKE '%@walkin.local'
    ORDER BY o.created_at DESC
    LIMIT 20
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Walk-in Order – Admin LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    .form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }
    .form-grid .full { grid-column: 1 / -1; }
    .form-group { display: flex; flex-direction: column; gap: 6px; }
    .form-group label {
      font-size: 0.78rem;
      font-weight: 700;
      color: #334155;
      text-transform: uppercase;
      letter-spacing: .4px;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
      padding: 10px 14px;
      border: 1.5px solid #e2e8f0;
      border-radius: 10px;
      font-size: 0.88rem;
      color: #0f172a;
      background: #fff;
      outline: none;
      transition: border-color .15s, background .15s;
    }
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
      border-color: #2563eb;
      background: #f8fafc;
    }
    .form-group .hint {
      font-size: 0.7rem;
      color: #94a3b8;
      margin-top: -2px;
    }
    .price-preview {
      background: linear-gradient(135deg, #f0fdf4, #dcfce7);
      border: 1.5px solid #86efac;
      border-radius: 14px;
      padding: 16px 20px;
      margin-top: 4px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
    }
    .price-preview .label { font-size: 0.82rem; color: #334155; }
    .price-preview .total { font-size: 1.6rem; font-weight: 900; color: #16a34a; }
    .section-title {
      font-size: 0.92rem;
      font-weight: 800;
      color: #334155;
      margin: 20px 0 12px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .section-title::after {
      content: '';
      flex: 1;
      height: 1.5px;
      background: #e2e8f0;
    }
    .status-badge-pending   { background:#fff7ed;color:#f97316; }
    .status-badge-delivered { background:#f0fdf4;color:#16a34a; }
    .status-badge-ready     { background:#eff6ff;color:#2563eb; }
    @media (max-width: 640px) {
      .form-grid { grid-template-columns: 1fr; }
      .form-grid .full { grid-column: 1; }
    }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">

    <div class="page-title">🧺 Walk-in Order Entry</div>
    <div class="page-subtitle">Record a sale for a customer who doesn't have an account — income will be tracked in Revenue.</div>

    <?php if ($msg): ?>
      <div class="alert <?= $msg_type === 'success' ? 'success' : 'error' ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card" style="padding: 24px;">
      <form method="POST" id="walkin-form" autocomplete="off">

        
        <div class="section-title">👤 Customer Information</div>
        <div class="form-grid">
          <div class="form-group">
            <label>Customer Name <span style="color:#dc2626;">*</span></label>
            <input type="text" name="cust_name" placeholder="e.g. Maria Santos" required
                   value="<?= htmlspecialchars($_POST['cust_name'] ?? '') ?>"/>
            <span class="hint">First and last name of the walk-in customer.</span>
          </div>
          <div class="form-group">
            <label>Phone Number</label>
            <input type="tel" name="cust_phone" placeholder="e.g. 09171234567"
                   value="<?= htmlspecialchars($_POST['cust_phone'] ?? '') ?>"/>
            <span class="hint">Optional — used to link to an existing loyalty account.</span>
          </div>
        </div>

        
        <div class="section-title">🧼 Service Details</div>
        <div class="form-grid">
          <div class="form-group">
            <label>Service Type <span style="color:#dc2626;">*</span></label>
            <select name="service_type" required>
              <option value="">— Select Service —</option>
              <?php foreach ($service_options as $val => $lbl): ?>
                <option value="<?= $val ?>" <?= ($_POST['service_type'] ?? '') === $val ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Load / Weight</label>
            <select name="kg_load">
              <option value="">— Select Load —</option>
              <?php foreach ($kg_options as $kg): ?>
                <option value="<?= $kg ?>" <?= ($_POST['kg_load'] ?? '') === $kg ? 'selected' : '' ?>><?= $kg ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Add-ons (optional)</label>
            <input type="text" name="addons" placeholder="e.g. Fabric conditioner, Bleach"
                   value="<?= htmlspecialchars($_POST['addons'] ?? '') ?>"/>
          </div>
          <div class="form-group">
            <label>Add-ons Price (₱)</label>
            <input type="number" name="addons_price" min="0" step="0.01" placeholder="0.00"
                   value="<?= htmlspecialchars($_POST['addons_price'] ?? '0') ?>"
                   oninput="updateTotal()"/>
          </div>
          <div class="form-group">
            <label>Service Price (₱) <span style="color:#dc2626;">*</span></label>
            <input type="number" name="price" min="1" step="0.01" placeholder="e.g. 150.00" required
                   value="<?= htmlspecialchars($_POST['price'] ?? '') ?>"
                   oninput="updateTotal()"/>
            <span class="hint">Base price for the service (excluding add-ons).</span>
          </div>
          <div class="form-group">
            <label>Order Status</label>
            <select name="order_status">
              <option value="delivered" <?= ($_POST['order_status'] ?? 'delivered') === 'delivered' ? 'selected' : '' ?>>✅ Delivered / Completed</option>
              <option value="ready"     <?= ($_POST['order_status'] ?? '') === 'ready'     ? 'selected' : '' ?>>📦 Ready for Pickup</option>
              <option value="pending"   <?= ($_POST['order_status'] ?? '') === 'pending'   ? 'selected' : '' ?>>⏳ Pending</option>
              <option value="washing"   <?= ($_POST['order_status'] ?? '') === 'washing'   ? 'selected' : '' ?>>🫧 Washing</option>
              <option value="drying"    <?= ($_POST['order_status'] ?? '') === 'drying'    ? 'selected' : '' ?>>🌀 Drying</option>
              <option value="folding"   <?= ($_POST['order_status'] ?? '') === 'folding'   ? 'selected' : '' ?>>👕 Folding</option>
            </select>
            <span class="hint">Set to "Delivered" to immediately count income in revenue.</span>
          </div>
        </div>

        
        <div class="section-title">🚚 Delivery / Pickup</div>
        <div class="form-grid">
          <div class="form-group">
            <label>Delivery Type</label>
            <select name="delivery_type" id="delivery_type" onchange="toggleAddress()">
              <option value="pickup"   <?= ($_POST['delivery_type'] ?? 'pickup') === 'pickup'   ? 'selected' : '' ?>>🏪 Pickup</option>
              <option value="delivery" <?= ($_POST['delivery_type'] ?? '') === 'delivery' ? 'selected' : '' ?>>🚚 Delivery</option>
            </select>
          </div>
          <div class="form-group" id="address-group" style="display:none;">
            <label>Delivery Address</label>
            <input type="text" name="address" placeholder="Street, Barangay, City"
                   value="<?= htmlspecialchars($_POST['address'] ?? '') ?>"/>
          </div>
          <div class="form-group full">
            <label>Notes / Description</label>
            <textarea name="notes" rows="2" placeholder="e.g. Extra softener, handle with care…"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
          </div>
        </div>

        
        <div class="price-preview">
          <div>
            <div class="label">💰 Total Amount to Collect</div>
            <div style="font-size:0.72rem;color:#94a3b8;margin-top:2px;">Service + Add-ons</div>
          </div>
          <div class="total" id="total-display">₱0.00</div>
        </div>

        <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
          <button type="submit" class="btn primary" style="padding:12px 28px;font-size:0.95rem;">
            💾 Save Walk-in Order
          </button>
          <button type="reset" class="btn" style="padding:12px 20px;background:#f1f5f9;color:#475569;" onclick="document.getElementById('total-display').textContent='₱0.00';">
            ↺ Clear Form
          </button>
        </div>

      </form>
    </div>

    
    <div class="section-title" style="margin-top:28px;">🕒 Recent Walk-in Orders</div>
    <div class="card">
      <div class="table-wrap">
        <?php if ($recent->num_rows === 0): ?>
          <p style="color:#94a3b8;font-size:0.85rem;padding:16px 0;">No walk-in orders recorded yet.</p>
        <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>
              <th>Customer</th>
              <th>Service</th>
              <th>Load</th>
              <th>Price</th>
              <th>Status</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($r = $recent->fetch_assoc()): ?>
            <?php $total = ($r['price'] ?? 0) + ($r['addons_price'] ?? 0); ?>
            <tr>
              <td style="font-weight:700;color:#64748b;">#<?= $r['id'] ?></td>
              <td>
                <div style="font-weight:700;"><?= htmlspecialchars($r['name']) ?></div>
                <div style="font-size:0.72rem;color:#94a3b8;"><?= htmlspecialchars($r['phone'] ?? '—') ?></div>
              </td>
              <td><?= htmlspecialchars($r['service_type'] ?? '—') ?></td>
              <td><?= htmlspecialchars($r['kg_load'] ?? '—') ?></td>
              <td style="font-weight:700;color:#15803d;">
                <?= $total > 0 ? '₱' . number_format($total, 2) : '—' ?>
              </td>
              <td><span class="badge <?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
              <td style="color:#64748b;white-space:nowrap;"><?= date('M d, Y g:i A', strtotime($r['created_at'])) ?></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
      <div style="padding:10px 0 0;font-size:0.75rem;color:#94a3b8;">
        Walk-in orders are linked to guest accounts and are included in all revenue reports.
      </div>
    </div>

  </div>
</div>

<script>
function updateTotal() {
  const price  = parseFloat(document.querySelector('[name="price"]').value)       || 0;
  const addons = parseFloat(document.querySelector('[name="addons_price"]').value) || 0;
  document.getElementById('total-display').textContent = '₱' + (price + addons).toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2});
}

function toggleAddress() {
  const dt = document.getElementById('delivery_type').value;
  document.getElementById('address-group').style.display = dt === 'delivery' ? '' : 'none';
}

toggleAddress();
<?php if (!empty($_POST['price'])): ?>
updateTotal();
<?php endif; ?>
</script>
</body>
</html>
