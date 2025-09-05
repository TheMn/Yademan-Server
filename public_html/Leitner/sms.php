<?php
/**
 * Sends a verification SMS to a user's phone number.
 *
 * This script processes a POST request containing a phone number. It first checks
 * if the phone number is already registered in the database. If not, it generates
 * a random verification code and sends it to the user via the sms.ir service.
 *
 * POST parameters:
 * - `phone`: The user's phone number.
 *
 * @return void
 */
$conn = include 'Connection.php';

try {
    $phone_number = mysqli_real_escape_string($conn, $_POST['phone']);

    if (phoneExist($phone_number, $conn)) {
        $result['success'] = false;
        $result['message'] = "این شماره تلفن قبلاً ثبت نام شده است"; // This phone number is already registered
    } else {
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

            // Generate a random verification code
            $verification_code = mt_rand(10000, 99999);
            $result['success'] = true;
            $result['code'] = $verification_code;
            $result['line_number'] = "+9810009035";

            // SMS.ir panel configuration
            $APIKey = "331956a09ca5bfe048bb56a0";
            $SecretKey = ")l!e(o9@5*p#a&r%d^";
            $LineNumber = "10009035";

            $MobileNumbers = array($phone_number);
            $Messages = array('سلام دوست عزیز. به اپلیکیشن یادمان خوش اومدی. کد فعالسازی شما:' . $verification_code);

            // Send the SMS
            $SmsIR_SendMessage = new SmsIR_SendMessage($APIKey, $SecretKey, $LineNumber);
            $SmsIR_SendMessage->SendMessage($MobileNumbers, $Messages);

        } catch (Exception $e) {
            echo 'Error SendMessage : ' . $e->getMessage();
        }
    }

    echo json_encode($result);
} catch (Exception $e) {
    echo $e->getMessage();
}

/**
 * Checks if a phone number already exists in the database.
 *
 * @param string|null $phone_number The phone number to check.
 * @param mysqli $conn The database connection object.
 * @return bool True if the phone number exists, false otherwise.
 */
function phoneExist($phone_number = null, $conn)
{
    $tableName = "students";
    if ($phone_number != null) {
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