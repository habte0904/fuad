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
    $companyName = "CP0";
    $sql = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmerss'");
    $nf = mysqli_fetch_array($sql);
    $farmerid = $nf['id'];
    $years = $_POST['years'];
    $projectname = $_POST['projectname'];
    $land_area = $_POST['land_area'];
    $land_type = $_POST['land_type'];
    $compensation_status = $_POST['compensation_status'];
    $substitute_status = $_POST['substitute_status'];

    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id = $ns['woreda_id'];
    $subcity_id = $ns['workplace'];
    $approval = 0;

    if (!empty($years) && !empty($projectname)) {
        function generateUniquePossessionID($companyName, $woredaID, $userID) {
            return $companyName . $userID;
        }
        $sql = "INSERT INTO farmerlandpossessiondb (farmer_id,year_date,project_name_launched,land_area,taken_land_type,compensation_status,substitute_status,woreda_id,subcity_id,users_id,approval)
                values('$farmerid','$years','$projectname','$land_area','$land_type','$compensation_status','$substitute_status','$woreda_id','$subcity_id','$uid','$approval')";
        if ($con->query($sql) === TRUE) {
            $last_inserted_id = $con->insert_id;
            $wid = mysqli_query($con, "SELECT * FROM farmerlandpossessiondb WHERE id = '$last_inserted_id'");
            $w = mysqli_fetch_array($wid);
            $woredaID = $w['woreda_id'];
            $wname = mysqli_query($con, "SELECT * FROM woreda WHERE id = '$woredaID'");
            $ws = mysqli_fetch_array($wname);
            $woredaName = $ws['woredaname'];
            $uniqueUserID = generateUniquePossessionID($companyName, $woredaName, $last_inserted_id);
            $update_sql = "UPDATE farmerlandpossessiondb SET reg_code_no = '$uniqueUserID' WHERE id = $last_inserted_id";
            if ($con->query($update_sql) === TRUE) {
                $successmsg = "Possession Registered! Unique ID: " . $uniqueUserID;
            } else {
                $errormsg = "Error updating ID: " . $con->error;
            }
        } else {
            $errormsg = "Error inserting: " . $con->error;
        }
    } else {
        $errormsg = "Please fill in Year and Project Name.";
    }
}

// Farmer name for display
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
  <title>AAFUAMIS | Register Claimed Possession</title>
  <meta name="description" content="Register a farmer's claimed land possession in the AAFUAMIS system.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root {
      --primary: #d97706; --primary-dark: #b45309; --primary-light: #fef3c7;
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
      background: var(--bg-surface); width: 100%; max-width: 860px;
      border-radius: var(--radius-lg); box-shadow: var(--shadow-modal);
      display: flex; flex-direction: column;
      height: 90vh; max-height: 880px; min-height: 480px;
      animation: modalFadeIn 0.3s cubic-bezier(0.16,1,0.3,1) forwards;
      overflow: hidden;
    }
    @keyframes modalFadeIn {
      from { opacity:0; transform: translateY(24px) scale(0.97); }
      to   { opacity:1; transform: translateY(0) scale(1); }
    }
    .modal-hero-header {
      background: linear-gradient(135deg, #d97706 0%, #92400e 100%);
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
    .hero-title-area h4 { margin: 0; font-size: 20px; font-weight: 700; }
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
    .farmer-id-badge.notfound { background: #fee2e2; color: #991b1b; }
    .wizard-steps-nav {
      background: var(--bg-muted); border-bottom: 1px solid var(--border-color);
      padding: 12px 24px 0; display: flex; align-items: center; flex-shrink:0;
    }
    .step-pill {
      flex: 1; display: flex; align-items: center; justify-content: center;
      gap: 10px; padding: 10px 14px 14px; cursor: pointer;
      color: var(--text-muted); font-weight: 600; font-size: 13.5px;
      border-bottom: 3px solid transparent; margin-bottom: -1px; transition: all 0.2s ease;
    }
    .step-num {
      width: 28px; height: 28px; border-radius: 50%;
      background: #e2e8f0; color: #475569;
      display: flex; align-items: center; justify-content: center;
      font-size: 13px; font-weight: 700; transition: all 0.2s ease;
    }
    .step-pill.active { color: var(--primary); border-bottom-color: var(--primary); }
    .step-pill.active .step-num { background: var(--primary); color: #fff; }
    .step-pill.completed .step-num { background: var(--success); color: #fff; }
    .step-connector { flex: 0 0 30px; height: 2px; background: var(--border-color); border-radius: 2px; }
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
    .step-pane { display: none; animation: paneIn 0.25s ease forwards; }
    .step-pane.active { display: block; }
    @keyframes paneIn { from { opacity:0; transform: translateX(16px); } to { opacity:1; transform:translateX(0); } }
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
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(217,119,6,0.12) !important; }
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
    .modal-footer-nav {
      padding: 16px 28px; border-top: 1px solid var(--border-color);
      background: var(--bg-muted);
      display: flex; justify-content: space-between; align-items: center; flex-shrink:0;
    }
    .btn-step {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 10px 22px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer; border: none; transition: all 0.2s ease;
    }
    .btn-step-prev { background: #f1f5f9; color: var(--text-main); }
    .btn-step-prev:hover { background: #e2e8f0; }
    .btn-step-next { background: var(--primary); color: #fff; }
    .btn-step-next:hover { background: var(--primary-dark); }
    .btn-step-submit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: 0 4px 15px rgba(217,119,6,0.3); }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(217,119,6,0.4); transform: translateY(-1px); }
    .step-progress-text { font-size: 13px; color: var(--text-muted); font-weight: 500; }
    .info-card {
      background: var(--primary-light); border: 1px solid #fbbf24;
      border-radius: var(--radius-md); padding: 14px 18px; margin-bottom: 20px;
      display: flex; gap: 12px; align-items: flex-start; font-size: 13.5px; color: #92400e;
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
          <div class="col-sm-6"><h1>Claimed Possession Form</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Claimed Possession</li>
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
              <div class="hero-avatar"><i class="fas fa-map-marked-alt"></i></div>
              <div class="hero-title-area">
                <h4>Register Claimed Land Possession</h4>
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
            <form action="regFarmerPossession.php" method="GET" style="display:flex;align-items:center;gap:10px;flex:1;">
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
          <!-- Step Navigator -->
          <div class="wizard-steps-nav">
            <div class="step-pill active" id="sp1" onclick="gotoStep(1)">
              <div class="step-num">1</div> Land Details
            </div>
            <div class="step-connector" id="sc1"></div>
            <div class="step-pill" id="sp2" onclick="gotoStep(2)">
              <div class="step-num">2</div> Compensation & Status
            </div>
          </div>

          <form action="regFarmerPossession.php?farmerUnique=<?= htmlspecialchars($farmerss) ?>" method="POST"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <!-- STEP 1: Land Details -->
              <div class="step-pane active" id="pane1">
                <div class="pane-section-title">
                  <i class="fas fa-layer-group"></i> Land Details
                </div>
                <?php
                $qd = mysqli_query($con, "SELECT fullname FROM farmersdb WHERE reg_code_no='$farmerss' AND users_id='$uid'");
                $rd = mysqli_fetch_array($qd);
                ?>
                <div class="info-card">
                  <i class="fas fa-info-circle" style="margin-top:1px;"></i>
                  <div>Recording possession data for household: <strong><?= htmlspecialchars($rd['fullname'] ?? '') ?></strong></div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Date Removed from Possession <span style="color:var(--danger)">*</span></label>
                    <input type="date" name="years" class="form-control" required>
                  </div>
                  <div>
                    <label class="form-label">Project Name Launched <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="projectname" class="form-control"
                           placeholder="Name of the project on this land" required>
                  </div>
                </div>
                <div class="form-row-1">
                  <label class="form-label">Land Area (Meter Square) <span style="color:var(--danger)">*</span></label>
                  <div style="display:flex;align-items:center;gap:0;">
                    <input type="text" name="land_area" class="form-control"
                           placeholder="e.g. 500" style="border-radius: var(--radius-md) 0 0 var(--radius-md) !important;" required>
                    <span style="background:#f1f5f9;border:1.5px solid var(--border-color);border-left:none;padding:0 14px;height:44px;display:flex;align-items:center;border-radius: 0 var(--radius-md) var(--radius-md) 0;font-size:13px;color:var(--text-muted);font-weight:600;">m²</span>
                  </div>
                </div>
              </div>

              <!-- STEP 2: Compensation & Status -->
              <div class="step-pane" id="pane2">
                <div class="pane-section-title">
                  <i class="fas fa-balance-scale"></i> Compensation & Substitute Status
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Taken Land Type <span style="color:var(--danger)">*</span></label>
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
                  <div>
                    <label class="form-label">Compensation Status <span style="color:var(--danger)">*</span></label>
                    <select name="compensation_status" class="form-control select2bs4" required>
                      <option value="">Select</option>
                      <option value="የተከፈለ">የተከፈለ (Paid)</option>
                      <option value="ያልተከፈለ">ያልተከፈለ (Unpaid)</option>
                    </select>
                  </div>
                </div>
                <div class="form-row-1">
                  <label class="form-label">Substitute Status <span style="color:var(--danger)">*</span></label>
                  <select name="substitute_status" class="form-control select2bs4" required>
                    <option value="">Select</option>
                    <option value="ያገኘ">ያገኘ (Received Substitute)</option>
                    <option value="ያለገኘ">ያለገኘ (Did Not Receive)</option>
                  </select>
                </div>
              </div>

            </div><!-- end modal-body-scroll -->

            <!-- Footer Nav -->
            <div class="modal-footer-nav">
              <button type="button" class="btn-step btn-step-prev" id="btnPrev" onclick="stepNav(-1)" style="display:none;">
                <i class="fas fa-arrow-left"></i> Previous
              </button>
              <div class="step-progress-text" id="stepProgressText">Step 1 of 2</div>
              <div style="display:flex;gap:10px;align-items:center;">
                <button type="button" class="btn-step btn-step-next" id="btnNext" onclick="stepNav(1)">
                  Next <i class="fas fa-arrow-right"></i>
                </button>
                <button type="submit" name="submitpossessoin" class="btn-step btn-step-submit" id="btnSubmit" style="display:none;">
                  <i class="fas fa-save"></i> Register Possession
                </button>
              </div>
            </div>
          </form>

          <?php else: ?>
          <div class="modal-body-scroll" style="display:flex;align-items:center;justify-content:center;">
            <div style="text-align:center;padding:60px 20px;color:var(--text-muted);">
              <div style="width:72px;height:72px;border-radius:50%;background:#fef3c7;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:32px;">🔍</div>
              <h3 style="font-size:18px;font-weight:700;color:var(--text-main);margin-bottom:8px;">Search for a Farmer</h3>
              <p style="font-size:14px;">Enter the farmer's Unique ID above to load their profile and register possession data.</p>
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

  var currentStep = 1, totalSteps = 2;

  function gotoStep(n) {
    document.querySelector('.step-pane.active').classList.remove('active');
    document.getElementById('pane' + n).classList.add('active');
    for (var i = 1; i <= totalSteps; i++) {
      var pill = document.getElementById('sp' + i);
      pill.classList.remove('active', 'completed');
      if (i < n) pill.classList.add('completed');
      else if (i === n) pill.classList.add('active');
    }
    for (var i = 1; i < totalSteps; i++) {
      var con = document.getElementById('sc' + i);
      if (con) con.classList.toggle('done', i < n);
    }
    currentStep = n;
    updateNav();
    var scrollContainer = document.querySelector('.modal-body-scroll');
    if (scrollContainer) scrollContainer.scrollTop = 0;
  }

  function stepNav(dir) {
    var next = currentStep + dir;
    if (next < 1 || next > totalSteps) return;
    gotoStep(next);
  }

  function updateNav() {
    document.getElementById('btnPrev').style.display = currentStep > 1 ? '' : 'none';
    document.getElementById('btnNext').style.display = currentStep < totalSteps ? '' : 'none';
    document.getElementById('btnSubmit').style.display = currentStep === totalSteps ? '' : 'none';
    document.getElementById('stepProgressText').textContent = 'Step ' + currentStep + ' of ' + totalSteps;
  }

  updateNav();
</script>
</body>
</html>