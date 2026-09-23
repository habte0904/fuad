<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg   = "";
$successmsg = "";

if (empty($_SESSION['scadmin']) || empty($_SESSION['id'])) {
    header('location:../index.php');
    exit();
}

$uid = intval($_SESSION['id']);

// Fetch current logged-in user
$cur_res      = mysqli_query($con, "SELECT * FROM users WHERE id=$uid LIMIT 1");
$current_user = mysqli_fetch_assoc($cur_res);

// Determine target user id (default to self)
$target_userid = trim($_GET['userid'] ?? ($_GET['cid'] ?? ''));
if (empty($target_userid) && isset($_POST['target_userid'])) {
    $target_userid = trim($_POST['target_userid']);
}
if (empty($target_userid) && !empty($current_user['userid'])) {
    $target_userid = $current_user['userid'];
}

// Handle password update
if (isset($_POST['submit_pwd']) || isset($_POST['submit'])) {
    $password  = trim($_POST['password']  ?? '');
    $cpassword = trim($_POST['cpassword'] ?? '');
    $target_id = trim($_POST['target_id'] ?? '');

    if (empty($password) || empty($cpassword)) {
        $errormsg = "Please enter both password and confirmation password.";
    } elseif (strlen($password) < 6) {
        $errormsg = "Password must be at least 6 characters long.";
    } elseif ($password !== $cpassword) {
        $errormsg = "Passwords do not match! Please verify and retype.";
    } else {
        $passwordhash   = md5($password);
        $escaped_target = mysqli_real_escape_string($con, $target_id);
        if (is_numeric($escaped_target) && intval($escaped_target) > 0) {
            $update_sql = "UPDATE users SET passwords='$passwordhash' WHERE id=" . intval($escaped_target);
        } else {
            $update_sql = "UPDATE users SET passwords='$passwordhash' WHERE userid='$escaped_target'";
        }
        if ($con->query($update_sql) === TRUE) {
            $successmsg = "Password has been successfully updated!";
        } else {
            $errormsg = "Failed to update password: " . $con->error;
        }
    }
}

// Fetch target user data
$target_user = null;
if (!empty($target_userid)) {
    $escaped_uid = mysqli_real_escape_string($con, $target_userid);
    $id_cond     = is_numeric($escaped_uid) ? " OR id='$escaped_uid'" : '';
    $t_res       = mysqli_query($con, "SELECT * FROM users WHERE userid='$escaped_uid'$id_cond LIMIT 1");
    if ($t_res && mysqli_num_rows($t_res) > 0) {
        $target_user = mysqli_fetch_assoc($t_res);
    }
}
if (!$target_user && $current_user) {
    $target_user   = $current_user;
    $target_userid = $current_user['userid'];
}

$isSelf      = ($target_user && $target_user['id'] == $current_user['id']);
$targetPhoto = (!empty($target_user['images']) && file_exists("includes/userimages/" . $target_user['images']))
    ? "includes/userimages/" . htmlspecialchars($target_user['images'])
    : "includes/userimages/user.png";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Security &amp; Password | FUADIMS</title>
  <meta name="description" content="Update account password - FUADIMS SC Admin">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary-teal: #008785;
      --primary-teal-dark: #006b69;
      --primary-teal-light: #e6f6f5;
      --card-radius: 14px;
      --transition-smooth: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background-color: #f4f6f9; color: #2d3748; }

    /* Hero */
    .security-hero {
      background: linear-gradient(135deg, #008785 0%, #004d4b 100%);
      border-radius: var(--card-radius); padding: 26px 30px; color: #fff;
      margin-bottom: 24px; box-shadow: 0 10px 25px -5px rgba(0,135,133,0.3);
      position: relative; overflow: hidden;
    }
    .security-hero::after {
      content: ""; position: absolute; top: -40px; right: -40px;
      width: 220px; height: 220px; background: rgba(255,255,255,0.08);
      border-radius: 50%; pointer-events: none;
    }

    /* Cards */
    .modern-card { background: #fff; border: none; border-radius: var(--card-radius); box-shadow: 0 4px 20px rgba(0,0,0,0.05); margin-bottom: 24px; overflow: hidden; transition: var(--transition-smooth); }
    .modern-card:hover { box-shadow: 0 6px 24px rgba(0,0,0,0.08); }
    .modern-card-header { background: #fff; border-bottom: 1px solid #edf2f7; padding: 18px 24px; display: flex; align-items: center; justify-content: space-between; }
    .modern-card-title { font-size: 16px; font-weight: 700; color: #1a202c; margin: 0; display: flex; align-items: center; gap: 10px; }
    .modern-card-body { padding: 28px 30px; }

    /* Target user info banner */
    .user-info-banner {
      background: linear-gradient(135deg, #f0fdf4, #e6f6f5);
      border: 1.5px solid #b2e4e2; border-radius: 12px;
      padding: 18px 20px; margin-bottom: 28px;
      display: flex; align-items: center; gap: 18px;
    }
    .user-info-banner img {
      width: 58px; height: 58px; border-radius: 50%; object-fit: cover;
      border: 3px solid #fff; box-shadow: 0 3px 10px rgba(0,135,133,0.2);
    }
    .user-info-banner .uib-name { font-weight: 700; font-size: 15px; color: #1a202c; }
    .user-info-banner .uib-meta { font-size: 13px; color: #64748b; margin-top: 2px; }

    /* Form */
    .form-group label { font-weight: 600; font-size: 13.5px; color: #4a5568; margin-bottom: 6px; display: block; }
    .form-control-custom {
      border: 1.5px solid #e2e8f0; border-radius: 10px;
      padding: 11px 14px 11px 42px; font-size: 14px; color: #2d3748;
      width: 100%; transition: var(--transition-smooth);
      background-color: #fff; font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .form-control-custom:focus { border-color: var(--primary-teal); outline: none; box-shadow: 0 0 0 3px rgba(0,135,133,0.15); }
    .form-control-custom:disabled, .form-control-custom[readonly] { background-color: #f7fafc; border-color: #edf2f7; color: #718096; cursor: not-allowed; }
    .input-icon-group { position: relative; }
    .input-icon-group .field-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #a0aec0; font-size: 14px; z-index: 2; }
    .input-icon-group .toggle-pw { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: #a0aec0; font-size: 14px; cursor: pointer; background: none; border: none; padding: 0; z-index: 2; }
    .input-icon-group .toggle-pw:hover { color: var(--primary-teal); }
    .form-control-custom.with-toggle { padding-right: 42px; }

    /* Strength bar */
    .strength-bar-wrap { margin-top: 8px; }
    .strength-bar-track { background: #e2e8f0; border-radius: 6px; height: 5px; overflow: hidden; }
    .strength-bar-fill { height: 100%; border-radius: 6px; transition: width 0.35s, background 0.35s; width: 0%; }
    .strength-label { font-size: 12px; margin-top: 5px; font-weight: 600; }

    /* Hint list */
    .pwd-hints { margin: 14px 0 0; padding: 0; list-style: none; }
    .pwd-hints li { font-size: 12.5px; color: #718096; display: flex; align-items: center; gap: 8px; margin-bottom: 5px; }
    .pwd-hints li i { font-size: 12px; }
    .pwd-hints li.ok i { color: #22c55e; }
    .pwd-hints li.fail i { color: #cbd5e0; }

    /* Buttons */
    .btn-teal { background: linear-gradient(135deg, #008785 0%, #006b69 100%); color: #fff; border: none; border-radius: 10px; padding: 12px 28px; font-weight: 700; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; transition: var(--transition-smooth); cursor: pointer; font-family: 'Plus Jakarta Sans', sans-serif; }
    .btn-teal:hover { background: linear-gradient(135deg, #006b69, #005250); color: #fff; transform: translateY(-1px); box-shadow: 0 4px 14px rgba(0,135,133,0.35); }
    .btn-outline-custom { border: 1.5px solid #cbd5e0; background: #fff; color: #4a5568; border-radius: 10px; padding: 11px 22px; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; transition: var(--transition-smooth); text-decoration: none; }
    .btn-outline-custom:hover { border-color: var(--primary-teal); color: var(--primary-teal); background: var(--primary-teal-light); }

    /* Security tips card */
    .tip-item { display: flex; align-items: flex-start; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
    .tip-item:last-child { border-bottom: none; }
    .tip-icon { width: 34px; height: 34px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px; }
    .tip-icon.green  { background: #f0fdf4; color: #16a34a; }
    .tip-icon.blue   { background: #eff6ff; color: #2563eb; }
    .tip-icon.orange { background: #fff7ed; color: #ea580c; }
    .tip-icon.purple { background: #faf5ff; color: #7c3aed; }
    .tip-text strong { font-size: 13px; font-weight: 700; color: #1a202c; display: block; }
    .tip-text span   { font-size: 12.5px; color: #64748b; }

    /* Alerts */
    .custom-alert { border-radius: 12px; padding: 14px 18px; margin-bottom: 22px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 3px 10px rgba(0,0,0,0.03); }
    .custom-alert-success { background: #f0fdf4; border-left: 5px solid #22c55e; color: #166534; }
    .custom-alert-danger  { background: #fef2f2; border-left: 5px solid #ef4444; color: #991b1b; }

    /* Self-change notice */
    .self-badge { display: inline-flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.2); border: 1px solid rgba(255,255,255,0.35); border-radius: 20px; padding: 4px 12px; font-size: 12px; font-weight: 700; }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <section class="content pt-3">
      <div class="container-fluid">

        <!-- Alerts -->
        <?php if (!empty($successmsg)): ?>
          <div class="custom-alert custom-alert-success">
            <div class="d-flex align-items-center">
              <i class="fas fa-check-circle fa-lg mr-3 text-success"></i>
              <span><strong>Success:</strong> <?php echo htmlentities($successmsg); ?></span>
            </div>
            <button type="button" class="close" onclick="this.parentElement.style.display='none';"><span>&times;</span></button>
          </div>
        <?php endif; ?>
        <?php if (!empty($errormsg)): ?>
          <div class="custom-alert custom-alert-danger">
            <div class="d-flex align-items-center">
              <i class="fas fa-exclamation-circle fa-lg mr-3 text-danger"></i>
              <span><strong>Error:</strong> <?php echo htmlentities($errormsg); ?></span>
            </div>
            <button type="button" class="close" onclick="this.parentElement.style.display='none';"><span>&times;</span></button>
          </div>
        <?php endif; ?>

        <!-- Hero Banner -->
        <div class="security-hero">
          <div class="d-flex align-items-center justify-content-between flex-wrap">
            <div class="d-flex align-items-center">
              <div style="width:52px;height:52px;border-radius:12px;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;margin-right:18px;flex-shrink:0;">
                <i class="fas fa-shield-alt fa-lg"></i>
              </div>
              <div>
                <h2 class="mb-1 font-weight-bold" style="font-size:22px;">Security &amp; Password</h2>
                <p class="mb-0 text-white-50" style="font-size:13.5px;">
                  <?php if ($isSelf): ?>
                    Updating your own account password
                  <?php else: ?>
                    Updating password for: <strong class="text-white"><?php echo htmlentities(trim(($target_user['firstname'] ?? '') . ' ' . ($target_user['lastname'] ?? ''))); ?></strong>
                  <?php endif; ?>
                </p>
              </div>
            </div>
            <div class="mt-2 mt-md-0">
              <?php if ($isSelf): ?>
                <span class="self-badge"><i class="fas fa-user-check"></i> My Account</span>
              <?php else: ?>
                <span class="self-badge"><i class="fas fa-user-cog"></i> Admin Override</span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="row">
          <!-- Left: Password Form -->
          <div class="col-lg-8">
            <div class="modern-card">
              <div class="modern-card-header">
                <h3 class="modern-card-title">
                  <i class="fas fa-key" style="color:#008785;"></i> Change Password
                </h3>
                <span class="badge badge-secondary" style="border-radius:6px;font-size:11px;">
                  <i class="fas fa-lock mr-1"></i> MD5 Hashed
                </span>
              </div>
              <div class="modern-card-body">

                <!-- Target User Banner -->
                <?php if ($target_user): ?>
                  <div class="user-info-banner">
                    <img src="<?php echo $targetPhoto; ?>" alt="User">
                    <div>
                      <div class="uib-name">
                        <?php echo htmlentities(trim(($target_user['firstname'] ?? '') . ' ' . ($target_user['lastname'] ?? '')) ?: 'Unknown User'); ?>
                        <?php if ($isSelf): ?>
                          <span class="badge badge-success ml-1" style="font-size:11px;border-radius:6px;">You</span>
                        <?php endif; ?>
                      </div>
                      <div class="uib-meta">
                        <i class="far fa-envelope mr-1"></i><?php echo htmlentities($target_user['email'] ?? ''); ?>
                        &nbsp;&bull;&nbsp;
                        <i class="fas fa-id-badge mr-1"></i><?php echo htmlentities($target_user['userid'] ?? 'N/A'); ?>
                        &nbsp;&bull;&nbsp;
                        <span class="badge badge-light" style="border-radius:6px;font-size:11px;"><?php echo htmlentities(ucfirst($target_user['userStatus'] ?? '')); ?></span>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>

                <form action="passwordUD.php<?php echo !empty($target_userid) ? '?userid='.htmlspecialchars($target_userid) : ''; ?>" method="post" id="pwdForm">
                  <input type="hidden" name="target_userid" value="<?php echo htmlentities($target_userid ?? ''); ?>">
                  <input type="hidden" name="target_id"     value="<?php echo htmlentities($target_user['id'] ?? $uid); ?>">

                  <!-- Email (read-only) -->
                  <div class="form-group">
                    <label>Email Address <span class="text-muted font-weight-normal">(Read-only)</span></label>
                    <div class="input-icon-group">
                      <i class="far fa-envelope field-icon"></i>
                      <input type="email" class="form-control-custom" value="<?php echo htmlentities($target_user['email'] ?? ''); ?>" readonly>
                    </div>
                  </div>

                  <!-- New Password -->
                  <div class="form-group">
                    <label for="password">New Password <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                      <i class="fas fa-lock field-icon"></i>
                      <input type="password" name="password" id="password" class="form-control-custom with-toggle"
                             placeholder="Enter new password" autocomplete="new-password" oninput="checkStrength(this.value)">
                      <button type="button" class="toggle-pw" onclick="togglePw('password', 'eyeIcon1')" tabindex="-1">
                        <i class="far fa-eye" id="eyeIcon1"></i>
                      </button>
                    </div>
                    <!-- Strength Bar -->
                    <div class="strength-bar-wrap" id="strengthWrap" style="display:none;">
                      <div class="strength-bar-track">
                        <div class="strength-bar-fill" id="strengthBar"></div>
                      </div>
                      <div class="strength-label" id="strengthLabel"></div>
                    </div>
                    <!-- Hint list -->
                    <ul class="pwd-hints" id="pwdHints" style="display:none;">
                      <li id="h-len" class="fail"><i class="fas fa-circle"></i> At least 6 characters</li>
                      <li id="h-upper" class="fail"><i class="fas fa-circle"></i> At least one uppercase letter</li>
                      <li id="h-num" class="fail"><i class="fas fa-circle"></i> At least one number</li>
                      <li id="h-special" class="fail"><i class="fas fa-circle"></i> At least one special character</li>
                    </ul>
                  </div>

                  <!-- Confirm Password -->
                  <div class="form-group">
                    <label for="cpassword">Confirm Password <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                      <i class="fas fa-lock field-icon"></i>
                      <input type="password" name="cpassword" id="cpassword" class="form-control-custom with-toggle"
                             placeholder="Re-enter new password" autocomplete="new-password">
                      <button type="button" class="toggle-pw" onclick="togglePw('cpassword', 'eyeIcon2')" tabindex="-1">
                        <i class="far fa-eye" id="eyeIcon2"></i>
                      </button>
                    </div>
                    <div id="matchMsg" style="font-size:12.5px;margin-top:6px;display:none;"></div>
                  </div>

                  <!-- Agree checkbox -->
                  <div class="form-group mb-0">
                    <div class="custom-control custom-checkbox">
                      <input type="checkbox" name="terms" id="termsCheck" class="custom-control-input" required>
                      <label class="custom-control-label" for="termsCheck" style="font-size:13.5px;">
                        I confirm that I want to change this account's password
                      </label>
                    </div>
                  </div>

                  <div class="d-flex align-items-center justify-content-between pt-4 mt-3 border-top">
                    <a href="profile.php" class="btn-outline-custom">
                      <i class="fas fa-arrow-left"></i> Back to Profile
                    </a>
                    <button type="submit" name="submit_pwd" class="btn-teal" id="btnSubmit">
                      <i class="fas fa-save"></i> Update Password
                    </button>
                  </div>

                </form>
              </div>
            </div>
          </div>

          <!-- Right: Security Tips -->
          <div class="col-lg-4">
            <div class="modern-card">
              <div class="modern-card-header">
                <h3 class="modern-card-title">
                  <i class="fas fa-lightbulb" style="color:#008785;"></i> Security Tips
                </h3>
              </div>
              <div class="modern-card-body p-3">
                <div class="tip-item">
                  <div class="tip-icon green"><i class="fas fa-text-height"></i></div>
                  <div class="tip-text">
                    <strong>Use a strong password</strong>
                    <span>At least 8 characters mixing uppercase, numbers and symbols.</span>
                  </div>
                </div>
                <div class="tip-item">
                  <div class="tip-icon blue"><i class="fas fa-sync-alt"></i></div>
                  <div class="tip-text">
                    <strong>Change regularly</strong>
                    <span>Update your password every 3 months to keep your account secure.</span>
                  </div>
                </div>
                <div class="tip-item">
                  <div class="tip-icon orange"><i class="fas fa-ban"></i></div>
                  <div class="tip-text">
                    <strong>Don't reuse passwords</strong>
                    <span>Avoid using the same password across multiple platforms.</span>
                  </div>
                </div>
                <div class="tip-item">
                  <div class="tip-icon purple"><i class="fas fa-user-secret"></i></div>
                  <div class="tip-text">
                    <strong>Keep it private</strong>
                    <span>Never share your password with colleagues or over email.</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Quick Actions -->
            <div class="modern-card">
              <div class="modern-card-header">
                <h3 class="modern-card-title">
                  <i class="fas fa-bolt" style="color:#008785;"></i> Quick Actions
                </h3>
              </div>
              <div class="modern-card-body p-3">
                <a href="profile.php" class="d-flex align-items-center py-2 border-bottom text-decoration-none" style="color:#2d3748;gap:12px;transition:all 0.2s;" onmouseover="this.style.color='#008785'" onmouseout="this.style.color='#2d3748'">
                  <i class="fas fa-user-edit" style="width:20px;color:#008785;"></i>
                  <span style="font-size:13.5px;font-weight:600;">Edit Profile</span>
                </a>
                <a href="index.php" class="d-flex align-items-center py-2 text-decoration-none" style="color:#2d3748;gap:12px;transition:all 0.2s;" onmouseover="this.style.color='#008785'" onmouseout="this.style.color='#2d3748'">
                  <i class="fas fa-home" style="width:20px;color:#008785;"></i>
                  <span style="font-size:13.5px;font-weight:600;">Dashboard</span>
                </a>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

  <?php include("includes/footer.php"); ?>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script>
// Toggle password visibility
function togglePw(fieldId, iconId) {
  const field = document.getElementById(fieldId);
  const icon  = document.getElementById(iconId);
  if (field.type === 'password') {
    field.type = 'text';
    icon.classList.replace('fa-eye', 'fa-eye-slash');
  } else {
    field.type = 'password';
    icon.classList.replace('fa-eye-slash', 'fa-eye');
  }
}

// Password strength checker
function checkStrength(val) {
  const wrap  = document.getElementById('strengthWrap');
  const bar   = document.getElementById('strengthBar');
  const label = document.getElementById('strengthLabel');
  const hints = document.getElementById('pwdHints');

  if (!val) { wrap.style.display = 'none'; hints.style.display = 'none'; return; }
  wrap.style.display  = 'block';
  hints.style.display = 'block';

  const hasLen     = val.length >= 6;
  const hasUpper   = /[A-Z]/.test(val);
  const hasNum     = /[0-9]/.test(val);
  const hasSpecial = /[^A-Za-z0-9]/.test(val);

  setHint('h-len',     hasLen);
  setHint('h-upper',   hasUpper);
  setHint('h-num',     hasNum);
  setHint('h-special', hasSpecial);

  const score = [hasLen, hasUpper, hasNum, hasSpecial].filter(Boolean).length;
  const levels = [
    { pct: 20,  color: '#ef4444', text: 'Very Weak' },
    { pct: 40,  color: '#f97316', text: 'Weak' },
    { pct: 65,  color: '#eab308', text: 'Fair' },
    { pct: 85,  color: '#22c55e', text: 'Strong' },
    { pct: 100, color: '#16a34a', text: 'Very Strong' },
  ];
  const lvl = levels[Math.max(0, score - 1)] || levels[0];
  bar.style.width      = lvl.pct + '%';
  bar.style.background = lvl.color;
  label.textContent    = lvl.text;
  label.style.color    = lvl.color;
}

function setHint(id, ok) {
  const el = document.getElementById(id);
  if (!el) return;
  el.className = ok ? 'ok' : 'fail';
  el.querySelector('i').className = ok ? 'fas fa-check-circle' : 'fas fa-circle';
}

// Confirm password match indicator
document.getElementById('cpassword').addEventListener('input', function() {
  const pwd  = document.getElementById('password').value;
  const msg  = document.getElementById('matchMsg');
  msg.style.display = 'block';
  if (this.value === pwd && pwd.length > 0) {
    msg.innerHTML = '<i class="fas fa-check-circle text-success mr-1"></i><span style="color:#166534;font-weight:600;">Passwords match</span>';
  } else {
    msg.innerHTML = '<i class="fas fa-times-circle text-danger mr-1"></i><span style="color:#991b1b;font-weight:600;">Passwords do not match</span>';
  }
});

// Form validation
document.getElementById('pwdForm').addEventListener('submit', function(e) {
  const pwd  = document.getElementById('password').value.trim();
  const cpwd = document.getElementById('cpassword').value.trim();
  const chk  = document.getElementById('termsCheck');
  if (!pwd || !cpwd) { e.preventDefault(); alert('Please fill in both password fields.'); return; }
  if (pwd.length < 6) { e.preventDefault(); alert('Password must be at least 6 characters.'); return; }
  if (pwd !== cpwd)   { e.preventDefault(); alert('Passwords do not match!'); return; }
  if (!chk.checked)   { e.preventDefault(); alert('Please check the confirmation checkbox.'); return; }
});
</script>
</body>
</html>
