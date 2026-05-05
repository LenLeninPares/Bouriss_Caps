<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin','staff']);
check_sla();
$page_title='Dashboard';

$p=db();
$role = $_SESSION['user_role'];
$dept_filter = '';
$params = [];
if ($role !== 'superadmin' && isset($_SESSION['user_dept'])) {
    $dept_filter = ' WHERE department = ?';
    $params = [$_SESSION['user_dept']];
}

$total_stmt = $p->prepare("SELECT COUNT(*) FROM concerns".$dept_filter);
$total_stmt->execute($params);
$total = $total_stmt->fetchColumn();

$open_query = "SELECT COUNT(*) FROM concerns";
if ($dept_filter) {
  $open_query .= " WHERE department = ?";
  $open_params = [$_SESSION['user_dept']];
  $open_query .= " AND status NOT IN('Resolved','Escalated')";
} else {
  $open_query .= " WHERE status NOT IN('Resolved','Escalated')";
  $open_params = [];
}
$open_stmt = $p->prepare($open_query);
$open_stmt->execute($open_params ?? $params);
$open = $open_stmt->fetchColumn();

$resolved_query = "SELECT COUNT(*) FROM concerns";
if ($dept_filter) {
  $resolved_query .= " WHERE department = ?";
  $resolved_params = [$_SESSION['user_dept']];
  $resolved_query .= " AND status='Resolved'";
} else {
  $resolved_query .= " WHERE status='Resolved'";
  $resolved_params = [];
}
$resolved_stmt = $p->prepare($resolved_query);
$resolved_stmt->execute($resolved_params ?? $params);
$resolved = $resolved_stmt->fetchColumn();

$escalated_query = "SELECT COUNT(*) FROM concerns";
if ($dept_filter) {
  $escalated_query .= " WHERE department = ?";
  $escalated_params = [$_SESSION['user_dept']];
  $escalated_query .= " AND status='Escalated'";
} else {
  $escalated_query .= " WHERE status='Escalated'";
  $escalated_params = [];
}
$escalated_stmt = $p->prepare($escalated_query);
$escalated_stmt->execute($escalated_params ?? $params);
$escalated = $escalated_stmt->fetchColumn();
$escRate   =$total>0?round($escalated/$total*100,1):0;

// Avg response time (hours) for resolved
$avgH=$p->query("SELECT AVG(TIMESTAMPDIFF(HOUR,created_at,updated_at)) FROM concerns WHERE status='Resolved'")->fetchColumn();
$avgH=round($avgH??0,1);

// Category breakdown
$cats=$p->query("SELECT category,COUNT(*) cnt FROM concerns GROUP BY category")->fetchAll();
$catMap=[];foreach($cats as $c)$catMap[$c['category']]=$c['cnt'];

// Status breakdown
$stats=$p->query("SELECT status,COUNT(*) cnt FROM concerns GROUP BY status")->fetchAll();
$statMap=[];foreach($stats as $s)$statMap[$s['status']]=$s['cnt'];

// Recent 8 concerns
$recent=$p->query("SELECT c.*,u.name AS staff_name FROM concerns c LEFT JOIN users u ON c.assigned_to=u.id ORDER BY c.created_at DESC LIMIT 8")->fetchAll();

// Urgency breakdown
$urgs=$p->query("SELECT urgency,COUNT(*) cnt FROM concerns GROUP BY urgency")->fetchAll();
$urgMap=[];foreach($urgs as $u)$urgMap[$u['urgency']]=$u['cnt'];

// Daily submissions last 7 days
$daily=$p->query("SELECT DATE(created_at) d,COUNT(*) cnt FROM concerns WHERE created_at>=DATE_SUB(NOW(),INTERVAL 7 DAY) GROUP BY DATE(created_at) ORDER BY d")->fetchAll();

include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/admin_nav.php';
?>
<div class="flex justify-between items-center mb-3 flex-wrap" style="gap:.75rem;">
  <div><h2 style="margin:0;">Dashboard</h2><div class="text-muted" style="font-size:.875rem;"><?=date('l, F j, Y')?></div></div>
  <div class="flex gap-1 flex-wrap">
    <?php if ($_SESSION['user_role'] === 'superadmin'): ?>
      <a href="/scms/admin/sla_check.php" class="btn btn-outline btn-sm"><i class="fa fa-clock"></i> Run SLA Check</a>
    <?php endif; ?>
    <a href="/scms/admin/reports.php" class="btn btn-gold btn-sm"><i class="fa fa-download"></i> Export Reports</a>
  </div>
</div>

<!-- KPI Stats -->
<div class="stat-grid mb-3">
  <div class="stat-card">
    <div class="stat-icon" style="background:#e0f2fe;color:#0ea5e9;"><i class="fa fa-folder-open"></i></div>
    <div><div class="stat-value"><?=$total?></div><div class="stat-label">Total Concerns</div></div>
  </div>
  <div class="stat-card" style="border-left-color:#f59e0b;">
    <div class="stat-icon" style="background:#fef3c7;color:#f59e0b;"><i class="fa fa-hourglass-half"></i></div>
    <div><div class="stat-value"><?=$open?></div><div class="stat-label">Open / Active</div></div>
  </div>
  <div class="stat-card" style="border-left-color:#10b981;">
    <div class="stat-icon" style="background:#d1fae5;color:#10b981;"><i class="fa fa-circle-check"></i></div>
    <div><div class="stat-value"><?=$resolved?></div><div class="stat-label">Resolved</div></div>
  </div>
  <div class="stat-card" style="border-left-color:#ef4444;">
    <div class="stat-icon" style="background:#fee2e2;color:#ef4444;"><i class="fa fa-triangle-exclamation"></i></div>
    <div><div class="stat-value"><?=$escalated?></div><div class="stat-label">Escalated</div>
      <?php if($escRate>=10): ?>
      <div style="font-size:.75rem;color:var(--danger);font-weight:600;"><i class="fa fa-arrow-up"></i> <?=$escRate?>% rate — above target</div>
      <?php else: ?>
      <div style="font-size:.75rem;color:var(--success);font-weight:600;"><i class="fa fa-check"></i> <?=$escRate?>% — within target</div>
      <?php endif; ?>
    </div>
  </div>
  <div class="stat-card" style="border-left-color:#6366f1;">
    <div class="stat-icon" style="background:#ede9fe;color:#6366f1;"><i class="fa fa-clock"></i></div>
    <div><div class="stat-value"><?=$avgH?>h</div><div class="stat-label">Avg Resolution Time</div></div>
  </div>
  <div class="stat-card" style="border-left-color:<?=$escRate>=10?'#ef4444':'#10b981'?>;">
    <div class="stat-icon" style="background:<?=$escRate>=10?'#fee2e2':'#d1fae5'?>;color:<?=$escRate>=10?'#ef4444':'#10b981'?>;"><i class="fa fa-bullseye"></i></div>
    <div>
      <div class="stat-value"><?=$escRate?>%</div>
      <div class="stat-label">Escalation Rate</div>
      <div class="progress" style="margin-top:.4rem;"><div class="progress-bar" style="width:<?=min($escRate*10,100)?>%;background:<?=$escRate>=10?'var(--danger)':'var(--success)'?>;"></div></div>
      <div style="font-size:.72rem;color:var(--muted);">Target: &lt;10%</div>
    </div>
  </div>
</div>

<div class="grid-2 mb-3">
  <!-- Category Breakdown -->
  <div class="card">
    <div class="card-header"><h3><i class="fa fa-chart-pie" style="color:var(--gold);margin-right:.4rem;"></i> Category Breakdown</h3></div>
    <div class="card-body">
      <?php foreach(['Academic'=>['#6366f1','🎓'],'Financial'=>['#f59e0b','💰'],'Welfare'=>['#10b981','❤️']] as $cat=>[$clr,$ico]): 
        $cnt=$catMap[$cat]??0; $pct=$total>0?round($cnt/$total*100):0; ?>
      <div style="margin-bottom:1rem;">
        <div class="flex justify-between items-center mb-1">
          <span><?=$ico?> <?=$cat?></span>
          <strong><?=$cnt?> <span class="text-muted" style="font-weight:400;">(<?=$pct?>%)</span></strong>
        </div>
        <div class="progress"><div class="progress-bar" style="width:<?=$pct?>%;background:<?=$clr?>;"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Status Breakdown -->
  <div class="card">
    <div class="card-header"><h3><i class="fa fa-chart-bar" style="color:var(--gold);margin-right:.4rem;"></i> Status Breakdown</h3></div>
    <div class="card-body">
      <?php foreach(['Submitted'=>'#6366f1','Routed'=>'#0ea5e9','Read'=>'#8b5cf6','Screened'=>'#f59e0b','Resolved'=>'#10b981','Escalated'=>'#ef4444'] as $st=>$clr):
        $cnt=$statMap[$st]??0; $pct=$total>0?round($cnt/$total*100):0; ?>
      <div style="margin-bottom:.75rem;">
        <div class="flex justify-between items-center" style="margin-bottom:.2rem;">
          <span><?=status_badge($st)?></span>
          <strong><?=$cnt?></strong>
        </div>
        <div class="progress"><div class="progress-bar" style="width:<?=$pct?>%;background:<?=$clr?>;"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Urgency + Quick Actions -->
<div class="grid-2 mb-3">
  <div class="card">
    <div class="card-header"><h3><i class="fa fa-fire" style="color:var(--danger);margin-right:.4rem;"></i> Urgency Levels</h3></div>
    <div class="card-body">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
        <?php foreach(['Critical'=>['#ef4444','🔴'],'High'=>['#f97316','🟠'],'Medium'=>['#f59e0b','🟡'],'Low'=>['#10b981','🟢']] as $u=>[$c,$ico]): ?>
        <div style="text-align:center;padding:1rem;background:<?=$c?>11;border-radius:8px;border:1px solid <?=$c?>33;">
          <div style="font-size:1.5rem;"><?=$ico?></div>
          <div style="font-size:1.5rem;font-weight:700;color:<?=$c?>;font-family:'DM Serif Display',serif;"><?=$urgMap[$u]??0?></div>
          <div style="font-size:.75rem;color:var(--muted);font-weight:600;"><?=$u?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><h3><i class="fa fa-bolt" style="color:var(--gold);margin-right:.4rem;"></i> Quick Actions</h3></div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:.6rem;">
      <a href="/scms/admin/concerns.php?status=Escalated" class="btn btn-danger"><i class="fa fa-triangle-exclamation"></i> View Escalated (<?=$escalated?>)</a>
      <a href="/scms/admin/concerns.php?status=Submitted" class="btn btn-outline"><i class="fa fa-inbox"></i> New Submissions (<?=$statMap['Submitted']??0?>)</a>
      <a href="/scms/admin/concerns.php?urgency=Critical" class="btn btn-outline" style="border-color:var(--danger);color:var(--danger);"><i class="fa fa-fire"></i> Critical Concerns (<?=$urgMap['Critical']??0?>)</a>
      <a href="/scms/admin/reports.php" class="btn btn-outline"><i class="fa fa-file-csv"></i> Export CSV/PDF Report</a>
      <a href="/scms/admin/audit.php" class="btn btn-outline"><i class="fa fa-scroll"></i> View Audit Trail</a>
    </div>
  </div>
</div>

</div></div><!-- close admin-content + admin-layout -->
<script>
// 20-minute notification polling for pending concerns
(function(){
  const pollInterval = 20 * 60 * 1000; // 20 minutes in ms
  const notifiedConcerns = new Set(JSON.parse(localStorage.getItem('notifiedConcerns') || '[]'));

  function showToastNotification(concern) {
    const toastContainer = document.createElement('div');
    toastContainer.className = 'toast-notification warning';
    toastContainer.innerHTML = `
      <span class="toast-close" onclick="this.closest('.toast-notification').remove()">✕</span>
      <div class="toast-notification-title">🔔 Action Required: ${concern.ticket_no}</div>
      <div class="toast-notification-text">
        <strong>${concern.student_name}</strong><br>
        Category: ${concern.category} | Urgency: ${concern.urgency}
      </div>
      <div class="toast-notification-meta">
        Current Status: ${concern.status} • ${concern.time_remaining_text}
      </div>
      <a href="/scms/admin/concern_view.php?id=${concern.id}" class="toast-notification-link">
        View Concern →
      </a>
    `;
    document.body.appendChild(toastContainer);

    // Auto-dismiss after 5 seconds
    setTimeout(() => {
      toastContainer.style.animation = 'slideIn 0.3s ease-out reverse';
      setTimeout(() => toastContainer.remove(), 300);
    }, 5000);
  }

  function pollPendingConcerns() {
    fetch('/scms/admin/api/pending_concerns.php')
      .then(r => r.json())
      .then(concerns => {
        concerns.forEach(concern => {
          if (!notifiedConcerns.has(concern.id)) {
            showToastNotification(concern);
            notifiedConcerns.add(concern.id);
          }
        });
        localStorage.setItem('notifiedConcerns', JSON.stringify(Array.from(notifiedConcerns)));
      })
      .catch(err => console.error('Polling error:', err));
  }

  // Initial check on page load
  setTimeout(pollPendingConcerns, 1000);

  // Then poll every 20 minutes
  setInterval(pollPendingConcerns, pollInterval);
})();
</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
