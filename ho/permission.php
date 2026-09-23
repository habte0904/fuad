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

$errors = "";
$succes = "";
$successmsg = "";
$errormsg = "";
$fillmessage = "";

$successmsgad = "";
$errormsgad = "";
$fillmessagead = "";

$successmsgdfr = "";
$errormsgdfr = "";
$fillmessagedfr = "";

if(empty($_SESSION['hoadmin'])) { 
    header('location:../index.php');
    exit();
}
$uid = $_SESSION['id'] ?? '';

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
if(isset($_POST['ldpermission'])) {
    $users = $_POST['users'] ?? '';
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
        if(mysqli_num_rows($sql) > 0){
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
if(isset($_POST['adpermission'])) {
    $users = $_POST['users'] ?? '';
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
        if(mysqli_num_rows($sql) > 0){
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
if(isset($_POST['dfrpermission'])) {
    $users = $_POST['users'] ?? '';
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
        if(mysqli_num_rows($sqld) > 0){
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

// Count statistics for overview badges
$total_users_q = mysqli_query($con, "SELECT COUNT(*) as c FROM users WHERE userStatus != 'admin'");
$total_users_count = mysqli_fetch_assoc($total_users_q)['c'] ?? 0;

$dfr_perm_q = mysqli_query($con, "SELECT COUNT(*) as c FROM permissions1");
$dfr_perm_count = mysqli_fetch_assoc($dfr_perm_q)['c'] ?? 0;

$ld_perm_q = mysqli_query($con, "SELECT COUNT(*) as c FROM permissions");
$ld_perm_count = mysqli_fetch_assoc($ld_perm_q)['c'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Access Permissions | FUADIMS</title>

  <!-- Google Fonts & Icons -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css">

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
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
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
                    <div style="font-size: 11px; text-transform: uppercase; opacity: 0.85;">Total Users</div>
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
          <div class="alert alert-custom alert-custom-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle fa-lg"></i>
            <div>
              <strong>Success!</strong> 
              <?php echo htmlentities($successmsg . $successmsgad . $successmsgdfr); ?>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>

        <?php if(!empty($errormsg) || !empty($errormsgad) || !empty($errormsgdfr)): ?>
          <div class="alert alert-custom alert-custom-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle fa-lg"></i>
            <div>
              <strong>Notice:</strong> 
              <?php echo htmlentities($errormsg . $errormsgad . $errormsgdfr); ?>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>

        <!-- Module Navigation Tabs -->
        <ul class="nav nav-tabs nav-tabs-custom" id="permissionTabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active" id="dfr-tab" data-toggle="tab" href="#dfr-panel" role="tab">
              <i class="fas fa-seedling"></i> DFR Module Permissions (የአርሶ አደር መልሶ ማቋቋም)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="livestock-tab" data-toggle="tab" href="#livestock-panel" role="tab">
              <i class="fas fa-paw"></i> Livestock (LD) Module Permissions (የእንስሳት ሀብት)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="ad-tab" data-toggle="tab" href="#ad-panel" role="tab">
              <i class="fas fa-tractor"></i> AD Module Permissions (የግብርና ልማት)
            </a>
          </li>
        </ul>

        <!-- Tab Content Panels -->
        <div class="tab-content" id="permissionTabsContent">

          <!-- ==================================================== -->
          <!-- 1. DFR PERMISSION TAB                                -->
          <!-- ==================================================== -->
          <div class="tab-pane fade show active" id="dfr-panel" role="tabpanel">
            <div class="card permission-card">
              <form action="permission.php" method="post" id="form-dfr">
                <div class="permission-card-header">
                  <div style="flex: 1; max-width: 450px;">
                    <label class="font-weight-bold text-dark mb-1">
                      <i class="fas fa-user-check text-success mr-1"></i> Select Staff User for DFR Module
                    </label>
                    <select name="users" id="dfr_user_select" class="form-control select2bs4" style="width: 100%;" required onchange="loadUserPermissions(this.value, 'dfr')">
                      <option value="">-- Choose User to Assign / Edit Permissions --</option>
                      <?php
                        $query_fdr = mysqli_query($con, "SELECT * FROM users WHERE fdrModule='on' OR userStatus!='admin' ORDER BY firstname ASC");
                        while($row_u = mysqli_fetch_array($query_fdr)){
                      ?>   
                        <option value="<?php echo htmlentities($row_u['id']);?>">
                          <?php echo htmlentities($row_u['firstname'] . " " . $row_u['lastname']); ?> (<?php echo htmlentities($row_u['email']); ?>)
                        </option>
                      <?php } ?>
                    </select>
                  </div>

                  <div class="action-toolbar">
                    <button type="button" class="btn btn-quick-toggle" onclick="toggleAllTiles('dfr-panel', true)">
                      <i class="fas fa-check-double text-success mr-1"></i> Select All
                    </button>
                    <button type="button" class="btn btn-quick-toggle" onclick="toggleAllTiles('dfr-panel', false)">
                      <i class="fas fa-times text-danger mr-1"></i> Deselect All
                    </button>
                  </div>
                </div>

                <div class="card-body px-4 py-3">
                  <!-- User Preview Badge -->
                  <div id="dfr_user_info_box" class="user-preview-card d-none">
                    <div class="user-avatar-placeholder" id="dfr_avatar_initial">U</div>
                    <div>
                      <div class="font-weight-bold text-dark" id="dfr_user_name">User Full Name</div>
                      <div class="text-muted small" id="dfr_user_email">user@fuadims.gov.et</div>
                    </div>
                    <div class="ml-auto" id="dfr_badge_status">
                      <span class="badge badge-success px-3 py-2"><i class="fas fa-check-circle mr-1"></i> Ready to configure</span>
                    </div>
                  </div>

                  <!-- Category 1: Farmer & Family Core Records -->
                  <div class="permission-category-title">
                    <i class="fas fa-id-card"></i> 1. Farmers & Household Records
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-user"></i></div>
                        <div>
                          <div class="permission-label">አ/አደር (Farmer Registry)</div>
                          <div class="permission-sub">View & manage registered farmers</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr1" id="dfr_dfr1" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-users"></i></div>
                        <div>
                          <div class="permission-label">ቤተሰብ (Family Members)</div>
                          <div class="permission-sub">Farmer family records & dependents</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr2" id="dfr_dfr2" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-graduation-cap"></i></div>
                        <div>
                          <div class="permission-label">ሰልጣኞች (Trainees Info)</div>
                          <div class="permission-sub">Vocational & rehabilitation training</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr7" id="dfr_dfr7" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-briefcase"></i></div>
                        <div>
                          <div class="permission-label">በኢንቨስትመንት የተሰመሩ</div>
                          <div class="permission-sub">Farmers engaged in investments</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr15" id="dfr_dfr15" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Category 2: Land Possession & Compensation -->
                  <div class="permission-category-title">
                    <i class="fas fa-map-marked-alt"></i> 2. Land Possession & Properties
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-vector-square"></i></div>
                        <div>
                          <div class="permission-label">የተወሰደ ይዞታ (Claimed Land)</div>
                          <div class="permission-sub">Claimed land possessions</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr3" id="dfr_dfr3" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-mountain"></i></div>
                        <div>
                          <div class="permission-label">ያልተወሰደ ይዞታ (Unclaimed Land)</div>
                          <div class="permission-sub">Unclaimed land possessions</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr4" id="dfr_dfr4" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-building"></i></div>
                        <div>
                          <div class="permission-label">ኮንዶሚኒየም መረጃ (Condominium)</div>
                          <div class="permission-sub">Condominium lot allocations</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr11" id="dfr_dfr11" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-store"></i></div>
                        <div>
                          <div class="permission-label">የጋራ መኖሪያ ቤት ሱቅ (Shop House)</div>
                          <div class="permission-sub">Commercial / shop house lottery</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr9" id="dfr_dfr9" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-file-contract"></i></div>
                        <div>
                          <div class="permission-label">የተዋዋሉ መረጃ (Contracted)</div>
                          <div class="permission-sub">Contracted beneficiaries</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr12" id="dfr_dfr12" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-key"></i></div>
                        <div>
                          <div class="permission-label">ቁልፍና ካርታ የወሰዱ</div>
                          <div class="permission-sub">Handed over keys & title deeds</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr13" id="dfr_dfr13" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Category 3: Associations & Support Programs -->
                  <div class="permission-category-title">
                    <i class="fas fa-hand-holding-heart"></i> 3. Associations & Direct Support
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-sitemap"></i></div>
                        <div>
                          <div class="permission-label">ማህበር (Associations)</div>
                          <div class="permission-sub">Farmer associations registry</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr5" id="dfr_dfr5" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-user-friends"></i></div>
                        <div>
                          <div class="permission-label">የማህበር አባላት (Members)</div>
                          <div class="permission-sub">Association membership rosters</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr6" id="dfr_dfr6" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-coins"></i></div>
                        <div>
                          <div class="permission-label">ፋይናንስ (Finance Management)</div>
                          <div class="permission-sub">Financial records & disbursements</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr8" id="dfr_dfr8" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-donate"></i></div>
                        <div>
                          <div class="permission-label">ቀጥታ ድጋፍ (Direct Support)</div>
                          <div class="permission-sub">Monthly stipend & living support</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr0" id="dfr_dfr0" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-cogs"></i></div>
                        <div>
                          <div class="permission-label">ማሽነሪ መረጃ (Machinery)</div>
                          <div class="permission-sub">Agricultural machinery & equipment</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr10" id="dfr_dfr10" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-award"></i></div>
                        <div>
                          <div class="permission-label">ድጋፍ ያገኙ ነባር ማህበራት</div>
                          <div class="permission-sub">Supported existing associations</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr14" id="dfr_dfr14" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>
                </div>

                  <!-- Special Action Permissions (Edit / Delete) for DFR -->
                  <div class="permission-category-title" style="color: #b45309; margin-top: 24px;">
                    <i class="fas fa-bolt" style="color: #d97706;"></i> ⚡ ልዩ የተግባር ፈቃዶች (Action Permissions: Edit &amp; Delete)
                  </div>
                  <div class="alert mb-3" style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 10px; padding: 12px 16px; font-size: 13px; color: #92400e;">
                    <i class="fas fa-shield-alt mr-1"></i> <strong>ማስታወሻ፡</strong> Admin ተጠቃሚዎች ሙሉ ፈቃድ አላቸው። ለሌሎች ተጠቃሚዎች፡ ይህ ፈቃድ <strong>DFR ሞጁል</strong> ላይ ብቻ ተፅዕኖ ይኖረዋል።
                  </div>
                  <div class="permission-grid mb-3">
                    <div class="permission-tile" onclick="toggleTile(this)" style="border: 1.5px solid #f59e0b; background: #fffdf5;">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #fef3c7; color: #d97706;"><i class="fas fa-edit"></i></div>
                        <div>
                          <div class="permission-label" style="color: #92400e;">መረጃ የማስተካከል ፈቃድ (Can Edit)</div>
                          <div class="permission-sub">Allow user to edit DFR records</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr_can_edit" id="dfr_can_edit" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)" style="border: 1.5px solid #ef4444; background: #fff8f8;">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #fee2e2; color: #dc2626;"><i class="fas fa-trash-alt"></i></div>
                        <div>
                          <div class="permission-label" style="color: #b91c1c;">መረጃ የመሰረዝ ፈቃድ (Can Delete)</div>
                          <div class="permission-sub">Allow user to delete DFR records</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="dfr_can_delete" id="dfr_can_delete" class="dfr-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between align-items-center">
                  <span class="text-muted small"><i class="fas fa-info-circle mr-1"></i> Changes take effect on next login or page reload.</span>
                  <button type="submit" name="dfrpermission" class="btn btn-save-permission">
                    <i class="fas fa-save mr-2"></i> Save DFR Permissions
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- ==================================================== -->
          <!-- 2. LIVESTOCK (LD) PERMISSION TAB                     -->
          <!-- ==================================================== -->
          <div class="tab-pane fade" id="livestock-panel" role="tabpanel">
            <div class="card permission-card">
              <form action="permission.php" method="post" id="form-ld">
                <div class="permission-card-header">
                  <div style="flex: 1; max-width: 450px;">
                    <label class="font-weight-bold text-dark mb-1">
                      <i class="fas fa-user-check text-info mr-1"></i> Select Staff User for Livestock (LD) Module
                    </label>
                    <select name="users" id="ld_user_select" class="form-control select2bs4" style="width: 100%;" required onchange="loadUserPermissions(this.value, 'ld')">
                      <option value="">-- Choose User to Assign / Edit Permissions --</option>
                      <?php
                        $query_ld = mysqli_query($con, "SELECT * FROM users ORDER BY firstname ASC");
                        while($row_u = mysqli_fetch_array($query_ld)){
                      ?>   
                        <option value="<?php echo htmlentities($row_u['id']);?>">
                          <?php echo htmlentities($row_u['firstname'] . " " . $row_u['lastname']); ?> (<?php echo htmlentities($row_u['email']); ?><?php echo !empty($row_u['userStatus']) ? ' - ' . htmlentities($row_u['userStatus']) : ''; ?>)
                        </option>
                      <?php } ?>
                    </select>
                  </div>

                  <div class="action-toolbar">
                    <button type="button" class="btn btn-quick-toggle" onclick="toggleAllTiles('livestock-panel', true)">
                      <i class="fas fa-check-double text-success mr-1"></i> Select All
                    </button>
                    <button type="button" class="btn btn-quick-toggle" onclick="toggleAllTiles('livestock-panel', false)">
                      <i class="fas fa-times text-danger mr-1"></i> Deselect All
                    </button>
                  </div>
                </div>

                <div class="card-body px-4 py-3">
                  <!-- User Preview Badge -->
                  <div id="ld_user_info_box" class="user-preview-card d-none mb-3">
                    <div class="user-avatar-placeholder" id="ld_avatar_initial">U</div>
                    <div>
                      <div class="font-weight-bold text-dark" id="ld_user_name">User Full Name</div>
                      <div class="text-muted small" id="ld_user_email">user@fuadims.gov.et</div>
                    </div>
                    <div class="ml-auto" id="ld_badge_status">
                      <span class="badge badge-success px-3 py-2"><i class="fas fa-check-circle mr-1"></i> Ready to configure</span>
                    </div>
                  </div>

                  <!-- Special Action Permissions (Edit / Delete) -->
                  <div class="permission-category-title" style="color: #b45309;">
                    <i class="fas fa-bolt" style="color: #d97706;"></i> ⚡ ልዩ የተግባር ፈቃዶች (Action Permissions: Edit & Delete)
                  </div>
                  <div class="alert mb-3" style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 10px; padding: 12px 16px; font-size: 13px; color: #92400e;">
                    <i class="fas fa-shield-alt mr-1"></i> <strong>ማስታወሻ፡</strong> አስተዳዳሪ (Super Admin) ለተጠቃሚዎች የማስተካከል (Edit) እና የመሰረዝ (Delete) ፈቃድ እዚህ ይሰጣል። ፈቃድ የተሰጠው ተጠቃሚ ብቻ በዳሽቦርዱ ላይ የማስተካከል ወይም የመሰረዝ ቁልፎችን ያገኛል። (ማስታወሻ፡ Admin ተጠቃሚዎች በነባሪነት ሙሉ ፈቃድ አላቸው)።
                  </div>
                  <div class="permission-grid mb-4">
                    <div class="permission-tile" onclick="toggleTile(this)" style="border: 1.5px solid #f59e0b; background: #fffdf5;">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #fef3c7; color: #d97706;"><i class="fas fa-edit"></i></div>
                        <div>
                          <div class="permission-label" style="color: #92400e;">መረጃ የማስተካከል ፈቃድ (Can Edit)</div>
                          <div class="permission-sub">Allow user to edit livestock records</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld_can_edit" id="ld_can_edit" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)" style="border: 1.5px solid #ef4444; background: #fff8f8;">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #fee2e2; color: #dc2626;"><i class="fas fa-trash-alt"></i></div>
                        <div>
                          <div class="permission-label" style="color: #b91c1c;">መረጃ የመሰረዝ ፈቃድ (Can Delete)</div>
                          <div class="permission-sub">Allow user to delete livestock records</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld_can_delete" id="ld_can_delete" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Category 1: Profile & Institutions -->
                  <div class="permission-category-title">
                    <i class="fas fa-building"></i> 1. Organization & Profiles
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-id-badge"></i></div>
                        <div>
                          <div class="permission-label">የተጠቃሚው መረጃ (User Info)</div>
                          <div class="permission-sub">Livestock user / farmer profiles</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld1" id="ld_userinfo" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-users-cog"></i></div>
                        <div>
                          <div class="permission-label">ማህበር (Associations)</div>
                          <div class="permission-sub">Livestock associations</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="lm2" id="ld_assoc" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-address-book"></i></div>
                        <div>
                          <div class="permission-label">የማህበር አባላት (Members)</div>
                          <div class="permission-sub">Livestock association members</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="lm3" id="ld_assmember" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-landmark"></i></div>
                        <div>
                          <div class="permission-label">ተቋም (Institutions)</div>
                          <div class="permission-sub">Livestock institutions & centers</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="lm4" id="ld_institution" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Category 2: Animals & Products -->
                  <div class="permission-category-title">
                    <i class="fas fa-paw"></i> 2. Livestock & Animal Production
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-egg"></i></div>
                        <div>
                          <div class="permission-label">ዶሮ (Poultry / Chicken)</div>
                          <div class="permission-sub">Poultry farming & egg data</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld2" id="ld_hen" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-hippo"></i></div>
                        <div>
                          <div class="permission-label">ከብት (Cattle & Dairy)</div>
                          <div class="permission-sub">Dairy cows & cattle records</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld3" id="ld_kebiti" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-horse-head"></i></div>
                        <div>
                          <div class="permission-label">በግና ፍየል (Sheep & Goat)</div>
                          <div class="permission-sub">Small ruminants production</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld4" id="ld_sheep" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-archive"></i></div>
                        <div>
                          <div class="permission-label">ንብ (Beekeeping / Honey)</div>
                          <div class="permission-sub">Apiculture & honey production</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld5" id="ld_beens" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-piggy-bank"></i></div>
                        <div>
                          <div class="permission-label">አሳማ (Piggery)</div>
                          <div class="permission-sub">Pig farming records</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld6" id="ld_asema" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-fish"></i></div>
                        <div>
                          <div class="permission-label">አሳ ዕርባታ (Fishery)</div>
                          <div class="permission-sub">Fish farming & aquaculture</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld7" id="ld_fish" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Category 3: Feed, Health & Inputs -->
                  <div class="permission-category-title">
                    <i class="fas fa-stethoscope"></i> 3. Animal Health, Insemination & Feed
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-mortar-pestle"></i></div>
                        <div>
                          <div class="permission-label">መኖ ማቀነባበር (Feed Processing)</div>
                          <div class="permission-sub">Animal feed & nutrition records</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld8" id="ld_meno" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-syringe"></i></div>
                        <div>
                          <div class="permission-label">የማዳቀል አገልግሎት (Insemination)</div>
                          <div class="permission-sub">Artificial insemination data</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld09" id="ld_insemination" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-cubes"></i></div>
                        <div>
                          <div class="permission-label">የግብአት መረጃ (Resources & Inputs)</div>
                          <div class="permission-sub">Farming inputs & equipment</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld9" id="ld_resources" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-notes-medical"></i></div>
                        <div>
                          <div class="permission-label">የጤና መረጃ (Health & Vaccines)</div>
                          <div class="permission-sub">Treatments, vaccines & clinical</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld0" id="ld_health" class="ld-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>
                </div>

                <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between align-items-center">
                  <span class="text-muted small"><i class="fas fa-info-circle mr-1"></i> Changes take effect immediately.</span>
                  <button type="submit" name="ldpermission" class="btn btn-save-permission">
                    <i class="fas fa-save mr-2"></i> Save Livestock Permissions
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- ==================================================== -->
          <!-- 3. AGRICULTURE DEVELOPMENT (AD) TAB                  -->
          <!-- ==================================================== -->
          <div class="tab-pane fade" id="ad-panel" role="tabpanel">
            <div class="card permission-card">
              <form action="permission.php" method="post" id="form-ad">
                <div class="permission-card-header">
                  <div style="flex: 1; max-width: 450px;">
                    <label class="font-weight-bold text-dark mb-1">
                      <i class="fas fa-user-check text-warning mr-1"></i> Select Staff User for AD Module
                    </label>
                    <select name="users" id="ad_user_select" class="form-control select2bs4" style="width: 100%;" required onchange="loadUserPermissions(this.value, 'ad')">
                      <option value="">-- Choose User to Assign / Edit Permissions --</option>
                      <?php
                        $query_ad = mysqli_query($con, "SELECT * FROM users WHERE adModule='on' OR userStatus!='admin' ORDER BY firstname ASC");
                        while($row_u = mysqli_fetch_array($query_ad)){
                      ?>   
                        <option value="<?php echo htmlentities($row_u['id']);?>">
                          <?php echo htmlentities($row_u['firstname'] . " " . $row_u['lastname']); ?> (<?php echo htmlentities($row_u['email']); ?>)
                        </option>
                      <?php } ?>
                    </select>
                  </div>

                  <div class="action-toolbar">
                    <button type="button" class="btn btn-quick-toggle" onclick="toggleAllTiles('ad-panel', true)">
                      <i class="fas fa-check-double text-success mr-1"></i> Select All
                    </button>
                    <button type="button" class="btn btn-quick-toggle" onclick="toggleAllTiles('ad-panel', false)">
                      <i class="fas fa-times text-danger mr-1"></i> Deselect All
                    </button>
                  </div>
                </div>

                <div class="card-body px-4 py-3">
                  <!-- User Preview Badge -->
                  <div id="ad_user_info_box" class="user-preview-card d-none mb-3">
                    <div class="user-avatar-placeholder" id="ad_avatar_initial">U</div>
                    <div>
                      <div class="font-weight-bold text-dark" id="ad_user_name">User Full Name</div>
                      <div class="text-muted small" id="ad_user_email">user@fuadims.gov.et</div>
                    </div>
                    <div class="ml-auto" id="ad_badge_status">
                      <span class="badge badge-success px-3 py-2"><i class="fas fa-check-circle mr-1"></i> Ready to configure</span>
                    </div>
                  </div>
                  <div class="permission-category-title">
                    <i class="fas fa-tractor"></i> Agriculture Development Permissions
                  </div>
                  <div class="permission-grid">
                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-user-edit"></i></div>
                        <div>
                          <div class="permission-label">የተጠቃሚው መረጃ (User Info)</div>
                          <div class="permission-sub">AD farmer profile & general info</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld1" id="ad_ld1" class="ad-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap"><i class="fas fa-seedling"></i></div>
                        <div>
                          <div class="permission-label">የግብርና ግብአቶች (Crops & Inputs)</div>
                          <div class="permission-sub">Crop resources & extension services</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ld9" id="ad_ld9" class="ad-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>
                  </div>

                  <!-- Special Action Permissions (Edit / Delete) for AD -->
                  <div class="permission-category-title mt-4" style="color: #b45309;">
                    <i class="fas fa-bolt" style="color: #d97706;"></i> ⚡ ልዩ የተግባር ፈቃዶች (Action Permissions: Edit & Delete)
                  </div>
                  <div class="alert mb-3" style="background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 10px; padding: 12px 16px; font-size: 13px; color: #92400e;">
                    <i class="fas fa-shield-alt mr-1"></i> <strong>ማስታወሻ፡</strong> አስተዳዳሪ (Super Admin) ለተጠቃሚዎች በግብርና ልማት (AD) ዘርፍ የማስተካከል (Edit) እና የመሰረዝ (Delete) ፈቃድ እዚህ ይሰጣል። ፈቃድ የተሰጠው ተጠቃሚ ብቻ በግብርና ልማት ዳሽቦርድ ላይ የማስተካከል ወይም የመሰረዝ ቁልፎችን ያገኛል። (ማስታወሻ፡ Admin ተጠቃሚዎች በነባሪነት ሙሉ ፈቃድ አላቸው)።
                  </div>
                  <div class="permission-grid mb-4">
                    <div class="permission-tile" onclick="toggleTile(this)" style="border: 1.5px solid #f59e0b; background: #fffdf5;">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #fef3c7; color: #d97706;"><i class="fas fa-edit"></i></div>
                        <div>
                          <div class="permission-label" style="color: #92400e;">መረጃ የማስተካከል ፈቃድ (Can Edit)</div>
                          <div class="permission-sub">Allow user to edit AD records</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ad_can_edit" id="ad_can_edit" class="ad-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="permission-tile" onclick="toggleTile(this)" style="border: 1.5px solid #ef4444; background: #fff8f8;">
                      <div class="d-flex align-items-center">
                        <div class="icon-wrap" style="background: #fee2e2; color: #dc2626;"><i class="fas fa-trash-alt"></i></div>
                        <div>
                          <div class="permission-label" style="color: #b91c1c;">መረጃ የመሰረዝ ፈቃድ (Can Delete)</div>
                          <div class="permission-sub">Allow user to delete AD records</div>
                        </div>
                      </div>
                      <label class="custom-switch-ios mb-0" onclick="event.stopPropagation()">
                        <input type="checkbox" name="ad_can_delete" id="ad_can_delete" class="ad-chk" onchange="syncTileState(this)">
                        <span class="slider-ios"></span>
                      </label>
                    </div>

                    <div class="alert mb-3" style="background: #fef3f2; border: 1.5px solid #fcd3d3; border-radius: 10px; padding: 12px 16px; font-size: 13px; color: #b91c1c; text-align: center;">
                      <i class="fas fa-exclamation-triangle mr-1"></i>
                      <strong>ደህንነት፡</strong> Admin ካልሆኑ ወይም ለግል ጥቅም ካልሆነ በስተቀር የመሰረዝ (Delete) ፈቃድ አለመስጠት ይመከራል! ⚠️
                    </div>
                  </div>
                </div>

                <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between align-items-center">
                  <span class="text-muted small"><i class="fas fa-info-circle mr-1"></i> Save to apply updates.</span>
                  <button type="submit" name="adpermission" class="btn btn-save-permission">
                    <i class="fas fa-save mr-2"></i> Save AD Permissions
                  </button>
                </div>
              </form>
            </div>
          </div>

        </div><!-- /.tab-content -->

      </div><!-- /.container-fluid -->
    </section>
  </div><!-- /.content-wrapper -->

  <?php include("includes/footer.php");?>
</div><!-- ./wrapper -->

<!-- Scripts -->
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../dist/js/adminlte.js"></script>

<script>
$(function () {
  // Initialize Select2 dropdowns
  $('.select2bs4').select2({
    theme: 'bootstrap4',
    placeholder: '-- Choose User --'
  });

  // Highlight tiles that are checked on initial load
  document.querySelectorAll('.permission-tile input[type="checkbox"]').forEach(function(chk) {
    syncTileState(chk);
  });
});

// Toggle individual tile when whole box is clicked
function toggleTile(tileElement) {
  var checkbox = tileElement.querySelector('input[type="checkbox"]');
  if (checkbox) {
    checkbox.checked = !checkbox.checked;
    syncTileState(checkbox);
  }
}

// Synchronize tile style with checkbox state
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

// Select All / Deselect All within a tab panel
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

// Fetch and load existing user permissions dynamically via AJAX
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
        // DFR can_edit / can_delete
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

