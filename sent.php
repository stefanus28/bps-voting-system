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
$sql = "SELECT ID, username, pic_url, quote, jabatan FROM user WHERE status = 'active' AND ID != ?";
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
<div class="row candidate-list" id="candidateList">
        <?php 
        if ($user_status == 'active'): 
            if (isset($event_dates) && !is_null($event_dates) && is_array($event_dates) && 
                isset($event_dates['start_date']) && isset($event_dates['end_date'])): 
                
                if ($current_date >= $event_dates['start_date'] && $current_date <= $event_dates['end_date']): 
                    if (!empty($candidates)): 
                        foreach ($candidates as $candidate): ?>
                            <div class="col-md-6 candidate-card" data-name="<?php echo strtolower(htmlspecialchars($candidate['username'])); ?>">
                                <div class="card text-center mb-4">
                                    <img src="<?php echo htmlspecialchars($candidate['pic_url']); ?>" 
                                         class="candidate-pic" 
                                         alt="<?php echo htmlspecialchars($candidate['username']); ?>">
                                        <!-- Find this section in the candidate loop -->
                                        <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($candidate['username']); ?></h5>
                                    <p><?php echo htmlspecialchars($candidate['jabatan']); ?></p>
                                    <button class="btn btn-success" 
                                            onclick="redirectToSurvey('<?php echo htmlspecialchars($candidate['username']); ?>', 
                                            '<?php echo htmlspecialchars($candidate['quote']); ?>', 
                                            '<?php echo htmlspecialchars($candidate['pic_url']); ?>', 
                                            '<?php echo htmlspecialchars($candidate['jabatan']); ?>', 
                                            <?php echo $candidate['ID']; ?>)">
                                            Pilih Kandidat
                                    </button>
                                </div>
                                </div>
                            </div>
                        <?php endforeach; 
                    else: ?>
                        <div class="col-12 text-center">
                            <h2 style="color: red; margin-top: 50px;">
                                Tidak ada kandidat yang terdaftar untuk pemilihan saat ini.
                            </h2>
                        </div>
                    <?php endif; 
                else: ?>
                    <div class="col-12 text-center">
                        <h2 style="color: red; margin-top: 50px;">
                            Maaf, saat ini bukan periode pemilihan pegawai terbaik.
                            <?php if (isset($event_dates['start_date'])): ?>
                                Periode pemilihan: <?php echo date('d M Y', strtotime($event_dates['start_date'])); ?> 
                                sampai <?php echo date('d M Y', strtotime($event_dates['end_date'])); ?>
                            <?php endif; ?>
                        </h2>
                    </div>
                <?php endif; 
            else: ?>
                <div class="col-12 text-center">
                    <h2 style="color: red; margin-top: 50px;">
                        Maaf, tidak ada event pemilihan pegawai terbaik yang terjadwal.
                    </h2>
                </div>
            <?php endif; 
        else: ?>
            <div class="col-12 text-center">
                <h2 style="color: red; margin-top: 50px;">
                    Maaf, status voting Anda belum disetujui oleh Admin.
                </h2>
            </div>
        <?php endif; ?>
    </div>
</div>