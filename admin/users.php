<?php
require_once __DIR__.'/../includes/config.php';
require_auth(['superadmin','admin']);
$page_title='Staff Users';
$p=db(); $msg=''; $err='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $act=$_POST['action']??'';
    if($act==='add'){
        $name=trim($_POST['name']??''); $email=trim($_POST['email']??'');
        $pass=$_POST['password']??''; $role=$_POST['role']??'staff'; $dept=$_POST['department']??'Academic';
        $roles=['superadmin','admin','staff']; $depts=['Academic','Financial','Welfare','IT'];
        if(!$name||!$email||!$pass)  { $err='All fields required.'; }
        elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)) { $err='Invalid email.'; }
        elseif(!in_array($role,$roles)||!in_array($dept,$depts)) { $err='Invalid role/dept.'; }
        else{
            $hash=password_hash($pass,PASSWORD_BCRYPT);
            try{
                $p->prepare("INSERT INTO users(name,email,password,role,department)VALUES(?,?,?,?,?)")->execute([$name,$email,$hash,$role,$dept]);
                audit(0,'USER_CREATED','','',"Created user: $email");
                $msg='User created successfully.';
            } catch(\PDOException $e){ $err='Email already exists or DB error.'; }
        }
    } elseif($act==='toggle'){
        $uid=(int)($_POST['uid']??0);
        $p->prepare("UPDATE users SET is_active=NOT is_active WHERE id=?")->execute([$uid]);
        audit(0,'USER_TOGGLE','','','Toggled user #'.$uid);
        $msg='User status toggled.';
    } elseif($act==='reset_pass'){
        $uid=(int)($_POST['uid']??0); $np=trim($_POST['new_pass']??'');
        if(strlen($np)<6){ $err='Password must be at least 6 characters.'; }
        else{
            $p->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($np,PASSWORD_BCRYPT),$uid]);
            audit(0,'PASS_RESET','','','Password reset for user #'.$uid);
            $msg='Password reset successfully.';
        }
    }
}

$users=$p->query("SELECT * FROM users ORDER BY department,name")->fetchAll();
include __DIR__.'/../includes/header.php';
include __DIR__.'/../includes/admin_nav.php';
?>
<div class="flex justify-between items-center mb-3">
  <div><h2 style="margin:0;">Staff Users</h2><div class="text-muted" style="font-size:.875rem;"><?=count($users)?> users registered</div></div>
  <button class="btn btn-primary btn-sm" onclick="openModal('modal-add')"><i class="fa fa-plus"></i> Add User</button>
</div>

<?php if($msg): ?><div class="alert alert-success mb-2"><i class="fa fa-check"></i> <?=h($msg)?></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-danger mb-2"><i class="fa fa-circle-exclamation"></i> <?=h($err)?></div><?php endif; ?>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($users as $u): ?>
        <tr>
          <td style="color:var(--muted);"><?=$u['id']?></td>
          <td><strong><?=h($u['name'])?></strong></td>
          <td style="font-size:.85rem;"><?=h($u['email'])?></td>
          <td><span style="background:var(--navy);color:var(--gold2);padding:2px 8px;border-radius:4px;font-size:.75rem;font-weight:700;"><?=h($u['role'])?></span></td>
          <td><?=h($u['department'])?></td>
          <td><?=$u['is_active']?'<span style="color:var(--success);font-weight:600;"><i class="fa fa-circle-dot"></i> Active</span>':'<span style="color:var(--muted);"><i class="fa fa-circle"></i> Inactive</span>'?></td>
          <td style="font-size:.82rem;"><?=date('M d, Y',strtotime($u['created_at']))?></td>
          <td>
            <div class="flex gap-1">
              <?php if($u['id']!==$_SESSION['user_id']): ?>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="uid" value="<?=$u['id']?>">
                <button type="submit" class="btn btn-outline btn-sm" title="Toggle Active"><?=$u['is_active']?'Deactivate':'Activate'?></button>
              </form>
              <?php endif; ?>
              <button class="btn btn-outline btn-sm" onclick="document.getElementById('reset-uid').value=<?=$u['id']?>;openModal('modal-reset')"><i class="fa fa-key"></i></button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="modal-add">
  <div class="modal">
    <div class="modal-head"><h3><i class="fa fa-user-plus"></i> Add Staff User</h3><button class="modal-close"><i class="fa fa-times"></i></button></div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">Full Name <span class="req">*</span></label><input type="text" class="form-control" name="name" required></div>
        <div class="form-group"><label class="form-label">Email <span class="req">*</span></label><input type="email" class="form-control" name="email" required></div>
        <div class="form-group"><label class="form-label">Password <span class="req">*</span></label><input type="password" class="form-control" name="password" minlength="6" required></div>
        <div class="grid-2">
          <div class="form-group">
            <label class="form-label">Role</label>
            <select class="form-select" name="role">
              <option value="staff">Staff</option><option value="admin">Admin</option><option value="superadmin">Super Admin</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Department</label>
            <select class="form-select" name="department">
              <option value="Academic">Academic</option><option value="Financial">Financial</option><option value="Welfare">Welfare</option><option value="IT">IT</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-outline modal-close">Cancel</button><button type="submit" class="btn btn-primary"><i class="fa fa-user-plus"></i> Create User</button></div>
    </form>
  </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-overlay" id="modal-reset">
  <div class="modal">
    <div class="modal-head"><h3><i class="fa fa-key"></i> Reset Password</h3><button class="modal-close"><i class="fa fa-times"></i></button></div>
    <form method="POST">
      <input type="hidden" name="action" value="reset_pass">
      <input type="hidden" name="uid" id="reset-uid" value="">
      <div class="modal-body">
        <div class="form-group"><label class="form-label">New Password (min 6 chars)</label><input type="password" class="form-control" name="new_pass" minlength="6" required></div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-outline modal-close">Cancel</button><button type="submit" class="btn btn-danger"><i class="fa fa-key"></i> Reset Password</button></div>
    </form>
  </div>
</div>

</div></div>
<?php include __DIR__.'/../includes/footer.php'; ?>
