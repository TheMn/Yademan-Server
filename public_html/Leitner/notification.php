<?php
/**
 * Provides a simple notification service.
 *
 * This script returns a hardcoded JSON object containing a notification ID,
 * title, and message. It is likely used for testing or as a placeholder for a
 * more dynamic notification system.
 *
 * @return void
 */
$out = array();
$out['id'] = 2;
$out['title'] = 'تیتر'; // Title
$out['message'] = 'پیام'; // Message

// Return the notification data as a JSON object
echo json_encode($out);