<?php
/**
 * send_notifications.php
 * Worker script that runs every 20 minutes via Task Scheduler
 * Processes the notifications queue and sends emails
 * 
 * Usage:
 *   - Windows Task Scheduler: schedule php "C:\xampp\htdocs\scms\send_notifications.php" every 20 minutes
 *   - Or run manually: php send_notifications.php
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/mail_config.php';

define('SCRIPT_START', microtime(true));

// Log execution
error_log("=== Notification Worker Started ===");

$p = db();

// ========== SEND PENDING NOTIFICATIONS ==========
// Get all unsent notifications (ordered by oldest first)
$stmt = $p->query(
    "SELECT id, concern_id, recipient, subject, message, created_at 
     FROM notifications 
     WHERE is_sent = 0 
     ORDER BY created_at ASC 
     LIMIT 100"  // Process max 100 per run
);

$notifications = $stmt->fetchAll();
$sent = 0;
$failed = 0;

foreach ($notifications as $notif) {
    $email_body = format_email(
        $notif['subject'],
        "Hello",
        $notif['message'],
        [
            'url' => 'https://yourschool.edu/scms/track.php',
            'text' => 'Track Your Concern'
        ]
    );

    if (send_email($notif['recipient'], $notif['subject'], $email_body)) {
        // Mark as sent
        $p->prepare("UPDATE notifications SET is_sent = 1, sent_at = NOW() WHERE id = ?")->execute([$notif['id']]);
        $sent++;
    } else {
        $failed++;
    }
}

// ========== STAFF ALERTS - PENDING CONCERNS ==========
// Every 20 mins, alert department staff about concerns that need action
// Get concerns that are Submitted/Routed (need to be READ within 2 days)

$alert_stmt = $p->query(
    "SELECT 
        c.id, c.ticket_no, c.category, c.department, c.urgency, 
        c.subject, c.student_name, c.created_at,
        TIMESTAMPDIFF(HOUR, c.created_at, NOW()) as hours_waiting,
        COUNT(n.id) as notif_count
     FROM concerns c
     LEFT JOIN notifications n ON c.id = n.concern_id AND n.type = 'system' AND n.is_sent = 0
     WHERE c.status IN ('Submitted', 'Routed')
     AND c.sla_deadline_read > NOW()
     GROUP BY c.id
     ORDER BY c.urgency DESC, c.created_at ASC"
);

$pending_read = $alert_stmt->fetchAll();

// Get department-to-email mapping
$dept_map = [
    'Academic' => 'academic@scms.edu',
    'Financial' => 'finance@scms.edu',
    'Welfare' => 'welfare@scms.edu'
];

foreach ($pending_read as $concern) {
    $dept_email = $dept_map[$concern['department']] ?? null;
    
    if ($dept_email && $concern['hours_waiting'] > 0) {
        // Create alert message
        $urgency_icon = [
            'Low' => '🟢',
            'Medium' => '🟡',
            'High' => '🟠',
            'Critical' => '🔴'
        ][$concern['urgency']] ?? '⚪';

        $alert_message = <<<MSG
A new concern is pending review in your department:

Ticket: {$concern['ticket_no']}
Subject: {$concern['subject']}
Category: {$concern['category']}
Urgency: $urgency_icon {$concern['urgency']}
Student: {$concern['student_name']}
Waiting: {$concern['hours_waiting']} hours

Action Required: Please review this concern within 2 business days (SLA deadline).

Login to SCMS Dashboard: https://yourschool.edu/scms/admin/dashboard.php
MSG;

        $alert_subject = "$urgency_icon [{$concern['department']}] New Concern {$concern['ticket_no']}";

        // Check if we already queued an alert for this concern in the last 15 mins
        $check = $p->prepare(
            "SELECT COUNT(*) as cnt FROM notifications 
             WHERE concern_id = ? 
             AND recipient = ? 
             AND type = 'system'
             AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
        );
        $check->execute([$concern['id'], $dept_email]);
        $exists = $check->fetch()['cnt'] > 0;

        if (!$exists) {
            // Queue alert for staff
            $p->prepare(
                "INSERT INTO notifications (concern_id, recipient, type, subject, message) 
                 VALUES (?, ?, 'system', ?, ?)"
            )->execute([
                $concern['id'],
                $dept_email,
                $alert_subject,
                $alert_message
            ]);
        }
    }
}

// Get concerns that are Read (need to be SCREENED within 5 days)
$alert_stmt2 = $p->query(
    "SELECT 
        c.id, c.ticket_no, c.category, c.department, c.urgency, 
        c.subject, c.student_name, c.created_at,
        TIMESTAMPDIFF(HOUR, c.created_at, NOW()) as hours_waiting
     FROM concerns c
     WHERE c.status = 'Read'
     AND c.sla_deadline_screening > NOW()
     ORDER BY c.urgency DESC, c.created_at ASC"
);

$pending_screen = $alert_stmt2->fetchAll();

foreach ($pending_screen as $concern) {
    $dept_email = $dept_map[$concern['department']] ?? null;
    
    if ($dept_email) {
        $urgency_icon = [
            'Low' => '🟢',
            'Medium' => '🟡',
            'High' => '🟠',
            'Critical' => '🔴'
        ][$concern['urgency']] ?? '⚪';

        $alert_message = <<<MSG
A concern is pending screening review:

Ticket: {$concern['ticket_no']}
Subject: {$concern['subject']}
Category: {$concern['category']}
Urgency: $urgency_icon {$concern['urgency']}
Status: Currently at screening stage

Action Required: Please screen and take appropriate action within 5 business days (SLA deadline).

Login to SCMS Dashboard: https://yourschool.edu/scms/admin/dashboard.php
MSG;

        $alert_subject = "$urgency_icon [{$concern['department']}] Screening Review Due - {$concern['ticket_no']}";

        // Check if we already queued an alert
        $check = $p->prepare(
            "SELECT COUNT(*) as cnt FROM notifications 
             WHERE concern_id = ? 
             AND recipient = ? 
             AND type = 'system'
             AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
        );
        $check->execute([$concern['id'], $dept_email]);
        $exists = $check->fetch()['cnt'] > 0;

        if (!$exists) {
            $p->prepare(
                "INSERT INTO notifications (concern_id, recipient, type, subject, message) 
                 VALUES (?, ?, 'system', ?, ?)"
            )->execute([
                $concern['id'],
                $dept_email,
                $alert_subject,
                $alert_message
            ]);
        }
    }
}

// ========== SLA CHECK ==========
// This was already in config.php but call it here to auto-escalate if needed
check_sla();

// ========== LOG COMPLETION ==========
$exec_time = round((microtime(true) - SCRIPT_START) * 1000, 2);
error_log("Notification Worker Completed - Sent: $sent, Failed: $failed, Execution: ${exec_time}ms");
error_log("=== Notification Worker Finished ===\n");

// Return success code for Task Scheduler
exit(0);
