<?php
/**
 * Updates a question with an adviser's answer.
 *
 * This script processes a POST request to add an adviser's answer to a specific
 * question in the `questions` table. It updates the `answertext` and sets the
 * `answerdate` to the current date.
 *
 * POST parameters:
 * - `AdvisorAnswer`: The text of the adviser's answer.
 * - `QuestionId`: The ID of the question to be updated.
 *
 * @return void
 */
$servername = "localhost";
$usernameDB = "id554796_leopard";
$passwordDB = "m.emami1391";
$dbname = "id554796_database1";

// Establish a database connection
$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

try {
    if (isset($_POST['AdvisorAnswer']) && isset($_POST['QuestionId'])) {
        $adanswer = $_POST['AdvisorAnswer'];
        $questionid = $_POST['QuestionId'];

        // Update the question with the adviser's answer and the current date
        $sql = "UPDATE questions SET answertext = '$adanswer', answerdate = current_date WHERE id = $questionid";
        if ($conn->query($sql)) {
            echo "Success";
        } else {
            echo "Failed";
        }
    } else {
        echo "NOT SET";
    }
} catch (Exception $e) {
    echo "ERROR";
}

$conn->close();