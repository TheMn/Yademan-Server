<?php
/**
 * Handles the addition and updating of student cards in the database.
 *
 * This script receives student card data via a POST request, processes it, and
 * either inserts new cards or updates existing ones in the `studentCards` table.
 * It performs a CSRF check and calculates the time difference between the client
 * and server to ensure time consistency.
 *
 * POST parameters:
 * - `username`: The username of the student.
 * - `size`: The number of student cards being sent.
 * - `localTime`: The local time of the client.
 * - `studentCards`: A JSON-encoded string representing an array of student cards.
 *
 * @return void
 */
session_start();

$conn = include "Connection.php";
$csrf = include 'noscrf.php';

try {
    $username = $_POST['username'];
    $csrf . NoCSRF::check($username, $_POST);
    $size = $_POST['size'];

    // Get student ID from username
    $sql = "SELECT id FROM students WHERE user_name='$username'";
    $res = $conn->query($sql);

    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $studentId = $row["id"];

        // Calculate the time difference between client and server
        $localTime = date_create($_POST['localTime'], timezone_open("Asia/Tehran"));
        date_default_timezone_set("Asia/Tehran");
        $currentTime = new DateTime(date('y-m-d h:i:s'), new DateTimeZone("Asia/Tehran"));
        $difference = $localTime->diff($currentTime);

        $decode = json_decode($_POST['studentCards'], true);
        $out = array();

        for ($i = 0; $i < $size; $i++) {
            $card_id = $decode["studentCards"][$i]["card_id"];
            $last_ans_str = $decode["studentCards"][$i]["lastAns"];
            $last_ans = date_create($last_ans_str, timezone_open("Asia/Tehran"));
            $last_ans->add($difference);
            $last_ans_formatted = $last_ans->format("y-m-d H:i:s");
            $level = $decode["studentCards"][$i]["level"];
            $local_id = $decode["studentCards"][$i]["local_id"];

            // Attempt to insert a new student card
            $sql = "INSERT INTO studentCards (card_id, last_ans, levels, student_id)
                    VALUES ('$card_id', '$last_ans_formatted', '$level', '$studentId')";

            if ($conn->query($sql)) {
                $lastId = $conn->insert_id;
                $out[$i] = new Identification($lastId, $local_id);
            } else {
                // If insertion fails (e.g., duplicate entry), update the existing card
                $sql = "SELECT id from studentCards WHERE card_id ='$card_id' AND student_id='$studentId'";
                $update_res = $conn->query($sql);
                if ($update_res->num_rows > 0) {
                    $update_row = $update_res->fetch_assoc();
                    $id = $update_row['id'];
                    $sql = "UPDATE studentCards SET levels='$level', last_ans ='$last_ans_formatted' WHERE id ='$id'";

                    if ($conn->query($sql)) {
                        $out[$i] = new Identification($id, $local_id);
                    }
                }
            }
        }
        // Return the server and local IDs of the processed cards as a JSON array
        echo json_encode($out);
    }

} catch (Exception $e) {
    echo $e->getMessage();
}

/**
 * Represents the identification of a student card, linking its local and server IDs.
 */
class Identification
{
    /**
     * The ID of the card on the server.
     *
     * @var int
     */
    public $serverId;

    /**
     * The ID of the card on the client.
     *
     * @var int
     */
    public $localId;

    /**
     * Identification constructor.
     *
     * @param int $serverId The ID of the card on the server.
     * @param int $localId The ID of the card on the client.
     */
    function __construct($serverId, $localId)
    {
        $this->serverId = $serverId;
        $this->localId = $localId;
    }
}
