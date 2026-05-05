<?php
require_once __DIR__.'/../includes/config.php';
require_auth();
$page_title='My Queue';
$p=db();

$dept=$_SESSION['user_dept'];



$unassigned=$p->prepare("SELECT * FROM concerns WHERE assigned_to IS NULL AND department=? AND status NOT IN('Resolved','Escalated') ORDER BY urgency DESC,created_at ASC");
$unassigned->execute([$dept]); $unassigned=$unassigned->fetchAll();

include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/admin_nav.php';
?>
<div class="flex justify-between items-center mb-3">
  <div><h2 style="margin:0;">My Queue</h2><div class="text-muted" style="font-size:.875rem;"><?=$dept?> Department — <?=h($_SESSION['user_name']??'')?></div></div>
</div>

<div style="display:flex;flex-direction:column;gap:1.5rem;">


  <!-- Unassigned in my dept -->
  <div class="card">
    <div class="card-header">
      <h3><i class="fa fa-inbox" style="color:var(--gold);margin-right:.4rem;"></i> My Queue (<?=count($unassigned)?>)</h3>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ticket</th><th>Subject</th><th>Urgency</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($unassigned as $c): ?>
          <tr>
            <td><span class="ticket-no"><?=h($c['ticket_no'])?></span></td>
            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?=h($c['subject'])?></td>
            <td><?=urgency_badge($c['urgency'])?></td>
            <td><?=status_badge($c['status'])?></td>
            <td style="font-size:.82rem;"><?=date('M d',strtotime($c['created_at']))?></td>
            <td><a href="/scms/admin/concern_view.php?id=<?=$c['id']?>" class="btn btn-primary btn-sm"><i class="fa fa-eye"></i> View</a></td>
          </tr>
          <?php endforeach; ?>
          <?php if(!$unassigned): ?><tr><td colspan="6" class="text-center text-muted" style="padding:2rem;">No concerns.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

</div></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
