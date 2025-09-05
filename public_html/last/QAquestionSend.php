<?php
/**
 * Sends a list of Q&A questions.
 *
 * This script connects to the database, retrieves the text and picture for all
 * questions from the `QAquestions` table, and returns them as a JSON-encoded
 * array.
 *
 * @return void
 */
$serverName = "localhost";
$dbUsername = "id554796_leopard";
$dbPassword = "m.emami1391";
$dbName = "id554796_database1";
$tableName = "QAquestions";

// Establish a database connection
$conn = new mysqli($serverName, $dbUsername, $dbPassword, $dbName);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

try {
    // SQL to select all question text and pictures
    $sql = "SELECT QuestionTxt, QuestionPic FROM $tableName";
    $result = $conn->query($sql);

    if (!$result) {
        die($conn->error);
    }

    if ($result->num_rows > 0) {
        $questions = array();
        while ($row = $result->fetch_assoc()) {
            $questions[] = $row;
        }
        // Return the questions as a JSON object
        echo json_encode(array($tableName => $questions));
    }
} catch (Exception $e) {
    echo "Error ", $e->getMessage();
}