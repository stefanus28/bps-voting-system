<?php
// Database connection
$conn = mysqli_connect("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Function to get top 3 winners for the previous month
function getTop3Winners($conn) {
    $year = date("Y");
    $month = date("F", strtotime("first day of previous month"));
    $table_name = "voting_" . strtolower($month) . "_" . $year;

    // Check if table exists
    $check_table = mysqli_query($conn, "SHOW TABLES LIKE '$table_name'");
    if (!$check_table || mysqli_num_rows($check_table) == 0) {
        return [];
    }

    // Query to get top 3 winners based on win_status or highest scores
    $query = "
        SELECT pic_url, username, jabatan, score, win_status 
        FROM `$table_name`
        ORDER BY win_status DESC, score DESC
        LIMIT 3";

    $result = mysqli_query($conn, $query);
    $winners = [];
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $winners[] = $row;
        }
    }

    return $winners;
}

// Get top 3 winners for the previous month
$top3Winners = getTop3Winners($conn);
$monthName = date("F", strtotime("first day of previous month"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Top 3 Employees - Previous Month</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f7f9fc;
            color: #333;
        }
        .hero-section {
            background: linear-gradient(135deg, #0a2e51 0%, #3e8db7 100%);
            color: white;
            padding: 4rem 0;
            margin-bottom: 2rem;
        }
        .card {
            margin-bottom: 2rem;
            border-radius: 10px;
            transition: all 0.3s ease-in-out;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }
        .card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }
        .employee-img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            margin: 1.5rem auto;
        }
        .card-body {
            padding: 1.5rem;
        }
        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
        }
        .score {
            font-size: 1.2rem;
            font-weight: bold;
        }
        .achievement-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #ffd700;
            padding: 0.7rem;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .winner-text {
            font-size: 1.1rem;
            font-weight: bold;
            color: #28a745;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <div class="hero-section text-center">
        <div class="container">
            <h1 class="display-4 fw-bold">Top 3 Employees of <?php echo $monthName . " " . date("Y", strtotime("first day of previous month")); ?></h1>
            <p class="lead">Highlighting our top performers from last month</p>
        </div>
    </div>

    <!-- Cards Section -->
    <div class="container">
        <div class="row justify-content-center">
            <?php if (!empty($top3Winners)): ?>
                <?php foreach ($top3Winners as $index => $winner): ?>
                    <?php if ($winner['win_status'] == 1): ?>
                        <div class="col-md-6 col-lg-8 mb-4">
                            <div class="card text-center">
                                <div class="achievement-badge">
                                    <i class="fas fa-trophy"></i>
                                </div>
                                <img src="<?php echo htmlspecialchars($winner['pic_url']); ?>" 
                                     class="employee-img" 
                                     alt="Employee Image"
                                     onerror="this.src='/api/placeholder/150/150'">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($winner['username']); ?></h5>
                                    <p class="card-text text-muted"><?php echo htmlspecialchars($winner['jabatan']); ?></p>
                                    <div class="score">Score: <?php echo htmlspecialchars($winner['score']); ?></div>
                                    <div class="winner-text">Pemenang Pegawai Terbaik Bulan <?php echo $monthName; ?></div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="col-md-4 mb-4">
                            <div class="card text-center">
                                <img src="<?php echo htmlspecialchars($winner['pic_url']); ?>" 
                                     class="employee-img" 
                                     alt="Employee Image"
                                     onerror="this.src='/api/placeholder/150/150'">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($winner['username']); ?></h5>
                                    <p class="card-text text-muted"><?php echo htmlspecialchars($winner['jabatan']); ?></p>
                                    <div class="score">Score: <?php echo htmlspecialchars($winner['score']); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No data available for the previous month.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap and Font Awesome Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>

<?php
// Close the database connection
mysqli_close($conn);
?>
