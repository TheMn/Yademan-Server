<?php
/**
 * Handles the purchase of lessons by a student.
 *
 * This script processes a POST request containing user information, the price of
 * the purchase, and a list of lesson IDs. It checks if the student has
 * sufficient budget to complete the transaction. If the budget is sufficient,
 * it deducts the price and records the purchased lessons in the `solds` table.
 *
 * POST parameters:
 * - `user`: The username of the student making the purchase.
 * - `price`: The total price of the lessons being purchased.
 * - `ids`: A JSON-encoded array of lesson IDs.
 * - `size`: The number of lessons being purchased.
 *
 * @return void
 */
session_start();

$conn = include 'Connection.php';
$CSRF = include 'noscrf.php';

try {
    $user = $_POST['user'];
    // $CSRF . NoCSRF::check($user, $_POST); // CSRF check is currently commented out
    $price = (int)$_POST['price'];
    $l_ids = json_decode($_POST['ids'], true);
    $size = (int)$_POST['size'];

    // Get the student's budget and ID
    $sql = "SELECT budget, id FROM students WHERE user_name = '$user'";
    $out = array();

    if ($res = $conn->query($sql)) {
        $row = $res->fetch_assoc();
        $budget = (int)$row['budget'];
        $id = $row['id'];

        if ($price > $budget) {
            // Insufficient budget
            $out['success'] = false;
            $out['budget'] = $budget;
            $out['message'] = "اعتبار شما کافی نیست"; // Your credit is not enough
        } else {
            // Sufficient budget, proceed with the purchase
            $diff = $budget - $price;
            $sql = "UPDATE students SET budget = '$diff' WHERE user_name='$user'";

            if ($conn->query($sql)) {
                // Budget updated successfully, now record the purchased lessons
                for ($i = 0; $i < $size; $i++) {
                    $my_l_id = $l_ids[$i];
                    $sql = "INSERT INTO solds (student_id, lesson_id) VALUES ('$id', '$my_l_id')";

                    if ($conn->query($sql)) {
                        // Lesson purchase recorded successfully
                        $out['success'] = true;
                        $out['budget'] = $budget - $price;
                        $out['message'] = "خرید شما با موفقیت انجام شد"; // Your purchase was successful
                    } else {
                        // Failed to record lesson purchase
                        if ($size == 1) {
                            $out['success'] = false;
                            $out['budget'] = $budget;
                            $out['message'] = "شما این درس را قبلا خریداری کردید"; // You have already purchased this lesson
                        }
                    }
                }
            } else {
                // Failed to update budget
                $out['success'] = false;
                $out['budget'] = $budget;
                $out['message'] = "خطا در برقراری ارتباط"; // Connection error
            }
        }
    } else {
        // Failed to retrieve student data
        $out['success'] = false;
        $out['budget'] = $budget;
        $out['message'] = "cخطا در برقراری ارتباط"; // Connection error
    }
    // Return the result as a JSON object
    echo json_encode($out);
} catch (Exception $e) {
    echo $e->getMessage();
}