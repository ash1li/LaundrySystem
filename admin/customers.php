<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

if ($conn->query("SHOW COLUMNS FROM users LIKE 'stamp_count'")->num_rows == 0)
    $conn->query("ALTER TABLE users ADD COLUMN stamp_count INT DEFAULT 0");
if ($conn->query("SHOW COLUMNS FROM users LIKE 'stamp_redeemed'")->num_rows == 0)
    $conn->query("ALTER TABLE users ADD COLUMN stamp_redeemed TINYINT(1) DEFAULT 0");

$msg = '';
$msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redeem_id'])) {
    $rid = intval($_POST['redeem_id']);
    $stamp_user = $conn->query("SELECT stamp_count, stamp_redeemed, name FROM users WHERE id=$rid")->fetch_assoc();
    if ($stamp_user && $stamp_user['stamp_count'] >= 10 && $stamp_user['stamp_redeemed'] == 0) {
        $conn->query("UPDATE users SET stamp_redeemed=1 WHERE id=$rid");
        
        $note_msg = "🎉 Congratulations! Your 10-stamp card has been redeemed for a FREE WASH! Thank you for your loyalty. See you at the shop!";
        $stmt_n = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'admin', ?)");
        $stmt_n->bind_param('is', $rid, $note_msg);
        $stmt_n->execute();
        $msg = "Free wash redeemed for " . htmlspecialchars($stamp_user['name']) . "!";
    } else {
        $msg = "Cannot redeem: customer has not completed 10 stamps or already redeemed.";
        $msg_type = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $did = intval($_POST['delete_id']);

    
    $conn->query("DELETE FROM messages      WHERE user_id = $did");
    $conn->query("DELETE FROM loyalty_history WHERE user_id = $did");
    $conn->query("DELETE FROM orders         WHERE user_id = $did");
    $conn->query("DELETE FROM users          WHERE id = $did");

    $msg = "Customer account and all related data deleted successfully.";
    $msg_type = 'success';
}

$customers = $conn->query("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) total_orders FROM users u WHERE u.email NOT LIKE '%@walkin.local' ORDER BY u.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="refresh" content="30"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Customers – Admin JCK Laundry</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
  <style>
    .delete-btn {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 7px 12px;
      background: 
      color: 
      border: 1px solid 
      border-radius: 8px;
      font-size: 0.75rem;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      transition: all .15s;
      white-space: nowrap;
    }
    .delete-btn:hover {
      background: 
      color: 
      border-color: 
      transform: translateY(-1px);
    }

    
    .confirm-modal {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,.55);
      z-index: 500;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .confirm-modal.show { display: flex; }
    .confirm-box {
      background: 
      border-radius: 20px;
      padding: 32px 28px;
      max-width: 380px;
      width: 100%;
      box-shadow: 0 20px 60px rgba(0,0,0,.25);
      text-align: center;
    }
    .confirm-box .warn-ico { font-size: 3rem; margin-bottom: 12px; }
    .confirm-box h3 { font-size: 1.1rem; font-weight: 800; color: 
    .confirm-box p  { font-size: 0.85rem; color: 
    .confirm-box .confirm-name { font-weight: 800; color: 
    .confirm-actions { display: flex; gap: 10px; }
    .confirm-actions button {
      flex: 1;
      padding: 12px;
      border-radius: 10px;
      font-size: 0.9rem;
      font-weight: 700;
      cursor: pointer;
      border: none;
      transition: all .15s;
    }
    .btn-cancel-del { background: 
    .btn-cancel-del:hover { background: 
    .btn-confirm-del { background: 
    .btn-confirm-del:hover { background: 
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content">
    <div class="page-title">👥 Customers</div>
    <div class="page-subtitle">All registered JCK Laundry members. Click <strong>Print Card</strong> to generate a loyalty card.</div>

    <?php if ($msg): ?>
      <div class="alert <?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card">
      <div class="table-wrap">
      <table>
        <thead>
          <tr><th>
        </thead>
        <tbody>
        <?php $i = 1; while($c = $customers->fetch_assoc()): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($c['name']) ?></td>
            <td><?= htmlspecialchars($c['email']) ?></td>
            <td><?= htmlspecialchars($c['phone'] ?? '—') ?></td>
            <td>
              <div id="qr-mini-<?= $c['id'] ?>" style="display:inline-block;"></div>
              <script>
                new QRCode(document.getElementById("qr-mini-<?= $c['id'] ?>"), {
                  text: "<?= htmlspecialchars($c['qr_code']) ?>",
                  width: 56, height: 56,
                  colorDark: "#1565c0", colorLight: "#ffffff"
                });
              </script>
              <div style="font-size:0.65rem;color:#888;margin-top:2px;"><?= htmlspecialchars($c['qr_code']) ?></div>
            </td>
            <td><span class="points-plus"><?= $c['loyalty_points'] ?> pts</span></td>
            <td><?= $c['total_orders'] ?></td>
            <td>
              <?php
                $sc = intval($c['stamp_count'] ?? 0);
                $sr = intval($c['stamp_redeemed'] ?? 0);
              ?>
              <?php if ($sr): ?>
                <span style="background:#dcfce7;color:#16a34a;border:1px solid #86efac;border-radius:8px;padding:3px 8px;font-size:0.7rem;font-weight:800;">Redeemed</span>
              <?php elseif ($sc >= 10): ?>
                <span style="background:#fef9c3;color:#a16207;border:1px solid #fde68a;border-radius:8px;padding:3px 8px;font-size:0.7rem;font-weight:800;">10/10 Ready!</span>
              <?php else: ?>
                <span style="font-size:0.8rem;font-weight:700;color:#2563eb;"><?= $sc ?>/10</span>
              <?php endif; ?>
            </td>
            <td><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
            <td style="display:flex;gap:6px;flex-wrap:wrap;">
              
              <a href="print-card.php?id=<?= $c['id'] ?>" target="_blank"
                 style="display:inline-flex;align-items:center;gap:5px;padding:7px 12px;background:#1d6fce;color:#fff;border-radius:8px;font-size:0.75rem;font-weight:700;text-decoration:none;white-space:nowrap;transition:background .15s,transform .1s;"
                 onmouseover="this.style.background='#16a34a';this.style.transform='translateY(-1px)'"
                 onmouseout="this.style.background='#1d6fce';this.style.transform='translateY(0)'">
                🖨️ Print Card
              </a>
              
              <?php if (!$sr && $sc >= 10): ?>
                <form method="POST" style="margin:0;">
                  <input type="hidden" name="redeem_id" value="<?= $c['id'] ?>"/>
                  <button type="submit" style="display:inline-flex;align-items:center;gap:5px;padding:7px 12px;background:#16a34a;color:#fff;border:none;border-radius:8px;font-size:0.75rem;font-weight:700;cursor:pointer;white-space:nowrap;transition:all .15s;"
                    onmouseover="this.style.background='#15803d'" onmouseout="this.style.background='#16a34a'"
                    onclick="return confirm('Mark free wash as redeemed for <?= htmlspecialchars($c['name'], ENT_QUOTES) ?>?')">
                    🎁 Mark Redeemed
                  </button>
                </form>
              <?php endif; ?>
              
              <button class="delete-btn"
                onclick="confirmDelete(<?= $c['id'] ?>, '<?= htmlspecialchars($c['name'], ENT_QUOTES) ?>', <?= $c['total_orders'] ?>)">
                🗑️ Delete
              </button>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>

<div class="confirm-modal" id="confirm-modal">
  <div class="confirm-box">
    <div class="warn-ico">⚠️</div>
    <h3>Delete Customer Account?</h3>
    <p>
      You are about to permanently delete
      <span class="confirm-name" id="modal-name"></span>.<br><br>
      This will also delete:
      <br>• All their <strong id="modal-orders"></strong> orders
      <br>• All loyalty points history
      <br>• All chat messages
    </p>
    <p style="color:#dc2626;font-weight:700;font-size:0.82rem;">This action cannot be undone.</p>
    <div class="confirm-actions">
      <button class="btn-cancel-del" onclick="closeModal()">Cancel</button>
      <form method="POST" style="flex:1;margin:0;">
        <input type="hidden" name="delete_id" id="modal-delete-id"/>
        <button type="submit" class="btn-confirm-del" style="width:100%;">Yes, Delete</button>
      </form>
    </div>
  </div>
</div>

<script>
function confirmDelete(id, name, orders) {
  document.getElementById('modal-name').textContent    = name;
  document.getElementById('modal-orders').textContent  = orders;
  document.getElementById('modal-delete-id').value     = id;
  document.getElementById('confirm-modal').classList.add('show');
}
function closeModal() {
  document.getElementById('confirm-modal').classList.remove('show');
}
document.getElementById('confirm-modal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>
</body>
</html>
