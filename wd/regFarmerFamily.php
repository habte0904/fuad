<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg = "";
$successmsg = "";
$fillmessage = "";
$uid = $_SESSION['id'];
$farmerss = $_GET['farmerUnique'] ?? '';
$farmerMessage = "";
$errorfarmerMessage = "";

if (strlen($_SESSION['wadmin']) == 0) {
    header('location:../index.php');
    exit;
}

// Check farmer ID validity
if ($farmerss) {
    $farmID = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmerss' and users_id='$uid'");
    $Uniquecount = mysqli_num_rows($farmID);
    if ($Uniquecount > 0) {
        $farmerMessage = "Farmer found! Unique ID: " . $farmerss;
    } else {
        $errorfarmerMessage = "Farmer not registered with Unique ID: " . $farmerss;
    }
}

// Handle registration
if (isset($_POST['submitfamily'])) {
    $sql = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmerss'");
    $nf = mysqli_fetch_array($sql);
    $farmerid = $nf['id'];
    $fullname = $_POST['family_fulname'];
    $relationship_status = $_POST['relationship_status'];
    $gender = $_POST['gender'];
    $birthDate = $_POST['birthDate'];
    $residential_address = $_POST['residential_address'];
    $educationlevel = $_POST['educationlevel'];
    $workAbility = $_POST['workAbility'];
    $unable_reason = $_POST['unable_reason'];
    $income = $_POST['income'];
    $disability = $_POST['disability'];
    $typeAmountDamage = $_POST['typeAmountDamage'];
    $have_work = $_POST['have_work'];
    $work_type = $_POST['work_type'];
    $work_field = $_POST['work_field'];
    $c_jobStatus = $_POST['c_jobStatus'];

    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id = $ns['woreda_id'];
    $subcity_id = $ns['workplace'];
    $approval = 0;

    if (!empty($fullname) && !empty($relationship_status)) {
        function generateUniqueFamilyID($companyName, $woredaID, $userID) {
            return $companyName . "S" . $userID;
        }
        $sql = "INSERT INTO farmerfamilydb (farmers_id,fullname,relationship,gender,birth_date,education_level,residential_address,have_work,work_type,work_field_wants_engage,disabilities,type_of_damage,able_to_work,unable_reason,job_current_status,income,woreda_id,subcity_id,users_id,approval)
                values('$farmerid','$fullname','$relationship_status','$gender','$birthDate','$educationlevel','$residential_address','$have_work','$work_type','$work_field','$disability','$typeAmountDamage','$workAbility','$unable_reason','$c_jobStatus','$income','$woreda_id','$subcity_id','$uid','$approval')";
        if ($con->query($sql) === TRUE) {
            $last_inserted_id = $con->insert_id;
            $wid = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE id = '$last_inserted_id'");
            $w = mysqli_fetch_array($wid);
            $woredaID = $w['woreda_id'];
            $wname = mysqli_query($con, "SELECT * FROM woreda WHERE id = '$woredaID'");
            $ws = mysqli_fetch_array($wname);
            $woredaName = $ws['woredaname'];
            $uniqueUserID = generateUniqueFamilyID($farmerss, $woredaName, $last_inserted_id);
            $update_sql = "UPDATE farmerfamilydb SET reg_code_no = '$uniqueUserID' WHERE id = $last_inserted_id";
            if ($con->query($update_sql) === TRUE) {
                $successmsg = "Family Member Registered! ID: " . $uniqueUserID;
            } else {
                $errormsg = "Error updating ID: " . $con->error;
            }
        } else {
            $errormsg = "Error inserting family member: " . $con->error;
        }
    } else {
        $errormsg = "Please fill in Full Name and Relationship.";
    }
}

// Get farmer name for display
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
  <title>AAFUAMIS | Register Farmer Family Member</title>
  <meta name="description" content="Register a farmer's family member in the AAFUAMIS system.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root {
      --primary: #7c3aed; --primary-dark: #5b21b6; --primary-light: #ede9fe;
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
      background: var(--bg-surface); width: 100%; max-width: 900px;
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
      background: linear-gradient(135deg, #7c3aed 0%, #4c1d95 100%);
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

    /* Farmer search bar */
    .farmer-search-bar {
      background: var(--bg-muted); border-bottom: 1px solid var(--border-color);
      padding: 16px 28px; display: flex; align-items: center; gap: 12px; flex-shrink:0;
    }
    .farmer-search-bar form { display: flex; align-items: center; gap: 10px; flex: 1; }
    .farmer-search-bar input[type="search"] {
      flex: 1; border: 1.5px solid var(--border-color); border-radius: var(--radius-md);
      padding: 9px 14px; font-size: 14px; font-family: inherit;
      outline: none; transition: border 0.2s;
    }
    .farmer-search-bar input[type="search"]:focus { border-color: var(--primary); }
    .btn-search {
      background: var(--primary); color: #fff; border: none;
      padding: 10px 18px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer;
      display: flex; align-items: center; gap: 6px;
    }
    .farmer-id-badge {
      padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600;
    }
    .farmer-id-badge.found { background: #d1fae5; color: #065f46; }
    .farmer-id-badge.notfound { background: #fee2e2; color: #991b1b; }

    /* Step Nav */
    .wizard-steps-nav {
      background: var(--bg-muted); border-bottom: 1px solid var(--border-color);
      padding: 12px 24px 0; display: flex; align-items: center; flex-shrink:0;
    }
    .step-pill {
      flex: 1; display: flex; align-items: center; justify-content: center;
      gap: 10px; padding: 10px 14px 14px; cursor: pointer;
      color: var(--text-muted); font-weight: 600; font-size: 13.5px;
      border-bottom: 3px solid transparent; margin-bottom: -1px;
      transition: all 0.2s ease;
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
    .step-connector.done { background: var(--success); }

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
    @keyframes paneIn { from { opacity:0; transform: translateX(16px); } to { opacity:1; transform: translateX(0); } }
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
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(124,58,237,0.12) !important; }
    .select2-container--bootstrap4 .select2-selection--single { height: 44px !important; display:flex !important; align-items:center !important; }
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width: 600px) { .form-row-2 { grid-template-columns: 1fr; } }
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
    .btn-step-submit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: 0 4px 15px rgba(124,58,237,0.3); }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(124,58,237,0.4); transform: translateY(-1px); }
    .step-progress-text { font-size: 13px; color: var(--text-muted); font-weight: 500; }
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
          <div class="col-sm-6"><h1>Register Family Member</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Register Family Member</li>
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
              <div class="hero-avatar"><i class="fas fa-users"></i></div>
              <div class="hero-title-area">
                <h4>Register Family Member</h4>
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
            <form action="regFarmerFamily.php" method="GET" style="display:flex;align-items:center;gap:10px;flex:1;">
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
              <div class="step-num">1</div> Personal Info
            </div>
            <div class="step-connector" id="sc1"></div>
            <div class="step-pill" id="sp2" onclick="gotoStep(2)">
              <div class="step-num">2</div> Work & Status
            </div>
          </div>

          <form action="regFarmerFamily.php?farmerUnique=<?= htmlspecialchars($farmerss) ?>" method="POST"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <!-- STEP 1: Personal Info -->
              <div class="step-pane active" id="pane1">
                <div class="pane-section-title">
                  <i class="fas fa-id-card"></i> Personal Information
                </div>
                <?php
                $qf2 = mysqli_query($con, "SELECT fullname FROM farmersdb WHERE reg_code_no = '$farmerss' AND users_id='$uid'");
                $rf2 = mysqli_fetch_array($qf2);
                ?>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Household Head (Read-only)</label>
                    <input type="text" class="form-control" style="background:var(--bg-muted);color:var(--text-muted);"
                           value="<?= htmlspecialchars($rf2['fullname'] ?? '') ?>" disabled>
                  </div>
                  <div>
                    <label class="form-label">Relationship Status <span style="color:var(--danger)">*</span></label>
                    <select name="relationship_status" class="form-control select2bs4" required>
                      <option value="">Select</option>
                      <option value="Father">Father</option><option value="Mother">Mother</option>
                      <option value="Wife">Wife</option><option value="Houseband">Husband</option>
                      <option value="Stepfather">Stepfather</option><option value="Stepmother">Stepmother</option>
                      <option value="Adoptive father">Adoptive father</option><option value="Adoptive mother">Adoptive mother</option>
                      <option value="Brother">Brother</option><option value="Sister">Sister</option>
                      <option value="Half-brother">Half-brother</option><option value="Half-sister">Half-sister</option>
                      <option value="Stepsister">Stepsister</option><option value="Stepbrother">Stepbrother</option>
                      <option value="Son">Son</option><option value="Daughter">Daughter</option>
                      <option value="Stepson">Stepson</option><option value="Stepdaughter">Stepdaughter</option>
                      <option value="Adopted son">Adopted son</option><option value="Adopted daughter">Adopted daughter</option>
                      <option value="Grandfather">Grandfather</option><option value="Grandmother">Grandmother</option>
                      <option value="Uncle">Uncle</option><option value="Aunt">Aunt</option>
                    </select>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Full Name of Family Member <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="family_fulname" class="form-control" placeholder="Full name" required>
                  </div>
                  <div>
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-control select2bs4">
                      <option value="male">Male</option>
                      <option value="female">Female</option>
                    </select>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Birth Date</label>
                    <input type="date" name="birthDate" class="form-control">
                  </div>
                  <div>
                    <label class="form-label">Residential Address</label>
                    <input type="text" name="residential_address" class="form-control" placeholder="Where do they live?">
                  </div>
                </div>
                <div class="form-row-1">
                  <label class="form-label">Education Level</label>
                  <select name="educationlevel" class="form-control select2bs4">
                    <option>Select</option>
                    <option value="Preschool/Kindergarten">Preschool/Kindergarten</option>
                    <option value="Primary Education">Primary Education</option>
                    <option value="Secondary Education">Secondary Education</option>
                    <option value="Higher Education">Higher Education</option>
                    <option value="Vocational Education">Vocational Education</option>
                    <option value="Technical Education">Technical Education</option>
                    <option value="Online Education">Online Education</option>
                    <option value="Adult Education">Adult Education</option>
                    <option value="Special Education">Special Education</option>
                    <option value="Bachelors Degree">Bachelor's Degree</option>
                    <option value="Masters Degree">Master's Degree</option>
                    <option value="Doctoral Degree (Ph.D.)">Doctoral Degree (Ph.D.)</option>
                    <option value="Uneducated">Uneducated</option>
                    <option value="others">Others</option>
                  </select>
                </div>
              </div>

              <!-- STEP 2: Work & Status -->
              <div class="step-pane" id="pane2">
                <div class="pane-section-title">
                  <i class="fas fa-briefcase"></i> Work & Economic Status
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Ability to Work</label>
                    <select name="workAbility" id="workAbility" class="form-control select2bs4" onchange="abWork()">
                      <option value="">Select</option>
                      <option value="able to work">Able to work</option>
                      <option value="unable to work">Unable to work</option>
                    </select>
                  </div>
                  <div id="reasonUnableWrap" style="display:none;">
                    <label class="form-label">Reason Unable to Work</label>
                    <select name="unable_reason" id="unable_reason" class="form-control select2bs4" onchange="disab()">
                      <option value="">None</option>
                      <option value="Age">Age</option>
                      <option value="Health">Health</option>
                      <option value="Disability">Disability</option>
                    </select>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Disability</label>
                    <select name="disability" id="disability" class="form-control select2bs4" onchange="disabilitys()">
                      <option value="">Select</option>
                      <option value="Yes">Yes</option>
                      <option value="No">No</option>
                    </select>
                  </div>
                  <div id="disabilityTypeWrap" style="display:none;">
                    <label class="form-label">Disability Type & Damage</label>
                    <input type="text" name="typeAmountDamage" class="form-control" placeholder="Describe type and extent">
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Has Work?</label>
                    <select name="have_work" class="form-control select2bs4">
                      <option value="">Select</option>
                      <option value="Yes">Yes</option>
                      <option value="No">No</option>
                    </select>
                  </div>
                  <div>
                    <label class="form-label">Income / ገቢ</label>
                    <select name="income" class="form-control select2bs4">
                      <option value="ምንም ገቢ የለላቸዉ">ምንም ገቢ የለላቸዉ</option>
                      <option value="ገቢ ያላቸዉ">ገቢ ያላቸዉ</option>
                    </select>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Work Type / የስራ ዘርፍ</label>
                    <select name="work_type" class="form-control select2bs4">
                      <option value="">Choose ---</option>
                      <option value="ከተማ ግብርና">ከተማ ግብርና</option>
                      <option value="ንግድ">ንግድ</option>
                      <option value="ማንፋክቸሪንግ">ማንፋክቸሪንግ</option>
                      <option value="ኮንስትራክሽን">ኮንስትራክሽን</option>
                      <option value="በአገልግሎት">በአገልግሎት</option>
                      <option value="ማእድን ማውጣት">ማእድን ማውጣት</option>
                    </select>
                  </div>
                  <div>
                    <label class="form-label">Work Field Wants to Engage</label>
                    <input type="text" name="work_field" class="form-control" placeholder="e.g. Agriculture...">
                  </div>
                </div>
                <div class="form-row-1">
                  <label class="form-label">Current Job Status</label>
                  <input type="text" name="c_jobStatus" class="form-control" placeholder="e.g. Employed, Student...">
                </div>
              </div>

            </div><!-- end modal-body-scroll -->

            <!-- Footer Navigation -->
            <div class="modal-footer-nav">
              <button type="button" class="btn-step btn-step-prev" id="btnPrev" onclick="stepNav(-1)" style="display:none;">
                <i class="fas fa-arrow-left"></i> Previous
              </button>
              <div class="step-progress-text" id="stepProgressText">Step 1 of 2</div>
              <div style="display:flex;gap:10px;align-items:center;">
                <button type="button" class="btn-step btn-step-next" id="btnNext" onclick="stepNav(1)">
                  Next <i class="fas fa-arrow-right"></i>
                </button>
                <button type="submit" name="submitfamily" class="btn-step btn-step-submit" id="btnSubmit" style="display:none;">
                  <i class="fas fa-user-plus"></i> Register Member
                </button>
              </div>
            </div>
          </form>

          <?php else: ?>
          <!-- No farmer found placeholder -->
          <div class="modal-body-scroll" style="display:flex;align-items:center;justify-content:center;">
            <div style="text-align:center;padding:60px 20px;color:var(--text-muted);">
              <div style="width:72px;height:72px;border-radius:50%;background:#f1f5f9;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:32px;">🔍</div>
              <h3 style="font-size:18px;font-weight:700;color:var(--text-main);margin-bottom:8px;">Search for a Farmer</h3>
              <p style="font-size:14px;">Enter the farmer's Unique ID above to load their profile and register a family member.</p>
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

  function abWork() {
    var val = document.getElementById('workAbility').value;
    document.getElementById('reasonUnableWrap').style.display = val === 'unable to work' ? '' : 'none';
  }
  function disabilitys() {
    var val = document.getElementById('disability').value;
    document.getElementById('disabilityTypeWrap').style.display = val === 'Yes' ? '' : 'none';
  }
  function disab() {
    var val = document.getElementById('unable_reason').value;
    if (val === 'Disability') {
      document.getElementById('disabilityTypeWrap').style.display = '';
      document.getElementById('disability').value = 'Yes';
    } else {
      document.getElementById('disabilityTypeWrap').style.display = 'none';
    }
  }

  updateNav();
</script>
</body>
</html>
<?php // end else (session check)
?>