# SCMS — Student Concern Management System
**XAMPP / PHP 7.4+ / MySQL 5.7+**

---

## 📁 Project Structure

```
scms/                          ← Place in htdocs/
├── index.php                  ← Student submission form (AI auto-classify)
├── track.php                  ← Public ticket tracker
├── scms_db.sql                ← Database schema + seed data
├── .htaccess                  ← Security rules
├── uploads/                   ← Attachment storage (auto-created)
│
├── includes/
│   ├── config.php             ← DB connection, helpers, SLA logic
│   ├── header.php             ← HTML head + opening tags
│   ├── footer.php             ← Closing HTML + JS
│   └── admin_nav.php          ← Admin sidebar + navbar
│
├── admin/
│   ├── login.php              ← Staff authentication
│   ├── logout.php             ← Session destroy
│   ├── dashboard.php          ← KPI metrics + recent concerns
│   ├── concerns.php           ← All concerns with filters/search/pagination
│   ├── concern_view.php       ← Detail view + status actions + audit trail
│   ├── my_concerns.php        ← Staff queue (dept-filtered)
│   ├── audit.php              ← Full audit trail with search
│   ├── reports.php            ← Metrics + CSV/PDF export
│   ├── users.php              ← Staff user management
│   └── sla_check.php          ← Manual SLA check trigger
│
└── assets/
    ├── css/main.css           ← Full stylesheet (academic navy/gold theme)
    └── js/main.js             ← AI classify, file drop, toggles, modals
```

---

## ⚡ Setup Instructions

### 1. Place Files
Copy the `scms/` folder to:
```
C:\xampp\htdocs\scms\
```

### 2. Import Database
1. Start Apache + MySQL in XAMPP Control Panel
2. Open **http://localhost/phpmyadmin**
3. Click **Import** → Choose `scms_db.sql` → Click **Go**

Or via command line:
```bash
mysql -u root -p < scms_db.sql
```

### 3. Configure (if needed)
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // Your MySQL username
define('DB_PASS', '');          // Your MySQL password (blank for XAMPP default)
define('DB_NAME', 'scms_db');
```

### 4. Access the System
| URL | Purpose |
|-----|---------|
| `http://localhost/scms/` | Student submission form |
| `http://localhost/scms/track.php` | Track concern by ticket |
| `http://localhost/scms/admin/login.php` | Admin login |

---

## 🔑 Default Login Credentials
> **Password for all accounts: `password`**

| Email | Role | Department |
|-------|------|------------|
| admin@scms.edu | Super Admin | All |
| academic@scms.edu | Staff | Academic |
| finance@scms.edu | Staff | Financial |
| welfare@scms.edu | Staff | Welfare |

⚠️ **Change all passwords before going live!**

---

## ✨ Features

### Student Portal (`index.php`)
- **AI Auto-Classification** — Reads description as student types; suggests Category + Urgency in real time using keyword analysis
- **Anonymous Submission** — Toggle hides identity fields; no email = no notification
- **File Attachments** — Drag-and-drop upload, up to 5MB per file; PDF, DOC, DOCX, JPG, PNG, XLSX
- **Auto-Routing** — Concern auto-routed to correct department on submission
- **Email Queuing** — Confirmation notification queued on submit

### Ticket Tracker (`track.php`)
- Visual status progress bar (Submitted → Routed → Read → Screened → Resolved/Escalated)
- Full activity timeline with timestamps
- Attachment listing

### Admin Dashboard (`admin/dashboard.php`)
- KPI cards: Total, Open, Resolved, Escalated, Escalation Rate %, Avg Resolution Time
- Category + Status progress bars
- Urgency breakdown grid
- Quick action buttons for critical items
- Recent concerns table

### Concerns List (`admin/concerns.php`)
- Filter by Status, Category, Urgency, Department, Date Range, Search
- SLA breach indicators per row
- Pagination (15 per page)
- Department restriction for staff (sees own dept only)

### Concern Detail (`admin/concern_view.php`)
- Visual workflow tracker
- Status transition (only valid next states shown)
- Assign to staff
- Internal notes (audit only)
- Resolution notes (visible to student via email)
- Full audit timeline with IP + timestamp

### SLA Enforcement
- **Read SLA**: 48 hours — if not Read, auto-escalate
- **Screening SLA**: 120 hours — if not Screened after Read, auto-escalate
- Runs on every admin page load (`check_sla()` in config.php)
- Manual trigger: `admin/sla_check.php`
- Student notified on auto-escalation

### Audit Trail (`admin/audit.php`)
- Every action logged: SUBMITTED, ROUTED, STATUS_CHANGE, ASSIGNED, NOTE, SLA_ESCALATE, LOGIN
- Records: actor name, old/new values, IP address, timestamp, notes
- Filterable by action type, date range, keyword

### Reports (`admin/reports.php`)
- System metrics dashboard
- Monthly volume chart (last 6 months)
- Breakdown by category and department with escalation rates
- **CSV Export** — filtered data download
- **PDF Export** — print-ready report with metrics header

### User Management (`admin/users.php`)
- Create staff accounts with role + department
- Activate/Deactivate accounts
- Password reset
- Roles: `superadmin`, `admin`, `staff`

---

## 🎯 Success Metric

> Track 50+ concerns with **<10% escalation rate**

The dashboard shows escalation rate in real-time with visual indicator (green = within target, red = above 10%).

---

## 🔒 Security Notes
- Passwords hashed with `password_hash()` / `PASSWORD_BCRYPT`
- All DB queries use PDO prepared statements (no SQL injection)
- All output escaped with `htmlspecialchars()`
- File upload restricted by extension + size
- PHP execution blocked in uploads folder
- Directory listing disabled via `.htaccess`

---

## 🔧 Automating SLA Checks (Optional)
For production, add a cron job to run SLA checks automatically:

```bash
# Every hour
0 * * * * php /path/to/htdocs/scms/admin/sla_check.php
```

Or create a Windows Scheduled Task pointing to:
```
C:\xampp\php\php.exe C:\xampp\htdocs\scms\admin\sla_check.php
```

---

## 📧 Email Notifications
Currently, notifications are **queued** in the `notifications` table.
To send actual emails, add this to `config.php`:

```php
// Using PHPMailer (install via composer)
function send_pending_emails() {
    $pending = db()->query("SELECT * FROM notifications WHERE is_sent=0")->fetchAll();
    foreach ($pending as $n) {
        // mail($n['recipient'], $n['subject'], $n['message']);
        // Mark as sent:
        db()->prepare("UPDATE notifications SET is_sent=1,sent_at=NOW() WHERE id=?")->execute([$n['id']]);
    }
}
```

XAMPP includes `sendmail` — configure `php.ini` for local email testing.
