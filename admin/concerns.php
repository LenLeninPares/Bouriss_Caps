<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin','staff']);
$page_title = 'All Concerns';

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

// Filters
$f_status    = $_GET['status']     ?? '';
$f_cat       = $_GET['category']   ?? '';
$f_urgency   = $_GET['urgency']    ?? '';
$f_dept      = $_GET['department'] ?? '';
$f_search    = trim($_GET['q']     ?? '');
$f_date_from = $_GET['date_from']  ?? '';
$f_date_to   = $_GET['date_to']    ?? '';

$role = $_SESSION['user_role'];
$dept = $_SESSION['user_dept'];

// Build WHERE — prefix ALL columns with c. to avoid ambiguity with users.department
$where  = [];
$params = [];

// Staff (non-admin) only see their own department's concerns
if (!in_array($role, ['superadmin', 'admin'])) {
    $where[]  = 'c.department = ?';
    $params[] = $dept;
}

if ($f_status)  { $where[] = 'c.status = ?';   $params[] = $f_status; }
if ($f_cat)     { $where[] = 'c.category = ?'; $params[] = $f_cat; }
if ($f_urgency) { $where[] = 'c.urgency = ?';  $params[] = $f_urgency; }

// Dept filter only shown to superadmin/admin
if ($f_dept && in_array($role, ['superadmin', 'admin'])) {
    $where[]  = 'c.department = ?';
    $params[] = $f_dept;
}

if ($f_search) {
    $where[]  = '(c.ticket_no LIKE ? OR c.subject LIKE ? OR c.student_name LIKE ?)';
    $params[] = "%$f_search%";
    $params[] = "%$f_search%";
    $params[] = "%$f_search%";
}
if ($f_date_from) { $where[] = 'DATE(c.created_at) >= ?'; $params[] = $f_date_from; }
if ($f_date_to)   { $where[] = 'DATE(c.created_at) <= ?'; $params[] = $f_date_to; }

$whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$cnt_stmt = db()->prepare(
    "SELECT COUNT(*) FROM concerns c LEFT JOIN users u ON c.assigned_to = u.id $whereStr"
);
$cnt_stmt->execute($params);
$total_rows  = (int)$cnt_stmt->fetchColumn();
$total_pages = (int)ceil($total_rows / $limit);

// Fetch page
$stmt = db()->prepare(
    "SELECT c.*, u.name AS staff_name
     FROM concerns c
     LEFT JOIN users u ON c.assigned_to = u.id
     $whereStr
     ORDER BY c.created_at DESC
     LIMIT $limit OFFSET $offset"
);
$stmt->execute($params);
$concerns = $stmt->fetchAll();

include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/admin_nav.php';
?>

<div class="flex justify-between items-center mb-3 flex-wrap" style="gap:.75rem;">
  <div>
    <h2 style="margin:0;">
      <?php if (!in_array($role, ['superadmin','admin'])): ?>
        <?= h($dept) ?> Department — Concerns
      <?php else: ?>
        All Concerns
      <?php endif; ?>
    </h2>
    <div class="text-muted" style="font-size:.875rem;"><?= $total_rows ?> concern(s) found</div>
  </div>
  <div class="flex gap-1 flex-wrap">
    <a href="/scms/admin/reports.php" class="btn btn-gold btn-sm"><i class="fa fa-download"></i> Export</a>
    <a href="/scms/admin/concerns.php" class="btn btn-outline btn-sm"><i class="fa fa-rotate"></i> Reset Filters</a>
  </div>
</div>

<!-- Filters -->
<div class="card mb-3">
  <div class="card-body" style="padding:1rem 1.5rem;">
    <form method="GET" class="search-bar">
      <input type="text" class="form-control" name="q"
             placeholder="Search ticket, subject, name…"
             value="<?= h($f_search) ?>">

      <select class="form-select" name="status">
        <option value="">All Statuses</option>
        <?php foreach (['Submitted','Routed','Read','Screened','Resolved','Escalated'] as $s): ?>
          <option value="<?= $s ?>" <?= $f_status === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>

      <select class="form-select" name="category">
        <option value="">All Categories</option>
        <?php foreach (['Academic','Financial','Welfare'] as $cat): ?>
          <option value="<?= $cat ?>" <?= $f_cat === $cat ? 'selected' : '' ?>><?= $cat ?></option>
        <?php endforeach; ?>
      </select>

      <select class="form-select" name="urgency">
        <option value="">All Urgency</option>
        <?php foreach (['Low','Medium','High','Critical'] as $u): ?>
          <option value="<?= $u ?>" <?= $f_urgency === $u ? 'selected' : '' ?>><?= $u ?></option>
        <?php endforeach; ?>
      </select>

      <?php if (in_array($role, ['superadmin','admin'])): ?>
      <select class="form-select" name="department">
        <option value="">All Departments</option>
        <?php foreach (['Academic','Financial','Welfare'] as $d): ?>
          <option value="<?= $d ?>" <?= $f_dept === $d ? 'selected' : '' ?>><?= $d ?></option>
        <?php endforeach; ?>
      </select>
      <?php endif; ?>

      <input type="date" class="form-control" name="date_from"
             value="<?= h($f_date_from) ?>" style="max-width:160px;" title="From date">
      <input type="date" class="form-control" name="date_to"
             value="<?= h($f_date_to) ?>"   style="max-width:160px;" title="To date">

      <button type="submit" class="btn btn-primary btn-sm">
        <i class="fa fa-search"></i> Filter
      </button>
    </form>
  </div>
</div>

<!-- Access note for staff -->
<?php if (!in_array($role, ['superadmin','admin'])): ?>
<div class="alert alert-info mb-3" style="font-size:.875rem;">
  <i class="fa fa-circle-info"></i>
  You are viewing concerns routed to the <strong><?= h($dept) ?></strong> department only.
</div>
<?php endif; ?>

<!-- Table -->
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Ticket</th>
          <th>Subject</th>
          <th>Category</th>
          <?php if (in_array($role, ['superadmin','admin'])): ?><th>Dept</th><?php endif; ?>
          <th>Urgency</th>
          <th>Status</th>
          <th>Submitted</th>
          <th>Assigned To</th>
          <th>SLA</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($concerns as $c):
          $now        = date('Y-m-d H:i:s');
          $sla_breach = false;
          $sla_msg    = '';
          if (in_array($c['status'], ['Submitted','Routed']) && $c['sla_deadline_read'] < $now) {
              $sla_breach = true;
              $sla_msg    = 'Read SLA breached';
          } elseif ($c['status'] === 'Read' && $c['sla_deadline_screening'] < $now) {
              $sla_breach = true;
              $sla_msg    = 'Screen SLA breached';
          }
        ?>
        <tr <?= $c['status'] === 'Escalated' ? 'style="background:#fff5f5;"' : '' ?>>
          <td>
            <span class="ticket-no"><?= h($c['ticket_no']) ?></span>
            <?= $c['is_anonymous']
                ? ' <i class="fa fa-user-secret text-muted" title="Anonymous" style="font-size:.8rem;"></i>'
                : '' ?>
          </td>
          <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
              title="<?= h($c['subject']) ?>"><?= h($c['subject']) ?></td>
          <td><?= h($c['category']) ?></td>
          <?php if (in_array($role, ['superadmin','admin'])): ?>
          <td><?= h($c['department']) ?></td>
          <?php endif; ?>
          <td><?= urgency_badge($c['urgency']) ?></td>
          <td><?= status_badge($c['status']) ?></td>
          <td style="white-space:nowrap;font-size:.82rem;"><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
          <td style="font-size:.82rem;">
            <?= $c['staff_name']
                ? h($c['staff_name'])
                : '<span class="text-muted">Unassigned</span>' ?>
          </td>
          <td>
            <?php if ($sla_breach): ?>
              <span style="color:var(--danger);font-size:.75rem;font-weight:600;">
                <i class="fa fa-triangle-exclamation"></i> <?= $sla_msg ?>
              </span>
            <?php elseif (in_array($c['status'], ['Submitted','Routed','Read'])): ?>
              <span style="color:var(--success);font-size:.75rem;"><i class="fa fa-check"></i> OK</span>
            <?php else: ?>
              <span class="text-muted" style="font-size:.75rem;">—</span>
            <?php endif; ?>
          </td>
          <td>
            <a href="/scms/admin/concern_view.php?id=<?= $c['id'] ?>"
               class="btn btn-primary btn-sm">
              <i class="fa fa-eye"></i> View
            </a>
          </td>
        </tr>
        <?php endforeach; ?>

        <?php if (!$concerns): ?>
        <tr>
          <td colspan="10" class="text-center text-muted" style="padding:2.5rem;">
            <i class="fa fa-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3;"></i>
            No concerns match your filters.
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($total_pages > 1): ?>
  <div style="padding:1rem 1.5rem;border-top:1px solid var(--ivory2);">
    <div class="pagination">
      <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
           class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

</div></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
