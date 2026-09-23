<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg = "";
$successmsg = "";

if (empty($_SESSION['hoadmin']) || empty($_SESSION['id'])) { 
    header('location:../index.php');
    exit();
}

$uid = intval($_SESSION['id']);

// Fetch current logged-in user details
$cur_res = mysqli_query($con, "SELECT * FROM users WHERE id = $uid LIMIT 1");
$current_user = mysqli_fetch_assoc($cur_res);

// Determine targeted user for password change
$target_userid = trim($_GET['userid'] ?? '');
if (empty($target_userid) && isset($_POST['target_userid'])) {
    $target_userid = trim($_POST['target_userid']);
}

// If no target_userid provided, default to current user's userid
if (empty($target_userid) && !empty($current_user['userid'])) {
    $target_userid = $current_user['userid'];
}

// Password update processing
if (isset($_POST['submit_pwd'])) {
    $password = trim($_POST['password'] ?? '');
    $cpassword = trim($_POST['cpassword'] ?? '');
    $target_id = trim($_POST['target_id'] ?? '');

    if (empty($password) || empty($cpassword)) {
        $errormsg = "Please enter both password and confirmation password.";
    } elseif (strlen($password) < 6) {
        $errormsg = "Password must be at least 6 characters long.";
    } elseif ($password !== $cpassword) {
        $errormsg = "Passwords do not match! Please verify and retype.";
    } else {
        $passwordhash = md5($password);
        $escaped_target = mysqli_real_escape_string($con, $target_id);

        // Update by userid; only match numeric id column if value is purely numeric
        $id_clause = is_numeric($escaped_target) ? " OR id = '$escaped_target'" : '';
        $update_sql = "UPDATE users SET passwords = '$passwordhash' WHERE userid = '$escaped_target'$id_clause";
        if ($con->query($update_sql) === TRUE && $con->affected_rows >= 0) {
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
    $id_cond = is_numeric($escaped_uid) ? " OR id = '$escaped_uid'" : '';
    $t_res = mysqli_query($con, "SELECT * FROM users WHERE userid = '$escaped_uid'$id_cond LIMIT 1");
    if ($t_res && mysqli_num_rows($t_res) > 0) {
        $target_user = mysqli_fetch_assoc($t_res);
    }
}

// Fallback to current user if target not found
if (!$target_user && $current_user) {
    $target_user = $current_user;
    $target_userid = $current_user['userid'];
}

// Fetch list of users for quick selector (Limit 150)
$user_list = [];
$ul_res = mysqli_query($con, "SELECT id, userid, firstname, lastname, email, userStatus FROM users ORDER BY firstname ASC LIMIT 150");
if ($ul_res) {
    while ($ur = mysqli_fetch_assoc($ul_res)) {
        $user_list[] = $ur;
    }
}

$isSelf = ($target_user && $target_user['id'] == $current_user['id']);
$targetPhoto = (!empty($target_user['images']) && file_exists("includes/userimages/" . $target_user['images']))
    ? "includes/userimages/" . htmlspecialchars($target_user['images'])
    : "includes/userimages/user.png";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Security & Password Management | FUADIMS Super Admin</title>

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <!-- AdminLTE core -->
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">

  <style>
    :root {
      --primary-teal: #008785;
      --primary-teal-dark: #006b69;
      --primary-teal-light: #e6f6f5;
      --accent-green: #28a745;
      --accent-blue: #007bff;
      --card-radius: 14px;
      --transition-smooth: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif !important;
      background-color: #f4f6f9;
      color: #2d3748;
    }

    .security-hero {
      background: linear-gradient(135deg, #008785 0%, #004d4b 100%);
      border-radius: var(--card-radius);
      padding: 26px 30px;
      color: #ffffff;
      margin-bottom: 24px;
      box-shadow: 0 10px 25px -5px rgba(0, 135, 133, 0.3);
      position: relative;
      overflow: hidden;
    }

    .security-hero::after {
      content: "";
      position: absolute;
      top: -40px;
      right: -40px;
      width: 220px;
      height: 220px;
      background: rgba(255, 255, 255, 0.08);
      border-radius: 50%;
      pointer-events: none;
    }

    .modern-card {
      background: #ffffff;
      border: none;
      border-radius: var(--card-radius);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
      margin-bottom: 24px;
      overflow: hidden;
      transition: var(--transition-smooth);
    }

    .modern-card:hover {
      box-shadow: 0 6px 24px rgba(0, 0, 0, 0.08);
    }

    .modern-card-header {
      background: #ffffff;
      border-bottom: 1px solid #edf2f7;
      padding: 18px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .modern-card-title {
      font-size: 16px;
      font-weight: 700;
      color: #1a202c;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .modern-card-body {
      padding: 24px;
    }

    /* Form Controls */
    .form-group label {
      font-weight: 600;
      font-size: 13.5px;
      color: #4a5568;
      margin-bottom: 6px;
      display: block;
    }

    .form-control-custom {
      border: 1.5px solid #e2e8f0;
      border-radius: 10px;
      padding: 11px 14px;
      font-size: 14px;
      color: #2d3748;
      width: 100%;
      transition: var(--transition-smooth);
      background-color: #ffffff;
    }

    .form-control-custom:focus {
      border-color: var(--primary-teal);
      outline: none;
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
    }

    .password-wrapper {
      position: relative;
    }

    .password-wrapper input {
      padding-right: 46px;
      padding-left: 40px;
    }

    .password-icon-left {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: #a0aec0;
      font-size: 14px;
      pointer-events: none;
      z-index: 2;
    }

    .password-toggle-btn {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: #718096;
      cursor: pointer;
      padding: 6px;
      font-size: 15px;
      transition: var(--transition-smooth);
      z-index: 2;
    }

    .password-toggle-btn:hover {
      color: var(--primary-teal);
    }

    /* Strength Meter */
    .strength-meter {
      height: 6px;
      width: 100%;
      background: #e2e8f0;
      border-radius: 4px;
      margin-top: 8px;
      overflow: hidden;
    }

    .strength-bar {
      height: 100%;
      width: 0%;
      transition: width 0.3s ease, background-color 0.3s ease;
      border-radius: 4px;
    }

    /* Buttons */
    .btn-teal {
      background: linear-gradient(135deg, #008785 0%, #006b69 100%);
      color: #ffffff;
      border: none;
      border-radius: 10px;
      padding: 11px 24px;
      font-weight: 600;
      font-size: 14.5px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: var(--transition-smooth);
      cursor: pointer;
    }

    .btn-teal:hover {
      background: linear-gradient(135deg, #006b69 0%, #005250 100%);
      color: #ffffff;
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(0, 135, 133, 0.35);
    }

    .btn-secondary-custom {
      border: 1.5px solid #cbd5e0;
      background: #ffffff;
      color: #4a5568;
      border-radius: 10px;
      padding: 8px 16px;
      font-weight: 600;
      font-size: 13px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: var(--transition-smooth);
      cursor: pointer;
    }

    .btn-secondary-custom:hover {
      border-color: var(--primary-teal);
      color: var(--primary-teal);
      background: var(--primary-teal-light);
    }

    /* Search & Selector Box */
    .user-search-box {
      background: #ffffff;
      border-radius: var(--card-radius);
      padding: 16px 20px;
      box-shadow: 0 2px 12px rgba(0,0,0,0.04);
      margin-bottom: 24px;
      border: 1px solid #e2e8f0;
    }

    /* User Target Preview Card */
    .target-user-card {
      background: #f8fafc;
      border: 1.5px solid #e2e8f0;
      border-radius: 12px;
      padding: 16px;
      display: flex;
      align-items: center;
      gap: 16px;
      margin-bottom: 22px;
    }

    .target-avatar {
      width: 58px;
      height: 58px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid #ffffff;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      flex-shrink: 0;
    }

    /* Custom Alerts */
    .custom-alert {
      border-radius: 12px;
      padding: 14px 18px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 3px 10px rgba(0,0,0,0.03);
    }
    .custom-alert-success {
      background: #f0fdf4;
      border-left: 5px solid #22c55e;
      color: #166534;
    }
    .custom-alert-danger {
      background: #fef2f2;
      border-left: 5px solid #ef4444;
      color: #991b1b;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Header Navbar -->
  <?php include("includes/header.php"); ?>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php"); ?>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <section class="content pt-3">
      <div class="container-fluid">

        <!-- Notification Alerts -->
        <?php if (!empty($successmsg)): ?>
          <div class="custom-alert custom-alert-success">
            <div class="d-flex align-items-center">
              <i class="fas fa-check-circle fa-lg mr-3 text-success"></i>
              <span><strong>Success:</strong> <?php echo htmlentities($successmsg); ?></span>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" onclick="this.parentElement.style.display='none';">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>

        <?php if (!empty($errormsg)): ?>
          <div class="custom-alert custom-alert-danger">
            <div class="d-flex align-items-center">
              <i class="fas fa-exclamation-circle fa-lg mr-3 text-danger"></i>
              <span><strong>Error:</strong> <?php echo htmlentities($errormsg); ?></span>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" onclick="this.parentElement.style.display='none';">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>

        <!-- Hero Header -->
        <div class="security-hero">
          <div class="row align-items-center">
            <div class="col-lg-8">
              <div class="d-flex align-items-center gap-3 mb-2">
                <span class="badge badge-light px-3 py-1 text-teal" style="color: #008785; font-size: 12px; font-weight: 700; border-radius: 20px;">
                  <i class="fas fa-shield-alt mr-1"></i> Security Center
                </span>
                <span class="text-white-50" style="font-size: 13px;">Super Admin Credentials & User Access</span>
              </div>
              <h2 class="font-weight-bold mb-1" style="font-size: 26px;">Password Management</h2>
              <p class="mb-0 text-white-50" style="font-size: 14px;">
                Reset or change system user passwords securely. Update your own password or reset credentials for subordinate users.
              </p>
            </div>
            <div class="col-lg-4 text-lg-right mt-3 mt-lg-0">
              <a href="profile.php" class="btn btn-light shadow-sm" style="border-radius: 10px; font-weight: 600; font-size: 13.5px; color: #008785;">
                <i class="fas fa-user mr-1"></i> View Profile
              </a>
            </div>
          </div>
        </div>

        <!-- User Quick-Search & Selector Bar -->
        <div class="user-search-box">
          <form action="password.php" method="get" class="row align-items-center">
            <div class="col-md-5 mb-2 mb-md-0">
              <label class="font-weight-bold text-dark mb-1" style="font-size: 13px;">
                <i class="fas fa-search text-teal mr-1" style="color: #008785;"></i> Select User to Reset Password:
              </label>
              <select name="userid" class="form-control-custom" onchange="this.form.submit()">
                <option value="<?php echo htmlentities($current_user['userid']); ?>">
                  ⭐ My Account (<?php echo htmlentities($current_user['firstname'] . ' ' . $current_user['lastname']); ?> - <?php echo htmlentities($current_user['userid']); ?>)
                </option>
                <optgroup label="All System Users">
                  <?php foreach ($user_list as $u): ?>
                    <?php if ($u['userid'] !== $current_user['userid']): ?>
                      <option value="<?php echo htmlentities($u['userid']); ?>" <?php echo ($target_user && $target_user['userid'] === $u['userid']) ? 'selected' : ''; ?>>
                        <?php echo htmlentities($u['firstname'] . ' ' . $u['lastname']); ?> &bull; <?php echo htmlentities($u['userid']); ?> (<?php echo strtoupper($u['userStatus']); ?>)
                      </option>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </optgroup>
              </select>
            </div>

            <div class="col-md-4 mb-2 mb-md-0">
              <label class="font-weight-bold text-dark mb-1" style="font-size: 13px;">
                Or Search by Exact User ID:
              </label>
              <div class="input-group">
                <input type="text" name="userid" class="form-control-custom" placeholder="e.g. UID00109 or WU00113" value="<?php echo htmlentities($target_userid); ?>" style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                <div class="input-group-append">
                  <button type="submit" class="btn btn-teal" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                    <i class="fas fa-arrow-right"></i>
                  </button>
                </div>
              </div>
            </div>

            <div class="col-md-3 text-md-right mt-2 mt-md-0">
              <?php if (!$isSelf): ?>
                <a href="password.php" class="btn btn-secondary-custom">
                  <i class="fas fa-undo mr-1"></i> Switch to My Password
                </a>
              <?php else: ?>
                <span class="badge badge-success px-3 py-2" style="font-size: 12px; border-radius: 8px;">
                  <i class="fas fa-user-check mr-1"></i> Changing Own Password
                </span>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <div class="row">
          <!-- Password Reset Card -->
          <div class="col-lg-7 col-md-8">
            <div class="modern-card">
              <div class="modern-card-header">
                <h3 class="modern-card-title">
                  <i class="fas fa-key" style="color: #008785;"></i>
                  <?php echo $isSelf ? 'Update Your Password' : 'Reset Password for ' . htmlentities($target_user['firstname'] ?? 'User'); ?>
                </h3>
                <span class="badge <?php echo $isSelf ? 'badge-primary' : 'badge-warning text-dark'; ?>" style="border-radius: 6px; font-size: 11px;">
                  <?php echo $isSelf ? 'Self Account' : 'Admin Override'; ?>
                </span>
              </div>
              <div class="modern-card-body">

                <!-- Target User Preview Banner -->
                <?php if ($target_user): ?>
                  <div class="target-user-card">
                    <img src="<?php echo $targetPhoto; ?>" alt="User Avatar" class="target-avatar">
                    <div style="flex-grow: 1;">
                      <div class="d-flex align-items-center justify-content-between">
                        <h5 class="mb-1 font-weight-bold text-dark" style="font-size: 16px;">
                          <?php echo htmlentities(trim(($target_user['firstname'] ?? '') . ' ' . ($target_user['lastname'] ?? ''))); ?>
                        </h5>
                        <span class="badge badge-info px-2 py-1" style="border-radius: 6px; font-size: 11px;">
                          <?php echo strtoupper($target_user['userStatus'] ?? 'USER'); ?>
                        </span>
                      </div>
                      <p class="mb-0 text-muted" style="font-size: 13px;">
                        <i class="far fa-envelope mr-1"></i> <?php echo htmlentities($target_user['email'] ?? 'No email'); ?> &nbsp;&bull;&nbsp;
                        <i class="fas fa-id-card mr-1"></i> ID: <strong><?php echo htmlentities($target_user['userid'] ?? 'N/A'); ?></strong>
                      </p>
                    </div>
                  </div>
                <?php endif; ?>

                <form action="password.php" method="post" id="changePasswordForm">
                  <input type="hidden" name="target_id" value="<?php echo htmlentities($target_user['userid'] ?? $target_user['id'] ?? ''); ?>">
                  <input type="hidden" name="target_userid" value="<?php echo htmlentities($target_userid); ?>">

                  <!-- Target Email (Read-only) -->
                  <div class="form-group mb-3">
                    <label>Account Email</label>
                    <div class="input-icon-group" style="position: relative;">
                      <i class="far fa-envelope" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #a0aec0;"></i>
                      <input type="text" class="form-control-custom" value="<?php echo htmlentities($target_user['email'] ?? ''); ?>" readonly style="padding-left: 40px; background-color: #f8fafc;">
                    </div>
                  </div>

                  <!-- New Password -->
                  <div class="form-group mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <label for="password" class="mb-0">New Password <span class="text-danger">*</span></label>
                      <button type="button" class="btn btn-sm btn-link text-teal p-0 font-weight-bold" style="color: #008785; font-size: 12.5px; text-decoration: none;" onclick="generateStrongPassword()">
                        <i class="fas fa-magic mr-1"></i> Generate Password
                      </button>
                    </div>
                    <div class="password-wrapper">
                      <i class="fas fa-lock password-icon-left"></i>
                      <input type="password" name="password" id="password" class="form-control-custom" placeholder="Enter new password (min. 6 characters)" required oninput="evaluateStrength(this.value)">
                      <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('password', this)" title="Show/Hide Password">
                        <i class="far fa-eye"></i>
                      </button>
                    </div>
                    <!-- Password strength visual meter -->
                    <div class="strength-meter">
                      <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                      <small class="text-muted" style="font-size: 11.5px;">Min. 6 characters with mixed letters and numbers</small>
                      <small class="font-weight-bold" id="strengthLabel" style="font-size: 11.5px; color: #a0aec0;">Too short</small>
                    </div>
                  </div>

                  <!-- Confirm Password -->
                  <div class="form-group mb-3">
                    <label for="cpassword">Confirm New Password <span class="text-danger">*</span></label>
                    <div class="password-wrapper">
                      <i class="fas fa-check-double password-icon-left"></i>
                      <input type="password" name="cpassword" id="cpassword" class="form-control-custom" placeholder="Re-type new password" required oninput="checkMatch()">
                      <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('cpassword', this)" title="Show/Hide Password">
                        <i class="far fa-eye"></i>
                      </button>
                    </div>
                    <small id="matchMessage" class="d-block mt-1" style="font-size: 12px;"></small>
                  </div>

                  <!-- Confirmation Checkbox -->
                  <div class="form-group mb-4">
                    <div class="custom-control custom-checkbox">
                      <input type="checkbox" name="confirm_agree" class="custom-control-input" id="confirmAgree" required checked>
                      <label class="custom-control-label" for="confirmAgree" style="font-size: 13.5px; font-weight: 500; cursor: pointer;">
                        I confirm and authorize changing the password for this account
                      </label>
                    </div>
                  </div>

                  <div class="d-flex align-items-center justify-content-between pt-3 border-top">
                    <a href="profile.php" class="btn-secondary-custom">
                      <i class="fas fa-arrow-left"></i> Back to Profile
                    </a>
                    <button type="submit" name="submit_pwd" class="btn-teal">
                      <i class="fas fa-save mr-1"></i> Update Password
                    </button>
                  </div>

                </form>
              </div>
            </div>
          </div>

          <!-- Password Security Tips Card -->
          <div class="col-lg-5 col-md-4">
            <div class="modern-card">
              <div class="modern-card-header">
                <h3 class="modern-card-title">
                  <i class="fas fa-shield-virus" style="color: #008785;"></i> Password Guidelines
                </h3>
              </div>
              <div class="modern-card-body p-3">
                <div class="p-3 mb-3" style="background: #f0fdf4; border-radius: 10px; border: 1px solid #bbf7d0;">
                  <h6 class="font-weight-bold text-success mb-2" style="font-size: 13.5px;">
                    <i class="fas fa-lightbulb mr-1"></i> Recommendations for Strong Security
                  </h6>
                  <ul class="mb-0 pl-3 text-muted" style="font-size: 12.5px; line-height: 1.6;">
                    <li>Use at least 8 characters length</li>
                    <li>Combine uppercase & lowercase letters</li>
                    <li>Include digits (0-9) and symbols (@, #, $)</li>
                    <li>Avoid using names, phone numbers or dictionary words</li>
                  </ul>
                </div>

                <div class="p-3" style="background: #fffbeb; border-radius: 10px; border: 1px solid #fde68a;">
                  <h6 class="font-weight-bold text-warning mb-1" style="font-size: 13.5px; color: #b45309 !important;">
                    <i class="fas fa-exclamation-triangle mr-1"></i> Important Notice
                  </h6>
                  <p class="mb-0 text-muted" style="font-size: 12.5px; line-height: 1.5;">
                    After updating the password, the target user must use the new credentials on their subsequent login. If changing your own password, ensure you keep the new secret secure.
                  </p>
                </div>
              </div>
            </div>
          </div>

        </div>

      </div>
    </section>
  </div>

  <!-- Footer -->
  <?php include("includes/footer.php"); ?>
</div>

<!-- Scripts -->
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>

<script>
// Toggle Password Eye Visibility
function togglePasswordVisibility(fieldId, btn) {
  const field = document.getElementById(fieldId);
  const icon = btn.querySelector('i');
  if (field.type === 'password') {
    field.type = 'text';
    icon.classList.remove('fa-eye');
    icon.classList.add('fa-eye-slash');
  } else {
    field.type = 'password';
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
  }
}

// Evaluate Password Strength
function evaluateStrength(pwd) {
  const bar = document.getElementById('strengthBar');
  const label = document.getElementById('strengthLabel');
  
  if (!pwd || pwd.length === 0) {
    bar.style.width = '0%';
    label.textContent = 'Too short';
    label.style.color = '#a0aec0';
    return;
  }

  let score = 0;
  if (pwd.length >= 6) score += 25;
  if (pwd.length >= 10) score += 25;
  if (/[A-Z]/.test(pwd) && /[a-z]/.test(pwd)) score += 25;
  if (/[0-9]/.test(pwd) || /[^A-Za-z0-9]/.test(pwd)) score += 25;

  bar.style.width = score + '%';

  if (score <= 25) {
    bar.style.backgroundColor = '#ef4444';
    label.textContent = 'Weak';
    label.style.color = '#ef4444';
  } else if (score <= 50) {
    bar.style.backgroundColor = '#f59e0b';
    label.textContent = 'Fair';
    label.style.color = '#f59e0b';
  } else if (score <= 75) {
    bar.style.backgroundColor = '#3b82f6';
    label.textContent = 'Good';
    label.style.color = '#3b82f6';
  } else {
    bar.style.backgroundColor = '#10b981';
    label.textContent = 'Strong';
    label.style.color = '#10b981';
  }

  checkMatch();
}

// Check if Passwords Match
function checkMatch() {
  const pwd = document.getElementById('password').value;
  const cpwd = document.getElementById('cpassword').value;
  const msg = document.getElementById('matchMessage');

  if (!cpwd) {
    msg.textContent = '';
    return;
  }

  if (pwd === cpwd) {
    msg.textContent = '✓ Passwords match';
    msg.style.color = '#16a34a';
  } else {
    msg.textContent = '✗ Passwords do not match';
    msg.style.color = '#dc2626';
  }
}

// Generate Strong Password
function generateStrongPassword() {
  const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$%^&*';
  let gen = '';
  for (let i = 0; i < 12; i++) {
    gen += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  
  const pField = document.getElementById('password');
  const cpField = document.getElementById('cpassword');
  pField.value = gen;
  cpField.value = gen;
  pField.type = 'text';
  cpField.type = 'text';

  // Update eye icon state
  document.querySelectorAll('.password-toggle-btn i').forEach(el => {
    el.classList.remove('fa-eye');
    el.classList.add('fa-eye-slash');
  });

  evaluateStrength(gen);
  checkMatch();
}
</script>
</body>
</html>
