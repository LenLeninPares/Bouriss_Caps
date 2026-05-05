<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$current = basename($_SERVER['PHP_SELF']);
$role    = $_SESSION['user_role'] ?? '';
$dept    = $_SESSION['user_dept'] ?? '';

// Get realtime unread SLA warnings for staff (not superadmin)
$notif_count = get_unread_notif_count();
?>
<nav class="navbar">
  <a href="/scms/admin/dashboard.php" class="navbar-brand">
    <i class="fa-solid fa-shield-halved"></i> SCMS <span>Admin Panel</span>
  </a>
  <div class="navbar-nav">
    <?php if ($role !== 'superadmin'): ?>
    <a href="#" class="nav-link bell-link" style="position:relative;" title="SLA Warnings (<?= $notif_count ?> unread)" onclick="toggleBellDropdown(event)">
      <i class="fa fa-bell <?= $notif_count > 0 ? 'bell-warning' : '' ?>"></i>
      <?php if ($notif_count > 0): ?>
      <span class="badge warning-badge" style="position:absolute;top:-5px;right:-5px;background:var(--danger);color:#fff;border-radius:10px;padding:2px 6px;font-size:.65rem;font-weight:700;min-width:18px;text-align:center;"><?= $notif_count ?></span>
      <?php endif; ?>
    </a>
    
    <!-- Bell Dropdown -->
    <div id="bell-dropdown" class="bell-dropdown">
      <div class="bell-arrow"></div>
      <div class="bell-list">
        <!-- Empty - populated by JS instantly -->
      </div>
    </div>
    <?php endif; ?>
    <span style="color:rgba(255,255,255,.6);font-size:.82rem;margin-right:.25rem;">
      <i class="fa fa-user-circle"></i> <?= h($_SESSION['user_name'] ?? '') ?>
      <span style="background:var(--gold);color:var(--navy);border-radius:10px;padding:1px 8px;font-size:.7rem;font-weight:700;margin-left:.3rem;"><?= h(ucfirst($role)) ?></span>
    </span>
    <a href="/scms/admin/logout.php" class="nav-link"><i class="fa fa-right-from-bracket"></i> Logout</a>
  </div>
</nav>
<div class="admin-layout">
<aside class="sidebar">
  <div class="sidebar-section">
    <div class="sidebar-label">Main</div>
    <a href="/scms/admin/dashboard.php"   class="sidebar-link <?= $current==='dashboard.php'  ?'active':'' ?>"><i class="fa fa-gauge-high"></i> Dashboard</a>
    <a href="/scms/admin/concerns.php"    class="sidebar-link <?= $current==='concerns.php'   ?'active':'' ?>"><i class="fa fa-list"></i> All Concerns</a>
    <a href="/scms/admin/my_concerns.php" class="sidebar-link <?= $current==='my_concerns.php'?'active':'' ?>"><i class="fa fa-inbox"></i> My Queue</a>
  </div>
  <div class="sidebar-section">
    <div class="sidebar-label">Management</div>
    <?php if ($role === 'superadmin'): ?>
    <a href="/scms/admin/audit.php"   class="sidebar-link <?= $current==='audit.php'  ?'active':'' ?>"><i class="fa fa-scroll"></i> Audit Trail</a>
    <?php endif; ?>
    <a href="/scms/admin/reports.php" class="sidebar-link <?= $current==='reports.php'?'active':'' ?>"><i class="fa fa-chart-bar"></i> Reports</a>
    <?php if (in_array($role, ['superadmin','admin'])): ?>
    <a href="/scms/admin/users.php"   class="sidebar-link <?= $current==='users.php'  ?'active':'' ?>"><i class="fa fa-users"></i> Staff Users</a>
    <?php endif; ?>
  </div>
  <div class="sidebar-section">
    <div class="sidebar-label">Quick Links</div>
    <a href="/scms/" class="sidebar-link" target="_blank"><i class="fa fa-external-link"></i> Student Portal</a>
    <a href="/scms/admin/sla_check.php" class="sidebar-link"><i class="fa fa-clock"></i> Run SLA Check</a>
  </div>
</aside>
<div class="admin-content">
