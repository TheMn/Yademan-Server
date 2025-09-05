<?php
/**
 * Handles the validation and application of discount codes.
 *
 * This script processes a POST request containing a discount code. It checks
 * the validity of the code against the `discount` table. If the code is valid,
 * it increments the `used` counter for that code and returns a success message
 * along with the discount description.
 *
 * POST parameters:
 * - `discount_code`: The discount code to be validated.
 *
 * @return void
 */
session_start();

$conn = include 'Connection.php';
$out = array();

try {
    $discount = $_POST['discount_code'];
    $sql = "SELECT * FROM discount WHERE code = '$discount'";
    $out = array();

    if ($res = $conn->query($sql)) {
        if ($res->num_rows > 0) {
            // Discount code is valid
            $row = $res->fetch_assoc();
            $out['success'] = true;
            $out['message'] = $row['description'];

            // Increment the usage count for the discount code
            $used = $row['used'];
            $used++;
            $sql_update = "UPDATE discount SET used = $used WHERE code = '$discount'";
            $conn->query($sql_update);
        } else {
            // Discount code is not valid
            $out['success'] = false;
            $out['message'] = 'این کد معتبر نیست'; // This code is not valid
        }
    } else {
        // Error executing the query
        $out['success'] = false;
        $out['message'] = 'این کد معتبر نیست'; // This code is not valid
    }
    // Return the result as a JSON object
    echo json_encode($out);

} catch (Exception $e) {
    $out['success'] = false;
    $out['message'] = 'خطا در برقراری ارتباط'; // Connection error
    $out['exception'] = $e->getMessage();
    echo json_encode($out);
}