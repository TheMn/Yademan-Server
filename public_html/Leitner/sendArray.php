<?php
/**
 * Sends a predefined array of budget values.
 *
 * This script outputs a JSON-encoded array of hardcoded integer values, which
 * likely represent predefined budget options available in the application.
 *
 * @return void
 */
$budgets = array(5000, 10000, 4000, 1000, 5000);

// Return the budget values as a JSON array
echo json_encode(array_values($budgets));