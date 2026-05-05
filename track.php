<?php
session_start();
require_once __DIR__.'/includes/config.php';
$page_title='Track My Concern';
$concern=null; $logs=[]; $attachments=[];
$error='';

if(isset($_GET['ticket'])&&$_GET['ticket']!==''){
    $t=trim($_GET['ticket']);
    $concern=db()->prepare("SELECT * FROM concerns WHERE ticket_no=?")->execute([$t])? null:null;
    $stmt=db()->prepare("SELECT * FROM concerns WHERE ticket_no=?");
    $stmt->execute([$t]);
    $concern=$stmt->fetch();
    if($concern){
        $ls=db()->prepare("SELECT * FROM audit_log WHERE concern_id=? ORDER BY created_at ASC");
        $ls->execute([$concern['id']]);
        $logs=$ls->fetchAll();
        $as=db()->prepare("SELECT * FROM attachments WHERE concern_id=?");
        $as->execute([$concern['id']]);
        $attachments=$as->fetchAll();
    } else { $error='No concern found with that ticket number.'; }
}

include 'includes/header.php';

$statuses=['Submitted','Routed','Read','Screened','Resolved','Escalated'];
$idx=array_search($concern['status']??'',$statuses);
?>
<nav class="navbar">
  <a href="/scms/" class="navbar-brand"><i class="fa-solid fa-shield-halved"></i> SCMS <span>Student Concern Management System</span></a>
  <div class="navbar-nav">
    <a href="/scms/" class="nav-link"><i class="fa fa-pen-to-square"></i> Submit</a>
    <a href="/scms/track.php" class="nav-link active"><i class="fa fa-magnifying-glass"></i> Track</a>
    <a href="/scms/admin/login.php" class="nav-link"><i class="fa fa-lock"></i> Staff Login</a>
  </div>
</nav>
<div class="main-wrap">
  <div class="page-hero">
    <div class="hero-inner">
      <h1><i class="fa fa-magnifying-glass" style="font-size:1.8rem;margin-right:.5rem;"></i> Track My Concern</h1>
      <p>Enter your ticket number to view the current status and history of your concern.</p>
    </div>
  </div>
  <div class="container content-area">

    <!-- Search Box -->
    <div class="card mb-3" style="max-width:560px;margin:0 auto 1.5rem;">
      <div class="card-body">
        <form method="GET" style="display:flex;gap:.75rem;">
          <input type="text" class="form-control" name="ticket" placeholder="e.g. SCM-2025-AB1C2D" value="<?=h($_GET['ticket']??'')?>" required style="flex:1;">
          <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Track</button>
        </form>
        <?php if($error): ?>
        <div class="alert alert-danger mt-1" style="margin-bottom:0;"><i class="fa fa-circle-exclamation"></i> <?=h($error)?></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if($concern): ?>
    <div class="grid-2" style="align-items:start;">
      <!-- Main Info -->
      <div style="display:flex;flex-direction:column;gap:1rem;">
        <div class="card">
          <div class="card-header">
            <h3><i class="fa fa-ticket" style="color:var(--gold);margin-right:.4rem;"></i> <?=h($concern['ticket_no'])?></h3>
            <div><?=status_badge($concern['status'])?> <?=urgency_badge($concern['urgency'])?></div>
          </div>
          <div class="card-body">
            <!-- Status Tracker -->
            <?php
            $flow=['Submitted','Routed','Read','Screened',$concern['status']==='Escalated'?'Escalated':'Resolved'];
            $cur=$concern['status'];
            ?>
            <div class="tracker-steps mb-3">
              <?php foreach($flow as $i=>$s):
                $done=false; $active=false;
                $order=['Submitted'=>0,'Routed'=>1,'Read'=>2,'Screened'=>3,'Resolved'=>4,'Escalated'=>4];
                $curOrd=$order[$cur]??0; $sOrd=$order[$s]??0;
                if($sOrd<$curOrd) $done=true;
                elseif($sOrd===$curOrd) $active=true;
              ?>
              <div class="tracker-step <?=$done?'done':($active?'active':'')?>">
                <div class="step-dot"><?=$done?'<i class="fa fa-check" style="font-size:.65rem;"></i>':($i+1)?></div>
                <div class="step-label"><?=$s?></div>
              </div>
              <?php endforeach; ?>
            </div>

            <table style="width:100%;font-size:.875rem;">
              <tr><td style="color:var(--muted);padding:.3rem 0;width:38%;">Subject</td><td><strong><?=h($concern['subject'])?></strong></td></tr>
              <tr><td style="color:var(--muted);padding:.3rem 0;">Category</td><td><?=h($concern['category'])?></td></tr>
              <tr><td style="color:var(--muted);padding:.3rem 0;">Department</td><td><?=h($concern['department'])?></td></tr>
              <tr><td style="color:var(--muted);padding:.3rem 0;">Submitted</td><td><?=date('M d, Y g:i A',strtotime($concern['created_at']))?></td></tr>
              <tr><td style="color:var(--muted);padding:.3rem 0;">Anonymous</td><td><?=$concern['is_anonymous']?'<span style="color:var(--muted);">Yes</span>':'No'?></td></tr>
              <?php if($concern['is_anonymous']==0&&$concern['student_name']): ?>
              <tr><td style="color:var(--muted);padding:.3rem 0;">Name</td><td><?=h($concern['student_name'])?></td></tr>
              <?php endif; ?>
              <?php if($concern['status']==='Resolved'&&$concern['resolution_note']): ?>
              <tr><td style="color:var(--muted);padding:.3rem 0;vertical-align:top;">Resolution</td>
                  <td style="background:var(--ivory);padding:.5rem;border-radius:6px;"><?=nl2br(h($concern['resolution_note']))?></td></tr>
              <?php endif; ?>
            </table>

            <div style="margin-top:1rem;padding:1rem;background:var(--ivory);border-radius:var(--radius);">
              <div style="font-size:.8rem;font-weight:600;color:var(--muted);margin-bottom:.4rem;">DESCRIPTION</div>
              <div style="font-size:.9rem;line-height:1.7;"><?=nl2br(h($concern['description']))?></div>
            </div>
          </div>
        </div>

        <?php if($attachments): ?>
        <div class="card">
          <div class="card-header"><h3><i class="fa fa-paperclip" style="color:var(--muted);margin-right:.4rem;"></i> Attachments</h3></div>
          <div class="card-body" style="padding:1rem 1.5rem;">
            <?php foreach($attachments as $a): ?>
            <div class="file-item">
              <i class="fa fa-file"></i>
              <span><?=h($a['filename'])?></span>
              <small class="text-muted"><?=round($a['filesize']/1024,0)?>KB</small>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Audit Timeline -->
      <div class="card">
        <div class="card-header"><h3><i class="fa fa-clock-rotate-left" style="color:var(--muted);margin-right:.4rem;"></i> Activity Timeline</h3></div>
        <div class="card-body">
          <?php if($logs): ?>
          <div class="timeline">
            <?php foreach(array_reverse($logs) as $log): ?>
            <div class="timeline-item <?=$log===reset($logs)?'active':''?>">
              <div class="timeline-action"><?=h($log['action'])?></div>
              <?php if($log['old_value']||$log['new_value']): ?>
              <div style="font-size:.8rem;color:var(--muted);">
                <?php if($log['old_value']): ?><span style="background:#fee2e2;color:#b91c1c;padding:1px 6px;border-radius:4px;font-size:.75rem;"><?=h($log['old_value'])?></span> → <?php endif; ?>
                <?php if($log['new_value']): ?><span style="background:#d1fae5;color:#065f46;padding:1px 6px;border-radius:4px;font-size:.75rem;"><?=h($log['new_value'])?></span><?php endif; ?>
              </div>
              <?php endif; ?>
              <?php if($log['notes']): ?><div class="timeline-actor"><?=h($log['notes'])?></div><?php endif; ?>
              <div class="timeline-actor">By <?=h($log['actor_name'])?></div>
              <div class="timeline-date"><?=date('M d, Y g:i A',strtotime($log['created_at']))?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <p class="text-muted text-center" style="padding:2rem;">No activity recorded yet.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php if(!$concern&&!isset($_GET['ticket'])): ?>
    <div class="text-center" style="padding:3rem;color:var(--muted);">
      <i class="fa fa-ticket" style="font-size:3rem;margin-bottom:1rem;display:block;opacity:.3;"></i>
      <p>Enter your ticket number above to check your concern status.</p>
    </div>
    <?php endif; ?>

  </div>
</div>
<?php include 'includes/footer.php'; ?>
