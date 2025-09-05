<?php
/**
 * Updates a student's budget in the database.
 *
 * This script processes a POST request to update the budget for a specified
 * user. It performs a CSRF check, finds the user's ID based on the username,
 * and then updates the budget in the `students` table.
 *
 * Note: The filename `getBudget.php` is misleading, as this script sets or
 * updates the budget, rather than retrieving it.
 *
 * POST parameters:
 * - `username`: The username of the student whose budget is to be updated.
 * - `budget`: The new budget amount.
 *
 * @return void
 */
session_start();

$conn = include 'Connection.php';
$csrf = include 'noscrf.php';

try {
    $user = $_POST['username'];
    $csrf . NoCSRF::check($user, $_POST);
    $budget = $_POST['budget'];

    // Find the student's ID based on their username
    $sql = "SELECT id FROM students WHERE user_name ='$user'";
    $res = $conn->query($sql);

    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $id = $row['id'];

        // Update the student's budget
        $sql_update = "UPDATE students SET budget = '$budget' WHERE id ='$id'";
        if ($conn->query($sql_update)) {
            echo 'success';
        } else {
            echo 'false';
        }
    }
} catch (Exception $e) {
    echo $e->getMessage();
}