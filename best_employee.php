<?php
// Database connection
$conn = mysqli_connect("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Function to get winner for a specific month and current year
// Function to get the winner for a specific month and current year
function getMonthWinner($conn, $month) {
    $year = date("Y");
    $table_name = "voting_" . strtolower($month) . "_" . $year;

    // Check if the table exists
    $check_table = mysqli_query($conn, "SHOW TABLES LIKE '$table_name'");
    if (!$check_table || mysqli_num_rows($check_table) == 0) {
        return null;
    }

    // Refined query to get the winner based on admin selection or highest score
    $query = "
        SELECT pic_url, username, jabatan, score 
        FROM `$table_name`
        WHERE win_status = 1
        UNION
        SELECT pic_url, username, jabatan, score 
        FROM `$table_name`
        WHERE win_status = 0 
          AND score = (SELECT MAX(score) FROM `$table_name` WHERE win_status = 0)
        LIMIT 1";
    
    $result = mysqli_query($conn, $query);
    if (!$result || mysqli_num_rows($result) == 0) {
        return null;
    }
    
    return mysqli_fetch_assoc($result);
}


// Array of months
$months = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'
];

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hall of Fame — BPS Kediri</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --navy:#0B1D3A; --teal:#2bbba0; --teal-dark:#1f9880; --teal-light:#e8f8f5;
      --gold:#f59e0b; --white:#fff; --gray-100:#f1f5f9; --gray-200:#e2e8f0;
      --gray-300:#cbd5e1; --gray-500:#64748b; --text:#0f172a;
    }
    body { font-family:'Outfit',sans-serif; background:var(--gray-100); color:var(--text); }

    /* HERO */
    .hero {
      background: var(--navy);
      padding: 56px 40px 64px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }
    .hero::before {
      content:''; position:absolute; width:500px; height:500px; border-radius:50%;
      border:80px solid rgba(43,187,160,0.06); top:-200px; left:-150px;
    }
    .hero::after {
      content:''; position:absolute; width:300px; height:300px; border-radius:50%;
      border:50px solid rgba(43,187,160,0.04); bottom:-120px; right:-80px;
    }
    .hero-inner { position:relative; z-index:1; max-width:640px; margin:0 auto; }
    .hero-badge {
      display:inline-flex; align-items:center; gap:7px;
      background:rgba(43,187,160,0.12); border:1px solid rgba(43,187,160,0.25);
      color:var(--teal); font-size:11px; font-weight:600; letter-spacing:.1em;
      text-transform:uppercase; padding:5px 14px; border-radius:20px; margin-bottom:16px;
    }
    .hero h1 { font-size:2.4rem; font-weight:700; color:white; line-height:1.2; margin-bottom:12px; }
    .hero h1 span { color:var(--teal); }
    .hero p { font-size:.95rem; color:rgba(255,255,255,.55); line-height:1.7; margin-bottom:28px; }
    .hero-actions { display:flex; justify-content:center; gap:12px; flex-wrap:wrap; }
    .btn-hero {
      display:inline-flex; align-items:center; gap:8px; padding:11px 22px;
      border-radius:10px; font-family:'Outfit',sans-serif; font-size:.875rem;
      font-weight:500; cursor:pointer; text-decoration:none; transition:all .2s; border:none;
    }
    .btn-hero-primary { background:var(--teal); color:white; }
    .btn-hero-primary:hover { background:var(--teal-dark); transform:translateY(-1px); }
    .btn-hero-outline { background:transparent; color:white; border:1.5px solid rgba(255,255,255,.2); }
    .btn-hero-outline:hover { background:rgba(255,255,255,.07); }

    /* YEAR TABS */
    .tabs-wrap { background:white; border-bottom:1px solid var(--gray-200); position:sticky; top:0; z-index:10; }
    .tabs-inner { max-width:1200px; margin:0 auto; padding:0 40px; display:flex; gap:4px; overflow-x:auto; }
    .tab {
      padding:14px 20px; font-family:'Outfit',sans-serif; font-size:.875rem; font-weight:500;
      color:var(--gray-500); border:none; background:transparent; cursor:pointer;
      border-bottom:2.5px solid transparent; white-space:nowrap; transition:all .15s;
    }
    .tab:hover { color:var(--text); }
    .tab.active { color:var(--teal); border-bottom-color:var(--teal); font-weight:600; }

    /* GRID */
    .main { max-width:1200px; margin:0 auto; padding:40px; }
    .section-head { display:flex; align-items:baseline; gap:12px; margin-bottom:24px; }
    .section-head h2 { font-size:1.2rem; font-weight:700; color:var(--text); }
    .section-head .divider { flex:1; height:1px; background:var(--gray-200); }
    .month-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:18px; }

    /* WINNER CARD */
    .winner-card {
      background:white; border-radius:16px; border:1.5px solid var(--gray-200);
      overflow:hidden; transition:all .25s; cursor:default;
      animation:cardIn .4s ease both;
    }
    @keyframes cardIn { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:translateY(0)} }
    .winner-card:hover { transform:translateY(-5px); box-shadow:0 16px 40px rgba(11,29,58,.1); border-color:var(--teal); }
    .card-month-bar {
      background:var(--navy); padding:10px 16px;
      font-size:11px; font-weight:600; letter-spacing:.08em;
      color:rgba(255,255,255,.5); text-transform:uppercase;
      display:flex; align-items:center; justify-content:space-between;
    }
    .card-month-bar .trophy { color:var(--gold); font-size:13px; }
    .card-body { padding:20px 18px; text-align:center; }
    .winner-pic {
      width:72px; height:72px; border-radius:50%; object-fit:cover;
      border:3px solid var(--teal-light); margin:0 auto 12px; display:block;
      transition:border-color .2s;
    }
    .winner-card:hover .winner-pic { border-color:var(--teal); }
    .winner-name { font-size:.95rem; font-weight:600; color:var(--text); margin-bottom:4px; }
    .winner-role { font-size:.75rem; color:var(--gray-500); line-height:1.4; margin-bottom:12px; }
    .score-pill {
      display:inline-flex; align-items:center; gap:5px;
      background:var(--teal-light); color:var(--teal-dark);
      font-size:12px; font-weight:600; padding:4px 12px; border-radius:20px;
    }

    /* EMPTY CARD */
    .empty-card {
      background:white; border-radius:16px; border:1.5px dashed var(--gray-200);
      padding:30px 20px; text-align:center;
    }
    .empty-card i { font-size:1.8rem; color:var(--gray-300); margin-bottom:10px; display:block; }
    .empty-card p { font-size:.8rem; color:var(--gray-300); }

    @media(max-width:768px) {
      .hero{padding:40px 20px 48px}
      .hero h1{font-size:1.8rem}
      .main{padding:24px 16px}
      .tabs-inner{padding:0 16px}
      .month-grid{grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px}
    }
  </style>
</head>
<body>

<div class="hero">
  <div class="hero-inner">
    <div class="hero-badge"><i class="fas fa-trophy"></i> Hall of Fame</div>
    <h1>Pegawai Terbaik <span>BPS Kediri</span></h1>
    <p>Rekap pegawai terbaik pilihan seluruh pegawai BPS Kabupaten Kediri setiap bulannya sepanjang tahun.</p>
    <div class="hero-actions">
      <a href="index.php" class="btn-hero btn-hero-primary"><i class="fas fa-sign-in-alt"></i> Login untuk Voting</a>
      <a href="index.php" class="btn-hero btn-hero-outline"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
  </div>
</div>

<div class="tabs-wrap">
  <div class="tabs-inner">
    <button class="tab active" onclick="filterYear(this, '<?php echo date('Y'); ?>')"><?php echo date('Y'); ?></button>
    <button class="tab" onclick="filterYear(this, '<?php echo date('Y')-1; ?>')"><?php echo date('Y')-1; ?></button>
  </div>
</div>

<div class="main">
  <div class="section-head">
    <h2>Rekap Pemenang Per Bulan</h2>
    <div class="divider"></div>
  </div>
  <div class="month-grid">
    <?php foreach ($months as $index => $month):
      $winner = getMonthWinner($conn, $month); ?>
      <div class="winner-card">
        <div class="card-month-bar">
          <span><?php echo $month; ?></span>
          <i class="fas fa-trophy trophy"></i>
        </div>
        <div class="card-body">
          <?php if ($winner): ?>
            <img src="<?php echo htmlspecialchars($winner['pic_url']); ?>" class="winner-pic" alt="Winner">
            <div class="winner-name"><?php echo htmlspecialchars($winner['username']); ?></div>
            <div class="winner-role"><?php echo htmlspecialchars($winner['jabatan']); ?></div>
            <span class="score-pill"><i class="fas fa-star"></i> <?php echo $winner['score']; ?> poin</span>
          <?php else: ?>
            <div class="empty-card">
              <i class="fas fa-hourglass-half"></i>
              <p>Belum ada pemenang</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php mysqli_close($conn); ?>
<script>
function filterYear(btn, year) {
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
}
</script>
</body>
</html>
