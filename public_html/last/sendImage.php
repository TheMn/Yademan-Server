<?php
/**
 * Sends a user's profile image.
 *
 * This script retrieves a user's profile image from the server based on their
 * username and type. It returns the base64-encoded image data if the file
 * exists, or "noFile" otherwise.
 *
 * POST parameters:
 * - `USERNAME`: The username of the user.
 * - `TYPE`: The type of user ('STUDENT' or 'ADVISER').
 *
 * @return void
 */
if (isset($_POST['USERNAME']) && isset($_POST['TYPE'])) {
    // Construct the file path based on user type and username
    $filePath = "../images/" . $_POST['TYPE'] . "_" . $_POST['USERNAME'] . ".jpg";

    if (file_exists($filePath)) {
        // Read the image data and encode it in base64
        $imageData = file_get_contents($filePath);
        echo base64_encode($imageData);
    } else {
        // Return "noFile" if the image does not exist
        echo "noFile";
    }
}