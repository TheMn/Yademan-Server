<?php
/**
 * Retrieves all pending requests for a specific adviser.
 *
 * This script connects to the database and fetches all requests for a given
 * adviser from the `Requests` table. It returns a JSON object containing the
 * request texts, grouped by student, and a list of the students' names.
 *
 * POST parameters:
 * - `ADUNAME`: The username of the adviser.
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
    $response['message'] = $conn->connect_error;
    $response['success'] = false;
    die(json_encode($response));
}

try {
    if (isset($_POST['ADUNAME'])) {
        $adUserName = $_POST['ADUNAME'];
        $sql = "SELECT text, student FROM Requests WHERE advisor = '$adUserName'";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            // Group request texts by student
            while ($row = $result->fetch_assoc()) {
                if (!isset($response['text'][$row['student']])) {
                    $response['text'][$row['student']] = array();
                }
                array_push($response['text'][$row['student']], $row['text']);
            }

            // Create a list of student names
            $response['names'] = array_keys($response['text']);

            $response['message'] = "Success";
            $response['success'] = true;
        } else {
            $response['message'] = "No requests";
            $response['success'] = true;
        }
    } else {
        $response['message'] = "Not Set";
        $response['success'] = false;
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    $response['success'] = false;
} finally {
    // Return the response as a JSON object
    echo json_encode($response);
    $conn->close();
}