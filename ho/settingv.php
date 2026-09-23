<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg = "";
$successmsg = "";

if (empty($_SESSION['hoadmin'])) { 
    header('location:../index.php');
    exit();
}

$uid = $_SESSION['id'];
$target_dir = "../assets/img/uploadimage/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
}

// Handle Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['updateSettings'])) {
    $systemName = mysqli_real_escape_string($con, trim($_POST['systemName'] ?? ''));
    $systemName1 = mysqli_real_escape_string($con, trim($_POST['systemName1'] ?? ''));

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'ico', 'webp', 'svg'];
    $updates = [];
    $upload_errors = [];

    if (!empty($systemName)) {
        $updates[] = "system_name = '$systemName'";
    }
    if (!empty($systemName1)) {
        $updates[] = "system_fullname = '$systemName1'";
    }

    // Process Logo Upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExtensions)) {
            $logoName = 'logo_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_dir . $logoName)) {
                $updates[] = "logo = '$logoName'";
            } else {
                $upload_errors[] = "Failed to save logo image.";
            }
        } else {
            $upload_errors[] = "Invalid logo file type (allowed: PNG, JPG, WEBP, SVG, ICO).";
        }
    }

    // Process Favicon Upload
    if (isset($_FILES['favicon']) && $_FILES['favicon']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['favicon']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExtensions)) {
            $favName = 'fav_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['favicon']['tmp_name'], $target_dir . $favName)) {
                $updates[] = "favicon = '$favName'";
            } else {
                $upload_errors[] = "Failed to save favicon.";
            }
        } else {
            $upload_errors[] = "Invalid favicon file type.";
        }
    }

    // Process Login Screen Image Upload
    if (isset($_FILES['login_image']) && $_FILES['login_image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['login_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowedExtensions)) {
            $bgName = 'login_bg_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['login_image']['tmp_name'], $target_dir . $bgName)) {
                $updates[] = "login_image = '$bgName'";
            } else {
                $upload_errors[] = "Failed to save login image.";
            }
        } else {
            $upload_errors[] = "Invalid login image file type.";
        }
    }

    // Update Database
    if (!empty($updates)) {
        $sql = "UPDATE settings SET " . implode(", ", $updates) . " WHERE id = 1";
        if ($con->query($sql) === TRUE) {
            $successmsg = "System settings and branding updated successfully!";
        } else {
            $errormsg = "Database error updating settings: " . $con->error;
        }
    }

    if (!empty($upload_errors)) {
        $errormsg = implode(" ", $upload_errors);
    }
}

// Fetch Current Settings
$query = mysqli_query($con, "SELECT * FROM settings WHERE id = 1 LIMIT 1");
$settings = mysqli_fetch_assoc($query);

$current_logo = !empty($settings['logo']) && file_exists($target_dir . $settings['logo'])
    ? $target_dir . htmlspecialchars($settings['logo'])
    : "../assets/img/uploadimage/image.png";

$current_favicon = !empty($settings['favicon']) && file_exists($target_dir . $settings['favicon'])
    ? $target_dir . htmlspecialchars($settings['favicon'])
    : "../assets/img/uploadimage/349883.PNG";

$current_login_image = !empty($settings['login_image']) && file_exists($target_dir . $settings['login_image'])
    ? $target_dir . htmlspecialchars($settings['login_image'])
    : "../assets/img/uploadimage/349883.PNG";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>System Settings | FUADIMS Super Admin</title>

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

    .settings-hero {
      background: linear-gradient(135deg, #008785 0%, #004d4b 100%);
      border-radius: var(--card-radius);
      padding: 26px 30px;
      color: #ffffff;
      margin-bottom: 24px;
      box-shadow: 0 10px 25px -5px rgba(0, 135, 133, 0.3);
      position: relative;
      overflow: hidden;
    }

    .settings-hero::after {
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

    /* Buttons */
    .btn-teal {
      background: linear-gradient(135deg, #008785 0%, #006b69 100%);
      color: #ffffff;
      border: none;
      border-radius: 10px;
      padding: 11px 26px;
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
      box-shadow: 0 4px 14px rgba(0, 135, 133, 0.35);
    }

    /* Asset Preview Card */
    .asset-card {
      background: #f8fafc;
      border: 1.5px solid #e2e8f0;
      border-radius: 12px;
      padding: 20px;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      transition: var(--transition-smooth);
    }

    .asset-card:hover {
      border-color: var(--primary-teal);
      background: #ffffff;
      box-shadow: 0 4px 16px rgba(0,0,0,0.06);
    }

    .asset-preview-frame {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      height: 130px;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      margin-bottom: 14px;
      position: relative;
    }

    .asset-preview-frame img {
      max-height: 100%;
      max-width: 100%;
      object-fit: contain;
    }

    /* Simulated Browser Tab */
    .browser-tab-simulation {
      background: #e2e8f0;
      border-radius: 8px 8px 0 0;
      padding: 8px 12px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 12px;
      font-weight: 600;
      color: #334155;
      border-bottom: 2px solid #cbd5e0;
      margin-bottom: 12px;
    }

    .browser-tab-simulation img {
      width: 16px;
      height: 16px;
      border-radius: 3px;
    }

    /* Custom File Input */
    .custom-file-upload {
      position: relative;
      display: block;
      width: 100%;
      cursor: pointer;
    }

    .custom-file-upload input[type="file"] {
      position: absolute;
      top: 0;
      left: 0;
      opacity: 0;
      width: 100%;
      height: 100%;
      cursor: pointer;
    }

    .file-select-btn {
      display: block;
      width: 100%;
      padding: 8px 12px;
      background: #ffffff;
      border: 1.5px dashed #cbd5e0;
      border-radius: 8px;
      text-align: center;
      font-size: 12.5px;
      font-weight: 600;
      color: #4a5568;
      transition: var(--transition-smooth);
    }

    .custom-file-upload:hover .file-select-btn {
      border-color: var(--primary-teal);
      background: var(--primary-teal-light);
      color: var(--primary-teal);
    }

    /* Alerts */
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
              <span><strong>Notice:</strong> <?php echo htmlentities($errormsg); ?></span>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" onclick="this.parentElement.style.display='none';">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>

        <!-- Hero Header -->
        <div class="settings-hero">
          <div class="row align-items-center">
            <div class="col-lg-8">
              <div class="d-flex align-items-center gap-3 mb-2">
                <span class="badge badge-light px-3 py-1 text-teal" style="color: #008785; font-size: 12px; font-weight: 700; border-radius: 20px;">
                  <i class="fas fa-cogs mr-1"></i> System Configuration
                </span>
                <span class="text-white-50" style="font-size: 13px;">Super Admin Control</span>
              </div>
              <h2 class="font-weight-bold mb-1" style="font-size: 26px;">Global System Settings & Branding</h2>
              <p class="mb-0 text-white-50" style="font-size: 14px;">
                Customize the platform title, brand acronyms, official organization logo, favicon, and login screen banner.
              </p>
            </div>
            <div class="col-lg-4 text-lg-right mt-3 mt-lg-0">
              <span class="badge badge-light px-3 py-2 text-dark" style="border-radius: 10px; font-size: 12.5px;">
                <i class="far fa-clock text-teal mr-1"></i> Last Updated: <?php echo !empty($settings['update_time']) ? date('M d, Y - H:i', strtotime($settings['update_time'])) : 'N/A'; ?>
              </span>
            </div>
          </div>
        </div>

        <form action="settingv.php" method="post" enctype="multipart/form-data" id="settingsForm">

          <!-- Section 1: System Names & Identity -->
          <div class="modern-card">
            <div class="modern-card-header">
              <h3 class="modern-card-title">
                <i class="fas fa-landmark text-teal" style="color: #008785;"></i> 1. Organization & System Identity
              </h3>
              <span class="text-muted" style="font-size: 13px;">Header titles and document branding</span>
            </div>
            <div class="modern-card-body">
              <div class="row">
                <div class="col-md-7 form-group">
                  <label for="systemName1">System Full Name <span class="text-danger">*</span></label>
                  <input type="text" id="systemName1" name="systemName1" class="form-control-custom" value="<?php echo htmlentities($settings['system_fullname'] ?? ''); ?>" required placeholder="e.g. Farmer Urban Agricultural Development Information Management System">
                  <small class="text-muted">Displays on official PDF reports, exports, and document headers.</small>
                </div>

                <div class="col-md-5 form-group">
                  <label for="systemName">System Abbreviation (Short Name) <span class="text-danger">*</span></label>
                  <input type="text" id="systemName" name="systemName" class="form-control-custom" value="<?php echo htmlentities($settings['system_name'] ?? ''); ?>" required placeholder="e.g. FUADIMS">
                  <small class="text-muted">Appears in sidebar banners, header pills, and compact views.</small>
                </div>
              </div>
            </div>
          </div>

          <!-- Section 2: Visual Media Assets -->
          <div class="modern-card">
            <div class="modern-card-header">
              <h3 class="modern-card-title">
                <i class="fas fa-images text-teal" style="color: #008785;"></i> 2. Visual Media & Brand Assets
              </h3>
              <span class="badge badge-info" style="border-radius: 6px; font-size: 11px;">Live Previews</span>
            </div>
            <div class="modern-card-body">
              <div class="row">

                <!-- Asset 1: Main Logo -->
                <div class="col-lg-4 col-md-6 mb-4">
                  <div class="asset-card">
                    <div>
                      <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-dark mb-0" style="font-size: 14px;">
                          <i class="fas fa-certificate text-teal mr-1" style="color: #008785;"></i> System Logo
                        </h6>
                        <span class="badge badge-light" style="font-size: 11px;">Top Bar & Reports</span>
                      </div>
                      <p class="text-muted mb-2" style="font-size: 12px;">Primary logo for dashboard and headers.</p>
                      
                      <!-- Preview Frame -->
                      <div class="asset-preview-frame" id="logoPreviewFrame">
                        <img src="<?php echo $current_logo; ?>" alt="System Logo" id="logoPreviewImg">
                      </div>
                    </div>

                    <div>
                      <label class="custom-file-upload">
                        <span class="file-select-btn" id="logoFileName">
                          <i class="fas fa-cloud-upload-alt mr-1"></i> Choose New Logo
                        </span>
                        <input type="file" name="logo" id="logoInput" accept="image/*" onchange="previewAsset(this, 'logoPreviewImg', 'logoFileName')">
                      </label>
                      <small class="text-muted d-block text-center mt-1" style="font-size: 11px;">PNG, SVG or JPG (transparent recommended)</small>
                    </div>
                  </div>
                </div>

                <!-- Asset 2: Browser Favicon -->
                <div class="col-lg-4 col-md-6 mb-4">
                  <div class="asset-card">
                    <div>
                      <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-dark mb-0" style="font-size: 14px;">
                          <i class="fas fa-globe text-primary mr-1"></i> Browser Favicon
                        </h6>
                        <span class="badge badge-light" style="font-size: 11px;">Browser Tab</span>
                      </div>
                      <p class="text-muted mb-2" style="font-size: 12px;">Tab icon shown in web browser.</p>

                      <!-- Simulated Tab Preview -->
                      <div class="browser-tab-simulation">
                        <img src="<?php echo $current_favicon; ?>" alt="Favicon" id="faviconTabImg">
                        <span><?php echo htmlentities($settings['system_name'] ?? 'FUADIMS'); ?> &bull; Portal</span>
                      </div>

                      <!-- Preview Frame -->
                      <div class="asset-preview-frame" style="height: 85px;" id="favPreviewFrame">
                        <img src="<?php echo $current_favicon; ?>" alt="Favicon" id="favPreviewImg" style="max-height: 48px; max-width: 48px;">
                      </div>
                    </div>

                    <div>
                      <label class="custom-file-upload">
                        <span class="file-select-btn" id="favFileName">
                          <i class="fas fa-cloud-upload-alt mr-1"></i> Choose New Favicon
                        </span>
                        <input type="file" name="favicon" id="faviconInput" accept="image/*" onchange="previewAsset(this, 'favPreviewImg', 'favFileName', 'faviconTabImg')">
                      </label>
                      <small class="text-muted d-block text-center mt-1" style="font-size: 11px;">Square PNG, ICO (32x32 or 64x64)</small>
                    </div>
                  </div>
                </div>

                <!-- Asset 3: Login Portal Image -->
                <div class="col-lg-4 col-md-12 mb-4">
                  <div class="asset-card">
                    <div>
                      <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="font-weight-bold text-dark mb-0" style="font-size: 14px;">
                          <i class="fas fa-sign-in-alt text-success mr-1"></i> Login Page Visual
                        </h6>
                        <span class="badge badge-light" style="font-size: 11px;">Auth Portal</span>
                      </div>
                      <p class="text-muted mb-2" style="font-size: 12px;">Banner illustrated image on login screen.</p>

                      <!-- Preview Frame -->
                      <div class="asset-preview-frame" id="loginBgPreviewFrame">
                        <img src="<?php echo $current_login_image; ?>" alt="Login Portal Visual" id="loginBgPreviewImg">
                      </div>
                    </div>

                    <div>
                      <label class="custom-file-upload">
                        <span class="file-select-btn" id="loginBgFileName">
                          <i class="fas fa-cloud-upload-alt mr-1"></i> Choose New Login Image
                        </span>
                        <input type="file" name="login_image" id="loginBgInput" accept="image/*" onchange="previewAsset(this, 'loginBgPreviewImg', 'loginBgFileName')">
                      </label>
                      <small class="text-muted d-block text-center mt-1" style="font-size: 11px;">High resolution JPG, PNG, or WEBP</small>
                    </div>
                  </div>
                </div>

              </div>

              <div class="d-flex align-items-center justify-content-between pt-3 mt-2 border-top">
                <a href="index.php" class="btn btn-light" style="border: 1.5px solid #cbd5e0; border-radius: 10px; font-weight: 600; font-size: 14px;">
                  <i class="fas fa-times mr-1"></i> Cancel
                </a>
                <button type="submit" name="updateSettings" class="btn-teal">
                  <i class="fas fa-save mr-1"></i> Save All Settings
                </button>
              </div>

            </div>
          </div>

        </form>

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
function previewAsset(input, previewImgId, labelId, secondImgId) {
  if (input.files && input.files[0]) {
    const file = input.files[0];
    document.getElementById(labelId).innerHTML = '<i class="fas fa-check text-success mr-1"></i> ' + file.name;
    
    const reader = new FileReader();
    reader.onload = function(e) {
      document.getElementById(previewImgId).src = e.target.result;
      if (secondImgId) {
        document.getElementById(secondImgId).src = e.target.result;
      }
    };
    reader.readAsDataURL(file);
  }
}
</script>
</body>
</html>