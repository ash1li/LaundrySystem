<?php require_once '../config.php';
if (!isLoggedIn()) redirect('../auth/login.php');

$success = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid      = $_SESSION['user_id'];
    $service  = trim($_POST['service_type'] ?? '');
    $desc     = trim($_POST['description'] ?? '');
    $delivery = $_POST['delivery_type'] ?? 'pickup';
    $address  = trim($_POST['address'] ?? '');
    $lat      = trim($_POST['lat'] ?? '');
    $lng      = trim($_POST['lng'] ?? '');

    
    $addons_json  = trim($_POST['addons'] ?? '');
    $addon_text   = '';
    $addons_price = 0;
    if ($addons_json) {
        $addons_data = json_decode($addons_json, true);
        if ($addons_data) {
            $addon_parts = [];
            foreach ($addons_data as $k => $a) {
                $addon_parts[]  = $a['name'] . ' (₱' . $a['price'] . ')';
                $addons_price  += floatval($a['price']);
            }
            $addon_text = "\nAdd-ons: " . implode(', ', $addon_parts);
        }
    }
    if ($addon_text) $desc .= $addon_text;

    
    if ($lat && $lng && $address) {
        $address .= " [LAT:{$lat},LNG:{$lng}]";
    }

    $stmt = $conn->prepare("INSERT INTO orders (user_id, service_type, description, delivery_type, address, addons_price) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param('issssd', $uid, $service, $desc, $delivery, $address, $addons_price);
    if ($stmt->execute()) {
        $success = 'Your laundry request has been submitted! The admin will confirm shortly.';
    } else {
        $error = 'Something went wrong. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="60"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Submit Inquiry – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  
  <link rel="stylesheet" href="../assets/leaflet/leaflet.css"/>
  <style>
    #map-container {
      display: none;
      margin-top: 12px;
      border-radius: 14px;
      overflow: hidden;
      border: 2px solid #bfdbfe;
      box-shadow: 0 4px 20px rgba(59,130,246,.2);
    }
    #map {
      height: 280px;
      width: 100%;
      z-index: 1;
    }
    .map-toolbar {
      display: flex;
      gap: 8px;
      align-items: center;
      padding: 10px 14px;
      background: #eff6ff;
      border-bottom: 1px solid #bfdbfe;
      flex-wrap: wrap;
    }
    .map-toolbar span {
      font-size: 0.78rem;
      color: #334155;
      font-weight: 600;
      flex: 1;
    }
    .map-btn {
      padding: 6px 14px;
      border-radius: 8px;
      border: none;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 5px;
      transition: all .15s;
    }
    .map-btn.locate { background:#2563eb;color:#fff; }
    .map-btn.locate:hover { background:#1d4ed8; }
    .map-btn.clear  { background:#f1f5f9;color:#475569; }
    .map-btn.clear:hover { background:#e2e8f0; }
    .map-coords {
      padding: 8px 14px;
      background: #f0fdf4;
      border-top: 1px solid #bbf7d0;
      font-size: 0.72rem;
      color: #15803d;
      font-weight: 600;
      display: none;
      align-items: center;
      gap: 6px;
    }

    .address-row {
      display: flex;
      gap: 8px;
      align-items: flex-end;
    }
    .address-row input { flex: 1; }
    .use-map-btn {
      padding: 13px 14px;
      background: #eff6ff;
      border: 1.5px solid #bfdbfe;
      border-radius: 10px;
      cursor: pointer;
      font-size: 0.82rem;
      font-weight: 700;
      color: #2563eb;
      white-space: nowrap;
      transition: all .15s;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .use-map-btn:hover { background: #dbeafe; }

    .leaflet-popup-content { font-size: 0.82rem; font-weight: 600; }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-customer.php'; ?>
  <div class="main-content">
    <div class="page-title">📋 Submit Laundry Request</div>
    <div class="page-subtitle">Fill in your laundry details and we'll get back to you shortly.</div>

    <?php if ($success): ?>
      <div class="alert success"><?= $success ?> <a href="orders.php">View Orders →</a></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:620px;">
      <form method="POST" id="inquiry-form">
        <input type="hidden" name="lat" id="hidden-lat"/>
        <input type="hidden" name="lng" id="hidden-lng"/>

        <div class="form-group">
          <label>Service Type</label>
          <select name="service_type" required>
            <option value="">-- Select Service --</option>
            <option value="Wash &amp; Dry">Wash &amp; Dry</option>
            <option value="Wash, Dry &amp; Fold">Wash, Dry &amp; Fold</option>
            <option value="Dry Clean">Dry Clean</option>
            <option value="Beddings &amp; Linens">Beddings &amp; Linens</option>
            <option value="Express Laundry">Express Laundry</option>
          </select>
        </div>

        <div class="form-group">
          <label>Description / Special Instructions</label>
          <textarea name="description" rows="4" placeholder="e.g. 3 bags of clothes, handle delicates with care..."></textarea>
        </div>

        <div class="form-group">
          <label>Delivery Type</label>
          <select name="delivery_type" id="delivery_type" onchange="toggleAddress()">
            <option value="pickup">Pickup (I'll pick it up)</option>
            <option value="delivery">Delivery (Send to my address)</option>
          </select>
        </div>

        
        <div class="form-group" id="address-group" style="display:none;">
          <label>Delivery Address</label>
          <div class="address-row">
            <input type="text" name="address" id="address-input"
                   placeholder="Pin your location on the map below" readonly
                   style="background:#f8fafc;cursor:default;"/>
          </div>          <div id="pin-required-msg" style="display:none;color:#dc2626;font-size:0.75rem;margin-top:5px;font-weight:600;">
            ⚠️ Please pin your location on the map before submitting.
          </div>

          
          <div id="map-container" style="display:block;margin-top:12px;">
            <div class="map-toolbar">
              <span>📍 Tap on the map or use GPS to pin your location</span>
              <button type="button" class="map-btn locate" onclick="locateMe()">
                🎯 Use My GPS
              </button>
              <button type="button" class="map-btn clear" onclick="clearPin()" id="clear-btn" style="display:none;">
                ✕ Clear
              </button>
            </div>
            <div id="map"></div>
            <div class="map-coords" id="map-coords">
              <span>✅</span>
              <span id="coords-text"></span>
            </div>
          </div>
        </div>

        
        <div class="form-group" style="margin-top:4px;">
          <label style="margin-bottom:10px;display:block;">✨ Add-ons <span style="font-size:0.72rem;color:#94a3b8;font-weight:400;">(optional)</span></label>
          <input type="hidden" name="addons" id="addons-input" value=""/>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            <?php
            $addons_list = [
              ['detergent',  '<img src="../images/detergent1.png" style="width:28px;height:28px;object-fit:contain;">', 'Detergent',   10],
              ['bleach',     '<img src="../images/bleach.png" style="width:28px;height:28px;object-fit:contain;">', 'Bleach',       10],
              ['fabcon',     '<img src="../images/fabcon.png" style="width:28px;height:28px;object-fit:contain;">', 'Fabcon',       10],
              ['kusot_babad','<img src="../images/kusot.png" style="width:28px;height:28px;object-fit:contain;">', 'Kusot/Babad',  25],
            ];
            foreach ($addons_list as [$key, $ico, $name, $price]):
            ?>
            <button type="button" id="addon-<?= $key ?>"
              onclick="toggleAddon('<?= $key ?>', '<?= $name ?>', <?= $price ?>)"
              style="display:flex;align-items:center;gap:10px;padding:11px 14px;background:#f8fafc;border:2px solid #e2e8f0;border-radius:12px;cursor:pointer;transition:all .18s;text-align:left;">
              <span style="font-size:1.4rem;line-height:1;"><?= $ico ?></span>
              <div>
                <div style="font-size:0.82rem;font-weight:700;color:#334155;"><?= $name ?></div>
                <div style="font-size:0.7rem;color:#94a3b8;">₱<?= $price ?></div>
              </div>
            </button>
            <?php endforeach; ?>
          </div>
          
          <div id="addon-total-row" style="display:none;margin-top:10px;background:#f0fdf4;border:1px solid #86efac;border-radius:10px;padding:10px 14px;display:none;align-items:center;justify-content:space-between;">
            <span style="font-size:0.82rem;font-weight:600;color:#15803d;">Selected Add-ons:</span>
            <span id="addon-summary" style="font-size:0.82rem;font-weight:800;color:#15803d;"></span>
          </div>
        </div>

        <button type="submit" class="btn-full" style="margin-top:8px;" onclick="return validateForm()">Submit Request</button>
      </form>
    </div>

    
    <div class="card" style="max-width:620px;margin-top:0;">
      <h3>📌 What happens next?</h3>
      <div style="margin-top:12px;display:flex;flex-direction:column;gap:10px;font-size:0.83rem;color:#555;">
        <div>✅ <strong>System saves</strong> your information automatically.</div>
        <div>📥 <strong>Admin receives</strong> your inquiry.</div>
        <div>💬 <strong>Admin confirms</strong> and responds.</div>
        <div>📦 <strong>Order is created</strong> and enters the laundry queue.</div>
        <div>🫧→🌀→👕→✅ <strong>Status updates</strong> through each stage.</div>
        <div>🔔 You'll be <strong>notified</strong> when your laundry is ready.</div>
        <div>🏅 <strong>Earn 10 loyalty points</strong> after pickup/delivery.</div>
      </div>
    </div>

  </div>
</div>

<script src="../assets/leaflet/leaflet.js"></script>
<script>
let map = null, marker = null;

const DEFAULT_LAT = 14.1200;
const DEFAULT_LNG = 122.9525;

const selectedAddons = {};

function toggleAddon(key, name, price) {
  const btn = document.getElementById('addon-' + key);
  if (selectedAddons[key]) {
    delete selectedAddons[key];
    btn.style.background = '#f8fafc';
    btn.style.borderColor = '#e2e8f0';
    btn.style.color = '';
  } else {
    selectedAddons[key] = { name, price };
    btn.style.background = '#f0fdf4';
    btn.style.borderColor = '#22c55e';
    btn.style.color = '#15803d';
  }
  updateAddonSummary();
}

function updateAddonSummary() {
  const keys = Object.keys(selectedAddons);
  const totalRow = document.getElementById('addon-total-row');
  const summary  = document.getElementById('addon-summary');
  const input    = document.getElementById('addons-input');
  if (keys.length === 0) {
    totalRow.style.display = 'none';
    input.value = '';
    return;
  }
  const names = keys.map(k => selectedAddons[k].name).join(', ');
  const total = keys.reduce((s, k) => s + selectedAddons[k].price, 0);
  totalRow.style.display = 'flex';
  summary.textContent = names + ' — ₱' + total;
  input.value = JSON.stringify(selectedAddons);
}

function toggleAddress() {
  const t = document.getElementById('delivery_type').value;
  const group = document.getElementById('address-group');
  const mapContainer = document.getElementById('map-container');
  group.style.display = t === 'delivery' ? 'block' : 'none';
  if (t === 'delivery') {
    mapContainer.style.display = 'block';
    setTimeout(initMap, 100);
  } else {
    mapContainer.style.display = 'none';
  }
}

function initMap() {
  if (map) {
    
    map.invalidateSize();
    return;
  }

  map = L.map('map', { zoomControl: true }).setView([DEFAULT_LAT, DEFAULT_LNG], 17);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/">OpenStreetMap</a>',
    maxZoom: 19,
  }).addTo(map);

  
  map.on('click', function(e) {
    placePin(e.latlng.lat, e.latlng.lng);
  });

  
  L.marker([DEFAULT_LAT, DEFAULT_LNG], {
    icon: L.divIcon({
      html: '<div style="background:#1d6fce;color:#fff;padding:6px 12px;border-radius:10px;font-size:12px;font-weight:800;white-space:nowrap;box-shadow:0 3px 10px rgba(0,0,0,.4);border:2px solid #fff;">🧺 JCK Laundry Shop</div>',
      className: '',
      iconAnchor: [70, 14]
    })
  }).addTo(map);

  
  setTimeout(() => map.invalidateSize(), 200);
}

function placePin(lat, lng) {
  if (marker) map.removeLayer(marker);

  const pinIcon = L.divIcon({
    html: '<div style="font-size:30px;line-height:1;filter:drop-shadow(0 2px 6px rgba(0,0,0,.5));">📍</div>',
    className: '',
    iconAnchor: [15, 30]
  });

  marker = L.marker([lat, lng], { icon: pinIcon, draggable: true }).addTo(map);

  marker.on('dragend', function(e) {
    const pos = e.target.getLatLng();
    reverseGeocode(pos.lat, pos.lng);
  });

  reverseGeocode(lat, lng);
  document.getElementById('clear-btn').style.display = 'inline-flex';
  document.getElementById('pin-required-msg').style.display = 'none';
}

function reverseGeocode(lat, lng) {
  document.getElementById('hidden-lat').value = lat.toFixed(6);
  document.getElementById('hidden-lng').value = lng.toFixed(6);
  document.getElementById('address-input').value = 'Getting address…';

  fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`)
    .then(r => r.json())
    .then(data => {
      if (data && data.display_name) {
        const a = data.address || {};
        const parts = [
          a.house_number,
          a.road || a.pedestrian || a.footway,
          a.suburb || a.neighbourhood || a.village || a.hamlet,
          a.city || a.town || a.municipality,
          a.state,
        ].filter(Boolean);

        const cleanAddr = parts.length > 0 ? parts.join(', ') : data.display_name;
        document.getElementById('address-input').value = cleanAddr;

        const coordsBar = document.getElementById('map-coords');
        coordsBar.style.display = 'flex';
        document.getElementById('coords-text').textContent =
          `${cleanAddr} — ${parseFloat(lat).toFixed(5)}, ${parseFloat(lng).toFixed(5)}`;

        if (marker) {
          marker.bindPopup(`<b>📍 Your Location</b><br><small>${cleanAddr}</small>`).openPopup();
        }
      }
    })
    .catch(() => {
      document.getElementById('address-input').value = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
    });
}

function locateMe() {
  if (!navigator.geolocation) {
    alert('Geolocation is not supported by your browser.');
    return;
  }
  const btn = document.querySelector('.map-btn.locate');
  btn.innerHTML = '⏳ Locating…';
  btn.disabled = true;

  navigator.geolocation.getCurrentPosition(
    function(pos) {
      const lat = pos.coords.latitude;
      const lng = pos.coords.longitude;
      if (!map) initMap();
      setTimeout(() => {
        map.setView([lat, lng], 17);
        placePin(lat, lng);
      }, 150);
      btn.innerHTML = '🎯 Use My GPS';
      btn.disabled = false;
    },
    function(err) {
      btn.innerHTML = '🎯 Use My GPS';
      btn.disabled = false;
      if (err.code === 1) {
        alert('Location access denied. Please allow location in browser settings, or tap the map manually.');
      } else {
        alert('Could not get location. Please tap the map to pin manually.');
      }
    },
    { enableHighAccuracy: true, timeout: 12000 }
  );
}

function clearPin() {
  if (marker) { map.removeLayer(marker); marker = null; }
  document.getElementById('address-input').value = '';
  document.getElementById('hidden-lat').value = '';
  document.getElementById('hidden-lng').value = '';
  document.getElementById('map-coords').style.display = 'none';
  document.getElementById('clear-btn').style.display = 'none';
}

function validateForm() {
  const delivery = document.getElementById('delivery_type').value;
  if (delivery === 'delivery') {
    const lat = document.getElementById('hidden-lat').value;
    if (!lat) {
      document.getElementById('pin-required-msg').style.display = 'block';
      document.getElementById('map').scrollIntoView({ behavior: 'smooth', block: 'center' });
      return false;
    }
  }
  return true;
}
</script>
</body>
</html>
