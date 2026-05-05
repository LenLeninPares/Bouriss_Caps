<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin']);
check_sla();
check_sla_for_notifications(20);

// Refresh superadmin bell only (preserve staff notifications)
db()->exec("DELETE FROM admin_notifications WHERE user_id = {$_SESSION['user_id']} AND is_read=0");
check_admin_notifications();
header('Location: /scms/admin/dashboard.php');
exit;
