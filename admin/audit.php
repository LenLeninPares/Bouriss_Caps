<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin','staff']);
$page_title='Audit Trail';
$p=db();
$page=max(1,(int)($_GET['page']??1)); $limit=25; $offset=($page-1)*$limit;
$q=trim($_GET['q']??''); $date_from=$_GET['date_from']??''; $date_to=$_GET['date_to']??''; $action_f=$_GET['action_f']??'';
$where=[]; $params=[];
if($q){ $where[]='(a.action LIKE ? OR a.actor_name LIKE ? OR c.ticket_no LIKE ?)'; $params[]="%$q%"; $params[]="%$q%"; $params[]="%$q%"; }
if($date_from){ $where[]='DATE(a.created_at)>=?'; $params[]=$date_from; }
if($date_to)  { $where[]='DATE(a.created_at)<=?'; $params[]=$date_to; }
if($action_f) { $where[]='a.action=?'; $params[]=$action_f; }
$ws=$where?'WHERE '.implode(' AND ',$where):'';
$total=$p->prepare("SELECT COUNT(*) FROM audit_log a LEFT JOIN concerns c ON a.concern_id=c.id $ws");
$total->execute($params); $total=$total->fetchColumn();
$total_pages=ceil($total/$limit);
$stmt=$p->prepare("SELECT a.*,c.ticket_no FROM audit_log a LEFT JOIN concerns c ON a.concern_id=c.id $ws ORDER BY a.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params); $logs=$stmt->fetchAll();
$actions=$p->query("SELECT DISTINCT action FROM audit_log ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/admin_nav.php';
?>
<div class="flex justify-between items-center mb-3"><div><h2 style="margin:0;">Audit Trail</h2><div class="text-muted" style="font-size:.875rem;"><?=$total?> entries total</div></div></div>
<div class="card mb-3"><div class="card-body" style="padding:1rem 1.5rem;">
<form method="GET" class="search-bar">
  <input type="text" class="form-control" name="q" placeholder="Search action, actor, ticket…" value="<?=h($q)?>">
  <select class="form-select" name="action_f"><option value="">All Actions</option>
    <?php foreach($actions as $a): ?><option value="<?=$a?>" <?=$action_f===$a?'selected':''?>><?=$a?></option><?php endforeach; ?>
  </select>
  <input type="date" class="form-control" name="date_from" value="<?=h($date_from)?>" style="max-width:160px;">
  <input type="date" class="form-control" name="date_to"   value="<?=h($date_to)?>"   style="max-width:160px;">
  <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Filter</button>
</form>
</div></div>
<div class="card"><div class="table-wrap">
<table>
  <thead><tr><th>#</th><th>Timestamp</th><th>Ticket</th><th>Action</th><th>From</th><th>To</th><th>Actor</th><th>IP</th><th>Notes</th></tr></thead>
  <tbody>
    <?php foreach($logs as $l): ?>
    <tr>
      <td style="color:var(--muted);font-size:.8rem;"><?=$l['id']?></td>
      <td style="white-space:nowrap;font-size:.82rem;"><?=date('M d Y g:i A',strtotime($l['created_at']))?></td>
      <td><?=$l['ticket_no']?'<a href="/scms/admin/concern_view.php?id='.h($l['concern_id']).'" class="ticket-no">'.h($l['ticket_no']).'</a>':'<span class="text-muted">—</span>'?></td>
      <td><span style="background:var(--navy);color:var(--gold2);padding:2px 8px;border-radius:4px;font-size:.75rem;font-weight:700;"><?=h($l['action'])?></span></td>
      <td><?=$l['old_value']?'<span style="background:#fee2e2;color:#b91c1c;padding:1px 6px;border-radius:4px;font-size:.75rem;">'.h($l['old_value']).'</span>':'—'?></td>
      <td><?=$l['new_value']?'<span style="background:#d1fae5;color:#065f46;padding:1px 6px;border-radius:4px;font-size:.75rem;">'.h($l['new_value']).'</span>':'—'?></td>
      <td style="font-size:.85rem;font-weight:600;"><?=h($l['actor_name'])?></td>
      <td style="font-size:.78rem;color:var(--muted);"><?=h($l['ip_address']??'')?></td>
      <td style="font-size:.82rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?=h($l['notes']??'')?>"><?=h($l['notes']??'')?>&nbsp;</td>
    </tr>
    <?php endforeach; ?>
    <?php if(!$logs): ?><tr><td colspan="9" class="text-center text-muted" style="padding:2rem;">No audit entries found.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php if($total_pages>1): ?>
<div style="padding:1rem 1.5rem;border-top:1px solid var(--ivory2);">
  <div class="pagination">
    <?php for($i=1;$i<=$total_pages;$i++): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$i]))?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a><?php endfor; ?>
  </div>
</div>
<?php endif; ?>
</div>
</div></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
