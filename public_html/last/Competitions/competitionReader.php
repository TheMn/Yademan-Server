<?php
/**
 * Reads and returns a user's competitions from the database.
 *
 * This script connects to the database and fetches all competitions associated
 * with a specific user, identified by their username. The username is provided
 * via a POST request.
 *
 * POST parameters:
 * - `USERNAME`: The username of the user whose competitions are to be retrieved.
 *
 * @return void
 */
$servername = "localhost";
$usernameDB = "id554796_leopard";
$passwordDB = "m.emami1391";
$dbname = "id554796_database1";
$tablename = "Competitions";

// Establish a database connection
$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_POST['USERNAME'])) {
    $username = $_POST['USERNAME'];

    // SQL to find competitions where the user is either player 1 or player 2
    $sql = "SELECT * FROM $tablename WHERE userName1='$username' OR userName2 = '$username'";
    $result = $conn->query($sql);

    if (!$result) {
        die($conn->error);
    }

    if ($result->num_rows > 0) {
        $competitions = array();
        while ($row = $result->fetch_assoc()) {
            $competitions[] = $row;
        }
        // Return the competitions as a JSON object
        echo json_encode(array("Competitions" => $competitions));
    }
} else {
    echo "Failed";
}
