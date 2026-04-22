<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}


// Get the admin username from the session
$admin_username = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'Admin';

// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Query to get total number of users
$total_users_query = "SELECT COUNT(*) as total FROM user";
$total_users_result = $conn->query($total_users_query);
$total_users = $total_users_result->fetch_assoc()['total'];

// Query to get number of active users
$active_users_query = "SELECT COUNT(*) as active FROM user WHERE status = 'active'";
$active_users_result = $conn->query($active_users_query);
$active_users = $active_users_result->fetch_assoc()['active'];

// Query to get all users
$users_query = "SELECT ID, username, jabatan, score, status, vote_stat FROM user ORDER BY score DESC";
$users_result = $conn->query($users_query);
$voted_users_query = "SELECT COUNT(*) as voted FROM user WHERE vote_stat = 1";
$voted_users_result = $conn->query($voted_users_query);
$voted_users = $voted_users_result->fetch_assoc()['voted'];


// Query to get the current voting event dates
$event_query = "SELECT start_date, end_date FROM voting_events ORDER BY id DESC LIMIT 1";
$event_result = $conn->query($event_query);

if ($event_result->num_rows > 0) {
    $event = $event_result->fetch_assoc();
    $event_start_date = $event['start_date'];
    $event_end_date = $event['end_date'];
} else {
    $event_start_date = null;
    $event_end_date = null;
}

// Query to get the maximum score
$max_score_query = "SELECT MAX(score) as max_score FROM user";
$max_score_result = $conn->query($max_score_query);
$max_score = $max_score_result->fetch_assoc()['max_score'];
$conn->close();

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — BPS Kediri</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    :root {
      --navy:#0B1D3A; --navy-mid:#152847; --teal:#2bbba0; --teal-dark:#1f9880; --teal-light:#e8f8f5;
      --white:#fff; --gray-50:#f8fafc; --gray-100:#f1f5f9; --gray-200:#e2e8f0;
      --gray-300:#cbd5e1; --gray-500:#64748b; --gray-700:#334155; --text:#0f172a;
      --sidebar-w:240px;
    }
    body { font-family:'Outfit',sans-serif; background:var(--gray-100); color:var(--text); }

    /* SIDEBAR */
    .sidebar {
      position:fixed; left:0; top:0; width:var(--sidebar-w); height:100vh;
      background:var(--navy); display:flex; flex-direction:column;
      border-right:1px solid rgba(255,255,255,.05); z-index:100; overflow-y:auto;
    }
    .sidebar-top {
      padding:22px 18px 18px; border-bottom:1px solid rgba(255,255,255,.07);
      display:flex; align-items:center; gap:10px;
    }
    .sidebar-top .logo-box {
      width:34px; height:34px; background:var(--teal); border-radius:8px;
      display:flex; align-items:center; justify-content:center; font-size:15px; color:white;
    }
    .sidebar-top .brand-name { font-size:13px; font-weight:600; color:white; line-height:1.2; }
    .sidebar-top .brand-sub { font-size:10px; color:rgba(255,255,255,.4); }
    .admin-badge {
      margin:16px 14px 10px;
      background:rgba(43,187,160,.1); border:1px solid rgba(43,187,160,.2);
      border-radius:8px; padding:10px 14px;
    }
    .admin-badge .a-name { font-size:.85rem; font-weight:600; color:white; }
    .admin-badge .a-role { font-size:11px; color:var(--teal); margin-top:2px; }
    .sidebar-menu { padding:8px 10px; flex:1; }
    .menu-section { font-size:10px; font-weight:600; letter-spacing:.1em; color:rgba(255,255,255,.3);
      text-transform:uppercase; padding:10px 10px 6px; }
    .sidebar-menu a {
      display:flex; align-items:center; gap:10px; padding:9px 12px; border-radius:8px;
      color:rgba(255,255,255,.6); text-decoration:none; font-size:.85rem; font-weight:400;
      transition:all .15s; margin-bottom:1px;
    }
    .sidebar-menu a:hover { background:rgba(255,255,255,.07); color:white; }
    .sidebar-menu a.active { background:rgba(43,187,160,.15); color:var(--teal); }
    .sidebar-menu a i { width:16px; text-align:center; font-size:12px; }
    .sidebar-footer { padding:14px; border-top:1px solid rgba(255,255,255,.07); }
    .sidebar-footer a {
      display:flex; align-items:center; gap:8px; padding:9px 12px; border-radius:8px;
      color:rgba(255,255,255,.4); text-decoration:none; font-size:.825rem; transition:all .15s;
    }
    .sidebar-footer a:hover { color:#f87171; background:rgba(239,68,68,.08); }

    /* MAIN */
    .main { margin-left:var(--sidebar-w); padding:32px 36px; min-height:100vh; }
    .page-header { margin-bottom:28px; }
    .page-header h1 { font-size:1.4rem; font-weight:700; color:var(--text); }
    .page-header p { font-size:.875rem; color:var(--gray-500); margin-top:4px; }

    /* STAT CARDS */
    .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:16px; margin-bottom:28px; }
    .stat-card {
      background:var(--white); border-radius:14px; border:1.5px solid var(--gray-200);
      padding:20px; display:flex; align-items:flex-start; gap:14px; transition:all .2s;
    }
    .stat-card:hover { border-color:var(--teal); transform:translateY(-2px); }
    .stat-icon {
      width:42px; height:42px; border-radius:10px;
      display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;
    }
    .stat-icon.blue { background:#EFF6FF; color:#3B82F6; }
    .stat-icon.green { background:var(--teal-light); color:var(--teal); }
    .stat-icon.amber { background:#FFFBEB; color:#F59E0B; }
    .stat-icon.purple { background:#F5F3FF; color:#8B5CF6; }
    .stat-info .val { font-size:1.6rem; font-weight:700; color:var(--text); line-height:1; }
    .stat-info .lbl { font-size:.78rem; color:var(--gray-500); margin-top:4px; }

    /* TABLE */
    .table-card { background:var(--white); border-radius:16px; border:1.5px solid var(--gray-200); overflow:hidden; }
    .table-head { padding:18px 24px; border-bottom:1px solid var(--gray-100);
      display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
    .table-head h3 { font-size:1rem; font-weight:600; color:var(--text); }
    .search-input {
      height:36px; padding:0 12px 0 36px; border:1.5px solid var(--gray-200);
      border-radius:8px; font-family:'Outfit',sans-serif; font-size:.825rem; outline:none;
      color:var(--text); transition:border-color .2s; width:200px;
    }
    .search-input:focus { border-color:var(--teal); }
    .search-wrap-sm { position:relative; }
    .search-wrap-sm i { position:absolute; left:11px; top:50%; transform:translateY(-50%);
      color:var(--gray-300); font-size:12px; pointer-events:none; }
    table { width:100%; border-collapse:collapse; }
    thead th { background:var(--gray-50); font-size:11px; font-weight:600; letter-spacing:.05em;
      color:var(--gray-500); text-transform:uppercase; padding:12px 20px; text-align:left;
      border-bottom:1px solid var(--gray-100); white-space:nowrap; }
    tbody td { padding:14px 20px; font-size:.875rem; border-bottom:1px solid var(--gray-50); vertical-align:middle; }
    tbody tr:last-child td { border-bottom:none; }
    tbody tr:hover { background:var(--gray-50); }
    .score-bar-wrap { display:flex; align-items:center; gap:8px; }
    .score-bar { flex:1; height:6px; background:var(--gray-100); border-radius:3px; overflow:hidden; max-width:100px; }
    .score-fill { height:100%; background:var(--teal); border-radius:3px; }
    .score-num { font-size:.8rem; font-weight:600; color:var(--teal); white-space:nowrap; }
    .status-pill {
      display:inline-flex; align-items:center; gap:4px;
      font-size:11px; font-weight:600; padding:3px 10px; border-radius:20px;
    }
    .pill-active { background:var(--teal-light); color:var(--teal-dark); }
    .pill-inactive { background:#FEF2F2; color:#DC2626; }
    .pill-voted { background:#FFFBEB; color:#92400E; }
    .user-cell { display:flex; align-items:center; gap:10px; }
    .user-avatar { width:32px; height:32px; border-radius:50%; object-fit:cover;
      border:1.5px solid var(--gray-200); flex-shrink:0; }

    /* PERIOD CARD */
    .period-card { background:var(--white); border-radius:14px; border:1.5px solid var(--gray-200);
      padding:18px 22px; margin-bottom:24px; display:flex; align-items:center; justify-content:space-between;
      flex-wrap:wrap; gap:12px; }
    .period-info .label { font-size:11px; color:var(--gray-500); text-transform:uppercase; letter-spacing:.05em; }
    .period-info .value { font-size:.95rem; font-weight:600; color:var(--text); margin-top:3px; }
    .period-status { display:flex; align-items:center; gap:8px; }
    .dot-active { width:8px; height:8px; border-radius:50%; background:var(--teal); flex-shrink:0; animation:pulse 2s infinite; }
    @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }
    .period-actions { display:flex; gap:8px; flex-wrap:wrap; }
    .btn-sm {
      display:inline-flex; align-items:center; gap:6px; padding:8px 16px;
      border-radius:8px; font-family:'Outfit',sans-serif; font-size:.825rem; font-weight:500;
      cursor:pointer; transition:all .15s; text-decoration:none; border:none;
    }
    .btn-teal { background:var(--teal); color:white; }
    .btn-teal:hover { background:var(--teal-dark); }
    .btn-outline-sm { background:transparent; border:1.5px solid var(--gray-200); color:var(--gray-700); }
    .btn-outline-sm:hover { border-color:var(--teal); color:var(--teal); }

    @media(max-width:768px) {
      .main{margin-left:0;padding:20px 16px}
      .sidebar{display:none}
      .stats-grid{grid-template-columns:repeat(2,1fr)}
    }
  </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sidebar-top">
    <div class="logo-box"><i class="fas fa-chart-bar"></i></div>
    <div>
      <div class="brand-name">BPS Kediri</div>
      <div class="brand-sub">Admin Panel</div>
    </div>
  </div>
  <div class="admin-badge">
    <div class="a-name"><?php echo htmlspecialchars($admin_username); ?></div>
    <div class="a-role">Administrator</div>
  </div>
  <nav class="sidebar-menu">
    <div class="menu-section">Manajemen</div>
    <a href="admin_page.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="user_management.php"><i class="fas fa-users"></i> Manajemen User</a>
    <a href="user_request.php"><i class="fas fa-user-clock"></i> Permintaan Akun</a>
    <a href="add_voting.php"><i class="fas fa-calendar-plus"></i> Jadwal Voting</a>
    <a href="add_question.php"><i class="fas fa-question-circle"></i> Pertanyaan</a>
    <div class="menu-section">Laporan</div>
    <a href="pilih_pemenang.php"><i class="fas fa-trophy"></i> Pilih Pemenang</a>
    <a href="export_logs.php"><i class="fas fa-file-export"></i> Export Data</a>
    <a href="analyze.php"><i class="fas fa-chart-line"></i> Analisis</a>
  </nav>
  <div class="sidebar-footer">
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</div>

<!-- MAIN CONTENT -->
<div class="main">
  <div class="page-header">
    <h1>Dashboard</h1>
    <p>Selamat datang, <?php echo htmlspecialchars($admin_username); ?> — Pantau aktivitas voting secara real-time</p>
  </div>

  <!-- Period Card -->
  <div class="period-card">
    <div class="period-info">
      <div class="label">Periode Voting Aktif</div>
      <div class="value">
        <?php if ($event_start_date): ?>
          <?php echo date('d M Y', strtotime($event_start_date)); ?> —
          <?php echo date('d M Y', strtotime($event_end_date)); ?>
        <?php else: ?>
          Tidak ada jadwal voting aktif
        <?php endif; ?>
      </div>
    </div>
    <div class="period-status">
      <?php if ($event_start_date): ?>
        <div class="dot-active"></div>
        <span style="font-size:.85rem;color:var(--teal);font-weight:600">Aktif</span>
      <?php endif; ?>
    </div>
    <div class="period-actions">
      <a href="add_voting.php" class="btn-sm btn-teal"><i class="fas fa-plus"></i> Buat Periode</a>
      <a href="pilih_pemenang.php" class="btn-sm btn-outline-sm"><i class="fas fa-trophy"></i> Tetapkan Pemenang</a>
    </div>
  </div>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon blue"><i class="fas fa-users"></i></div>
      <div class="stat-info">
        <div class="val"><?php echo $total_users; ?></div>
        <div class="lbl">Total Pegawai</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
      <div class="stat-info">
        <div class="val"><?php echo $active_users; ?></div>
        <div class="lbl">Akun Aktif</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon amber"><i class="fas fa-vote-yea"></i></div>
      <div class="stat-info">
        <div class="val"><?php echo $voted_users; ?></div>
        <div class="lbl">Sudah Voting</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon purple"><i class="fas fa-star"></i></div>
      <div class="stat-info">
        <div class="val"><?php echo $max_score ?: 0; ?></div>
        <div class="lbl">Skor Tertinggi</div>
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="table-card">
    <div class="table-head">
      <h3>Ranking Pegawai</h3>
      <div class="search-wrap-sm">
        <i class="fas fa-search"></i>
        <input class="search-input" type="text" placeholder="Cari pegawai..." oninput="filterTable(this.value)">
      </div>
    </div>
    <div style="overflow-x:auto">
      <table id="usersTable">
        <thead>
          <tr>
            <th>#</th>
            <th>Pegawai</th>
            <th>Jabatan</th>
            <th>Skor</th>
            <th>Status Akun</th>
            <th>Status Vote</th>
          </tr>
        </thead>
        <tbody>
          <?php $rank = 1; while ($row = mysqli_fetch_assoc($users_result)): ?>
          <tr>
            <td style="color:var(--gray-500);font-size:.8rem;font-weight:600"><?php echo $rank++; ?></td>
            <td>
              <div class="user-cell">
                <div style="width:32px;height:32px;border-radius:50%;background:var(--navy);color:var(--teal);
                  display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:600;flex-shrink:0">
                  <?php echo strtoupper(substr($row['username'],0,2)); ?>
                </div>
                <span style="font-weight:500"><?php echo htmlspecialchars($row['username']); ?></span>
              </div>
            </td>
            <td style="font-size:.8rem;color:var(--gray-500)"><?php echo htmlspecialchars($row['jabatan']); ?></td>
            <td>
              <div class="score-bar-wrap">
                <div class="score-bar">
                  <div class="score-fill" style="width:<?php echo $max_score ? min(100,($row['score']/$max_score)*100) : 0; ?>%"></div>
                </div>
                <span class="score-num"><?php echo $row['score']; ?></span>
              </div>
            </td>
            <td>
              <span class="status-pill <?php echo $row['status'] == 'active' ? 'pill-active' : 'pill-inactive'; ?>">
                <?php echo $row['status'] == 'active' ? 'Aktif' : 'Nonaktif'; ?>
              </span>
            </td>
            <td>
              <span class="status-pill <?php echo $row['vote_stat'] ? 'pill-voted' : 'pill-inactive'; ?>">
                <?php echo $row['vote_stat'] ? 'Sudah' : 'Belum'; ?>
              </span>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function filterTable(q) {
  q = q.toLowerCase();
  document.querySelectorAll('#usersTable tbody tr').forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}
</script>
</body>
</html>
