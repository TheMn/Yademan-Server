<?php
/**
 * Reads and returns the top 10 user rankings.
 *
 * This script connects to the database and retrieves the top 10 users from the
 * `androidlogin` table, ranked by their experience points (XP). The result
 * includes each user's XP, username, email, and their calculated rank.
 *
 * @return void
 */
$serverName = "localhost";
$dbUsername = "id554796_leopard";
$dbPassword = "m.emami1391";
$dbName = "id554796_database1";
$tableName = "androidlogin";

// Establish a database connection
$conn = new mysqli($serverName, $dbUsername, $dbPassword, $dbName);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

try {
    // SQL query to get the top 10 users and calculate their rank
    $sqlTopMembers = "SELECT XP, username, email, FIND_IN_SET( XP, (
                        SELECT GROUP_CONCAT( XP ORDER BY XP DESC )
                        FROM $tableName )
                      ) AS rank
                      FROM $tableName
                      ORDER BY XP DESC
                      LIMIT 10";

    $result = $conn->query($sqlTopMembers);
    if (!$result) {
        die($conn->error);
    }

    if ($result->num_rows > 0) {
        $response['rankings'] = array();
        while ($row = $result->fetch_assoc()) {
            array_push($response['rankings'], $row);
        }
        // Return the rankings as a JSON object
        echo json_encode($response);
    }
} catch (Exception $e) {
    echo "Error ", $e->getMessage();
}