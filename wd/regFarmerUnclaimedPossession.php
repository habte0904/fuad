<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg = "";
$successmsg = "";
$uid = $_SESSION['id'];
$farmerss = $_GET['farmerUnique'] ?? '';
$farmerMessage = "";
$errorfarmerMessage = "";

if (strlen($_SESSION['wadmin']) == 0) {
    header('location:../index.php');
    exit;
}

if ($farmerss) {
    $farmID = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmerss' and users_id='$uid'");
    $Uniquecount = mysqli_num_rows($farmID);
    if ($Uniquecount > 0) {
        $farmerMessage = "Farmer found! Unique ID: " . $farmerss;
    } else {
        $errorfarmerMessage = "Farmer not registered with Unique ID: " . $farmerss;
    }
}

if (isset($_POST['submitpossessoin'])) {
    $companyName = "UNCP";
    $sql = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmerss'");
    $nf = mysqli_fetch_array($sql);
    $farmerid = $nf['id'];
    $land_area = $_POST['land_area'];
    $land_type = $_POST['land_type'];

    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id = $ns['woreda_id'];
    $subcity_id = $ns['workplace'];
    $approval = 0;

    if (!empty($land_area) && !empty($land_type)) {
        function generateUniqueUnclaimedID($companyName, $userID) {
            return $companyName . $userID;
        }
        $sql = "INSERT INTO farmer_unclaimed_possession (farmer_id,land_area,land_type,subcity_id,woreda_id,users_id,approval)
                values('$farmerid','$land_area','$land_type','$subcity_id','$woreda_id','$uid','$approval')";
        if ($con->query($sql) === TRUE) {
            $last_inserted_id = $con->insert_id;
            $uniqueUserID = generateUniqueUnclaimedID($companyName, $last_inserted_id);
            $update_sql = "UPDATE farmer_unclaimed_possession SET code = '$uniqueUserID' WHERE id = $last_inserted_id";
            if ($con->query($update_sql) === TRUE) {
                $successmsg = "Unclaimed Possession Registered Successfully!";
            } else {
                $errormsg = "Error updating ID: " . $con->error;
            }
        } else {
            $errormsg = "Error inserting: " . $con->error;
        }
    } else {
        $errormsg = "Please fill in Land Area and Land Type.";
    }
}

// Farmer info
$farmerName = '';
if ($farmerss) {
    $qf = mysqli_query($con, "SELECT fullname FROM farmersdb WHERE reg_code_no = '$farmerss' AND users_id='$uid'");
    $rf = mysqli_fetch_array($qf);
    $farmerName = $rf['fullname'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | Register Unclaimed Possession</title>
  <meta name="description" content="Register a farmer's unclaimed land possession in the AAFUAMIS system.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root {
      --primary: #0f766e; --primary-dark: #0d5e57; --primary-light: #ccfbf1;
      --success: #10b981; --danger: #ef4444;
      --text-main: #1e293b; --text-muted: #64748b;
      --border-color: #e2e8f0; --bg-surface: #fff; --bg-muted: #f8fafc;
      --radius-lg: 16px; --radius-md: 10px;
      --shadow-modal: 0 25px 50px -12px rgba(15,23,42,0.25);
    }
    body { font-family: 'Inter', sans-serif; background: #0f172a; color: var(--text-main); }
    .reg-modal-backdrop {
      position: fixed; inset: 0;
      background: radial-gradient(circle at center, rgba(15,23,42,0.75) 0%, rgba(2,6,23,0.92) 100%);
      backdrop-filter: blur(8px); z-index: 1040;
      display: flex; align-items: center; justify-content: center;
      padding: 20px; overflow-y: auto;
    }
    .reg-modal-box {
      background: var(--bg-surface); width: 100%; max-width: 800px;
      border-radius: var(--radius-lg); box-shadow: var(--shadow-modal);
      display: flex; flex-direction: column;
      height: 90vh; max-height: 880px; min-height: 480px;
      animation: modalFadeIn 0.3s cubic-bezier(0.16,1,0.3,1) forwards;
      overflow: hidden;
    }
    @keyframes modalFadeIn {
      from { opacity:0; transform:translateY(24px) scale(0.97); }
      to   { opacity:1; transform:translateY(0) scale(1); }
    }
    .modal-hero-header {
      background: linear-gradient(135deg, #0f766e 0%, #064e3b 100%);
      color: #fff; padding: 22px 28px 18px;
      display: flex; align-items: center; justify-content: space-between;
      border-bottom: 1px solid rgba(255,255,255,0.1); flex-shrink:0;
    }
    .hero-meta { display: flex; align-items: center; gap: 16px; }
    .hero-avatar {
      width: 52px; height: 52px;
      background: rgba(255,255,255,0.2); border: 2px solid rgba(255,255,255,0.4);
      border-radius: 14px; display: flex; align-items: center; justify-content: center;
      font-size: 24px; color: #fff;
    }
    .hero-title-area h4 { margin:0; font-size: 20px; font-weight: 700; }
    .hero-title-area .sub { font-size: 13px; color: rgba(255,255,255,0.85); margin-top: 4px; }
    .badge-farmer {
      display: inline-block; background: rgba(255,255,255,0.25);
      padding: 2px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; font-family: monospace;
    }
    .modal-close-btn {
      background: rgba(255,255,255,0.15); border: none; color: #fff;
      width: 36px; height: 36px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: all 0.2s ease; text-decoration: none !important;
    }
    .modal-close-btn:hover { background: rgba(255,255,255,0.3); transform: rotate(90deg); color:#fff; }
    .farmer-search-bar {
      background: var(--bg-muted); border-bottom: 1px solid var(--border-color);
      padding: 16px 28px; display: flex; align-items: center; gap: 12px; flex-shrink:0;
    }
    .farmer-search-bar form { display: flex; align-items: center; gap: 10px; flex: 1; }
    .farmer-search-bar input[type="search"] {
      flex: 1; border: 1.5px solid var(--border-color); border-radius: var(--radius-md);
      padding: 9px 14px; font-size: 14px; font-family: inherit; outline: none; transition: border 0.2s;
    }
    .farmer-search-bar input[type="search"]:focus { border-color: var(--primary); }
    .btn-search {
      background: var(--primary); color: #fff; border: none;
      padding: 10px 18px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer;
      display: flex; align-items: center; gap: 6px;
    }
    .farmer-id-badge { padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; }
    .farmer-id-badge.found { background: #d1fae5; color: #065f46; }
    .modal-body-scroll {
      overflow-y: auto;
      overflow-x: hidden;
      flex: 1;
      min-height: 0;
      padding: 28px 32px 20px;
      scroll-behavior: smooth;
    }
    .modal-body-scroll::-webkit-scrollbar { width: 8px; }
    .modal-body-scroll::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 4px; }
    .modal-body-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    .modal-body-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    .select2-container { z-index: 1060 !important; }
    .pane-section-title {
      font-size: 15px; font-weight: 700; color: var(--text-main);
      margin: 0 0 20px; padding-bottom: 10px;
      border-bottom: 2px solid var(--primary-light);
      display: flex; align-items: center; gap: 10px;
    }
    .pane-section-title i {
      width: 32px; height: 32px; background: var(--primary-light);
      color: var(--primary); border-radius: 8px;
      display: flex; align-items: center; justify-content: center; font-size: 14px;
    }
    .form-label { font-weight: 600; font-size: 13px; color: var(--text-muted); margin-bottom: 6px; }
    .form-control { border-radius: var(--radius-md) !important; border: 1.5px solid var(--border-color) !important; font-size: 14px !important; min-height: 44px !important; }
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(15,118,110,0.12) !important; }
    .select2-container--bootstrap4 .select2-selection--single { height: 44px !important; display:flex !important; align-items:center !important; }
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width:600px) { .form-row-2 { grid-template-columns: 1fr; } }
    .reg-alert {
      border-radius: var(--radius-md); padding: 14px 18px;
      margin-bottom: 16px; display: flex; align-items: flex-start; gap: 12px;
      font-size: 14px; font-weight: 500;
    }
    .reg-alert.success { background: #d1fae5; border-left: 4px solid var(--success); color: #065f46; }
    .reg-alert.error   { background: #fee2e2; border-left: 4px solid var(--danger); color: #991b1b; }
    .modal-footer-simple {
      padding: 16px 28px; border-top: 1px solid var(--border-color);
      background: var(--bg-muted);
      display: flex; justify-content: space-between; align-items: center; flex-shrink:0;
    }
    .btn-submit-main {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 12px 28px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer; border: none;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: #fff; box-shadow: 0 4px 15px rgba(15,118,110,0.3);
      transition: all 0.2s ease;
    }
    .btn-submit-main:hover { box-shadow: 0 6px 20px rgba(15,118,110,0.4); transform: translateY(-1px); }
    .info-card {
      background: var(--primary-light); border: 1px solid #5eead4;
      border-radius: var(--radius-md); padding: 14px 18px; margin-bottom: 20px;
      display: flex; gap: 12px; align-items: flex-start; font-size: 13.5px; color: #065f46;
    }
    .warning-card {
      background: #fff7ed; border: 1px solid #fed7aa;
      border-radius: var(--radius-md); padding: 14px 18px; margin-bottom: 20px;
      display: flex; gap: 12px; align-items: flex-start; font-size: 13.5px; color: #9a3412;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6"><h1>Unclaimed Possession Form</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Unclaimed Possession</li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="reg-modal-backdrop">
        <div class="reg-modal-box">

          <!-- Hero Header -->
          <div class="modal-hero-header">
            <div class="hero-meta">
              <div class="hero-avatar"><i class="fas fa-exclamation-triangle"></i></div>
              <div class="hero-title-area">
                <h4>Register Unclaimed Land Possession</h4>
                <div class="sub">
                  <?php if ($farmerName): ?>
                    Household: <span class="badge-farmer"><?= htmlspecialchars($farmerName) ?></span>
                    &nbsp; ID: <span class="badge-farmer"><?= htmlspecialchars($farmerss) ?></span>
                  <?php else: ?>
                    Search for a farmer by Unique ID to continue
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <a href="index.php" class="modal-close-btn" title="Back to Dashboard">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Farmer Search Bar -->
          <div class="farmer-search-bar">
            <i class="fas fa-search" style="color:var(--text-muted);"></i>
            <form action="regFarmerUnclaimedPossession.php" method="GET" style="display:flex;align-items:center;gap:10px;flex:1;">
              <input type="search" name="farmerUnique" placeholder="Enter Farmer Unique ID..."
                     value="<?= htmlspecialchars($farmerss) ?>">
              <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
            </form>
            <?php if ($farmerMessage): ?>
              <span class="farmer-id-badge found"><i class="fas fa-check-circle"></i> Found</span>
            <?php elseif ($errorfarmerMessage): ?>
              <span class="farmer-id-badge notfound"><i class="fas fa-times-circle"></i> Not Found</span>
            <?php endif; ?>
          </div>

          <!-- Alerts -->
          <div style="padding: 0 28px; flex-shrink: 0;">
            <?php if ($successmsg): ?>
            <div class="reg-alert success" style="margin-top:14px;">
              <i class="fas fa-check-circle"></i>
              <div><strong>Success!</strong> <?= htmlentities($successmsg) ?></div>
            </div>
            <?php elseif ($errormsg): ?>
            <div class="reg-alert error" style="margin-top:14px;">
              <i class="fas fa-exclamation-triangle"></i>
              <div><?= htmlentities($errormsg) ?></div>
            </div>
            <?php endif; ?>
          </div>

          <?php if ($farmerMessage): ?>
          <?php
          $qd = mysqli_query($con, "SELECT fullname FROM farmersdb WHERE reg_code_no='$farmerss' AND users_id='$uid'");
          $rd = mysqli_fetch_array($qd);
          ?>
          <form action="regFarmerUnclaimedPossession.php?farmerUnique=<?= htmlspecialchars($farmerss) ?>" method="POST"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">
              <div class="pane-section-title">
                <i class="fas fa-map"></i> Unclaimed Land Details
              </div>

              <div class="warning-card">
                <i class="fas fa-exclamation-circle" style="margin-top:1px;"></i>
                <div>
                  This form records <strong>unclaimed/remaining land</strong> for household:
                  <strong><?= htmlspecialchars($rd['fullname'] ?? '') ?></strong>.
                  This is land that has NOT yet been taken by a project.
                </div>
              </div>

              <div class="info-card">
                <i class="fas fa-info-circle" style="margin-top:1px;"></i>
                <div>Farmer Unique ID: <strong><?= htmlspecialchars($farmerss) ?></strong></div>
              </div>

              <div class="form-row-2">
                <div>
                  <label class="form-label">Land Area (Meter Square) <span style="color:var(--danger)">*</span></label>
                  <div style="display:flex;align-items:center;">
                    <input type="text" name="land_area" class="form-control"
                           placeholder="e.g. 250"
                           style="border-radius: var(--radius-md) 0 0 var(--radius-md) !important;"
                           required>
                    <span style="background:#f1f5f9;border:1.5px solid var(--border-color);border-left:none;padding:0 14px;height:44px;display:flex;align-items:center;border-radius: 0 var(--radius-md) var(--radius-md) 0;font-size:13px;color:var(--text-muted);font-weight:600;">m²</span>
                  </div>
                </div>
                <div>
                  <label class="form-label">Remaining Land Type <span style="color:var(--danger)">*</span></label>
                  <select name="land_type" class="form-control select2bs4" required>
                    <option value="">Select type</option>
                    <option value="የእርሻ">የእርሻ (Farmland)</option>
                    <option value="የግጦሽ">የግጦሽ (Grazing)</option>
                    <option value="የደን">የደን (Forest)</option>
                    <option value="ድርጅት">ድርጅት (Business)</option>
                    <option value="መኖሪያ ቤት">መኖሪያ ቤት (Residential)</option>
                    <option value="ሌላ">ሌላ (Other)</option>
                  </select>
                </div>
              </div>

              <div style="background: var(--bg-muted); border-radius: var(--radius-md); padding: 16px; border: 1px solid var(--border-color); margin-top: 12px;">
                <div style="font-size:13px;color:var(--text-muted);font-weight:600;margin-bottom:8px;">Summary</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13.5px;">
                  <div><span style="color:var(--text-muted);">Farmer ID:</span> <strong><?= htmlspecialchars($farmerss) ?></strong></div>
                  <div><span style="color:var(--text-muted);">Status:</span> <span style="background:#dcfce7;color:#166534;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:600;">Unclaimed</span></div>
                </div>
              </div>

            </div>

            <!-- Footer -->
            <div class="modal-footer-simple">
              <div style="font-size:13px;color:var(--text-muted);">Fill in land area and type, then submit</div>
              <button type="submit" name="submitpossessoin" class="btn-submit-main">
                <i class="fas fa-save"></i> Register Unclaimed Possession
              </button>
            </div>
          </form>

          <?php else: ?>
          <div class="modal-body-scroll" style="display:flex;align-items:center;justify-content:center;">
            <div style="text-align:center;padding:60px 20px;color:var(--text-muted);">
              <div style="width:72px;height:72px;border-radius:50%;background:#ccfbf1;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:32px;">🔍</div>
              <h3 style="font-size:18px;font-weight:700;color:var(--text-main);margin-bottom:8px;">Search for a Farmer</h3>
              <p style="font-size:14px;">Enter the farmer's Unique ID above to load their profile and register unclaimed possession.</p>
            </div>
          </div>
          <?php endif; ?>

        </div>
      </div>
    </section>
  </div>

  <?php include("includes/footer.php"); ?>
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script src="../dist/js/demo.js"></script>
<script>
  $(function () { $('.select2bs4').select2({ theme: 'bootstrap4' }); });
</script>
</body>
</html>