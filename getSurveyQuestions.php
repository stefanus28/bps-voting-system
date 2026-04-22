<?php
error_reporting(0);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Database connection
$conn = new mysqli("localhost", "root", "D#!cP@x6^6K09Jm$8577", "voting_bps");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch main questions
$questions_sql = "SELECT * FROM question";
$questions_result = $conn->query($questions_sql);

$questions = [];

if ($questions_result->num_rows > 0) {
    while ($row = $questions_result->fetch_assoc()) {
        $question = [
            'id' => $row['id'],
            'question_text' => $row['question_text'],
            'head_sub_questions' => []
        ];

        // Fetch head sub-questions for this question
        $head_sub_sql = "SELECT * FROM head_sub_quest WHERE parent_id = " . $row['id'];
        $head_sub_result = $conn->query($head_sub_sql);

        if ($head_sub_result->num_rows > 0) {
            while ($head_sub_row = $head_sub_result->fetch_assoc()) {
                $head_sub_question = [
                    'head_text' => $head_sub_row['head_text'],
                    'sub_questions' => []
                ];

                // Fetch sub-questions for this head sub-question
                $sub_question_sql = "SELECT * FROM sub_question WHERE parent_id = " . $head_sub_row['id'];
                $sub_question_result = $conn->query($sub_question_sql);

                if ($sub_question_result->num_rows > 0) {
                    while ($sub_question_row = $sub_question_result->fetch_assoc()) {
                        $sub_question = [
                            'sub_text' => $sub_question_row['sub_text']
                        ];
                        $head_sub_question['sub_questions'][] = $sub_question;
                    }
                }

                $question['head_sub_questions'][] = $head_sub_question;
            }
        }

        $questions[] = $question;
    }
}

// Return as JSON
echo json_encode(['questions' => $questions]);

$conn->close();
?>
