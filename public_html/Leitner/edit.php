<?php
/**
 * Handles user profile edits, including password and email changes.
 *
 * This script processes POST requests to update user information. It can handle
 * two distinct actions based on the provided parameters:
 * 1. Change password: Requires `username`, `oldPassword`, and `newPassword`.
 * 2. Change email: Requires `username`, `newEmail`, and `password`.
 *
 * @return void
 */
session_start();

$MailClass = include 'Mail.inc';
$conn = include "Connection.php";
$csrf = include 'noscrf.php';
$tableName = 'students';

try {
    // Handle password change request
    if (isset($_POST['username']) && isset($_POST['oldPassword']) && isset($_POST['newPassword'])) {
        $username = mysqli_real_escape_string($conn, $_POST['username']);
        $csrf . NoCSRF::check($username, $_POST);
        $oldPassword = mysqli_real_escape_string($conn, $_POST['oldPassword']);
        $newPassword = mysqli_real_escape_string($conn, $_POST['newPassword']);

        if (isUserExisted($username, null, $conn)) {
            $u = getUserByUserAndPassword($username, $oldPassword, $conn);
            if ($u != null) {
                if ($oldPassword != $newPassword) {
                    // Encrypt and update the new password
                    $salt = $u['salt'];
                    $newPassword_encrypted = encrypt::encode($newPassword . $salt, $salt);
                    $sql = "UPDATE $tableName SET password = '$newPassword_encrypted' WHERE user_name = '$username'";
                    if ($conn->query($sql)) {
                        echo "رمز عبور با موفقیت تغییر کرد"; // Password changed successfully
                    } else {
                        echo "اشکالی در تغییر رمز رخ داد"; // An error occurred while changing the password
                    }
                } else {
                    echo "رمز جدید نمی تواند همان رمز سابق باشد"; // New password cannot be the same as the old one
                }
            } else {
                echo "رمز عبور نامعتبر است"; // Invalid password
            }
        } else {
            echo "نام کاربری یا رمز عبور نامعتبر است"; // Invalid username or password
        }
    }
    // Handle email change request
    elseif (isset($_POST['username']) && isset($_POST['newEmail']) && isset($_POST['password'])) {
        $password = mysqli_real_escape_string($conn, $_POST['password']);
        $email = mysqli_real_escape_string($conn, $_POST['newEmail']);
        $user = mysqli_real_escape_string($conn, $_POST['username']);
        $csrf . NoCSRF::check($user, $_POST);

        if (getUserByUserAndPassword($user, $password, $conn) != null) {
            if (!isUserExisted(null, $email, $conn)) {
                // Update email and send verification link
                $hash = md5(rand(0, 1000));
                $sql = "UPDATE students SET email = '$email', isVerified='0', hash ='$hash' WHERE user_name='$user'";
                if ($conn->query($sql)) {
                    $MailClass . Mail::editVerification($email, $hash, $user);
                    echo "ایمیل فعالسازی برایتان ارسال شد"; // Activation email has been sent
                }
            } else {
                echo "کاربری با این ایمیل وجود دارد لطفا ایمیلی جدید وارد کنید"; // A user with this email already exists
            }
        } else {
            echo "رمز عبور نامعتبر است"; // Invalid password
        }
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
