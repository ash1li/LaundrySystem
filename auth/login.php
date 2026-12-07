<?php require_once '../config.php';
if (isLoggedIn()) redirect('../customer/dashboard.php');
if (isAdmin()) redirect('../admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    
    $safe  = $conn->real_escape_string($email);
    $res   = $conn->query("SELECT id, name, email, phone, password FROM users WHERE (email='$safe' OR phone='$safe') AND email NOT LIKE '%@walkin.local' LIMIT 1");
    $user  = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;

    if ($user && password_verify($pass, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        redirect('../customer/dashboard.php');
    } else {
        $error = 'Invalid email/phone or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Login – JCK Laundry Shop</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      min-height: 100vh;
      display: flex;
      font-family: 'Segoe UI', Arial, sans-serif;
      background: #f0f7ff;
    }

    
    .auth-left {
      width: 42%;
      min-height: 100vh;
      position: relative;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-start;
      padding: 40px 32px 40px;
    }

    
    .auth-left::before {
      content: '';
      position: absolute;
      inset: 0;
      background:
        
        linear-gradient(to bottom, transparent 68%, rgba(200,230,250,0.4) 100%),
        
        linear-gradient(160deg, rgba(30,100,200,0.12) 0%, transparent 60%);
      z-index: 0;
    }

    
    .auth-left::after {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 52%;
      background:
        
        linear-gradient(to bottom, rgba(180,210,230,0.6) 0%, transparent 100%);
      z-index: 0;
    }

    
    .machines-row {
      position: absolute;
      bottom: 80px;
      left: 0; right: 0;
      display: flex;
      justify-content: center;
      gap: 8px;
      z-index: 1;
      padding: 0 20px;
    }

    
    .shelf-area {
      position: absolute;
      top: 0; left: 0; right: 0;
      height: 200px;
      z-index: 1;
    }

    
    .basket-area {
      position: absolute;
      bottom: 60px;
      right: 10px;
      z-index: 2;
    }

    
    .sign-board {
      position: absolute;
      bottom: 62px;
      left: 16px;
      z-index: 2;
      background: #fffde7;
      border: 3px solid #f9a825;
      border-radius: 6px;
      padding: 10px 12px;
      font-family: 'Segoe UI', sans-serif;
      font-size: 0.62rem;
      font-weight: 800;
      color: #5d4037;
      letter-spacing: 1.5px;
      line-height: 1.8;
      text-align: center;
      box-shadow: 2px 2px 8px rgba(0,0,0,0.15);
    }
    .sign-board .heart { color: #e53935; }

    
    .bubble {
      position: absolute;
      border-radius: 50%;
      border: 2px solid rgba(255,255,255,0.7);
      background: rgba(255,255,255,0.2);
      animation: bfloat linear infinite;
      z-index: 3;
    }
    @keyframes bfloat {
      0%   { transform: translateY(0); opacity: .7; }
      100% { transform: translateY(-200px); opacity: 0; }
    }

    
    .left-brand {
      position: relative;
      z-index: 4;
      text-align: center;
      margin-top: 16px;
    }
    .left-brand .brand-logo {
      margin-bottom: 10px;
    }
    .left-brand .brand-logo svg {
      width: 110px;
      filter: drop-shadow(0 4px 16px rgba(0,80,180,0.3));
    }
    .left-brand h1 {
      font-size: 2.4rem;
      font-weight: 900;
      font-style: italic;
      color: #0f172a;
      line-height: 1;
      text-shadow: 0 2px 8px rgba(255,255,255,0.8);
    }
    .left-brand h1 em { color: #1d6fce; }
    .left-brand .tagline-bar {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      margin: 6px 0 14px;
      color: #334155;
      font-size: 0.78rem;
      font-weight: 800;
      letter-spacing: 3px;
    }
    .left-brand .tagline-bar::before,
    .left-brand .tagline-bar::after {
      content: '';
      width: 36px;
      height: 2px;
      background: #334155;
    }
    .left-brand p {
      font-size: 0.95rem;
      color: #334155;
      line-height: 1.8;
      font-weight: 500;
      text-shadow: 0 1px 4px rgba(255,255,255,0.6);
    }

    
    .auth-right {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 32px 24px;
      background: #f8fafc;
    }

    .auth-box {
      background: #fff;
      border-radius: 28px;
      padding: 36px 32px 28px;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 8px 48px rgba(0,80,180,0.10);
    }

    .auth-box h2 {
      font-size: 1.75rem;
      font-weight: 900;
      color: #0f172a;
      text-align: center;
      margin-bottom: 4px;
    }
    .auth-box .sub {
      text-align: center;
      color: #64748b;
      font-size: 0.88rem;
      line-height: 1.5;
      margin-bottom: 18px;
    }

    
    .auth-illo {
      display: flex;
      justify-content: center;
      margin-bottom: 18px;
    }
    .auth-illo svg { width: 170px; }

    
    .auth-tabs {
      display: flex;
      background: #f1f5f9;
      border-radius: 14px;
      padding: 4px;
      margin-bottom: 20px;
      gap: 4px;
    }
    .auth-tabs a {
      flex: 1;
      text-align: center;
      padding: 10px 0;
      border-radius: 11px;
      font-size: 0.88rem;
      font-weight: 700;
      text-decoration: none;
      color: #64748b;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      transition: all .2s;
    }
    .auth-tabs a.active {
      background: #fff;
      color: #1d6fce;
      box-shadow: 0 2px 10px rgba(29,111,206,.3);
    }

    
    .form-group { margin-bottom: 14px; }
    .form-group label {
      display: block;
      font-size: 0.83rem;
      font-weight: 700;
      color: #334155;
      margin-bottom: 6px;
    }
    .input-wrap { position: relative; }
    .input-wrap .iico {
      position: absolute;
      left: 13px; top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
      display: flex;
      pointer-events: none;
    }
    .input-wrap input {
      width: 100%;
      padding: 12px 42px 12px 40px;
      border: 1.5px solid #e2e8f0;
      border-radius: 11px;
      font-size: 0.9rem;
      color: #0f172a;
      background: #f8fafc;
      outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .input-wrap input:focus {
      border-color: #1d6fce;
      box-shadow: 0 0 0 3px rgba(29,111,206,.12);
      background: #fff;
    }
    .toggle-pw {
      position: absolute;
      right: 12px; top: 50%;
      transform: translateY(-50%);
      background: none; border: none;
      cursor: pointer; color: #94a3b8;
      display: flex; padding: 0;
    }

    .form-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
    }
    .form-row label {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 0.83rem;
      color: #64748b;
      cursor: pointer;
    }
    .form-row label input[type=checkbox] {
      width: 17px; height: 17px;
      accent-color: #1d6fce;
    }

    .btn-submit {
      width: 100%;
      padding: 14px;
      background: #1d6fce;
      color: #fff;
      border: none;
      border-radius: 14px;
      font-size: 1rem;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: background .2s, transform .1s;
      margin-bottom: 14px;
    }
    .btn-submit:hover { background: #1558b0; }

    
    .or-divider {
      display: flex;
      align-items: center;
      gap: 10px;
      color: #94a3b8;
      font-size: 0.78rem;
      margin-bottom: 14px;
    }
    .or-divider::before, .or-divider::after {
      content: ''; flex: 1; height: 1px; background: #e2e8f0;
    }

    
    .social-btns {
      display: flex;
      gap: 10px;
      margin-bottom: 16px;
    }
    .social-btn {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
      padding: 12px 6px;
      border: 1.5px solid #e2e8f0;
      border-radius: 14px;
      background: #f8fafc;
      cursor: pointer;
      font-size: 0.75rem;
      font-weight: 600;
      color: #334155;
      text-decoration: none;
      transition: border-color .2s, box-shadow .2s, transform .1s;
    }
    .social-btn:hover {
      border-color: #1d6fce;
      box-shadow: 0 2px 12px rgba(29,111,206,.12);
      transform: translateY(-2px);
    }

    
    .pickup-note {
      display: flex;
      align-items: center;
      gap: 10px;
      background: #eff6ff;
      border-radius: 12px;
      padding: 10px 14px;
      margin-bottom: 12px;
    }
    .pickup-note svg { flex-shrink: 0; color: #2563eb; }
    .pickup-note p { font-size: 0.78rem; line-height: 1.5; color: #334155; }
    .pickup-note p strong { color: #1d6fce; }

    .admin-link { text-align: center; font-size: 0.75rem; }
    .admin-link a { color: #64748b; text-decoration: none; }
    .admin-link a:hover { color: #1d6fce; }

    .alert { padding: 10px 14px; border-radius: 10px; font-size: 0.85rem; margin-bottom: 14px; }
    .alert.error   { background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; }
    .alert.success { background: #dcfce7; color: #16a34a; border: 1px solid #86efac; }

    .forgot-link { float: right; font-size: 0.78rem; font-weight: 600; color: #1d6fce; text-decoration: none; }
    .forgot-link:hover { text-decoration: underline; }

    @media (max-width: 780px) {
      body { flex-direction: column; }
      .auth-left { width: 100%; min-height: 300px; padding: 32px 24px; }
      .machines-row, .basket-area, .sign-board, .shelf-area { display: none; }
      .auth-right { padding: 20px 16px; }
    }
  </style>
</head>
<body>

<div class="auth-left">

  
  <div class="bubble" style="width:16px;height:16px;left:10%;bottom:30%;animation-duration:4.2s;animation-delay:0s;"></div>
  <div class="bubble" style="width:10px;height:10px;left:22%;bottom:20%;animation-duration:3.1s;animation-delay:.9s;"></div>
  <div class="bubble" style="width:22px;height:22px;left:65%;bottom:35%;animation-duration:5.2s;animation-delay:.3s;"></div>
  <div class="bubble" style="width:12px;height:12px;left:50%;bottom:12%;animation-duration:3.7s;animation-delay:1.4s;"></div>
  <div class="bubble" style="width:8px;height:8px;left:78%;bottom:22%;animation-duration:2.9s;animation-delay:.6s;"></div>
  <div class="bubble" style="width:14px;height:14px;left:38%;bottom:8%;animation-duration:4.5s;animation-delay:1.8s;"></div>

  
  <div class="shelf-area">
    <svg viewBox="0 0 400 200" xmlns="http://www.w3.org/2000/svg" style="width:100%;height:100%;">
      
      <rect x="0" y="120" width="400" height="10" rx="2" fill="#c8a96e" opacity=".7"/>
      
      <rect x="20" y="80" width="60" height="42" rx="6" fill="#c8923a" opacity=".8"/>
      <path d="M20 95 Q50 88 80 95" stroke="#a0722a" stroke-width="2" fill="none"/>
      <path d="M20 107 Q50 100 80 107" stroke="#a0722a" stroke-width="2" fill="none"/>
      <ellipse cx="50" cy="82" rx="28" ry="10" fill="#d4a84b" opacity=".7"/>
      
      <rect x="110" y="90" width="20" height="30" rx="4" fill="#7eb87e" opacity=".8"/>
      <ellipse cx="120" cy="90" rx="20" ry="12" fill="#5a9e5a" opacity=".9"/>
      <ellipse cx="108" cy="94" rx="14" ry="9" fill="#6ab26a" opacity=".8"/>
      <ellipse cx="132" cy="95" rx="14" ry="9" fill="#6ab26a" opacity=".8"/>
      
      <rect x="165" y="72" width="24" height="48" rx="6" fill="#1d6fce" opacity=".85"/>
      <rect x="168" y="62" width="14" height="14" rx="4" fill="#1d6fce" opacity=".85"/>
      <rect x="170" y="58" width="10" height="6" rx="3" fill="#3b82f6"/>
      <rect x="166" y="86" width="22" height="14" rx="3" fill="white" opacity=".2"/>
      <rect x="200" y="80" width="20" height="40" rx="5" fill="#60a5fa" opacity=".8"/>
      <rect x="202" y="72" width="12" height="10" rx="3" fill="#60a5fa" opacity=".8"/>
      
      <rect x="250" y="96" width="70" height="14" rx="4" fill="#93c5fd"/>
      <rect x="252" y="88" width="66" height="14" rx="4" fill="#bfdbfe"/>
      <rect x="254" y="80" width="62" height="14" rx="4" fill="#dbeafe"/>
      
      <rect x="340" y="85" width="16" height="35" rx="5" fill="#34d399" opacity=".8"/>
      <rect x="342" y="78" width="10" height="10" rx="3" fill="#34d399" opacity=".8"/>
    </svg>
  </div>

  
  <div class="left-brand">
    <div class="brand-logo">
      
      <svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <clipPath id="globeClip"><circle cx="60" cy="55" r="38"/></clipPath>
          <radialGradient id="globeGrad" cx="40%" cy="35%">
            <stop offset="0%" stop-color="#60a5fa"/>
            <stop offset="100%" stop-color="#1d6fce"/>
          </radialGradient>
        </defs>
        
        <circle cx="60" cy="55" r="42" fill="url(#globeGrad)" opacity=".9"/>
        <circle cx="60" cy="55" r="42" fill="none" stroke="white" stroke-width="2" opacity=".4"/>
        
        <path d="M18 65 Q35 55 52 65 Q69 75 86 65 Q95 60 102 65 L102 97 Q95 97 86 97 Q69 97 52 97 Q35 97 18 97Z" fill="#1d6fce" opacity=".6" clip-path="url(#globeClip)"/>
        
        <rect x="32" y="28" width="56" height="58" rx="8" fill="white" opacity=".95" clip-path="url(#globeClip)"/>
        <rect x="32" y="28" width="56" height="16" rx="8" fill="#dbeafe" clip-path="url(#globeClip)"/>
        <circle cx="72" cy="36" r="5" fill="#93c5fd" clip-path="url(#globeClip)"/>
        <circle cx="82" cy="36" r="5" fill="#60a5fa" clip-path="url(#globeClip)"/>
        
        <circle cx="60" cy="64" r="16" fill="#dbeafe" clip-path="url(#globeClip)"/>
        <circle cx="60" cy="64" r="13" fill="#eff6ff" clip-path="url(#globeClip)"/>
        
        <g clip-path="url(#globeClip)">
          <g transform="translate(60,64)">
            <animateTransform attributeName="transform" type="rotate" from="0 0 0" to="360 0 0" dur="2s" repeatCount="indefinite" additive="sum"/>
            <rect x="-3" y="-9" width="6" height="11" rx="3" fill="#3b82f6" transform="translate(7,-3)"/>
            <ellipse cx="9" cy="4" rx="5" ry="3" fill="#3b82f6"/>
            <rect x="4" y="-9" width="6" height="4" rx="2" fill="#93c5fd" transform="translate(3,-3)"/>
          </g>
        </g>
        
        <text x="96" y="26" font-size="12" fill="#fbbf24">✦</text>
        <text x="14" y="32" font-size="9" fill="white" opacity=".9">✦</text>
        <text x="100" y="50" font-size="7" fill="#bfdbfe">✦</text>
        
        <ellipse cx="30" cy="92" rx="18" ry="10" fill="white" opacity=".7" clip-path="url(#globeClip)"/>
        <ellipse cx="90" cy="96" rx="16" ry="9" fill="white" opacity=".6" clip-path="url(#globeClip)"/>
      </svg>
    </div>
    <h1>JCK Laundry Shop</h1>
    <div class="tagline-bar">FRESH · FAST · CLEAN</div>
    <p>We clean. You relax.<br><strong style="color:#1565c0;">Fresh clothes, every time. 💙</strong></p>
  </div>

  
  <div class="machines-row">
    <svg viewBox="0 0 200 100" xmlns="http://www.w3.org/2000/svg" style="width:90%;max-width:320px;">
      
      <rect x="10" y="10" width="80" height="82" rx="8" fill="#f0f4f8"/>
      <rect x="10" y="10" width="80" height="18" rx="8" fill="#dde4ec"/>
      <circle cx="72" cy="19" r="5" fill="#94a3b8"/>
      <circle cx="84" cy="19" r="5" fill="#64748b"/>
      <circle cx="50" cy="60" r="26" fill="#d1d9e2"/>
      <circle cx="50" cy="60" r="21" fill="#1e293b"/>
      <circle cx="50" cy="60" r="18" fill="#1e3a5c" opacity=".8"/>
      <path d="M34 50 Q50 42 66 50" stroke="rgba(255,255,255,0.15)" stroke-width="3" fill="none"/>
      <rect x="28" y="84" width="34" height="8" rx="3" fill="#d1d9e2"/>
      
      <rect x="106" y="10" width="80" height="82" rx="8" fill="#f0f4f8"/>
      <rect x="106" y="10" width="80" height="18" rx="8" fill="#dde4ec"/>
      <circle cx="168" cy="19" r="5" fill="#94a3b8"/>
      <circle cx="180" cy="19" r="5" fill="#64748b"/>
      <circle cx="146" cy="60" r="26" fill="#d1d9e2"/>
      <circle cx="146" cy="60" r="21" fill="#1e293b"/>
      <circle cx="146" cy="60" r="18" fill="#1e3a5c" opacity=".8"/>
      <path d="M130 50 Q146 42 162 50" stroke="rgba(255,255,255,0.15)" stroke-width="3" fill="none"/>
      <rect x="124" y="84" width="34" height="8" rx="3" fill="#d1d9e2"/>
    </svg>
  </div>

  
  <div class="basket-area">
    <svg viewBox="0 0 90 80" xmlns="http://www.w3.org/2000/svg" style="width:80px;">
      
      <rect x="10" y="35" width="70" height="40" rx="6" fill="#8b6340"/>
      <path d="M10 47 Q45 40 80 47" stroke="#6b4c30" stroke-width="2" fill="none"/>
      <path d="M10 58 Q45 51 80 58" stroke="#6b4c30" stroke-width="2" fill="none"/>
      <ellipse cx="45" cy="36" rx="33" ry="10" fill="#a07850"/>
      
      <path d="M0 28 Q20 15 45 20 Q70 25 90 18 L95 45 Q70 52 45 47 Q20 42 0 55Z" fill="#3b82f6" opacity=".85"/>
      
      <rect x="20" y="8" width="48" height="12" rx="4" fill="#f0f7ff"/>
      <rect x="22" y="4" width="44" height="10" rx="4" fill="#ffffff"/>
    </svg>
  </div>

  
  <div class="sign-board">
    FRESH<br>CLEAN<br>CONVENIENT<br>AFFORDABLE<br><span class="heart">💙</span>
  </div>

</div>

<div class="auth-right">
  <div class="auth-box">

    <h2>Welcome Back!</h2>
    <p class="sub">Sign in to your account<br>to continue</p>

    
    <div class="auth-illo">
      <svg viewBox="0 0 220 110" xmlns="http://www.w3.org/2000/svg">
        
        <rect x="8" y="60" width="80" height="16" rx="5" fill="#3b82f6"/>
        <rect x="10" y="50" width="76" height="16" rx="5" fill="#60a5fa"/>
        <rect x="12" y="40" width="72" height="16" rx="5" fill="#93c5fd"/>
        <rect x="14" y="32" width="68" height="14" rx="5" fill="#bfdbfe"/>
        
        <rect x="96" y="48" width="64" height="48" rx="7" fill="#60a5fa" opacity=".9"/>
        <path d="M96 60 Q128 53 160 60" stroke="#3b82f6" stroke-width="2" fill="none"/>
        <path d="M96 71 Q128 64 160 71" stroke="#3b82f6" stroke-width="2" fill="none"/>
        <path d="M96 82 Q128 75 160 82" stroke="#3b82f6" stroke-width="2" fill="none"/>
        <ellipse cx="128" cy="50" rx="28" ry="12" fill="#93c5fd"/>
        
        <circle cx="112" cy="44" r="9" fill="#3b82f6"/>
        <circle cx="128" cy="40" r="8" fill="#1d6fce"/>
        <circle cx="144" cy="43" r="9" fill="#2563eb"/>
        
        <rect x="168" y="24" width="30" height="62" rx="7" fill="#1d6fce"/>
        <rect x="172" y="14" width="18" height="14" rx="5" fill="#1d6fce"/>
        <rect x="174" y="10" width="14" height="7" rx="3" fill="#3b82f6"/>
        <rect x="170" y="46" width="26" height="18" rx="4" fill="white" opacity=".25"/>
        <text x="176" y="58" font-size="9" font-weight="900" fill="white" opacity=".8">W</text>
        
        <circle cx="88" cy="88" r="9" fill="#fbbf24"/>
        <circle cx="88" cy="76" r="6" fill="white"/>
        <circle cx="78" cy="82" r="6" fill="white"/>
        <circle cx="98" cy="82" r="6" fill="white"/>
        <circle cx="80" cy="92" r="6" fill="white"/>
        <circle cx="96" cy="92" r="6" fill="white"/>
        <circle cx="88" cy="88" r="6" fill="#fbbf24"/>
        
        <path d="M70 96 Q68 86 80 88" stroke="#22c55e" stroke-width="2.5" fill="none" stroke-linecap="round"/>
        
        <circle cx="28" cy="20" r="6" fill="none" stroke="#93c5fd" stroke-width="1.5" opacity=".8"/>
        <circle cx="52" cy="12" r="4" fill="none" stroke="#60a5fa" stroke-width="1.2" opacity=".7"/>
        <circle cx="155" cy="14" r="5" fill="none" stroke="#93c5fd" stroke-width="1.5" opacity=".7"/>
        <circle cx="200" cy="22" r="4" fill="none" stroke="#bfdbfe" stroke-width="1.2" opacity=".6"/>
      </svg>
    </div>

    
    <div class="auth-tabs">
      <a href="login.php" class="active">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Sign In
      </a>
      <a href="register.php">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        Create Account
      </a>
    </div>

    <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Email or Phone Number</label>
        <div class="input-wrap">
          <span class="iico">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          </span>
          <input type="text" name="email" required placeholder="Enter your email or phone number" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
        </div>
      </div>

      <div class="form-group">
        <label>
          Password
          <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
        </label>
        <div class="input-wrap">
          <span class="iico">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </span>
          <input type="password" name="password" id="pw" required placeholder="Enter your password"/>
          <button type="button" class="toggle-pw" onclick="togglePw()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <div class="form-row">
        <label><input type="checkbox" name="remember"> Remember me</label>
      </div>

      <button type="submit" class="btn-submit">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        Sign In
      </button>
    </form>

    
    <div class="pickup-note">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 17H3a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v3"/><rect x="9" y="11" width="14" height="10" rx="1"/><path d="M5 17l2-5h10l2 5"/></svg>
      <p><strong>Pickup &amp; Delivery Available!</strong>We make laundry easy for you. 💙</p>
    </div>

    <div class="admin-link"><a href="admin-login.php">🔒 Admin Login</a></div>
  </div>
</div>

<script>
function togglePw() {
  const pw = document.getElementById('pw');
  pw.type = pw.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
