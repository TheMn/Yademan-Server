<?php
/**
 * Handles the deletion of student cards from the database.
 *
 * This script processes a POST request to delete a specified set of student
 * cards. It performs a CSRF check and then iterates through a list of card IDs,
 * deleting each one from the `studentCards` table.
 *
 * POST parameters:
 * - `user`: The username of the student.
 * - `size`: The number of student cards to be deleted.
 * - `studentCards`: A JSON-encoded array of student card IDs to be deleted.
 *
 * @return void
 */
session_start();

$conn = include "Connection.php";
$csrf = include 'noscrf.php';

try {
    $user = $_POST['user'];
    $csrf . NoCSRF::check($user, $_POST);
    $size = $_POST['size'];
    $card_ids = json_decode($_POST['studentCards'], true);

    // Loop through the provided card IDs and delete each one
    for ($i = 0; $i < $size; $i++) {
        $id = $card_ids[$i];
        $sql = "DELETE FROM studentCards WHERE id ='$id'";

        if ($conn->query($sql)) {
            // On successful deletion, echo "success"
            echo "success";
        } else {
            // Echo the error message if the deletion fails
            echo $conn->error;
        }
    }
} catch (Exception $e) {
    echo $e->getMessage();
}



