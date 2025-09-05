<?php
/**
 * Handles the deletion of a student's account.
 *
 * This script processes a POST request containing a username and password. It
 * verifies the user's credentials and, if they are correct, proceeds to delete
 * all associated data from the `studentCards`, `solds`, and `students` tables.
 *
 * POST parameters:
 * - `username`: The username of the student to be deleted.
 * - `password`: The password of the student.
 *
 * @return void
 */
session_start();

$conn = include "Connection.php";
$csrf = include "noscrf.php";

try {
    $isOkey = false;
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $csrf . NoCSRF::check($user, $_POST);
    $pass = mysqli_real_escape_string($conn, $_POST['password']);

    // Verify user credentials before proceeding with deletion
    if (getUserByUserAndPassword($user, $pass, $conn)) {
        $sql = "SELECT id FROM students WHERE user_name='$user'";
        $res = $conn->query($sql);

        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $id = $row['id'];

            // Delete associated student cards
            $sql_delete_cards = "DELETE FROM studentCards WHERE student_id='$id'";
            if ($conn->query($sql_delete_cards)) {
                $isOkey = true;
            } else {
                echo $conn->error;
            }

            // Delete associated sold lessons
            $sql_delete_solds = "DELETE FROM solds WHERE student_id='$id'";
            if ($conn->query($sql_delete_solds)) {
                // Delete the student record
                $sql_delete_student = "DELETE FROM students WHERE user_name = '$user'";
                if (!$conn->query($sql_delete_student)) {
                    $isOkey = false;
                    echo $conn->error;
                }
            } else {
                $isOkey = false;
                echo $conn->error;
            }
        } else {
            echo $conn->error;
        }

        if ($isOkey) {
            echo "success";
        }
    } else {
        echo "رمز عبور نامعتبر است"; // Invalid password
    }
} catch (Exception $e) {
    echo $e->getMessage();
}

/**
 * Retrieves and verifies a user based on username and password.
 *
 * @param string $user The username.
 * @param string $password The password.
 * @param mysqli $conn The database connection object.
 * @return bool True if the user exists and the password is correct, false otherwise.
 */
function getUserByUserAndPassword($user, $password, $conn)
{
    $tableName = "students";
    $sql = "SELECT * FROM $tableName WHERE user_name='$user'";
    $res = $conn->query($sql);

    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $u = $row;
        $salt = $u['salt'];

        // Verify the provided password against the stored encrypted password
        if (trim($password . $salt) == trim(encrypt::decode($u['password'], $salt))) {
            return true;
        }
    }
    return false;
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