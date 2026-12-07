<?php require_once '../config.php';
if (isLoggedIn()) redirect('../customer/dashboard.php');

$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $pass    = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if ($pass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $qr   = 'QR-' . strtoupper(substr(md5($email . time()), 0, 8));
        $pin  = str_pad(mt_rand(10000, 99999), 5, '0', STR_PAD_LEFT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, qr_code, pin) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('ssssss', $name, $email, $phone, $hash, $qr, $pin);
        if ($stmt->execute()) {
            $success = "Account created! Your Security PIN is: <strong style='font-size:1.2rem;letter-spacing:3px;color:#1d6fce;'>$pin</strong><br><small>Save this PIN — you'll need it to reset your password.</small>";
        } else {
            $error = 'Email already in use.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Register – JCK Laundry Shop</title>
  <link rel="stylesheet" href="../assets/style.css"/>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      min-height: 100vh;
      display: flex;
      font-family: 'Segoe UI', sans-serif;
      background: #f0f7ff;
    }

    
    .auth-left {
      width: 42%;
      min-height: 100vh;
      background: linear-gradient(160deg, #dbeafe, #eff6ff);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 48px 36px;
      position: relative;
      overflow: hidden;
    }
    .auth-left::before {
      content: '';
      position: absolute;
      inset: 0;
      background:
        radial-gradient(ellipse at 20% 80%, rgba(255,255,255,0.3) 0%, transparent 60%),
        radial-gradient(ellipse at 80% 20%, rgba(30,120,200,0.15) 0%, transparent 50%);
    }
    .left-machine { position: relative; z-index: 1; margin-bottom: 28px; }
    .left-machine svg { width: 180px; filter: drop-shadow(0 12px 24px rgba(0,80,180,0.25)); }
    .left-brand { position: relative; z-index: 1; text-align: center; }
    .left-brand h1 { font-size: 2.2rem; font-weight: 900; color: #0f172a; text-align: center; margin-bottom: 2px; }
    .left-brand h1 span { color: #1d6fce; }
    .left-brand .tagline-bar {
      display: flex; align-items: center; justify-content: center;
      gap: 8px; margin: 6px 0 16px; color: #334155;
      font-size: 0.8rem; font-weight: 700; letter-spacing: 2px;
    }
    .left-brand .tagline-bar::before, .left-brand .tagline-bar::after {
      content: ''; flex: 1; height: 1.5px; background: #334155;
    }
    .left-brand p { font-size: 0.95rem; color: #334155; text-align: center; }
    .left-brand p strong { color: #1d6fce; }

    .bubble {
      position: absolute; border-radius: 50%;
      border: 2px solid rgba(255,255,255,0.6);
      background: rgba(255,255,255,0.15);
      animation: bubble-float linear infinite;
    }
    @keyframes bubble-float {
      0%   { transform: translateY(0) scale(1); opacity: .7; }
      100% { transform: translateY(-120px) scale(1.1); opacity: 0; }
    }

    
    .auth-right {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px 24px;
      background: #f8fafc;
    }
    .auth-box {
      background: #fff;
      border-radius: 24px;
      padding: 36px 36px;
      width: 100%;
      max-width: 420px;
      box-shadow: 0 8px 40px rgba(0,80,180,0.10);
    }
    .auth-box h2 { font-size: 1.6rem; font-weight: 900; color: #0f172a; text-align: center; margin-bottom: 6px; }
    .auth-box .sub { text-align: center; color: #64748b; font-size: 0.88rem; margin-bottom: 20px; }

    
    .auth-tabs {
      display: flex; background: #f1f5f9; border-radius: 12px;
      padding: 4px; margin-bottom: 20px; gap: 4px;
    }
    .auth-tabs a {
      flex: 1; text-align: center; padding: 9px 0; border-radius: 9px;
      font-size: 0.88rem; font-weight: 700; text-decoration: none; color: #64748b;
      transition: all .2s; display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .auth-tabs a.active {
      background: #fff; color: #1d6fce; box-shadow: 0 2px 8px rgba(29,111,206,.2);
    }

    
    .form-group { margin-bottom: 14px; }
    .form-group label { display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 6px; }
    .input-wrap { position: relative; }
    .input-wrap svg.input-icon {
      position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
      width: 16px; height: 16px; color: #94a3b8;
    }
    .input-wrap input {
      width: 100%; padding: 11px 12px 11px 38px;
      border: 1.5px solid #e2e8f0; border-radius: 10px;
      font-size: 0.9rem; color: #0f172a; background: #f8fafc;
      transition: border-color .2s, box-shadow .2s; outline: none;
    }
    .input-wrap input:focus {
      border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.10); background: #fff;
    }
    .input-wrap .toggle-pw {
      position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
      background: none; border: none; cursor: pointer; color: #94a3b8;
    }

    .btn-submit {
      width: 100%; padding: 13px; background: #2563eb; color: #fff;
      border: none; border-radius: 12px; font-size: 1rem; font-weight: 700;
      cursor: pointer; display: flex; align-items: center; justify-content: center;
      gap: 8px; transition: background .2s, transform .1s; margin-bottom: 14px;
    }
    .btn-submit:hover { background: #1d4ed8; }

    .pickup-note {
      display: flex; align-items: center; gap: 10px;
      background: #eff6ff; border-radius: 12px; padding: 10px 14px;
    }
    .pickup-note svg { flex-shrink: 0; color: #2563eb; }
    .pickup-note p { font-size: 0.78rem; line-height: 1.5; color: #334155; }
    .pickup-note p strong { color: #1d6fce; }

    .alert { padding: 10px 14px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 14px; }
    .alert.error   { background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; }
    .alert.success { background: #dcfce7; color: #16a34a; border: 1px solid #86efac; }

    @media (max-width: 720px) {
      body { flex-direction: column; }
      .auth-left { width: 100%; min-height: auto; padding: 36px 24px; }
      .auth-right { padding: 24px 16px; }
      .auth-box { padding: 24px 18px; }
    }
  </style>
</head>
<body>

<div class="auth-left">
  <div class="bubble" style="width:18px;height:18px;left:12%;bottom:20%;animation-duration:4s;animation-delay:0s;"></div>
  <div class="bubble" style="width:10px;height:10px;left:25%;bottom:15%;animation-duration:3.2s;animation-delay:.8s;"></div>
  <div class="bubble" style="width:24px;height:24px;left:70%;bottom:25%;animation-duration:5s;animation-delay:.4s;"></div>
  <div class="bubble" style="width:14px;height:14px;left:55%;bottom:10%;animation-duration:3.8s;animation-delay:1.2s;"></div>
  <div class="bubble" style="width:8px;height:8px;left:80%;bottom:18%;animation-duration:2.8s;animation-delay:.2s;"></div>

  <div class="left-machine">
    <svg viewBox="0 0 160 180" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <clipPath id="rClip"><circle cx="80" cy="100" r="44"/></clipPath>
      </defs>
      <ellipse cx="80" cy="172" rx="62" ry="8" fill="rgba(0,80,180,0.12)"/>
      <rect x="10" y="18" width="120" height="148" rx="14" fill="white" opacity=".95"/>
      <rect x="10" y="18" width="120" height="148" rx="14" fill="none" stroke="#bfdbfe" stroke-width="2"/>
      <rect x="120" y="30" width="22" height="118" rx="8" fill="#bfdbfe"/>
      <rect x="10" y="18" width="120" height="30" rx="14" fill="#dbeafe"/>
      <rect x="10" y="36" width="120" height="12" fill="#dbeafe"/>
      <rect x="22" y="27" width="12" height="4" rx="2" fill="#93c5fd"/>
      <rect x="38" y="27" width="12" height="4" rx="2" fill="#93c5fd"/>
      <circle cx="100" cy="31" r="8" fill="#93c5fd"/>
      <circle cx="100" cy="31" r="4" fill="#bfdbfe"/>
      <circle cx="116" cy="31" r="8" fill="#60a5fa"/>
      <circle cx="116" cy="31" r="3.5" fill="#3b82f6"/>
      <circle cx="80" cy="100" r="52" fill="#dbeafe"/>
      <circle cx="80" cy="100" r="44" fill="#eff6ff"/>
      <ellipse cx="80" cy="136" rx="44" ry="14" fill="#bae6fd" opacity=".5" clip-path="url(#rClip)"/>
      <circle cx="62" cy="90" r="6" fill="none" stroke="#7dd3fc" stroke-width="2">
        <animate attributeName="cy" values="130;68;130" dur="2.4s" repeatCount="indefinite"/>
        <animate attributeName="opacity" values=".8;.1;.8" dur="2.4s" repeatCount="indefinite"/>
      </circle>
      <circle cx="88" cy="105" r="4" fill="none" stroke="#7dd3fc" stroke-width="1.5">
        <animate attributeName="cy" values="132;72;132" dur="1.9s" repeatCount="indefinite"/>
        <animate attributeName="opacity" values=".7;.1;.7" dur="1.9s" repeatCount="indefinite"/>
      </circle>
      <circle cx="96" cy="90" r="5" fill="none" stroke="#93c5fd" stroke-width="1.8">
        <animate attributeName="cy" values="128;70;128" dur="2.2s" repeatCount="indefinite"/>
        <animate attributeName="opacity" values=".6;.1;.6" dur="2.2s" repeatCount="indefinite"/>
      </circle>
      <g clip-path="url(#rClip)">
        <g transform="translate(80,100)">
          <animateTransform attributeName="transform" type="rotate" from="0 0 0" to="360 0 0" dur="2s" repeatCount="indefinite" additive="sum"/>
          <g transform="translate(20,-8)">
            <rect x="-7" y="-18" width="14" height="26" rx="7" fill="#3b82f6"/>
            <ellipse cx="4" cy="10" rx="11" ry="7" fill="#3b82f6"/>
            <rect x="-7" y="-18" width="14" height="7" rx="5" fill="#93c5fd"/>
          </g>
        </g>
      </g>
      <path d="M46 78 Q80 60 114 78" stroke="rgba(255,255,255,0.6)" stroke-width="4" fill="none" stroke-linecap="round"/>
      <rect x="38" y="156" width="52" height="10" rx="5" fill="#dbeafe"/>
      <rect x="42" y="158" width="44" height="2" rx="1" fill="#bfdbfe"/>
      <rect x="42" y="162" width="44" height="2" rx="1" fill="#bfdbfe"/>
      <text x="128" y="50" font-size="14" fill="#60a5fa" opacity=".8">✦</text>
      <text x="14"  y="80" font-size="10" fill="#93c5fd" opacity=".7">✦</text>
      <text x="132" y="95" font-size="8"  fill="#60a5fa" opacity=".6">✦</text>
    </svg>
  </div>

  <div class="left-brand">
    <h1>JCK Laundry Shop</h1>
    <div class="tagline-bar">FRESH · FAST · CLEAN</div>
    <p>We clean. You relax.<br><strong>Fresh clothes, every time. 💙</strong></p>
  </div>
</div>

<div class="auth-right">
  <div class="auth-box">
    <h2>Create Account</h2>
    <p class="sub">Join JCK Laundry Shop and start earning rewards</p>

    
    <div class="auth-tabs">
      <a href="login.php">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Sign In
      </a>
      <a href="register.php" class="active">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        Create Account
      </a>
    </div>

    <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert success" style="line-height:1.8;"><?= $success ?> <br><a href="login.php" style="font-weight:700;">Login here →</a></div><?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Full Name</label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <input type="text" name="name" required placeholder="Juan dela Cruz" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"/>
        </div>
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          <input type="email" name="email" required placeholder="you@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
        </div>
      </div>
      <div class="form-group">
        <label>Phone Number</label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
          <input type="text" name="phone" placeholder="09XXXXXXXXX" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"/>
        </div>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          <input type="password" name="password" id="pw1" required placeholder="Create a password"/>
          <button type="button" class="toggle-pw" onclick="togglePw('pw1')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <div class="form-group">
        <label>Confirm Password</label>
        <div class="input-wrap">
          <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          <input type="password" name="confirm" id="pw2" required placeholder="Repeat your password"/>
          <button type="button" class="toggle-pw" onclick="togglePw('pw2')">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <button type="submit" class="btn-submit">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        Create Account
      </button>
    </form>

    <div class="pickup-note">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 17H3a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v3"/><rect x="9" y="11" width="14" height="10" rx="1"/><path d="M5 17l2-5h10l2 5"/></svg>
      <p><strong>Pickup &amp; Delivery Available!</strong>We make laundry easy for you. 💙</p>
    </div>
  </div>
</div>

<script>
function togglePw(id) {
  const el = document.getElementById(id);
  el.type = el.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
