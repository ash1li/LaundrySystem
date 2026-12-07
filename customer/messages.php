<?php require_once '../config.php';
if (!isLoggedIn()) redirect('../auth/login.php');

$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['msg'])) {
    $msg = trim($_POST['msg']);
    if ($msg !== '') {
        $stmt = $conn->prepare("INSERT INTO messages (user_id, sender, message) VALUES (?, 'customer', ?)");
        $stmt->bind_param('is', $uid, $msg);
        $stmt->execute();
    }
    redirect('messages.php');
}

if (isset($_GET['ajax_msgs'])) {
    header('Content-Type: application/json');
    $after = intval($_GET['after'] ?? 0);
    $rows  = $conn->query("SELECT * FROM messages WHERE user_id=$uid AND id>$after ORDER BY id ASC");
    $out   = [];
    while ($r = $rows->fetch_assoc()) $out[] = $r;
    $conn->query("UPDATE messages SET is_read=1 WHERE user_id=$uid AND sender='admin'");
    echo json_encode($out); exit;
}

$res = $conn->query("SELECT * FROM messages WHERE user_id=$uid ORDER BY id ASC");
$messages = [];
while ($r = $res->fetch_assoc()) $messages[] = $r;
$conn->query("UPDATE messages SET is_read=1 WHERE user_id=$uid AND sender='admin'");

$user = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Chat – LoyalWash</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    .chat-page { display:flex; flex-direction:column; height:calc(100vh - 80px); background:#f1f5f9; }

    .chat-header { padding:14px 20px; border-bottom:1px solid #e2e8f0; background:linear-gradient(135deg,#2563eb,#7c3aed); color:#fff; display:flex; align-items:center; gap:12px; border-radius:14px 14px 0 0; }
    .chat-header-avatar { width:40px; height:40px; border-radius:50%; background:rgba(255,255,255,.25); display:flex; align-items:center; justify-content:center; font-size:1.3rem; }
    .chat-header-name { font-weight:800; font-size:1rem; }
    .chat-header-sub { font-size:0.75rem; opacity:.8; }
    .online-dot { width:10px; height:10px; border-radius:50%; background:#16a34a; margin-left:auto; flex-shrink:0; }

    .chat-messages { flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:10px; background:#f8fafc; }

    .bubble-wrap { display:flex; gap:8px; align-items:flex-end; }
    .bubble-wrap.admin { flex-direction:row; }
    .bubble-wrap.customer { flex-direction:row-reverse; }
    .bubble { max-width:70%; padding:10px 14px; border-radius:16px; font-size:0.88rem; line-height:1.5; word-break:break-word; }
    .bubble.admin    { background:#fff; color:#0f172a; }
    .bubble.customer { background:#2563eb; color:#fff; }
    .bubble-time { font-size:0.62rem; color:#94a3b8; }

    .shop-avatar { width:36px; height:36px; border-radius:50%; background:linear-gradient(135deg,#2563eb,#7c3aed); display:flex; align-items:center; justify-content:center; color:#fff; font-size:0.8rem; font-weight:800; flex-shrink:0; }

    .chat-input-wrap { padding:14px 16px; border-top:1px solid #e2e8f0; background:#fff; }
    .chat-input-form { display:flex; gap:10px; }
    .chat-input-form input { flex:1; padding:12px 16px; border:1.5px solid #e2e8f0; border-radius:25px; font-size:0.88rem; outline:none; }
    .chat-input-form input:focus { border-color:#2563eb; }
    .chat-input-form button { width:44px; height:44px; background:#2563eb; color:#fff; border:none; border-radius:50%; font-size:1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; }
    .chat-input-form button:hover { background:#1d4ed8; }

    .chat-empty { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#94a3b8; }
    .chat-empty span { font-size:3rem; }
  </style>
</head>
<body>
<div class="dashboard-wrap">
  <?php include '../includes/sidebar-customer.php'; ?>
  <div class="main-content" style="padding:20px 24px 24px;">
    <div class="page-title">💬 Chat with LoyalWash</div>
    <div class="page-subtitle">Ask us anything about your orders or services</div>

    <div class="chat-page">
      
      <div class="chat-header">
        <div class="chat-header-avatar">🧺</div>
        <div>
          <div class="chat-header-name">LoyalWash Support</div>
          <div class="chat-header-sub">Daet, Camarines Norte</div>
        </div>
        <div class="online-dot" title="Online"></div>
      </div>

      
      <div class="chat-messages" id="chat-messages">
        <?php if (empty($messages)): ?>
          <div class="chat-empty">
            <span>👋</span>
            <div>Hi <?= htmlspecialchars($user['name']) ?>! How can we help you today?</div>
          </div>
        <?php else: ?>
          <?php foreach ($messages as $m): ?>
            <div class="bubble-wrap <?= $m['sender'] ?>">
              <?php if ($m['sender'] === 'admin'): ?>
                <div class="shop-avatar">🧺</div>
              <?php endif; ?>
              <div class="bubble <?= $m['sender'] ?>"><?php
                $msg_text = nl2br(htmlspecialchars($m['message']));
                
                $msg_text = preg_replace('/Price: (P[\d,\.]+)/i', 'Price: <strong style="background:#ffd54f;color:#1a1a1a;padding:1px 6px;border-radius:4px;font-size:1rem;">$1</strong>', $msg_text);
                $msg_text = preg_replace('/Total: (P[\d,\.]+)/i', 'Total: <strong style="background:#16a34a;color:#fff;padding:1px 6px;border-radius:4px;font-size:1rem;">$1</strong>', $msg_text);
                echo $msg_text;
              ?></div>
              <div class="bubble-time"><?= date('g:i A', strtotime($m['created_at'])) ?></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      
      <div class="chat-input-wrap">
        <form class="chat-input-form" method="POST">
          <input type="text" name="msg" placeholder="Type your message…" autocomplete="off" id="msg-input"/>
          <button type="submit">➤</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
const chatBox = document.getElementById('chat-messages');
if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

if ('Notification' in window && Notification.permission === 'default') {
  Notification.requestPermission();
}

function playNotifSound() {
  try {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    const o = ctx.createOscillator();
    const g = ctx.createGain();
    o.connect(g); g.connect(ctx.destination);
    o.frequency.value = 880;
    g.gain.setValueAtTime(0.3, ctx.currentTime);
    g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
    o.start(ctx.currentTime);
    o.stop(ctx.currentTime + 0.4);
  } catch(e) {}
}

function showBanner(text) {
  let banner = document.getElementById('notif-banner');
  if (!banner) {
    banner = document.createElement('div');
    banner.id = 'notif-banner';
    banner.style.cssText = 'position:fixed;top:16px;left:50%;transform:translateX(-50%);background:#2563eb;color:#fff;padding:12px 24px;border-radius:12px;font-size:.9rem;font-weight:700;z-index:9999;box-shadow:0 4px 20px rgba(0,0,0,.3);transition:opacity .4s;';
    document.body.appendChild(banner);
  }
  banner.textContent = 'New message from JCK Laundry Support';
  banner.style.opacity = '1';
  banner.style.display = 'block';
  setTimeout(() => { banner.style.opacity = '0'; setTimeout(() => banner.style.display='none', 400); }, 3000);
}

function showNotif(text) {
  
  if ('Notification' in window && Notification.permission === 'granted') {
    new Notification('JCK Laundry Support', {
      body: text,
      icon: '../images/admin1.png'
    });
  }
  
  let orig = document.title, count = 0;
  const blink = setInterval(() => {
    document.title = count++ % 2 === 0 ? '(1) New Message!' : orig;
    if (count > 10) { clearInterval(blink); document.title = orig; }
  }, 500);
  
  playNotifSound();
  
  showBanner(text);
}

let lastId = <?= end($messages) ? end($messages)['id'] : 0 ?>;
setInterval(() => {
  const xhr = new XMLHttpRequest();
  xhr.open('GET', 'messages.php?ajax_msgs=1&after=' + lastId, true);
  xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
  xhr.onload = function() {
    if (xhr.status !== 200) return;
    let msgs;
    try { msgs = JSON.parse(xhr.responseText); } catch(e) { return; }
    if (!msgs.length) return;
    const empty = chatBox.querySelector('.chat-empty');
    if (empty) empty.remove();
    msgs.forEach(m => {
      lastId = m.id;
      const wrap = document.createElement('div');
      wrap.className = 'bubble-wrap ' + m.sender;
      const d = new Date(m.created_at.replace(' ', 'T'));
      const t = d.toLocaleTimeString([], {hour:'numeric',minute:'2-digit'});
      const avatar = m.sender === 'admin' ? '<div class="shop-avatar">JCK</div>' : '';
      let txt = m.message.replace(/\n/g,'<br>');
      txt = txt.replace(/Price: (P[\d,\.]+)/gi, 'Price: <strong style="background:#ffd54f;color:#1a1a1a;padding:1px 6px;border-radius:4px;">$1</strong>');
      wrap.innerHTML = `${avatar}<div class="bubble ${m.sender}">${txt}</div><div class="bubble-time">${t}</div>`;
      chatBox.appendChild(wrap);
      
      if (m.sender === 'admin') {
        showNotif(m.message.substring(0, 80));
      }
    });
    chatBox.scrollTop = chatBox.scrollHeight;
  };
  xhr.send();
}, 3000);

document.getElementById('msg-input')?.addEventListener('keydown', function(e) {
  if (e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    this.closest('form').submit();
  }
});
</script>
</body>
</html>
