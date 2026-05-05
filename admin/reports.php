<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin','staff']);
$page_title='Reports & Export';

// Handle CSV export
if(isset($_GET['export'])&&$_GET['export']==='csv'){
    $p=db();
    $where=[]; $params=[];
    if($_GET['cat']??'')  { $where[]='category=?';   $params[]=$_GET['cat']; }
    if($_GET['dept']??'') { $where[]='department=?';  $params[]=$_GET['dept']; }
    if($_GET['status']??''){ $where[]='status=?';     $params[]=$_GET['status']; }
    if($_GET['from']??'') { $where[]='DATE(created_at)>=?'; $params[]=$_GET['from']; }
    if($_GET['to']??'')   { $where[]='DATE(created_at)<=?'; $params[]=$_GET['to']; }
    $ws=$where?'WHERE '.implode(' AND ',$where):'';
    $rows=$p->prepare("SELECT ticket_no,subject,category,department,urgency,status,is_anonymous,student_name,student_email,student_id,program,created_at,updated_at,resolution_note FROM concerns $ws ORDER BY created_at DESC");
    $rows->execute($params); $rows=$rows->fetchAll();
    header('Content-Type:text/csv'); header('Content-Disposition:attachment;filename=scms_report_'.date('Y-m-d').'.csv');
    $out=fopen('php://output','w');
    fputcsv($out,['Ticket No','Subject','Category','Department','Urgency','Status','Anonymous','Student Name','Email','Student ID','Program','Submitted','Last Updated','Resolution Note']);
    foreach($rows as $r) fputcsv($out,[$r['ticket_no'],$r['subject'],$r['category'],$r['department'],$r['urgency'],$r['status'],$r['is_anonymous']?'Yes':'No',$r['student_name'],$r['student_email'],$r['student_id'],$r['program'],$r['created_at'],$r['updated_at'],$r['resolution_note']]);
    fclose($out); exit;
}

// Handle PDF export (simple HTML→print PDF)
if(isset($_GET['export'])&&$_GET['export']==='pdf'){
    $p=db();
    $where=[]; $params=[];
    if($_GET['cat']??'')  { $where[]='category=?';   $params[]=$_GET['cat']; }
    if($_GET['dept']??'') { $where[]='department=?';  $params[]=$_GET['dept']; }
    if($_GET['status']??''){ $where[]='status=?';     $params[]=$_GET['status']; }
    if($_GET['from']??'') { $where[]='DATE(created_at)>=?'; $params[]=$_GET['from']; }
    if($_GET['to']??'')   { $where[]='DATE(created_at)<=?'; $params[]=$_GET['to']; }
    $ws=$where?'WHERE '.implode(' AND ',$where):'';
    $rows=$p->prepare("SELECT * FROM concerns $ws ORDER BY created_at DESC");
    $rows->execute($params); $rows=$rows->fetchAll();
    $total=$p->prepare("SELECT COUNT(*) FROM concerns $ws"); $total->execute($params); $total=$total->fetchColumn();
    $esc=$p->prepare("SELECT COUNT(*) FROM concerns $ws AND status='Escalated'");
    // Metrics
    $m_total=$p->query("SELECT COUNT(*) FROM concerns")->fetchColumn();
    $m_res=$p->query("SELECT COUNT(*) FROM concerns WHERE status='Resolved'")->fetchColumn();
    $m_esc=$p->query("SELECT COUNT(*) FROM concerns WHERE status='Escalated'")->fetchColumn();
    $m_rate=$m_total>0?round($m_esc/$m_total*100,1):0;
    $m_avg=$p->query("SELECT AVG(TIMESTAMPDIFF(HOUR,created_at,updated_at)) FROM concerns WHERE status='Resolved'")->fetchColumn();
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>SCMS Report</title><style>
    body{font-family:Arial,sans-serif;font-size:12px;color:#1c1c2e;} h1{color:#0f1e3c;} table{width:100%;border-collapse:collapse;margin-top:1rem;}
    th{background:#0f1e3c;color:white;padding:6px 8px;text-align:left;font-size:11px;}
    td{padding:5px 8px;border-bottom:1px solid #e2e8f0;} tr:nth-child(even){background:#f8f5ef;}
    .badge{padding:2px 8px;border-radius:10px;font-size:10px;font-weight:bold;}
    .meta{display:flex;gap:2rem;margin:1rem 0;} .meta div{text-align:center;padding:.75rem;background:#f8f5ef;border-radius:8px;min-width:100px;}
    .meta .val{font-size:1.5rem;font-weight:bold;color:#0f1e3c;} .meta .lbl{font-size:10px;color:#64748b;text-transform:uppercase;}
    @media print{body{-webkit-print-color-adjust:exact;print-color-adjust:exact;}}
    </style></head><body>';
    echo '<h1>SCMS — Concern Report</h1>';
    echo '<p>Generated: '.date('F j, Y g:i A').' &nbsp;|&nbsp; Total in filter: '.$total.' concerns</p>';
    echo '<div class="meta"><div><div class="val">'.$m_total.'</div><div class="lbl">Total</div></div><div><div class="val">'.$m_res.'</div><div class="lbl">Resolved</div></div><div><div class="val">'.$m_esc.'</div><div class="lbl">Escalated</div></div><div><div class="val">'.$m_rate.'%</div><div class="lbl">Esc. Rate</div></div><div><div class="val">'.round($m_avg??0,0).'h</div><div class="lbl">Avg Resolve</div></div></div>';
    echo '<table><thead><tr><th>Ticket</th><th>Subject</th><th>Category</th><th>Urgency</th><th>Status</th><th>Student</th><th>Submitted</th></tr></thead><tbody>';
    foreach($rows as $r){
        $uc=['Low'=>'#10b981','Medium'=>'#f59e0b','High'=>'#f97316','Critical'=>'#ef4444'];
        $sc=['Submitted'=>'#6366f1','Routed'=>'#0ea5e9','Read'=>'#8b5cf6','Screened'=>'#f59e0b','Resolved'=>'#10b981','Escalated'=>'#ef4444'];
        $uc2=$uc[$r['urgency']]??'#94a3b8'; $sc2=$sc[$r['status']]??'#94a3b8';
        echo '<tr><td><strong>'.$r['ticket_no'].'</strong></td><td>'.htmlspecialchars(substr($r['subject'],0,50)).'</td><td>'.$r['category'].'</td>';
        echo '<td><span class="badge" style="background:'.$uc2.'22;color:'.$uc2.';border:1px solid '.$uc2.'55;">'.$r['urgency'].'</span></td>';
        echo '<td><span class="badge" style="background:'.$sc2.';color:#fff;">'.$r['status'].'</span></td>';
        echo '<td>'.($r['is_anonymous']?'Anonymous':htmlspecialchars($r['student_name'])).'</td>';
        echo '<td>'.date('M d, Y',strtotime($r['created_at'])).'</td></tr>';
    }
    echo '</tbody></table><script>window.onload=()=>window.print();</script></body></html>'; exit;
}

// Report page
$p=db();
$total   =$p->query("SELECT COUNT(*) FROM concerns")->fetchColumn();
$resolved=$p->query("SELECT COUNT(*) FROM concerns WHERE status='Resolved'")->fetchColumn();
$escalated=$p->query("SELECT COUNT(*) FROM concerns WHERE status='Escalated'")->fetchColumn();
$esc_rate=$total>0?round($escalated/$total*100,1):0;
$avg=$p->query("SELECT AVG(TIMESTAMPDIFF(HOUR,created_at,updated_at)) FROM concerns WHERE status='Resolved'")->fetchColumn();
$avg=round($avg??0,1);

$by_cat=$p->query("SELECT category,COUNT(*) cnt,SUM(status='Resolved') res,SUM(status='Escalated') esc FROM concerns GROUP BY category")->fetchAll();
$by_dept=$p->query("SELECT department,COUNT(*) cnt,SUM(status='Resolved') res,SUM(status='Escalated') esc FROM concerns GROUP BY department")->fetchAll();
$by_month=$p->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym,COUNT(*) cnt FROM concerns GROUP BY ym ORDER BY ym DESC LIMIT 6")->fetchAll();

include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/admin_nav.php';
?>
<div class="flex justify-between items-center mb-3 flex-wrap" style="gap:.75rem;">
  <div><h2 style="margin:0;">Reports &amp; Export</h2><div class="text-muted" style="font-size:.875rem;">System-wide metrics and data export</div></div>
</div>

<!-- Metrics -->
<div class="stat-grid mb-3">
  <div class="stat-card"><div class="stat-icon" style="background:#e0f2fe;color:#0ea5e9;"><i class="fa fa-folder-open"></i></div><div><div class="stat-value"><?=$total?></div><div class="stat-label">Total Concerns</div></div></div>
  <div class="stat-card" style="border-left-color:#10b981;"><div class="stat-icon" style="background:#d1fae5;color:#10b981;"><i class="fa fa-circle-check"></i></div><div><div class="stat-value"><?=$resolved?></div><div class="stat-label">Resolved</div></div></div>
  <div class="stat-card" style="border-left-color:#ef4444;"><div class="stat-icon" style="background:#fee2e2;color:#ef4444;"><i class="fa fa-triangle-exclamation"></i></div><div><div class="stat-value"><?=$escalated?></div><div class="stat-label">Escalated</div></div></div>
  <div class="stat-card" style="border-left-color:<?=$esc_rate>=10?'#ef4444':'#10b981'?>;"><div class="stat-icon" style="background:<?=$esc_rate>=10?'#fee2e2':'#d1fae5'?>;color:<?=$esc_rate>=10?'#ef4444':'#10b981'?>;"><i class="fa fa-bullseye"></i></div><div><div class="stat-value"><?=$esc_rate?>%</div><div class="stat-label">Escalation Rate</div><div style="font-size:.75rem;color:<?=$esc_rate>=10?'var(--danger)':'var(--success)'?>;font-weight:600;"><?=$esc_rate>=10?'⚠ Above 10% target':'✓ Within target'?></div></div></div>
  <div class="stat-card" style="border-left-color:#6366f1;"><div class="stat-icon" style="background:#ede9fe;color:#6366f1;"><i class="fa fa-clock"></i></div><div><div class="stat-value"><?=$avg?>h</div><div class="stat-label">Avg Resolution</div></div></div>
</div>

<div class="grid-2 mb-3">
  <!-- By Category -->
  <div class="card">
    <div class="card-header"><h3><i class="fa fa-chart-pie" style="color:var(--gold);margin-right:.4rem;"></i> By Category</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Category</th><th>Total</th><th>Resolved</th><th>Escalated</th><th>Esc. Rate</th></tr></thead>
        <tbody>
          <?php foreach($by_cat as $r):
            $er=$r['cnt']>0?round($r['esc']/$r['cnt']*100,1):0; ?>
          <tr>
            <td><strong><?=h($r['category'])?></strong></td><td><?=$r['cnt']?></td><td style="color:var(--success);"><?=$r['res']?></td>
            <td style="color:var(--danger);"><?=$r['esc']?></td>
            <td><span style="color:<?=$er>=10?'var(--danger)':'var(--success)'?>;font-weight:600;"><?=$er?>%</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Monthly Volume -->
  <div class="card">
    <div class="card-header"><h3><i class="fa fa-calendar" style="color:var(--gold);margin-right:.4rem;"></i> Monthly Volume (Last 6 Months)</h3></div>
    <div class="card-body">
      <?php $max_m=max(array_column($by_month,'cnt')?:[1]); foreach($by_month as $m):
        $pct=round($m['cnt']/$max_m*100); ?>
      <div style="margin-bottom:.75rem;">
        <div class="flex justify-between" style="font-size:.85rem;margin-bottom:.2rem;"><span><?=h($m['ym'])?></span><strong><?=$m['cnt']?></strong></div>
        <div class="progress"><div class="progress-bar" style="width:<?=$pct?>%;"></div></div>
      </div>
      <?php endforeach; ?>
      <?php if(!$by_month): ?><p class="text-muted text-center">No data yet.</p><?php endif; ?>
    </div>
  </div>
</div>

<!-- Export -->
<div class="card mb-3">
  <div class="card-header"><h3><i class="fa fa-download" style="color:var(--gold);margin-right:.4rem;"></i> Export Data</h3></div>
  <div class="card-body">
    <form method="GET" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end;">
      <div>
        <label class="form-label" style="font-size:.8rem;">Category</label>
        <select class="form-select" name="cat" style="min-width:140px;">
          <option value="">All Categories</option>
          <option value="Academic">Academic</option><option value="Financial">Financial</option><option value="Welfare">Welfare</option>
        </select>
      </div>
      <div>
        <label class="form-label" style="font-size:.8rem;">Department</label>
        <select class="form-select" name="dept" style="min-width:140px;">
          <option value="">All Departments</option>
          <option value="Academic">Academic</option><option value="Financial">Financial</option><option value="Welfare">Welfare</option>
        </select>
      </div>
      <div>
        <label class="form-label" style="font-size:.8rem;">Status</label>
        <select class="form-select" name="status" style="min-width:140px;">
          <option value="">All Statuses</option>
          <?php foreach(['Submitted','Routed','Read','Screened','Resolved','Escalated'] as $s): ?>
          <option value="<?=$s?>"><?=$s?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label" style="font-size:.8rem;">From Date</label>
        <input type="date" class="form-control" name="from" style="max-width:160px;">
      </div>
      <div>
        <label class="form-label" style="font-size:.8rem;">To Date</label>
        <input type="date" class="form-control" name="to" style="max-width:160px;">
      </div>
      <div style="display:flex;gap:.5rem;align-items:flex-end;">
        <button type="submit" name="export" value="csv" class="btn btn-success"><i class="fa fa-file-csv"></i> Export CSV</button>
        <button type="submit" name="export" value="pdf" class="btn btn-primary"><i class="fa fa-file-pdf"></i> Export PDF</button>
      </div>
    </form>
    <div class="form-hint mt-1">CSV is best for data analysis. PDF opens a print-ready report in a new tab.</div>
  </div>
</div>

</div></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
