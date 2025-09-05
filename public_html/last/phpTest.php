<?php
/**
 * Handles user login for students and advisers.
 *
 * This script processes a POST request for user authentication. It validates the
 * provided username and password against the database and returns a JSON object
 * with user details upon successful authentication.
 *
 * POST parameters:
 * - `USER`: The username.
 * - `PASS`: The password.
 * - `TYPE`: The type of user ('student' or 'adviser'). Defaults to 'student'.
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

if (isset($_POST['USER']) && isset($_POST['PASS'])) {
    $username = $_POST['USER'];
    $pass = $_POST['PASS'];
    $type = isset($_POST['TYPE']) ? $_POST['TYPE'] : "student";

    // Check if the user exists
    if (isUserExisted($username, null, $conn, $type)) {
        $u = getUserByUserAndPassword($username, $pass, $conn, $type);
        if ($u != null) {
            // User authenticated successfully
            $user['success'] = true;
            $user['username'] = $u['username'];
            $user['email'] = $u['email'];
            $user['name'] = $u['name'];
            $user['familyName'] = $u['familyName'];
            if ($type == "student") {
                $user['field'] = $u['Field'];
                $user['advisor'] = $u['advisor'];
            }
            $user['message'] = "Connected";
        } else {
            // Invalid password
            $user['message'] = "Password Incorrect";
            $user['success'] = false;
        }
    } else {
        // User does not exist
        $user['message'] = "Not Exists";
        $user['success'] = false;
    }
} else {
    // Required parameters not set
    $user['message'] = "Not Connected";
    $user['success'] = false;
}

// Return the response as a JSON object
echo json_encode($user);
$conn->close();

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

/**
 * Retrieves and verifies a user based on username and password.
 *
 * @param string $user The username.
 * @param string $password The password.
 * @param mysqli $conn The database connection object.
 * @param string $type The type of user ('student' or 'adviser').
 * @return array|null The user's data as an associative array if successful, otherwise null.
 */
function getUserByUserAndPassword($user, $password, $conn, $type)
{
    if ($type == "advisor") {
        $tableName = "Advisors";
    } else {
        $tableName = "androidlogin";
    }
    $stmt = $conn->prepare("SELECT * FROM $tableName WHERE username = ?");
    $stmt->bind_param("s", $user);
    if ($stmt->execute()) {
        $user_data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $salt = $user_data['salt'];
        if (trim($password . $salt) == trim(Encrypt::decode($user_data['password'], $salt))) {
            return $user_data;
        }
    }
    return null;
}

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