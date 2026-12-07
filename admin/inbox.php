<?php require_once '../config.php';
if (!isAdmin()) redirect('../auth/admin-login.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['msg'], $_POST['user_id'])) {
    $uid = intval($_POST['user_id']);
    $msg = trim($_POST['msg']);
    if ($msg !== '') {
        $stmt = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'admin', ?)");
        $stmt->bind_param('is', $uid, $msg);
        $stmt->execute();
    }
    redirect("inbox.php?uid=$uid");
}

if (isset($_GET['poll'], $_GET['uid'])) {
    header('Content-Type: application/json');
    $uid   = intval($_GET['uid']);
    $after = intval($_GET['after'] ?? 0);
    $rows  = $conn->query("SELECT * FROM messages WHERE user_id=$uid AND id>$after ORDER BY id ASC");
    $out   = [];
    while ($r = $rows->fetch_assoc()) $out[] = $r;
    $conn->query("UPDATE messages SET is_read=1 WHERE user_id=$uid AND sender='customer'");
    echo json_encode($out); exit;
}

$selected_uid = intval($_GET['uid'] ?? 0);

$customers = $conn->query("
    SELECT u.id, u.name, u.phone,
           (SELECT COUNT(*) FROM messages m WHERE m.user_id=u.id AND m.sender='customer' AND m.is_read=0) AS unread,
           (SELECT created_at FROM messages m2 WHERE m2.user_id=u.id ORDER BY m2.created_at DESC LIMIT 1) AS last_msg
    FROM users u
    WHERE u.email NOT LIKE '%@walkin.local'
    ORDER BY last_msg DESC, u.name ASC
");

$chat_user = null;
$messages  = [];
if ($selected_uid) {
    $chat_user = $conn->query("SELECT * FROM users WHERE id=$selected_uid AND email NOT LIKE '%@walkin.local'")->fetch_assoc();
    if ($chat_user) {
        $res = $conn->query("SELECT * FROM messages WHERE user_id=$selected_uid ORDER BY id ASC");
        while ($r = $res->fetch_assoc()) $messages[] = $r;
        $conn->query("UPDATE messages SET is_read=1 WHERE user_id=$selected_uid AND sender='customer'");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Inbox – Admin | LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    .chat-wrap { display:flex; height:calc(100vh - 80px); gap:0; background:#f1f5f9; }

    .chat-sidebar { width:280px; flex-shrink:0; border-right:1px solid #e2e8f0; }
    .chat-sidebar-header { padding:16px 18px; font-weight:800; font-size:1rem; border-bottom:1px solid #e2e8f0; }
    .chat-list { flex:1; overflow-y:auto; }
    .chat-item { display:flex; align-items:center; gap:12px; padding:14px 16px; cursor:pointer; border-bottom:1px solid #e2e8f0; }
    .chat-item:hover { background:#f1f5f9; }
    .chat-item.active { background:#eff6ff; }
    .chat-avatar { width:40px; height:40px; border-radius:50%; background:linear-gradient(135deg,#2563eb,#7c3aed); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:800; font-size:1rem; }
    .chat-item-info { flex:1; min-width:0; }
    .chat-item-name { font-weight:700; font-size:0.88rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .chat-item-phone { font-size:0.72rem; color:#64748b; }
    .chat-unread { background:#dc2626; color:#fff; border-radius:50%; width:20px; height:20px; display:flex; align-items:center; justify-content:center; font-size:0.7rem; font-weight:800; }

    .chat-main { flex:1; display:flex; flex-direction:column; min-width:0; }
    .chat-header { padding:14px 20px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; gap:12px; }
    .chat-header-name { font-weight:800; font-size:1rem; }
    .chat-header-sub { font-size:0.75rem; color:#64748b; }
    .chat-messages { flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:10px; background:#f8fafc; }
    .chat-empty { flex:1; display:flex; align-items:center; justify-content:center; color:#94a3b8; }

    .bubble-wrap { display:flex; gap:8px; align-items:flex-end; }
    .bubble-wrap.admin { flex-direction:row-reverse; }
    .bubble { max-width:65%; padding:10px 14px; border-radius:16px; font-size:0.88rem; line-height:1.5; word-break:break-word; }
    .bubble.customer { background:#fff; color:#0f172a; }
    .bubble.admin    { background:#2563eb; color:#fff; }
    .bubble-time { font-size:0.62rem; color:#94a3b8; }

    .chat-input-wrap { padding:14px 16px; border-top:1px solid #e2e8f0; }
    .chat-input-row { display:flex; gap:10px; align-items:center; }
    .chat-input-row input { flex:1; padding:11px 14px; border:1.5px solid #e2e8f0; border-radius:10px; font-size:0.88rem; outline:none; }
    .chat-input-row input:focus { border-color:#2563eb; }
    .chat-input-row button[type=submit] { padding:11px 20px; background:#2563eb; color:#fff; border:none; border-radius:10px; font-weight:700; cursor:pointer; }
    .chat-input-row button[type=submit]:hover { background:#1d4ed8; }
    .refresh-btn { padding:10px 14px; background:#f1f5f9; color:#334155; border:1.5px solid #e2e8f0; border-radius:10px; font-weight:700; cursor:pointer; }
    .refresh-btn:hover { background:#e2e8f0; }

    .no-chat { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#94a3b8; }
    .no-chat span { font-size:3rem; }

    @media (max-width:640px) {
      .chat-sidebar { width:72px; }
      .chat-item-info, .chat-unread { display:none; }
      .chat-item { justify-content:center; padding:12px 8px; }
    }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-admin.php'; ?>
  <div class="main-content" style="padding:20px 24px 24px;">
    <div class="page-title">Customer Inbox</div>
    <div class="page-subtitle">Send and receive messages from your customers</div>

    <div class="chat-wrap">
      
      <div class="chat-sidebar">
        <div class="chat-sidebar-header">Conversations</div>
        <div class="chat-list">
          <?php
          $has_customers = false;
          while ($c = $customers->fetch_assoc()):
            $has_customers = true;
            $initials = strtoupper(substr($c['name'], 0, 1));
          ?>
          <a href="inbox.php?uid=<?= $c['id'] ?>" class="chat-item <?= $selected_uid == $c['id'] ? 'active' : '' ?>">
            <div class="chat-avatar"><?= $initials ?></div>
            <div class="chat-item-info">
              <div class="chat-item-name"><?= htmlspecialchars($c['name']) ?></div>
              <div class="chat-item-phone"><?= htmlspecialchars($c['phone'] ?? 'No phone') ?></div>
            </div>
            <?php if ($c['unread'] > 0): ?>
              <div class="chat-unread"><?= $c['unread'] ?></div>
            <?php endif; ?>
          </a>
          <?php endwhile; ?>
          <?php if (!$has_customers): ?>
            <div style="padding:24px;text-align:center;color:#94a3b8;font-size:0.82rem;">No customers yet</div>
          <?php endif; ?>
        </div>
      </div>

      
      <div class="chat-main">
        <?php if ($chat_user): ?>
          <div class="chat-header">
            <div class="chat-avatar" style="width:36px;height:36px;font-size:0.9rem;"><?= strtoupper(substr($chat_user['name'],0,1)) ?></div>
            <div>
              <div class="chat-header-name"><?= htmlspecialchars($chat_user['name']) ?></div>
              <div class="chat-header-sub"><?= htmlspecialchars($chat_user['phone'] ?? '') ?> &bull; <?= htmlspecialchars($chat_user['email']) ?></div>
            </div>
          </div>

          <div class="chat-messages" id="chat-messages">
            <?php if (empty($messages)): ?>
              <div class="chat-empty">No messages yet. Say hello!</div>
            <?php else: ?>
              <?php foreach ($messages as $m): ?>
                <div class="bubble-wrap <?= $m['sender'] ?>">
                  <div class="bubble <?= $m['sender'] ?>"><?= nl2br(htmlspecialchars($m['message'])) ?></div>
                  <div class="bubble-time"><?= date('g:i A', strtotime($m['created_at'])) ?></div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <div class="chat-input-wrap">
            <form class="chat-input-row" method="POST">
              <input type="hidden" name="user_id" value="<?= $selected_uid ?>"/>
              <input type="text" name="msg" placeholder="Type a reply…" autocomplete="off" id="msg-input"/>
              <button type="button" class="refresh-btn" onclick="loadNew()">Refresh</button>
              <button type="submit">Send</button>
            </form>
          </div>

        <?php else: ?>
          <div class="no-chat" style="opacity:0;"></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
const chatBox = document.getElementById('chat-messages');
if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

<?php if ($selected_uid): ?>
let lastId = <?= end($messages) ? end($messages)['id'] : 0 ?>;

function loadNew() {
  const xhr = new XMLHttpRequest();
  xhr.open('GET', 'inbox.php?poll=1&uid=<?= $selected_uid ?>&after=' + lastId, true);
  xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
  xhr.onload = function() {
    if (xhr.status !== 200) return;
    let msgs;
    try { msgs = JSON.parse(xhr.responseText); } catch(e) { return; }
    if (!msgs.length) return;
    const empty = chatBox.querySelector('.chat-empty');
    if (empty) empty.remove();
    msgs.forEach(function(m) {
      lastId = m.id;
      const wrap = document.createElement('div');
      wrap.className = 'bubble-wrap ' + m.sender;
      const d = new Date(m.created_at.replace(' ', 'T'));
      const t = d.toLocaleTimeString([], {hour:'numeric', minute:'2-digit'});
      wrap.innerHTML = '<div class="bubble ' + m.sender + '">' + m.message.replace(/\n/g,'<br>') + '</div><div class="bubble-time">' + t + '</div>';
      chatBox.appendChild(wrap);
      
      if (m.sender === 'customer' && document.hidden) {
        showNotif('New message from customer');
      }
    });
    chatBox.scrollTop = chatBox.scrollHeight;
  };
  xhr.send();
}

setInterval(loadNew, 3000);

document.getElementById('msg-input').addEventListener('keydown', function(e) {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    this.closest('form').submit();
  }
});
<?php endif; ?>

if ('Notification' in window && Notification.permission === 'default') {
  Notification.requestPermission();
}

function showNotif(text) {
  if ('Notification' in window && Notification.permission === 'granted') {
    new Notification('JCK Laundry - Customer Message', {
      body: text,
      icon: '../images/admin1.png'
    });
  }
  
  let orig = document.title, count = 0;
  const blink = setInterval(() => {
    document.title = count++ % 2 === 0 ? '(!) New Message!' : orig;
    if (count > 8) { clearInterval(blink); document.title = orig; }
  }, 600);
}
</script>
</body>
</html>
