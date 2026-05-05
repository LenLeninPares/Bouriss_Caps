<?php
require_once __DIR__.'/../../includes/config.php';
require_auth();

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$id = (int)($data['id'] ?? 0);

if ($id) {
  db()->prepare("UPDATE admin_notifications SET is_read = 1 WHERE id = ?")->execute([$id]);
  echo json_encode(['success' => true]);
} else {
  http_response_code(400);
  echo json_encode(['error' => 'Invalid ID']);
}
?>

