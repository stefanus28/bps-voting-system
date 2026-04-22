<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BPS Kediri — Sistem Voting Pegawai Terbaik</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --navy:#0B1D3A; --navy-mid:#152847; --teal:#2bbba0; --teal-dark:#1f9880;
      --white:#fff; --gray-100:#f1f5f9; --gray-300:#cbd5e1; --gray-500:#64748b;
      --gray-700:#334155; --text:#0f172a; --shadow:0 20px 60px rgba(11,29,58,0.15);
    }
    body { font-family:'Outfit',sans-serif; background:var(--gray-100); min-height:100vh;
      display:flex; align-items:center; justify-content:center; padding:24px; }
    .card { display:flex; width:100%; max-width:1040px; min-height:580px; background:var(--white);
      border-radius:24px; box-shadow:var(--shadow); overflow:hidden;
      animation:fadeUp .5s ease both; }
    @keyframes fadeUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
    .left { position:relative; flex:1.1; background:var(--navy); padding:56px 48px;
      display:flex; flex-direction:column; justify-content:space-between; overflow:hidden; }
    .left::before { content:''; position:absolute; width:360px; height:360px; border-radius:50%;
      border:60px solid rgba(43,187,160,0.08); bottom:-120px; left:-120px; }
    .left::after { content:''; position:absolute; width:180px; height:180px; border-radius:50%;
      border:30px solid rgba(255,255,255,0.05); top:-60px; right:-60px; }
    .brand { display:flex; align-items:center; gap:14px; position:relative; z-index:1; }
    .brand-logo { width:48px; height:48px; background:var(--teal); border-radius:12px;
      display:flex; align-items:center; justify-content:center; font-size:20px; color:white; }
    .brand-text { display:flex; flex-direction:column; }
    .brand-text span:first-child { font-size:11px; font-weight:600; letter-spacing:.15em;
      color:var(--teal); text-transform:uppercase; }
    .brand-text span:last-child { font-size:13px; color:rgba(255,255,255,.7); }
    .left-hero { position:relative; z-index:1; }
    .left-hero h1 { font-size:2.1rem; font-weight:700; color:white; line-height:1.25; margin-bottom:16px; }
    .left-hero h1 span { color:var(--teal); }
    .left-hero p { font-size:.95rem; color:rgba(255,255,255,.6); line-height:1.7; margin-bottom:32px; }
    .left-actions { display:flex; flex-direction:column; gap:10px; }
    .btn-outline { display:flex; align-items:center; gap:10px; padding:13px 20px;
      border:1.5px solid rgba(255,255,255,.15); border-radius:10px; color:white;
      text-decoration:none; font-size:.875rem; font-weight:500; transition:all .2s;
      cursor:pointer; background:transparent; font-family:'Outfit',sans-serif; }
    .btn-outline:hover { background:rgba(255,255,255,.08); border-color:rgba(255,255,255,.3); transform:translateX(4px); }
    .btn-outline i { font-size:14px; color:var(--teal); }
    .stats-row { display:flex; gap:24px; position:relative; z-index:1; }
    .stat { display:flex; flex-direction:column; }
    .stat-val { font-size:1.4rem; font-weight:700; color:white; line-height:1; }
    .stat-lbl { font-size:11px; color:rgba(255,255,255,.45); margin-top:4px; }
    .right { flex:1; padding:56px 48px; display:flex; flex-direction:column; justify-content:center; }
    .right-header { margin-bottom:36px; }
    .eyebrow { font-size:11px; font-weight:600; letter-spacing:.15em; color:var(--teal);
      text-transform:uppercase; margin-bottom:8px; }
    .right-header h2 { font-size:1.75rem; font-weight:700; color:var(--text); }
    .right-header p { font-size:.875rem; color:var(--gray-500); margin-top:6px; }
    .form-group { margin-bottom:20px; }
    .form-label { display:block; font-size:12px; font-weight:600; letter-spacing:.05em;
      color:var(--gray-700); margin-bottom:7px; text-transform:uppercase; }
    .input-wrap { position:relative; }
    .input-wrap i { position:absolute; left:14px; top:50%; transform:translateY(-50%);
      color:var(--gray-300); font-size:14px; transition:color .2s; pointer-events:none; }
    .form-control { width:100%; height:48px; padding:0 16px 0 42px; font-family:'Outfit',sans-serif;
      font-size:.9rem; border:1.5px solid var(--gray-300); border-radius:10px; color:var(--text);
      background:var(--white); outline:none; transition:all .2s; }
    .form-control:focus { border-color:var(--teal); box-shadow:0 0 0 3px rgba(43,187,160,.12); }
    .form-control::placeholder { color:var(--gray-300); }
    .btn-primary { width:100%; height:50px; background:var(--teal); color:white; border:none;
      border-radius:10px; font-family:'Outfit',sans-serif; font-size:.95rem; font-weight:600;
      cursor:pointer; transition:all .2s; display:flex; align-items:center; justify-content:center;
      gap:8px; margin-top:8px; }
    .btn-primary:hover { background:var(--teal-dark); transform:translateY(-1px);
      box-shadow:0 6px 20px rgba(43,187,160,.3); }
    .divider { display:flex; align-items:center; gap:12px; margin:20px 0;
      color:var(--gray-300); font-size:12px; }
    .divider::before,.divider::after { content:''; flex:1; height:1px; background:var(--gray-100); }
    .right-footer { margin-top:8px; text-align:center; font-size:.8rem; color:var(--gray-500); }
    .right-footer a { color:var(--teal); text-decoration:none; font-weight:500; }
    @media(max-width:768px) {
      body{padding:16px}
      .card{flex-direction:column;min-height:auto;border-radius:20px}
      .left,.right{padding:40px 28px}
      .left-hero h1{font-size:1.6rem}
      .stats-row{display:none}
    }
  </style>
</head>
<body>
  <div class="card">
    <div class="left">
      <div class="brand">
        <div class="brand-logo"><i class="fas fa-chart-bar"></i></div>
        <div class="brand-text">
          <span>BPS Kabupaten Kediri</span>
          <span>Badan Pusat Statistik</span>
        </div>
      </div>
      <div class="left-hero">
        <h1>Pilih <span>Pegawai Terbaik</span> Bulan Ini</h1>
        <p>Platform voting resmi BPS Kabupaten Kediri. Setiap suara Anda menentukan pegawai terbaik bulan ini.</p>
        <div class="left-actions">
          <button class="btn-outline" onclick="window.location.href='register_page.php'">
            <i class="fas fa-user-plus"></i> Buat akun baru
          </button>
          <button class="btn-outline" onclick="window.location.href='best_employee.php'">
            <i class="fas fa-trophy"></i> Lihat pegawai terbaik
          </button>
        </div>
      </div>
      <div class="stats-row">
        <div class="stat"><span class="stat-val">2024</span><span class="stat-lbl">Tahun aktif</span></div>
        <div class="stat"><span class="stat-val">12</span><span class="stat-lbl">Periode voting</span></div>
        <div class="stat"><span class="stat-val">3×</span><span class="stat-lbl">Pilihan per user</span></div>
      </div>
    </div>
    <div class="right">
      <div class="right-header">
        <div class="eyebrow">Portal Pegawai</div>
        <h2>Masuk ke Akun Anda</h2>
        <p>Gunakan kredensial yang telah terdaftar</p>
      </div>
      <form action="login.php" method="POST">
        <input type="hidden" name="action" value="login">
        <div class="form-group">
          <label class="form-label" for="username">Username</label>
          <div class="input-wrap">
            <i class="fas fa-user"></i>
            <input type="text" id="username" class="form-control" name="username" placeholder="Masukkan username" required>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div class="input-wrap">
            <i class="fas fa-lock"></i>
            <input type="password" id="password" class="form-control" name="password" placeholder="Masukkan password" required>
          </div>
        </div>
        <button type="submit" class="btn-primary">
          <i class="fas fa-sign-in-alt"></i> Masuk Sekarang
        </button>
      </form>
      <div class="divider">atau</div>
      <div class="right-footer">
        Belum punya akun? <a href="register_page.php">Daftar di sini</a>
      </div>
    </div>
  </div>
</body>
</html>
