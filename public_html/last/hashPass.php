<?php
/**
 * Handles user registration for students and advisers.
 *
 * This script processes a POST request for new user registration. It encrypts
 * the password, checks for duplicate usernames or emails, and inserts the new
 * user into the appropriate table based on their type ('student' or 'adviser').
 *
 * POST parameters:
 * - `USignUp`: The desired username.
 * - `PSignUp`: The desired password.
 * - `ESignUp`: The user's email address.
 * - `TSignUp`: The type of user ('student' or 'adviser').
 *
 * @return void
 */
$servername = "localhost";
$usernameDB = "id554796_leopard";
$passwordDB = "m.emami1391";
$dbname = "id554796_database1";

// Establish a database connection
$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

try {
    if (isset($_POST['ESignUp']) && isset($_POST['PSignUp']) && isset($_POST['USignUp']) && isset($_POST['TSignUp'])) {
        $username = $_POST['USignUp'];
        $pass = $_POST['PSignUp'];
        $email = $_POST['ESignUp'];
        $type = $_POST['TSignUp'];

        // Generate a salt and encrypt the password
        $salt = generateRandomString();
        $pass_encrypted = Encrypt::encode($pass . $salt, $salt);

        // Check for duplicate username or email
        if (isUserExisted($username, null, $conn, $type) || isUserExisted(null, $email, $conn, $type)) {
            echo "Duplicate";
        } else {
            // Insert into the appropriate table based on user type
            if ($type == "student") {
                $sql = "INSERT INTO androidlogin (username, password, email, salt) VALUES ('$username', '$pass_encrypted', '$email', '$salt')";
                if ($conn->query($sql)) {
                    echo "Success";
                } else {
                    echo "Failed";
                }
            } elseif ($type == "advisor") {
                $sql = "INSERT INTO Advisors (username, password, email, salt) VALUES ('$username', '$pass_encrypted', '$email', '$salt')";
                if ($conn->query($sql)) {
                    echo "Success";
                } else {
                    echo $conn->error;
                }
            }
        }
    } else {
        echo "NOT SET";
    }
} catch (Exception $e) {
    echo "ERROR";
}
$conn->close();

/**
 * Class Encrypt
 * Provides methods for encoding and decoding strings using MCRYPT_BLOWFISH.
 * @deprecated The mcrypt extension is deprecated. Consider using OpenSSL or Sodium instead.
 */
class Encrypt
{
    /**
     * Encodes a string using MCRYPT_BLOWFISH.
     *
     * @param string $pure_string The string to be encoded.
     * @param string $encryption_key The key to use for encryption.
     * @return string The base64-encoded encrypted string.
     */
    public static function encode($pure_string, $encryption_key)
    {
        $iv_size = mcrypt_get_iv_size(MCRYPT_BLOWFISH, MCRYPT_MODE_ECB);
        $iv = mcrypt_create_iv($iv_size, MCRYPT_RAND);
        $encrypted_string = mcrypt_encrypt(MCRYPT_BLOWFISH, md5(base64_encode(trim($encryption_key))), utf8_encode(trim($pure_string)), MCRYPT_MODE_ECB, $iv);
        return base64_encode($encrypted_string);
    }

    /**
     * Decodes a string encrypted with MCRYPT_BLOWFISH.
     *
     * @param string $encrypted_string The base64-encoded string to be decrypted.
     * @param string $encryption_key The key used for encryption.
     * @return string The decrypted string.
     */
    public static function decode($encrypted_string, $encryption_key)
    {
        $iv_size = mcrypt_get_iv_size(MCRYPT_BLOWFISH, MCRYPT_MODE_ECB);
        $iv = mcrypt_create_iv($iv_size, MCRYPT_RAND);
        $decrypted_string = mcrypt_decrypt(MCRYPT_BLOWFISH, md5(base64_encode(trim($encryption_key))), base64_decode(trim($encrypted_string)), MCRYPT_MODE_ECB, $iv);
        return $decrypted_string;
    }
}

/**
 * Generates a random string of a specified length.
 *
 * @param int $length The length of the random string to generate.
 * @return string The generated random string.
 */
function generateRandomString($length = 10)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

/**
 * Checks if a user exists in the database by username or email.
 *
 * @param string|null $username The username to check.
 * @param string|null $email The email to check.
 * @param mysqli $conn The database connection object.
 * @param string $type The type of user ('student' or 'adviser').
 * @return bool True if the user exists, false otherwise.
 */
function isUserExisted($username = null, $email = null, $conn, $type)
{
    if ($type == "advisor") {
        $tableName = "Advisors";
    } else {
        $tableName = "androidlogin";
    }

    if ($username != null) {
        $stmt = $conn->prepare("SELECT username FROM $tableName WHERE username = ?");
        $stmt->bind_param("s", $username);
    } elseif ($email != null) {
        $stmt = $conn->prepare("SELECT username FROM $tableName WHERE email = ?");
        $stmt->bind_param("s", $email);
    } else {
        return false;
    }

    $stmt->execute();
    $stmt->store_result();
    $num_rows = $stmt->num_rows;
    $stmt->close();
    return $num_rows > 0;
}