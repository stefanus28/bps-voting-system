<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    header("Location: index.php"); exit();
}
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
if ($user_id == 0) die("Invalid user.");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Terima Kasih — BPS Kediri</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    :root { --navy:#0B1D3A; --teal:#2bbba0; --teal-dark:#1f9880; --teal-light:#e8f8f5;
      --white:#fff; --gray-100:#f1f5f9; --gray-200:#e2e8f0; --gray-500:#64748b; --text:#0f172a; }
    body { font-family:'Outfit',sans-serif; background:var(--gray-100); min-height:100vh;
      display:flex; align-items:center; justify-content:center; padding:24px; }
    .card {
      background:var(--white); border-radius:24px; max-width:480px; width:100%;
      padding:56px 48px; text-align:center;
      box-shadow:0 20px 60px rgba(11,29,58,0.12);
      animation:fadeUp .5s ease both;
    }
    @keyframes fadeUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
    .icon-wrap {
      width:80px; height:80px; border-radius:50%;
      background:var(--teal-light); border:3px solid var(--teal);
      display:flex; align-items:center; justify-content:center;
      margin:0 auto 24px; font-size:32px; color:var(--teal);
      animation:pop .6s cubic-bezier(.34,1.56,.64,1) .2s both;
    }
    @keyframes pop { from{transform:scale(0)} to{transform:scale(1)} }
    h1 { font-size:1.75rem; font-weight:700; color:var(--text); margin-bottom:12px; }
    p { font-size:.95rem; color:var(--gray-500); line-height:1.7; margin-bottom:32px; }
    .confetti-text { font-size:1.5rem; margin-bottom:8px; display:block; }
    .btn-primary {
      display:inline-flex; align-items:center; gap:8px;
      background:var(--teal); color:white; border:none; border-radius:10px;
      font-family:'Outfit',sans-serif; font-size:.9rem; font-weight:600;
      padding:13px 28px; cursor:pointer; transition:all .2s; text-decoration:none;
    }
    .btn-primary:hover { background:var(--teal-dark); transform:translateY(-2px); box-shadow:0 8px 20px rgba(43,187,160,.3); }
    .btn-outline {
      display:inline-flex; align-items:center; gap:8px; margin-top:10px;
      border:1.5px solid var(--gray-200); color:var(--gray-500); background:transparent;
      border-radius:10px; font-family:'Outfit',sans-serif; font-size:.875rem;
      padding:11px 22px; cursor:pointer; transition:all .2s; text-decoration:none;
    }
    .btn-outline:hover { border-color:var(--teal); color:var(--teal); }
    .actions { display:flex; flex-direction:column; align-items:center; gap:2px; }
    .meta-line { font-size:.8rem; color:var(--gray-500); margin-top:20px; }
    .divider { height:1px; background:var(--gray-200); margin:28px 0; }
  </style>
</head>
<body>
  <div class="card">
    <div class="icon-wrap"><i class="fas fa-check"></i></div>
    <span class="confetti-text">🎉</span>
    <h1>Suara Anda Berhasil Dicatat!</h1>
    <p>Terima kasih telah berpartisipasi dalam pemilihan pegawai terbaik BPS Kabupaten Kediri. Pilihan Anda sangat berarti.</p>
    <div class="divider"></div>
    <div class="actions">
      <a href="polling_page.php" class="btn-primary">
        <i class="fas fa-arrow-left"></i> Kembali ke Voting
      </a>
      <a href="best_employee.php" class="btn-outline">
        <i class="fas fa-trophy"></i> Lihat Pegawai Terbaik
      </a>
    </div>
    <p class="meta-line">Periode voting masih berlangsung hingga akhir bulan ini.</p>
  </div>
</body>
</html>
