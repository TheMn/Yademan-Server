<?php
/**
 * Processes the result of an adviser request (accept or reject).
 *
 * This script handles the outcome of a student's request to be advised by an
 * adviser. It deletes the request from the `Requests` table and, if the request
 * was accepted, assigns the adviser to the student.
 *
 * POST parameters:
 * - `REQTYPE`: The type of request result ('accept' or 'reject').
 * - `ADUNAME`: The username of the adviser.
 * - `STUNAME`: The username of the student.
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
    if (isset($_POST['REQTYPE']) && isset($_POST['ADUNAME']) && isset($_POST['STUNAME'])) {
        $reqtype = $_POST['REQTYPE'];
        $advisor = $_POST['ADUNAME'];
        $student = $_POST['STUNAME'];

        // Delete the request from the Requests table
        $sql_delete = "DELETE FROM Requests WHERE advisor = '$advisor' AND student = '$student'";
        if ($conn->query($sql_delete) === true) {
            // If the request was accepted, assign the adviser to the student
            if ($reqtype == "accept") {
                // Check if the student already has an adviser
                $sql_check = "SELECT advisor FROM androidlogin WHERE username = '$student'";
                $checkResult = $conn->query($sql_check);
                if ($checkResult->num_rows > 0) {
                    $row = $checkResult->fetch_assoc();
                    if ($row['advisor'] == "notSet") {
                        // Assign the new adviser
                        $sql_update = "UPDATE androidlogin SET advisor = '$advisor' WHERE username = '$student'";
                        if ($conn->query($sql_update) === true) {
                            $response['message'] = "advisor set successfully";
                            $response['success'] = true;
                        } else {
                            $response['message'] = $conn->error;
                            $response['success'] = false;
                        }
                    } else {
                        $response['message'] = "hasAdvisor";
                        $response['success'] = false;
                    }
                } else {
                    $response['message'] = "student not found";
                    $response['success'] = false;
                }
            }
            // If the request was rejected
            elseif ($reqtype == "reject") {
                $response['message'] = "rejected successfully";
                $response['success'] = true;
            }
        } else {
            $response['message'] = $conn->error;
            $response['success'] = false;
        }
    } else {
        $response['message'] = "post not set";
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
