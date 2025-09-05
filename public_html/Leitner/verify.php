<?php
/**
 * Handles email verification for new user accounts.
 *
 * This script is triggered when a user clicks the verification link sent to
 * their email. It validates the email and hash provided in the URL, and if
 * they match an unverified user in the database, it marks the user's account
 * as verified.
 *
 * GET parameters:
 * - `email`: The email address to be verified.
 * - `hash`: The verification hash associated with the email.
 *
 * @return void
 */
$conn = include "Connection.php";
$tableName = 'students';

try {
    $email = $_GET['email'];
    $hash = $_GET['hash'];

    // Check for a matching, unverified user
    $sql = "SELECT user_name FROM $tableName WHERE email = '$email' AND isVerified = '0' AND hash = '$hash'";
    $res = $conn->query($sql);

    if ($res && $res->num_rows > 0) {
        // Mark the user as verified
        $update = "UPDATE $tableName SET isVerified = '1' WHERE email ='$email'";
        if ($conn->query($update)) {
            // Display the verification success page
            $ch = curl_init('http://leopard.000webhostapp.com/Leitner/Html/verifyPage.html');
            curl_exec($ch);
            curl_close($ch);
        }
    }
} catch (Exception $e) {
    echo $e->getMessage();
}