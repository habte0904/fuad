<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg = "";
$successmsg = "";
$simag = "";
$erimg = "";

if (empty($_SESSION['hoadmin']) || empty($_SESSION['id'])) { 
    header('location:../index.php');
    exit();
}

$uid = intval($_SESSION['id']);

// Update Profile Info
if (isset($_POST['submitp'])) {
    $firstname  = mysqli_real_escape_string($con, trim($_POST['firstname'] ?? ''));
    $lastname   = mysqli_real_escape_string($con, trim($_POST['lastname'] ?? ''));
    $gender     = mysqli_real_escape_string($con, trim($_POST['gender'] ?? ''));
    $phone      = mysqli_real_escape_string($con, trim($_POST['phone'] ?? ''));
    $email      = mysqli_real_escape_string($con, trim($_POST['email'] ?? ''));
    $workplace  = mysqli_real_escape_string($con, trim($_POST['workplace'] ?? ''));
    $status     = mysqli_real_escape_string($con, trim($_POST['status'] ?? ''));

    // Check current user role
    $curr_res = mysqli_query($con, "SELECT userStatus, email FROM users WHERE id = $uid LIMIT 1");
    $curr_data = mysqli_fetch_assoc($curr_res);
    $is_admin = ($curr_data && strtolower($curr_data['userStatus']) === 'admin');

    if ($is_admin && !empty($email)) {
        // Validate if email is changed and already taken by someone else
        $chk_email = mysqli_query($con, "SELECT id FROM users WHERE email = '$email' AND id != $uid LIMIT 1");
        if (mysqli_num_rows($chk_email) > 0) {
            $errormsg = "This email is already in use by another account.";
        } else {
            $updateProfile = "UPDATE users SET firstname = '$firstname', lastname = '$lastname', phone = '$phone', genders = '$gender', userStatus = '$status', workplace = '$workplace', email = '$email' WHERE id = $uid";
            if ($con->query($updateProfile) === TRUE) {
                $successmsg = "Profile updated successfully.";
            } else {
                $errormsg = "Error updating profile: " . $con->error;
            }
        }
    } else {
        $updateProfile = "UPDATE users SET firstname = '$firstname', lastname = '$lastname', phone = '$phone', genders = '$gender' WHERE id = $uid";
        if ($con->query($updateProfile) === TRUE) {
            $successmsg = "Personal details updated successfully.";
        } else {
            $errormsg = "Error updating profile: " . $con->error;
        }
    }
}

// Update Profile Image
if (isset($_POST['updateimage'])) {
    if (isset($_FILES['profiles']) && $_FILES['profiles']['error'] == 0) {
        $uploadedFile = $_FILES['profiles'];
        $uploadDir = 'includes/userimages/';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $extension = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($extension, $allowedExtensions)) {
            $newFileName = 'user_' . $uid . '_' . time() . '.' . $extension;
            $targetFilePath = $uploadDir . $newFileName;

            if (move_uploaded_file($uploadedFile['tmp_name'], $targetFilePath)) {
                $updateimage = "UPDATE users SET images = '$newFileName' WHERE id = $uid";
                if ($con->query($updateimage) === TRUE) {
                    $simag = "Profile picture updated successfully!";
                } else {
                    $erimg = "Database error: " . $con->error;
                }
            } else {
                $erimg = "Failed to save uploaded image. Please check directory permissions.";
            }
        } else {
            $erimg = "Invalid image type. Allowed: JPG, PNG, GIF, WEBP.";
        }
    } else {
        $erimg = "Please select an image file to upload.";
    }
}

// Fetch fresh user data
$query = mysqli_query($con, "SELECT * FROM users WHERE id = $uid LIMIT 1");
$user = mysqli_fetch_assoc($query);

// Fetch workplace (subcity) name
$subcityName = 'Not Assigned';
if (!empty($user['workplace'])) {
    $w_id = mysqli_real_escape_string($con, $user['workplace']);
    $sc_res = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id = '$w_id' LIMIT 1");
    if ($sc_res && $sc_row = mysqli_fetch_assoc($sc_res)) {
        $subcityName = $sc_row['subcityname'];
    }
}

// Subcity list for admin dropdown
$all_subcities = [];
$sb_res = mysqli_query($con, "SELECT id, subcityname FROM subcity ORDER BY subcityname ASC");
if ($sb_res) {
    while ($r = mysqli_fetch_assoc($sb_res)) {
        $all_subcities[] = $r;
    }
}

$userPhoto = !empty($user['images']) && file_exists("includes/userimages/" . $user['images'])
    ? "includes/userimages/" . htmlspecialchars($user['images'])
    : "includes/userimages/user.png";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>User Profile | FUADIMS Super Admin</title>

  <!-- Google Fonts: Plus Jakarta Sans & Source Sans -->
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

    .profile-hero {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      border-radius: var(--card-radius);
      padding: 30px;
      color: #ffffff;
      margin-bottom: 24px;
      box-shadow: 0 10px 25px -5px rgba(0, 135, 133, 0.3);
      position: relative;
      overflow: hidden;
    }

    .profile-hero::after {
      content: "";
      position: absolute;
      top: -50px;
      right: -50px;
      width: 240px;
      height: 240px;
      background: rgba(255, 255, 255, 0.08);
      border-radius: 50%;
      pointer-events: none;
    }

    .hero-avatar-wrapper {
      position: relative;
      width: 105px;
      height: 105px;
      border-radius: 50%;
      padding: 4px;
      background: rgba(255, 255, 255, 0.3);
      backdrop-filter: blur(8px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.15);
      flex-shrink: 0;
    }

    .hero-avatar-img {
      width: 100%;
      height: 100%;
      border-radius: 50%;
      object-fit: cover;
      background: #ffffff;
      border: 3px solid #ffffff;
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
      padding: 10px 14px;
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
      background-color: #ffffff;
    }

    .form-control-custom:disabled, .form-control-custom[readonly] {
      background-color: #f7fafc;
      border-color: #edf2f7;
      color: #718096;
      cursor: not-allowed;
    }

    .input-icon-group {
      position: relative;
    }
    .input-icon-group i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: #a0aec0;
      font-size: 14px;
    }
    .input-icon-group .form-control-custom {
      padding-left: 40px;
    }

    /* Modern Buttons */
    .btn-teal {
      background: linear-gradient(135deg, #008785 0%, #006b69 100%);
      color: #ffffff;
      border: none;
      border-radius: 10px;
      padding: 10px 22px;
      font-weight: 600;
      font-size: 14px;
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

    .btn-outline-custom {
      border: 1.5px solid #cbd5e0;
      background: #ffffff;
      color: #4a5568;
      border-radius: 10px;
      padding: 10px 20px;
      font-weight: 600;
      font-size: 14px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: var(--transition-smooth);
      text-decoration: none;
    }

    .btn-outline-custom:hover {
      border-color: var(--primary-teal);
      color: var(--primary-teal);
      background: var(--primary-teal-light);
    }

    /* Badges */
    .role-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .role-admin {
      background: rgba(255, 255, 255, 0.25);
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.4);
    }
    .role-card-badge {
      background: #e6f6f5;
      color: #008785;
      border: 1px solid #b2e4e2;
    }

    /* Permission Card Pills */
    .perm-pill {
      background: #f8fafc;
      border: 1.5px solid #e2e8f0;
      border-radius: 10px;
      padding: 12px 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 10px;
      transition: var(--transition-smooth);
    }
    .perm-pill.active {
      background: #f0fdf4;
      border-color: #bbf7d0;
    }
    .perm-pill.inactive {
      background: #fafafa;
      border-color: #e5e7eb;
      opacity: 0.75;
    }

    /* Upload Box */
    .avatar-preview-box {
      width: 170px;
      height: 170px;
      border-radius: 50%;
      border: 4px solid var(--primary-teal-light);
      margin: 0 auto 18px auto;
      overflow: hidden;
      box-shadow: 0 4px 15px rgba(0,0,0,0.08);
      position: relative;
    }
    .avatar-preview-box img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .file-input-wrapper {
      position: relative;
      overflow: hidden;
      display: inline-block;
      width: 100%;
    }
    .file-input-wrapper input[type=file] {
      font-size: 100px;
      position: absolute;
      left: 0;
      top: 0;
      opacity: 0;
      cursor: pointer;
    }

    .file-dropzone-label {
      border: 2px dashed #cbd5e0;
      border-radius: 10px;
      padding: 16px;
      text-align: center;
      background: #f8fafc;
      color: #4a5568;
      cursor: pointer;
      display: block;
      transition: var(--transition-smooth);
      margin-bottom: 12px;
    }
    .file-dropzone-label:hover {
      border-color: var(--primary-teal);
      background: var(--primary-teal-light);
      color: var(--primary-teal);
    }

    /* Alert Styling */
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
        <?php if (!empty($successmsg) || !empty($simag)): ?>
          <div class="custom-alert custom-alert-success">
            <div class="d-flex align-items-center">
              <i class="fas fa-check-circle fa-lg mr-3 text-success"></i>
              <span><strong>Success:</strong> <?php echo htmlentities($successmsg ?: $simag); ?></span>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" onclick="this.parentElement.style.display='none';">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>

        <?php if (!empty($errormsg) || !empty($erimg)): ?>
          <div class="custom-alert custom-alert-danger">
            <div class="d-flex align-items-center">
              <i class="fas fa-exclamation-circle fa-lg mr-3 text-danger"></i>
              <span><strong>Notice:</strong> <?php echo htmlentities($errormsg ?: $erimg); ?></span>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" onclick="this.parentElement.style.display='none';">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>

        <!-- Hero Header -->
        <div class="profile-hero">
          <div class="row align-items-center">
            <div class="col-lg-8 d-flex align-items-center flex-wrap">
              <div class="hero-avatar-wrapper mr-4 mb-2 mb-md-0">
                <img src="<?php echo $userPhoto; ?>" alt="User Avatar" class="hero-avatar-img" id="heroAvatarPreview">
              </div>
              <div>
                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                  <h2 class="mb-0 font-weight-bold" style="font-size: 26px;">
                    <?php echo htmlentities(trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? '')) ?: 'Administrator'); ?>
                  </h2>
                  <span class="role-badge role-admin ml-2">
                    <i class="fas fa-shield-alt"></i> <?php echo htmlentities(strtoupper($user['userStatus'] ?? 'ADMIN')); ?>
                  </span>
                </div>
                <p class="mb-2 text-white-50" style="font-size: 14px;">
                  <i class="far fa-envelope mr-1"></i> <?php echo htmlentities($user['email'] ?? 'No email'); ?> &nbsp;&bull;&nbsp;
                  <i class="fas fa-id-badge mr-1"></i> User ID: <strong><?php echo htmlentities($user['userid'] ?? 'UID' . $user['id']); ?></strong>
                </p>
                <div class="d-flex flex-wrap gap-2">
                  <span class="badge badge-light px-2 py-1" style="font-size: 12px; border-radius: 6px;">
                    <i class="fas fa-map-marker-alt text-teal mr-1"></i> Subcity: <?php echo htmlentities($subcityName); ?>
                  </span>
                  <span class="badge badge-success px-2 py-1 ml-2" style="font-size: 12px; border-radius: 6px;">
                    <i class="fas fa-check mr-1"></i> <?php echo ($user['activeStatus'] == 1 || !isset($user['activeStatus'])) ? 'Active Account' : 'Inactive'; ?>
                  </span>
                </div>
              </div>
            </div>
            <div class="col-lg-4 text-lg-right mt-3 mt-lg-0">
              <a href="password.php" class="btn btn-light shadow-sm" style="border-radius: 10px; font-weight: 600; font-size: 13.5px; color: #008785;">
                <i class="fas fa-key mr-1"></i> Security & Password
              </a>
            </div>
          </div>
        </div>

        <div class="row">
          <!-- Left Column: Photo & Summary Cards -->
          <div class="col-lg-4 col-md-5">
            
            <!-- Profile Photo Card -->
            <div class="modern-card">
              <div class="modern-card-header">
                <h3 class="modern-card-title">
                  <i class="fas fa-camera text-teal" style="color: #008785;"></i> Profile Photo
                </h3>
                <span class="badge badge-secondary" style="border-radius: 6px; font-size: 11px;">Image Avatar</span>
              </div>
              <div class="modern-card-body text-center">
                <div class="avatar-preview-box">
                  <img src="<?php echo $userPhoto; ?>" alt="Profile Picture" id="imagePreview">
                </div>

                <form method="post" action="profile.php" enctype="multipart/form-data" id="photoForm">
                  <div class="file-input-wrapper">
                    <label class="file-dropzone-label" for="profilesInput">
                      <i class="fas fa-cloud-upload-alt fa-2x mb-2 d-block" style="color: #008785;"></i>
                      <span class="font-weight-bold" style="font-size: 13.5px;" id="fileNameDisplay">Choose new image...</span>
                      <small class="text-muted d-block mt-1">PNG, JPG, WEBP up to 5MB</small>
                    </label>
                    <input type="file" name="profiles" id="profilesInput" accept="image/*" required onchange="previewSelectedImage(this)">
                  </div>

                  <button type="submit" name="updateimage" class="btn-teal btn-block justify-content-center" id="btnUploadImage">
                    <i class="fas fa-save mr-1"></i> Upload Image
                  </button>
                </form>
              </div>
            </div>

            <!-- Account Summary Card -->
            <div class="modern-card">
              <div class="modern-card-header">
                <h3 class="modern-card-title">
                  <i class="fas fa-user-shield" style="color: #008785;"></i> Account Details
                </h3>
              </div>
              <div class="modern-card-body p-3">
                <div class="d-flex justify-content-between py-2 border-bottom">
                  <span class="text-muted" style="font-size: 13px;">Account ID</span>
                  <span class="font-weight-bold" style="font-size: 13px; color: #1a202c;">#<?php echo $user['id']; ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                  <span class="text-muted" style="font-size: 13px;">User ID</span>
                  <span class="badge badge-info px-2 py-1" style="border-radius: 6px;"><?php echo htmlentities($user['userid'] ?? 'N/A'); ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                  <span class="text-muted" style="font-size: 13px;">Role Level</span>
                  <span class="role-badge role-card-badge"><?php echo htmlentities($user['userStatus'] ?? 'User'); ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                  <span class="text-muted" style="font-size: 13px;">Gender</span>
                  <span class="font-weight-bold text-capitalize" style="font-size: 13px;"><?php echo htmlentities($user['genders'] ?? 'Unspecified'); ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                  <span class="text-muted" style="font-size: 13px;">Assigned WorkPlace</span>
                  <span class="font-weight-bold" style="font-size: 13px;"><?php echo htmlentities($subcityName); ?></span>
                </div>
                <div class="d-flex justify-content-between py-2">
                  <span class="text-muted" style="font-size: 13px;">Registered On</span>
                  <span class="text-muted" style="font-size: 12.5px;"><?php echo !empty($user['register_time']) ? date('M d, Y', strtotime($user['register_time'])) : 'N/A'; ?></span>
                </div>
              </div>
            </div>

            <!-- Module Permissions Status -->
            <div class="modern-card">
              <div class="modern-card-header">
                <h3 class="modern-card-title">
                  <i class="fas fa-lock" style="color: #008785;"></i> Module Access
                </h3>
              </div>
              <div class="modern-card-body p-3">
                <div class="perm-pill <?php echo ($user['adModule'] === 'on' || $user['userStatus'] === 'admin') ? 'active' : 'inactive'; ?>">
                  <div class="d-flex align-items-center">
                    <i class="fas fa-seedling mr-2 text-success"></i>
                    <span style="font-size: 13px; font-weight: 600;">Agriculture (AD)</span>
                  </div>
                  <span class="badge <?php echo ($user['adModule'] === 'on' || $user['userStatus'] === 'admin') ? 'badge-success' : 'badge-light'; ?>">
                    <?php echo ($user['adModule'] === 'on' || $user['userStatus'] === 'admin') ? 'Granted' : 'Restricted'; ?>
                  </span>
                </div>

                <div class="perm-pill <?php echo ($user['ldModule'] === 'on' || $user['userStatus'] === 'admin') ? 'active' : 'inactive'; ?>">
                  <div class="d-flex align-items-center">
                    <i class="fas fa-paw mr-2 text-primary"></i>
                    <span style="font-size: 13px; font-weight: 600;">Livestock (LD)</span>
                  </div>
                  <span class="badge <?php echo ($user['ldModule'] === 'on' || $user['userStatus'] === 'admin') ? 'badge-primary' : 'badge-light'; ?>">
                    <?php echo ($user['ldModule'] === 'on' || $user['userStatus'] === 'admin') ? 'Granted' : 'Restricted'; ?>
                  </span>
                </div>

                <div class="perm-pill <?php echo ($user['fdrModule'] === 'on' || $user['userStatus'] === 'admin') ? 'active' : 'inactive'; ?>">
                  <div class="d-flex align-items-center">
                    <i class="fas fa-chart-line mr-2 text-info"></i>
                    <span style="font-size: 13px; font-weight: 600;">Direct Farmers (DFR)</span>
                  </div>
                  <span class="badge <?php echo ($user['fdrModule'] === 'on' || $user['userStatus'] === 'admin') ? 'badge-info' : 'badge-light'; ?>">
                    <?php echo ($user['fdrModule'] === 'on' || $user['userStatus'] === 'admin') ? 'Granted' : 'Restricted'; ?>
                  </span>
                </div>
              </div>
            </div>

          </div>

          <!-- Right Column: Profile Edit Form -->
          <div class="col-lg-8 col-md-7">
            <div class="modern-card">
              <div class="modern-card-header">
                <h3 class="modern-card-title">
                  <i class="fas fa-user-edit" style="color: #008785;"></i> Edit Personal & Account Details
                </h3>
                <span class="text-muted" style="font-size: 13px;">Keep your information up to date</span>
              </div>
              <div class="modern-card-body">
                <form action="profile.php" method="post" id="profileForm">
                  
                  <h5 class="font-weight-bold text-dark mb-3 pb-2 border-bottom" style="font-size: 15px;">
                    <i class="far fa-address-card mr-2" style="color: #008785;"></i> 1. Personal Information
                  </h5>

                  <div class="row">
                    <div class="col-md-6 form-group">
                      <label for="firstname">First Name <span class="text-danger">*</span></label>
                      <div class="input-icon-group">
                        <i class="far fa-user"></i>
                        <input type="text" name="firstname" id="firstname" class="form-control-custom" value="<?php echo htmlentities($user['firstname'] ?? ''); ?>" required placeholder="Enter first name">
                      </div>
                    </div>
                    <div class="col-md-6 form-group">
                      <label for="lastname">Last Name <span class="text-danger">*</span></label>
                      <div class="input-icon-group">
                        <i class="far fa-user"></i>
                        <input type="text" name="lastname" id="lastname" class="form-control-custom" value="<?php echo htmlentities($user['lastname'] ?? ''); ?>" required placeholder="Enter last name">
                      </div>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-6 form-group">
                      <label for="gender">Gender</label>
                      <select name="gender" id="gender" class="form-control-custom">
                        <option value="male" <?php echo (strtolower($user['genders'] ?? '') === 'male') ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo (strtolower($user['genders'] ?? '') === 'female') ? 'selected' : ''; ?>>Female</option>
                        <option value="other" <?php echo (strtolower($user['genders'] ?? '') === 'other') ? 'selected' : ''; ?>>Other</option>
                      </select>
                    </div>
                    <div class="col-md-6 form-group">
                      <label for="phone">Phone Number</label>
                      <div class="input-icon-group">
                        <i class="fas fa-phone-alt"></i>
                        <input type="text" name="phone" id="phone" class="form-control-custom" value="<?php echo htmlentities($user['phone'] ?? ''); ?>" placeholder="+251 900 000 000">
                      </div>
                    </div>
                  </div>

                  <h5 class="font-weight-bold text-dark mt-4 mb-3 pb-2 border-bottom" style="font-size: 15px;">
                    <i class="fas fa-sliders-h mr-2" style="color: #008785;"></i> 2. System & Role Settings
                  </h5>

                  <div class="row">
                    <div class="col-md-6 form-group">
                      <label for="email">
                        Email Address 
                        <?php if (strtolower($user['userStatus'] ?? '') !== 'admin'): ?>
                          <span class="text-muted font-weight-normal">(Read-only)</span>
                        <?php endif; ?>
                      </label>
                      <div class="input-icon-group">
                        <i class="far fa-envelope"></i>
                        <input type="email" name="email" id="email" class="form-control-custom" value="<?php echo htmlentities($user['email'] ?? ''); ?>" <?php echo (strtolower($user['userStatus'] ?? '') !== 'admin') ? 'readonly' : ''; ?> placeholder="user@example.com">
                      </div>
                    </div>

                    <div class="col-md-6 form-group">
                      <label for="status">
                        Account Role
                        <?php if (strtolower($user['userStatus'] ?? '') !== 'admin'): ?>
                          <span class="text-muted font-weight-normal">(Controlled by Admin)</span>
                        <?php endif; ?>
                      </label>
                      <?php if (strtolower($user['userStatus'] ?? '') === 'admin'): ?>
                        <select name="status" id="status" class="form-control-custom">
                          <option value="admin" <?php echo ($user['userStatus'] === 'admin') ? 'selected' : ''; ?>>Admin (Super User)</option>
                          <option value="director" <?php echo ($user['userStatus'] === 'director') ? 'selected' : ''; ?>>Director</option>
                          <option value="user" <?php echo ($user['userStatus'] === 'user') ? 'selected' : ''; ?>>Standard User</option>
                        </select>
                      <?php else: ?>
                        <input type="text" class="form-control-custom" value="<?php echo ucfirst($user['userStatus'] ?? 'User'); ?>" disabled>
                        <input type="hidden" name="status" value="<?php echo htmlentities($user['userStatus'] ?? ''); ?>">
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-12 form-group">
                      <label for="workplace">
                        Assigned Subcity / Workplace
                        <?php if (strtolower($user['userStatus'] ?? '') !== 'admin'): ?>
                          <span class="text-muted font-weight-normal">(Assigned by Admin)</span>
                        <?php endif; ?>
                      </label>
                      <?php if (strtolower($user['userStatus'] ?? '') === 'admin'): ?>
                        <select name="workplace" id="workplace" class="form-control-custom">
                          <option value="">-- Select Subcity Workplace --</option>
                          <?php foreach ($all_subcities as $sc): ?>
                            <option value="<?php echo $sc['id']; ?>" <?php echo ($user['workplace'] == $sc['id']) ? 'selected' : ''; ?>>
                              <?php echo htmlentities($sc['subcityname']); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      <?php else: ?>
                        <input type="text" class="form-control-custom" value="<?php echo htmlentities($subcityName); ?>" disabled>
                        <input type="hidden" name="workplace" value="<?php echo htmlentities($user['workplace'] ?? ''); ?>">
                      <?php endif; ?>
                    </div>
                  </div>

                  <div class="d-flex align-items-center justify-content-between pt-3 mt-4 border-top">
                    <a href="password.php" class="btn-outline-custom">
                      <i class="fas fa-lock"></i> Change Password
                    </a>
                    <button type="submit" name="submitp" class="btn-teal">
                      <i class="fas fa-check-circle"></i> Save Changes
                    </button>
                  </div>

                </form>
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
function previewSelectedImage(input) {
  if (input.files && input.files[0]) {
    const file = input.files[0];
    document.getElementById('fileNameDisplay').textContent = file.name;
    
    const reader = new FileReader();
    reader.onload = function(e) {
      document.getElementById('imagePreview').src = e.target.result;
      const heroPreview = document.getElementById('heroAvatarPreview');
      if (heroPreview) {
        heroPreview.src = e.target.result;
      }
    };
    reader.readAsDataURL(file);
  }
}
</script>
</body>
</html>
