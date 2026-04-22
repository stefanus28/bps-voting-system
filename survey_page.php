<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['login']) || $_SESSION['login'] != 1) {
    header("Location: index.php");
    exit();
}

// Get candidate information from URL parameters
$candidateName = isset($_GET['name']) ? $_GET['name'] : '';
$candidateQuote = isset($_GET['quote']) ? $_GET['quote'] : '';
$candidateImage = isset($_GET['image']) ? $_GET['image'] : '';
$candidateJabatan = isset($_GET['jabatan']) ? $_GET['jabatan'] : '';
$candidateId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch questions
$sql = "SELECT q.id, q.question_text, sq.text AS sub_question, hsq.text AS head_sub_question 
        FROM question q 
        LEFT JOIN sub_question sq ON q.id = sq.parent_id 
        LEFT JOIN head_sub_quest hsq ON q.id = hsq.parent_id AND q.id IN (4, 5)
        ORDER BY q.id, sq.id";

$result = $conn->query($sql);

$questions = [];
$current_question_id = null;
$current_question = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        if ($current_question_id !== $row['id']) {
            if ($current_question_id !== null) {
                $questions[] = $current_question;
            }
            $current_question_id = $row['id'];
            $current_question = [
                'id' => $row['id'],
                'text' => $row['question_text'],
                'sub_questions' => [],
                'head_sub_question' => $row['head_sub_question']
            ];
        }
        if (!empty($row['sub_question'])) {
            $current_question['sub_questions'][] = $row['sub_question'];
        }
    }
    if ($current_question_id !== null) {
        $questions[] = $current_question;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Penilaian Kandidat — BPS Kediri</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/polling.css">
  <style>
    .survey-wrap { max-width:860px; margin:0 auto; padding:36px 24px; }
    .breadcrumb-bar {
      display:flex; align-items:center; gap:8px; margin-bottom:28px;
      font-size:.85rem; color:var(--gray-500);
    }
    .breadcrumb-bar a { color:var(--teal); text-decoration:none; }
    .breadcrumb-bar a:hover { text-decoration:underline; }
    .breadcrumb-bar i { font-size:10px; color:var(--gray-300); }

    .candidate-hero {
      background:var(--navy); border-radius:20px; padding:28px 32px;
      display:flex; align-items:center; gap:24px; margin-bottom:24px;
      position:relative; overflow:hidden;
    }
    .candidate-hero::before {
      content:''; position:absolute; width:200px; height:200px; border-radius:50%;
      border:35px solid rgba(43,187,160,0.07); right:-60px; top:-60px;
    }
    .hero-pic {
      width:80px; height:80px; border-radius:50%; object-fit:cover;
      border:3px solid rgba(43,187,160,.4); flex-shrink:0; position:relative; z-index:1;
    }
    .hero-info { position:relative; z-index:1; }
    .hero-info .label { font-size:11px; font-weight:600; letter-spacing:.12em;
      color:var(--teal); text-transform:uppercase; margin-bottom:6px; }
    .hero-info h3 { font-size:1.3rem; font-weight:700; color:white; margin-bottom:4px; }
    .hero-info .jabatan { font-size:.85rem; color:rgba(255,255,255,.55); }
    .hero-info .quote-text {
      font-size:.825rem; color:rgba(255,255,255,.4); font-style:italic;
      margin-top:8px; line-height:1.5;
    }

    .progress-bar-wrap {
      background:white; border-radius:12px; border:1.5px solid var(--gray-200);
      padding:16px 20px; margin-bottom:20px;
      display:flex; align-items:center; gap:16px;
    }
    .progress-label { font-size:.8rem; color:var(--gray-500); white-space:nowrap; }
    .progress-track { flex:1; height:6px; background:var(--gray-100); border-radius:3px; overflow:hidden; }
    .progress-fill { height:100%; background:var(--teal); border-radius:3px; transition:width .4s ease; }
    .progress-pct { font-size:.8rem; font-weight:600; color:var(--teal); white-space:nowrap; }

    .survey-card {
      background:white; border-radius:16px; border:1.5px solid var(--gray-200);
      margin-bottom:16px; overflow:hidden; transition:border-color .2s;
    }
    .survey-card:focus-within { border-color:var(--teal); }
    .question-header {
      padding:18px 24px 14px;
      border-bottom:1px solid var(--gray-100);
      display:flex; align-items:flex-start; gap:12px;
    }
    .q-num {
      width:28px; height:28px; border-radius:8px; background:var(--navy);
      color:white; font-size:11px; font-weight:700;
      display:flex; align-items:center; justify-content:center; flex-shrink:0;
    }
    .q-text { font-size:.9rem; font-weight:600; color:var(--text); line-height:1.4; }
    .q-sub { font-size:.8rem; color:var(--gray-500); margin-top:4px; font-style:italic; }

    .criteria-list { padding:0; }
    .criteria-row {
      display:flex; align-items:center; padding:14px 24px;
      border-bottom:1px solid var(--gray-100); gap:16px;
    }
    .criteria-row:last-child { border-bottom:none; }
    .criteria-text { flex:1; font-size:.85rem; color:var(--gray-700); line-height:1.5; }
    .criteria-text strong { display:block; color:var(--text); margin-bottom:2px; font-weight:500; }

    .radio-group {
      display:flex; gap:8px; flex-shrink:0;
    }
    .radio-option {
      display:flex; flex-direction:column; align-items:center; gap:3px;
      min-width:42px;
    }
    .radio-option input[type="radio"] {
      width:18px; height:18px; accent-color:var(--teal); cursor:pointer;
    }
    .radio-option .r-label { font-size:10px; color:var(--gray-500); font-weight:500; }

    .legend-row {
      display:flex; justify-content:flex-end; gap:16px; padding:8px 24px 14px;
      border-bottom:1px solid var(--gray-100);
    }
    .legend-item { font-size:10px; color:var(--gray-500); display:flex; align-items:center; gap:4px; }

    .submit-section { margin-top:24px; }
    .btn-submit {
      width:100%; height:52px; background:var(--teal); color:white; border:none;
      border-radius:12px; font-family:'Outfit',sans-serif; font-size:1rem; font-weight:600;
      cursor:pointer; transition:all .2s; display:flex; align-items:center; justify-content:center; gap:10px;
    }
    .btn-submit:hover { background:var(--teal-dark); transform:translateY(-2px); box-shadow:0 8px 24px rgba(43,187,160,.3); }
    .submit-note { text-align:center; font-size:.8rem; color:var(--gray-500); margin-top:10px; }
    .btn-back {
      display:inline-flex; align-items:center; gap:8px; margin-bottom:8px;
      color:var(--gray-500); text-decoration:none; font-size:.875rem;
      padding:8px 0; transition:color .2s;
    }
    .btn-back:hover { color:var(--teal); }
  </style>
</head>
<body style="background:var(--gray-100); font-family:'Outfit',sans-serif;">

<div class="survey-wrap">
  <div class="breadcrumb-bar">
    <a href="polling_page.php"><i class="fas fa-home"></i> Voting</a>
    <i class="fas fa-chevron-right"></i>
    <span>Penilaian Kandidat</span>
    <i class="fas fa-chevron-right"></i>
    <span id="breadCandidateName"><?php echo htmlspecialchars($candidateName); ?></span>
  </div>

  <div class="candidate-hero">
    <img id="heroImg" src="<?php echo htmlspecialchars($candidateImage); ?>" class="hero-pic" alt="Foto kandidat">
    <div class="hero-info">
      <div class="label">Kandidat Pilihan Anda</div>
      <h3 id="heroName"><?php echo htmlspecialchars($candidateName); ?></h3>
      <div class="jabatan"><?php echo htmlspecialchars($candidateJabatan); ?></div>
      <?php if ($candidateQuote): ?>
        <div class="quote-text">"<?php echo htmlspecialchars($candidateQuote); ?>"</div>
      <?php endif; ?>
    </div>
  </div>

  <div class="progress-bar-wrap">
    <span class="progress-label">Progress pengisian</span>
    <div class="progress-track"><div class="progress-fill" id="progressFill" style="width:0%"></div></div>
    <span class="progress-pct" id="progressPct">0%</span>
  </div>

  <form id="surveyForm" action="submit_vote.php" method="POST">
    <input type="hidden" name="candidate_id" id="candidateId" value="<?php echo htmlspecialchars($candidateId); ?>">
    <input type="hidden" name="candidate_name" value="<?php echo htmlspecialchars($candidateName); ?>">

    <?php $qNum = 1; foreach ($questions as $question): ?>
    <div class="survey-card">
      <div class="question-header">
        <div class="q-num"><?php echo $qNum; ?></div>
        <div>
          <div class="q-text"><?php echo htmlspecialchars($question['text']); ?></div>
          <?php if (!empty($question['head_sub_question'])): ?>
            <div class="q-sub"><?php echo htmlspecialchars($question['head_sub_question']); ?></div>
          <?php endif; ?>
        </div>
      </div>
      <?php if (!empty($question['sub_questions'])): ?>
      <div class="legend-row">
        <span class="legend-item">1 = Sangat Kurang</span>
        <span class="legend-item">2 = Kurang</span>
        <span class="legend-item">3 = Cukup</span>
        <span class="legend-item">4 = Baik</span>
        <span class="legend-item">5 = Sangat Baik</span>
      </div>
      <div class="criteria-list">
        <?php foreach ($question['sub_questions'] as $subIndex => $subQuestion): ?>
        <div class="criteria-row">
          <div class="criteria-text"><?php echo htmlspecialchars($subQuestion); ?></div>
          <div class="radio-group">
            <?php for ($i = 1; $i <= 5; $i++): ?>
            <div class="radio-option">
              <input type="radio"
                     name="question_<?php echo $question['id']; ?>_sub_<?php echo $subIndex; ?>"
                     value="<?php echo $i; ?>"
                     required
                     onchange="updateProgress()">
              <span class="r-label"><?php echo $i; ?></span>
            </div>
            <?php endfor; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="criteria-list">
        <div class="criteria-row">
          <div class="criteria-text"><?php echo htmlspecialchars($question['text']); ?></div>
          <div class="radio-group">
            <?php for ($i = 1; $i <= 5; $i++): ?>
            <div class="radio-option">
              <input type="radio" name="question_<?php echo $question['id']; ?>" value="<?php echo $i; ?>" required onchange="updateProgress()">
              <span class="r-label"><?php echo $i; ?></span>
            </div>
            <?php endfor; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php $qNum++; endforeach; ?>

    <div class="submit-section">
      <button type="submit" class="btn-submit">
        <i class="fas fa-paper-plane"></i> Kirim Penilaian
      </button>
      <p class="submit-note">Pastikan semua pertanyaan telah diisi sebelum mengirim.</p>
    </div>
  </form>
</div>

<script>
function updateProgress() {
  const allGroups = new Set();
  const filledGroups = new Set();
  document.querySelectorAll('input[type="radio"]').forEach(r => {
    allGroups.add(r.name);
    if (r.checked) filledGroups.add(r.name);
  });
  const pct = allGroups.size ? Math.round((filledGroups.size / allGroups.size) * 100) : 0;
  document.getElementById('progressFill').style.width = pct + '%';
  document.getElementById('progressPct').textContent = pct + '%';
}

document.getElementById('surveyForm').addEventListener('submit', function(e) {
  e.preventDefault();
  if (confirm('Kirim penilaian untuk ' + document.getElementById('heroName').textContent + '?')) {
    this.submit();
  }
});
</script>
</body>
</html>
