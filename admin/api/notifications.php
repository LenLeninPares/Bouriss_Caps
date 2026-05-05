<?php
require_once __DIR__.'/../../includes/config.php';
require_auth(['superadmin','admin','staff']);

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$p = db();

$role = $_SESSION['user_role'];

if ($role === 'superadmin') {
  // Superadmin sees ALL unread notifications across all staff/depts
  $stmt = $p->prepare("
    SELECT an.*, c.ticket_no, c.status, c.subject, c.category, c.department, 
           u.name as staff_name, an.created_at,
           TIMESTAMPDIFF(MINUTE, an.created_at, NOW()) as mins_ago
    FROM admin_notifications an 
    JOIN concerns c ON an.concern_id = c.id 
    LEFT JOIN users u ON an.user_id = u.id
    WHERE an.is_read = 0 
    ORDER BY an.created_at DESC 
    LIMIT 15
  ");
  $stmt->execute();
} else {
  // Staff sees own unread
  $stmt = $p->prepare("
    SELECT an.*, c.ticket_no, c.status, c.subject, c.category, 
           TIMESTAMPDIFF(MINUTE, an.created_at, NOW()) as mins_ago
    FROM admin_notifications an 
    JOIN concerns c ON an.concern_id = c.id 
    WHERE an.user_id = ? AND an.is_read = 0 
    ORDER BY an.created_at DESC 
    LIMIT 10
  ");
  $stmt->execute([$user_id]);
}
$notifications = $stmt->fetchAll();

$count = $p->prepare("SELECT COUNT(*) FROM admin_notifications WHERE user_id = ? AND is_read = 0");
$count->execute([$user_id]);
$total_unread = (int)$count->fetchColumn();

echo json_encode([
  'unread_count' => $total_unread,
  'notifications' => $notifications
]);
?>

