<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}

// Database connection 
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle winner selection or cancellation
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['winner_id'])) {
        $winner_id = $_POST['winner_id'];
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Reset any existing winners first
            $reset_winners_sql = "UPDATE user SET win_status = 0";
            if (!$conn->query($reset_winners_sql)) {
                throw new Exception("Error resetting winners: " . $conn->error);
            }
            
            // Update win_status for the selected winner
            $update_winner_sql = "UPDATE user SET win_status = 1 WHERE ID = ?";
            $update_stmt = $conn->prepare($update_winner_sql);
            $update_stmt->bind_param("i", $winner_id);
            
            if (!$update_stmt->execute()) {
                throw new Exception("Error selecting winner: " . $update_stmt->error);
            }
            
            $conn->commit();
            $_SESSION['success_message'] = "Winner has been selected successfully!";
            header("Location: pilih_pemenang.php");
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = $e->getMessage();
        } finally {
            $update_stmt->close();
        }
    } elseif (isset($_POST['cancel_winner'])) {
        // Handle winner cancellation
        $conn->begin_transaction();
        
        try {
            // Reset win_status to 0 for all users
            $reset_winners_sql = "UPDATE user SET win_status = 0";
            if (!$conn->query($reset_winners_sql)) {
                throw new Exception("Error canceling winner: " . $conn->error);
            }
            
            $conn->commit();
            $_SESSION['success_message'] = "Winner has been canceled successfully!";
            header("Location: pilih_pemenang.php");
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = $e->getMessage();
        }
    }
}

// Get all candidates
$candidates_sql = "SELECT ID, pic_url, username, jabatan, score, win_status FROM user WHERE status = 'active' ORDER BY score DESC";
$candidates_result = $conn->query($candidates_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Pemenang</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/add_voting.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        .candidate-card {
            transition: transform 0.2s;
        }
        .candidate-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .candidate-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            margin: 0 auto;
        }
        .winner-modal .modal-content {
            border: none;
            border-radius: 15px;
        }
        .winner-modal .modal-header {
            background: #28a745;
            color: white;
            border-radius: 15px 15px 0 0;
        }
        .winner-modal .modal-body {
            padding: 2rem;
        }
        .winner-badge {
            font-size: 48px;
            margin-bottom: 1rem;
        }
        .winner-details {
            margin-top: 1rem;
        }
        .btn-winner {
            background-color: #28a745;
            color: white;
            cursor: default;
        }
        .btn-winner:hover {
            color: white;
        }
        * {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Roboto', sans-serif;
    background-color: #f8f9fa;
    color: #333;
    line-height: 1.6;
    padding: 20px;
}

.container {
    max-width: 1200px;
    margin: auto;
    padding: 20px;
}

h2 {
    font-weight: 700;
    font-size: 1.75rem;
    margin-bottom: 1.5rem;
}

.alert {
    font-size: 0.95rem;
    padding: 10px 15px;
    margin-bottom: 20px;
}

.row {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    justify-content: center;
}

.col-md-4 {
    flex: 0 0 100%;
    max-width: 100%;
    margin-bottom: 1.5rem;
}

@media (min-width: 768px) {
    .col-md-4 {
        flex: 0 0 48%;
        max-width: 48%;
    }
}

@media (min-width: 992px) {
    .col-md-4 {
        flex: 0 0 31%;
        max-width: 31%;
    }
}

.card {
    border: none;
    border-radius: 10px;
    background-color: #fff;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
}

.card-body {
    padding: 20px;
}

.candidate-image {
    width: 120px;
    height: 120px;
    object-fit: cover;
    border-radius: 50%;
    margin: 0 auto;
    border: 3px solid #ddd;
}

.btn {
    border-radius: 25px;
    font-weight: 600;
    padding: 8px 20px;
    transition: all 0.2s ease;
}

.btn-winner {
    background-color: #28a745;
    border: none;
}

.btn-danger {
    border: none;
}

.btn-primary {
    background-color: #007bff;
    border: none;
}

.btn:hover {
    opacity: 0.9;
}

.text-center {
    text-align: center;
}

.modal-content {
    border-radius: 10px;
}

.modal-header {
    border-bottom: none;
}

.winner-modal .modal-body {
    padding: 30px;
}

.winner-badge {
    font-size: 40px;
    color: #ffc107;
    margin-bottom: 20px;
}

.winner-details p {
    font-size: 1.1rem;
    margin: 5px 0;
}

.btn-secondary {
    background-color: #6c757d;
    border: none;
}
.btn-custom {
    background-color: #ff5722; /* A vibrant orange color */
    color: #fff;
    font-weight: 600;
    border: none;
    border-radius: 25px;
    padding: 10px 20px;
    text-transform: uppercase;
    transition: background-color 0.3s ease, transform 0.2s ease;
}

.btn-custom:hover {
    background-color: #e64a19; /* Darker orange on hover */
    transform: translateY(-3px);
}

    </style>
</head>
<body>
<div class="container mt-5">
        <div class="text-center mb-4">
            <a href="add_voting.php" class="btn btn-custom">Kembali</a>
        </div>
    <div class="container mt-5">
        <h2 class="text-center mb-4">Pilih Pemenang Voting</h2>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php while($candidate = $candidates_result->fetch_assoc()): ?>
                <div class="col-md-4 mb-4">
                    <div class="card candidate-card">
                        <div class="card-body text-center">
                            <?php if ($candidate['pic_url']): ?>
                                <img src="<?= htmlspecialchars($candidate['pic_url']) ?>" 
                                     alt="<?= htmlspecialchars($candidate['username']) ?>" 
                                     class="candidate-image mb-3">
                            <?php endif; ?>
                            
                            <h5 class="card-title"><?= htmlspecialchars($candidate['username']) ?></h5>
                            <p class="card-text"><?= htmlspecialchars($candidate['jabatan']) ?></p>
                            <p class="card-text"><strong>Score: </strong><?= htmlspecialchars($candidate['score']) ?></p>
                            
                            <?php if ($candidate['win_status'] == 1): ?>
                                <!-- Show current winner status and cancel button -->
                                <button type="button" class="btn btn-winner mb-2" disabled>
                                    Sudah Terpilih Menjadi Pemenang
                                </button>
                                <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post">
                                    <input type="hidden" name="cancel_winner" value="1">
                                    <button type="submit" class="btn btn-danger cancel-winner" 
                                            onclick="return confirm('Apakah Anda yakin ingin membatalkan pemenang ini?')">
                                        Batalkan Pemenang
                                    </button>
                                </form>
                            <?php else: ?>
                                <!-- Show selection button for non-winners -->
                                <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post" class="winner-form">
                                    <input type="hidden" name="winner_id" value="<?= $candidate['ID'] ?>">
                                    <button type="button" class="btn btn-primary select-winner" 
                                            data-toggle="modal" 
                                            data-target="#confirmWinnerModal"
                                            data-winner-id="<?= $candidate['ID'] ?>"
                                            data-winner-name="<?= htmlspecialchars($candidate['username']) ?>"
                                            data-winner-position="<?= htmlspecialchars($candidate['jabatan']) ?>"
                                            data-winner-score="<?= htmlspecialchars($candidate['score']) ?>">
                                        Pilih Sebagai Pemenang
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        
       
        <!-- Winner Confirmation Modal -->
        <div class="modal fade winner-modal" id="confirmWinnerModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Konfirmasi Pemilihan Pemenang</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <div class="winner-badge">🏆</div>
                        <h4>Anda akan memilih:</h4>
                        <div class="winner-details">
                            <p class="winner-name font-weight-bold"></p>
                            <p class="winner-position"></p>
                            <p class="winner-score"></p>
                        </div>
                        <p class="mt-3">Apakah Anda yakin ingin memilih kandidat ini sebagai pemenang?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <form id="confirmWinnerForm" method="post">
                            <input type="hidden" name="winner_id" id="confirmedWinnerId">
                            <button type="submit" class="btn btn-success confirm-winner">Ya, Pilih Sebagai Pemenang</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Store selected candidate information
            let selectedCandidate = {
                name: '',
                score: ''
            };

            $('.select-winner').click(function() {
                var winnerId = $(this).data('winner-id');
                var winnerName = $(this).data('winner-name');
                var winnerPosition = $(this).data('winner-position');
                var winnerScore = $(this).data('winner-score');

                // Store the selected candidate info
                selectedCandidate.name = winnerName;
                selectedCandidate.score = winnerScore;

                $('#confirmedWinnerId').val(winnerId);
                $('.winner-name').text(winnerName);
                $('.winner-position').text(winnerPosition);
                $('.winner-score').text('Skor: ' + winnerScore);

                // Show initial alert when selecting a candidate
                alert(`Anda telah memilih kandidat:\nNama: ${winnerName}\nSkor: ${winnerScore}`);
            });

            // Add confirmation alert when submitting the form
            $('.confirm-winner').click(function(e) {
                e.preventDefault();
                alert(`Anda telah mengkonfirmasi pemilihan:\nNama: ${selectedCandidate.name}\nSkor: ${selectedCandidate.score}`);
                $('#confirmWinnerForm').submit();
            });
        });
    </script>
</body>
</html>