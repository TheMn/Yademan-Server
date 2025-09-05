<?php
/**
 * Updates a user's budget by adding a predefined amount.
 *
 * This script processes a POST request to increase a user's budget. It uses an
 * index provided in the request to select an amount from a predefined array of
 * budget values, adds it to the user's current budget, and updates the record
 * in the `students` table.
 *
 * POST parameters:
 * - `user`: The username of the student.
 * - `add`: An index (0-3) corresponding to the predefined budget amounts.
 *
 * @return void
 */
session_start();

$conn = include 'Connection.php';
$csrf = include "noscrf.php";
$budgets = array(1000, 2000, 5000, 10000);

try {
    $user = $_POST['user'];
    $csrf . NoCSRF::check($user, $_POST);
    $add_index = (int)$_POST['add'];

    if ($add_index >= 0 && $add_index < count($budgets)) {
        $add_amount = $budgets[$add_index];

        // Get the user's current budget
        $sql_select = "SELECT budget FROM students WHERE user_name='$user'";
        $out = array();

        if ($res = $conn->query($sql_select)) {
            $row = $res->fetch_assoc();
            $current_budget = $row['budget'];
            $new_budget = $current_budget + $add_amount;

            // Update the budget in the database
            $sql_update = "UPDATE students SET budget = '$new_budget' WHERE user_name='$user'";
            if ($conn->query($sql_update)) {
                $out['success'] = true;
                $out['budget'] = $new_budget;
            } else {
                $out['success'] = false;
                $out['budget'] = $current_budget;
            }
            echo json_encode($out);
        } else {
            echo $conn->error();
        }
    } else {
        echo 'wrong input';
    }
} catch (Exception $e) {
    echo $e->getMessage();
}