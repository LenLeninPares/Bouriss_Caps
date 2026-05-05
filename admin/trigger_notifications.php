<?php
/**
 * trigger_notifications.php
 * Manual trigger for testing the notification worker
 * 
 * Usage: php trigger_notifications.php
 * Or visit: http://localhost/scms/admin/trigger_notifications.php (staff only)
 * 
 * This is useful for:
 * - Testing the system without waiting 20 minutes
 * - Manual triggering when needed
 * - Debugging notification issues
 */

require_once __DIR__ . '/../includes/config.php';
require_auth(['superadmin', 'admin']);

$triggered_at = date('Y-m-d H:i:s');
$log_file = __DIR__ . '/../logs/notification_triggers.log';

// Ensure logs directory exists
$logs_dir = __DIR__ . '/../logs';
if (!is_dir($logs_dir)) {
    mkdir($logs_dir, 0755, true);
}

// Run the notification worker
ob_start();
include __DIR__ . '/../send_notifications.php';
$output = ob_get_clean();

// Log the manual trigger
$log_entry = "[{$triggered_at}] Manual trigger by {$_SESSION['user_email']}\n";
file_put_contents($log_file, $log_entry, FILE_APPEND);

// Redirect back to dashboard
$_SESSION['notif_trigger_msg'] = 'Notification worker executed successfully!';
header('Location: /scms/admin/dashboard.php');
exit;
