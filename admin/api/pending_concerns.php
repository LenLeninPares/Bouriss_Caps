<?php
require_once __DIR__.'/../../includes/config.php';
require_auth(['superadmin','admin','staff']);

header('Content-Type: application/json');

$role = $_SESSION['user_role'];
$dept = $_SESSION['user_dept'];
$user_id = $_SESSION['user_id'];

$p = db();
$overdue = [];

if ($role !== 'superadmin') {
    // Staff: own dept overdue concerns (no action >5min test/20min)
    $test_min = defined('TEST_SLA_MINUTES') ? TEST_SLA_MINUTES : 20;
    $stmt = $p->prepare("
        SELECT c.id, c.ticket_no, c.subject, c.category, c.department, c.status, 
               c.student_name, c.urgency, c.updated_at,
               TIMESTAMPDIFF(MINUTE, c.updated_at, NOW()) as mins_waiting
        FROM concerns c 
        WHERE c.department = ? 
          AND c.updated_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)
          AND c.status IN ('Submitted', 'Routed', 'Read')
        ORDER BY c.urgency DESC, c.updated_at ASC
        LIMIT 10
    ");
    $stmt->execute([$dept, $test_min]);
    $overdue = $stmt->fetchAll();
} else {
    // Superadmin: all overdue
    $stmt = $p->query("
        SELECT c.id, c.ticket_no, c.subject, c.category, c.department, c.status, 
               c.student_name, c.urgency, c.updated_at,
               TIMESTAMPDIFF(MINUTE, c.updated_at, NOW()) as mins_waiting
        FROM concerns c 
        WHERE c.updated_at <= DATE_SUB(NOW(), INTERVAL 20 MINUTE)
          AND c.status IN ('Submitted', 'Routed', 'Read')
        ORDER BY c.urgency DESC, c.updated_at ASC
        LIMIT 20
    ");
    $overdue = $stmt->fetchAll();
}

echo json_encode([
    'overdue_count' => count($overdue),
    'concerns' => $overdue,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>

