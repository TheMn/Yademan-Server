<?php
/**
 * Reads and returns a list of all usernames.
 *
 * This script connects to the database, retrieves all records from the
 * `androidlogin` table, and returns a JSON-encoded array containing all the
 * usernames.
 *
 * @return void
 */
$servername = "localhost";
$usernameDB = "id554796_leopard";
$passwordDB = "m.emami1391";
$dbname = "id554796_database1";
$tablename = "androidlogin";

// Establish a database connection
$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
if ($conn->connect_error) {
    die("Failed");
}

// SQL to select all users
$sql = "SELECT username FROM $tablename";
$result = $conn->query($sql);

if ($result) {
    $usernames = array();
    while ($row = $result->fetch_assoc()) {
        $usernames[] = $row["username"];
    }
    // Return the usernames as a JSON array
    echo json_encode($usernames);
}
