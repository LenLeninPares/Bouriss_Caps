<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

// Already logged in → redirect
if (!empty($_SESSION['user_id'])) {
    header('Location: /scms/admin/dashboard.php');
    exit;
}

$error = '';
$email_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $email_val = $email;

    if (empty($email) || empty($pass)) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = db()->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            // Login success
            session_regenerate_id(true);
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role']  = $user['role'];
            $_SESSION['user_dept']  = $user['department'];

            // Log the login (concern_id = null for system-level actions)
            audit(0, 'LOGIN', '', '', 'Admin login: ' . $user['email']);

            header('Location: /scms/admin/dashboard.php');
            exit;
        } else {
            $error = 'Incorrect email or password. Please try again.';
        }
    }
}

$page_title = 'Staff Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Staff Login — SCMS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="/scms/assets/css/main.css">
<style>
  .login-wrap {
    min-height: 100vh;
    background: linear-gradient(135deg, #0f1e3c 0%, #243f70 60%, #1a3a5c 100%);
    display: flex; align-items: center; justify-content: center; padding: 2rem;
  }
  .login-box { width: 100%; max-width: 420px; }
  .login-logo { text-align: center; margin-bottom: 2rem; }
  .login-logo .brand { font-family: 'DM Serif Display', serif; font-size: 2.5rem; color: #c9a84c; }
  .login-logo .sub   { color: rgba(255,255,255,.6); font-size: .9rem; margin-top: .25rem; }
  .login-card { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 24px 60px rgba(0,0,0,.4); }
  .login-card-head { background: #0f1e3c; padding: 1.25rem 1.75rem; border-bottom: 1px solid rgba(255,255,255,.1); }
  .login-card-head h2 { color: #e8c96d; font-family: 'DM Serif Display', serif; font-size: 1.3rem; margin: 0; }
  .login-card-body { padding: 1.75rem; }
  .creds-box { margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid #ede9e0; font-size: .82rem; color: #64748b; line-height: 2; }
  .creds-box strong { color: #1c1c2e; }
  .back-link { text-align: center; margin-top: 1.25rem; }
  .back-link a { color: rgba(255,255,255,.5); font-size: .85rem; text-decoration: none; }
  .back-link a:hover { color: rgba(255,255,255,.8); }
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-box">

    <div class="login-logo">
      <div class="brand"><i class="fa-solid fa-shield-halved"></i> SCMS</div>
      <div class="sub">Student Concern Management System</div>
    </div>

    <div class="login-card">
      <div class="login-card-head">
        <h2><i class="fa fa-lock" style="margin-right:.5rem;font-size:1rem;"></i> Staff Login</h2>
      </div>
      <div class="login-card-body">

        <?php if ($error): ?>
        <div class="alert alert-danger" style="display:flex;align-items:center;gap:.6rem;">
          <i class="fa fa-circle-exclamation"></i>
          <span><?= h($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
          <div class="form-group">
            <label class="form-label" for="email">Email Address</label>
            <input
              type="email"
              class="form-control"
              id="email"
              name="email"
              value="<?= h($email_val) ?>"
              placeholder="yourname@scms.edu"
              autocomplete="username"
              required
              autofocus
            >
          </div>

          <div class="form-group" style="margin-bottom:1.5rem;">
            <label class="form-label" for="password">Password</label>
            <div style="position:relative;">
              <input
                type="password"
                class="form-control"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
                style="padding-right:2.8rem;"
              >
              <button type="button" id="toggle-pass"
                style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;color:#94a3b8;cursor:pointer;font-size:.95rem;"
                onclick="var p=document.getElementById('password');p.type=p.type==='password'?'text':'password';">
                <i class="fa fa-eye"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;font-size:1rem;padding:.7rem;">
            <i class="fa fa-right-to-bracket"></i> Login
          </button>
        </form>

        <div class="creds-box">
          <strong>Demo Accounts</strong><br>
          <span style="color:#0f1e3c;">admin@scms.edu</span> — Super Admin<br>
          <span style="color:#0f1e3c;">academic@scms.edu</span> — Academic Staff<br>
          <span style="color:#0f1e3c;">finance@scms.edu</span> — Finance Staff<br>
          <span style="color:#0f1e3c;">welfare@scms.edu</span> — Welfare Staff
        </div>
      </div>
    </div>

    <div class="back-link">
      <a href="/scms/"><i class="fa fa-arrow-left"></i> Back to Student Portal</a>
    </div>

  </div>
</div>
</body>
</html>
