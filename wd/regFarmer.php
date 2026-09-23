<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg = "";
$successmsg = "";
$fillmessage = "";
$uid = $_SESSION['id'];
$printID = "";

if (strlen($_SESSION['wadmin']) == 0) {
    header('location:../index.php');
    exit;
} else {

    function validateFullName($fullName) {
        $fullName = trim($fullName);
        $fullNameRegex = "/^[a-zA-Z]+([ '-][a-zA-Z]+)* [a-zA-Z]+([ '-][a-zA-Z]+)*$/";
        return preg_match($fullNameRegex, $fullName);
    }

    function validateBirthDate($birthDate) {
        $currentYear = date("Y");
        $birthYear = date("Y", strtotime($birthDate));
        return $birthYear <= $currentYear;
    }

    function validateYear($year) {
        $currentYear = date("Y");
        if (preg_match('/^\d{4}$/', $year) && $year >= 1980 && $year <= $currentYear) {
            return true;
        } else {
            return false;
        }
    }

    if (isset($_POST['submitf'])) {
        $companyName = "F";
        $fullname = $_POST['firstname'];
        $gender = $_POST['gender'];
        $birthDate = $_POST['birthDate'];
        $nation = $_POST['nation'];
        $educationlevel = $_POST['educationlevel'];

        $p_subcity = $_POST['p_subcity'];
        $p_woreda = $_POST['p_woreda'];
        $p_seferi = $_POST['p_seferi'];
        $p_special_place = $_POST['p_special_place'];
        $p_phone = $_POST['p_phone'];

        $c_subcity = $_POST['c_subcity'];
        $c_woreda = $_POST['c_woreda'];
        $c_seferi = $_POST['c_seferi'];
        $c_special_place = $_POST['c_special_place'];
        $c_phone = $_POST['c_phone'];

        $workAbility = $_POST['workAbility'];
        $unable_reason = $_POST['unable_reason'];
        $disability = $_POST['disability'];
        $typeAmountDamage = $_POST['typeAmountDamage'];
        $income = $_POST['income'];
        $have_work = $_POST['have_work'];
        $work_type = $_POST['work_type'];
        $work_field = $_POST['work_field'];
        $c_jobStatus = $_POST['c_jobStatus'];
        $regYear = $_POST['reg_year'];
        $farmerStatus = "live";

        $name = $_FILES['image']['name'];
        $type = $_FILES['image']['type'];
        $tmp_name = $_FILES['image']['tmp_name'];
        $upload_dir = "../dist/img/farmer_photos/";
        $upload_file = $upload_dir . basename($name);

        $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
        $ns = mysqli_fetch_array($st);

        $woreda_id = $ns['woreda_id'];
        $subcity_id = $ns['workplace'];
        $approval = 0;

        if (validateFullName($fullname) && validateBirthDate($birthDate) && validateYear($regYear)) {
            if (validateFullName($fullname) && isset($fullname) && !empty($fullname) && isset($birthDate) && !empty($birthDate)) {
                $sql = mysqli_query($con, "SELECT * FROM farmersdb WHERE fullname = '$fullname'");
                $count = mysqli_num_rows($sql);
                if ($count > 0) {
                    $errormsg = "This Data is already Registered!";
                } else {
                    function generateUniqueUserID($companyName, $subcity, $woredaID, $userID) {
                        return $companyName . "" . $subcity . "W0" . $woredaID . "" . $userID;
                    }
                    function generateUniqueUserID1($filenames, $fileID) {
                        return $fileID . "" . $filenames;
                    }
                    $sql = "INSERT INTO farmersdb (fullname,birth_date,gender,nation,education_level,p_subcity,p_woreda,p_seferi,p_special_place,p_phone_no,c_subcity,c_woreda,c_seferi,c_special_place,c_phone_no,able_to_work,unable_reason,disability,type_of_damage,have_work,work_type,work_field_wants_engage,job_current_status,woreda_id,subcity_id,users_id,approval,farmerStatus,reg_year,income)
                        values('$fullname','$birthDate','$gender','$nation','$educationlevel','$p_subcity','$p_woreda','$p_seferi','$p_special_place','$p_phone','$subcity_id','$woreda_id','$c_seferi','$c_special_place','$c_phone','$workAbility','$unable_reason','$disability','$typeAmountDamage','$have_work','$work_type','$work_field','$c_jobStatus','$woreda_id','$subcity_id','$uid','$approval','$farmerStatus','$regYear','$income')";

                    if ($con->query($sql) === TRUE) {
                        $last_inserted_id = $con->insert_id;
                        $printID = $last_inserted_id;

                        $wid = mysqli_query($con, "SELECT * FROM farmersdb WHERE id = '$last_inserted_id'");
                        $w = mysqli_fetch_array($wid);
                        $woredaID = $w['woreda_id'];
                        $subcityID = $w['subcity_id'];

                        $Sname = mysqli_query($con, "SELECT SUBSTRING(subcityname, 1, 1) AS charName FROM subcity WHERE id = '$subcityID'");
                        $ss = mysqli_fetch_array($Sname);
                        $subc = $ss['charName'];

                        $wname = mysqli_query($con, "SELECT * FROM woreda WHERE id = '$woredaID'");
                        $ws = mysqli_fetch_array($wname);
                        $woredaName = $ws['woredaname'];

                        $uniqueUserID = generateUniqueUserID($companyName, $subc, $woredaName, $last_inserted_id);
                        $upload_file = generateUniqueUserID1($name, $last_inserted_id);

                        $update_sql = "UPDATE farmersdb SET reg_code_no = '$uniqueUserID', photo='$name' WHERE id = $last_inserted_id";
                        if ($con->query($update_sql) === TRUE || move_uploaded_file($tmp_name, $upload_file)) {
                            $successmsg = "Farmer Data Registered successfully. Unique Farmer ID: " . $uniqueUserID;
                        } else {
                            $errormsg = "Error updating farmer data: " . $con->error;
                        }
                    } else {
                        $errormsg = "Error inserting new Farmer Data: " . $con->error;
                    }
                }
            } else {
                $errormsg = "Please fill in Farmer Data.";
            }
        } else {
            if (!validateFullName($fullname)) {
                $errormsg = "Invalid full name. Please enter a valid first and last name.";
            }
            if (!validateYear($regYear)) {
                $errormsg = "Please enter a valid year (between 1980 and current Year).";
            }
            if (!validateBirthDate($birthDate)) {
                $errormsg = "Invalid birth date. Please enter a date not exceeding this year.";
            }
        }
    }

    // Fetch current user's subcity/woreda for pre-filling
    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id_u = $ns['woreda_id'];
    $subcity_id_u = $ns['workplace'];

    $wna = mysqli_query($con, "SELECT * FROM subcity WHERE id = '$subcity_id_u'");
    $s = mysqli_fetch_array($wna);
    $subcityname = $s['subcityname'] ?? '';

    $wna2 = mysqli_query($con, "SELECT * FROM woreda WHERE id = '$woreda_id_u'");
    $s2 = mysqli_fetch_array($wna2);
    $woredaname = $s2['woredaname'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | Register New Farmer</title>
  <meta name="description" content="Register a new farmer household in the AAFUAMIS system.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #008785;
      --primary-dark: #006967;
      --primary-light: #e6f6f6;
      --accent: #f59e0b;
      --danger: #ef4444;
      --success: #10b981;
      --text-main: #1e293b;
      --text-muted: #64748b;
      --border-color: #e2e8f0;
      --bg-surface: #ffffff;
      --bg-muted: #f8fafc;
      --radius-lg: 16px;
      --radius-md: 10px;
      --shadow-modal: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
    }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background-color: #0f172a;
      color: var(--text-main);
    }
    .reg-modal-backdrop {
      position: fixed; inset: 0;
      background: radial-gradient(circle at center, rgba(15,23,42,0.75) 0%, rgba(2,6,23,0.92) 100%);
      backdrop-filter: blur(8px);
      z-index: 1040;
      display: flex; align-items: center; justify-content: center;
      padding: 20px; overflow-y: auto;
    }
    .reg-modal-box {
      background: var(--bg-surface);
      width: 100%; max-width: 960px;
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-modal);
      border: 1px solid rgba(255,255,255,0.2);
      display: flex; flex-direction: column;
      height: 90vh;
      max-height: 880px;
      min-height: 480px;
      animation: modalFadeIn 0.3s cubic-bezier(0.16,1,0.3,1) forwards;
      overflow: hidden; position: relative;
    }
    @keyframes modalFadeIn {
      from { opacity: 0; transform: translateY(24px) scale(0.97); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    .modal-hero-header {
      background: linear-gradient(135deg, #008785 0%, #005655 100%);
      color: #fff;
      padding: 22px 28px 18px;
      display: flex; align-items: center; justify-content: space-between;
      border-bottom: 1px solid rgba(255,255,255,0.1);
      flex-shrink: 0;
    }
    .modal-hero-header .hero-meta { display: flex; align-items: center; gap: 16px; }
    .hero-avatar {
      width: 52px; height: 52px;
      background: rgba(255,255,255,0.2);
      border: 2px solid rgba(255,255,255,0.4);
      border-radius: 14px; display: flex; align-items: center; justify-content: center;
      font-size: 24px; color: #fff;
    }
    .hero-title-area h4 { margin: 0; font-size: 20px; font-weight: 700; letter-spacing: -0.02em; }
    .hero-title-area .sub { margin-top: 4px; font-size: 13px; color: rgba(255,255,255,0.85); }
    .modal-close-btn {
      background: rgba(255,255,255,0.15); border: none; color: #fff;
      width: 36px; height: 36px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: all 0.2s ease; text-decoration: none !important;
    }
    .modal-close-btn:hover { background: rgba(255,255,255,0.3); color:#fff; transform: rotate(90deg); }

    /* Stepper */
    .wizard-steps-nav {
      background: var(--bg-muted);
      border-bottom: 1px solid var(--border-color);
      padding: 12px 24px 0;
      display: flex; align-items: center; justify-content: space-between;
      flex-shrink: 0;
    }
    .step-pill {
      flex: 1; display: flex; align-items: center; justify-content: center;
      gap: 10px; padding: 10px 14px 14px;
      cursor: pointer; position: relative; transition: all 0.2s ease;
      color: var(--text-muted); font-weight: 600; font-size: 13.5px;
      border-bottom: 3px solid transparent; margin-bottom: -1px;
    }
    .step-pill:hover { color: var(--primary); }
    .step-num {
      width: 28px; height: 28px; border-radius: 50%;
      background: #e2e8f0; color: #475569;
      display: flex; align-items: center; justify-content: center;
      font-size: 13px; font-weight: 700; transition: all 0.2s ease;
    }
    .step-pill.active { color: var(--primary); border-bottom-color: var(--primary); }
    .step-pill.active .step-num { background: var(--primary); color: #fff; }
    .step-pill.completed .step-num { background: var(--success); color: #fff; }
    .step-pill.completed .step-num::after { content: "✓"; }
    .step-connector { flex: 0 0 40px; height: 2px; background: var(--border-color); border-radius: 2px; }
    .step-connector.done { background: var(--success); }

    /* Modal Body */
    .modal-body-scroll {
      overflow-y: auto;
      overflow-x: hidden;
      flex: 1;
      min-height: 0;
      padding: 28px 32px 20px;
      scroll-behavior: smooth;
    }
    .modal-body-scroll::-webkit-scrollbar {
      width: 8px;
    }
    .modal-body-scroll::-webkit-scrollbar-track {
      background: #f1f5f9;
      border-radius: 4px;
    }
    .modal-body-scroll::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 4px;
    }
    .modal-body-scroll::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }
    .select2-container {
      z-index: 1060 !important;
    }
    .step-pane { display: none; animation: paneIn 0.25s ease forwards; }
    .step-pane.active { display: block; }
    @keyframes paneIn {
      from { opacity: 0; transform: translateX(16px); }
      to   { opacity: 1; transform: translateX(0); }
    }
    .pane-section-title {
      font-size: 15px; font-weight: 700; color: var(--text-main);
      margin: 0 0 20px; padding-bottom: 10px;
      border-bottom: 2px solid var(--primary-light);
      display: flex; align-items: center; gap: 10px;
    }
    .pane-section-title i {
      width: 32px; height: 32px;
      background: var(--primary-light);
      color: var(--primary); border-radius: 8px;
      display: flex; align-items: center; justify-content: center;
      font-size: 14px;
    }

    /* Form Styling */
    .form-label { font-weight: 600; font-size: 13px; color: var(--text-muted); margin-bottom: 6px; }
    .form-control, .select2-container .select2-selection--single {
      border-radius: var(--radius-md) !important;
      border: 1.5px solid var(--border-color) !important;
      font-size: 14px !important; height: 44px !important;
      transition: all 0.2s ease;
    }
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(0,135,133,0.12) !important; }
    .select2-container--bootstrap4 .select2-selection--single { height: 44px !important; display: flex !important; align-items: center !important; }
    .input-with-icon { position: relative; }
    .input-with-icon .fi { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); z-index: 2; }
    .input-with-icon input { padding-left: 38px !important; }
    .field-hint { font-size: 11.5px; color: var(--text-muted); margin-top: 4px; }

    /* Alert Banners */
    .reg-alert {
      border-radius: var(--radius-md); padding: 14px 18px;
      margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px;
      font-size: 14px; font-weight: 500;
    }
    .reg-alert.success { background: #d1fae5; border-left: 4px solid var(--success); color: #065f46; }
    .reg-alert.error   { background: #fee2e2; border-left: 4px solid var(--danger); color: #991b1b; }
    .reg-alert.info    { background: #dbeafe; border-left: 4px solid #3b82f6; color: #1e40af; }
    .reg-alert i { font-size: 16px; margin-top: 1px; flex-shrink: 0; }

    /* Footer Nav */
    .modal-footer-nav {
      padding: 16px 28px;
      border-top: 1px solid var(--border-color);
      background: var(--bg-muted);
      display: flex; justify-content: space-between; align-items: center;
      flex-shrink: 0;
    }
    .btn-step {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 10px 22px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer;
      border: none; transition: all 0.2s ease;
    }
    .btn-step-prev { background: #f1f5f9; color: var(--text-main); }
    .btn-step-prev:hover { background: #e2e8f0; }
    .btn-step-next { background: var(--primary); color: #fff; }
    .btn-step-next:hover { background: var(--primary-dark); transform: translateX(2px); }
    .btn-step-submit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: 0 4px 15px rgba(0,135,133,0.3); }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(0,135,133,0.4); transform: translateY(-1px); }
    .step-progress-text { font-size: 13px; color: var(--text-muted); font-weight: 500; }

    /* Utility */
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width: 600px) { .form-row-2 { grid-template-columns: 1fr; } }
    .disabled-field { background: var(--bg-muted) !important; color: var(--text-muted) !important; }

    /* Success card */
    .success-card {
      text-align: center; padding: 40px 24px;
    }
    .success-icon {
      width: 72px; height: 72px; border-radius: 50%;
      background: linear-gradient(135deg, #10b981, #059669);
      display: flex; align-items: center; justify-content: center;
      font-size: 32px; color: white; margin: 0 auto 20px;
      box-shadow: 0 8px 24px rgba(16,185,129,0.3);
    }
    .success-card h3 { font-size: 22px; font-weight: 700; color: var(--text-main); margin-bottom: 8px; }
    .success-card p { color: var(--text-muted); font-size: 14px; }
    .unique-id-badge {
      display: inline-block; background: var(--primary-light); color: var(--primary);
      font-family: monospace; font-size: 16px; font-weight: 700;
      padding: 8px 20px; border-radius: 8px; border: 1.5px dashed var(--primary);
      margin: 16px 0;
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
          <div class="col-sm-6"><h1>Register Farmer</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Register Farmer</li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <!-- Modal Backdrop -->
      <div class="reg-modal-backdrop">
        <div class="reg-modal-box">

          <!-- Hero Header -->
          <div class="modal-hero-header">
            <div class="hero-meta">
              <div class="hero-avatar"><i class="fas fa-user-plus"></i></div>
              <div class="hero-title-area">
                <h4>Register New Farmer</h4>
                <div class="sub">Complete all steps to register a new household</div>
              </div>
            </div>
            <a href="index.php" class="modal-close-btn" title="Back to Dashboard">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Step Navigator -->
          <div class="wizard-steps-nav">
            <div class="step-pill active" id="sp1" onclick="gotoStep(1)">
              <div class="step-num">1</div> Basic Info
            </div>
            <div class="step-connector" id="sc1"></div>
            <div class="step-pill" id="sp2" onclick="gotoStep(2)">
              <div class="step-num">2</div> Previous Address
            </div>
            <div class="step-connector" id="sc2"></div>
            <div class="step-pill" id="sp3" onclick="gotoStep(3)">
              <div class="step-num">3</div> Current Address
            </div>
            <div class="step-connector" id="sc3"></div>
            <div class="step-pill" id="sp4" onclick="gotoStep(4)">
              <div class="step-num">4</div> Work & Status
            </div>
          </div>

          <!-- Alerts -->
          <div style="padding: 0 32px; flex-shrink: 0;">
            <?php if ($successmsg): ?>
            <div class="reg-alert success" style="margin-top:16px;">
              <i class="fas fa-check-circle"></i>
              <div>
                <strong>Success!</strong> <?= htmlentities($successmsg) ?><br>
                <?php if ($printID): ?>
                <a href="print-farmerID.php?cid=<?= htmlentities($printID) ?>" target="_blank"
                   style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;background:var(--success);color:#fff;padding:6px 14px;border-radius:6px;text-decoration:none;font-size:13px;font-weight:600;">
                  <i class="fas fa-print"></i> Print Farmer ID
                </a>
                <?php endif; ?>
              </div>
            </div>
            <?php elseif ($errormsg): ?>
            <div class="reg-alert error" style="margin-top:16px;">
              <i class="fas fa-exclamation-triangle"></i>
              <div><strong>Error:</strong> <?= htmlentities($errormsg) ?></div>
            </div>
            <?php endif; ?>
          </div>

          <!-- Form -->
          <form action="regFarmer.php" method="POST" enctype="multipart/form-data" id="regFarmerForm"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <!-- STEP 1: Basic Info -->
              <div class="step-pane active" id="pane1">
                <div class="pane-section-title">
                  <i class="fas fa-id-card"></i> Basic Information
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Full Name of Household <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="firstname" id="firstname" class="form-control"
                           placeholder="First Middle Last Name" required
                           oninput="countSpaces()">
                    <div class="field-hint" id="nameHint">Enter first, middle and last name (3 parts)</div>
                    <p id="f" style="color:var(--danger);font-size:12px;margin-top:4px;"></p>
                  </div>
                  <div>
                    <label class="form-label">Gender <span style="color:var(--danger)">*</span></label>
                    <select name="gender" class="form-control select2bs4" required>
                      <option value="male">Male</option>
                      <option value="female">Female</option>
                    </select>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Birth Date <span style="color:var(--danger)">*</span></label>
                    <input type="date" name="birthDate" id="birthDate" class="form-control" required>
                  </div>
                  <div>
                    <label class="form-label">Nation / Nationality <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="nation" class="form-control" placeholder="e.g. Oromo, Amhara..." required>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Education Level <span style="color:var(--danger)">*</span></label>
                    <select name="educationlevel" class="form-control select2bs4" required>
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
                  <div>
                    <label class="form-label">Registration Year <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="reg_year" class="form-control" placeholder="e.g. 2023" required>
                  </div>
                </div>
                <div class="form-row-1">
                  <label class="form-label">Farmer Photo (Optional)</label>
                  <input type="file" name="image" class="form-control" accept="image/*">
                  <div class="field-hint">Upload a clear photo of the farmer household head</div>
                </div>
              </div>

              <!-- STEP 2: Previous Address -->
              <div class="step-pane" id="pane2">
                <div class="pane-section-title">
                  <i class="fas fa-map-marker-alt"></i> Previous Address
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Previous Subcity</label>
                    <input type="text" name="p_subcity" class="form-control" id="p_subcity"
                           placeholder="Enter previous subcity" onchange="psubcity()">
                    <p id="demo" style="font-size:12px;margin-top:4px;"></p>
                  </div>
                  <div>
                    <label class="form-label">Previous Woreda</label>
                    <input type="text" name="p_woreda" class="form-control" placeholder="Enter previous woreda">
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Previous Seferi</label>
                    <input type="text" name="p_seferi" class="form-control" placeholder="Enter previous seferi">
                  </div>
                  <div>
                    <label class="form-label">Previous Special Place</label>
                    <input type="text" name="p_special_place" class="form-control" placeholder="Landmark or special place">
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Previous Phone Number</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                      </div>
                      <input type="text" name="p_phone" class="form-control"
                             data-inputmask='"mask": "999-999-9999"' data-mask
                             placeholder="09X-XXX-XXXX">
                    </div>
                  </div>
                </div>
              </div>

              <!-- STEP 3: Current Address -->
              <div class="step-pane" id="pane3">
                <div class="pane-section-title">
                  <i class="fas fa-home"></i> Current Address
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Current Subcity (Auto-detected)</label>
                    <input type="text" name="c_subcity" class="form-control disabled-field"
                           value="<?= htmlspecialchars($subcityname) ?>" disabled>
                  </div>
                  <div>
                    <label class="form-label">Current Woreda (Auto-detected)</label>
                    <input type="text" name="c_woreda" class="form-control disabled-field"
                           value="<?= htmlspecialchars($woredaname) ?>" disabled>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Current Seferi <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="c_seferi" class="form-control" placeholder="Enter current seferi" required>
                  </div>
                  <div>
                    <label class="form-label">Current Special Place <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="c_special_place" class="form-control" placeholder="Landmark or special place" required>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Current Phone Number <span style="color:var(--danger)">*</span></label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                      </div>
                      <input type="text" name="c_phone" class="form-control"
                             data-inputmask='"mask": "999-999-9999"' data-mask
                             placeholder="09X-XXX-XXXX" required>
                    </div>
                  </div>
                </div>
              </div>

              <!-- STEP 4: Work & Status -->
              <div class="step-pane" id="pane4">
                <div class="pane-section-title">
                  <i class="fas fa-briefcase"></i> Work & Economic Status
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Ability to Work <span style="color:var(--danger)">*</span></label>
                    <select name="workAbility" id="workAbility" class="form-control select2bs4" onchange="abWork()" required>
                      <option value="">Select</option>
                      <option value="able to work">Able to work</option>
                      <option value="unable to work">Unable to work</option>
                    </select>
                  </div>
                  <div id="reasonUnableWrap" style="display:none;">
                    <label class="form-label">Reason of Unable to Work</label>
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
                    <label class="form-label">Disability <span style="color:var(--danger)">*</span></label>
                    <select name="disability" id="disability" class="form-control select2bs4" onchange="disabilitys()" required>
                      <option value="">Select</option>
                      <option value="Yes">Yes</option>
                      <option value="No">No</option>
                    </select>
                  </div>
                  <div id="disabilityTypeWrap" style="display:none;">
                    <label class="form-label">Disability Type & Amount of Damage</label>
                    <input type="text" name="typeAmountDamage" class="form-control" placeholder="Describe disability">
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Has Work? <span style="color:var(--danger)">*</span></label>
                    <select name="have_work" id="have_work" class="form-control select2bs4" required>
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
                    <label class="form-label">Work Type / የስራ ዘርፍ <span style="color:var(--danger)">*</span></label>
                    <select name="work_type" class="form-control select2bs4" required>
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
                    <label class="form-label">Work Field Wants to Engage <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="work_field" class="form-control" placeholder="e.g. Agriculture, Trade..." required>
                  </div>
                </div>
                <div class="form-row-1">
                  <label class="form-label">Current Job Status</label>
                  <input type="text" name="c_jobStatus" class="form-control" placeholder="e.g. Employed, Self-employed...">
                </div>
              </div>

            </div><!-- end modal-body-scroll -->

            <!-- Footer Navigation -->
            <div class="modal-footer-nav">
              <button type="button" class="btn-step btn-step-prev" id="btnPrev" onclick="stepNav(-1)" style="display:none;">
                <i class="fas fa-arrow-left"></i> Previous
              </button>
              <div class="step-progress-text" id="stepProgressText">Step 1 of 4</div>
              <div style="display:flex;gap:10px;align-items:center;">
                <button type="button" class="btn-step btn-step-next" id="btnNext" onclick="stepNav(1)">
                  Next <i class="fas fa-arrow-right"></i>
                </button>
                <button type="submit" name="submitf" class="btn-step btn-step-submit" id="btnSubmit" style="display:none;">
                  <i class="fas fa-user-check"></i> Register Farmer
                </button>
              </div>
            </div>
          </form>

        </div><!-- .reg-modal-box -->
      </div><!-- .reg-modal-backdrop -->
    </section>
  </div>

  <?php include("includes/footer.php"); ?>
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../assets/plugins/inputmask/jquery.inputmask.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script src="../dist/js/demo.js"></script>
<script>
  $(function () {
    $('.select2bs4').select2({ theme: 'bootstrap4' });
    $('[data-mask]').inputmask();
  });

  var currentStep = 1;
  var totalSteps = 4;

  function gotoStep(n) {
    document.querySelector('.step-pane.active').classList.remove('active');
    document.getElementById('pane' + n).classList.add('active');
    // update pills
    for (var i = 1; i <= totalSteps; i++) {
      var pill = document.getElementById('sp' + i);
      pill.classList.remove('active', 'completed');
      if (i < n) pill.classList.add('completed');
      else if (i === n) pill.classList.add('active');
    }
    // connectors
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

  function countSpaces() {
    var val = document.getElementById('firstname').value;
    var spaces = (val.match(/ /g) || []).length;
    var fEl = document.getElementById('f');
    var inp = document.getElementById('firstname');
    if (spaces < 2) {
      inp.style.borderColor = '#ef4444';
      fEl.innerHTML = spaces === 0 ? 'Enter First Name!' : spaces === 1 ? 'Enter Middle Name' : 'Enter Last Name';
    } else {
      inp.style.borderColor = '#10b981';
      fEl.innerHTML = '';
    }
  }

  function psubcity() {
    var val = document.getElementById('p_subcity').value;
    var el = document.getElementById('demo');
    if (val.length > 3) {
      el.innerHTML = '✓ Valid subcity'; el.style.color = 'var(--success)';
    } else {
      el.innerHTML = 'Must be more than 3 characters'; el.style.color = 'var(--danger)';
    }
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
<?php } ?>