<?php
/**
 * Finds and returns a list of advisers based on a search query.
 *
 * This script connects to the database and searches the `Advisors` table for
 * advisers matching a given search term. The search is performed on the name,
 * family name, and username fields. The result is limited to 10 advisers.
 *
 * POST parameters:
 * - `SEARCH`: The search term to use for finding advisers.
 *
 * @return void
 */
$connection = connectToDb();
$result = sqlQuery($connection);
$response = parseResult($result);
echo json_encode($response);

/**
 * Establishes a connection to the database.
 *
 * @return mysqli The database connection object.
 */
function connectToDb()
{
    $servername = "localhost";
    $dbUsername = "id554796_leopard";
    $dbPassword = "m.emami1391";
    $dbName = "id554796_database1";
    $conn = new mysqli($servername, $dbUsername, $dbPassword, $dbName);
    if ($conn->connect_error) {
        $response['success'] = false;
        $response['message'] = "connect to database error";
        die(json_encode($response));
    }
    return $conn;
}

/**
 * Parses the result of a database query into a response array.
 *
 * @param mysqli_result $result The result object from the database query.
 * @return array The parsed response array containing a list of advisers.
 */
function parseResult($result)
{
    $response['success'] = true;
    $response['message'] = "success";
    $response['advisers'] = array();
    $num = 0;
    while ($row = $result->fetch_assoc()) {
        $adviser = rowToAdviser($row);
        array_push($response['advisers'], $adviser);
        $num++;
        if ($num > 10) {
            break;
        }
    }
    return $response;
}

/**
 * Converts a database row into an adviser associative array.
 *
 * @param array $row The associative array representing a row from the database.
 * @return array The formatted adviser data.
 */
function rowToAdviser($row)
{
    $adviser['name'] = $row['name'];
    $adviser['username'] = $row['username'];
    $adviser['email'] = $row['email'];
    $adviser['familyName'] = $row['familyName'];
    $adviser['id'] = $row['id'];
    return $adviser;
}

/**
 * Executes a SQL query to search for advisers.
 *
 * @param mysqli $connection The database connection object.
 * @return mysqli_result The result of the search query.
 */
function sqlQuery($connection)
{
    try {
        if (isset($_POST['SEARCH'])) {
            $search = $_POST['SEARCH'];
            $sql = "SELECT * FROM Advisors WHERE name LIKE '$search%' OR familyName LIKE '$search%' OR username LIKE '$search%' LIMIT 10";
            return $connection->query($sql);
        } else {
            $response['success'] = false;
            $response['message'] = "not set";
            die(json_encode($response));
        }
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = $e->getMessage();
        die(json_encode($response));
    }
}