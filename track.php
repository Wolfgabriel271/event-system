<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Registration — OSA Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700;900&family=Crimson+Pro:wght@300;400;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --blood:#8B0000;--crimson:#DC143C;--cherry:#800020;--maroon:#5C0A0A;
            --surface-0:#0A0000;--surface-1:#160000;--surface-2:#200808;--surface-3:#2C1010;
            --border-base:rgba(220,20,60,0.15);--border-strong:rgba(220,20,60,0.35);
            --accent-glow:rgba(220,20,60,0.4);
            --text-primary:#F5E6E8;--text-secondary:#C8A0A8;--text-muted:#886878;--text-faded:#5A4050;
            --font-display:'Cinzel',serif;--font-body:'Crimson Pro',serif;--font-mono:'JetBrains Mono',monospace;
        }
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
        body{background:var(--surface-0);color:var(--text-primary);font-family:var(--font-body);min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:30px 20px;position:relative;overflow-x:hidden;}
        .bg{position:fixed;inset:0;z-index:0;pointer-events:none;}
        .orb{position:absolute;border-radius:50%;filter:blur(120px);opacity:0.15;}
        .orb1{width:600px;height:600px;background:radial-gradient(circle,#8B0000 0%,transparent 70%);top:-100px;left:-100px;}
        .orb2{width:400px;height:400px;background:radial-gradient(circle,#DC143C 0%,transparent 70%);bottom:-50px;right:-50px;}
        .bg-grid{position:absolute;inset:0;background-image:linear-gradient(rgba(220,20,60,0.05) 1px,transparent 1px),linear-gradient(90deg,rgba(220,20,60,0.05) 1px,transparent 1px);background-size:60px 60px;}
        .blood-line{position:absolute;top:0;left:0;right:0;height:5px;background:linear-gradient(90deg,var(--blood),var(--crimson),var(--blood));background-size:400% 100%;animation:gs 8s ease infinite;}
        @keyframes gs{0%,100%{background-position:0%}50%{background-position:100%}}
        .wrap{position:relative;z-index:1;width:100%;max-width:600px;}
        .back{display:inline-flex;align-items:center;gap:8px;color:var(--text-muted);font-family:var(--font-display);font-size:0.7rem;letter-spacing:1.5px;text-decoration:none;margin-bottom:30px;padding:8px 16px;border:1px solid var(--border-base);border-radius:6px;transition:all 0.3s ease;}
        .back:hover{color:var(--crimson);border-color:var(--crimson);}
        h1{font-family:var(--font-display);font-size:2rem;font-weight:900;color:var(--text-primary);margin-bottom:8px;letter-spacing:1px;}
        .sub{color:var(--text-muted);font-size:0.95rem;margin-bottom:36px;}
        .search-box{background:var(--surface-1);border:1px solid var(--border-base);border-radius:12px;padding:24px;margin-bottom:24px;}
        .search-row{display:flex;gap:10px;}
        .search-input{flex:1;padding:13px 16px;background:var(--surface-2);border:1px solid var(--border-base);border-radius:8px;color:var(--text-primary);font-family:var(--font-body);font-size:1rem;outline:none;transition:all 0.3s ease;}
        .search-input:focus{border-color:var(--crimson);box-shadow:0 0 0 3px rgba(220,20,60,0.1);}
        .search-btn{padding:13px 24px;background:linear-gradient(135deg,var(--blood),var(--crimson));border:none;border-radius:8px;color:white;font-family:var(--font-display);font-size:0.75rem;letter-spacing:2px;cursor:pointer;transition:all 0.3s ease;display:flex;align-items:center;gap:8px;}
        .search-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px var(--accent-glow);}
        .hint{font-size:0.82rem;color:var(--text-faded);margin-top:10px;}
        .result-card{background:var(--surface-1);border:1px solid var(--border-strong);border-radius:12px;overflow:hidden;margin-bottom:16px;animation:fadeIn 0.3s ease both;}
        @keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
        .rc-top{height:4px;background:linear-gradient(90deg,var(--blood),var(--crimson));}
        .rc-body{padding:24px;}
        .rc-header{display:flex;align-items:center;gap:16px;margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid var(--border-base);}
        .rc-avatar{width:60px;height:60px;border-radius:50%;object-fit:cover;border:2px solid var(--border-strong);}
        .rc-avatar-ph{width:60px;height:60px;border-radius:50%;background:var(--surface-3);border:2px solid var(--border-base);display:flex;align-items:center;justify-content:center;color:var(--text-faded);font-size:1.4rem;}
        .rc-name{font-family:var(--font-display);font-size:1.05rem;color:var(--text-primary);margin-bottom:4px;}
        .rc-code{font-family:var(--font-mono);font-size:0.78rem;color:var(--crimson);}
        .rc-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
        .rc-item .k{font-size:0.75rem;color:var(--text-muted);margin-bottom:2px;}
        .rc-item .v{font-size:0.92rem;color:var(--text-primary);}
        .badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:100px;font-family:var(--font-display);font-size:0.62rem;letter-spacing:1px;}
        .badge-pending{background:rgba(255,165,0,0.1);color:orange;border:1px solid rgba(255,165,0,0.3);}
        .badge-confirmed{background:rgba(76,175,80,0.1);color:#4CAF50;border:1px solid rgba(76,175,80,0.3);}
        .badge-attended{background:rgba(33,150,243,0.1);color:#2196F3;border:1px solid rgba(33,150,243,0.3);}
        .badge-cancelled{background:rgba(220,20,60,0.1);color:var(--crimson);border:1px solid var(--border-base);}
        .not-found{text-align:center;padding:40px;color:var(--text-muted);}
        .not-found i{font-size:3rem;margin-bottom:16px;display:block;opacity:0.3;}
        #resultArea{min-height:40px;}
        ::-webkit-scrollbar{width:5px;} ::-webkit-scrollbar-track{background:var(--surface-1);} ::-webkit-scrollbar-thumb{background:var(--blood);border-radius:3px;}
    </style>
</head>
<body>
<div class="bg"><div class="orb orb1"></div><div class="orb orb2"></div><div class="bg-grid"></div><div class="blood-line"></div></div>

<div class="wrap">
    <a href="index.html" class="back"><i class="fa-solid fa-arrow-left"></i> BACK TO REGISTRATION</a>

    <h1>Track Registration</h1>
    <p class="sub">Enter your registration code or student number to view your status.</p>

    <div class="search-box">
        <div class="search-row">
            <input type="text" class="search-input" id="trackInput" placeholder="e.g. OSA-ABCD1234 or 2024-0012" onkeydown="if(event.key==='Enter')doTrack()">
            <button class="search-btn" onclick="doTrack()">
                <i class="fa-solid fa-magnifying-glass"></i> SEARCH
            </button>
        </div>
        <p class="hint">Enter your registration code (e.g. OSA-ABCD1234) or student number</p>
    </div>

    <div id="resultArea"></div>
</div>

<script>
function doTrack() {
    const q = document.getElementById('trackInput').value.trim();
    const area = document.getElementById('resultArea');
    if (!q) { area.innerHTML = '<div class="not-found"><i class="fa-solid fa-magnifying-glass"></i><p>Please enter a search term.</p></div>'; return; }

    area.innerHTML = '<div class="not-found"><i class="fa-solid fa-spinner fa-spin"></i><p>Searching...</p></div>';

    fetch(`api.php?action=track&q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(d => {
            if (!d.found) {
                area.innerHTML = '<div class="not-found"><i class="fa-solid fa-circle-xmark"></i><p>No registration found for that code or student number.</p></div>';
                return;
            }
            const eventMap = {quiz_bowl:'Academic Quiz Bowl',sports_fest:'University Sports Fest',cultural_night:'Cultural Night',science_fair:'Science & Tech Fair',leadership:'Leadership Summit'};
            area.innerHTML = d.data.map(r => `
            <div class="result-card">
                <div class="rc-top"></div>
                <div class="rc-body">
                    <div class="rc-header">
                        ${r.profile_photo ? `<img src="${r.profile_photo}" class="rc-avatar">` : `<div class="rc-avatar-ph"><i class="fa-regular fa-user"></i></div>`}
                        <div>
                            <div class="rc-name">${esc(r.full_name)}</div>
                            <div class="rc-code">${esc(r.reg_code)}</div>
                            <span class="badge badge-${r.status}" style="margin-top:6px">${r.status.toUpperCase()}</span>
                        </div>
                    </div>
                    <div class="rc-grid">
                        <div class="rc-item"><div class="k">Student No.</div><div class="v">${esc(r.student_no)}</div></div>
                        <div class="rc-item"><div class="k">Year Level</div><div class="v">${esc(r.year_level)}</div></div>
                        <div class="rc-item"><div class="k">Course</div><div class="v">${esc(r.course)}</div></div>
                        <div class="rc-item"><div class="k">Event</div><div class="v">${eventMap[r.event] || r.event}</div></div>
                        <div class="rc-item"><div class="k">Registered</div><div class="v">${new Date(r.registered_at).toLocaleDateString('en-US',{year:'numeric',month:'long',day:'numeric'})}</div></div>
                        ${r.accommodations ? `<div class="rc-item"><div class="k">Accommodations</div><div class="v">${esc(r.accommodations)}</div></div>` : ''}
                    </div>
                </div>
            </div>`).join('');
        })
        .catch(() => {
            area.innerHTML = '<div class="not-found"><i class="fa-solid fa-triangle-exclamation"></i><p>An error occurred. Please try again.</p></div>';
        });
}

function esc(s) {
    if (!s) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
</script>
</body>
</html>
