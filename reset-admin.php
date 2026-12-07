<?php

$host = 'sql210.infinityfree.com';
$user = 'if0_43224322';
$pass = '09112156ley';
$db   = 'if0_43224322_loyalty_laundry';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('<p style="color:red;font-family:sans-serif;padding:20px;">DB Error: ' . $conn->connect_error . '</p>');
}

$msg     = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $hash = password_hash($password, PASSWORD_BCRYPT);

        
        $conn->query("DELETE FROM admins");
        $stmt = $conn->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
        $stmt->bind_param('ss', $username, $hash);
        if ($stmt->execute()) {
            $success = true;
            $msg = "SUCCESS! Admin reset.<br>Username: <b>$username</b><br>Password: <b>$password</b><br><br>Now delete this file and go login.";
        } else {
            $msg = "DB Error: " . $conn->error;
        }
    } else {
        $msg = "Fill in both fields.";
    }
}

$rows = $conn->query("SELECT id, username, password FROM admins");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8"/>
<title>Force Reset Admin</title>
<style>
  body { font-family: sans-serif; max-width: 500px; margin: 40px auto; padding: 0 20px; }
  input { display:block; width:100%; padding:10px; margin:8px 0 16px; border:2px solid 
  button { width:100%; padding:12px; background:
  .msg { padding:14px; border-radius:8px; margin-bottom:16px; font-size:0.95rem; }
  .ok  { background:
  .err { background:
  table { width:100%; border-collapse:collapse; margin-top:24px; font-size:0.82rem; }
  th,td { border:1px solid 
  th { background:
  .del { color:
</style>
</head>
<body>

<h2 style="color:#dc2626;">🔑 Force Reset Admin</h2>

<?php if ($msg): ?>
  <div class="msg <?= $success ? 'ok' : 'err' ?>"><?= $msg ?></div>
<?php endif; ?>

<?php if (!$success): ?>
<form method="POST">
  <label><b>New Username</b></label>
  <input type="text" name="username" value="admin" required/>

  <label><b>New Password</b></label>
  <input type="text" name="password" placeholder="type your password here" required/>

  <button type="submit">RESET ADMIN NOW</button>
</form>
<?php else: ?>
  <a href="auth/admin-login.php" style="display:block;text-align:center;margin-top:16px;padding:12px;background:#1d6fce;color:#fff;border-radius:8px;font-weight:700;text-decoration:none;">→ Go to Admin Login</a>
<?php endif; ?>

<h3 style="margin-top:24px;">Current admins table:</h3>
<table>
  <tr><th>ID</th><th>Username</th><th>Password (hash)</th></tr>
  <?php if ($rows && $rows->num_rows > 0): ?>
    <?php while ($r = $rows->fetch_assoc()): ?>
      <tr>
        <td><?= $r['id'] ?></td>
        <td><?= htmlspecialchars($r['username']) ?></td>
        <td style="font-size:0.7rem;word-break:break-all;"><?= htmlspecialchars($r['password']) ?></td>
      </tr>
    <?php endwhile; ?>
  <?php else: ?>
    <tr><td colspan="3" style="color:#dc2626;">No rows found — admins table may be empty!</td></tr>
  <?php endif; ?>
</table>

<div class="del">⚠️ DELETE this file from InfinityFree File Manager after you're done!</div>

</body>
</html>
