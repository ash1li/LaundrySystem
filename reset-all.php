<?php require_once 'config.php';
if (!isAdmin()) redirect('auth/admin-login.php');

$done = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_reset'])) {
    
    $queries = [
        "DELETE FROM messages",
        "DELETE FROM loyalty_history",
        "DELETE FROM orders",
        "DELETE FROM users",
        "ALTER TABLE orders AUTO_INCREMENT = 1",
        "ALTER TABLE users AUTO_INCREMENT = 1",
        "ALTER TABLE messages AUTO_INCREMENT = 1",
        "ALTER TABLE loyalty_history AUTO_INCREMENT = 1",
    ];

    foreach ($queries as $q) {
        if (!$conn->query($q)) {
            $errors[] = $conn->error . " — $q";
        }
    }

    $done = empty($errors);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <title>Reset All Records</title>
  <link rel="stylesheet" href="assets/style.css"/>
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f1f5f9;">
  <div style="background:#fff;border-radius:20px;padding:40px 36px;max-width:420px;width:100%;box-shadow:0 8px 30px rgba(0,0,0,.12);text-align:center;">

    <?php if ($done): ?>
      <div style="font-size:3rem;margin-bottom:12px;">✅</div>
      <h2 style="color:#16a34a;margin-bottom:8px;">All Records Cleared!</h2>
      <p style="color:#64748b;font-size:.85rem;margin-bottom:20px;">All orders, customers, messages, loyalty history and stamps have been deleted. Admin account is untouched.</p>
      <a href="admin/dashboard.php" style="display:inline-block;padding:12px 28px;background:#2563eb;color:#fff;border-radius:10px;font-weight:700;text-decoration:none;">Go to Dashboard</a>

    <?php elseif (!empty($errors)): ?>
      <div style="font-size:3rem;margin-bottom:12px;">❌</div>
      <h2 style="color:#dc2626;margin-bottom:8px;">Errors Occurred</h2>
      <?php foreach($errors as $e): ?>
        <p style="color:#dc2626;font-size:.78rem;background:#fee2e2;padding:8px;border-radius:6px;margin-bottom:6px;"><?= htmlspecialchars($e) ?></p>
      <?php endforeach; ?>
      <a href="admin/dashboard.php" style="display:inline-block;margin-top:14px;padding:12px 28px;background:#64748b;color:#fff;border-radius:10px;font-weight:700;text-decoration:none;">Back</a>

    <?php else: ?>
      <div style="font-size:3rem;margin-bottom:12px;">⚠️</div>
      <h2 style="color:#dc2626;margin-bottom:8px;">Reset All Records?</h2>
      <p style="color:#64748b;font-size:.85rem;line-height:1.7;margin-bottom:6px;">This will permanently delete:</p>
      <ul style="text-align:left;color:#334155;font-size:.83rem;margin-bottom:16px;line-height:2;">
        <li>✗ All <strong>orders</strong></li>
        <li>✗ All <strong>customers</strong></li>
        <li>✗ All <strong>messages</strong></li>
        <li>✗ All <strong>loyalty history</strong></li>
        <li>✗ All <strong>stamps</strong></li>
        <li style="color:#16a34a;">✓ Admin account — <strong>kept safe</strong></li>
      </ul>
      <p style="color:#dc2626;font-weight:700;font-size:.82rem;margin-bottom:20px;">This cannot be undone!</p>
      <form method="POST">
        <input type="hidden" name="confirm_reset" value="1"/>
        <button type="submit"
          style="width:100%;padding:14px;background:#dc2626;color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:800;cursor:pointer;margin-bottom:10px;"
          onclick="return confirm('Are you 100% sure? This will delete ALL records permanently!')">
          🗑️ Yes, Reset Everything
        </button>
      </form>
      <a href="admin/dashboard.php" style="display:inline-block;padding:10px 24px;background:#f1f5f9;color:#475569;border-radius:10px;font-weight:700;text-decoration:none;font-size:.88rem;">Cancel</a>
    <?php endif; ?>

  </div>
</body>
</html>
