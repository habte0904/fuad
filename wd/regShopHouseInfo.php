<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg = "";
$successmsg = "";
$fillmessage = "";
$uid = $_SESSION['id'];
$code = $_GET['code'] ?? '';
$farmerMessage = ""; 
$errorfarmerMessage = "";

if (strlen($_SESSION['wadmin']) == 0) {
    header('location:../index.php');
    exit;
} else {
    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id = $ns['woreda_id'] ?? '';
    $subcity_id = $ns['workplace'] ?? '';

    if (isset($_POST['nextPage'])) {
        $familyname = '';
        $familyn1 = $_POST['familyn1'] ?? '';
        $familyn2 = $_POST['familyn2'] ?? '';
        $RegisteredStatus = $_POST['RegisteredStatus'] ?? '';
        $association = '';
        $zone = $_POST['zone'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $projectsite = $_POST['projectsite'] ?? '';
        $blockno = $_POST['blockno'] ?? '';
        $squarem = $_POST['squarem'] ?? '';
        $housetype = $_POST['housetype'] ?? '';
        $housenumber = $_POST['housenumber'] ?? '';
        $floornumber = $_POST['floornumber'] ?? '';
        $shopStatus = $_POST['shopStatus'] ?? '';
        $companyName = '';

        if ($RegisteredStatus == "የአርሶ አደር ቤተሰብ") {
            $familyname = $familyn1;
            $stv = mysqli_query($con, "SELECT * FROM associationmember WHERE member_id='$familyname' AND registered_status ='$RegisteredStatus'");
            $nsv = mysqli_fetch_array($stv);
            $association = $nsv['assoc_id'] ?? '';

            $st = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE reg_code_no='$familyname'");
            $ns = mysqli_fetch_array($st);
            $companyName = $ns['reg_code_no'] ?? '';
        }
        if ($RegisteredStatus == "አርሶ አደር") {
            $familyname = $familyn2;
            $stv = mysqli_query($con, "SELECT * FROM associationmember WHERE member_id='$familyname' AND registered_status ='$RegisteredStatus'");
            $nsv = mysqli_fetch_array($stv);
            $association = $nsv['assoc_id'] ?? '';

            $st = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no='$familyname'");
            $ns = mysqli_fetch_array($st);
            $companyName = $ns['reg_code_no'] ?? '';
        }

        if (!empty($familyname) && !empty($zone) && !empty($phone)) {
            $sql = mysqli_query($con, "SELECT * FROM shop_house_info WHERE member_id = '$familyname' AND registered_status='$RegisteredStatus'");
            $count = mysqli_num_rows($sql);
            $checkData = mysqli_fetch_array($sql);
            if ($count > 0) {
                $data = $checkData['assoc_id'];
                $sv = mysqli_query($con, "SELECT * FROM farmer_association WHERE id='$data'");
                $nv = mysqli_fetch_array($sv);
                $nameAs = $nv['association_name'] ?? 'another';
                $errormsg = "This member already has a shop in " . htmlspecialchars($nameAs) . " Association!";
            } else {
                if (!function_exists('generateUniqueUserID')) {
                    function generateUniqueUserID($companyName, $memberid) {
                        return $companyName . "0" . $memberid;
                    }
                }

                $sql = "INSERT INTO shop_house_info (assoc_id, member_id, registered_status, project_site, block_no, square_m, phone, zones, housetype, housenumber, floornumber, shopStatus, woreda_id, subcity_id, users_id) 
                        VALUES ('$association', '$familyname', '$RegisteredStatus', '$projectsite', '$blockno', '$squarem', '$phone', '$zone', '$housetype', '$housenumber', '$floornumber', '$shopStatus', '$woreda_id', '$subcity_id', '$uid')";

                if ($con->query($sql) === TRUE) {
                    $last_inserted_id = $con->insert_id;
                    $uniqueUserID = generateUniqueUserID($companyName, $last_inserted_id);
                    $update_sql = "UPDATE shop_house_info SET code = '$uniqueUserID' WHERE id = $last_inserted_id";

                    if ($con->query($update_sql) === TRUE) {
                        $successmsg = "Successfully Registered Shop/House Info! ID: " . $uniqueUserID;
                    } else {
                        $errormsg = "Error updating ID: " . $con->error;
                    }
                } else {
                    $errormsg = "Error inserting Shop/House Data: " . $con->error;
                }
            }
        } else {
            $errormsg = "Please fill in all required fields (Member, Zone, Phone)!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | Shop & House Registration</title>
  <meta name="description" content="Register shop and house property allocations in AAFUAMIS.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #0891b2;
      --primary-dark: #0e7490;
      --primary-light: #ecfeff;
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
      padding: 16px; overflow-y: auto;
    }
    .reg-modal-box {
      background: var(--bg-surface);
      width: 100%; max-width: 920px;
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-modal);
      border: 1px solid rgba(255,255,255,0.2);
      display: flex; flex-direction: column;
      height: 90vh; max-height: 880px; min-height: 480px;
      animation: modalFadeIn 0.3s cubic-bezier(0.16,1,0.3,1) forwards;
      overflow: hidden; position: relative;
    }
    @keyframes modalFadeIn {
      from { opacity: 0; transform: translateY(24px) scale(0.97); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }
    .modal-hero-header {
      background: linear-gradient(135deg, #0891b2 0%, #0e7490 100%);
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
    .step-connector { flex: 0 0 50px; height: 2px; background: var(--border-color); border-radius: 2px; }
    .step-connector.done { background: var(--success); }

    /* Modal Body */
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
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(8,145,178,0.12) !important; }
    .select2-container--bootstrap4 .select2-selection--single { height: 44px !important; display: flex !important; align-items: center !important; }
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width: 700px) { .form-row-2, .form-row-3 { grid-template-columns: 1fr; } }

    /* Alert Banners */
    .reg-alert {
      border-radius: var(--radius-md); padding: 14px 18px;
      margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px;
      font-size: 14px; font-weight: 500;
    }
    .reg-alert.success { background: #d1fae5; border-left: 4px solid var(--success); color: #065f46; }
    .reg-alert.error   { background: #fee2e2; border-left: 4px solid var(--danger); color: #991b1b; }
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
    .btn-step-submit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: 0 4px 15px rgba(8,145,178,0.3); }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(8,145,178,0.4); transform: translateY(-1px); }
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
          <div class="col-sm-6"><h1>Shop & House Info Registration</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Shop & House Registration</li>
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
              <div class="hero-avatar"><i class="fas fa-store-alt"></i></div>
              <div class="hero-title-area">
                <h4>Register Shop &amp; House Property</h4>
                <div class="sub">Assign commercial shed, shop, or housing facilities to association members</div>
              </div>
            </div>
            <a href="viewShopHouseInfo.php" class="modal-close-btn" title="Back to Shop/House Info">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Step Navigator -->
          <div class="wizard-steps-nav">
            <div class="step-pill active" id="sp1" onclick="gotoStep(1)">
              <div class="step-num">1</div> Member &amp; Site
            </div>
            <div class="step-connector" id="sc1"></div>
            <div class="step-pill" id="sp2" onclick="gotoStep(2)">
              <div class="step-num">2</div> Property Specs &amp; Status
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
          <form action="regShopHouseInfo.php" method="POST" id="regShopForm"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <!-- STEP 1: Member & Site -->
              <div class="step-pane active" id="pane1">
                <div class="pane-section-title">
                  <i class="fas fa-user-check"></i> Beneficiary Member &amp; Location
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Subscriber Status / የተመዝገቢዎች ሁኔታ <span style="color:var(--danger)">*</span></label>
                    <select name="RegisteredStatus" id="status" class="form-control select2bs4" onchange="abWork()" required>
                      <option value="">Choose status ---</option>
                      <option value="አርሶ አደር">አርሶ አደር (Household Head)</option>
                      <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ (Family Member)</option>
                    </select>
                  </div>
                  <div>
                    <label class="form-label">Project Site / የፕሮጀክት ስም <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="projectsite" class="form-control" placeholder="e.g. Akaki Market Mall, Shed Zone A" required>
                  </div>
                </div>

                <!-- Farmer Member Dropdown -->
                <div class="form-row-1" id="farmerWrap" style="display:none;">
                  <label class="form-label">Farmer Member Full Name <span style="color:var(--danger)">*</span></label>
                  <select name="familyn2" class="form-control select2bs4" id="farmer2" style="width:100%;">
                    <option value="">Choose Farmer Member ---</option>
                    <?php
                    $stv = mysqli_query($con, "SELECT am.*, f.fullname FROM associationmember am 
                                              INNER JOIN farmersdb f ON f.reg_code_no = am.member_id 
                                              WHERE am.registered_status='አርሶ አደር' AND am.woreda_id ='$woreda_id' AND f.farmerStatus='live'
                                              ORDER BY f.fullname ASC");
                    while ($n = mysqli_fetch_array($stv)) {
                    ?>
                      <option value="<?= htmlentities($n['member_id']); ?>"><?= htmlentities($n['fullname']); ?> (<?= htmlentities($n['member_id']); ?>)</option>
                    <?php } ?>
                  </select>
                </div>

                <!-- Family Member Dropdown -->
                <div class="form-row-1" id="familyWrap" style="display:none;">
                  <label class="form-label">Family Member Full Name <span style="color:var(--danger)">*</span></label>
                  <select name="familyn1" class="form-control select2bs4" id="family1" style="width:100%;">
                    <option value="">Choose Family Member ---</option>
                    <?php
                    $stv = mysqli_query($con, "SELECT am.*, ff.fullname FROM associationmember am 
                                              INNER JOIN farmerfamilydb ff ON ff.reg_code_no = am.member_id 
                                              WHERE am.registered_status='የአርሶ አደር ቤተሰብ' AND am.woreda_id ='$woreda_id'
                                              ORDER BY ff.fullname ASC");
                    while ($n = mysqli_fetch_array($stv)) {
                    ?>
                      <option value="<?= htmlentities($n['member_id']); ?>"><?= htmlentities($n['fullname']); ?> (<?= htmlentities($n['member_id']); ?>)</option>
                    <?php } ?>
                  </select>
                </div>

                <div class="form-row-1" id="defaultHint">
                  <div style="background:var(--bg-muted);border:1.5px dashed var(--border-color);border-radius:var(--radius-md);padding:18px;text-align:center;color:var(--text-muted);font-size:13.5px;">
                    <i class="fas fa-arrow-up mr-2"></i> Select subscriber status above to load registered association members
                  </div>
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Zone / ቀጠና <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="zone" class="form-control" placeholder="e.g. Zone 02" required>
                  </div>
                  <div>
                    <label class="form-label">Phone Number / ስልክ <span style="color:var(--danger)">*</span></label>
                    <div class="input-group">
                      <div class="input-group-prepend">
                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                      </div>
                      <input type="text" name="phone" class="form-control" data-inputmask='"mask": "999-999-9999"' data-mask required>
                    </div>
                  </div>
                </div>

              </div>

              <!-- STEP 2: Property Specs -->
              <div class="step-pane" id="pane2">
                <div class="pane-section-title">
                  <i class="fas fa-building"></i> Property Specifications &amp; Allocation Status
                </div>

                <div class="form-row-3">
                  <div>
                    <label class="form-label">Block Number / የብሎክ ቁጥር <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="blockno" class="form-control" placeholder="e.g. BL-04" required>
                  </div>
                  <div>
                    <label class="form-label">House/Unit Number / የቤት ቁጥር <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="housenumber" class="form-control" placeholder="e.g. SH-12" required>
                  </div>
                  <div>
                    <label class="form-label">Floor Number / የወለል ቁጥር <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="floornumber" class="form-control" placeholder="e.g. Ground / 1st" required>
                  </div>
                </div>

                <div class="form-row-3">
                  <div>
                    <label class="form-label">Area (Square Meters) / ካሬ ሜትር <span style="color:var(--danger)">*</span></label>
                    <div style="display:flex;align-items:center;">
                      <input type="text" name="squarem" class="form-control" placeholder="e.g. 45"
                             style="border-radius:var(--radius-md) 0 0 var(--radius-md) !important;" required>
                      <span style="background:#f1f5f9;border:1.5px solid var(--border-color);border-left:none;padding:0 14px;height:44px;display:flex;align-items:center;border-radius:0 var(--radius-md) var(--radius-md) 0;font-size:13px;color:var(--text-muted);font-weight:600;">m²</span>
                    </div>
                  </div>
                  <div>
                    <label class="form-label">House Type / የቤት አይነት <span style="color:var(--danger)">*</span></label>
                    <select name="housetype" class="form-control select2bs4" required>
                      <option value="">Choose ---</option>
                      <option value="ሱቅ">ሱቅ (Shop)</option>
                      <option value="መኖሪያ">መኖሪያ (Residential)</option>
                      <option value="ድርጅት">ድርጅት (Commercial / Org)</option>
                      <option value="ሼድ">ሼድ (Shed)</option>
                    </select>
                  </div>
                  <div>
                    <label class="form-label">Shop Status / የሱቅ ሁኔታ <span style="color:var(--danger)">*</span></label>
                    <select name="shopStatus" class="form-control select2bs4" required>
                      <option value="active">Active (በስራ ላይ)</option>
                      <option value="inactive">Inactive (ስራ ያቆመ)</option>
                      <option value="transferred">Transferred (የተላለፈ)</option>
                    </select>
                  </div>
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
                <button type="submit" name="nextPage" class="btn-step btn-step-submit" id="btnSubmit" style="display:none;">
                  <i class="fas fa-check-circle"></i> Register Property
                </button>
              </div>
            </div>
          </form>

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
<script src="../assets/plugins/inputmask/jquery.inputmask.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script>
  $(function () {
    $('.select2bs4').select2({ theme: 'bootstrap4' });
    $('[data-mask]').inputmask();
  });

  function abWork() {
    var val = document.getElementById('status').value;
    var fWrap = document.getElementById('farmerWrap');
    var famWrap = document.getElementById('familyWrap');
    var hint = document.getElementById('defaultHint');

    if (val === 'አርሶ አደር') {
      fWrap.style.display = 'block';
      famWrap.style.display = 'none';
      hint.style.display = 'none';
    } else if (val === 'የአርሶ አደር ቤተሰብ') {
      fWrap.style.display = 'none';
      famWrap.style.display = 'block';
      hint.style.display = 'none';
    } else {
      fWrap.style.display = 'none';
      famWrap.style.display = 'none';
      hint.style.display = 'block';
    }
  }

  var currentStep = 1;
  var totalSteps = 2;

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