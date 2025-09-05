<?php
/**
 * Retrieves quiz questions from the database.
 *
 * This script connects to the database and fetches quiz questions based on the
 * input provided in a POST request. It can either retrieve a specific set of
 * questions by their IDs or a random set of questions.
 *
 * POST parameters:
 * - `hasInput`: Determines the mode of operation.
 *   - `1`: Fetches specific questions. Requires `id0` through `id4`.
 *   - `2`: Fetches 5 random questions.
 * - `id0` - `id4`: The IDs of the questions to fetch when `hasInput` is `1`.
 *
 * @return void
 */
$servername = "localhost";
$usernameDB = "id554796_leopard";
$passwordDB = "m.emami1391";
$dbname = "id554796_database1";
$tablename = "QuizQuestions";

// Establish a database connection
$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_POST['hasInput'])) {
    $input = $_POST["hasInput"];

    // Fetch specific questions by ID
    if ($input == 1) {
        $sql = "SELECT * FROM $tablename WHERE id = " . $_POST["id0"];
        for ($i = 1; $i < 5; $i++) {
            $sql .= " OR id =" . $_POST["id" . $i];
        }
        $question["status"] = "OLD";
    }
    // Fetch 5 random questions
    elseif ($input == 2) {
        $question["status"] = "NEW";
        $sql = "SELECT * FROM $tablename ORDER BY RAND() LIMIT 5";
    }

    // Execute the query and process the results
    if (($result = $conn->query($sql)) && $result->num_rows > 0) {
        $result_data = $result->fetch_all();
        $array = array();
        foreach ($result_data as $r) {
            $question_data = array(
                "id" => $r[0],
                "text" => $r[1],
                "opp1" => $r[2],
                "opp2" => $r[3],
                "opp3" => $r[4],
                "opp4" => $r[5],
                "answer" => $r[6]
            );
            array_push($array, $question_data);
        }
        // Return the questions as a JSON array
        echo json_encode($array, JSON_PRETTY_PRINT);
    } else {
        echo "Result 0";
    }
} else {
    echo "Failed";
}