<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

if ($conn->query("SHOW COLUMNS FROM users LIKE 'stamp_count'")->num_rows == 0)
    $conn->query("ALTER TABLE users ADD COLUMN stamp_count INT DEFAULT 0");
if ($conn->query("SHOW COLUMNS FROM users LIKE 'stamp_redeemed'")->num_rows == 0)
    $conn->query("ALTER TABLE users ADD COLUMN stamp_redeemed TINYINT(1) DEFAULT 0");

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $oid    = intval($_POST['order_id']);
    $status = $_POST['new_status'];
    $allowed = ['pending','washing','drying','folding','ready','delivered'];

    if (in_array($status, $allowed)) {
        $conn->query("UPDATE orders SET status='$status' WHERE id=$oid");

        
        $o = $conn->query("SELECT o.*, u.name, u.phone FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=$oid")->fetch_assoc();

        
        $statusMessages = [
            'washing'   => "Hi {name}! Your laundry order #{id} ({svc}) has started WASHING. We will keep you updated!",
            'drying'    => "Hi {name}! Your laundry order #{id} ({svc}) is now DRYING. Almost there!",
            'folding'   => "Hi {name}! Your laundry order #{id} ({svc}) is being FOLDED and packed.",
            'ready'     => "Hi {name}! Your laundry order #{id} ({svc}) is now READY {dtype}. Please come collect it soon!",
            'delivered' => "Hi {name}! Your laundry order #{id} ({svc}) has been marked as DELIVERED. Thank you for choosing JCK Laundry Shop!",
        ];

        if ($o && isset($statusMessages[$status])) {
            $svc   = $o['service_type'] ?? 'Laundry';
            $dtype = $o['delivery_type'] === 'delivery' ? 'for delivery' : 'for pickup';
            $chatMsg = str_replace(
                ['{name}', '{id}', '{svc}', '{dtype}'],
                [$o['name'], $oid, $svc, $dtype],
                $statusMessages[$status]
            );
            $uid = $o['user_id'];
            $stmt2 = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'admin', ?)");
            $stmt2->bind_param('is', $uid, $chatMsg);
            $stmt2->execute();
        }

        if ($status === 'delivered') {
            if ($o && $o['points_earned'] == 0) {
                $kg  = $o['kg_load'] ?? '';
                $pts = in_array($kg, ['7kg','8kg']) ? 15 : 10;
                $conn->query("UPDATE orders SET points_earned=$pts WHERE id=$oid");
                $conn->query("UPDATE users SET loyalty_points=loyalty_points+$pts WHERE id={$o['user_id']}");
                $note = 'Order #' . $oid . ' delivered – ' . ($kg ?: $svc);
                $conn->query("INSERT INTO loyalty_history (user_id, order_id, points_added, note) VALUES ({$o['user_id']}, $oid, $pts, '$note')");

                
                $stamp_user = $conn->query("SELECT stamp_count, stamp_redeemed FROM users WHERE id={$o['user_id']}")->fetch_assoc();
                if ($stamp_user && $stamp_user['stamp_redeemed'] == 0 && $stamp_user['stamp_count'] < 10) {
                    $conn->query("UPDATE users SET stamp_count = stamp_count + 1 WHERE id={$o['user_id']}");
                }

                $msg = "Order #$oid marked as Delivered. +$pts loyalty points awarded! Customer notified via chat.";
            }
        } elseif ($status === 'ready') {
            
            if ($o && !empty($o['phone'])) {
                sendSmsNotification($o['phone'], $o['name'], $oid, $o['service_type'], $o['delivery_type']);
            }
            $msg = "Order #$oid marked as Ready. Customer notified via chat" . (!empty($o['phone']) ? " and SMS" : "") . "!";
        } else {
            $msg = "Order #$oid updated to " . ucfirst($status) . ". Customer notified via chat.";
        }
    }
}

$filter = $_GET['status'] ?? '';
$where  = $filter ? "WHERE o.status='$filter'" : '';
$orders = $conn->query("SELECT o.*, u.name, u.phone, (u.email LIKE '%@walkin.local') AS is_walkin FROM orders o JOIN users u ON o.user_id=u.id $where ORDER BY o.created_at DESC");
$stages = ['pending','washing','drying','folding','ready','delivered'];

$order_rows = [];
while ($o = $orders->fetch_assoc()) {
    $o['_lat'] = null;
    $o['_lng'] = null;
    $o['_clean_address'] = $o['address'] ?? '';
    if ($o['delivery_type'] === 'delivery' && $o['address']) {
        
        if (preg_match('/\[LAT:([-\d.]+),LNG:([-\d.]+)\]/', $o['address'], $m) ||
            preg_match('/\[.{0,8}?\s*([-\d]{2,}\.[\d]+),\s*([-\d]{2,}\.[\d]+)\]/', $o['address'], $m)) {
            $o['_lat'] = $m[1];
            $o['_lng'] = $m[2];
            $o['_clean_address'] = trim(preg_replace('/\s*\[[^\]]+\]/', '', $o['address']));
        }
    }
    $order_rows[] = $o;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="30"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Manage Orders – Admin LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <link rel="stylesheet" href="../assets/leaflet/leaflet.css"/>
  <style>
    .loc-btn {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 4px 10px;
      background: #eff6ff;
      color: #2563eb;
      border: 1px solid #bfdbfe;
      border-radius: 8px;
      font-size: 0.72rem;
      font-weight: 700;
      cursor: pointer;
      transition: all .15s;
      white-space: nowrap;
      text-decoration: none;
    }
    .loc-btn:hover { background: #dbeafe; opacity: 1; }

    
    .map-modal-bg {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,.6);
      backdrop-filter: blur(4px);
      z-index: 500;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .map-modal-bg.open { display: flex; }
    .map-modal {
      background: #fff;
      border-radius: 20px;
      width: 100%;
      max-width: 620px;
      overflow: hidden;
      box-shadow: 0 20px 60px rgba(0,0,0,.3);
      display: flex;
      flex-direction: column;
      max-height: 90vh;
    }
    .map-modal-header {
      padding: 16px 20px;
      background: linear-gradient(135deg,#1d4ed8,#0891b2);
      color: #fff;
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 10px;
    }
    .map-modal-header h3 { font-size: 1rem; font-weight: 800; margin-bottom: 3px; }
    .map-modal-header p  { font-size: 0.78rem; opacity: .85; line-height: 1.4; }
    .map-modal-close {
      background: rgba(255,255,255,.2);
      border: none;
      color: #fff;
      width: 32px; height: 32px;
      border-radius: 50%;
      font-size: 1rem;
      cursor: pointer;
      flex-shrink: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background .15s;
    }
    .map-modal-close:hover { background: rgba(255,255,255,.35); }

    

    #modal-map { height: 340px; width: 100%; }

    .map-modal-footer {
      padding: 14px 20px;
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }
    .map-modal-footer .addr-text { font-size: 0.82rem; color: #334155; font-weight: 600; flex: 1; }
    .map-modal-footer .gmaps-btn {
      padding: 8px 16px;
      background: #4285f4;
      color: #fff;
      border-radius: 10px;
      font-size: 0.8rem;
      font-weight: 700;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 6px;
      flex-shrink: 0;
      transition: background .15s;
    }
    .map-modal-footer .gmaps-btn:hover { background: #3367d6; opacity: 1; }
    .no-loc { font-size: 0.72rem; color: #94a3b8; font-style: italic; }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">
    <div class="page-title">📦 Manage Orders</div>
    <div class="page-subtitle">Update order status and view customer delivery locations.</div>

    <?php if ($msg): ?><div class="alert success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;">
      <a href="orders.php" class="btn sm <?= !$filter?'primary':'' ?>" style="<?= !$filter?'':'background:#e0e0e0;color:#333;' ?>">All</a>
      <?php foreach($stages as $s): ?>
        <a href="orders.php?status=<?= $s ?>" class="btn sm" style="<?= $filter===$s?'background:var(--blue);color:#fff;':'background:#e0e0e0;color:#333;' ?>"><?= ucfirst($s) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>
              <th>Customer</th>
              <th>Service</th>
              <th>Delivery</th>
              <th>Address / Location</th>
              <th>Status</th>
              <th>Update</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach($order_rows as $o): ?>
            <tr>
              <td style="font-weight:700;color:#64748b;">#<?= $o['id'] ?></td>
              <td>
                <div style="font-weight:700;"><?= htmlspecialchars($o['name']) ?>
                  <?php if ($o['is_walkin']): ?>
                    <span style="font-size:0.62rem;background:#fef9c3;color:#a16207;border:1px solid #fde68a;border-radius:6px;padding:1px 6px;margin-left:4px;font-weight:700;">Walk-in</span>
                  <?php endif; ?>
                </div>
                <div style="font-size:0.72rem;color:#94a3b8;"><?= htmlspecialchars($o['phone'] ?? '') ?></div>
              </td>
              <td><?= htmlspecialchars($o['service_type'] ?? '—') ?></td>
              <td>
                <?php if ($o['delivery_type'] === 'delivery'): ?>
                  <span class="badge" style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;">🚚 Delivery</span>
                <?php else: ?>
                  <span class="badge" style="background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;">🏪 Pickup</span>
                <?php endif; ?>
              </td>
              <td style="max-width:200px;">
                <?php if ($o['delivery_type'] === 'delivery'): ?>
                  <?php if ($o['_lat'] && $o['_lng']): ?>
                    
                    <div style="font-size:0.78rem;color:#334155;margin-bottom:5px;line-height:1.4;">
                      <?= htmlspecialchars($o['_clean_address']) ?>
                    </div>
                    <button class="loc-btn"
                      onclick="openMapModal(
                        <?= $o['id'] ?>,
                        '<?= htmlspecialchars($o['name'], ENT_QUOTES) ?>',
                        '<?= htmlspecialchars($o['_clean_address'], ENT_QUOTES) ?>',
                        <?= $o['_lat'] ?>,
                        <?= $o['_lng'] ?>
                      )">
                      📍 View on Map
                    </button>
                  <?php elseif ($o['address']): ?>
                    
                    <div style="font-size:0.78rem;color:#334155;line-height:1.4;">
                      <?= htmlspecialchars($o['_clean_address']) ?>
                    </div>
                  <?php else: ?>
                    <span class="no-loc">No address provided</span>
                  <?php endif; ?>
                <?php else: ?>
                  <span style="color:#94a3b8;font-size:0.78rem;">—</span>
                <?php endif; ?>
              </td>
              <td><span class="badge <?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span></td>
              <td>
                <form method="POST" style="display:flex;gap:6px;align-items:center;">
                  <input type="hidden" name="order_id" value="<?= $o['id'] ?>"/>
                  <select name="new_status" class="status-select">
                    <?php foreach($stages as $s): ?>
                      <option value="<?= $s ?>" <?= $o['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn sm green">Update</button>
                </form>
              </td>
              <td style="color:#64748b;white-space:nowrap;"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="map-modal-bg" id="map-modal-bg" onclick="if(event.target===this) closeMapModal()">
  <div class="map-modal">
    <div class="map-modal-header">
      <div>
        <h3 id="modal-title">📍 Customer Location</h3>
        <p id="modal-subtitle"></p>
      </div>
      <button class="map-modal-close" onclick="closeMapModal()">✕</button>
    </div>
    <div id="modal-map"></div>
    <div class="map-modal-footer">
      <div class="addr-text" id="modal-addr"></div>
      <a href="#" id="gmaps-link" target="_blank" class="gmaps-btn">
        🗺️ Open in Google Maps
      </a>
    </div>
  </div>
</div>

<script src="../assets/leaflet/leaflet.js"></script>
<script>
let modalMap = null, modalMarker = null;

const SHOP_LAT = 14.1200;
const SHOP_LNG = 122.9525;

function openMapModal(orderId, customerName, address, lat, lng) {
  document.getElementById('map-modal-bg').classList.add('open');
  document.getElementById('modal-title').textContent = '📍 ' + customerName + '\'s Location';
  document.getElementById('modal-subtitle').textContent = 'Order #' + orderId + ' · Delivery';
  document.getElementById('modal-addr').textContent = '📌 ' + address;
  document.getElementById('gmaps-link').href =
    'https://www.google.com/maps/dir/' + SHOP_LAT + ',' + SHOP_LNG + '/' + lat + ',' + lng;

  
  setTimeout(() => {
    if (modalMap) {
      modalMap.remove();
      modalMap = null;
    }

    modalMap = L.map('modal-map').setView([lat, lng], 16);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap',
      maxZoom: 19
    }).addTo(modalMap);

    
    const customerIcon = L.divIcon({
      html: '<div style="font-size:32px;line-height:1;filter:drop-shadow(0 2px 6px rgba(0,0,0,.4));">📍</div>',
      className: '',
      iconAnchor: [16, 32]
    });
    modalMarker = L.marker([lat, lng], { icon: customerIcon }).addTo(modalMap);
    modalMarker.bindPopup(
      '<b>📍 ' + customerName + '</b><br>' +
      '<span style="font-size:0.78rem;color:#555;">' + address + '</span>'
    ).openPopup();

    
    const shopIcon = L.divIcon({
      html: '<div style="background:#1d6fce;color:#fff;padding:5px 10px;border-radius:10px;font-size:11px;font-weight:800;white-space:nowrap;box-shadow:0 2px 8px rgba(0,0,0,.3);">🧺 LoyalWash Shop</div>',
      className: '',
      iconAnchor: [55, 10]
    });
    L.marker([SHOP_LAT, SHOP_LNG], { icon: shopIcon }).addTo(modalMap);

    
    const routeLine = L.polyline(
      [[SHOP_LAT, SHOP_LNG], [lat, lng]],
      { color: '#2563eb', weight: 3, dashArray: '8,6', opacity: .7 }
    ).addTo(modalMap);

    
    modalMap.fitBounds(routeLine.getBounds(), { padding: [40, 40] });

    
    const distKm = getDistanceKm(SHOP_LAT, SHOP_LNG, lat, lng);
    const midLat = (SHOP_LAT + parseFloat(lat)) / 2;
    const midLng = (SHOP_LNG + parseFloat(lng)) / 2;
    L.marker([midLat, midLng], {
      icon: L.divIcon({
        html: '<div style="background:rgba(255,255,255,.92);color:#1d4ed8;padding:3px 10px;border-radius:8px;font-size:11px;font-weight:800;border:1.5px solid #bfdbfe;box-shadow:0 2px 6px rgba(0,0,0,.1);">📏 ~' + distKm + ' km</div>',
        className: '',
        iconAnchor: [35, 10]
      })
    }).addTo(modalMap);

  }, 100);
}

function closeMapModal() {
  document.getElementById('map-modal-bg').classList.remove('open');
  if (modalMap) { modalMap.remove(); modalMap = null; }
}

function getDistanceKm(lat1, lng1, lat2, lng2) {
  const R = 6371;
  const dLat = (lat2 - lat1) * Math.PI / 180;
  const dLng = (lng2 - lng1) * Math.PI / 180;
  const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
            Math.cos(lat1 * Math.PI/180) * Math.cos(lat2 * Math.PI/180) *
            Math.sin(dLng/2) * Math.sin(dLng/2);
  return (R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a))).toFixed(1);
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMapModal(); });
</script>
</body>
</html>
