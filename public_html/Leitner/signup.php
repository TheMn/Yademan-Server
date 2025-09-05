<?php
/**
 * Handles the user sign-up process using a phone number.
 *
 * This script processes a POST request for new user registration. It validates
 * that the username and phone number are unique, creates a new user record in
 * the `students` table with an encrypted password, and returns a success or
 * failure message.
 *
 * POST parameters:
 * - `USignUp`: The desired username.
 * - `PSignUp`: The desired password.
 * - `phoneNumber`: The user's phone number.
 *
 * @return void
 */
$MailClass = include 'Mail.inc';
$conn = include 'Connection.php';

if ($conn->connect_error) {
    die("ERROR CONNECTION " . $conn->connect_error);
}

try {
    if (isset($_POST['phoneNumber']) && isset($_POST['PSignUp']) && isset($_POST['USignUp'])) {
        $username = mysqli_real_escape_string($conn, $_POST['USignUp']);
        $pass = mysqli_real_escape_string($conn, $_POST['PSignUp']);
        $phone_number = mysqli_real_escape_string($conn, $_POST['phoneNumber']);

        // Check if the username or phone number already exist
        if (isUserExisted($username, null, $conn)) {
            echo "نام کاربری تکراری است."; // Username is duplicated.
        } elseif (isUserExisted(null, $phone_number, $conn)) {
            echo "شماره تلفن تکراری است."; // Phone number is duplicated.
        } else {
            // Generate a salt and encrypt the password
            $salt = generateRandomString();
            $pass_encrypted = encrypt::encode($pass . $salt, $salt);

            // Create a hash and insert the new user into the database
            $hash = md5(rand(0, 1000));
            $sql = "INSERT INTO students (user_name, password, phoneNumber, salt, hash)
                    VALUES ('$username', '$pass_encrypted', '$phone_number', '$salt', '$hash')";

            if ($conn->query($sql)) {
                echo true;
                // The line below is commented out, but it would have sent a verification email.
                // $MailClass.Mail::firstVerification($email, $hash, $username);
            } else {
                echo false;
            }
        }
    }
} catch (Exception $e) {
    echo "ERROR";
}
$conn->close();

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
 * Checks if a user exists in the database by username or phone number.
 *
 * @param string|null $username The username to check.
 * @param string|null $phone_number The phone number to check.
 * @param mysqli $conn The database connection object.
 * @return bool True if the user exists, false otherwise.
 */
function isUserExisted($username = null, $phone_number = null, $conn)
{
    $tableName = "students";
    if ($username != null) {
        $stmt = $conn->prepare("SELECT user_name FROM $tableName WHERE user_name = ?");
        $stmt->bind_param("s", $username);
    } elseif ($phone_number != null) {
        $stmt = $conn->prepare("SELECT user_name FROM $tableName WHERE phoneNumber = ?");
        $stmt->bind_param("s", $phone_number);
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