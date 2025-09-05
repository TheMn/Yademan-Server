<?php
/**
 * Updates user profile information for students and advisers.
 *
 * This script processes a POST request to update the profile information of a
 * user. The action taken depends on the user `TYPE` provided.
 *
 * POST parameters:
 * - `TYPE`: The type of user ('student' or 'adviser').
 * - `USER`: The username of the user to be updated.
 * - `FAMILY`: The user's family name.
 * - `NAME`: The user's first name.
 * - `FIELD`: The user's field of study (required if `TYPE` is 'student').
 *
 * @return void
 */
$servername = "localhost";
$dbUsername = "id554796_leopard";
$dbPassword = "m.emami1391";
$dbName = "id554796_database1";

// Establish a database connection
$conn = new mysqli($servername, $dbUsername, $dbPassword, $dbName);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

try {
    if (isset($_POST['TYPE']) && isset($_POST['USER']) && isset($_POST['FAMILY']) && isset($_POST['NAME'])) {
        $type = $_POST['TYPE'];
        $username = $_POST['USER'];
        $familyName = $_POST['FAMILY'];
        $name = $_POST['NAME'];

        // Update adviser information
        if ($type == "adviser") {
            $sql = "UPDATE Advisors SET name='$name', familyName='$familyName' WHERE username='$username'";
            if ($conn->query($sql)) {
                echo "Success";
            } else {
                echo "query unsuccessful";
            }
        }
        // Update student information
        elseif ($type == "student") {
            if (isset($_POST['FIELD'])) {
                $field = $_POST['FIELD'];
                $sql = "UPDATE androidlogin SET Field='$field', familyName='$familyName', name='$name' WHERE username='$username'";
                if ($conn->query($sql)) {
                    echo "Success";
                } else {
                    echo "query unsuccessful";
                }
            } else {
                echo "field not sent";
            }
        } else {
            echo "type is not ok";
        }
    } else {
        echo "not set";
    }
} catch (Exception $e) {
    echo "Error ", $e->getMessage();
}
$conn->close();