<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Onboarding Success</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root{
      --bg-1: #0f172a; /* deep indigo */
      --bg-2: #0b84ff; /* bright blue accent */
      --card: rgba(255,255,255,0.06);
      --glass: rgba(255,255,255,0.04);
      --accent: #7efc7e;
      --muted: rgba(255,255,255,0.72);
      color-scheme: dark;
    }
    *{box-sizing:border-box}
    html,body{height:100%}
    body{
      margin:0;
      font-family:Inter, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
      background: linear-gradient(180deg, var(--bg-1) 0%, #071534 60%);
      display:flex;
      align-items:center;
      justify-content:center;
      padding:32px;
      -webkit-font-smoothing:antialiased;
      -moz-osx-font-smoothing:grayscale;
    }

    .container{
      width:100%;
      max-width:920px;
      background: linear-gradient(135deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
      border-radius:20px;
      padding:36px;
      box-shadow: 0 10px 30px rgba(2,6,23,0.6);
      display:grid;
      grid-template-columns: 1fr 420px;
      gap:28px;
      align-items:center;
      backdrop-filter: blur(6px) saturate(120%);
      border: 1px solid rgba(255,255,255,0.03);
    }

    .left{
      padding:8px 12px;
    }

    .badge{
      display:inline-flex;
      align-items:center;
      gap:10px;
      background: linear-gradient(90deg, rgba(11,132,255,0.12), rgba(126,252,126,0.06));
      padding:8px 12px;
      border-radius:999px;
      font-weight:600;
      color:var(--accent);
      width:max-content;
      margin-bottom:18px;
      border: 1px solid rgba(126,252,126,0.08);
    }

    h2{
      margin:0 0 12px 0;
      font-size:28px;
      line-height:1.05;
      color:#fff;
      letter-spacing:-0.2px;
    }

    p{color:var(--muted); margin:0 0 22px 0; font-size:15px}

    .card-right{
      background: linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
      border-radius:14px; padding:22px; text-align:center; border:1px solid rgba(255,255,255,0.03);
    }

    .illustration{
      width:100%; max-width:220px; height:auto; margin:0 auto 10px; display:block;
      transform:translateY(-6px);
      animation: float 4s ease-in-out infinite;
    }

    @keyframes float{ 0%{transform:translateY(-6px)}50%{transform:translateY(6px)}100%{transform:translateY(-6px)} }

    .small-muted{font-size:13px; color:var(--muted); margin-top:10px}

    .confetti {
      position:absolute; inset:0; pointer-events:none; overflow:hidden;
    }
    /* Responsive */
    @media (max-width:880px){
      .container{grid-template-columns:1fr; padding:26px}
      .card-right{order:-1}
    }
  </style>
</head>
<body>
  <div class="confetti" aria-hidden="true">
    <!-- tiny decorative SVG confetti -->
    <svg width="100%" height="100%" viewBox="0 0 800 600" preserveAspectRatio="xMidYMid slice">
      <g opacity="0.06">
        <circle cx="40" cy="50" r="2" fill="#7efc7e" />
        <circle cx="120" cy="90" r="2" fill="#00c2ff" />
        <rect x="200" y="30" width="4" height="4" fill="#ffd166" rx="1"/>
        <rect x="520" y="50" width="3" height="3" fill="#ff6b6b" rx="1"/>
      </g>
    </svg>
  </div>

  <main class="container" role="main" aria-labelledby="onboard-title">
    <section class="left">
      <div class="badge">✅ Onboarding • Complete</div>

      <h2 id="onboard-title">🎉 Onboarding Completed!</h2>
      <p>You have successfully completed your onboarding process.</p>

    </section>

    <aside class="card-right" aria-hidden="true">
      <!-- cheerful illustration -->
      <img class="illustration" src="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='260' height='200' viewBox='0 0 260 200'><defs><linearGradient id='g' x1='0' x2='1'><stop offset='0' stop-color='%2300c2ff'/><stop offset='1' stop-color='%237efc7e'/></linearGradient></defs><rect rx='14' width='260' height='200' fill='url(%23g)'/><g fill='white' opacity='0.95' transform='translate(30,30)'><circle cx='40' cy='40' r='22'/><rect x='78' y='18' width='110' height='14' rx='7'/><rect x='78' y='42' width='80' height='10' rx='6'/><circle cx='160' cy='140' r='8'/></g></svg>" alt="celebration illustration">
      <h3 style="color:#fff; margin:10px 0 6px 0; font-size:16px">All set — you're ready!</h3>
    </aside>
  </main>
</body>
</html>
