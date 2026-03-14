<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal — OSA</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700;900&family=Crimson+Pro:wght@300;400;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --blood:#8B0000; --crimson:#DC143C; --maroon:#5C0A0A; --dark-red:#3B0000;
            --surface-0:#0A0000; --surface-1:#160000; --surface-2:#200808; --surface-3:#2C1010;
            --border-base:rgba(220,20,60,0.15); --border-strong:rgba(220,20,60,0.35);
            --accent-glow:rgba(220,20,60,0.4); --text-primary:#F5E6E8;
            --text-secondary:#C8A0A8; --text-muted:#886878;
            --font-display:'Cinzel',Georgia,serif;
            --font-body:'Crimson Pro',serif;
            --font-mono:'JetBrains Mono',monospace;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--surface-0); color: var(--text-primary);
            font-family: var(--font-body); min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 20px; position: relative; overflow: hidden;
        }
        /* Background */
        .bg { position: fixed; inset: 0; z-index: 0; pointer-events: none; }
        .orb {
            position: absolute; border-radius: 50%; filter: blur(100px); opacity: 0.2;
            animation: float 15s ease-in-out infinite;
        }
        .orb1 { width: 500px; height: 500px; background: radial-gradient(circle,#8B0000,transparent 70%); top:-100px; left:-100px; }
        .orb2 { width: 400px; height: 400px; background: radial-gradient(circle,#DC143C,transparent 70%); bottom:-80px; right:-80px; opacity:.15; animation-direction:reverse; }
        .bg-grid {
            position: absolute; inset: 0;
            background-image: linear-gradient(rgba(220,20,60,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(220,20,60,.04) 1px,transparent 1px);
            background-size: 50px 50px;
        }
        .blood-line {
            position: absolute; top:0; left:0; right:0; height:4px;
            background: linear-gradient(90deg,var(--blood),var(--crimson),var(--blood));
            background-size: 400% 100%; animation: gs 6s ease infinite;
        }
        @keyframes float { 0%,100%{transform:translate(0,0)} 50%{transform:translate(20px,-20px)} }
        @keyframes gs { 0%,100%{background-position:0%} 50%{background-position:100%} }

        /* Card */
        .card {
            position: relative; z-index: 1;
            background: var(--surface-1); border: 1px solid var(--border-base);
            border-radius: 16px; padding: 48px 44px;
            width: 100%; max-width: 440px;
            box-shadow: 0 30px 80px rgba(0,0,0,.8);
            animation: slideUp .5s cubic-bezier(.34,1.56,.64,1) both;
        }
        @keyframes slideUp { from{opacity:0;transform:translateY(40px)} to{opacity:1;transform:translateY(0)} }
        .card-accent {
            position: absolute; top:0; left:0; right:0; height:4px;
            background: linear-gradient(90deg,var(--blood),var(--crimson));
            border-radius: 16px 16px 0 0;
        }
        .lock-icon {
            width:72px; height:72px; border-radius:50%;
            background: linear-gradient(135deg,var(--blood),var(--maroon));
            border: 2px solid var(--border-strong);
            display:flex; align-items:center; justify-content:center;
            font-size:1.8rem; margin: 0 auto 24px;
            box-shadow: 0 0 30px var(--accent-glow);
        }
        h1 {
            text-align:center; font-family:var(--font-display);
            font-size:1.8rem; font-weight:900; letter-spacing:1px; margin-bottom:6px;
        }
        .sub { text-align:center; font-size:.88rem; color:var(--text-muted); margin-bottom:36px; }

        .label {
            display:block; font-family:var(--font-display);
            font-size:.65rem; letter-spacing:2.5px; color:var(--text-secondary);
            text-transform:uppercase; margin-bottom:8px;
        }
        .field { position:relative; margin-bottom:20px; }
        .field i.ico {
            position:absolute; left:14px; top:50%; transform:translateY(-50%);
            color:var(--text-muted); font-size:.9rem; pointer-events:none;
        }
        .field input {
            width:100%; padding:13px 14px 13px 42px;
            background:var(--surface-2); border:1px solid var(--border-base);
            border-radius:8px; color:var(--text-primary);
            font-family:var(--font-body); font-size:1rem; outline:none; transition:all .3s;
        }
        .field input:focus {
            border-color:var(--crimson); background:var(--surface-3);
            box-shadow:0 0 0 3px rgba(220,20,60,.12);
        }
        .toggle-pw {
            position:absolute; right:14px; top:50%; transform:translateY(-50%);
            background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:.9rem; transition:color .2s;
        }
        .toggle-pw:hover { color:var(--crimson); }

        .error-box {
            background:rgba(220,20,60,.1); border:1px solid rgba(220,20,60,.3);
            border-radius:8px; padding:12px 16px; font-size:.88rem; color:#FF8A8A;
            margin-bottom:20px; display:none; align-items:center; gap:8px;
        }
        .error-box.show { display:flex; }

        .btn-login {
            width:100%; padding:15px;
            background: linear-gradient(135deg,var(--blood),var(--crimson));
            border:none; border-radius:8px; color:white;
            font-family:var(--font-display); font-size:.85rem; letter-spacing:3px;
            cursor:pointer; transition:all .3s;
            box-shadow:0 6px 20px var(--accent-glow);
            display:flex; align-items:center; justify-content:center; gap:10px;
            margin-bottom:24px;
        }
        .btn-login:hover:not(:disabled) { transform:translateY(-2px); box-shadow:0 10px 30px var(--accent-glow); }
        .btn-login:disabled { opacity:.6; cursor:not-allowed; }

        .back-link {
            display:block; text-align:center; font-size:.82rem;
            color:var(--text-muted); text-decoration:none; transition:color .2s;
        }
        .back-link:hover { color:var(--crimson); }
    </style>
</head>
<body>
<div class="bg">
    <div class="orb orb1"></div>
    <div class="orb orb2"></div>
    <div class="bg-grid"></div>
    <div class="blood-line"></div>
</div>

<div class="card">
    <div class="card-accent"></div>
    <div class="lock-icon">🔐</div>
    <h1>Admin Portal</h1>
    <p class="sub">Sign in to manage registrations</p>

    <div class="error-box" id="errBox">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span id="errText"></span>
    </div>

    <label class="label">Username</label>
    <div class="field">
        <i class="ico fa-regular fa-user"></i>
        <input type="text" id="username" placeholder="Enter username" autocomplete="username">
    </div>

    <label class="label">Password</label>
    <div class="field">
        <i class="ico fa-solid fa-lock"></i>
        <input type="password" id="password" placeholder="Enter password" autocomplete="current-password">
        <button type="button" class="toggle-pw" id="eyeBtn" onclick="togglePw()" aria-label="Toggle password">
            <i class="fa-regular fa-eye" id="eyeIcon"></i>
        </button>
    </div>

    <button class="btn-login" id="loginBtn" onclick="doLogin()">
        <span id="btnText">SIGN IN &nbsp;<i class="fa-solid fa-arrow-right"></i></span>
        <span id="btnLoad" style="display:none"><i class="fa-solid fa-spinner fa-spin"></i> Verifying…</span>
    </button>

    <a href="index.html" class="back-link">
        <i class="fa-solid fa-arrow-left"></i> Back to Registration
    </a>
</div>

<script>
function togglePw() {
    const inp  = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    if (inp.type === 'password') { inp.type = 'text';     icon.className = 'fa-regular fa-eye-slash'; }
    else                         { inp.type = 'password'; icon.className = 'fa-regular fa-eye'; }
}

function showError(msg) {
    document.getElementById('errText').textContent = msg;
    document.getElementById('errBox').classList.add('show');
}

function doLogin() {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;
    const btn      = document.getElementById('loginBtn');

    document.getElementById('errBox').classList.remove('show');

    if (!username || !password) {
        showError('Please enter both username and password.');
        return;
    }

    document.getElementById('btnText').style.display = 'none';
    document.getElementById('btnLoad').style.display = 'flex';
    btn.disabled = true;

    const fd = new FormData();
    fd.append('username', username);
    fd.append('password', password);

    fetch('admin_auth.php', { method: 'POST', body: fd })
        .then(r => r.text())
        .then(text => {
            let data;
            try { data = JSON.parse(text); }
            catch (e) { throw new Error('Server error. Make sure XAMPP is running.'); }

            if (data.success) {
                window.location.href = 'admin.php';
            } else {
                showError(data.error || 'Invalid credentials. Please try again.');
            }
        })
        .catch(err => showError(err.message || 'Connection error. Please try again.'))
        .finally(() => {
            document.getElementById('btnText').style.display = 'flex';
            document.getElementById('btnLoad').style.display = 'none';
            btn.disabled = false;
        });
}

document.addEventListener('keydown', e => { if (e.key === 'Enter') doLogin(); });
</script>
</body>
</html>
