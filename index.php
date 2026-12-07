<?php require_once 'config.php';
if (isLoggedIn()) redirect('customer/dashboard.php');
if (isAdmin()) redirect('admin/dashboard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>JCK Laundry Shop – Loyalty & Rewards</title>
  <link rel="stylesheet" href="assets/style.css"/>
  <style>
    @keyframes blink { 0%,100%{opacity:1} 50%{opacity:0} }
  </style>
</head>
<body class="landing-bg">

  <nav class="navbar">
    <div class="nav-brand">🧺 JCK Laundry Shop</div>
    <div class="nav-links">
      <a href="auth/login.php">Login</a>
      <a href="auth/register.php" class="btn-primary-sm">Sign Up</a>
    </div>
  </nav>

  <section class="hero">
    <div class="hero-content">
      <h1>JCK Laundry Shop</h1>
      <p style="font-size:0.95rem;opacity:.7;letter-spacing:2px;margin-bottom:4px;font-weight:600;">FRESH · FAST · CLEAN</p>
      <p>Earn points with every wash. Redeem promos. Track your orders — all in one place.</p>
      <div class="hero-btns">
        <a href="auth/register.php" class="btn-primary">Get Started</a>
        <a href="auth/login.php" class="btn-outline">Login</a>
      </div>
    </div>
    <div class="hero-img">
      <svg viewBox="0 0 160 180" xmlns="http://www.w3.org/2000/svg" style="width:100%;max-width:280px;display:block;">
        <defs>
          <clipPath id="heroDrumClip">
            <circle cx="64" cy="90" r="37"/>
          </clipPath>
        </defs>
        
        <ellipse cx="80" cy="168" rx="58" ry="8" fill="rgba(0,0,0,0.12)"/>
        
        <rect x="12" y="16" width="104" height="132" rx="12" ry="12" fill="#f8fafc"/>
        <rect x="12" y="16" width="104" height="132" rx="12" ry="12" fill="none" stroke="#e2e8f0" stroke-width="1.5"/>
        
        <rect x="108" y="28" width="20" height="108" rx="8" ry="8" fill="#cbd5e1"/>
        
        <rect x="12" y="16" width="104" height="28" rx="12" ry="12" fill="#e8edf2"/>
        <rect x="12" y="32" width="104" height="12" fill="#e8edf2"/>
        
        <rect x="24" y="26" width="10" height="3" rx="1.5" fill="#94a3b8"/>
        <rect x="38" y="26" width="10" height="3" rx="1.5" fill="#94a3b8"/>
        
        <circle cx="88" cy="28" r="7" fill="#94a3b8"/>
        <circle cx="88" cy="28" r="3.5" fill="#cbd5e1"/>
        <circle cx="104" cy="28" r="7" fill="#64748b"/>
        <circle cx="104" cy="28" r="3" fill="#475569"/>
        
        <circle cx="64" cy="90" r="46" fill="#e2e8f0"/>
        
        <circle cx="64" cy="90" r="37" fill="#f0f9ff"/>
        
        <ellipse cx="64" cy="118" rx="37" ry="12" fill="#bae6fd" opacity="0.5" clip-path="url(#heroDrumClip)"/>
        
        <circle cx="50" cy="80" r="5" fill="none" stroke="#7dd3fc" stroke-width="2" opacity="0.9">
          <animate attributeName="cy" values="110;58;110" dur="2.4s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="0.9;0.2;0.9" dur="2.4s" repeatCount="indefinite"/>
        </circle>
        <circle cx="70" cy="95" r="3.5" fill="none" stroke="#7dd3fc" stroke-width="1.5" opacity="0.8">
          <animate attributeName="cy" values="112;62;112" dur="1.9s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="0.8;0.2;0.8" dur="1.9s" repeatCount="indefinite"/>
        </circle>
        <circle cx="80" cy="85" r="4" fill="none" stroke="#93c5fd" stroke-width="1.8" opacity="0.7">
          <animate attributeName="cy" values="108;60;108" dur="2.2s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="0.7;0.2;0.7" dur="2.2s" repeatCount="indefinite"/>
        </circle>
        <circle cx="55" cy="100" r="2.5" fill="none" stroke="#7dd3fc" stroke-width="1.2" opacity="0.8">
          <animate attributeName="cy" values="115;70;115" dur="1.6s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="0.8;0.1;0.8" dur="1.6s" repeatCount="indefinite"/>
        </circle>
        <circle cx="75" cy="75" r="3" fill="none" stroke="#93c5fd" stroke-width="1.4" opacity="0.6">
          <animate attributeName="cy" values="105;65;105" dur="2.0s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="0.6;0.1;0.6" dur="2.0s" repeatCount="indefinite"/>
        </circle>
        
        <g clip-path="url(#heroDrumClip)">
          <g transform="translate(64,90)">
            <animateTransform attributeName="transform" type="rotate" from="0 0 0" to="360 0 0" dur="2s" repeatCount="indefinite" additive="sum"/>
            <g transform="translate(16,-6)">
              <rect x="-6" y="-16" width="12" height="22" rx="6" fill="#60a5fa"/>
              <ellipse cx="3" cy="8" rx="9" ry="6" fill="#60a5fa"/>
              <rect x="-6" y="-16" width="12" height="6" rx="4" fill="#93c5fd"/>
            </g>
          </g>
        </g>
        
        <path d="M36 70 Q64 54 92 70" stroke="rgba(255,255,255,0.55)" stroke-width="3.5" fill="none" stroke-linecap="round"/>
        
        <rect x="32" y="138" width="44" height="10" rx="4" fill="#e2e8f0"/>
        <rect x="36" y="140" width="36" height="2" rx="1" fill="#cbd5e1"/>
        <rect x="36" y="144" width="36" height="2" rx="1" fill="#cbd5e1"/>
        
        <circle cx="30" cy="12" r="4" fill="none" stroke="#7dd3fc" stroke-width="1.5">
          <animate attributeName="cy" values="12;-4;12" dur="2.1s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="1;0;1" dur="2.1s" repeatCount="indefinite"/>
        </circle>
        <circle cx="50" cy="6" r="3" fill="none" stroke="#93c5fd" stroke-width="1.2">
          <animate attributeName="cy" values="6;-8;6" dur="1.8s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="1;0;1" dur="1.8s" repeatCount="indefinite"/>
        </circle>
        <circle cx="70" cy="10" r="5" fill="none" stroke="#7dd3fc" stroke-width="1.8">
          <animate attributeName="cy" values="10;-6;10" dur="2.4s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="1;0;1" dur="2.4s" repeatCount="indefinite"/>
        </circle>
        <circle cx="90" cy="8" r="3.5" fill="none" stroke="#93c5fd" stroke-width="1.3">
          <animate attributeName="cy" values="8;-6;8" dur="2.0s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="1;0;1" dur="2.0s" repeatCount="indefinite"/>
        </circle>
        
        <rect x="134" y="138" width="24" height="12" rx="5" fill="#fbbf24"/>
        <rect x="135" y="139" width="22" height="5" rx="3" fill="#f59e0b"/>
        <rect x="136" y="126" width="22" height="13" rx="5" fill="#f8fafc"/>
        <rect x="136" y="127" width="22" height="5" rx="3" fill="#e2e8f0"/>
        <rect x="140" y="134" width="14" height="2" rx="1" fill="#cbd5e1"/>
      </svg>
    </div>
  </section>

  <section class="features">
    <div class="feature-card" onclick="openModal('earn')">
      <span>🏅</span>
      <h3>Earn Points</h3>
    </div>
    <div class="feature-card" onclick="openModal('track')">
      <span>📦</span>
      <h3>Track Orders</h3>
    </div>
    <div class="feature-card" onclick="openModal('qr')">
      <span>📷</span>
      <h3>QR Card Login</h3>
    </div>
    <div class="feature-card" onclick="openModal('receipt')">
      <span>🧾</span>
      <h3>Digital Receipts</h3>
    </div>
  </section>

  <div id="feature-modal" onclick="if(event.target===this)closeModal()" style="
    display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);
    backdrop-filter:blur(4px);z-index:500;
    align-items:center;justify-content:center;padding:20px;">
    <div style="background:#fff;border-radius:20px;padding:32px 28px;max-width:420px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.25);position:relative;">
      <button onclick="closeModal()" style="
        position:absolute;top:16px;right:16px;background:#f1f5f9;
        border:none;border-radius:50%;width:32px;height:32px;font-size:1rem;cursor:pointer;
        display:flex;align-items:center;justify-content:center;color:#64748b;
        transition:background .2s,color .2s;"
        onmouseover="this.style.background='#fee2e2';this.style.color='#dc2626'"
        onmouseout="this.style.background='#f1f5f9';this.style.color='#64748b'">✕</button>
      <div id="modal-icon" style="font-size:2.8rem;margin-bottom:12px;"></div>
      <h3 id="modal-title" style="font-size:1.25rem;font-weight:800;color:#0f172a;margin-bottom:10px;"></h3>
      <div id="modal-body" style="font-size:0.88rem;color:#475569;line-height:1.75;"></div>
    </div>
  </div>

  <footer class="footer">
    <p>&copy; 2026 JCK Laundry Shop. All rights reserved.</p>
  </footer>

  <script>
    const info = {
      earn: {
        icon: '🏅',
        title: 'Earn Loyalty Points',
        body: '<p>Every laundry visit earns you points automatically:</p>'
            + '<ul style="margin:12px 0 0 16px;display:flex;flex-direction:column;gap:8px;">'
            + '<li><strong>+10 pts</strong> &mdash; Standard Wash</li>'
            + '<li><strong>+15 pts</strong> &mdash; Premium Wash</li>'
            + '</ul>'
            + '<p style="margin-top:14px;">Points are added right after the admin scans your QR card. They never expire and keep building with every visit.</p>'
            + '<p style="margin-top:10px;color:#16a34a;font-weight:600;">🎁 Redeem 50 pts for a small promo or 100 pts for a big discount!</p>'
      },
      track: {
        icon: '📦',
        title: 'Track Your Orders',
        body: '<p>See exactly where your laundry is at any moment:</p>'
            + '<ul style="margin:12px 0 0 16px;display:flex;flex-direction:column;gap:8px;">'
            + '<li>🔵 <strong>Pending</strong> &mdash; Order received</li>'
            + '<li>🫧 <strong>Washing</strong> &mdash; Currently being washed</li>'
            + '<li>💨 <strong>Drying</strong> &mdash; In the dryer</li>'
            + '<li>👕 <strong>Folding</strong> &mdash; Being folded &amp; packed</li>'
            + '<li>✅ <strong>Ready</strong> &mdash; Ready for pickup</li>'
            + '<li>📬 <strong>Delivered</strong> &mdash; Order complete</li>'
            + '</ul>'
            + '<p style="margin-top:14px;">Log in anytime to check your order status in real time.</p>'
      },
      qr: {
        icon: '📷',
        title: 'Your QR Loyalty Card',
        body: '<p>Every registered member gets a unique QR code tied to their account.</p>'
            + '<ul style="margin:12px 0 0 16px;display:flex;flex-direction:column;gap:8px;">'
            + '<li>📱 Show your QR card at the counter for the admin to scan</li>'
            + '<li>⚡ Points are added instantly after scanning</li>'
            + '<li>🔐 Your QR code is unique &mdash; keep it safe</li>'
            + '<li>🖨️ Ask staff to print your physical loyalty card</li>'
            + '</ul>'
            + '<p style="margin-top:14px;">Find your QR card anytime in the <strong>My QR Card</strong> section after logging in.</p>'
      },
      receipt: {
        icon: '🧾',
        title: 'Digital Receipts',
        body: '<p>After every completed order you get a full digital receipt showing:</p>'
            + '<ul style="margin:12px 0 0 16px;display:flex;flex-direction:column;gap:8px;">'
            + '<li>📋 Service type and order details</li>'
            + '<li>🏅 Points earned from that order</li>'
            + '<li>💰 Running loyalty point balance</li>'
            + '<li>📅 Date and time of completion</li>'
            + '</ul>'
            + '<p style="margin-top:14px;">All receipts are stored in your account under <strong>Loyalty Account</strong> &mdash; no paper needed.</p>'
      }
    };

    function openModal(key) {
      const d = info[key];
      document.getElementById('modal-icon').textContent = d.icon;
      document.getElementById('modal-title').textContent = '';
      document.getElementById('modal-body').innerHTML = '';
      document.getElementById('feature-modal').style.display = 'flex';

      typeText('modal-title', d.title, 40, function() {
        document.getElementById('modal-body').innerHTML = d.body;
        document.getElementById('modal-body').querySelectorAll('p, li').forEach(function(el, i) {
          el.style.opacity = '0';
          el.style.transform = 'translateX(-18px)';
          el.style.transition = 'opacity .35s ease ' + (i * 100) + 'ms, transform .35s cubic-bezier(.22,1,.36,1) ' + (i * 100) + 'ms';
          requestAnimationFrame(function() {
            requestAnimationFrame(function() {
              el.style.opacity = '1';
              el.style.transform = 'translateX(0)';
            });
          });
        });

        document.getElementById('modal-body').querySelectorAll('strong').forEach(function(el, i) {
          var text = el.textContent;
          var num = parseFloat(text);
          if (!isNaN(num) && text.indexOf('pts') !== -1) {
            el.textContent = '+0 pts';
            var end = num, dur = 600, delay = 200 + i * 120;
            setTimeout(function() {
              var t0 = performance.now();
              function step(now) {
                var p = Math.min((now - t0) / dur, 1);
                el.textContent = '+' + Math.round((1 - Math.pow(1 - p, 3)) * end) + ' pts';
                if (p < 1) requestAnimationFrame(step);
              }
              requestAnimationFrame(step);
            }, delay);
          }
        });
      });
    }

    function typeText(elId, text, speed, callback) {
      var el = document.getElementById(elId);
      el.textContent = '';
      var i = 0;
      var cursor = document.createElement('span');
      cursor.textContent = '|';
      cursor.style.cssText = 'animation:blink .6s step-end infinite;color:#2563eb;font-weight:300;';
      el.appendChild(cursor);
      var interval = setInterval(function() {
        el.insertBefore(document.createTextNode(text[i]), cursor);
        i++;
        if (i >= text.length) {
          clearInterval(interval);
          setTimeout(function() { cursor.remove(); }, 500);
          if (callback) setTimeout(callback, 100);
        }
      }, speed);
    }

    function closeModal() {
      document.getElementById('feature-modal').style.display = 'none';
    }

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeModal();
    });
  </script>

</body>
</html>
