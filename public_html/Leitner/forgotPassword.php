<?php
/**
 * Handles the password recovery process for users.
 *
 * This script processes a POST request containing either an email address or a
 * phone number. It retrieves the user's credentials, decodes their password,
 * and sends it to them via email or SMS.
 *
 * POST parameters:
 * - `email`: The user's email address or phone number for password recovery.
 *
 * @return void
 */
$MailClass = include 'Mail.inc';
$conn = include 'Connection.php';

try {
    $emailOrPhone = mysqli_real_escape_string($conn, $_POST['email']);

    if (strpos($emailOrPhone, '@') !== false) {
        // Handle password recovery via email
        $user = getUserByMail($emailOrPhone, $conn);
        if ($user != null) {
            $password = str_replace(trim($user['salt']), '', encrypt::decode($user['password'], $user['salt']));
            $MailClass . Mail::forgotPass($emailOrPhone, $user['user_name'], $password);
            echo 'گذرواژه به این ایمیل ارسال شد'; // Password has been sent to this email
        } else {
            echo 'کاربری با این ایمیل وجود ندارد'; // No user with this email exists
        }
    } else {
        // Handle password recovery via SMS
        $phone = $emailOrPhone;
        $user = getUserByPhone($phone, $conn);
        if ($user != null) {
            $password = str_replace(trim($user['salt']), '', encrypt::decode($user['password'], $user['salt']));
            sendSms($phone, $user['user_name'], $password);
            echo 'گذرواژه به این شماره ارسال شد'; // Password has been sent to this number
        } else {
            echo 'کاربری با این شماره تلفن وجود ندارد'; // No user with this phone number exists
        }
    }
} catch (Exception $e) {
    echo $e->getMessage();
}

/**
 * Retrieves a user's data from the database based on their email address.
 *
 * @param string $mail The email address of the user.
 * @param mysqli $conn The database connection object.
 * @return array|null The user's data as an associative array, or null if not found.
 */
function getUserByMail($mail, $conn)
{
    $tableName = "students";
    $sql = "SELECT * FROM $tableName WHERE email='$mail'";
    $res = $conn->query($sql);
    if ($res->num_rows > 0) {
        return $res->fetch_assoc();
    } else {
        return null;
    }
}

/**
 * Retrieves a user's data from the database based on their phone number.
 *
 * @param string $phone The phone number of the user.
 * @param mysqli $conn The database connection object.
 * @return array|null The user's data as an associative array, or null if not found.
 */
function getUserByPhone($phone, $conn)
{
    $tableName = "students";
    $sql = "SELECT * FROM $tableName WHERE phoneNumber='$phone'";
    $res = $conn->query($sql);
    if ($res->num_rows > 0) {
        return $res->fetch_assoc();
    } else {
        return null;
    }
}

/**
 * Sends an SMS with the user's credentials.
 *
 * @param string $phone The recipient's phone number.
 * @param string $user The username.
 * @param string $pass The password.
 * @return void
 */
function sendSms($phone, $user, $pass)
{
    /**
     * A class for sending SMS via the sms.ir RESTful API.
     */
    class SmsIR_SendMessage
    {
        /**
         * @var string The API key for the SMS service.
         */
        private $APIKey;
        /**
         * @var string The secret key for the SMS service.
         */
        private $SecretKey;
        /**
         * @var string The line number from which the SMS is sent.
         */
        private $LineNumber;

        /**
         * SmsIR_SendMessage constructor.
         *
         * @param string $APIKey The API key.
         * @param string $SecretKey The secret key.
         * @param string $LineNumber The line number.
         */
        public function __construct($APIKey, $SecretKey, $LineNumber)
        {
            $this->APIKey = $APIKey;
            $this->SecretKey = $SecretKey;
            $this->LineNumber = $LineNumber;
        }

        /**
         * Sends an SMS message.
         *
         * @param array $MobileNumbers An array of recipient mobile numbers.
         * @param array $Messages An array of messages to send.
         * @param string $SendDateTime The date and time for sending the message.
         * @return mixed The result of the message sending operation.
         */
        public function SendMessage($MobileNumbers, $Messages, $SendDateTime = '')
        {
            $token = $this->GetToken();
            if ($token != false) {
                $postData = array(
                    'Messages' => $Messages,
                    'MobileNumbers' => $MobileNumbers,
                    'LineNumber' => $this->LineNumber,
                    'SendDateTime' => $SendDateTime,
                    'CanContinueInCaseOfError' => 'false'
                );

                $url = "http://RestfulSms.com/api/MessageSend";
                $SendMessage = $this->execute($postData, $url, $token);
                $object = json_decode($SendMessage);
                return is_object($object) ? $object->Message : false;
            } else {
                return false;
            }
        }

        /**
         * Retrieves an authentication token from the SMS service.
         *
         * @return string|false The authentication token, or false on failure.
         */
        private function GetToken()
        {
            $postData = array(
                'UserApiKey' => $this->APIKey,
                'SecretKey' => $this->SecretKey,
                'System' => 'php_rest_v_1_1'
            );
            $postString = json_encode($postData);
            $ch = curl_init("http://RestfulSms.com/api/Token");
            curl_setopt_array($ch, array(
                CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
                CURLOPT_HEADER => false,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postString
            ));
            $result = curl_exec($ch);
            curl_close($ch);
            $response = json_decode($result);

            return is_object($response) && $response->IsSuccessful ? $response->TokenKey : false;
        }

        /**
         * Executes a cURL request.
         *
         * @param array $postData The data to be sent in the request.
         * @param string $url The URL to send the request to.
         * @param string $token The authentication token.
         * @return string The result of the cURL execution.
         */
        private function execute($postData, $url, $token)
        {
            $postString = json_encode($postData);
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'x-sms-ir-secure-token: ' . $token
                ),
                CURLOPT_HEADER => false,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postString
            ));
            $result = curl_exec($ch);
            curl_close($ch);
            return $result;
        }
    }

    try {
        date_default_timezone_set("Asia/Tehran");
        // SMS.ir panel configuration
        $APIKey = "331956a09ca5bfe048bb56a0";
        $SecretKey = ")l!e(o9@5*p#a&r%d^";
        $LineNumber = "10009035";

        $MobileNumbers = array($phone);
        $Messages = array('سلام دوست عزیز.نام کاربری شما:' . $user . "\n پسورد:" . $pass);

        $SmsIR_SendMessage = new SmsIR_SendMessage($APIKey, $SecretKey, $LineNumber);
        $SmsIR_SendMessage->SendMessage($MobileNumbers, $Messages);
    } catch (Exception $e) {
        echo 'Error SendMessage : ' . $e->getMessage();
    }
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