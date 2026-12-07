<?php
$host = 'sql210.infinityfree.com';
$user = 'if0_43224322';
$pass = '09112156ley';
$db   = 'if0_43224322_loyalty_laundry';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die('DB Error: ' . $conn->connect_error);

$msg = '';

$test_hash = password_hash('test123', PASSWORD_BCRYPT);
$test_verify = password_verify('test123', $test_hash);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pw    = trim($_POST['pw'] ?? '');

    $res = $conn->query("SELECT id, name, email, password FROM users WHERE email='" . $conn->real_escape_string($email) . "' OR phone='" . $conn->real_escape_string($email) . "' LIMIT 1");
    $u = $res ? $res->fetch_assoc() : null;

    if (!$u) {
        $msg = '<span style="color:red">❌ User NOT FOUND in database for: ' . htmlspecialchars($email) . '</span>';
    } else {
        $hash_len    = strlen($u['password']);
        $hash_prefix = substr($u['password'], 0, 7);
        $verified    = password_verify($pw, $u['password']);
        $msg = '<div style="background:#f8fafc;padding:14px;border-radius:8px;margin-top:10px;">'
             . '<b>User found:</b> ' . htmlspecialchars($u['name']) . ' (ID: ' . $u['id'] . ')<br>'
             . '<b>Hash length:</b> ' . $hash_len . '<br>'
             . '<b>Hash prefix:</b> ' . htmlspecialchars($hash_prefix) . '<br>'
             . '<b>password_verify result:</b> ' . ($verified ? '<span style="color:green">✅ TRUE — password matches!</span>' : '<span style="color:red">❌ FALSE — password does NOT match</span>') . '<br>'
             . '</div>';

        
        if (!$verified && isset($_POST['force_reset']) && $_POST['force_reset'] === '1') {
            $new_hash = password_hash($pw, PASSWORD_BCRYPT);
            $conn->query("UPDATE users SET password='" . $conn->real_escape_string($new_hash) . "' WHERE id=" . (int)$u['id']);
            $msg .= '<div style="background:#dcfce7;padding:12px;border-radius:8px;margin-top:8px;color:#15803d;font-weight:700;">✅ Password forcefully reset to: <b>' . htmlspecialchars($pw) . '</b> — now try logging in!</div>';
        }
    }
}

$users = $conn->query("SELECT id, name, email, phone, LEFT(password,10) hash_start FROM users WHERE email NOT LIKE '%@walkin.local' ORDER BY id DESC LIMIT 10");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Login Debug</title>
<style>
  body{font-family:sans-serif;max-width:560px;margin:30px auto;padding:0 16px;}
  input{display:block;width:100%;padding:10px;margin:6px 0 14px;border:1.5px solid 
  button{width:100%;padding:12px;background:
  table{width:100%;border-collapse:collapse;font-size:0.82rem;margin-top:16px;}
  th,td{border:1px solid 
  th{background:
  .warn{background:
</style>
</head>
<body>
<h2>🔍 Login Debug Tool</h2>
<p style="font-size:0.82rem;color:#64748b;">Server: PHP <?= phpversion() ?> | password_hash test: <?= $test_verify ? '<span style="color:green">✅ Working</span>' : '<span style="color:red">❌ Broken</span>' ?></p>

<?php if ($msg) echo $msg; ?>

<form method="POST">
  <label><b>Email or Phone</b></label>
  <input type="text" name="email" placeholder="maganaotin@gmail.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>

  <label><b>Password to test</b></label>
  <input type="text" name="pw" placeholder="type password here (visible)" value="<?= htmlspecialchars($_POST['pw'] ?? '') ?>"/>

  <button type="submit">Test Login</button>

  <label style="display:flex;align-items:center;gap:8px;font-size:0.85rem;margin-bottom:12px;">
    <input type="checkbox" name="force_reset" value="1" style="width:auto;display:inline;margin:0;"/> 
    Also force-reset this password if it fails
  </label>
</form>

<h3 style="margin-top:20px;">Recent Users in DB:</h3>
<table>
  <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Hash starts with</th></tr>
  <?php while ($u = $users->fetch_assoc()): ?>
  <tr>
    <td><?= $u['id'] ?></td>
    <td><?= htmlspecialchars($u['name']) ?></td>
    <td><?= htmlspecialchars($u['email']) ?></td>
    <td><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
    <td><code><?= htmlspecialchars($u['hash_start']) ?>...</code></td>
  </tr>
  <?php endwhile; ?>
</table>

<div class="warn">⚠️ DELETE this file from InfinityFree after use!</div>
</body>
</html>
