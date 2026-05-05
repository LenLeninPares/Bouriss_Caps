<?php
define('DB_HOST','localhost');
define('DB_USER','root');
define('DB_PASS','');
define('DB_NAME','scms_db');
define('SITE_NAME','SCMS');
define('UPLOAD_DIR',__DIR__.'/../uploads/');
define('UPLOAD_URL','/scms/uploads/');

// ── SLA Hours ─────────────────────────────────────────────────
define('SLA_READ_HOURS',    48);    // 2 days → staff must read within 48 hours
define('SLA_SCREEN_HOURS',  120);   // 5 days → staff must screen/take action within 120 hours

// ── Inactivity warning trigger (in minutes) ───────────────────
define('INACTIVITY_WARN_MINUTES', 20);  // Production: 20 minutes
define('TEST_SLA_MINUTES', 5);         // Testing: 5 minutes realtime

// ── Category → staff email mapping ───────────────────────────
define('CATEGORY_STAFF', json_encode([
    'Academic'  => 'academic@scms.edu',
    'Financial' => 'finance@scms.edu', 
    'Welfare'   => 'welfare@scms.edu',
]));

// ── Escalated concerns go to superadmin ──────────────────────
define('ESCALATION_ADMIN_EMAIL', 'admin@scms.edu');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
                DB_USER, DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:2rem;background:#fee2e2;color:#7f1d1d;border-radius:8px;margin:2rem;">
                <strong>Database Connection Failed</strong><br>
                '.$e->getMessage().'<br><br>
                Check your DB credentials in <code>includes/config.php</code>
            </div>');
        }
    }
    return $pdo;
}

function gen_ticket(): string {
    return 'SCM-'.date('Y').'-'.strtoupper(substr(uniqid(), -6));
}

function audit(int $cid, string $action, string $old = '', string $new = '', string $notes = '') {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $actor_id   = $_SESSION['user_id']   ?? null;
    $actor_name = $_SESSION['user_name'] ?? 'System';
    $ip         = $_SERVER['REMOTE_ADDR'] ?? '';
    $cid_val    = $cid > 0 ? $cid : null;
    try {
        db()->prepare(
            "INSERT INTO audit_log (concern_id,actor_id,actor_name,action,old_value,new_value,ip_address,notes)
             VALUES (?,?,?,?,?,?,?,?)"
        )->execute([$cid_val, $actor_id, $actor_name, $action, $old, $new, $ip, $notes]);
    } catch (Exception $e) {
        error_log('Audit log error: '.$e->getMessage());
    }
}

function queue_notif(int $cid, string $recip, string $subj, string $msg) {
    try {
        db()->prepare(
            "INSERT INTO notifications (concern_id,recipient,subject,message) VALUES (?,?,?,?)"
        )->execute([$cid, $recip, $subj, $msg]);
    } catch (Exception $e) {
        error_log('Notification queue error: '.$e->getMessage());
    }
}

/**
 * Push in-app notification to a specific staff user.
 * Deduplicates — won't spam same warning for same concern.
 */
function push_admin_notif(int $user_id, int $concern_id, string $ticket_no, ?string $category, string $type, string $message) {
    try {
        $exists = db()->prepare(
            "SELECT id FROM admin_notifications
             WHERE user_id=? AND concern_id=? AND type=? AND is_read=0 LIMIT 1"
        );
        $exists->execute([$user_id, $concern_id, $type]);
        if (!$exists->fetch()) {
            db()->prepare(
                "INSERT INTO admin_notifications (user_id, concern_id, ticket_no, category, type, message)
                 VALUES (?,?,?,?,?,?)"
            )->execute([$user_id, $concern_id, $ticket_no, $category ?? 'General', $type, $message]);
        }
    } catch (Exception $e) {
        error_log('Admin notification error: '.$e->getMessage());
    }
}

/**
 * Get unread notification count for the logged-in staff user.
 */
function get_unread_notif_count(): int {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $uid = $_SESSION['user_id'] ?? null;
    if (!$uid) return 0;
    try {
        $s = db()->prepare("SELECT COUNT(*) FROM admin_notifications WHERE user_id=? AND is_read=0");
        $s->execute([$uid]);
        return (int)$s->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * NEW: Run SLA Check for Staff Notifications (20min overdue)
 * Notifies ALL active staff in matching department about concerns needing attention
 */
function check_sla_for_notifications(int $minutes = 20) {
    $p = db();
    
    // Find overdue concerns (matches pending_concerns.php logic)
    $stmt = $p->prepare("SELECT id, ticket_no, student_name, category, department, status, urgency, updated_at
                            FROM concerns 
                            WHERE status IN ('Submitted', 'Routed', 'Read') 
                              AND updated_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)");
    $stmt->execute([$minutes]);
    $overdue = $stmt->fetchAll();
    
    if (empty($overdue)) return;
    
    foreach ($overdue as $c) {
        // ALL active staff in this dept (exclude superadmin)
$staff_stmt = $p->prepare("SELECT id FROM users WHERE department = ? AND is_active = 1");
        $staff_stmt->execute([$c['department']]);
        $staff_ids = $staff_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($staff_ids)) continue;
        
        $student = $c['student_name'] ?: 'Anonymous student';
        $mins_overdue = (int) round((strtotime('now') - strtotime($c['updated_at'])) / 60);
        $urgency_icon = match($c['urgency']) {
            'Critical' => '🚨',
            'High' => '⚠️', 
            'Medium' => '🔔',
            default => 'ℹ️'
        };
        
        $message = "{$urgency_icon} <strong>SLA Alert: Action Required!</strong><br>"
                 . "Ticket: <strong style='color:var(--gold);'>{$c['ticket_no']}</strong><br>"
                 . "Student: <strong>{$student}</strong><br>"
                 . "Dept: <strong style='color:var(--gold);'>{$c['department']}</strong> | Category: {$c['category']}<br>"
                 . "Status: <em>{$c['status']}</em> | Overdue by <strong>{$mins_overdue}min</strong>";
        
        // Notify each staff (deduped automatically)
        foreach ($staff_ids as $staff_id) {
            push_admin_notif(
                (int)$staff_id,
                $c['id'],
                $c['ticket_no'],
                $c['category'],
                'SLA_CHECK',
                $message
            );
        }
    }
}

/**
 * MAIN NOTIFICATION LOGIC - check_admin_notifications()
 */
function check_admin_notifications() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $p = db();
    $warn_minutes = 0;  // Immediate scan
    $cat_staff = json_decode(CATEGORY_STAFF, true);

    // Scenario 1: Submitted/Routed overdue
    $stmt = $p->prepare(
        "SELECT c.id, c.ticket_no, c.subject, c.category, c.student_name, c.assigned_to, c.updated_at
         FROM concerns c
         WHERE c.status IN ('Submitted', 'Routed')
           AND c.updated_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)"
    );
    $stmt->execute([$warn_minutes]);
    foreach ($stmt->fetchAll() as $c) {
        $email = $cat_staff[$c['category']] ?? null;
        if (!$email) continue;
        $staff = $p->prepare("SELECT id, name FROM users WHERE email=? AND is_active=1 LIMIT 1");
        $staff->execute([$email]);
        $staff = $staff->fetch();
        if (!$staff) continue;
        $student = $c['student_name'] ?: 'Anonymous';
        push_admin_notif(
            $staff['id'],
            $c['id'],
            $c['ticket_no'],
            $c['category'],
            'SLA_WARNING',
            "🕐 <strong>Action Required!</strong> (Superadmin SLA Check)\\nTicket: <strong>{$c['ticket_no']}</strong>\\nStudent: <strong>{$student}</strong>\\nNo action for {$warn_minutes}min - Review now!"
        );
    }

    // Scenario 2: Read but not Screened overdue  
    $stmt2 = $p->prepare(
        "SELECT c.id, c.ticket_no, c.subject, c.category, c.student_name, c.assigned_to, c.updated_at
         FROM concerns c
         WHERE c.status = 'Read'
           AND c.updated_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)"
    );
    $stmt2->execute([$warn_minutes]);
    foreach ($stmt2->fetchAll() as $c) {
        $email = $cat_staff[$c['category']] ?? null;
        if (!$email) continue;
        $staff = $p->prepare("SELECT id, name FROM users WHERE email=? AND is_active=1 LIMIT 1");
        $staff->execute([$email]);
        $staff = $staff->fetch();
        if (!$staff) continue;
        $student = $c['student_name'] ?: 'Anonymous';
        push_admin_notif(
            $staff['id'],
            $c['id'],
            $c['ticket_no'],
            $c['category'],
            'SLA_WARNING',
            "🔍 <strong>Screening Needed!</strong> | Ticket: <strong>{$c['ticket_no']}</strong> | Student: <strong>{$student}</strong> | Subject: <em>{$c['subject']}</em> | Read but not Screened for {$warn_minutes} min."
        );
    }

    // Scenario 3: Escalated → superadmin
    $admin = $p->prepare("SELECT id FROM users WHERE email=? AND is_active=1 LIMIT 1");
    $admin->execute([ESCALATION_ADMIN_EMAIL]);
    $admin = $admin->fetch();
    if ($admin) {
        $esc = $p->query(
            "SELECT c.id, c.ticket_no, c.subject, c.student_name, c.category
             FROM concerns c
             WHERE c.status = 'Escalated'"
        );
        foreach ($esc->fetchAll() as $c) {
            $student = $c['student_name'] ?: 'Anonymous';
            push_admin_notif(
                $admin['id'],
                $c['id'],
                $c['ticket_no'],
                $c['category'],
                'SLA_BREACH',
                "🚨 <strong>Escalated Concern!</strong> | Ticket: <strong>{$c['ticket_no']}</strong> | Student: <strong>{$student}</strong> | Subject: <em>{$c['subject']}</em> | Category: <strong>{$c['category']}</strong> — requires immediate attention."
            );
        }
    }
}

function check_sla() {
    $p = db();

    $stmt = $p->query(
        "SELECT id, ticket_no, student_email FROM concerns
         WHERE status IN ('Submitted','Routed') AND sla_deadline_read < NOW()"
    );
    foreach ($stmt->fetchAll() as $c) {
        $p->prepare("UPDATE concerns SET status='Escalated', updated_at=NOW() WHERE id=?")->execute([$c['id']]);
        $p->prepare("INSERT INTO sla_escalations (concern_id,rule) VALUES (?,'SLA_READ')")->execute([$c['id']]);
        audit($c['id'], 'SLA_ESCALATE', 'Active', 'Escalated', 'Auto: read SLA breach');
        if ($c['student_email'])
            queue_notif($c['id'], $c['student_email'], 'Concern '.$c['ticket_no'].' Escalated',
                'Your concern was escalated because it was not reviewed within the required time.');
    }

    $stmt2 = $p->query(
        "SELECT id, ticket_no, student_email FROM concerns
         WHERE status='Read' AND sla_deadline_screening < NOW()"
    );
    foreach ($stmt2->fetchAll() as $c) {
        $p->prepare("UPDATE concerns SET status='Escalated', updated_at=NOW() WHERE id=?")->execute([$c['id']]);
        $p->prepare("INSERT INTO sla_escalations (concern_id,rule) VALUES (?,'SLA_SCREEN')")->execute([$c['id']]);
        audit($c['id'], 'SLA_ESCALATE', 'Read', 'Escalated', 'Auto: screening SLA breach');
        if ($c['student_email'])
            queue_notif($c['id'], $c['student_email'], 'Concern '.$c['ticket_no'].' Escalated',
                'Your concern was escalated because it was not screened within the required time.');
    }

    check_admin_notifications();
}

function require_auth(array $roles = []) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        header('Location: /scms/admin/login.php');
        exit;
    }
    if ($roles && !in_array($_SESSION['user_role'], $roles)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:2rem;">Access denied. Insufficient role.</div>');
    }
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function status_badge(string $s): string {
    $map = [
        'Submitted' => '#6366f1', 'Routed'   => '#0ea5e9',
        'Read'      => '#8b5cf6', 'Screened' => '#f59e0b',
        'Resolved'  => '#10b981', 'Escalated'=> '#ef4444',
    ];
    $c = $map[$s] ?? '#94a3b8';
    return "<span style='background:{$c};color:#fff;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;letter-spacing:.5px;white-space:nowrap;'>{$s}</span>";
}

function urgency_badge(string $u): string {
    $map = ['Low'=>'#10b981','Medium'=>'#f59e0b','High'=>'#f97316','Critical'=>'#ef4444'];
    $c   = $map[$u] ?? '#94a3b8';
    return "<span style='background:{$c}22;color:{$c};border:1px solid {$c}55;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;white-space:nowrap;'>{$u}</span>";
}

