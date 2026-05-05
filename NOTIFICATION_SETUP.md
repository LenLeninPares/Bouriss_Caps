# SCMS Notification System - Setup Guide

## Overview
The notification system automatically handles:
- **Student submissions**: Queues acknowledgment emails to students
- **Department routing**: Sends alerts to department staff (academic@scms.edu, finance@scms.edu, welfare@scms.edu)
- **SLA tracking**: Every 20 minutes, notifies staff about pending concerns
- **Auto-escalation**: Automatically escalates concerns that breach SLA deadlines

## Components

### 1. Mail Configuration (`includes/mail_config.php`)
Handles email sending via PHP's built-in `mail()` function.

**Email settings:**
- From: noreply@scms.edu
- Reply-To: support@scms.edu

**Note:** If XAMPP's mail isn't configured, update these settings to use SMTP.

### 2. Notification Worker (`send_notifications.php`)
Core script that runs every 20 minutes. It:
- Sends queued notifications from the `notifications` table
- Alerts department staff about pending concerns
- Checks SLA deadlines and auto-escalates if needed

### 3. Windows Task Scheduler Setup (`setup_task_scheduler.bat`)
Registers the notification worker to run automatically every 20 minutes.

## Installation Steps

### Step 1: Create MySQL Database
Run `scms_db.sql` on your MySQL server:
```bash
mysql -u root -p < scms_db.sql
```

### Step 2: Set Up Windows Task Scheduler
1. **Right-click** `setup_task_scheduler.bat` 
2. Select **"Run as administrator"**
3. Confirm task creation

The batch file will:
- Detect your PHP installation
- Create a scheduled task to run every 20 minutes
- Log all outputs to PHP error log

**Verify installation:**
```
Control Panel > Administrative Tools > Task Scheduler
  └─ Task Scheduler Library > SCMS > Notification Worker
```

### Step 3: Configure Email (Optional but Recommended)
By default, PHP uses the local mail service. For production, configure SMTP:

Edit `includes/mail_config.php` and replace the `send_email()` function with PHPMailer or similar:

```php
// Example with PHPMailer
composer require phpmailer/phpmailer

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->Port = 587;
$mail->Username = 'your-email@gmail.com';
$mail->Password = 'your-app-password';
$mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
$mail->addAddress($to);
$mail->Subject = $subject;
$mail->Body = $message;
$mail->send();
```

## How It Works

### Student Submits a Concern
1. Student fills form on homepage
2. System creates concern record
3. Queues 2 notifications:
   - Confirmation email to **student**
   - Alert to **department staff** (academic@, finance@, or welfare@)

### Every 20 Minutes (Scheduled Task)
The worker:

1. **Processes Queue**
   - Finds all unsent notifications
   - Sends emails via `mail()`
   - Marks as `is_sent = 1`

2. **Alerts Staff About Pending "Read" Actions**
   - Finds concerns in Submitted/Routed status
   - If SLA deadline not breached, sends alert:
     ```
     🟡 [Academic] New Concern SCM-2025-ABC123
     Subject: Grade Appeal
     Urgency: High
     Waiting: 4 hours
     
     Action Required: Please review within 2 business days (SLA)
     ```
   - Staff can click dashboard link to act immediately

3. **Alerts Staff About Pending "Screen" Actions**
   - Finds concerns in Read status (already reviewed once)
   - Sends alert to screen and take action
   - Within 5 business days SLA

4. **Auto-Escalation**
   - Checks SLA deadlines
   - Auto-escalates concerns that exceed:
     - 2 days without being READ
     - 5 days without being SCREENED
   - Sends escalation emails to students

### Department Email Mapping
```
Academic Department   → academic@scms.edu
Financial Department  → finance@scms.edu
Welfare Department    → welfare@scms.edu
```

When a concern is submitted in any category, the corresponding staff email receives notifications.

## Database Tables

### notifications
```sql
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    concern_id INT,
    recipient VARCHAR(180),           -- Email address
    type ENUM('email','system'),       -- Email to student/staff, or internal alert
    subject VARCHAR(200),
    message TEXT,
    is_sent TINYINT(1) DEFAULT 0,     -- 0 = pending, 1 = sent
    sent_at DATETIME,
    created_at DATETIME DEFAULT NOW()
);
```

### Key Audit Fields in concerns
```
sla_deadline_read      -- Must be READ by this time
sla_deadline_screening -- Must be SCREENED by this time
status                 -- Submitted → Routed → Read → Screened → Resolved/Escalated
urgency                -- Low, Medium, High, Critical (affects alerting)
```

## Manual Testing

### Trigger Notifications Without Waiting 20 Minutes

**Via Dashboard:**
1. Login as admin
2. Click **"Send Notifications Now"** button
3. Check that emails were queued/sent

**Via Command Line:**
```bash
php C:\xampp\htdocs\scms\send_notifications.php
```

**Check Results:**
```bash
# View PHP error log (XAMPP)
tail -f C:\xampp\php\logs\php_error_log

# Or check application log
cat C:\xampp\htdocs\scms\logs\notification_triggers.log
```

## Troubleshooting

### "Task won't run" 
- Ensure **administrator privileges** when running `setup_task_scheduler.bat`
- Check Task Scheduler: `tasklist | findstr php`

### "Emails not sending"
- Check if PHP mail is configured: `php -i | grep "mail function"`
- XAMPP: Check `C:\xampp\sendmail\sendmail.ini`
- Switch to SMTP in `mail_config.php`

### "Department staff not getting alerts"
- Verify emails exist: Check `users` table for academic@, finance@, welfare@ entries
- Test manually: Click "Send Notifications Now" button
- Check PHP error log for mail errors

### "SLA not auto-escalating"
- Verify `SLA_READ_HOURS` and `SLA_SCREEN_HOURS` in `config.php`
- Check concern `sla_deadline_read` and `sla_deadline_screening` timestamps
- Run manual SLA check: Dashboard > "Run SLA Check"

## Configuration Variables

In `includes/config.php`:
```php
define('SLA_READ_HOURS', 48);        // 2 days
define('SLA_SCREEN_HOURS', 120);     // 5 days
```

In `includes/mail_config.php`:
```php
define('MAIL_FROM', 'noreply@scms.edu');
define('MAIL_FROM_NAME', 'SCMS - Student Concern Management System');
define('MAIL_REPLY_TO', 'support@scms.edu');
```

## Files Added/Modified

**New Files:**
- `includes/mail_config.php` - Mail configuration and sending functions
- `send_notifications.php` - Main worker script
- `admin/trigger_notifications.php` - Manual trigger endpoint
- `setup_task_scheduler.bat` - Windows Task Scheduler setup
- `NOTIFICATION_SETUP.md` - This file

**Modified Files:**
- `includes/config.php` - Added mail config include
- `index.php` - Added department staff notifications on submission
- `admin/dashboard.php` - Added "Send Notifications Now" button

## Alert Notification Flow

```
Student Submits Concern (Category: Academic)
    ↓
    ├─→ Queue email to student (confirmation)
    └─→ Queue alert to academic@scms.edu (staff notification)
    
Every 20 minutes (Windows Task Scheduler):
    ↓
    send_notifications.php runs
    ├─→ Process email queue (send to students & staff)
    ├─→ Alert staff about pending "Read" actions
    ├─→ Alert staff about pending "Screen" actions
    └─→ Auto-escalate breached SLAs
    
Staff Dashboard:
    ├─→ Sees alert badge with pending concerns
    ├─→ Can click to view concern immediately
    └─→ Status updates trigger student notifications
```

## Support

For issues or questions:
- Check error log: `C:\xampp\php\logs\php_error_log`
- Review concern audit trail: Track page shows all activity
- Test with demo accounts in login page
