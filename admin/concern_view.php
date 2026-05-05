<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin','staff']);

$id=(int)($_GET['id']??0);
if(!$id){header('Location:/scms/admin/concerns.php');exit;}

$p=db();
$load=function()use($p,$id){
    $s=$p->prepare("SELECT c.*,u.name staff_name FROM concerns c LEFT JOIN users u ON c.assigned_to=u.id WHERE c.id=?");
    $s->execute([$id]); return $s->fetch();
};
$c=$load();
if(!$c){die('Concern not found.');}

// Auto-read when staff opens concern
if(in_array($c['status'],['Submitted','Routed'])){
	$old_status=$c['status'];
	$p->prepare("UPDATE concerns SET status='Read',updated_at=NOW() WHERE id=?")->execute([$id]);
	audit($id,'AUTO_READ',$old_status,'Read','Automatically marked as read when staff viewed concern');
	if($c['student_email']&&!$c['is_anonymous'])
		queue_notif($id,$c['student_email'],"Concern {$c['ticket_no']} Now Being Reviewed","Your concern has been received and is now being reviewed by our {$c['department']} department staff.\n\nTrack: /scms/track.php?ticket={$c['ticket_no']}");
	$c=$load(); // Refresh data
}

$msg='';
$role=$_SESSION['user_role'];
$is_superadmin=($role==='superadmin');

// Superadmin can only view status of non-escalated concerns, but has full control over escalated ones
if($is_superadmin && $c['status']!=='Escalated'){
    // Superadmin: read-only view for non-escalated concerns
    $valid_next=[];
    $read_only_msg='<div class="alert alert-info mb-2"><i class="fa fa-info-circle"></i> <strong>Superadmin View:</strong> You can view all concerns but have full control only over escalated ones. The responsible department staff should handle non-escalated concerns.</div>';
}elseif($is_superadmin && $c['status']==='Escalated'){
    // Superadmin: full control for escalated concerns
    $valid_next=['Escalated'=>['Screened','Resolved']];
    $read_only_msg='';
}else{
    // Regular staff/admin: normal workflow
    $valid_next=['Submitted'=>['Routed'],'Routed'=>['Read','Escalated'],'Read'=>['Screened','Escalated'],'Screened'=>['Resolved','Escalated'],'Resolved'=>[],'Escalated'=>['Screened','Resolved']];
    $read_only_msg='';
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    $old=$c['status'];
    if($act==='status_change'){
        $ns=$_POST['new_status']??''; $note=trim($_POST['note']??'');
        if(in_array($ns,$valid_next[$old]??[])){
            if($ns==='Resolved'&&$note)
                $p->prepare("UPDATE concerns SET status=?,resolution_note=?,updated_at=NOW() WHERE id=?")->execute([$ns,$note,$id]);
            else
                $p->prepare("UPDATE concerns SET status=?,updated_at=NOW() WHERE id=?")->execute([$ns,$id]);
            audit($id,'STATUS_CHANGE',$old,$ns,$note);
            if($c['student_email']&&!$c['is_anonymous'])
                queue_notif($id,$c['student_email'],"Concern {$c['ticket_no']} Updated","Status: $old → $ns".($note?"\nNote: $note":'')."\nTrack: /scms/track.php?ticket={$c['ticket_no']}");
            $msg="Status updated to $ns.";
        }
    } elseif($act==='assign'){
        $uid=(int)($_POST['assign_user']??0);
        $p->prepare("UPDATE concerns SET assigned_to=?,updated_at=NOW() WHERE id=?")->execute([$uid?$uid:null,$id]);
        audit($id,'ASSIGNED',$c['staff_name']??'None',$uid?"User #$uid":'Unassigned','');
        $msg='Assignment updated.';
    } elseif($act==='add_note'){
        $note=trim($_POST['note']??'');
        if(strlen($note)>2){
            audit($id,'NOTE','','',$note);
            // Auto-screen when staff adds screening notes while in Read status
            if($c['status']==='Read'){
                $p->prepare("UPDATE concerns SET status='Screened',updated_at=NOW() WHERE id=?")->execute([$id]);
                audit($id,'AUTO_SCREENED','Read','Screened','Automatically marked as screened when staff submitted screening notes');
                if($c['student_email']&&!$c['is_anonymous'])
                    queue_notif($id,$c['student_email'],"Concern {$c['ticket_no']} - Next Steps","Your concern has been screened and reviewed by our {$c['department']} department staff.\n\nNext steps will be communicated soon.\n\nTrack: /scms/track.php?ticket={$c['ticket_no']}");
            }
            $msg='Note added.';
        }
    }
    $c=$load();
}

$logs=$p->prepare("SELECT * FROM audit_log WHERE concern_id=? ORDER BY created_at DESC");
$logs->execute([$id]); $logs=$logs->fetchAll();
$atts=$p->prepare("SELECT * FROM attachments WHERE concern_id=?");
$atts->execute([$id]); $atts=$atts->fetchAll();


$page_title='Concern '.$c['ticket_no'];
include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/admin_nav.php';
$ord=['Submitted'=>0,'Routed'=>1,'Read'=>2,'Screened'=>3,'Resolved'=>4,'Escalated'=>4];
$cur_ord=$ord[$c['status']]??0;
?>
<div class="flex justify-between items-center mb-3 flex-wrap" style="gap:.75rem;">
  <div>
    <a href="/scms/admin/concerns.php" style="color:var(--muted);font-size:.85rem;"><i class="fa fa-arrow-left"></i> All Concerns</a>
    <h2 style="margin:.2rem 0 0;"><?=h($c['ticket_no'])?> <?=status_badge($c['status'])?> <?=urgency_badge($c['urgency'])?></h2>
  </div>
  <div class="flex gap-1 no-print">
    <a href="/scms/track.php?ticket=<?=urlencode($c['ticket_no'])?>" target="_blank" class="btn btn-outline btn-sm"><i class="fa fa-external-link"></i> Public View</a>
    <button onclick="window.print()" class="btn btn-outline btn-sm"><i class="fa fa-print"></i> Print</button>
  </div>
</div>

<?php if($msg): ?><div class="alert alert-success mb-2"><i class="fa fa-check"></i> <?=h($msg)?></div><?php endif; ?>
<?php if(!empty($read_only_msg)): ?><?=$read_only_msg?><?php endif; ?>

<!-- Tracker -->
<div class="card mb-3">
  <div class="card-body" style="padding:1.25rem 1.5rem;">
    <div class="tracker-steps">
      <?php foreach(['Submitted','Routed','Read','Screened',$c['status']==='Escalated'?'Escalated':'Resolved'] as $i=>$s):
        $s_ord=$ord[$s]??0; $done=$s_ord<$cur_ord; $active=$s_ord===$cur_ord; ?>
      <div class="tracker-step <?=$done?'done':($active?'active':'')?>">
        <div class="step-dot"><?=$done?'<i class="fa fa-check" style="font-size:.65rem;"></i>':($i+1)?></div>
        <div class="step-label"><?=$s?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="grid-2" style="align-items:start;">
  <!-- Left -->
  <div style="display:flex;flex-direction:column;gap:1rem;">
    <div class="card">
      <div class="card-header"><h3><i class="fa fa-file-lines" style="color:var(--gold);margin-right:.4rem;"></i> Details</h3></div>
      <div class="card-body">
        <table style="width:100%;font-size:.875rem;">
          <tr><td style="color:var(--muted);width:36%;padding:.3rem 0;">Subject</td><td><strong><?=h($c['subject'])?></strong></td></tr>
          <tr><td style="color:var(--muted);padding:.3rem 0;">Category / Dept</td><td><?=h($c['category'])?> / <?=h($c['department'])?></td></tr>
          <tr><td style="color:var(--muted);padding:.3rem 0;">Urgency</td><td><?=urgency_badge($c['urgency'])?></td></tr>
          <tr><td style="color:var(--muted);padding:.3rem 0;">Anonymous</td><td><?=$c['is_anonymous']?'Yes':'No'?></td></tr>
          <?php if(!$c['is_anonymous']): ?>
          <tr><td style="color:var(--muted);padding:.3rem 0;">Student</td><td><?=h($c['student_name'])?><?=$c['student_id']?' ('.h($c['student_id']).')':''?></td></tr>
          <tr><td style="color:var(--muted);padding:.3rem 0;">Email</td><td><?=h($c['student_email'])?></td></tr>
          <tr><td style="color:var(--muted);padding:.3rem 0;">Program</td><td><?=h($c['program'])?:'-'?></td></tr>
          <?php endif; ?>
          <tr><td style="color:var(--muted);padding:.3rem 0;">Submitted</td><td><?=date('M d, Y g:i A',strtotime($c['created_at']))?></td></tr>

          <tr><td style="color:var(--muted);padding:.3rem 0;">SLA Read</td>
            <td><?php $r_ok=$c['sla_deadline_read']>date('Y-m-d H:i:s');?>
              <span style="color:<?=$r_ok?'var(--success)':'var(--danger)'?>;"><?=date('M d, g:i A',strtotime($c['sla_deadline_read']))?> <?=$r_ok?'✓':'⚠ BREACHED'?></span></td></tr>
          <tr><td style="color:var(--muted);padding:.3rem 0;">SLA Screen</td>
            <td><?php $s_ok=$c['sla_deadline_screening']>date('Y-m-d H:i:s');?>
              <span style="color:<?=$s_ok?'var(--success)':'var(--danger)'?>;"><?=date('M d, g:i A',strtotime($c['sla_deadline_screening']))?> <?=$s_ok?'✓':'⚠ BREACHED'?></span></td></tr>
        </table>
        <div style="margin-top:1rem;padding:1rem;background:var(--ivory);border-radius:var(--radius);">
          <div style="font-size:.72rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.4rem;">Description</div>
          <div style="font-size:.9rem;line-height:1.75;"><?=nl2br(h($c['description']))?></div>
        </div>
        <?php if($c['resolution_note']): ?>
        <div style="margin-top:.75rem;padding:1rem;background:#d1fae5;border-radius:var(--radius);border-left:3px solid var(--success);">
          <div style="font-size:.72rem;font-weight:700;color:var(--success);text-transform:uppercase;margin-bottom:.4rem;">Resolution Note</div>
          <div style="font-size:.9rem;"><?=nl2br(h($c['resolution_note']))?></div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if($atts): ?>
    <div class="card">
      <div class="card-header"><h3><i class="fa fa-paperclip"></i> Attachments (<?=count($atts)?>)</h3></div>
      <div class="card-body" style="padding:1rem 1.5rem;">
        <?php foreach($atts as $a): ?>
        <div class="file-item"><i class="fa fa-file"></i><span><?=h($a['filename'])?></span><small class="text-muted"><?=round($a['filesize']/1024)?>KB</small></div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

<!-- Actions (no-print) -->
    <div class="card no-print" <?=$is_superadmin && $c['status']!=='Escalated'?'style="display:none;"':''?>>
      <div class="card-header"><h3><i class="fa fa-gears" style="color:var(--gold);margin-right:.4rem;"></i> Actions</h3>
      <div class="card-body" style="display:flex;flex-direction:column;gap:1rem;">
        <?php $next=$valid_next[$c['status']]??[]; if($next): ?>
        <form method="POST">
          <input type="hidden" name="action" value="status_change">
          <div class="form-group">
            <label class="form-label">Change Status</label>
            <select class="form-select" name="new_status" required>
              <option value="">— Select —</option>
              <?php foreach($next as $ns): ?><option value="<?=$ns?>"><?=$ns?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Note <span class="text-muted" style="font-weight:400;">(shown to student on email)</span></label>
            <textarea class="form-control" name="note" rows="3" placeholder="Optional note..."></textarea>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;"><i class="fa fa-arrow-right"></i> Update Status</button>
        </form>
        <?php endif; ?>


      </div>
    </div>
  </div>

  <!-- Audit Trail -->
  <div class="card">
    <div class="card-header"><h3><i class="fa fa-clock-rotate-left" style="margin-right:.4rem;"></i> Audit Trail (<?=count($logs)?>)</h3></div>
    <div class="card-body">
      <?php if($logs): ?>
      <div class="timeline">
        <?php foreach($logs as $i=>$log): ?>
        <div class="timeline-item <?=$i===0?'active':''?>">
          <div class="timeline-action"><?=h($log['action'])?></div>
          <?php if($log['old_value']||$log['new_value']): ?>
          <div style="font-size:.8rem;margin:.15rem 0;">
            <?php if($log['old_value']): ?><span style="background:#fee2e2;color:#b91c1c;padding:1px 6px;border-radius:4px;font-size:.75rem;"><?=h($log['old_value'])?></span> → <?php endif; ?>
            <?php if($log['new_value']): ?><span style="background:#d1fae5;color:#065f46;padding:1px 6px;border-radius:4px;font-size:.75rem;"><?=h($log['new_value'])?></span><?php endif; ?>
          </div>
          <?php endif; ?>
          <?php if($log['notes']): ?><div class="timeline-actor" style="font-style:italic;">"<?=h($log['notes'])?>"</div><?php endif; ?>
          <div class="timeline-actor">By <strong><?=h($log['actor_name'])?></strong><?=$log['ip_address']?' · '.$log['ip_address']:''?></div>
          <div class="timeline-date"><?=date('M d, Y g:i:s A',strtotime($log['created_at']))?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php else: ?><p class="text-muted text-center" style="padding:2rem;">No entries yet.</p><?php endif; ?>
    </div>
  </div>
</div>

</div></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
