<?php
/**
 * Writes and updates competition data in the database.
 *
 * This script handles the lifecycle of a competition, including its creation,
 * acceptance, and completion. The action taken is determined by the `State`
 * parameter provided in the POST request.
 *
 * POST parameters:
 * - `uName1`: The username of the first user.
 * - `uName2`: The username of the second user.
 * - `State`: The state of the competition.
 *   - `-1`: Starts a new competition. Requires `Field`, `uScore1`, `score`, `idz`.
 *   - `0`: Marks a competition as accepted.
 *   - `1`: Finishes a competition. Requires `uScore2`, `Field`.
 * - `Field`: The field or category of the competition.
 * - `uScore1`: The score of the first user.
 * - `score`: The total score of the competition.
 * - `idz`: A string of question IDs.
 * - `uScore2`: The score of the second user.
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

if (isset($_POST['uName1']) && isset($_POST['uName2']) && isset($_POST['State'])) {
    $uName1 = $_POST['uName1'];
    $uName2 = $_POST['uName2'];
    $state = $_POST['State'];
    $field = $_POST['Field'];

    // State -1: Start a new competition
    if ($state == -1) {
        if (!isUserExisted($uName2, $conn)) {
            echo "Not Exists In Database";
        } elseif ($uName2 == $uName1) {
            echo "You Can't Compete With Yourself";
        } else {
            $uScore1 = $_POST['uScore1'];
            $score = $_POST['score'];
            $idQuestions = $_POST['idz'];
            $sql = "INSERT INTO $tablename (userName1, userName2, uScore1, score, state, field, idQuestions)
                    VALUES ('$uName1', '$uName2', $uScore1, '$score', $state, '$field', '$idQuestions')";
            if ($conn->query($sql)) {
                echo "Competition Started";
            } else {
                echo $conn->error;
            }
        }
    }
    // State 0: Accept a competition
    elseif ($state == 0) {
        $sql = "UPDATE $tablename SET state='$state' WHERE (userName1='$uName1' AND userName2='$uName2')";
        if ($conn->query($sql)) {
            echo "Competition Accepted";
        } else {
            echo $conn->error;
        }
    }
    // State 1: Finish a competition
    elseif ($state == 1) {
        if (!isset($_POST['uScore2'])) {
            echo "Not Set";
        } else {
            $uScore2 = $_POST['uScore2'];
            $sql = "UPDATE $tablename SET uScore2='$uScore2', state='$state'
                    WHERE (userName1='$uName1' AND userName2='$uName2' AND field='$field')";
            if ($conn->query($sql)) {
                echo "Competition Finished";
            } else {
                echo $conn->error;
            }
        }
    }
} else {
    echo "Not Set";
}
$conn->close();

/**
 * Checks if a user exists in the `androidlogin` table.
 *
 * @param string $userName The username to check.
 * @param mysqli $conn The database connection object.
 * @return bool True if the user exists, false otherwise.
 */
function isUserExisted($userName, $conn)
{
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    $sql = "SELECT * FROM androidlogin WHERE username='$userName'";
    $result = $conn->query($sql);
    return $result->num_rows > 0;
}
