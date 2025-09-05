<?php
/**
 * Submits a new question from an adviser to a student.
 *
 * This script processes a POST request to insert a new question into the
 * `questions` table. It records the adviser, student, topic, and question text.
 *
 * POST parameters:
 * - `AdvisorUser`: The username of the adviser submitting the question.
 * - `StudentUser`: The username of the student the question is for.
 * - `Topic`: The topic of the question.
 * - `QText`: The text of the question.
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
    if (isset($_POST['QText']) && isset($_POST['Topic']) && isset($_POST['AdvisorUser']) && isset($_POST['StudentUser'])) {
        $usernamea = $_POST['AdvisorUser'];
        $topic = $_POST['Topic'];
        $qtext = $_POST['QText'];
        $usernames = $_POST['StudentUser'];
        $adata = ''; // answerdate is initialized as empty
        $atext = ''; // answertext is initialized as empty

        // Insert the new question into the database
        $sql = "INSERT INTO questions (advisor, topic, questiontext, questiondate, student, answertext, answerdate)
                VALUES ('$usernamea', '$topic', '$qtext', current_date, '$usernames', '$atext', '$adata')";
        if ($conn->query($sql)) {
            echo "Success";
        } else {
            echo $conn->error;
        }
    } else {
        echo "NOT SET";
    }
} catch (Exception $e) {
    echo "ERROR";
}

$conn->close();
