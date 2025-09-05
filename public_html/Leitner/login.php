<?php
/**
 * Handles the user login process.
 *
 * This script processes a POST request for user authentication. It validates the
 * provided username and password, and upon successful authentication, returns a
 * JSON object containing user data, including a CSRF token and a list of
 * purchased lesson IDs.
 *
 * POST parameters:
 * - `USER`: The username.
 * - `PASS`: The password.
 *
 * @return void
 */
session_start();

$conn = include 'Connection.php';
$CSRF = include 'noscrf.php';

if ($conn->connect_error) {
    die("ERROR CONNECTION " . $conn->connect_error);
}

if (isset($_POST['USER']) && isset($_POST['PASS'])) {
    $username = mysqli_real_escape_string($conn, $_POST['USER']);
    $pass = mysqli_real_escape_string($conn, $_POST['PASS']);

    // Check if the user exists
    if (isUserExisted($username, null, $conn)) {
        $u = getUserByUserAndPassword($username, $pass, $conn);

        if ($u != null) {
            // User authenticated successfully
            $user['success'] = true;
            $user['user_name'] = $u['user_name'];
            $user['email'] = $u['email'];
            $user['isVerified'] = $u['isVerified'];
            if ($u['phoneNumber'] != '-1') {
                $user['isVerified'] = 1;
            }
            $user['budget'] = $u['budget'];
            $user['token'] = $CSRF . NoCSRF::generate($username);
            $id = $u['id'];
        } else {
            // Invalid password
            $user['message'] = "رمز عبور صحیح نمیباشد"; // The password is not correct
            $user['success'] = false;
        }
    } else {
        // User does not exist
        $user['message'] = "کاربری با این نام کاربری وجود ندارد"; // No user with this username exists
        $user['success'] = false;
    }
} else {
    // Invalid request parameters
    $user['message'] = "خطا"; // Error
    $user['success'] = false;
}

// If login was successful, retrieve the list of purchased lessons
if ($user['success']) {
    $sql = "SELECT lesson_id FROM solds WHERE student_id='$id'";
    $res = $conn->query($sql);
    $lesson_ids = array();
    if ($res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $lesson_ids[] = (int)$row['lesson_id'];
        }
    }
    $user['lesson_id'] = $lesson_ids;
}

// Return the user data as a JSON object
echo json_encode($user);
$conn->close();

/**
 * Checks if a user exists in the database by username or email.
 *
 * @param string|null $username The username to check.
 * @param string|null $email The email to check.
 * @param mysqli $conn The database connection object.
 * @return bool True if the user exists, false otherwise.
 */
function isUserExisted($username = null, $email = null, $conn)
{
    $tableName = "students";
    if ($username != null) {
        $stmt = $conn->prepare("SELECT user_name FROM $tableName WHERE user_name = ?");
        $stmt->bind_param("s", $username);
    } elseif ($email != null) {
        $stmt = $conn->prepare("SELECT user_name FROM $tableName WHERE email = ?");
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
 * @return array|null The user's data as an associative array if verification is successful, otherwise null.
 */
function getUserByUserAndPassword($user, $password, $conn)
{
    $tableName = "students";
    $sql = "SELECT * FROM $tableName WHERE user_name='$user'";
    $res = $conn->query($sql);
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $salt = $row['salt'];
        if (trim($password . $salt) == trim(encrypt::decode($row['password'], $salt))) {
            return $row;
        }
    }
    return null;
}

/**
 * Class encrypt
 * Provides methods for encoding and decoding strings using MCRYPT_BLOWFISH.
 * @deprecated The mcrypt extension is deprecated. Consider using OpenSSL or Sodium instead.
 */
class encrypt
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