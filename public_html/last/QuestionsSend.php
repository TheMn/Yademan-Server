<?php
/**
 * Retrieves questions for a user (student or adviser).
 *
 * This script connects to the database and fetches questions associated with a
 * given user. The type of user (student or adviser) determines how the query
 * is performed. If the user is a student, it also retrieves the adviser's
 * profile image.
 *
 * POST parameters:
 * - `UNAME`: The username of the user.
 * - `TYPE`: The type of user ('student' or 'adviser').
 * - `ADUNAME`: The username of the adviser (required if `TYPE` is 'student').
 *
 * @return void
 */
$conn = databaseConnect();

if (isset($_POST['UNAME']) && isset($_POST['TYPE'])) {
    $queryResult = sqlQuery($conn, $_POST['UNAME'], $_POST['TYPE']);
    $response = parseResult($queryResult);
} else {
    // Handle missing parameters
    if (!isset($_POST['UNAME'])) {
        $response['message'] = "uname";
    } else {
        $response['message'] = "type";
    }
    $response['message'] = $response['message'] . " Not Set";
    $response['success'] = false;
    $response['noQuestions'] = true;
}

// If the user is a student, get the adviser's image
if ($_POST['TYPE'] == "student") {
    $response['image'] = getAdviserImage($_POST['ADUNAME']);
}

// Return the response as a JSON object
echo json_encode($response);
$conn->close();

/**
 * Parses the result of a database query into a response array.
 *
 * @param mysqli_result $result The result object from the database query.
 * @return array The parsed response array.
 */
function parseResult($result)
{
    $response['questions'] = array();
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            array_push($response['questions'], $row);
        }
        $response['message'] = "Success";
        $response['success'] = true;
        $response['noQuestions'] = false;
    } else {
        $response['message'] = "No Questions";
        $response['success'] = true;
        $response['noQuestions'] = true;
    }
    return $response;
}

/**
 * Retrieves the base64-encoded image data for an adviser.
 *
 * @param string $username The username of the adviser.
 * @return string The base64-encoded image data, or "noFile" if not found.
 */
function getAdviserImage($username)
{
    $filePath = "../images/ADVISER_" . $username . ".jpg";
    if (file_exists($filePath)) {
        $imageData = file_get_contents($filePath);
        return base64_encode($imageData);
    }
    return "noFile";
}

/**
 * Executes a SQL query to retrieve questions for a specific user.
 *
 * @param mysqli $conn The database connection object.
 * @param string $username The username of the user.
 * @param string $type The type of the user ('student' or 'adviser').
 * @return mysqli_result The result of the query.
 */
function sqlQuery($conn, $username, $type)
{
    $sql = "SELECT * FROM questions WHERE $type = '$username'";
    $result = $conn->query($sql);
    return $result;
}

/**
 * Establishes a connection to the database.
 *
 * @return mysqli The database connection object.
 */
function databaseConnect()
{
    $servername = "localhost";
    $usernameDB = "id554796_leopard";
    $passwordDB = "m.emami1391";
    $dbname = "id554796_database1";
    $conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
    if ($conn->connect_error) {
        $response['message'] = $conn->connect_error;
        $response['success'] = false;
        $response['noQuestions'] = true;
        die(json_encode($response));
    }
    return $conn;
}
