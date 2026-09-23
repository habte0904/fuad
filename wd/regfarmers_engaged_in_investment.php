<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg  = "";
$successmsg = "";
$uid = $_SESSION['id'];
$unclaimed_k = 0;
$count = 0;

if (strlen($_SESSION['wadmin']) == 0) {
    header('location:../index.php');
    exit;
} else {
    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id  = $ns['woreda_id']  ?? '';
    $subcity_id = $ns['workplace']  ?? '';

    if (isset($_POST['nextPage'])) {
        $familyn1           = $_POST['familyn1']           ?? '';
        $familyn2           = $_POST['familyn2']           ?? '';
        $RegisteredStatus   = $_POST['RegisteredStatus']   ?? '';
        $sector_engaged_in  = $_POST['sector_engaged_in']  ?? '';
        $year_started_work  = $_POST['year_started_work']  ?? '';
        $land_area          = $_POST['land_area']          ?? '';
        $with_map           = $_POST['with_map']           ?? '';
        $registered_capital = $_POST['registered_capital'] ?? '';
        $investment_status  = $_POST['investment_status']  ?? '';
        $phone              = $_POST['phone']              ?? '';
        $familyname = '';

        if ($RegisteredStatus == "የአርሶ አደር ቤተሰብ") {
            $familyname = $familyn1;
            $st2 = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE id='$familyname'");
            $ns2 = mysqli_fetch_array($st2);
            $farmerIDs = $ns2['farmers_id'];
            $uncl1 = mysqli_query($con, "SELECT * FROM farmer_unclaimed_possession WHERE farmer_id='$farmerIDs'");
            while ($rc = mysqli_fetch_array($uncl1)) { $unclaimed_k += $rc['land_area']; }
            $uncl2 = mysqli_query($con, "SELECT * FROM farmers_engaged_in_investment WHERE family_id='$farmerIDs' AND registered_status='$RegisteredStatus'");
            while ($rca = mysqli_fetch_array($uncl2)) { $count += $rca['land_area']; }
            $count = $unclaimed_k - $count;
        }
        if ($RegisteredStatus == "አርሶ አደር") {
            $familyname = $familyn2;
            $st2 = mysqli_query($con, "SELECT * FROM farmersdb WHERE id='$familyname'");
            $ns2 = mysqli_fetch_array($st2);
            $uncl1 = mysqli_query($con, "SELECT * FROM farmer_unclaimed_possession WHERE farmer_id='$familyname'");
            while ($rc = mysqli_fetch_array($uncl1)) { $unclaimed_k += $rc['land_area']; }
            $uncl2 = mysqli_query($con, "SELECT * FROM farmers_engaged_in_investment WHERE family_id='$familyname' AND registered_status='$RegisteredStatus'");
            while ($rca = mysqli_fetch_array($uncl2)) { $count += $rca['land_area']; }
            $count = $unclaimed_k - $count;
        }

        if (!empty($familyname) && !empty($sector_engaged_in) && !empty($registered_capital)) {
            if ($unclaimed_k < $land_area) {
                $errormsg = "Sorry! Unclaimed land area=" . $unclaimed_k . ", but requested investment area=" . $land_area;
            } else {
                if ($count >= $land_area && $count > 0) {
                    $ins = "INSERT INTO farmers_engaged_in_investment
                        (family_id,registered_status,sector_engaged_in,year_started_work,land_area,with_map,registered_capital,investment_status,phone,subcity_id,woreda_id,users_id)
                        VALUES ('$familyname','$RegisteredStatus','$sector_engaged_in','$year_started_work','$land_area','$with_map','$registered_capital','$investment_status','$phone','$subcity_id','$woreda_id','$uid')";
                    if ($con->query($ins) === TRUE) {
                        $successmsg = "Farmer investment record registered successfully!";
                    } else {
                        $errormsg = "Error: " . $con->error;
                    }
                } else {
                    $errormsg = "Sorry! Free land area available without investment = " . $count;
                }
            }
        } else {
            $errormsg = "Please fill in all required fields!";
        }
    }

    // Fetch lists for dropdowns
    $stUser = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $nsUser = mysqli_fetch_array($stUser);
    $woreda_u = $nsUser['woreda_id'] ?? '';
    $farmerList = mysqli_query($con, "SELECT * FROM farmersdb WHERE woreda_id='$woreda_u' ORDER BY id DESC");
    $familyList = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE woreda_id='$woreda_u' ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | Farmers Engaged in Investment</title>
  <meta name="description" content="Register farmers investing on their own agricultural property.">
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
      --shadow-modal: 0 25px 50px -12px rgba(15,23,42,0.25);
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
    .select2-container { z-index: 1060 !important; }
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
    .form-control, .select2-container .select2-selection--single {
      border-radius: var(--radius-md) !important;
      border: 1.5px solid var(--border-color) !important;
      font-size: 14px !important; height: 44px !important;
      transition: all 0.2s ease;
    }
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(0,135,133,0.12) !important; }
    .select2-container--bootstrap4 .select2-selection--single { height: 44px !important; display: flex !important; align-items: center !important; }
    .field-hint { font-size: 11.5px; color: var(--text-muted); margin-top: 4px; }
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
              <li class="breadcrumb-item active">Investment Registration</li>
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
            <a href="index.php" class="modal-close-btn" title="Back to Dashboard">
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
          <div style="padding: 0 32px; flex-shrink: 0;">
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
                  Select the registrant type, then choose the individual from the list, and finally select the investment sector. Fields marked <span style="color:var(--danger);font-weight:700;">*</span> are required.
                </div>

                <div class="form-row-1">
                  <label class="form-label">የተመዝገቢዎች ሁኔታ (Registrant Type) <span style="color:var(--danger)">*</span></label>
                  <select name="RegisteredStatus" id="registeredStatus" class="form-control select2bs4" onchange="toggleFarmerType()">
                    <option value="">-- Choose Type --</option>
                    <option value="አርሶ አደር">አርሶ አደር</option>
                    <!-- <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option> -->
                  </select>
                </div>

                <div class="person-box">
                  <div class="person-box-title">Select Individual</div>
                  <!-- Default -->
                  <div id="deflDiv">
                    <label class="form-label">ስም ዝርዝር</label>
                    <select class="form-control" disabled>
                      <option>-- Select registrant type first --</option>
                    </select>
                    <div class="field-hint">Choose a registrant type above to see the list</div>
                  </div>
                  <!-- Farmer -->
                  <div id="farmerDiv" style="display:none;">
                    <label class="form-label">አርሶ አደር ስም <span style="color:var(--danger)">*</span></label>
                    <select name="familyn2" id="farmerSelect" class="form-control select2bs4">
                      <option value="">-- Choose Farmer --</option>
                      <?php while ($rows = mysqli_fetch_array($farmerList)): ?>
                      <option value="<?= htmlentities($rows['id']) ?>"><?= htmlentities($rows['fullname']) ?></option>
                      <?php endwhile; ?>
                    </select>
                  </div>
                  <!-- Family -->
                  <div id="familyDiv" style="display:none;">
                    <label class="form-label">የአርሶ አደር ቤተሰብ ስም <span style="color:var(--danger)">*</span></label>
                    <select name="familyn1" class="form-control select2bs4">
                      <option value="">-- Choose Family Member --</option>
                      <?php while ($rws = mysqli_fetch_array($familyList)): ?>
                      <option value="<?= htmlentities($rws['id']) ?>"><?= htmlentities($rws['fullname']) ?></option>
                      <?php endwhile; ?>
                    </select>
                  </div>
                </div>

                <div class="form-row-1">
                  <label class="form-label">የተሰማሩበት ዘርፍ (Investment Sector) <span style="color:var(--danger)">*</span></label>
                  <select name="sector_engaged_in" class="form-control select2bs4">
                    <option value="">-- Choose Sector --</option>
                    <option value="ከተማ ግብርና">ከተማ ግብርና</option>
                    <option value="ንግድ">ንግድ</option>
                    <option value="ማንፋክቸሪንግ">ማንፋክቸሪንግ</option>
                    <option value="ኮንስትራክሽን">ኮንስትራክሽን</option>
                    <option value="በአገልግሎት">በአገልግሎት</option>
                    <option value="ማእድን ማውጣት">ማእድን ማውጣት</option>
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
                  Enter land area details and registered capital. The land area must not exceed the farmer's available unclaimed land.
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">ወደ ስራ የገቡበት ዓ.ም (Year Started)</label>
                    <input type="text" name="year_started_work" class="form-control" placeholder="e.g. 2015"
                           value="<?= htmlentities($_POST['year_started_work'] ?? '') ?>">
                    <div class="field-hint">Ethiopian calendar year</div>
                  </div>
                  <div>
                    <label class="form-label">የመሬት ስፋት (Land Area) <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="land_area" class="form-control" placeholder="Area in square meters"
                           value="<?= htmlentities($_POST['land_area'] ?? '') ?>">
                    <div class="field-hint">Must be within available unclaimed land</div>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">የመሬት ካርታ (Land Map)</label>
                    <select name="with_map" class="form-control select2bs4">
                      <option value="">-- Choose --</option>
                      <option value="ካርታ ያለው">ካርታ ያለው</option>
                      <option value="ካርታ የሌለው">ካርታ የሌለው</option>
                    </select>
                    <div class="field-hint">Whether a land map/certificate exists</div>
                  </div>
                  <div>
                    <label class="form-label">ያስመዘገቡት ካፒታል (Registered Capital) <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="registered_capital" class="form-control" placeholder="Registered capital (ETB)"
                           value="<?= htmlentities($_POST['registered_capital'] ?? '') ?>">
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
                  Provide the current investment status and contact phone number before submitting the registration.
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">አሁን ያሉበት ደረጃ (Investment Status)</label>
                    <input type="text" name="investment_status" class="form-control" placeholder="e.g. Under construction, Operational..."
                           value="<?= htmlentities($_POST['investment_status'] ?? '') ?>">
                    <div class="field-hint">Current operational stage of the investment</div>
                  </div>
                  <div>
                    <label class="form-label">ስልክ ቁጥር (Phone Number)</label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                      </div>
                      <input type="text" name="phone" class="form-control"
                             data-inputmask='"mask": "999-999-9999"' data-mask
                             placeholder="09X-XXX-XXXX"
                             value="<?= htmlentities($_POST['phone'] ?? '') ?>">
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
              <div class="step-progress-text" id="stepProgressText">Step 1 of 3</div>
              <div style="display:flex;gap:10px;align-items:center;">
                <button type="button" class="btn-step btn-step-next" id="btnNext" onclick="stepNav(1)">
                  Next <i class="fas fa-arrow-right"></i>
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
<script src="../dist/js/demo.js"></script>
<script>
  $(function () {
    $('.select2bs4').select2({ theme: 'bootstrap4' });
    $('[data-mask]').inputmask();
  });

  var currentStep = 1;
  var totalSteps  = 3;

  function toggleFarmerType() {
    var val = document.getElementById('registeredStatus').value;
    document.getElementById('deflDiv').style.display    = (val === '')                  ? '' : 'none';
    document.getElementById('farmerDiv').style.display  = (val === 'አርሶ አደር')           ? '' : 'none';
    document.getElementById('familyDiv').style.display  = (val === 'የአርሶ አደር ቤተሰብ')   ? '' : 'none';
    // Reinitialize select2 on newly shown elements
    $('.select2bs4').select2({ theme: 'bootstrap4' });
  }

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
    document.getElementById('stepProgressText').textContent = 'Step ' + currentStep + ' of ' + totalSteps;
  }

  updateNav();
</script>
</body>
</html>