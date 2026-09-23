<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['scadmin'])) {
    header('location:../index.php');
    exit();
}

$errormsg = "";
$successmsg = "";

// Fetch subcity admin info to get workplace (subcity_id) and module access
$creator_q = mysqli_query($con, "SELECT * FROM users WHERE id='$uid' LIMIT 1");
$creator   = mysqli_fetch_assoc($creator_q);
$prv_wp    = $creator['workplace'] ?? '';

// Fetch subcity name
$sc_name = 'Subcity';
if (!empty($prv_wp)) {
    $sc_q = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id='$prv_wp' LIMIT 1");
    if ($sc_q && mysqli_num_rows($sc_q) > 0) {
        $sc_r = mysqli_fetch_assoc($sc_q);
        $sc_name = $sc_r['subcityname'] ?? 'Subcity';
    }
}

// Handle User Account Creation
if (isset($_POST['submit'])) {
    $companyName = "WU00";
    $firstname   = mysqli_real_escape_string($con, trim($_POST['firstname'] ?? ''));
    $lastname    = mysqli_real_escape_string($con, trim($_POST['lastname'] ?? ''));
    $gender      = mysqli_real_escape_string($con, trim($_POST['gender'] ?? 'male'));
    $email       = mysqli_real_escape_string($con, trim($_POST['email'] ?? ''));
    $password    = $_POST['password'] ?? '';
    $cpassword   = $_POST['cpassword'] ?? '';
    $phone       = mysqli_real_escape_string($con, trim($_POST['phone'] ?? ''));
    $status      = mysqli_real_escape_string($con, trim($_POST['status'] ?? 'user'));
    $workplace   = mysqli_real_escape_string($con, trim($_POST['workplace'] ?? 'subcity'));

    // Module flags (only allow if creator has them)
    $ad  = (($creator['adModule'] ?? '') === 'on' && isset($_POST['ad'])) ? 'on' : '';
    $ld  = (($creator['ldModule'] ?? '') === 'on' && isset($_POST['ld'])) ? 'on' : '';
    $dfr = (($creator['fdrModule'] ?? '') === 'on' && isset($_POST['dfr'])) ? 'on' : '';

    $wp_check = ($workplace === "subcity") ? "sc" : "wd";
    $woreda_to_insert = ($workplace === "subcity") ? 0 : (int)$workplace;

    if (empty($firstname) || empty($lastname)) {
        $errormsg = "Please provide both First Name and Last Name.";
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errormsg = "Please provide a valid email address.";
    } elseif (empty($password)) {
        $errormsg = "Please provide a password.";
    } elseif ($password !== $cpassword) {
        $errormsg = "Password and Confirm Password do not match!";
    } elseif (strlen($password) < 5) {
        $errormsg = "Password must be at least 5 characters long.";
    } else {
        // Uniqueness check for email
        $dup_q = mysqli_query($con, "SELECT id FROM users WHERE email='$email' LIMIT 1");
        if ($dup_q && mysqli_num_rows($dup_q) > 0) {
            $errormsg = "This email address is already in use by another account!";
        } else {
            $passwordhash = md5($password);
            $compfile = "";

            $sql = "INSERT INTO users (firstname, lastname, email, passwords, phone, images, genders, userStatus, workplace, woreda_id, wp_check, adModule, ldModule, fdrModule, prv_id) 
                    VALUES ('$firstname', '$lastname', '$email', '$passwordhash', '$phone', '$compfile', '$gender', '$status', '$prv_wp', '$woreda_to_insert', '$wp_check', '$ad', '$ld', '$dfr', '$uid')";

            if ($con->query($sql) === TRUE) {
                $last_inserted_id = $con->insert_id;
                $uniqueUserID = $companyName . $last_inserted_id;
                $update_sql = "UPDATE users SET userid = '$uniqueUserID' WHERE id = $last_inserted_id";
                if ($con->query($update_sql) === TRUE) {
                    $successmsg = "New user created successfully! Generated User ID: <strong>" . htmlspecialchars($uniqueUserID) . "</strong>";
                } else {
                    $errormsg = "User registered but error generating User ID: " . $con->error;
                }
            } else {
                $errormsg = "Error registering user: " . $con->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create User Account | FUADIMS</title>

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #008785;
      --primary-dark: #005a58;
      --primary-light: #e6f6f5;
      --primary-subtle: #f0fdfa;
      --text-main: #0f172a;
      --text-muted: #64748b;
      --border-color: #e2e8f0;
      --bg-surface: #ffffff;
      --bg-muted: #f8fafc;
      --radius-lg: 14px;
      --radius-md: 10px;
      --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.05);
    }

    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
      background-color: #f1f5f9;
      color: var(--text-main);
    }

    .content-wrapper {
      background-color: #f1f5f9 !important;
      padding-bottom: 40px;
    }

    /* Hero Banner */
    .page-hero-card {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      border-radius: var(--radius-lg);
      color: #ffffff;
      padding: 22px 28px;
      margin-bottom: 24px;
      box-shadow: 0 10px 25px -5px rgba(0, 135, 133, 0.3);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
    }

    .hero-meta {
      display: flex;
      align-items: center;
      gap: 18px;
    }

    .hero-avatar {
      width: 54px;
      height: 54px;
      background: rgba(255, 255, 255, 0.18);
      border: 2px solid rgba(255, 255, 255, 0.35);
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      color: #ffffff;
      flex-shrink: 0;
    }

    .hero-title-area h3 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
      color: #ffffff;
    }

    .hero-title-area p {
      margin: 3px 0 0;
      font-size: 13px;
      color: #c7eeec;
    }

    .hero-badge-pill {
      background: rgba(255, 255, 255, 0.15);
      border: 1px solid rgba(255, 255, 255, 0.25);
      border-radius: 9999px;
      padding: 6px 16px;
      color: #ffffff;
      font-size: 13px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    /* Main Form Card */
    .form-main-card {
      background: var(--bg-surface);
      border-radius: var(--radius-lg);
      border: 1px solid var(--border-color);
      box-shadow: var(--shadow-sm);
      overflow: hidden;
      margin-bottom: 24px;
    }

    .card-section-block {
      padding: 24px 28px;
      border-bottom: 1px solid #f1f5f9;
    }

    .card-section-block:last-child {
      border-bottom: none;
    }

    /* Section Banner */
    .section-banner {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 20px;
      padding-bottom: 12px;
      border-bottom: 1px dashed var(--border-color);
    }

    .section-banner .banner-icon {
      width: 38px;
      height: 38px;
      background: var(--primary-light);
      color: var(--primary);
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      flex-shrink: 0;
    }

    .section-banner h5 {
      margin: 0;
      font-size: 15px;
      font-weight: 700;
      color: var(--text-main);
    }

    .section-banner p {
      margin: 2px 0 0;
      font-size: 12px;
      color: var(--text-muted);
    }

    /* Form Grid */
    .form-grid-2 {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px 20px;
    }

    .form-grid-full {
      grid-column: 1 / -1;
    }

    @media (max-width: 768px) {
      .form-grid-2 {
        grid-template-columns: 1fr;
      }
    }

    .custom-fg {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .custom-fg label {
      font-size: 12.5px;
      font-weight: 600;
      color: #334155;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .custom-fg label i {
      color: var(--primary);
      font-size: 12px;
    }

    .custom-fg .input-group-custom {
      position: relative;
      display: flex;
      align-items: center;
      width: 100%;
    }

    .custom-fg .input-icon-left {
      position: absolute;
      left: 14px;
      color: #94a3b8;
      font-size: 14px;
      pointer-events: none;
      z-index: 5;
    }

    .custom-fg .form-control {
      height: 42px;
      border: 1.5px solid #cbd5e1;
      border-radius: 9px !important;
      padding: 8px 14px 8px 38px;
      font-size: 13.5px;
      color: #1e293b;
      background-color: #ffffff;
      transition: all 0.2s ease-in-out;
      width: 100%;
    }

    .custom-fg .form-control:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
      outline: none;
    }

    .custom-fg select.form-control {
      padding-right: 32px;
      cursor: pointer;
      appearance: none;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%2364748b' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
      background-repeat: no-repeat;
      background-position: right 12px center;
      background-size: 14px 10px;
    }

    .toggle-password-btn {
      position: absolute;
      right: 12px;
      background: transparent;
      border: none;
      color: #94a3b8;
      cursor: pointer;
      font-size: 14px;
      padding: 6px;
      z-index: 5;
    }

    .toggle-password-btn:hover {
      color: var(--primary);
    }

    /* Module Permission Cards */
    .module-cards-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
    }

    @media (max-width: 992px) {
      .module-cards-grid {
        grid-template-columns: 1fr;
      }
    }

    .module-perm-card {
      border: 1.5px solid var(--border-color);
      border-radius: 12px;
      padding: 16px;
      background: var(--bg-muted);
      transition: all 0.2s ease;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .module-perm-card.enabled {
      background: #ffffff;
      border-color: #cbd5e1;
    }

    .module-perm-card.enabled:hover {
      border-color: var(--primary);
      box-shadow: 0 4px 12px rgba(0, 135, 133, 0.1);
    }

    .module-perm-card.disabled {
      opacity: 0.6;
      background: #f1f5f9;
      cursor: not-allowed;
    }

    .module-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .module-badge-tag {
      font-size: 11px;
      font-weight: 800;
      padding: 2px 8px;
      border-radius: 6px;
      letter-spacing: 0.5px;
    }

    .tag-ad { background: #dcfce7; color: #166534; }
    .tag-ld { background: #e0f2fe; color: #075985; }
    .tag-dfr { background: #fef3c7; color: #92400e; }

    .module-card-title {
      font-size: 13.5px;
      font-weight: 700;
      color: var(--text-main);
      margin: 0;
    }

    .module-card-desc {
      font-size: 11.5px;
      color: var(--text-muted);
      margin: 0;
    }

    /* iOS Switch */
    .custom-switch-ios {
      position: relative;
      display: inline-block;
      width: 44px;
      height: 24px;
      margin: 0;
    }

    .custom-switch-ios input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .custom-switch-slider {
      position: absolute;
      cursor: pointer;
      top: 0; left: 0; right: 0; bottom: 0;
      background-color: #cbd5e1;
      transition: .25s;
      border-radius: 24px;
    }

    .custom-switch-slider:before {
      position: absolute;
      content: "";
      height: 18px;
      width: 18px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      transition: .25s;
      border-radius: 50%;
      box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }

    .custom-switch-ios input:checked + .custom-switch-slider {
      background-color: var(--primary);
    }

    .custom-switch-ios input:checked + .custom-switch-slider:before {
      transform: translateX(20px);
    }

    .custom-switch-ios input:disabled + .custom-switch-slider {
      background-color: #e2e8f0;
      cursor: not-allowed;
    }

    /* Footer Action Buttons */
    .form-action-footer {
      background: var(--bg-muted);
      border-top: 1px solid var(--border-color);
      padding: 18px 28px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }

    .btn-create-account {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      color: #ffffff;
      border: none;
      border-radius: 10px;
      padding: 10px 28px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 4px 14px rgba(0, 135, 133, 0.25);
      transition: all 0.2s ease;
    }

    .btn-create-account:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 18px rgba(0, 135, 133, 0.35);
      color: #ffffff;
    }

    .btn-reset-form {
      background: #ffffff;
      color: #64748b;
      border: 1.5px solid var(--border-color);
      border-radius: 10px;
      padding: 9px 20px;
      font-size: 13.5px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    /* Side Cards */
    .sidebar-info-card {
      background: #ffffff;
      border-radius: var(--radius-lg);
      border: 1px solid var(--border-color);
      box-shadow: var(--shadow-sm);
      overflow: hidden;
      margin-bottom: 20px;
    }

    .sidebar-card-header {
      padding: 16px 20px;
      background: var(--bg-muted);
      border-bottom: 1px solid var(--border-color);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .sidebar-card-header h5 {
      margin: 0;
      font-size: 14px;
      font-weight: 700;
      color: var(--text-main);
    }

    .sidebar-card-body {
      padding: 18px 20px;
    }

    .rule-item {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 10px 0;
      border-bottom: 1px solid #f1f5f9;
    }

    .rule-item:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }

    .rule-item:first-child {
      padding-top: 0;
    }

    .rule-icon-box {
      width: 32px;
      height: 32px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      flex-shrink: 0;
    }

    .rule-text h6 {
      margin: 0;
      font-size: 13px;
      font-weight: 700;
      color: var(--text-main);
    }

    .rule-text p {
      margin: 2px 0 0;
      font-size: 11.5px;
      color: var(--text-muted);
      line-height: 1.4;
    }

    .quick-link-btn {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 16px;
      background: var(--primary-subtle);
      border: 1px solid rgba(0, 135, 133, 0.2);
      border-radius: 10px;
      color: var(--primary);
      text-decoration: none !important;
      font-size: 13px;
      font-weight: 600;
      transition: all 0.2s ease;
      margin-top: 10px;
    }

    .quick-link-btn:hover {
      background: var(--primary);
      color: #ffffff !important;
      transform: translateY(-1px);
    }

    .modern-alert {
      border-radius: 12px;
      padding: 14px 18px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 14px;
      font-size: 13.5px;
      font-weight: 500;
    }

    .modern-alert.success { background-color: #ecfdf5; color: #065f46; border: 1.5px solid #a7f3d0; }
    .modern-alert.error   { background-color: #fef2f2; color: #991b1b; border: 1.5px solid #fecaca; }
    .modern-alert .alert-close { margin-left: auto; background: transparent; border: none; font-size: 16px; color: currentColor; opacity: 0.6; cursor: pointer; }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  <?php include("includes/header.php"); ?>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php"); ?>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <section class="content pt-3">
      <div class="container-fluid">

        <!-- Page Hero Banner -->
        <div class="page-hero-card">
          <div class="hero-meta">
            <div class="hero-avatar">
              <i class="fas fa-user-plus"></i>
            </div>
            <div class="hero-title-area">
              <h3>Create User Account</h3>
              <p>Subcity Administration • Account Provisioning for <strong><?php echo htmlspecialchars($sc_name); ?> Subcity</strong></p>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="hero-badge-pill">
              <i class="fas fa-city"></i> <?php echo htmlspecialchars($sc_name); ?>
            </span>
            <span class="hero-badge-pill">
              <i class="fas fa-shield-alt"></i> Subcity Admin
            </span>
          </div>
        </div>

        <!-- Alert Notifications -->
        <?php if (!empty($successmsg)): ?>
          <div class="modern-alert success">
            <i class="fas fa-check-circle mr-2"></i>
            <div><?php echo $successmsg; ?></div>
            <button type="button" class="alert-close" onclick="this.parentElement.remove();">&times;</button>
          </div>
        <?php endif; ?>

        <?php if (!empty($errormsg)): ?>
          <div class="modern-alert error">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            <div><?php echo htmlspecialchars($errormsg); ?></div>
            <button type="button" class="alert-close" onclick="this.parentElement.remove();">&times;</button>
          </div>
        <?php endif; ?>

        <div class="row">
          <!-- Left Column: Main Form (8 Cols) -->
          <div class="col-lg-8 col-12">
            <form id="accountForm" action="useraccount.php" method="POST" autocomplete="off">
              <div class="form-main-card">

                <!-- Section 1: Personal Details -->
                <div class="card-section-block">
                  <div class="section-banner">
                    <div class="banner-icon">
                      <i class="fas fa-id-card"></i>
                    </div>
                    <div>
                      <h5>1. Personal Details</h5>
                      <p>Basic personal information for the user account</p>
                    </div>
                  </div>

                  <div class="form-grid-2">
                    <div class="custom-fg">
                      <label for="firstname"><i class="fas fa-user"></i> First Name <span class="text-danger">*</span></label>
                      <div class="input-group-custom">
                        <i class="fas fa-user input-icon-left"></i>
                        <input type="text" name="firstname" id="firstname" class="form-control" placeholder="Enter first name" required value="<?php echo htmlspecialchars($_POST['firstname'] ?? ''); ?>">
                      </div>
                    </div>

                    <div class="custom-fg">
                      <label for="lastname"><i class="fas fa-user"></i> Last Name <span class="text-danger">*</span></label>
                      <div class="input-group-custom">
                        <i class="fas fa-user input-icon-left"></i>
                        <input type="text" name="lastname" id="lastname" class="form-control" placeholder="Enter last name" required value="<?php echo htmlspecialchars($_POST['lastname'] ?? ''); ?>">
                      </div>
                    </div>

                    <div class="custom-fg">
                      <label for="gender"><i class="fas fa-venus-mars"></i> Gender</label>
                      <div class="input-group-custom">
                        <i class="fas fa-venus-mars input-icon-left"></i>
                        <select name="gender" id="gender" class="form-control">
                          <option value="male" <?php echo (($_POST['gender'] ?? '') === 'male') ? 'selected' : ''; ?>>Male</option>
                          <option value="female" <?php echo (($_POST['gender'] ?? '') === 'female') ? 'selected' : ''; ?>>Female</option>
                        </select>
                      </div>
                    </div>

                    <div class="custom-fg">
                      <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                      <div class="input-group-custom">
                        <i class="fas fa-phone input-icon-left"></i>
                        <input type="text" name="phone" id="phone" class="form-control" placeholder="e.g. 091-234-5678" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Section 2: Security & Authentication -->
                <div class="card-section-block">
                  <div class="section-banner">
                    <div class="banner-icon">
                      <i class="fas fa-lock"></i>
                    </div>
                    <div>
                      <h5>2. Security & Credentials</h5>
                      <p>Unique email address and account login credentials</p>
                    </div>
                  </div>

                  <div class="form-grid-2">
                    <div class="custom-fg form-grid-full">
                      <label for="email"><i class="fas fa-envelope"></i> Email Address <span class="text-danger">*</span></label>
                      <div class="input-group-custom">
                        <i class="fas fa-envelope input-icon-left"></i>
                        <input type="email" name="email" id="email" class="form-control" placeholder="user@domain.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                      </div>
                    </div>

                    <div class="custom-fg">
                      <label for="password"><i class="fas fa-key"></i> Password <span class="text-danger">*</span></label>
                      <div class="input-group-custom">
                        <i class="fas fa-key input-icon-left"></i>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Min. 5 characters" required minlength="5">
                        <button type="button" class="toggle-password-btn" onclick="togglePass('password', this)" title="Show/Hide Password">
                          <i class="fas fa-eye"></i>
                        </button>
                      </div>
                    </div>

                    <div class="custom-fg">
                      <label for="cpassword"><i class="fas fa-check-double"></i> Confirm Password <span class="text-danger">*</span></label>
                      <div class="input-group-custom">
                        <i class="fas fa-check-double input-icon-left"></i>
                        <input type="password" name="cpassword" id="cpassword" class="form-control" placeholder="Re-enter password" required minlength="5">
                        <button type="button" class="toggle-password-btn" onclick="togglePass('cpassword', this)" title="Show/Hide Password">
                          <i class="fas fa-eye"></i>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Section 3: Workplace & Role Assignment -->
                <div class="card-section-block">
                  <div class="section-banner">
                    <div class="banner-icon">
                      <i class="fas fa-briefcase"></i>
                    </div>
                    <div>
                      <h5>3. Workplace & Role Assignment</h5>
                      <p>Assign administrative authority and jurisdiction level (Subcity or Woreda)</p>
                    </div>
                  </div>

                  <div class="form-grid-2">
                    <div class="custom-fg">
                      <label for="status"><i class="fas fa-user-tag"></i> System Role</label>
                      <div class="input-group-custom">
                        <i class="fas fa-user-tag input-icon-left"></i>
                        <select name="status" id="status" class="form-control">
                          <option value="user" <?php echo (($_POST['status'] ?? '') === 'user') ? 'selected' : ''; ?>>User (Standard Staff)</option>
                          <option value="admin" <?php echo (($_POST['status'] ?? '') === 'admin') ? 'selected' : ''; ?>>Woreda / Admin</option>
                          <option value="director" <?php echo (($_POST['status'] ?? '') === 'director') ? 'selected' : ''; ?>>Director</option>
                        </select>
                      </div>
                    </div>

                    <div class="custom-fg">
                      <label for="workplace"><i class="fas fa-map-marker-alt"></i> Assigned Workplace</label>
                      <div class="input-group-custom">
                        <i class="fas fa-map-marker-alt input-icon-left"></i>
                        <select name="workplace" id="workplace" class="form-control">
                          <option value="subcity" <?php echo (($_POST['workplace'] ?? '') === 'subcity') ? 'selected' : ''; ?>>
                            Subcity Level (<?php echo htmlspecialchars($sc_name); ?>)
                          </option>
                          <optgroup label="Woredas in <?php echo htmlspecialchars($sc_name); ?>">
                            <?php 
                              $w_query = mysqli_query($con, "SELECT id, wid, woredaname FROM woreda WHERE users_id='$uid' ORDER BY woredaname");
                              while ($w_row = mysqli_fetch_assoc($w_query)) {
                                $selected = (($_POST['workplace'] ?? '') == $w_row['id']) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($w_row['id']) . '" ' . $selected . '>';
                                echo htmlspecialchars($w_row['woredaname']) . ' (' . htmlspecialchars($w_row['wid'] ?? 'Woreda') . ')';
                                echo '</option>';
                              }
                            ?>
                          </optgroup>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Section 4: Module Access Permissions -->
                <div class="card-section-block">
                  <div class="section-banner">
                    <div class="banner-icon">
                      <i class="fas fa-th-large"></i>
                    </div>
                    <div>
                      <h5>4. Module Access Permissions</h5>
                      <p>Departmental functional modules authorized for this user</p>
                    </div>
                  </div>

                  <div class="module-cards-grid">
                    <!-- AD Module -->
                    <?php $ad_avail = (($creator['adModule'] ?? '') === 'on'); ?>
                    <div class="module-perm-card <?php echo $ad_avail ? 'enabled' : 'disabled'; ?>">
                      <div class="module-card-header">
                        <span class="module-badge-tag tag-ad">AD</span>
                        <label class="custom-switch-ios">
                          <input type="checkbox" name="ad" <?php echo $ad_avail ? 'checked' : 'disabled'; ?>>
                          <span class="custom-switch-slider"></span>
                        </label>
                      </div>
                      <h6 class="module-card-title">Agriculture Dev.</h6>
                      <p class="module-card-desc">
                        <?php echo $ad_avail ? 'Agricultural land and crops management.' : 'Restricted by higher admin.'; ?>
                      </p>
                    </div>

                    <!-- LD Module -->
                    <?php $ld_avail = (($creator['ldModule'] ?? '') === 'on'); ?>
                    <div class="module-perm-card <?php echo $ld_avail ? 'enabled' : 'disabled'; ?>">
                      <div class="module-card-header">
                        <span class="module-badge-tag tag-ld">LD</span>
                        <label class="custom-switch-ios">
                          <input type="checkbox" name="ld" <?php echo $ld_avail ? 'checked' : 'disabled'; ?>>
                          <span class="custom-switch-slider"></span>
                        </label>
                      </div>
                      <h6 class="module-card-title">Livestock Dev.</h6>
                      <p class="module-card-desc">
                        <?php echo $ld_avail ? 'Animal health, breeding, and production.' : 'Restricted by higher admin.'; ?>
                      </p>
                    </div>

                    <!-- DFR Module -->
                    <?php $dfr_avail = (($creator['fdrModule'] ?? '') === 'on'); ?>
                    <div class="module-perm-card <?php echo $dfr_avail ? 'enabled' : 'disabled'; ?>">
                      <div class="module-card-header">
                        <span class="module-badge-tag tag-dfr">DFR</span>
                        <label class="custom-switch-ios">
                          <input type="checkbox" name="dfr" <?php echo $dfr_avail ? 'checked' : 'disabled'; ?>>
                          <span class="custom-switch-slider"></span>
                        </label>
                      </div>
                      <h6 class="module-card-title">DFR Management</h6>
                      <p class="module-card-desc">
                        <?php echo $dfr_avail ? 'Displaced farmers & rehabilitation.' : 'Restricted by higher admin.'; ?>
                      </p>
                    </div>
                  </div>
                </div>

                <!-- Footer Actions -->
                <div class="form-action-footer">
                  <button type="reset" class="btn-reset-form">
                    <i class="fas fa-undo"></i> Reset Fields
                  </button>
                  <button type="submit" name="submit" class="btn-create-account">
                    <i class="fas fa-user-plus"></i> Create User Account
                  </button>
                </div>

              </div>
            </form>
          </div>

          <!-- Right Column: Rules & Info (4 Cols) -->
          <div class="col-lg-4 col-12">

            <!-- Module Info Card -->
            <div class="sidebar-info-card">
              <div class="sidebar-card-header">
                <i class="fas fa-book-open text-primary"></i>
                <h5>Departmental Modules</h5>
              </div>
              <div class="sidebar-card-body">
                <div class="rule-item">
                  <div class="rule-icon-box" style="background:#dcfce7; color:#166534;">
                    <i class="fas fa-seedling"></i>
                  </div>
                  <div class="rule-text">
                    <h6>AD : Agriculture Development</h6>
                    <p>Crop registry, irrigation, agricultural extension and resources.</p>
                  </div>
                </div>

                <div class="rule-item">
                  <div class="rule-icon-box" style="background:#e0f2fe; color:#0369a1;">
                    <i class="fas fa-paw"></i>
                  </div>
                  <div class="rule-text">
                    <h6>LD : Livestock Development</h6>
                    <p>Poultry, dairy, cattle, vaccines, clinical health and treatments.</p>
                  </div>
                </div>

                <div class="rule-item">
                  <div class="rule-icon-box" style="background:#fef3c7; color:#b45309;">
                    <i class="fas fa-users"></i>
                  </div>
                  <div class="rule-text">
                    <h6>DFR : Displaced Farmers Support</h6>
                    <p>Rehabilitation, condominium lots, compensation, and finance support.</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Role Hierarchy Card -->
            <div class="sidebar-info-card">
              <div class="sidebar-card-header">
                <i class="fas fa-shield-alt text-primary"></i>
                <h5>Role Authority Levels</h5>
              </div>
              <div class="sidebar-card-body">
                <div class="rule-item">
                  <div class="rule-icon-box" style="background:#f1f5f9; color:#475569;">
                    <i class="fas fa-user-shield"></i>
                  </div>
                  <div class="rule-text">
                    <h6>Admin</h6>
                    <p>Administrative jurisdiction at woreda level, account creation & permissions management.</p>
                  </div>
                </div>

                <div class="rule-item">
                  <div class="rule-icon-box" style="background:#f1f5f9; color:#475569;">
                    <i class="fas fa-user-tie"></i>
                  </div>
                  <div class="rule-text">
                    <h6>Director</h6>
                    <p>Executive supervisory oversight, progress analytics and summary reports.</p>
                  </div>
                </div>

                <div class="rule-item">
                  <div class="rule-icon-box" style="background:#f1f5f9; color:#475569;">
                    <i class="fas fa-user"></i>
                  </div>
                  <div class="rule-text">
                    <h6>Standard User</h6>
                    <p>Operational data registry, daily farmer services and workflow entries.</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Fast Navigation Card -->
            <div class="sidebar-info-card">
              <div class="sidebar-card-header">
                <i class="fas fa-link text-primary"></i>
                <h5>Quick Navigation</h5>
              </div>
              <div class="sidebar-card-body">
                <a href="viewUsers.php" class="quick-link-btn">
                  <span><i class="fas fa-users mr-2"></i> View Managed Users</span>
                  <i class="fas fa-arrow-right"></i>
                </a>
                <a href="permission.php" class="quick-link-btn">
                  <span><i class="fas fa-key mr-2"></i> Configure Permissions</span>
                  <i class="fas fa-arrow-right"></i>
                </a>
                <a href="woreda.php" class="quick-link-btn">
                  <span><i class="fas fa-building mr-2"></i> Woreda Directory</span>
                  <i class="fas fa-arrow-right"></i>
                </a>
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

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>

<script>
function togglePass(inputId, btn) {
  var input = document.getElementById(inputId);
  var icon = btn.querySelector('i');
  if (input.type === "password") {
    input.type = "text";
    icon.classList.remove('fa-eye');
    icon.classList.add('fa-eye-slash');
  } else {
    input.type = "password";
    icon.classList.remove('fa-eye-slash');
    icon.classList.add('fa-eye');
  }
}

document.getElementById('accountForm').addEventListener('submit', function(e) {
  var p1 = document.getElementById('password').value;
  var p2 = document.getElementById('cpassword').value;
  if (p1 !== p2) {
    e.preventDefault();
    alert('Password and Confirm Password do not match!');
    document.getElementById('cpassword').focus();
  }
});
</script>
</body>
</html>