<?php
/**
 * Submits a request from a student to an adviser.
 *
 * This script processes a POST request for a student to request an adviser.
 * It checks if the specified adviser exists and, if so, inserts the request
 * into the `Requests` table.
 *
 * POST parameters:
 * - `UAdvisor`: The username of the adviser being requested.
 * - `UUser`: The username of the student making the request.
 * - `ReqText`: The text of the request message.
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
    if (isset($_POST['UAdvisor']) && isset($_POST['ReqText']) && isset($_POST['UUser'])) {
        $usernamea = $_POST['UAdvisor'];
        $rtext = $_POST['ReqText'];
        $usernameu = $_POST['UUser'];

        // Check if the adviser exists before creating the request
        if (isUserExisted($usernamea, null, $conn, "advisor")) {
            $sql = "INSERT INTO Requests (advisor, text, student) VALUES ('$usernamea', '$rtext', '$usernameu')";
            if ($conn->query($sql)) {
                echo "Success";
            } else {
                echo "Failed";
            }
        } else {
            echo "AdvisorNotFound";
        }
    } else {
        echo "NOT SET";
    }
} catch (Exception $e) {
    echo "ERROR";
}
$conn->close();

/**
 * Checks if a user exists in the database by username or email.
 *
 * @param string|null $username The username to check.
 * @param string|null $email The email to check (not used in this implementation).
 * @param mysqli $conn The database connection object.
 * @param string $type The type of user ('student' or 'adviser').
 * @return bool True if the user exists, false otherwise.
 */
function isUserExisted($username = null, $email = null, $conn, $type)
{
    if ($type == "advisor") {
        $tableName = "Advisors";
    } else {
        $tableName = "androidlogin";
    }

    if ($username != null) {
        $stmt = $conn->prepare("SELECT username FROM $tableName WHERE username = ?");
        $stmt->bind_param("s", $username);
    } elseif ($email != null) {
        $stmt = $conn->prepare("SELECT username FROM $tableName WHERE email = ?");
        $stmt->bind_param("s", $email);
    } else {
        return false;
    }

    $stmt->execute();
    $stmt->store_result();
    $num_rows = $stmt->num_rows;
    $stmt->close();
    return $num_rows > 0;
}