<?php
/**
 * Updates a single student flashcard.
 *
 * This script processes a POST request to update the level and last answer time
 * of a specific student card. It adjusts the provided timestamp based on the
 * time difference between the client and the server before updating the record
 * in the `studentCards` table.
 *
 * POST parameters:
 * - `user`: The username of the student.
 * - `serverId`: The unique ID of the student card to be updated.
 * - `lastAns`: The timestamp of the last answer.
 * - `level`: The new level of the card.
 * - `localTime`: The local time of the client.
 *
 * @return void
 */
session_start();

$conn = include 'Connection.php';
$csrf = include "noscrf.php";
$tableName = 'studentCards';

try {
    $user = $_POST['user'];
    $csrf . NoCSRF::check($user, $_POST);
    $identification = $_POST["serverId"];
    $lastAnswer = date_create($_POST["lastAns"], timezone_open("Asia/Tehran"));
    $level = $_POST["level"];

    // Calculate the time difference between client and server
    $localTime = date_create($_POST['localTime'], timezone_open("Asia/Tehran"));
    date_default_timezone_set("Asia/Tehran");
    $serverTime = new DateTime(date('y-m-d H:i:s'), new DateTimeZone("Asia/Tehran"));
    $difference = $localTime->diff($serverTime);

    // Adjust the last answer timestamp and format it for the database
    $lastAnswer_adjusted = $lastAnswer->add($difference)->format("Y-m-d H:i:s");

    // Update the student card record
    $sql = "UPDATE $tableName SET levels = '$level', last_ans = '$lastAnswer_adjusted' WHERE id = '$identification'";
    if ($conn->query($sql)) {
        echo "success";
    } else {
        echo $conn->error;
    }
} catch (Exception $e) {
    echo $e->getMessage();
}