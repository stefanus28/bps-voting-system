<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    header("Location: index.php");
    exit();
}

// Get the username, pic_url, and user ID from the session
$username = isset($_SESSION['user']) ? $_SESSION['user'] : 'Guest';
$user_pic = isset($_SESSION['user_pic']) ? $_SESSION['user_pic'] : 'download.jpeg';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch user status and vote information
$stmt = $conn->prepare("SELECT status, jabatan, vote_stat, vote_left FROM user WHERE ID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$user_status = $user_data['status'];
$user_jabatan = $user_data['jabatan'];
$user_vote_stat = $user_data['vote_stat'];
$user_vote_left = $user_data['vote_left'];
$_SESSION['user_vote_left'] = $user_vote_left; // Store in session for easy access
$stmt->close();

// Fetch active users excluding the logged-in user
$sql = "SELECT ID, username, pic_url, quote, jabatan FROM user WHERE status = 'active' AND ID != ? AND visibility = 'visible'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$candidates = $result->fetch_all(MYSQLI_ASSOC);

$questions = [];

$sql = "SELECT q.id, q.question_text, sq.text AS sub_question, hsq.text AS head_sub_question 
        FROM question q 
        LEFT JOIN sub_question sq ON q.id = sq.parent_id 
        LEFT JOIN head_sub_quest hsq ON q.id = hsq.parent_id AND q.id IN (4, 5)
        ORDER BY q.id, sq.id";

// Execute the query
$result = $conn->query($sql);

$current_question_id = null;
$current_question = [];

// Fetch voting event dates
$sql_event = "SELECT start_date, end_date FROM voting_events ORDER BY id DESC LIMIT 1";
$result_event = $conn->query($sql_event);

// Check if the query returned any result
if ($result_event && $result_event->num_rows > 0) {
    $event_dates = $result_event->fetch_assoc();
    $end_date = $event_dates['end_date'];
} else {
    $event_dates = null; // No event available
}

$vote_stat = (int) $user_vote_stat; // Assuming this is fetched from DB
        
$vote_status = $vote_stat === 1 ? 'Sudah' : 'Belum';
$vote_color = $vote_stat === 1 ? 'yellow' : 'red'; 

// Get current date
$current_date = date('Y-m-d');

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        if ($current_question_id !== $row['id']) {
            if ($current_question_id !== null) {
                $questions[] = $current_question; // Add the last question and its sub-questions
            }
            $current_question_id = $row['id'];
            $current_question = [
                'id' => $row['id'],
                'text' => $row['question_text'],
                'sub_questions' => [],
                'head_sub_question' => $row['head_sub_question'] // Only one head_sub_question per question
            ];
        }

        // Add sub-questions if they exist
        if (!empty($row['sub_question'])) {
            $current_question['sub_questions'][] = $row['sub_question'];
        }
    }

    // Add the last question to the array
    if ($current_question_id !== null) {
        $questions[] = $current_question;
    }
}
$stmt->close();
$conn->close()
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Voting — BPS Kediri</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="css/polling.css">
</head>
<body>

  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-brand">
      <div class="sidebar-brand-icon"><i class="fas fa-chart-bar"></i></div>
      <div class="sidebar-brand-text">
        <span>BPS Kediri</span>
        <span>Sistem Voting</span>
      </div>
    </div>

    <div class="user-info">
      <img src="<?php echo htmlspecialchars($user_pic); ?>" alt="Foto profil">
      <h5><?php echo htmlspecialchars($username); ?></h5>
      <p><?php echo htmlspecialchars($user_jabatan); ?></p>
    </div>

    <nav class="sidebar-nav">
      <a href="user_gantipass.php"><i class="fas fa-key"></i> Ganti Password</a>
      <a href="ganti_foto.php"><i class="fas fa-camera"></i> Ganti Foto</a>
      <a href="tambah_kata.php"><i class="fas fa-quote-right"></i> Kata Mutiara</a>
      <a href="https://api.whatsapp.com/send?phone=6281280007894"><i class="fab fa-whatsapp"></i> Hubungi Admin</a>
      <hr>
      <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>

    <div class="sidebar-status">
      <div class="status-item">
        <span class="lbl">Status akun</span>
        <span class="status-badge <?php echo $user_status == 'active' ? 'badge-active' : 'badge-inactive'; ?>">
          <?php echo strtoupper($user_status); ?>
        </span>
      </div>
      <div class="status-item">
        <span class="lbl">Sudah memilih</span>
        <span class="status-badge <?php echo $user_vote_stat ? 'badge-voted' : 'badge-unvoted'; ?>">
          <?php echo $user_vote_stat ? 'YA' : 'BELUM'; ?>
        </span>
      </div>
      <div class="status-item">
        <span class="lbl">Sisa pilihan</span>
        <span class="status-badge <?php echo $user_data['vote_left'] > 0 ? 'badge-active' : 'badge-inactive'; ?>">
          <?php echo $user_data['vote_left']; ?> / 3
        </span>
      </div>
      <?php if (!empty($event_dates)): ?>
      <div class="status-item" style="margin-top:8px;font-size:10px;color:rgba(255,255,255,.35);display:block">
        Periode: <?php echo date('d/m/Y', strtotime($event_dates['start_date'])); ?> –
        <?php echo date('d/m/Y', strtotime($event_dates['end_date'])); ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Main Content -->
  <div class="content">
    <div class="content-header">
      <div>
        <h3>Pilih Kandidat</h3>
        <div class="subtitle">Berikan suara Anda untuk pegawai terbaik bulan ini</div>
      </div>
    </div>

    <div class="search-wrap">
      <i class="fas fa-search"></i>
      <input type="text" id="searchInput" placeholder="Cari nama kandidat..." onkeyup="searchCandidates()">
    </div>

    <div class="candidate-list" id="candidateList">
      <?php
      if ($user_status == 'active'):
        if (isset($event_dates) && !is_null($event_dates) && is_array($event_dates) &&
            isset($event_dates['start_date']) && isset($event_dates['end_date'])):
          if ($current_date >= $event_dates['start_date'] && $current_date <= $event_dates['end_date']):
            if (!empty($candidates)):
              foreach ($candidates as $candidate): ?>
                <div class="candidate-card" data-name="<?php echo strtolower(htmlspecialchars($candidate['username'])); ?>">
                  <img src="<?php echo htmlspecialchars($candidate['pic_url']); ?>"
                       class="candidate-pic"
                       alt="<?php echo htmlspecialchars($candidate['username']); ?>">
                  <div class="card-title"><?php echo htmlspecialchars($candidate['username']); ?></div>
                  <div class="card-jabatan"><?php echo htmlspecialchars($candidate['jabatan']); ?></div>
                  <button class="btn-vote btn-success"
                          onclick="redirectToSurvey('<?php echo htmlspecialchars($candidate['username']); ?>',
                          '<?php echo htmlspecialchars($candidate['quote']); ?>',
                          '<?php echo htmlspecialchars($candidate['pic_url']); ?>',
                          '<?php echo htmlspecialchars($candidate['jabatan']); ?>',
                          <?php echo $candidate['ID']; ?>)">
                    <i class="fas fa-check-circle"></i> Pilih Kandidat
                  </button>
                </div>
              <?php endforeach;
            else: ?>
              <div class="empty-state">
                <i class="fas fa-users-slash"></i>
                <h4>Belum Ada Kandidat</h4>
                <p>Tidak ada kandidat terdaftar untuk pemilihan saat ini.</p>
              </div>
            <?php endif;
          else: ?>
            <div class="empty-state">
              <i class="fas fa-calendar-times"></i>
              <h4>Bukan Periode Voting</h4>
              <p>Saat ini bukan periode pemilihan pegawai terbaik.
                <?php if (isset($event_dates['start_date'])): ?>
                  Periode: <?php echo date('d M Y', strtotime($event_dates['start_date'])); ?>
                  – <?php echo date('d M Y', strtotime($event_dates['end_date'])); ?>
                <?php endif; ?></p>
            </div>
          <?php endif;
        else: ?>
          <div class="empty-state">
            <i class="fas fa-hourglass-half"></i>
            <h4>Tidak Ada Jadwal Voting</h4>
            <p>Belum ada event pemilihan pegawai terbaik yang terjadwal.</p>
          </div>
        <?php endif;
      else: ?>
        <div class="empty-state">
          <i class="fas fa-user-clock"></i>
          <h4>Akun Belum Diaktifkan</h4>
          <p>Status voting Anda belum disetujui oleh Admin. Harap tunggu konfirmasi.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
  function searchCandidates() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.candidate-card').forEach(card => {
      card.style.display = card.getAttribute('data-name').includes(q) ? '' : 'none';
    });
  }

  async function checkVotedStatus(candidateId) {
    try {
      const res = await fetch('check_voted_status.php?candidate_id=' + candidateId);
      if (!res.ok) throw new Error();
      const data = await res.json();
      return data.voted;
    } catch { return false; }
  }

  function redirectToSurvey(name, quote, image, jabatan, id) {
    checkVotedStatus(id).then(voted => {
      if (voted) { alert('Anda sudah memilih kandidat ini.'); return; }
      const p = new URLSearchParams({name, quote, image, jabatan, id});
      window.location.href = 'survey_page.php?' + p.toString();
    });
  }

  async function cancelVote(candidateId, cancelBtn) {
    if (!confirm('Batalkan pilihan ini?')) return;
    try {
      const fd = new FormData();
      fd.append('candidate_id', candidateId);
      const res = await fetch('cancel_vote.php', {method:'POST', body:fd});
      const data = await res.json();
      if (data.success) { window.location.reload(); }
      else alert('Gagal membatalkan: ' + (data.message || 'Error'));
    } catch { alert('Terjadi kesalahan.'); }
  }

  function updateButtonStates(button, voted) {
    if (voted) {
      button.disabled = true;
      button.innerHTML = '<i class="fas fa-check"></i> Sudah Dipilih';
      button.classList.remove('btn-success');
      button.classList.add('btn-secondary');
      if (!button.nextElementSibling?.classList.contains('btn-danger')) {
        const cancelBtn = document.createElement('button');
        cancelBtn.className = 'btn-danger';
        cancelBtn.innerHTML = '<i class="fas fa-times"></i> Batalkan';
        const id = button.getAttribute('onclick').match(/\d+/)[0];
        cancelBtn.onclick = e => { e.preventDefault(); cancelVote(id, cancelBtn); };
        button.parentNode.insertBefore(cancelBtn, button.nextSibling);
      }
    } else {
      button.disabled = false;
      button.innerHTML = '<i class="fas fa-check-circle"></i> Pilih Kandidat';
      button.classList.add('btn-success');
      button.classList.remove('btn-secondary');
      const cancel = button.nextElementSibling;
      if (cancel?.classList.contains('btn-danger')) cancel.remove();
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.btn-success').forEach(async btn => {
      const id = btn.getAttribute('onclick')?.match(/\d+/)?.[0];
      if (!id) return;
      const voted = await checkVotedStatus(id);
      updateButtonStates(btn, voted);
    });
  });
  </script>
</body>
</html>
