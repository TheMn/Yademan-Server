<?php
/**
 * Retrieves and sends a student's flashcards.
 *
 * This script processes a POST request to fetch all flashcards associated with a
 * given student. It calculates the time difference between the client and server
 * to adjust the `last_ans` timestamp of each card before returning the data as
 * a JSON-encoded array.
 *
 * POST parameters:
 * - `Student`: The username of the student.
 * - `localTime`: The local time of the client.
 *
 * @return void
 */
session_start();

$connection = include 'Connection.php';
$csrf = include "noscrf.php";

if ($connection->connect_error) {
    die("Connection Failed" . $connection->connect_error);
}

try {
    $username = $_POST['Student'];
    $csrf . NoCSRF::check($username, $_POST);

    // Calculate the time difference between client and server
    $localTime = date_create($_POST['localTime'], timezone_open("Asia/Tehran"));
    date_default_timezone_set("Asia/Tehran");
    $currentTime = new DateTime(date('y-m-d H:i:s'), new DateTimeZone("Asia/Tehran"));
    $difference = $currentTime->diff($localTime);

    // Get the student's ID from their username
    $sql = "SELECT id FROM students WHERE user_name='$username'";
    $res = $connection->query($sql);

    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $studentId = $row["id"];

        // Retrieve all cards for the given student
        $sql_cards = "SELECT * FROM studentCards WHERE student_id = '$studentId'";
        $res_cards = $connection->query($sql_cards);

        if ($res_cards->num_rows > 0) {
            $cards = array();
            while ($row_card = $res_cards->fetch_assoc()) {
                // Adjust the last answer timestamp based on the time difference
                $last_ans = date_create($row_card["last_ans"], timezone_open("Asia/Tehran"));
                $last_ans->add($difference);
                $last_ans_formatted = $last_ans->format("Y-m-d H:i:s");

                $cards[] = new StudentCard(
                    $row_card["id"],
                    $row_card["card_id"],
                    $last_ans_formatted,
                    $row_card["levels"],
                    $row_card["student_id"]
                );
            }
            // Return the student cards as a JSON array
            echo json_encode(array_values($cards));
        }
    }
} catch (Exception $e) {
    echo $e->getMessage();
}

/**
 * Represents a single student flashcard.
 */
class StudentCard
{
    /**
     * The unique ID of the student card record.
     *
     * @var int
     */
    public $id;

    /**
     * The ID of the flashcard.
     *
     * @var int
     */
    public $card_id;

    /**
     * The timestamp of the last answer.
     *
     * @var string
     */
    public $last_ans;

    /**
     * The current level of the card in the Leitner system.
     *
     * @var int
     */
    public $level;

    /**
     * The ID of the student who owns the card.
     *
     * @var int
     */
    public $student_id;

    /**
     * StudentCard constructor.
     *
     * @param int $id The unique ID of the student card record.
     * @param int $card_id The ID of the flashcard.
     * @param string $last_ans The timestamp of the last answer.
     * @param int $level The current level of the card.
     * @param int $student_id The ID of the student.
     */
    function __construct($id, $card_id, $last_ans, $level, $student_id)
    {
        $this->id = $id;
        $this->card_id = $card_id;
        $this->last_ans = $last_ans;
        $this->level = $level;
        $this->student_id = $student_id;
    }
}

