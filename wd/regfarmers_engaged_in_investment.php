<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
include('../database/includes/config.php');

$errormsg           = "";
$successmsg         = "";
$uid                = $_SESSION['id'] ?? '';
$unclaimed_k        = 0;
$count              = 0;
$familyn2           = '';
$RegisteredStatus   = 'አርሶ አደር';
$sector_engaged_in  = '';
$year_started_work  = '';
$land_area          = '';
$with_map           = '';
$registered_capital = '';
$investment_status  = '';
$phone              = '';

if (empty($_SESSION['wadmin']) || empty($uid)) {
    header('location:../index.php');
    exit;
} else {
    $st = mysqli_query($con, "SELECT woreda_id, workplace FROM users WHERE id='$uid' LIMIT 1");
    $ns = mysqli_fetch_array($st);
    $woreda_id  = $ns['woreda_id']  ?? '';
    $subcity_id = $ns['workplace']  ?? '';

    if (isset($_POST['nextPage'])) {
        $familyn2           = trim($_POST['familyn2'] ?? '');
        $RegisteredStatus   = 'አርሶ አደር'; // Only farmers
        $sector_engaged_in  = trim($_POST['sector_engaged_in'] ?? '');
        $year_started_work  = trim($_POST['year_started_work'] ?? '');
        $land_area_raw      = trim($_POST['land_area'] ?? '');
        $land_area          = is_numeric($land_area_raw) ? (float)$land_area_raw : 0;
        $with_map           = trim($_POST['with_map'] ?? '');
        $registered_capital = trim($_POST['registered_capital'] ?? '');
        $investment_status  = trim($_POST['investment_status'] ?? '');
        $phone              = trim($_POST['phone'] ?? '');
        $familyname         = $familyn2;

        if (!empty($familyname)) {
            $st2 = mysqli_query($con, "SELECT * FROM farmersdb WHERE id='$familyname' LIMIT 1");
            $ns2 = mysqli_fetch_array($st2);
            $uncl1 = mysqli_query($con, "SELECT land_area FROM farmer_unclaimed_possession WHERE farmer_id='$familyname'");
            while ($rc = mysqli_fetch_array($uncl1)) { 
                $land_val = is_numeric($rc['land_area']) ? (float)$rc['land_area'] : 0;
                $unclaimed_k += $land_val; 
            }
            $uncl2 = mysqli_query($con, "SELECT land_area FROM farmers_engaged_in_investment WHERE family_id='$familyname' AND registered_status='አርሶ አደር'");
            while ($rca = mysqli_fetch_array($uncl2)) { 
                $inv_val = is_numeric($rca['land_area']) ? (float)$rca['land_area'] : 0;
                $count += $inv_val; 
            }
            $count = $unclaimed_k - $count;
        }

        if (!empty($familyname) && !empty($sector_engaged_in) && !empty($registered_capital)) {
            if ($unclaimed_k > 0 && $unclaimed_k < $land_area) {
                $errormsg = "Sorry! Available unclaimed land area = " . number_format($unclaimed_k, 2) . " sq.m, but requested investment area = " . number_format($land_area, 2) . " sq.m";
            } elseif ($unclaimed_k > 0 && ($count < $land_area || $count <= 0)) {
                $errormsg = "Sorry! Free land area available without investment = " . number_format($count, 2) . " sq.m";
            } else {
                $sec_esc = mysqli_real_escape_string($con, $sector_engaged_in);
                $yr_esc  = mysqli_real_escape_string($con, $year_started_work);
                $map_esc = mysqli_real_escape_string($con, $with_map);
                $cap_esc = mysqli_real_escape_string($con, $registered_capital);
                $inv_esc = mysqli_real_escape_string($con, $investment_status);
                $ph_esc  = mysqli_real_escape_string($con, $phone);

                $ins = "INSERT INTO farmers_engaged_in_investment
                    (family_id,registered_status,sector_engaged_in,year_started_work,land_area,with_map,registered_capital,investment_status,phone,subcity_id,woreda_id,users_id)
                    VALUES ('$familyname','$RegisteredStatus','$sec_esc','$yr_esc','$land_area','$map_esc','$cap_esc','$inv_esc','$ph_esc','$subcity_id','$woreda_id','$uid')";
                if ($con->query($ins) === TRUE) {
                    $successmsg = "Farmer investment record registered successfully!";
                    $familyn2 = '';
                } else {
                    $errormsg = "Error: " . $con->error;
                }
            }
        } else {
            $errormsg = "Please fill in all required fields (Farmer, Sector, and Registered Capital)!";
        }
    }

    // Fetch farmers with Woreda-scoping
    $woreda_u = (int)$woreda_id;
    if ($woreda_u > 0) {
        $farmerList = mysqli_query($con, "SELECT id, fullname, reg_code_no, p_phone_no FROM farmersdb WHERE woreda_id='$woreda_u' OR users_id='$uid' ORDER BY fullname ASC");
    } else {
        $farmerList = mysqli_query($con, "SELECT id, fullname, reg_code_no, p_phone_no FROM farmersdb WHERE users_id='$uid' ORDER BY fullname ASC");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Farmers Engaged in Investment | FUADIMS</title>
  <meta name="description" content="Register farmers investing on their own agricultural property.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
      --shadow-modal: 0 25px 50px -12px rgba(15,23,42,0.25);
    }
    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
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
      height: 90vh; max-height: 880px; min-height: 480px;
      animation: modalFadeIn 0.3s cubic-bezier(0.16,1,0.3,1) forwards;
      overflow: hidden; position: relative;
    }
    @keyframes modalFadeIn {
      from { opacity:0; transform:translateY(24px) scale(0.97); }
      to   { opacity:1; transform:translateY(0) scale(1); }
    }
    .modal-hero-header {
      background: linear-gradient(135deg, #008785 0%, #005655 100%);
      color: #fff; padding: 22px 28px 18px;
      display: flex; align-items: center; justify-content: space-between;
      border-bottom: 1px solid rgba(255,255,255,0.1); flex-shrink: 0;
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
    .modal-body-scroll {
      overflow-y: auto; overflow-x: hidden;
      flex: 1; min-height: 0;
      padding: 28px 32px 20px;
      scroll-behavior: smooth;
    }
    .modal-body-scroll::-webkit-scrollbar { width: 8px; }
    .modal-body-scroll::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 4px; }
    .modal-body-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    .modal-body-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    
    /* Select2 full-width styling */
    .select2-container {
      width: 100% !important;
      z-index: 1060 !important;
    }
    .select2-container .select2-selection--single {
      height: 44px !important;
      display: flex !important;
      align-items: center !important;
      border-radius: var(--radius-md) !important;
      border: 1.5px solid var(--border-color) !important;
      font-size: 14px !important;
    }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
      line-height: 40px !important;
      padding-left: 12px !important;
      color: var(--text-main) !important;
      font-weight: 500;
    }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
      height: 42px !important;
      right: 10px !important;
    }

    .step-pane { display: none; animation: paneIn 0.25s ease forwards; }
    .step-pane.active { display: block; }
    @keyframes paneIn {
      from { opacity:0; transform:translateX(16px); }
      to   { opacity:1; transform:translateX(0); }
    }
    .pane-section-title {
      font-size: 15px; font-weight: 700; color: var(--text-main);
      margin: 0 0 20px; padding-bottom: 10px;
      border-bottom: 2px solid var(--primary-light);
      display: flex; align-items: center; gap: 10px;
    }
    .pane-section-title i {
      width: 32px; height: 32px;
      background: var(--primary-light); color: var(--primary);
      border-radius: 8px; display: flex; align-items: center; justify-content: center;
      font-size: 14px;
    }
    .form-label { font-weight: 600; font-size: 13px; color: var(--text-muted); margin-bottom: 6px; }
    .form-control {
      border-radius: var(--radius-md) !important;
      border: 1.5px solid var(--border-color) !important;
      font-size: 14px !important; height: 44px !important;
      transition: all 0.2s ease;
    }
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(0,135,133,0.12) !important; }
    .field-hint { font-size: 11.5px; color: var(--text-muted); margin-top: 5px; }
    .reg-alert {
      border-radius: var(--radius-md); padding: 14px 18px;
      margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px;
      font-size: 14px; font-weight: 500;
    }
    .reg-alert.success { background: #d1fae5; border-left: 4px solid var(--success); color: #065f46; }
    .reg-alert.error   { background: #fee2e2; border-left: 4px solid var(--danger);  color: #991b1b; }
    .reg-alert i { font-size: 16px; margin-top: 1px; flex-shrink: 0; }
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
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width: 700px) { .form-row-2, .form-row-3 { grid-template-columns: 1fr; } }
    .info-banner {
      background: var(--primary-light); border-left: 4px solid var(--primary);
      border-radius: var(--radius-md); padding: 12px 16px; margin-bottom: 20px;
      font-size: 13px; color: var(--primary-dark); font-weight: 500;
      display: flex; align-items: flex-start; gap: 10px;
    }
    .info-banner i { margin-top: 2px; flex-shrink: 0; }
    .person-box {
      background: var(--bg-muted); border: 1.5px solid var(--border-color);
      border-radius: var(--radius-md); padding: 18px;
      margin-bottom: 18px;
    }
    .person-box-title { font-size: 12px; font-weight: 700; color: var(--text-muted); letter-spacing: .05em; text-transform: uppercase; margin-bottom: 14px; }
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
          <div class="col-sm-6"><h1>Farmers Engaged in Investment</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="viewfarmers_engaged_in_investment.php">Investments</a></li>
              <li class="breadcrumb-item active">Registration</li>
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
              <div class="hero-avatar"><i class="fas fa-seedling"></i></div>
              <div class="hero-title-area">
                <h4>Farmers Engaged in Investment</h4>
                <div class="sub">Register farmers investing on their own agricultural property</div>
              </div>
            </div>
            <a href="viewfarmers_engaged_in_investment.php" class="modal-close-btn" title="Back to Registry">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Step Navigator -->
          <div class="wizard-steps-nav">
            <div class="step-pill active" id="sp1" onclick="gotoStep(1)">
              <div class="step-num">1</div> Farmer &amp; Sector
            </div>
            <div class="step-connector" id="sc1"></div>
            <div class="step-pill" id="sp2" onclick="gotoStep(2)">
              <div class="step-num">2</div> Land &amp; Capital
            </div>
            <div class="step-connector" id="sc2"></div>
            <div class="step-pill" id="sp3" onclick="gotoStep(3)">
              <div class="step-num">3</div> Status &amp; Contact
            </div>
          </div>

          <!-- Alerts -->
          <div style="padding: 0 32px; flex-shrink: 0;" id="clientAlertBox">
            <?php if ($successmsg): ?>
            <div class="reg-alert success" style="margin-top:16px;">
              <i class="fas fa-check-circle"></i>
              <div><strong>Success!</strong> <?= htmlentities($successmsg) ?></div>
            </div>
            <?php elseif ($errormsg): ?>
            <div class="reg-alert error" style="margin-top:16px;">
              <i class="fas fa-exclamation-triangle"></i>
              <div><strong>Error:</strong> <?= htmlentities($errormsg) ?></div>
            </div>
            <?php endif; ?>
          </div>

          <!-- Form -->
          <form action="regfarmers_engaged_in_investment.php" method="POST" id="regForm"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <!-- STEP 1: Farmer & Sector -->
              <div class="step-pane active" id="pane1">
                <div class="pane-section-title">
                  <i class="fas fa-user-tie"></i> Registrant &amp; Investment Sector
                </div>
                <div class="info-banner">
                  <i class="fas fa-info-circle"></i>
                  Select the registered farmer and choose the investment sector to proceed. Fields marked <span style="color:var(--danger);font-weight:700;">*</span> are required.
                </div>

                <!-- Registrant Type: ONLY Farmers -->
                <div class="form-row-1">
                  <label class="form-label">የተመዝገቢዎች ሁኔታ (Registrant Type) <span style="color:var(--danger)">*</span></label>
                  <select name="RegisteredStatus" id="registeredStatus" class="form-control" style="font-weight:600;font-size:14px;background:#f8fafc;" readonly>
                    <option value="አርሶ አደር" selected>አርሶ አደር (Farmer)</option>
                  </select>
                  <div class="field-hint">Registrant type is restricted strictly to registered farmers</div>
                </div>

                <!-- Select Farmer Container -->
                <div class="person-box">
                  <div class="person-box-title">Select Registered Farmer (አርሶ አደር)</div>
                  <div class="form-group mb-0">
                    <label class="form-label">አርሶ አደር ይምረጡ (Choose Farmer) <span style="color:var(--danger)">*</span></label>
                    <select name="familyn2" id="farmerSelect" class="form-control select2bs4" style="width:100%;" required>
                      <option value="">-- Choose Farmer / አርሶ አደር ይምረጡ --</option>
                      <?php 
                      if ($farmerList) {
                        while ($rows = mysqli_fetch_assoc($farmerList)) {
                          $sel = ($familyn2 == $rows['id']) ? 'selected' : '';
                          $phone_val = htmlspecialchars($rows['p_phone_no'] ?? '', ENT_QUOTES);
                          $code_val = htmlspecialchars($rows['reg_code_no'] ?? 'N/A', ENT_QUOTES);
                          $name_val = htmlspecialchars($rows['fullname'] ?? '', ENT_QUOTES);
                          echo '<option value="' . htmlentities($rows['id']) . '" data-phone="' . $phone_val . '" ' . $sel . '>' . $name_val . ' (' . $code_val . ')</option>';
                        }
                      }
                      ?>
                    </select>
                    <div class="field-hint">Search by farmer name or registration code (e.g. FKW...)</div>
                  </div>
                </div>

                <div class="form-row-1">
                  <label class="form-label">የተሰማሩበት ዘርፍ (Investment Sector) <span style="color:var(--danger)">*</span></label>
                  <select name="sector_engaged_in" id="sectorEngagedIn" class="form-control select2bs4" style="width:100%;" required>
                    <option value="">-- Choose Sector --</option>
                    <option value="ከተማ ግብርና" <?= ($sector_engaged_in === 'ከተማ ግብርና') ? 'selected' : '' ?>>ከተማ ግብርና (Urban Agriculture)</option>
                    <option value="ንግድ" <?= ($sector_engaged_in === 'ንግድ') ? 'selected' : '' ?>>ንግድ (Trade / Commerce)</option>
                    <option value="ማንፋክቸሪንግ" <?= ($sector_engaged_in === 'ማንፋክቸሪንግ') ? 'selected' : '' ?>>ማንፋክቸሪንግ (Manufacturing)</option>
                    <option value="ኮንስትራክሽን" <?= ($sector_engaged_in === 'ኮንስትራክሽን') ? 'selected' : '' ?>>ኮንስትራክሽን (Construction)</option>
                    <option value="በአገልግሎት" <?= ($sector_engaged_in === 'በአገልግሎት') ? 'selected' : '' ?>>በአገልግሎት (Services)</option>
                    <option value="ማእድን ማውጣት" <?= ($sector_engaged_in === 'ማእድን ማውጣት') ? 'selected' : '' ?>>ማእድን ማውጣት (Mining)</option>
                  </select>
                </div>
              </div>

              <!-- STEP 2: Land & Capital -->
              <div class="step-pane" id="pane2">
                <div class="pane-section-title">
                  <i class="fas fa-map-marked-alt"></i> Land Area &amp; Capital Details
                </div>
                <div class="info-banner">
                  <i class="fas fa-info-circle"></i>
                  Enter land area details and registered capital. The investment land area must not exceed the farmer's available unclaimed possession.
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">ወደ ስራ የገቡበት ዓ.ም (Year Started)</label>
                    <input type="text" name="year_started_work" id="yearStartedWork" class="form-control" placeholder="e.g. 2016"
                           value="<?= htmlentities($year_started_work) ?>">
                    <div class="field-hint">Ethiopian calendar year</div>
                  </div>
                  <div>
                    <label class="form-label">የመሬት ስፋት (Land Area in sq.m) <span style="color:var(--danger)">*</span></label>
                    <input type="number" step="0.01" name="land_area" id="landAreaInput" class="form-control" placeholder="e.g. 500.00"
                           value="<?= htmlentities($land_area ? $land_area : '') ?>">
                    <div class="field-hint">Must be within available unclaimed land area</div>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">የመሬት ካርታ (Land Map Certificate)</label>
                    <select name="with_map" id="withMap" class="form-control select2bs4" style="width:100%;">
                      <option value="">-- Choose --</option>
                      <option value="ካርታ ያለው" <?= ($with_map === 'ካርታ ያለው') ? 'selected' : '' ?>>ካርታ ያለው (Has Map Certificate)</option>
                      <option value="ካርታ የሌለው" <?= ($with_map === 'ካርታ የሌለው') ? 'selected' : '' ?>>ካርታ የሌለው (No Map Certificate)</option>
                    </select>
                    <div class="field-hint">Whether a formal land map/certificate exists</div>
                  </div>
                  <div>
                    <label class="form-label">ያስመዘገቡት ካፒታል (Registered Capital ETB) <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="registered_capital" id="regCapitalInput" class="form-control" placeholder="e.g. 500,000"
                           value="<?= htmlentities($registered_capital) ?>">
                    <div class="field-hint">Amount registered as investment capital in ETB</div>
                  </div>
                </div>
              </div>

              <!-- STEP 3: Status & Contact -->
              <div class="step-pane" id="pane3">
                <div class="pane-section-title">
                  <i class="fas fa-chart-line"></i> Investment Status &amp; Contact
                </div>
                <div class="info-banner">
                  <i class="fas fa-info-circle"></i>
                  Provide the current investment operational status and contact phone number before submitting.
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">አሁን ያሉበት ደረጃ (Investment Status)</label>
                    <input type="text" name="investment_status" class="form-control" placeholder="e.g. Under construction, Fully operational..."
                           value="<?= htmlentities($investment_status) ?>">
                    <div class="field-hint">Current operational stage of the investment</div>
                  </div>
                  <div>
                    <label class="form-label">ስልክ ቁጥር (Phone Number)</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                      </div>
                      <input type="text" name="phone" id="inputPhone" class="form-control"
                             placeholder="09X-XXX-XXXX"
                             value="<?= htmlentities($phone) ?>">
                    </div>
                    <div class="field-hint">Primary contact phone number</div>
                  </div>
                </div>
              </div>

            </div><!-- end modal-body-scroll -->

            <!-- Footer Navigation -->
            <div class="modal-footer-nav">
              <button type="button" class="btn-step btn-step-prev" id="btnPrev" onclick="stepNav(-1)" style="display:none;">
                <i class="fas fa-arrow-left"></i> Previous
              </button>
              <div class="step-progress-text" id="stepProgressText">Step 1 of 3: Farmer &amp; Sector</div>
              <div style="display:flex;gap:10px;align-items:center;">
                <button type="button" class="btn-step btn-step-next" id="btnNext" onclick="stepNav(1)">
                  Next: Land &amp; Capital <i class="fas fa-arrow-right"></i>
                </button>
                <button type="submit" name="nextPage" class="btn-step btn-step-submit" id="btnSubmit" style="display:none;">
                  <i class="fas fa-seedling"></i> Submit Registration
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
<script>
  var currentStep = 1;
  var totalSteps  = 3;

  function showClientAlert(msg) {
    $('#clientAlertBox').html(
      '<div class="reg-alert error" style="margin-top:16px;">' +
      '<i class="fas fa-exclamation-triangle"></i>' +
      '<div><strong>Attention:</strong> ' + msg + '</div>' +
      '</div>'
    );
  }

  function clearClientAlert() {
    $('#clientAlertBox').empty();
  }

  function gotoStep(n) {
    // Validation when navigating forward from Step 1
    if (n > 1 && currentStep === 1) {
      if (!$('#farmerSelect').val()) {
        showClientAlert('Please choose a registered <strong>አርሶ አደር (Farmer)</strong> from the list.');
        $('#farmerSelect').select2('open');
        return;
      }
      if (!$('#sectorEngagedIn').val()) {
        showClientAlert('Please choose an <strong>የተሰማሩበት ዘርፍ (Investment Sector)</strong> before proceeding.');
        $('#sectorEngagedIn').select2('open');
        return;
      }
      clearClientAlert();
    }

    // Validation when navigating forward from Step 2
    if (n > 2 && currentStep === 2) {
      var land = parseFloat($('#landAreaInput').val()) || 0;
      var cap  = $('#regCapitalInput').val().trim();
      if (land <= 0) {
        showClientAlert('Please enter a valid <strong>የመሬት ስፋት (Land Area)</strong> in square meters.');
        $('#landAreaInput').focus();
        return;
      }
      if (!cap) {
        showClientAlert('Please enter the <strong>ያስመዘገቡት ካፒታል (Registered Capital)</strong> in ETB.');
        $('#regCapitalInput').focus();
        return;
      }
      clearClientAlert();
    }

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
    var sc = document.querySelector('.modal-body-scroll');
    if (sc) sc.scrollTop = 0;
  }

  function stepNav(dir) {
    var next = currentStep + dir;
    if (next < 1 || next > totalSteps) return;
    gotoStep(next);
  }

  function updateNav() {
    document.getElementById('btnPrev').style.display    = currentStep > 1            ? '' : 'none';
    document.getElementById('btnNext').style.display    = currentStep < totalSteps   ? '' : 'none';
    document.getElementById('btnSubmit').style.display  = currentStep === totalSteps ? '' : 'none';
    
    var stepTitles = ['Farmer & Sector', 'Land & Capital', 'Status & Contact'];
    var nextTitles = ['', 'Land & Capital', 'Status & Contact'];
    document.getElementById('stepProgressText').textContent = 'Step ' + currentStep + ' of ' + totalSteps + ': ' + stepTitles[currentStep - 1];
    if (currentStep < totalSteps) {
      document.getElementById('btnNext').innerHTML = 'Next: ' + nextTitles[currentStep] + ' <i class="fas fa-arrow-right"></i>';
    }
  }

  $(function () {
    // Initialize select2 elements
    $('.select2bs4').select2({
      theme: 'bootstrap4',
      width: '100%'
    });

    // Auto-fill phone when farmer selected
    $('#farmerSelect').on('change select2:select', function () {
      clearClientAlert();
      var opt = $(this).find(':selected');
      var phone = opt.data('phone');
      if (phone && !$('#inputPhone').val()) {
        $('#inputPhone').val(phone);
      }
    });

    $('#sectorEngagedIn').on('change select2:select', function () {
      clearClientAlert();
    });

    updateNav();
  });
</script>
</body>
</html>
