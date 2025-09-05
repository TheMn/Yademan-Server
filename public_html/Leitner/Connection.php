<?php
/**
 * Establishes a connection to the database and returns the connection object.
 *
 * This script uses predefined credentials to create a new MySQLi database connection.
 * It is intended to be included in other PHP scripts that require database access.
 *
 * @return mysqli A mysqli object representing the connection to the database.
 */
$serverName = "localhost";
$dbUsername = "fekrafa1_yademan";
$dbPassword = "@leo95pard";
$dbName = "fekrafa1_yademan";
return new mysqli($serverName, $dbUsername, $dbPassword, $dbName);
