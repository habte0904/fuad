<?php
session_start();
include('../database/includes/config.php');

// AJAX handler for loading existing user permissions asynchronously
if (isset($_GET['get_user_permissions']) && !empty($_GET['user_id'])) {
    header('Content-Type: application/json');
    $target_uid = intval($_GET['user_id']);
    
    $p_ld = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM permissions WHERE users_id = '$target_uid'"));
    $p_dfr = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM permissions1 WHERE users_id = '$target_uid'"));
    $user_info = mysqli_fetch_assoc(mysqli_query($con, "SELECT id, firstname, lastname, email, userStatus, wp_check, images FROM users WHERE id = '$target_uid'"));
    
    echo json_encode([
        'success' => true,
        'user' => $user_info,
        'ld' => $p_ld ?: [],
        'dfr' => $p_dfr ?: []
    ]);
    exit();
}

$successmsg = "";
$errormsg = "";
$successmsgad = "";
$errormsgad = "";
$successmsgdfr = "";
$errormsgdfr = "";

if (empty($_SESSION['scadmin'])) { 
    header('location:../index.php');
    exit();
}
$uid = $_SESSION['id'] ?? '';

// Fetch Subcity Admin's own profile to check allowed modules
$creator_q = mysqli_query($con, "SELECT * FROM users WHERE id='$uid' LIMIT 1");
$creator = mysqli_fetch_assoc($creator_q);
$has_ld  = ($creator['ldModule'] ?? '') === 'on';
$has_ad  = ($creator['adModule'] ?? '') === 'on';
$has_dfr = ($creator['fdrModule'] ?? '') === 'on';

// Check if the form for adding columns has been submitted
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['columns'])) {
    foreach ($_POST['columns'] as $column) {
        $columnName = mysqli_real_escape_string($con, $column);
        $sql = "ALTER TABLE permissions1 ADD $columnName VARCHAR(255)";
        if ($con->query($sql) === TRUE) {
            $successmsgdfr .= "Column '$columnName' added successfully.<br>";
        } else {
            $errormsgdfr .= "Error adding column '$columnName': " . $con->error . "<br>";
        }
    }
}

// 1. LiveStock (LD) Permissions Submit
if (isset($_POST['ldpermission'])) {
    $users = mysqli_real_escape_string($con, $_POST['users'] ?? '');
    $ld1 = $_POST['ld1'] ?? '';
    $lm2 = $_POST['lm2'] ?? '';
    $lm3 = $_POST['lm3'] ?? '';
    $lm4 = $_POST['lm4'] ?? '';
    $ld2 = $_POST['ld2'] ?? '';
    $ld3 = $_POST['ld3'] ?? '';
    $ld4 = $_POST['ld4'] ?? '';
    $ld5 = $_POST['ld5'] ?? '';
    $ld6 = $_POST['ld6'] ?? '';
    $ld7 = $_POST['ld7'] ?? '';
    $ld8 = $_POST['ld8'] ?? '';
    $ld09 = $_POST['ld09'] ?? '';
    $ld9 = $_POST['ld9'] ?? '';
    $ld0 = $_POST['ld0'] ?? '';
    $ld_can_edit = isset($_POST['ld_can_edit']) ? 'on' : '';
    $ld_can_delete = isset($_POST['ld_can_delete']) ? 'on' : '';
    
    if (!empty($users)) {
        $sql = mysqli_query($con, "SELECT * FROM permissions WHERE users_id = '$users'");
        if (mysqli_num_rows($sql) > 0) {
            $sqls = "UPDATE permissions SET userinfo='$ld1', assoc='$lm2', assmember='$lm3', institution='$lm4', hen='$ld2', kebiti='$ld3', sheep='$ld4', beens='$ld5', asema='$ld6', fish='$ld7', meno='$ld8', insemination='$ld09', resources='$ld9', health='$ld0', can_edit='$ld_can_edit', can_delete='$ld_can_delete' WHERE users_id = '$users'";
            if ($con->query($sqls) === TRUE) {
                $successmsg = "Livestock permissions updated successfully.";
            } else {
                $errormsg = "Error updating permissions: " . $con->error;
            }
        } else {
            $sql = "INSERT INTO permissions (users_id, userinfo, assoc, assmember, institution, hen, kebiti, sheep, beens, asema, fish, meno, insemination, resources, health, can_edit, can_delete) 
                    VALUES ('$users', '$ld1', '$lm2', '$lm3', '$lm4', '$ld2', '$ld3', '$ld4', '$ld5', '$ld6', '$ld7', '$ld8', '$ld09', '$ld9', '$ld0', '$ld_can_edit', '$ld_can_delete')";
            if ($con->query($sql) === TRUE) {
                $successmsg = "Livestock permissions granted successfully.";
            } else {
                $errormsg = "Error granting permissions: " . $con->error;
            }
        }
    } else {
        $errormsg = "Please select a user from the dropdown.";
    }
}

// 2. Agriculture Development (AD) Permissions Submit
if (isset($_POST['adpermission'])) {
    $users = mysqli_real_escape_string($con, $_POST['users'] ?? '');
    $ld1 = $_POST['ld1'] ?? '';
    $ld2 = $_POST['ld2'] ?? '';
    $ld3 = $_POST['ld3'] ?? '';
    $ld4 = $_POST['ld4'] ?? '';
    $ld5 = $_POST['ld5'] ?? '';
    $ld6 = $_POST['ld6'] ?? '';
    $ld7 = $_POST['ld7'] ?? '';
    $ld8 = $_POST['ld8'] ?? '';
    $ld09 = $_POST['ld09'] ?? '';
    $ld9 = $_POST['ld9'] ?? '';
    $ld0 = $_POST['ld0'] ?? '';
    $ad_can_edit = isset($_POST['ad_can_edit']) ? 'on' : '';
    $ad_can_delete = isset($_POST['ad_can_delete']) ? 'on' : '';
    
    if (!empty($users)) {
        $sql = mysqli_query($con, "SELECT * FROM permissions WHERE users_id = '$users'");
        if (mysqli_num_rows($sql) > 0) {
            $sqls = "UPDATE permissions SET userinfo='$ld1', hen='$ld2', kebiti='$ld3', sheep='$ld4', beens='$ld5', asema='$ld6', fish='$ld7', meno='$ld8', insemination='$ld09', resources='$ld9', health='$ld0', ad_can_edit='$ad_can_edit', ad_can_delete='$ad_can_delete' WHERE users_id = '$users'";
            if ($con->query($sqls) === TRUE) {
                $successmsgad = "AD permissions updated successfully.";
            } else {
                $errormsgad = "Error updating permissions: " . $con->error;
            }
        } else {
            $sql = "INSERT INTO permissions (users_id, userinfo, hen, kebiti, sheep, beens, asema, fish, meno, resources, health, ad_can_edit, ad_can_delete) 
                    VALUES ('$users', '$ld1', '$ld2', '$ld3', '$ld4', '$ld5', '$ld6', '$ld7', '$ld8', '$ld9', '$ld0', '$ad_can_edit', '$ad_can_delete')";
            if ($con->query($sql) === TRUE) {
                $successmsgad = "AD permissions granted successfully.";
            } else {
                $errormsgad = "Error granting permissions: " . $con->error;
            }
        }
    } else {
        $errormsgad = "Please select a user from the dropdown.";
    }
}

// 3. DFR Permissions Submit
if (isset($_POST['dfrpermission'])) {
    $users = mysqli_real_escape_string($con, $_POST['users'] ?? '');
    $dfr1 = $_POST['dfr1'] ?? '';
    $dfr2 = $_POST['dfr2'] ?? '';
    $dfr3 = $_POST['dfr3'] ?? '';
    $dfr4 = $_POST['dfr4'] ?? '';
    $dfr5 = $_POST['dfr5'] ?? '';
    $dfr6 = $_POST['dfr6'] ?? '';
    $dfr7 = $_POST['dfr7'] ?? '';
    $dfr8 = $_POST['dfr8'] ?? '';
    $dfr9 = $_POST['dfr9'] ?? '';
    $dfr0 = $_POST['dfr0'] ?? '';
    $dfr10 = $_POST['dfr10'] ?? '';
    $dfr11 = $_POST['dfr11'] ?? '';
    $dfr12 = $_POST['dfr12'] ?? '';
    $dfr13 = $_POST['dfr13'] ?? '';
    $dfr14 = $_POST['dfr14'] ?? '';
    $dfr15 = $_POST['dfr15'] ?? '';
    $dfr_can_edit = isset($_POST['dfr_can_edit']) ? 'on' : '';
    $dfr_can_delete = isset($_POST['dfr_can_delete']) ? 'on' : '';
    
    if (!empty($users)) {
        $sqld = mysqli_query($con, "SELECT * FROM permissions1 WHERE users_id = '$users'");
        if (mysqli_num_rows($sqld) > 0) {
            $sqls = "UPDATE permissions1 SET permission_by='$uid', dfr1='$dfr1', dfr2='$dfr2', dfr3='$dfr3', dfr4='$dfr4', dfr5='$dfr5', dfr6='$dfr6', dfr7='$dfr7', dfr8='$dfr8', dfr9='$dfr9', dfr0='$dfr0', dfr10='$dfr10', dfr11='$dfr11', dfr12='$dfr12', dfr13='$dfr13', dfr14='$dfr14', dfr15='$dfr15', can_edit='$dfr_can_edit', can_delete='$dfr_can_delete' WHERE users_id = '$users'";
            if ($con->query($sqls) === TRUE) {
                $successmsgdfr = "DFR permissions updated successfully.";
            } else {
                $errormsgdfr = "Error updating permissions: " . $con->error;
            }
        } else {
            $sql = "INSERT INTO permissions1 (users_id, permission_by, dfr1, dfr2, dfr3, dfr4, dfr5, dfr6, dfr7, dfr8, dfr9, dfr0, dfr10, dfr11, dfr12, dfr13, dfr14, dfr15, can_edit, can_delete) 
                    VALUES ('$users', '$uid', '$dfr1', '$dfr2', '$dfr3', '$dfr4', '$dfr5', '$dfr6', '$dfr7', '$dfr8', '$dfr9', '$dfr0', '$dfr10', '$dfr11', '$dfr12', '$dfr13', '$dfr14', '$dfr15', '$dfr_can_edit', '$dfr_can_delete')";
            if ($con->query($sql) === TRUE) {
                $successmsgdfr = "DFR permissions granted successfully.";
            } else {
                $errormsgdfr = "Error granting permissions: " . $con->error;
            }
        }
    } else {
        $errormsgdfr = "Please select a user from the dropdown.";
    }
}

// Stats for overview badges
$total_users_q = mysqli_query($con, "SELECT COUNT(*) as c FROM users WHERE prv_id='$uid' AND userStatus != 'admin'");
$total_users_count = mysqli_fetch_assoc($total_users_q)['c'] ?? 0;

$dfr_perm_q = mysqli_query($con, "SELECT COUNT(*) as c FROM permissions1 WHERE permission_by='$uid' OR users_id IN (SELECT id FROM users WHERE prv_id='$uid')");
$dfr_perm_count = mysqli_fetch_assoc($dfr_perm_q)['c'] ?? 0;

$ld_perm_q = mysqli_query($con, "SELECT COUNT(*) as c FROM permissions WHERE users_id IN (SELECT id FROM users WHERE prv_id='$uid')");
$ld_perm_count = mysqli_fetch_assoc($ld_perm_q)['c'] ?? 0;

// Preselected user from URL query param
$preselected_user = intval($_GET['user_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Access Permissions | FUADIMS</title>

  <!-- Google Fonts & Icons -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">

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

    .permission-hero {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      border-radius: var(--card-radius);
      padding: 24px 28px;
      color: #ffffff;
      margin-bottom: 24px;
      box-shadow: 0 10px 25px -5px rgba(0, 135, 133, 0.3);
      position: relative;
      overflow: hidden;
    }

    .permission-hero::after {
      content: "";
      position: absolute;
      top: -50px;
      right: -50px;
      width: 220px;
      height: 220px;
      background: rgba(255, 255, 255, 0.08);
      border-radius: 50%;
      pointer-events: none;
    }

    .hero-stat-badge {
      background: rgba(255, 255, 255, 0.18);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.25);
      border-radius: 10px;
      padding: 10px 18px;
      display: inline-flex;
      align-items: center;
      gap: 12px;
      margin-right: 12px;
      margin-top: 10px;
      transition: var(--transition-smooth);
    }
    .hero-stat-badge:hover {
      background: rgba(255, 255, 255, 0.25);
      transform: translateY(-2px);
    }

    /* Custom Navigation Tabs */
    .nav-tabs-custom {
      border-bottom: none;
      gap: 10px;
      margin-bottom: 20px;
    }
    .nav-tabs-custom .nav-link {
      border: none !important;
      background: #ffffff;
      border-radius: 12px !important;
      padding: 14px 22px;
      font-weight: 600;
      font-size: 15px;
      color: #4a5568;
      box-shadow: 0 2px 8px rgba(0,0,0,0.04);
      display: flex;
      align-items: center;
      gap: 10px;
      transition: var(--transition-smooth);
    }
    .nav-tabs-custom .nav-link i {
      font-size: 18px;
      transition: var(--transition-smooth);
    }
    .nav-tabs-custom .nav-link:hover {
      color: var(--primary-teal);
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(0,0,0,0.08);
    }
    .nav-tabs-custom .nav-link.active {
      background: #008785 !important;
      color: #ffffff !important;
      box-shadow: 0 6px 18px rgba(0, 135, 133, 0.35) !important;
    }
    .nav-tabs-custom .nav-link.active i {
      transform: scale(1.15);
    }

    /* Modern Card Layout */
    .permission-card {
      border-radius: var(--card-radius);
      border: none;
      box-shadow: 0 4px 20px rgba(0,0,0,0.05);
      background: #ffffff;
      overflow: hidden;
      margin-bottom: 24px;
    }
    .permission-card-header {
      background: #ffffff;
      border-bottom: 1px solid #edf2f7;
      padding: 20px 26px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 14px;
    }

    /* User Profile Info Badge */
    .user-preview-card {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 14px 18px;
      display: flex;
      align-items: center;
      gap: 14px;
      margin-top: 15px;
    }
    .user-avatar-placeholder {
      width: 46px;
      height: 46px;
      border-radius: 50%;
      background: #008785;
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: 18px;
    }

    /* Permission Interactive Tiles */
    .permission-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
      gap: 14px;
      padding: 20px 0;
    }

    .permission-tile {
      background: #ffffff;
      border: 1.5px solid #e2e8f0;
      border-radius: 12px;
      padding: 14px 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      cursor: pointer;
      user-select: none;
      transition: var(--transition-smooth);
    }
    .permission-tile:hover {
      border-color: #008785;
      background: #f8fafc;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 135, 133, 0.1);
    }
    .permission-tile.selected {
      border-color: #008785;
      background: #f0faf9;
      box-shadow: 0 4px 14px rgba(0, 135, 133, 0.15);
    }
    .permission-tile .icon-wrap {
      width: 38px;
      height: 38px;
      border-radius: 10px;
      background: #e6f6f5;
      color: #008785;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      margin-right: 12px;
      flex-shrink: 0;
    }
    .permission-tile.selected .icon-wrap {
      background: #008785;
      color: #ffffff;
    }

    .permission-label {
      font-weight: 600;
      font-size: 14px;
      color: #2d3748;
      margin: 0;
      line-height: 1.3;
    }
    .permission-sub {
      font-size: 12px;
      color: #718096;
      margin: 0;
    }

    /* Modern Switch Checkbox */
    .custom-switch-ios {
      position: relative;
      display: inline-block;
      width: 44px;
      height: 24px;
      flex-shrink: 0;
    }
    .custom-switch-ios input {
      opacity: 0;
      width: 0;
      height: 0;
    }
    .slider-ios {
      position: absolute;
      cursor: pointer;
      top: 0; left: 0; right: 0; bottom: 0;
      background-color: #cbd5e1;
      transition: .3s cubic-bezier(0.4, 0, 0.2, 1);
      border-radius: 24px;
    }
    .slider-ios:before {
      position: absolute;
      content: "";
      height: 18px;
      width: 18px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      transition: .3s cubic-bezier(0.4, 0, 0.2, 1);
      border-radius: 50%;
      box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    input:checked + .slider-ios {
      background-color: #008785;
    }
    input:checked + .slider-ios:before {
      transform: translateX(20px);
    }

    /* Section Category Header */
    .permission-category-title {
      font-size: 15px;
      font-weight: 700;
      color: #1e293b;
      margin-top: 18px;
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .permission-category-title i {
      color: #008785;
    }

    /* Action Buttons Toolbar */
    .action-toolbar {
      display: flex;
      gap: 10px;
      align-items: center;
      flex-wrap: wrap;
    }
    .btn-quick-toggle {
      border-radius: 8px;
      font-weight: 600;
      font-size: 13px;
      padding: 6px 14px;
      border: 1px solid #cbd5e1;
      background: white;
      color: #475569;
      transition: var(--transition-smooth);
    }
    .btn-quick-toggle:hover {
      background: #f1f5f9;
      border-color: #94a3b8;
      color: #0f172a;
    }

    .btn-save-permission {
      background: linear-gradient(135deg, #008785 0%, #006b69 100%);
      color: #ffffff;
      border: none;
      font-weight: 700;
      padding: 12px 28px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(0, 135, 133, 0.3);
      transition: var(--transition-smooth);
    }
    .btn-save-permission:hover {
      background: linear-gradient(135deg, #006b69 0%, #005250 100%);
      color: white;
      transform: translateY(-2px);
      box-shadow: 0 6px 18px rgba(0, 135, 133, 0.4);
    }

    /* Alert Styling */
    .alert-custom {
      border-radius: 10px;
      padding: 14px 18px;
      margin-bottom: 20px;
      display: flex;
      align-items: center;
      gap: 12px;
      border: none;
      font-weight: 500;
    }
    .alert-custom-success {
      background: #e6f9ed;
      color: #166534;
      border-left: 5px solid #22c55e;
    }
    .alert-custom-danger {
      background: #fef2f2;
      color: #991b1b;
      border-left: 5px solid #ef4444;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  <?php include("includes/header.php")?>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php")?>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2 align-items-center">
          <div class="col-sm-6">
            <h1 class="m-0 font-weight-bold" style="color: #1e293b;">Access Permission Management</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right bg-transparent p-0">
              <li class="breadcrumb-item"><a href="index.php" style="color: #008785;"><i class="fas fa-home mr-1"></i>Home</a></li>
              <li class="breadcrumb-item active">Access Permission</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Hero Card -->
        <div class="permission-hero">
          <div class="row align-items-center">
            <div class="col-lg-8">
              <h2 class="font-weight-bold mb-2">Role & Module Permission Controller</h2>
              <p class="mb-2 text-light" style="opacity: 0.9; font-size: 15px;">
                Select staff members and easily grant or revoke fine-grained permissions for DFR, Livestock (LD), and Agriculture Development (AD) modules.
              </p>
              <div>
                <div class="hero-stat-badge">
                  <i class="fas fa-users-cog fa-lg"></i>
                  <div>
                    <div style="font-size: 11px; text-transform: uppercase; opacity: 0.85;">Total Staff</div>
                    <div class="font-weight-bold" style="font-size: 16px;"><?php echo $total_users_count; ?> Accounts</div>
                  </div>
                </div>
                <div class="hero-stat-badge">
                  <i class="fas fa-seedling fa-lg"></i>
                  <div>
                    <div style="font-size: 11px; text-transform: uppercase; opacity: 0.85;">DFR Configured</div>
                    <div class="font-weight-bold" style="font-size: 16px;"><?php echo $dfr_perm_count; ?> Users</div>
                  </div>
                </div>
                <div class="hero-stat-badge">
                  <i class="fas fa-paw fa-lg"></i>
                  <div>
                    <div style="font-size: 11px; text-transform: uppercase; opacity: 0.85;">Livestock Configured</div>
                    <div class="font-weight-bold" style="font-size: 16px;"><?php echo $ld_perm_count; ?> Users</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Feedback Alert Messages -->
        <?php if(!empty($successmsg) || !empty($successmsgad) || !empty($successmsgdfr)): ?>
          <div class="alert-custom alert-custom-success">
            <i class="fas fa-check-circle fa-lg"></i>
            <div>
              <strong>Success!</strong> 
              <?php echo $successmsg . ' ' . $successmsgad . ' ' . $successmsgdfr; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if(!empty($errormsg) || !empty($errormsgad) || !empty($errormsgdfr)): ?>
          <div class="alert-custom alert-custom-danger">
            <i class="fas fa-exclamation-triangle fa-lg"></i>
            <div>
              <strong>Notice:</strong> 
              <?php echo $errormsg . ' ' . $errormsgad . ' ' . $errormsgdfr; ?>
            </div>
          </div>
        <?php endif; ?>

        <!-- Module Navigation Tabs -->
        <ul class="nav nav-tabs nav-tabs-custom" id="permissionTabs" role="tablist">
          <?php if($has_ld): ?>
          <li class="nav-item">
            <a class="nav-link active" id="ld-tab" data-toggle="tab" href="#ld-content" role="tab" aria-controls="ld-content" aria-selected="true">
              <i class="fas fa-paw"></i> Livestock Development (LD)
            </a>
          </li>
          <?php endif; ?>
          
          <?php if($has_ad): ?>
          <li class="nav-item">
            <a class="nav-link <?php echo !$has_ld ? 'active' : ''; ?>" id="ad-tab" data-toggle="tab" href="#ad-content" role="tab" aria-controls="ad-content" aria-selected="false">
              <i class="fas fa-seedling"></i> Agriculture Development (AD)
            </a>
          </li>
          <?php endif; ?>

          <?php if($has_dfr): ?>
          <li class="nav-item">
            <a class="nav-link <?php echo (!$has_ld && !$has_ad) ? 'active' : ''; ?>" id="dfr-tab" data-toggle="tab" href="#dfr-content" role="tab" aria-controls="dfr-content" aria-selected="false">
              <i class="fas fa-users"></i> Displaced Farmers & Rehab (DFR)
            </a>
          </li>
          <?php endif; ?>
        </ul>

        <div class="tab-content" id="permissionTabContent">

          <!-- ========================================================================= -->
          <!-- TAB 1: LIVESTOCK DEVELOPMENT (LD) -->
          <!-- ========================================================================= -->
          <?php if($has_ld): ?>
          <div class="tab-pane fade show active" id="ld-content" role="tabpanel" aria-labelledby="ld-tab">
            <div class="permission-card">
              <form action="permission.php" method="post" id="ld_form">
                <div class="permission-card-header">
                  <div>
                    <h4 class="font-weight-bold mb-1" style="color: #0f172a;"><i class="fas fa-paw text-primary mr-2"></i>Livestock Development Privileges</h4>
                    <p class="text-muted mb-0 font-weight-500" style="font-size: 13.5px;">Configure view, add, and update access for all animal production and healthcare registries.</p>
                  </div>
                  <div class="action-toolbar">
                    <button type="button" class="btn-quick-toggle" onclick="toggleAllTiles('livestock-panel', true)"><i class="fas fa-check-double mr-1 text-success"></i> Select All</button>
                    <button type="button" class="btn-quick-toggle" onclick="toggleAllTiles('livestock-panel', false)"><i class="fas fa-times mr-1 text-danger"></i> Clear All</button>
                  </div>
                </div>

                <div class="card-body px-4 py-4" id="livestock-panel">
                  <!-- User Selection Group -->
                  <div class="row">
                    <div class="col-lg-6 col-12">
                      <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-2"><i class="fas fa-user-check text-primary mr-1"></i> Target Staff Member <span class="text-danger">*</span></label>
                        <select name="users" id="ld_users_select" class="form-control select2bs4" style="width: 100%;" onchange="loadUserPermissions(this.value, 'ld')">
                          <option value="">-- Choose User Account --</option>
                          <?php
                            $queryl = mysqli_query($con, "SELECT * FROM users WHERE prv_id='$uid' AND ldModule='on' AND userStatus != 'admin' ORDER BY firstname, lastname");
                            while($rowl = mysqli_fetch_array($queryl)){
                              $selected = ($preselected_user == $rowl['id']) ? 'selected' : '';
                              echo "<option value='{$rowl['id']}' {$selected}>" . htmlspecialchars($rowl['firstname'] . " " . $rowl['lastname']) . " (" . htmlspecialchars($rowl['email']) . ")</option>";
                            }
                          ?>
                        </select>
                      </div>
                    </div>
                  </div>

                  <!-- Live Selected User Card -->
                  <div class="user-preview-card d-none" id="ld_user_info_box">
                    <div class="user-avatar-placeholder" id="ld_avatar_initial">U</div>
                    <div>
                      <h6 class="font-weight-bold mb-0 text-dark" id="ld_user_name">Selected User</h6>
                      <p class="text-muted mb-0 font-weight-500" style="font-size: 13px;" id="ld_user_email">email@example.com</p>
                    </div>
                  </div>

                  <hr class="my-4">

                  <!-- Animal Production Category -->
                  <div class="permission-category-title">
                    <i class="fas fa-layer-group"></i> Animal Husbandry & Production Registries
                  </div>
                  <div class="permission-grid">
                    <!-- User Information -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-address-card"></i></div>
                        <div>
                          <p class="permission-label">የተጠቃሚው መረጃ</p>
                          <p class="permission-sub">Farmer Profile Info</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld1" id="ld_userinfo" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Association -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-users"></i></div>
                        <div>
                          <p class="permission-label">ማህበር</p>
                          <p class="permission-sub">Associations</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="lm2" id="ld_assoc" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Association Members -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-user-friends"></i></div>
                        <div>
                          <p class="permission-label">የማህበር አባላት</p>
                          <p class="permission-sub">Association Members</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="lm3" id="ld_assmember" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Institution -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-university"></i></div>
                        <div>
                          <p class="permission-label">ተቋም</p>
                          <p class="permission-sub">Institution Data</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="lm4" id="ld_institution" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Poultry (Hen) -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-egg"></i></div>
                        <div>
                          <p class="permission-label">ዶሮ</p>
                          <p class="permission-sub">Poultry / Hen Info</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld2" id="ld_hen" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Cattle (Kebiti) -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-cow"></i></div>
                        <div>
                          <p class="permission-label">ከብት</p>
                          <p class="permission-sub">Cattle / Dairy Info</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld3" id="ld_kebiti" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Sheep & Goat -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-hippo"></i></div>
                        <div>
                          <p class="permission-label">በግና ፍየል</p>
                          <p class="permission-sub">Sheep & Goat Info</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld4" id="ld_sheep" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Beekeeping (Honey) -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-archive"></i></div>
                        <div>
                          <p class="permission-label">ንብ</p>
                          <p class="permission-sub">Apiculture / Beekeeping</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld5" id="ld_beens" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Pig Farming -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-piggy-bank"></i></div>
                        <div>
                          <p class="permission-label">አሳማ</p>
                          <p class="permission-sub">Swine / Pig Info</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld6" id="ld_asema" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Fishery -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-fish"></i></div>
                        <div>
                          <p class="permission-label">አሳ</p>
                          <p class="permission-sub">Fisheries / Aquaculture</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld7" id="ld_fish" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Feed Processing -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-seedling"></i></div>
                        <div>
                          <p class="permission-label">መኖ</p>
                          <p class="permission-sub">Feed Processing</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld8" id="ld_meno" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Artificial Insemination -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-dna"></i></div>
                        <div>
                          <p class="permission-label">የማዳቀል አገልግሎት</p>
                          <p class="permission-sub">Artificial Insemination</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld09" id="ld_insemination" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Veterinary Health & Resource Category -->
                  <div class="permission-category-title mt-4">
                    <i class="fas fa-notes-medical"></i> Clinical Health, Vaccination & Resources
                  </div>
                  <div class="permission-grid">
                    <!-- Resources -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-cubes"></i></div>
                        <div>
                          <p class="permission-label">ግብአት</p>
                          <p class="permission-sub">Resource Allocation</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld9" id="ld_resources" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- Clinical Health -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-stethoscope"></i></div>
                        <div>
                          <p class="permission-label">የእንስሳት ጤና</p>
                          <p class="permission-sub">Veterinary Clinical Health</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld0" id="ld_health" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Action Authorities (Edit / Delete) -->
                  <div class="permission-category-title mt-4">
                    <i class="fas fa-user-shield"></i> Action Authorities
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-edit"></i></div>
                        <div>
                          <p class="permission-label">Can Edit Records</p>
                          <p class="permission-sub">Authorizes modifying entries</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld_can_edit" id="ld_can_edit" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #fee2e2; color: #b91c1c;"><i class="fas fa-trash-alt"></i></div>
                        <div>
                          <p class="permission-label">Can Delete Records</p>
                          <p class="permission-sub">Authorizes deleting entries</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld_can_delete" id="ld_can_delete" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                </div>

                <div class="card-footer bg-light px-4 py-3 text-right">
                  <button type="submit" name="ldpermission" class="btn-save-permission">
                    <i class="fas fa-save mr-2"></i> Save Livestock Privileges
                  </button>
                </div>
              </form>
            </div>
          </div>
          <?php endif; ?>

          <!-- ========================================================================= -->
          <!-- TAB 2: AGRICULTURE DEVELOPMENT (AD) -->
          <!-- ========================================================================= -->
          <?php if($has_ad): ?>
          <div class="tab-pane fade <?php echo !$has_ld ? 'show active' : ''; ?>" id="ad-content" role="tabpanel" aria-labelledby="ad-tab">
            <div class="permission-card">
              <form action="permission.php" method="post" id="ad_form">
                <div class="permission-card-header">
                  <div>
                    <h4 class="font-weight-bold mb-1" style="color: #0f172a;"><i class="fas fa-seedling text-primary mr-2"></i>Agriculture Development Privileges</h4>
                    <p class="text-muted mb-0 font-weight-500" style="font-size: 13.5px;">Control user access for crop production, agronomy, and land development registries.</p>
                  </div>
                  <div class="action-toolbar">
                    <button type="button" class="btn-quick-toggle" onclick="toggleAllTiles('ad-panel', true)"><i class="fas fa-check-double mr-1 text-success"></i> Select All</button>
                    <button type="button" class="btn-quick-toggle" onclick="toggleAllTiles('ad-panel', false)"><i class="fas fa-times mr-1 text-danger"></i> Clear All</button>
                  </div>
                </div>

                <div class="card-body px-4 py-4" id="ad-panel">
                  <div class="row">
                    <div class="col-lg-6 col-12">
                      <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-2"><i class="fas fa-user-check text-primary mr-1"></i> Target Staff Member <span class="text-danger">*</span></label>
                        <select name="users" id="ad_users_select" class="form-control select2bs4" style="width: 100%;" onchange="loadUserPermissions(this.value, 'ad')">
                          <option value="">-- Choose User Account --</option>
                          <?php
                            $queryad = mysqli_query($con, "SELECT * FROM users WHERE prv_id='$uid' AND adModule='on' AND userStatus != 'admin' ORDER BY firstname, lastname");
                            while($rowad = mysqli_fetch_array($queryad)){
                              $selected = ($preselected_user == $rowad['id']) ? 'selected' : '';
                              echo "<option value='{$rowad['id']}' {$selected}>" . htmlspecialchars($rowad['firstname'] . " " . $rowad['lastname']) . " (" . htmlspecialchars($rowad['email']) . ")</option>";
                            }
                          ?>
                        </select>
                      </div>
                    </div>
                  </div>

                  <div class="user-preview-card d-none" id="ad_user_info_box">
                    <div class="user-avatar-placeholder" id="ad_avatar_initial">U</div>
                    <div>
                      <h6 class="font-weight-bold mb-0 text-dark" id="ad_user_name">Selected User</h6>
                      <p class="text-muted mb-0 font-weight-500" style="font-size: 13px;" id="ad_user_email">email@example.com</p>
                    </div>
                  </div>

                  <hr class="my-4">

                  <div class="permission-category-title">
                    <i class="fas fa-leaf"></i> Agriculture Registry Privileges
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-user-circle"></i></div>
                        <div>
                          <p class="permission-label">የተጠቃሚው መረጃ</p>
                          <p class="permission-sub">Agronomist / User Profile</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld1" id="ad_ld1" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-tractor"></i></div>
                        <div>
                          <p class="permission-label">የግብርና ግብአት</p>
                          <p class="permission-sub">Agricultural Inputs & Seeds</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ld9" id="ad_ld9" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Action Authorities -->
                  <div class="permission-category-title mt-4">
                    <i class="fas fa-user-shield"></i> Action Authorities
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-edit"></i></div>
                        <div>
                          <p class="permission-label">Can Edit Records</p>
                          <p class="permission-sub">Authorizes modifying entries</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ad_can_edit" id="ad_can_edit" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #fee2e2; color: #b91c1c;"><i class="fas fa-trash-alt"></i></div>
                        <div>
                          <p class="permission-label">Can Delete Records</p>
                          <p class="permission-sub">Authorizes deleting entries</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="ad_can_delete" id="ad_can_delete" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                </div>

                <div class="card-footer bg-light px-4 py-3 text-right">
                  <button type="submit" name="adpermission" class="btn-save-permission">
                    <i class="fas fa-save mr-2"></i> Save Agriculture Privileges
                  </button>
                </div>
              </form>
            </div>
          </div>
          <?php endif; ?>

          <!-- ========================================================================= -->
          <!-- TAB 3: DISPLACED FARMERS & REHABILITATION (DFR) -->
          <!-- ========================================================================= -->
          <?php if($has_dfr): ?>
          <div class="tab-pane fade <?php echo (!$has_ld && !$has_ad) ? 'show active' : ''; ?>" id="dfr-content" role="tabpanel" aria-labelledby="dfr-tab">
            <div class="permission-card">
              <form action="permission.php" method="post" id="dfr_form">
                <div class="permission-card-header">
                  <div>
                    <h4 class="font-weight-bold mb-1" style="color: #0f172a;"><i class="fas fa-users text-primary mr-2"></i>Displaced Farmers & Rehabilitation Privileges</h4>
                    <p class="text-muted mb-0 font-weight-500" style="font-size: 13.5px;">Manage comprehensive privileges across family registry, compensation, finance, and property allotments.</p>
                  </div>
                  <div class="action-toolbar">
                    <button type="button" class="btn-quick-toggle" onclick="toggleAllTiles('dfr-panel', true)"><i class="fas fa-check-double mr-1 text-success"></i> Select All</button>
                    <button type="button" class="btn-quick-toggle" onclick="toggleAllTiles('dfr-panel', false)"><i class="fas fa-times mr-1 text-danger"></i> Clear All</button>
                  </div>
                </div>

                <div class="card-body px-4 py-4" id="dfr-panel">
                  <div class="row">
                    <div class="col-lg-6 col-12">
                      <div class="form-group mb-0">
                        <label class="font-weight-bold text-dark mb-2"><i class="fas fa-user-check text-primary mr-1"></i> Target Staff Member <span class="text-danger">*</span></label>
                        <select name="users" id="dfr_users_select" class="form-control select2bs4" style="width: 100%;" onchange="loadUserPermissions(this.value, 'dfr')">
                          <option value="">-- Choose User Account --</option>
                          <?php
                            $querydfr = mysqli_query($con, "SELECT * FROM users WHERE prv_id='$uid' AND fdrModule='on' AND userStatus != 'admin' ORDER BY firstname, lastname");
                            while($rowdfr = mysqli_fetch_array($querydfr)){
                              $selected = ($preselected_user == $rowdfr['id']) ? 'selected' : '';
                              echo "<option value='{$rowdfr['id']}' {$selected}>" . htmlspecialchars($rowdfr['firstname'] . " " . $rowdfr['lastname']) . " (" . htmlspecialchars($rowdfr['email']) . ")</option>";
                            }
                          ?>
                        </select>
                      </div>
                    </div>
                  </div>

                  <div class="user-preview-card d-none" id="dfr_user_info_box">
                    <div class="user-avatar-placeholder" id="dfr_avatar_initial">U</div>
                    <div>
                      <h6 class="font-weight-bold mb-0 text-dark" id="dfr_user_name">Selected User</h6>
                      <p class="text-muted mb-0 font-weight-500" style="font-size: 13px;" id="dfr_user_email">email@example.com</p>
                    </div>
                  </div>

                  <hr class="my-4">

                  <!-- Farmer & Land Group -->
                  <div class="permission-category-title">
                    <i class="fas fa-id-card"></i> Farmer, Family & Possession
                  </div>
                  <div class="permission-grid">
                    <!-- DFR 1 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-user"></i></div>
                        <div>
                          <p class="permission-label">የአርሶ አደር መረጃ</p>
                          <p class="permission-sub">Primary Farmer Registry</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr1" id="dfr_dfr1" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 2 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-users-cog"></i></div>
                        <div>
                          <p class="permission-label">የቤተሰብ መረጃ</p>
                          <p class="permission-sub">Family Members Data</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr2" id="dfr_dfr2" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 3 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-map"></i></div>
                        <div>
                          <p class="permission-label">ይዞታ መረጃ</p>
                          <p class="permission-sub">Claimed Possession</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr3" id="dfr_dfr3" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 4 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-map-marked"></i></div>
                        <div>
                          <p class="permission-label">ያልተከፈለ ይዞታ</p>
                          <p class="permission-sub">Unclaimed Possession</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr4" id="dfr_dfr4" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Association & Rehabilitation Group -->
                  <div class="permission-category-title mt-4">
                    <i class="fas fa-sitemap"></i> Associations & Capacity Building
                  </div>
                  <div class="permission-grid">
                    <!-- DFR 5 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-hands-helping"></i></div>
                        <div>
                          <p class="permission-label">ማህበር</p>
                          <p class="permission-sub">Association Profiles</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr5" id="dfr_dfr5" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 6 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-user-friends"></i></div>
                        <div>
                          <p class="permission-label">የማህበር አባላት</p>
                          <p class="permission-sub">Association Members</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr6" id="dfr_dfr6" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 7 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-graduation-cap"></i></div>
                        <div>
                          <p class="permission-label">የስልጠና መረጃ</p>
                          <p class="permission-sub">Trainees Information</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr7" id="dfr_dfr7" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 8 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-coins"></i></div>
                        <div>
                          <p class="permission-label">የፋይናንስ መረጃ</p>
                          <p class="permission-sub">Finance Records</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr8" id="dfr_dfr8" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Property & Support Allocation Group -->
                  <div class="permission-category-title mt-4">
                    <i class="fas fa-city"></i> Asset, Housing & Property Allotments
                  </div>
                  <div class="permission-grid">
                    <!-- DFR 9 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-store"></i></div>
                        <div>
                          <p class="permission-label">የሱቅ መረጃ</p>
                          <p class="permission-sub">Shop House Allocation</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr9" id="dfr_dfr9" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 0 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-hand-holding-heart"></i></div>
                        <div>
                          <p class="permission-label">የቀጥታ ድጋፍ</p>
                          <p class="permission-sub">Direct Support Assistance</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr0" id="dfr_dfr0" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 10 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-tools"></i></div>
                        <div>
                          <p class="permission-label">የማሽነሪ መረጃ</p>
                          <p class="permission-sub">Machinery & Equipment</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr10" id="dfr_dfr10" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 11 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-building"></i></div>
                        <div>
                          <p class="permission-label">ኮንዶሚኒየም ዕጣ</p>
                          <p class="permission-sub">Condominium Lot Registry</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr11" id="dfr_dfr11" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 12 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-file-contract"></i></div>
                        <div>
                          <p class="permission-label">የተዋዋሉ</p>
                          <p class="permission-sub">Contract Agreements</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr12" id="dfr_dfr12" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 13 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-key"></i></div>
                        <div>
                          <p class="permission-label">ቁልፍና ካርታ የወሰዱ</p>
                          <p class="permission-sub">Keys & Title Deeds Issued</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr13" id="dfr_dfr13" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 14 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-award"></i></div>
                        <div>
                          <p class="permission-label">ድጋፍ ያገኙ ማህበራት</p>
                          <p class="permission-sub">Supported Associations</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr14" id="dfr_dfr14" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <!-- DFR 15 -->
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-chart-line"></i></div>
                        <div>
                          <p class="permission-label">ኢንቨስትመንት አርሶ አደር</p>
                          <p class="permission-sub">Farmers in Investment</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr15" id="dfr_dfr15" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Action Authorities -->
                  <div class="permission-category-title mt-4">
                    <i class="fas fa-user-shield"></i> Action Authorities
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-edit"></i></div>
                        <div>
                          <p class="permission-label">Can Edit Records</p>
                          <p class="permission-sub">Authorizes modifying entries</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr_can_edit" id="dfr_can_edit" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #fee2e2; color: #b91c1c;"><i class="fas fa-trash-alt"></i></div>
                        <div>
                          <p class="permission-label">Can Delete Records</p>
                          <p class="permission-sub">Authorizes deleting entries</p>
                        </div>
                      </div>
                      <label class="custom-switch-ios" onclick="event.stopPropagation();">
                        <input type="checkbox" name="dfr_can_delete" id="dfr_can_delete" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                </div>

                <div class="card-footer bg-light px-4 py-3 text-right">
                  <button type="submit" name="dfrpermission" class="btn-save-permission">
                    <i class="fas fa-save mr-2"></i> Save DFR Privileges
                  </button>
                </div>
              </form>
            </div>
          </div>
          <?php endif; ?>

        </div>
      </div>
    </section>
  </div>

  <!-- Footer -->
  <?php include("includes/footer.php"); ?>
</div>

<!-- Core Scripts -->
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>

<script>
$(function () {
  $('.select2bs4').select2({ theme: 'bootstrap4' });
  
  // Sync all tiles initial state
  document.querySelectorAll('.permission-tile input[type="checkbox"]').forEach(function(chk) {
    syncTileState(chk);
  });

  // If a preselected user was passed in URL, trigger load
  var preId = "<?php echo $preselected_user; ?>";
  if (preId && preId !== "0") {
    <?php if($has_ld): ?>loadUserPermissions(preId, 'ld');<?php endif; ?>
    <?php if($has_ad): ?>loadUserPermissions(preId, 'ad');<?php endif; ?>
    <?php if($has_dfr): ?>loadUserPermissions(preId, 'dfr');<?php endif; ?>
  }
});

function toggleTile(tileElement) {
  var checkbox = tileElement.querySelector('input[type="checkbox"]');
  if (checkbox) {
    checkbox.checked = !checkbox.checked;
    syncTileState(checkbox);
  }
}

function syncTileState(chk) {
  var tile = chk.closest('.permission-tile');
  if (tile) {
    if (chk.checked) {
      tile.classList.add('selected');
    } else {
      tile.classList.remove('selected');
    }
  }
}

function toggleAllTiles(panelId, selectAll) {
  var panel = document.getElementById(panelId);
  if (panel) {
    var checkboxes = panel.querySelectorAll('input[type="checkbox"]');
    checkboxes.forEach(function(chk) {
      chk.checked = selectAll;
      syncTileState(chk);
    });
  }
}

function loadUserPermissions(userId, moduleType) {
  if (!userId) {
    var panelId = (moduleType === 'ld') ? 'livestock-panel' : (moduleType === 'dfr' ? 'dfr-panel' : 'ad-panel');
    toggleAllTiles(panelId, false);
    var infoBox = document.getElementById(moduleType + '_user_info_box');
    if (infoBox) infoBox.classList.add('d-none');
    return;
  }

  fetch('permission.php?get_user_permissions=1&user_id=' + encodeURIComponent(userId))
    .then(function(response) { return response.json(); })
    .then(function(data) {
      if (!data.success) return;

      var user = data.user;
      if (user) {
        var infoBox = document.getElementById(moduleType + '_user_info_box');
        if (infoBox) {
          infoBox.classList.remove('d-none');
          var nameElem = document.getElementById(moduleType + '_user_name');
          var emailElem = document.getElementById(moduleType + '_user_email');
          var avatarElem = document.getElementById(moduleType + '_avatar_initial');
          if (nameElem) nameElem.textContent = (user.firstname || '') + ' ' + (user.lastname || '');
          if (emailElem) emailElem.textContent = (user.email || '') + ' (' + (user.userStatus || '') + ')';
          if (avatarElem) avatarElem.textContent = (user.firstname ? user.firstname.charAt(0).toUpperCase() : 'U');
        }
      }

      // Populate DFR checkboxes if module is DFR
      if (moduleType === 'dfr' && data.dfr) {
        var d = data.dfr;
        for (var i = 0; i <= 15; i++) {
          var fieldName = 'dfr' + i;
          var chk = document.getElementById('dfr_' + fieldName);
          if (chk) {
            chk.checked = (d[fieldName] === 'on' || d[fieldName] == '1');
            syncTileState(chk);
          }
        }
        var dfrEdit = document.getElementById('dfr_can_edit');
        var dfrDel  = document.getElementById('dfr_can_delete');
        if (dfrEdit) { dfrEdit.checked = (d['can_edit'] === 'on'); syncTileState(dfrEdit); }
        if (dfrDel)  { dfrDel.checked  = (d['can_delete'] === 'on'); syncTileState(dfrDel); }
      }

      // Populate Livestock (LD) checkboxes if module is LD
      if (moduleType === 'ld' && data.ld) {
        var l = data.ld;
        var fields = ['userinfo', 'assoc', 'assmember', 'institution', 'hen', 'kebiti', 'sheep', 'beens', 'asema', 'fish', 'meno', 'insemination', 'resources', 'health', 'can_edit', 'can_delete'];
        fields.forEach(function(f) {
          var chk = document.getElementById('ld_' + f);
          if (chk) {
            chk.checked = (l[f] === 'on' || l[f] == '1');
            syncTileState(chk);
          }
        });
      }

      // Populate AD checkboxes
      if (moduleType === 'ad' && data.ld) {
        var l = data.ld;
        var chk1   = document.getElementById('ad_ld1');
        var chk9   = document.getElementById('ad_ld9');
        var adEdit = document.getElementById('ad_can_edit');
        var adDel  = document.getElementById('ad_can_delete');
        if (chk1)   { chk1.checked   = (l['userinfo']   === 'on' || l['userinfo']   == '1'); syncTileState(chk1); }
        if (chk9)   { chk9.checked   = (l['resources']  === 'on' || l['resources']  == '1'); syncTileState(chk9); }
        if (adEdit) { adEdit.checked = (l['ad_can_edit']   === 'on'); syncTileState(adEdit); }
        if (adDel)  { adDel.checked  = (l['ad_can_delete']  === 'on'); syncTileState(adDel); }
      }
    })
    .catch(function(err) {
      console.error('Error loading permissions:', err);
    });
}
</script>
</body>
</html>
