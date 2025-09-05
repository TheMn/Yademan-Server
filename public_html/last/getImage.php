<?php
/**
 * Saves a user's profile image to the server.
 *
 * This script is misnamed; it does not get an image, but rather saves one. It
 * processes a POST request containing a base64-encoded image, decodes it, and
 * saves it as a JPEG file in the `../images/` directory.
 *
 * POST parameters:
 * - `IMAGE`: The base64-encoded image data.
 * - `TYPE`: The type of user ('STUDENT' or 'ADVISER').
 * - `USERNAME`: The username of the user.
 *
 * @return void
 */
$connection = databaseConnect();
saveImage();

$response['message'] = "Image saved successfully.";
$response['success'] = true;
echo json_encode($response);

/**
 * Establishes a connection to the database.
 *
 * @return mysqli The database connection object.
 */
function databaseConnect()
{
    $servername = "localhost";
    $dbUsername = "id554796_leopard";
    $dbPassword = "m.emami1391";
    $dbName = "id554796_database1";
    $conn = new mysqli($servername, $dbUsername, $dbPassword, $dbName);
    if ($conn->connect_error) {
        $response['message'] = $conn->connect_error;
        $response['success'] = false;
        die(json_encode($response));
    }
    return $conn;
}

/**
 * Decodes and saves the uploaded image.
 *
 * @return void
 */
function saveImage()
{
    if (isset($_POST['IMAGE']) && isset($_POST['TYPE']) && isset($_POST['USERNAME'])) {
        $base = $_POST['IMAGE'];
        $binary = base64_decode($base);
        $file = fopen("../images/" . $_POST['TYPE'] . "_" . $_POST['USERNAME'] . ".jpg", "wb");
        fwrite($file, $binary);
        fclose($file);
    } else {
        $response['message'] = "Required POST parameters not set.";
        $response['success'] = false;
        die(json_encode($response));
    }
}