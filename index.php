<?php
session_start();
require_once __DIR__.'/includes/config.php';
$success=$error=$ticket='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $anon    = isset($_POST['is_anonymous'])?1:0;
    $name    = trim($_POST['student_name']??'');
    $email   = trim($_POST['student_email']??'');
    $sid     = trim($_POST['student_id']??'');
    $prog    = trim($_POST['program']??'');
    $cat     = $_POST['category']??'';
    $subj    = trim($_POST['subject']??'');
    $desc    = trim($_POST['description']??'');
    $urg     = $_POST['urgency']??'Medium';

    $cats=['Academic','Financial','Welfare'];
    $urgs=['Low','Medium','High','Critical'];

    if(!in_array($cat,$cats))                           $error='Invalid category.';
    elseif(!in_array($urg,$urgs))                       $error='Invalid urgency.';
    elseif(strlen($subj)<5)                             $error='Subject must be at least 5 characters.';
    elseif(strlen($desc)<20)                            $error='Description must be at least 20 characters.';
    elseif(!$anon&&empty($email))                       $error='Email is required (or submit anonymously).';
    elseif(!$anon&&!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Invalid email address.';
    else{
        $ticket_no=gen_ticket();
        $sla_r=date('Y-m-d H:i:s',strtotime('+'.SLA_READ_HOURS.' hours'));
        $sla_s=date('Y-m-d H:i:s',strtotime('+'.SLA_SCREEN_HOURS.' hours'));
        if($anon){$name='Anonymous';$email='';$sid='';$prog='';}
        $p=db();
        $p->prepare("INSERT INTO concerns(ticket_no,student_name,student_email,student_id,program,is_anonymous,category,subject,description,urgency,status,department,sla_deadline_read,sla_deadline_screening)VALUES(?,?,?,?,?,?,?,?,?,?,'Submitted',?,?,?)")
          ->execute([$ticket_no,$name,$email,$sid,$prog,$anon,$cat,$subj,$desc,$urg,$cat,$sla_r,$sla_s]);
        $cid=$p->lastInsertId();

        // Handle attachments
        if(!empty($_FILES['attachments']['name'][0])){
            $udir=UPLOAD_DIR.$ticket_no.'/';
            if(!is_dir($udir))mkdir($udir,0755,true);
            $ok_ext=['pdf','doc','docx','jpg','jpeg','png','gif','txt','xlsx','xls'];
            foreach($_FILES['attachments']['name'] as $i=>$fn){
                if($_FILES['attachments']['error'][$i]!==UPLOAD_ERR_OK)continue;
                $ext=strtolower(pathinfo($fn,PATHINFO_EXTENSION));
                if(!in_array($ext,$ok_ext)||$_FILES['attachments']['size'][$i]>5*1024*1024)continue;
                $safe=preg_replace('/[^a-zA-Z0-9._-]/','_',$fn);
                if(move_uploaded_file($_FILES['attachments']['tmp_name'][$i],$udir.$safe))
                    $p->prepare("INSERT INTO attachments(concern_id,filename,filepath,filetype,filesize)VALUES(?,?,?,?,?)")
                      ->execute([$cid,$fn,$udir.$safe,$_FILES['attachments']['type'][$i],$_FILES['attachments']['size'][$i]]);
            }
        }

        // Auto-route
        $p->prepare("UPDATE concerns SET status='Routed' WHERE id=?")->execute([$cid]);
        audit($cid,'SUBMITTED','','Submitted','Student submitted concern');
        audit($cid,'ROUTED','Submitted','Routed','Auto-routed to '.$cat.' department');

        // Route notification to department staff
        $dept_staff_email = [
            'Academic' => 'academic@scms.edu',
            'Financial' => 'finance@scms.edu',
            'Welfare' => 'welfare@scms.edu'
        ];
        if (isset($dept_staff_email[$cat])) {
            queue_notif($cid, $dept_staff_email[$cat], "New Concern $ticket_no - $cat Department",
                "A new student concern has been submitted to the $cat department.\n\n"
                . "Ticket: $ticket_no\nSubject: $subj\nUrgency: $urg\n\n"
                . "Please review this concern within 2 business days.\n\n"
                . "Dashboard: https://yourschool.edu/scms/admin/dashboard.php");
        }

        // Notify student
        if($email) queue_notif($cid,$email,"Concern $ticket_no Received",
            "Dear ".($anon?'Student':$name).",\n\nYour concern (Ticket: $ticket_no) has been submitted and routed to the $cat department.\n\nTrack: https://yourschool.edu/scms/track.php?ticket=$ticket_no\n\nExpected response: 2 business days.\n\nSCMS Team");

        $ticket=$ticket_no;
        $success='Your concern has been submitted successfully!';
    }
}
$page_title='Submit a Concern';
include 'includes/header.php';
?>
<nav class="navbar">
  <a href="/scms/" class="navbar-brand"><i class="fa-solid fa-shield-halved"></i> SCMS <span>Student Concern Management System</span></a>
  <div class="navbar-nav">
    <a href="/scms/" class="nav-link active"><i class="fa fa-pen-to-square"></i> Submit</a>
    <a href="/scms/track.php" class="nav-link"><i class="fa fa-magnifying-glass"></i> Track</a>
    <a href="/scms/admin/login.php" class="nav-link"><i class="fa fa-lock"></i> Staff Login</a>
  </div>
</nav>
<div class="main-wrap">
  <div class="page-hero">
    <div class="hero-inner">
      <h1><i class="fa-solid fa-comment-dots" style="font-size:1.8rem;margin-right:.5rem;"></i> Submit a Concern</h1>
      <p>Your voice matters. All submissions are treated with strict confidentiality and reviewed within 2 business days.</p>
    </div>
  </div>
  <div class="container content-area">
    <?php if($success): ?>
    <div class="alert alert-success mb-3">
      <i class="fa fa-circle-check fa-lg"></i>
      <div><strong><?=h($success)?></strong><br>
        Ticket: <strong class="ticket-no"><?=h($ticket)?></strong><br>
        <a href="/scms/track.php?ticket=<?=urlencode($ticket)?>" class="btn btn-outline btn-sm" style="margin-top:.5rem;display:inline-flex;"><i class="fa fa-magnifying-glass"></i> Track My Concern</a>
      </div>
    </div>
    <?php elseif($error): ?>
    <div class="alert alert-danger mb-3"><i class="fa fa-circle-exclamation"></i> <?=h($error)?></div>
    <?php endif; ?>

    <div class="grid-2" style="align-items:start;">
      <div>
        <div class="card">
          <div class="card-header"><h3><i class="fa fa-file-pen" style="color:var(--gold);margin-right:.4rem;"></i> Concern Details</h3></div>
          <div class="card-body">
            <form method="POST" enctype="multipart/form-data" data-loading="true">

              <!-- Anonymity -->
              <div class="form-group">
                <div class="anon-toggle">
                  <label class="toggle-switch">
                    <input type="checkbox" id="is_anonymous" name="is_anonymous">
                    <span class="toggle-slider"></span>
                  </label>
                  <div>
                    <div style="font-weight:600;font-size:.875rem;">Submit Anonymously</div>
                    <div style="font-size:.78rem;color:var(--muted);">Your identity will not be recorded. Email notifications unavailable.</div>
                  </div>
                </div>
              </div>

              <!-- Identity -->
              <div id="identity-fields">
                <div class="grid-2">
                  <div class="form-group">
                    <label class="form-label" for="student_name">Full Name <span class="req">*</span></label>
                    <input type="text" class="form-control" id="student_name" name="student_name" value="<?=h($_POST['student_name']??'')?>" required>
                  </div>
                  <div class="form-group">
                    <label class="form-label" for="student_id">Student ID</label>
                    <input type="text" class="form-control" id="student_id" name="student_id" value="<?=h($_POST['student_id']??'')?>">
                  </div>
                </div>
                <div class="grid-2">
                  <div class="form-group">
                    <label class="form-label" for="student_email">Email Address <span class="req">*</span></label>
                    <input type="email" class="form-control" id="student_email" name="student_email" value="<?=h($_POST['student_email']??'')?>" required>
                    <div class="form-hint">For status notifications</div>
                  </div>
                  <div class="form-group">
                    <label class="form-label" for="program">Program / Course</label>
                    <input type="text" class="form-control" id="program" name="program" value="<?=h($_POST['program']??'')?>" placeholder="e.g. BSIT, BSED">
                  </div>
                </div>
              </div>

              <!-- Subject -->
              <div class="form-group">
                <label class="form-label" for="subject">Subject <span class="req">*</span></label>
                <input type="text" class="form-control" id="subject" name="subject" value="<?=h($_POST['subject']??'')?>" maxlength="200" required>
              </div>

              <!-- Description + AI Classify -->
              <div class="form-group">
                <label class="form-label" for="description">
                  Description <span class="req">*</span>
                  <span style="font-weight:400;color:var(--muted);font-size:.78rem;margin-left:.5rem;"><i class="fa fa-robot"></i> AI auto-classification active</span>
                </label>
                <textarea class="form-control" id="description" name="description" rows="6" data-maxlength="2000" maxlength="2000" placeholder="Describe your concern in detail. The system will suggest a category and urgency level automatically." required><?=h($_POST['description']??'')?></textarea>
                <div class="form-hint"><span class="char-count">2000 characters remaining</span></div>
                <div class="ai-suggestions-box" id="ai-suggestions"></div>
              </div>

              <!-- Category & Urgency -->
              <div class="grid-2">
                <div class="form-group">
                  <label class="form-label" for="category">Category <span class="req">*</span></label>
                  <select class="form-select" id="category" name="category" required>
                    <option value="">— Select —</option>
                    <option value="Academic"  <?=($_POST['category']??'')==='Academic' ?'selected':''?>>🎓 Academic</option>
                    <option value="Financial" <?=($_POST['category']??'')==='Financial'?'selected':''?>>💰 Financial</option>
                    <option value="Welfare"   <?=($_POST['category']??'')==='Welfare'  ?'selected':''?>>❤️ Welfare</option>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label" for="urgency">Urgency Level</label>
                  <select class="form-select" id="urgency" name="urgency">
                    <option value="Low"      <?=($_POST['urgency']??'')==='Low'     ?'selected':''?>>🟢 Low</option>
                    <option value="Medium"   <?=($_POST['urgency']??'Medium')==='Medium'?'selected':''?>>🟡 Medium</option>
                    <option value="High"     <?=($_POST['urgency']??'')==='High'    ?'selected':''?>>🟠 High</option>
                    <option value="Critical" <?=($_POST['urgency']??'')==='Critical'?'selected':''?>>🔴 Critical</option>
                  </select>
                </div>
              </div>

              <!-- File Upload -->
              <div class="form-group">
                <label class="form-label">Attachments <span class="text-muted" style="font-weight:400;">(optional, max 5MB each)</span></label>
                <div class="file-drop" id="file-zone">
                  <i class="fa fa-cloud-arrow-up"></i>
                  <div style="font-weight:600;margin-bottom:.25rem;">Drop files here or click to browse</div>
                  <div class="form-hint">PDF, DOC, DOCX, JPG, PNG, TXT, XLSX accepted</div>
                  <input type="file" id="file-input" name="attachments[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.txt,.xlsx,.xls" style="display:none">
                </div>
                <div class="file-list" id="file-list"></div>
              </div>

              <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center;margin-top:.5rem;">
                <i class="fa fa-paper-plane"></i> Submit Concern
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Info Panel -->
      <div style="display:flex;flex-direction:column;gap:1rem;">
        <div class="card">
          <div class="card-header"><h3><i class="fa fa-circle-info" style="color:var(--info);margin-right:.4rem;"></i> How It Works</h3></div>
          <div class="card-body">
            <div class="tracker-steps">
              <?php foreach(['Submit','Route','Read','Screen','Resolve'] as $i=>$s): ?>
              <div class="tracker-step">
                <div class="step-dot"><?=$i+1?></div>
                <div class="step-label"><?=$s?></div>
              </div>
              <?php endforeach; ?>
            </div>
            <ul style="font-size:.875rem;line-height:2.2;color:var(--muted);padding-left:1.2rem;">
              <li>Fill out the concern form below</li>
              <li>Auto-routed to the right department</li>
              <li>Staff reads your concern within <strong style="color:var(--navy);">2 days</strong></li>
              <li>Screened &amp; action taken within <strong style="color:var(--navy);">5 days</strong></li>
              <li>Email updates at every step</li>
            </ul>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h3><i class="fa fa-folder-open" style="color:var(--gold);margin-right:.4rem;"></i> Categories Explained</h3></div>
          <div class="card-body" style="padding:1rem 1.5rem;">
            <?php foreach([
              ['🎓','Academic','Grades, enrollment, curriculum, exams, professors, transcripts'],
              ['💰','Financial','Tuition fees, payments, scholarships, billing, refunds'],
              ['❤️','Welfare','Mental health, bullying, safety, counseling, harassment']
            ] as [$ico,$cat,$ex]): ?>
            <div style="display:flex;gap:.75rem;padding:.75rem 0;border-bottom:1px solid var(--ivory2);">
              <div style="font-size:1.4rem;flex-shrink:0;line-height:1;"><?=$ico?></div>
              <div><div style="font-weight:600;font-size:.875rem;"><?=$cat?></div><div style="font-size:.8rem;color:var(--muted);"><?=$ex?></div></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="card" style="border-left:4px solid var(--gold);">
          <div class="card-body" style="display:flex;gap:.75rem;">
            <i class="fa fa-magnifying-glass" style="color:var(--gold);font-size:1.2rem;margin-top:2px;"></i>
            <div>
              <div style="font-weight:700;margin-bottom:.25rem;">Already Submitted?</div>
              <div style="font-size:.875rem;color:var(--muted);margin-bottom:.75rem;">Track the status of your existing concern using your ticket number.</div>
              <a href="/scms/track.php" class="btn btn-gold btn-sm"><i class="fa fa-magnifying-glass"></i> Track My Concern</a>
            </div>
          </div>
        </div>

        <div class="card" style="border-left:4px solid var(--danger);">
          <div class="card-body" style="display:flex;gap:.75rem;">
            <i class="fa fa-triangle-exclamation" style="color:var(--danger);font-size:1.2rem;margin-top:2px;"></i>
            <div>
              <div style="font-weight:700;margin-bottom:.25rem;">SLA Commitment</div>
              <div style="font-size:.83rem;color:var(--muted);">
                <div>📖 <strong>Read:</strong> within 2 days — or auto-escalated</div>
                <div>🔍 <strong>Screened:</strong> within 5 days — or auto-escalated</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
