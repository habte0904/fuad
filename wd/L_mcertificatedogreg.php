<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg = "";
$successmsg = "";
$fillmessage = "";
$uid = $_SESSION['id'] ?? '';
$uniqueDogID = "";

if (strlen($_SESSION['wadmin']) == 0) {
    header('location:../index.php');
    exit;
} else {

    // Fetch user woreda & subcity info
    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id = $ns['woreda_id'] ?? '';
    $subcity_id = $ns['workplace'] ?? '';

    $wna = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id = '$subcity_id'");
    $s = mysqli_fetch_array($wna);
    $subcityname = $s['subcityname'] ?? '';

    $wna2 = mysqli_query($con, "SELECT woredaname FROM woreda WHERE id = '$woreda_id'");
    $s2 = mysqli_fetch_array($wna2);
    $woredaname = $s2['woredaname'] ?? '';

    // ==================================================================
    // Form Submission Processing
    // ==================================================================
    if (isset($_POST['nextPage'])) {

        $structure = $con->real_escape_string(trim($_POST['structure'] ?? ''));
        $RegisteredStatus = $con->real_escape_string(trim($_POST['RegisteredStatus'] ?? 'LS'));
        
        $familyn1 = $con->real_escape_string(trim($_POST['familyn1'] ?? ''));
        $familyn2 = $con->real_escape_string(trim($_POST['familyn2'] ?? ''));
        $familyn3 = $con->real_escape_string(trim($_POST['familyn3'] ?? ''));
        $assoc    = $con->real_escape_string(trim($_POST['assoc'] ?? ''));
        $assoc1   = $con->real_escape_string(trim($_POST['assoc1'] ?? ''));
        $diff     = $con->real_escape_string(trim($_POST['diff'] ?? ''));

        $orgn     = $con->real_escape_string(trim($_POST['orgn'] ?? ''));
        $orgname  = $con->real_escape_string(trim($_POST['orgname'] ?? ''));

        $dname    = $con->real_escape_string(trim($_POST['dname'] ?? ''));
        $gender   = $con->real_escape_string(trim($_POST['gender'] ?? 'ወንድ'));
        $age      = intval($_POST['age'] ?? 0);
        $dg1      = trim($_POST['dg1'] ?? '0');
        $dg2      = trim($_POST['dg2'] ?? '0');
        $dfnumber = $con->real_escape_string(trim($_POST['dfnumber'] ?? ''));
        $dcolor   = $con->real_escape_string(trim($_POST['dcolor'] ?? ''));
        $date     = $con->real_escape_string(trim($_POST['date'] ?? date('Y-m-d')));

        // Basic validations
        if (empty($structure)) {
            $errormsg = "እባክዎ የውሻ ባለቤት አደረጃጀት ይምረጡ (Please select owner structure)!";
        } elseif (!is_numeric($dg1) || !is_numeric($dg2)) {
            $errormsg = "የአገር ውስጥና የውጪ ውሾች ብዛት ቁጥር መሆን አለበት (Quantities must be numbers)!";
        } elseif (empty($date)) {
            $errormsg = "የምዝገባ ቀን ያስፈልጋል (Registration date is required)!";
        } else {

            $familyname = "";
            $companyName = "";

            if ($structure == "በግል") {
                if ($RegisteredStatus == "የአርሶ አደር ቤተሰብ") {
                    $familyname = $familyn1;
                    $st_f = mysqli_query($con, "SELECT reg_code_no FROM farmerfamilydb WHERE reg_code_no='$familyname'");
                    $ns_f = mysqli_fetch_array($st_f);
                    $companyName = $ns_f['reg_code_no'] ?? '';
                } elseif ($RegisteredStatus == "አርሶ አደር") {
                    $familyname = $familyn2;
                    $st_f = mysqli_query($con, "SELECT reg_code_no FROM farmersdb WHERE reg_code_no='$familyname'");
                    $ns_f = mysqli_fetch_array($st_f);
                    $companyName = $ns_f['reg_code_no'] ?? '';
                } else {
                    // LS default
                    $RegisteredStatus = "LS";
                    $familyname = $familyn3;
                    $st_f = mysqli_query($con, "SELECT reg_code_no FROM l_userinformation WHERE reg_code_no='$familyname'");
                    $ns_f = mysqli_fetch_array($st_f);
                    $companyName = $ns_f['reg_code_no'] ?? '';
                }
            } elseif ($structure == "የማህበር") {
                $familyname = $assoc;
                $RegisteredStatus = ($diff == "FA") ? "FA" : "LS";
            } elseif ($structure == "በተቋም") {
                $familyname = $assoc1;
                $RegisteredStatus = ($diff == "INS") ? "INS" : "LS";
            }

            if (empty($familyname)) {
                $errormsg = "እባክዎ የባለቤቱን / ማህበሩን / ተቋሙን ስም ይምረጡ (Please select owner/association/institution)!";
            } else {
                // Check 3-month duplicate registration
                $chk_sql = mysqli_query($con, "SELECT created_at FROM l_certificate_dog_registration WHERE member_id = '$familyname' AND created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)");
                if ($chk_sql && mysqli_num_rows($chk_sql) > 0) {
                    $codv = mysqli_fetch_array($chk_sql);
                    $cod = $codv['created_at'];
                    $errormsg = "ይህ ተመዝጋቢ በ $cod ላይ ተመዝግቧል። እባክዎ ቀጣዩ የምዝገባ ጊዜ እስኪደርስ ይጠብቁ (Already registered within the last 3 months).";
                } else {
                    function generateUniqueDogID($memberid) {
                        return "LS0DC0" . $memberid;
                    }

                    $dg1_esc = $con->real_escape_string($dg1);
                    $dg2_esc = $con->real_escape_string($dg2);

                    $sql = "INSERT INTO l_certificate_dog_registration (
                        registered_status, member_id, structure, orgn, orgname, 
                        domestic_quantity, outsiders_quantity, years, dname, gender, 
                        age, dfnumber, dcolor, subcity_id, woreda_id, users_id
                    ) VALUES (
                        '$RegisteredStatus', '$familyname', '$structure', '$orgn', '$orgname', 
                        '$dg1_esc', '$dg2_esc', '$date', '$dname', '$gender', 
                        '$age', '$dfnumber', '$dcolor', '$subcity_id', '$woreda_id', '$uid'
                    )";

                    if ($con->query($sql) === TRUE) {
                        $last_inserted_id = $con->insert_id;
                        $uniqueDogID = generateUniqueDogID($last_inserted_id);
                        $update_sql = "UPDATE l_certificate_dog_registration SET code = '$uniqueDogID' WHERE id = $last_inserted_id";

                        if ($con->query($update_sql) === TRUE) {
                            $successmsg = "የውሻ ምዝገባው በተሳካ ሁኔታ ተጠናቋል። የተመደበ መለያ ኮድ: " . $uniqueDogID;
                        } else {
                            $errormsg = "ስህተት ተከስቷል (Error updating code): " . $con->error;
                        }
                    } else {
                        $errormsg = "መረጃውን ማስገባት አልተቻለም (Insert error): " . $con->error;
                    }
                }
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
  <title>የውሻ ምዝገባ ሰርተፊኬት ቅጽ | AAFUAMIS</title>
  <meta name="description" content="የውሻ ምዝገባ በማካሄድ ሰርተፊኬት የሚፈልጉ አካላት መመዝገቢያ ቅጽ">
  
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
      min-height: 520px;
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
    .hero-title-area .sub { margin-top: 4px; font-size: 13px; color: rgba(255,255,255,0.85); display: flex; align-items: center; gap: 8px; }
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
    .step-connector { flex: 0 0 50px; height: 2px; background: var(--border-color); border-radius: 2px; }
    .step-connector.done { background: var(--success); }

    /* Modal Body Scroll */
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

    /* Form Controls */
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
      border: none; transition: all 0.2s ease; text-decoration: none !important;
    }
    .btn-step-prev { background: #f1f5f9; color: var(--text-main); }
    .btn-step-prev:hover { background: #e2e8f0; color: var(--text-main); }
    .btn-step-next { background: var(--primary); color: #fff; }
    .btn-step-next:hover { background: var(--primary-dark); color: #fff; transform: translateX(2px); }
    .btn-step-submit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: 0 4px 15px rgba(0,135,133,0.3); }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(0,135,133,0.4); color: #fff; transform: translateY(-1px); }
    .step-progress-text { font-size: 13px; color: var(--text-muted); font-weight: 500; }

    /* Layout Grids */
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width: 768px) {
      .form-row-2, .form-row-3 { grid-template-columns: 1fr; }
      .wizard-steps-nav { padding: 10px 14px 0; }
      .step-pill { font-size: 12px; gap: 6px; }
      .step-connector { flex: 0 0 20px; }
    }

    .card-highlight-box {
      background: #f8fafc;
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 16px 20px;
      margin-bottom: 20px;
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
          <div class="col-sm-6">
            <h1 style="font-size:1.5rem; font-weight:700; color:#1e293b;">የውሻ ምዝገባ ሰርተፊኬት ቅጽ</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="L_viewmcertificatedogreg.php">Dog Certificates</a></li>
              <li class="breadcrumb-item active">New Registration</li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <!-- Modal Backdrop Container -->
      <div class="reg-modal-backdrop">
        <div class="reg-modal-box">

          <!-- Hero Header -->
          <div class="modal-hero-header">
            <div class="hero-meta">
              <div class="hero-avatar">
                <i class="fas fa-dog"></i>
              </div>
              <div class="hero-title-area">
                <h4>የውሻ ምዝገባ ሰርተፊኬት ቅጽ</h4>
                <div class="sub">
                  <span><i class="fas fa-certificate"></i> Dog Registration Certificate</span>
                  <?php if (!empty($woredaname)): ?>
                    <span style="opacity:0.6;">|</span>
                    <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($subcityname) ?> (Woreda <?= htmlspecialchars($woredaname) ?>)</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <a href="L_viewmcertificatedogreg.php" class="modal-close-btn" title="View Records List">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Step Navigator -->
          <div class="wizard-steps-nav">
            <div class="step-pill active" id="sp1" onclick="gotoStep(1)">
              <div class="step-num">1</div> የባለቤት መረጃ (Owner)
            </div>
            <div class="step-connector" id="sc1"></div>
            <div class="step-pill" id="sp2" onclick="gotoStep(2)">
              <div class="step-num">2</div> አገልግሎት ሰጪ ተቋም (Service)
            </div>
            <div class="step-connector" id="sc2"></div>
            <div class="step-pill" id="sp3" onclick="gotoStep(3)">
              <div class="step-num">3</div> የውሻ ዝርዝር (Dog Details)
            </div>
          </div>

          <!-- Alerts Area -->
          <div style="padding: 0 32px; flex-shrink: 0;">
            <?php if ($successmsg): ?>
              <div class="reg-alert success" style="margin-top:16px;">
                <i class="fas fa-check-circle"></i>
                <div>
                  <strong>እንኳን ደስ አሎት!</strong> <?= htmlentities($successmsg) ?><br>
                  <div style="margin-top: 10px; display:flex; gap:10px;">
                    <a href="L_viewmcertificatedogreg.php" 
                       style="display:inline-flex; align-items:center; gap:6px; background:var(--success); color:#fff; padding:6px 14px; border-radius:6px; text-decoration:none; font-size:13px; font-weight:600;">
                      <i class="fas fa-list"></i> የተመዘገቡ መረጃዎችን ይመልከቱ
                    </a>
                    <a href="L_mcertificatedogreg.php" 
                       style="display:inline-flex; align-items:center; gap:6px; background:#fff; color:var(--success); border:1px solid var(--success); padding:6px 14px; border-radius:6px; text-decoration:none; font-size:13px; font-weight:600;">
                      <i class="fas fa-plus"></i> አዲስ ውሻ ይመዝግቡ
                    </a>
                  </div>
                </div>
              </div>
            <?php elseif ($errormsg): ?>
              <div class="reg-alert error" style="margin-top:16px;">
                <i class="fas fa-exclamation-triangle"></i>
                <div><strong>ስህተት:</strong> <?= htmlentities($errormsg) ?></div>
              </div>
            <?php endif; ?>
          </div>

          <!-- Form Area -->
          <form action="L_mcertificatedogreg.php" method="POST" id="regDogForm"
                style="display:flex; flex-direction:column; flex:1; min-height:0; overflow:hidden;">
            
            <input type="hidden" name="diff" value="INS">

            <div class="modal-body-scroll">

              <!-- STEP 1: Owner & Structure Information -->
              <div class="step-pane active" id="pane1">
                <div class="pane-section-title">
                  <i class="fas fa-user-tag"></i> 1. የውሻ ባለቤትና አደረጃጀት መረጃ (Owner & Structure)
                </div>

                <div class="card-highlight-box">
                  <div class="form-row-2">
                    <div>
                      <label class="form-label">የውሻ ባለቤት አደረጃጀት <span style="color:var(--danger)">*</span></label>
                      <select name="structure" class="form-control select2bs4" id="ca0" onchange="lca()" required>
                        <option value="">-- አደረጃጀት ይምረጡ --</option>
                        <option value="በግል" selected>በግል (Individual)</option>
                        <option value="የማህበር">የማህበር (Association)</option>
                        <option value="በተቋም">በተቋም (Institution)</option>
                      </select>
                      <div class="field-hint">የውሻውን ባለቤት ዓይነት ይምረጡ</div>
                    </div>

                    <!-- Individual: Registered Status -->
                    <div id="def0">
                      <label class="form-label">የተመዝጋቢው ምድብ <span style="color:var(--danger)">*</span></label>
                      <select name="RegisteredStatus" id="status" class="form-control select2bs4" onchange="abWork()">
                        <option value="LS" selected>ከተማ ግብርና ተጠቃሚ (Registered here)</option>
                        <option value="አርሶ አደር">አርሶ አደር (Farmer)</option>
                        <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ (Farmer Family)</option>
                      </select>
                      <div class="field-hint">የግለሰቡን የምዝገባ ምድብ ይምረጡ</div>
                    </div>
                  </div>

                  <!-- Individual Beneficiary: LS -->
                  <div class="form-row-1" id="defl">
                    <label class="form-label">የባለቤቱ ስም (ከከተማ ግብርና ተጠቃሚዎች) <span style="color:var(--danger)">*</span></label>
                    <select name="familyn3" class="form-control select2bs4" style="width: 100%;">
                      <option value="">-- ተጠቃሚ ይምረጡ --</option>
                      <?php
                      $quey = mysqli_query($con, "SELECT reg_code_no, fullname FROM l_userinformation WHERE woreda_id='$woreda_id' ORDER BY id DESC");
                      while ($rows = mysqli_fetch_array($quey)) {
                      ?>
                        <option value="<?= htmlentities($rows['reg_code_no']) ?>">
                          <?= htmlentities($rows['reg_code_no']) ?>: <?= htmlentities($rows['fullname']) ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>

                  <!-- Individual Beneficiary: Farmer -->
                  <div class="form-row-1" id="farmer" style="display:none;">
                    <label class="form-label">የአርሶ አደር ስም <span style="color:var(--danger)">*</span></label>
                    <select name="familyn2" class="form-control select2bs4" id="farmer2" style="width: 100%;">
                      <option value="">-- አርሶ አደር ይምረጡ --</option>
                      <?php
                      $quey = mysqli_query($con, "SELECT reg_code_no, fullname FROM farmersdb WHERE woreda_id='$woreda_id' AND farmerStatus='live' ORDER BY id DESC");
                      while ($rows = mysqli_fetch_array($quey)) {
                      ?>
                        <option value="<?= htmlentities($rows['reg_code_no']) ?>">
                          <?= htmlentities($rows['reg_code_no']) ?>: <?= htmlentities($rows['fullname']) ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>

                  <!-- Individual Beneficiary: Farmer Family -->
                  <div class="form-row-1" id="family" style="display:none;">
                    <label class="form-label">የአርሶ አደር ቤተሰብ ስም <span style="color:var(--danger)">*</span></label>
                    <select name="familyn1" class="form-control select2bs4" style="width: 100%;">
                      <option value="">-- ቤተሰብ ይምረጡ --</option>
                      <?php
                      $qu = mysqli_query($con, "SELECT reg_code_no, fullname FROM farmerfamilydb WHERE woreda_id='$woreda_id' ORDER BY id DESC");
                      while ($rws = mysqli_fetch_array($qu)) {
                      ?>
                        <option value="<?= htmlentities($rws['reg_code_no']) ?>">
                          <?= htmlentities($rws['reg_code_no']) ?>: <?= htmlentities($rws['fullname']) ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>

                  <!-- Association dropdown -->
                  <div class="form-row-1" id="ca1" style="display:none;">
                    <label class="form-label">የማህበር ስም ዝርዝር <span style="color:var(--danger)">*</span></label>
                    <select name="assoc" class="form-control select2bs4" style="width: 100%;">
                      <option value="">-- ማህበር ይምረጡ --</option>
                      <?php
                      $quey = mysqli_query($con, "SELECT id, code, association_name FROM l_association WHERE woreda_id='$woreda_id' ORDER BY id DESC");
                      while ($rows = mysqli_fetch_array($quey)) {
                      ?>
                        <option value="<?= htmlentities($rows['id']) ?>">
                          <?= htmlentities($rows['code']) ?>: <?= htmlentities($rows['association_name']) ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>

                  <!-- Institution dropdown -->
                  <div class="form-row-1" id="ca1org" style="display:none;">
                    <label class="form-label">የተቋም ስም <span style="color:var(--danger)">*</span></label>
                    <select name="assoc1" class="form-control select2bs4" style="width: 100%;">
                      <option value="">-- ተቋም ይምረጡ --</option>
                      <?php
                      $quey = mysqli_query($con, "SELECT code, institution_type, institution_name FROM l_institution WHERE woreda_id='$woreda_id' ORDER BY id DESC");
                      while ($rows = mysqli_fetch_array($quey)) {
                      ?>
                        <option value="<?= htmlentities($rows['code']) ?>">
                          <?= htmlentities($rows['institution_type']) ?>: <?= htmlentities($rows['institution_name']) ?>
                        </option>
                      <?php } ?>
                    </select>
                  </div>

                </div>
              </div>

              <!-- STEP 2: Service Provider Information -->
              <div class="step-pane" id="pane2">
                <div class="pane-section-title">
                  <i class="fas fa-hospital-alt"></i> 2. አገልግሎት ሰጪ ተቋም (Service Provider Institution)
                </div>

                <div class="card-highlight-box">
                  <div class="form-row-2">
                    <div>
                      <label class="form-label">የተቋም ዓይነት (Institution Type)</label>
                      <select name="orgn" class="form-control select2bs4" style="width: 100%;">
                        <option value="">-- ዓይነት ይምረጡ --</option>
                        <option value="የመንግስት">የመንግስት (Government)</option>
                        <option value="የግል">የግል (Private)</option>
                      </select>
                      <div class="field-hint">ህክምና ወይም ሰርተፊኬት የሰጠው ተቋም አይነት</div>
                    </div>

                    <div>
                      <label class="form-label">የተቋም ስም (Institution Name)</label>
                      <div class="input-with-icon">
                        <i class="fas fa-building fi"></i>
                        <input type="text" name="orgname" id="orgname" class="form-control" placeholder="ምሳሌ፡ አቃቂ ቃሊቲ የእንስሳት ጤና ኬላ">
                      </div>
                      <div class="field-hint">አገልግሎቱን የሰጠው ተቋም መጠሪያ</div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- STEP 3: Dog Details & Registration -->
              <div class="step-pane" id="pane3">
                <div class="pane-section-title">
                  <i class="fas fa-paw"></i> 3. የውሻ ዝርዝር መረጃና ምዝገባ (Dog Details & Identification)
                </div>

                <div class="form-row-3">
                  <div>
                    <label class="form-label">የውሻው ሥም (Dog Name)</label>
                    <div class="input-with-icon">
                      <i class="fas fa-tag fi"></i>
                      <input type="text" name="dname" class="form-control" placeholder="ምሳሌ፡ ሮኪ">
                    </div>
                  </div>

                  <div>
                    <label class="form-label">ጾታ (Gender) <span style="color:var(--danger)">*</span></label>
                    <select name="gender" class="form-control select2bs4" style="width: 100%;">
                      <option value="ወንድ" selected>ወንድ (Male)</option>
                      <option value="ሴት">ሴት (Female)</option>
                    </select>
                  </div>

                  <div>
                    <label class="form-label">ዕድሜ (Age in Years)</label>
                    <div class="input-with-icon">
                      <i class="fas fa-birthday-cake fi"></i>
                      <input type="number" name="age" id="age" min="0" max="30" class="form-control" placeholder="ምሳሌ፡ 2">
                    </div>
                  </div>
                </div>

                <div class="form-row-3">
                  <div>
                    <label class="form-label">ቀለም / መልክ (Color / Appearance)</label>
                    <div class="input-with-icon">
                      <i class="fas fa-palette fi"></i>
                      <input type="text" name="dcolor" class="form-control" placeholder="ምሳሌ፡ ቡናማ፣ ጥቁር">
                    </div>
                  </div>

                  <div>
                    <label class="form-label">መለያ ኮድ (የቁጥር ሰሌዳ) <span style="color:var(--danger)">*</span></label>
                    <div class="input-with-icon">
                      <i class="fas fa-id-badge fi"></i>
                      <input type="text" name="dfnumber" id="dfnumber" class="form-control" placeholder="ምሳሌ፡ DG-00421" required>
                    </div>
                    <div class="field-hint">የውሻው መለያ የሰሌዳ ወይም የኮድ ቁጥር</div>
                  </div>

                  <div>
                    <label class="form-label">የምዝገባ ቀን (Registration Date) <span style="color:var(--danger)">*</span></label>
                    <div class="input-with-icon">
                      <i class="fas fa-calendar-alt fi"></i>
                      <input type="date" name="date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                  </div>
                </div>

                <div class="pane-section-title" style="margin-top:24px;">
                  <i class="fas fa-calculator"></i> የውሾች ብዛት (Counts)
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">የአገር ውስጥ ውሻ ብዛት (Domestic Quantity) <span style="color:var(--danger)">*</span></label>
                    <div class="input-with-icon">
                      <i class="fas fa-sort-numeric-up fi"></i>
                      <input type="number" name="dg1" id="dg1" min="0" class="form-control" value="0" required>
                    </div>
                    <div class="field-hint">የአገር ውስጥ ዝርያ ውሾች ብዛት</div>
                  </div>

                  <div>
                    <label class="form-label">የውጪ ዝርያ ውሻ ብዛት (Outsider Quantity) <span style="color:var(--danger)">*</span></label>
                    <div class="input-with-icon">
                      <i class="fas fa-sort-numeric-up fi"></i>
                      <input type="number" name="dg2" id="dg2" min="0" class="form-control" value="0" required>
                    </div>
                    <div class="field-hint">የውጪ / ድቅል ዝርያ ውሾች ብዛት</div>
                  </div>
                </div>

              </div>

            </div>

            <!-- Modal Footer Nav -->
            <div class="modal-footer-nav">
              <div>
                <button type="button" class="btn-step btn-step-prev" id="btnPrev" onclick="stepNav(-1)" style="display:none;">
                  <i class="fas fa-arrow-left"></i> ወደ ኋላ (Back)
                </button>
              </div>
              <div class="step-progress-text" id="stepProgressText">
                Step 1 of 3
              </div>
              <div>
                <button type="button" class="btn-step btn-step-next" id="btnNext" onclick="stepNav(1)">
                  ቀጣይ (Next) <i class="fas fa-arrow-right"></i>
                </button>
                <button type="submit" name="nextPage" class="btn-step btn-step-submit" id="btnSubmit" style="display:none;">
                  <i class="fas fa-check-circle"></i> መረጃውን መዝግብ (Submit)
                </button>
              </div>
            </div>

          </form>

        </div>
      </div>
    </section>
  </div>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>

<script>
  $(function () {
    $('.select2bs4').select2({
      theme: 'bootstrap4',
      width: '100%'
    });
  });

  // Dynamic Structure Switcher
  function lca() {
    var ca0 = document.getElementById("ca0").value;
    var ca1 = document.getElementById("ca1");
    var ca1org = document.getElementById("ca1org");
    var def0 = document.getElementById("def0");
    var defl = document.getElementById("defl");
    var farmer = document.getElementById("farmer");
    var family = document.getElementById("family");

    if (ca0 === "የማህበር") {
      ca1.style.display = 'block';
      ca1org.style.display = 'none';
      def0.style.display = 'none';
      defl.style.display = 'none';
      farmer.style.display = 'none';
      family.style.display = 'none';
    } else if (ca0 === "በተቋም") {
      ca1.style.display = 'none';
      ca1org.style.display = 'block';
      def0.style.display = 'none';
      defl.style.display = 'none';
      farmer.style.display = 'none';
      family.style.display = 'none';
    } else { // በግል
      ca1.style.display = 'none';
      ca1org.style.display = 'none';
      def0.style.display = 'block';
      abWork();
    }
  }

  // Dynamic Individual Status Switcher
  function abWork() {
    var works = document.getElementById("status").value;
    var defl = document.getElementById("defl");
    var farmer = document.getElementById("farmer");
    var family = document.getElementById("family");

    if (works === "አርሶ አደር") {
      defl.style.display = 'none';
      farmer.style.display = 'block';
      family.style.display = 'none';
    } else if (works === "የአርሶ አደር ቤተሰብ") {
      defl.style.display = 'none';
      farmer.style.display = 'none';
      family.style.display = 'block';
    } else { // LS
      defl.style.display = 'block';
      farmer.style.display = 'none';
      family.style.display = 'none';
    }
  }

  // Stepper Wizard Logic
  var currentStep = 1;
  var totalSteps = 3;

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

  // Initialize
  lca();
  updateNav();
</script>
</body>
</html>