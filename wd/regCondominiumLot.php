<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg = "";
$successmsg = "";
$fillmessage = "";
$uid = $_SESSION['id'];

if (strlen($_SESSION['wadmin']) == 0) {
    header('location:../index.php');
    exit;
} else {
    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id = $ns['woreda_id'] ?? '';
    $subcity_id = $ns['workplace'] ?? '';

    if (isset($_POST['submit'])) {
        $familyname = '';
        $familyn1 = $_POST['familyn1'] ?? '';
        $familyn2 = $_POST['familyn2'] ?? '';
        $RegisteredStatus = $_POST['RegisteredStatus'] ?? '';
        $SEQUENCE_NUMBER = $_POST['SEQUENCE_NUMBER'] ?? '';
        $specialtreatment = $_POST['specialtreatment'] ?? '';
        $housetype = $_POST['housetype'] ?? '';
        $housenumber = $_POST['housenumber'] ?? '';
        $floornumber = $_POST['floornumber'] ?? '';
        $buildingname = $_POST['buildingname'] ?? '';
        $sitename = $_POST['sitename'] ?? '';
        $age = 0;

        if ($RegisteredStatus == "የአርሶ አደር ቤተሰብ") {
            $familyname = $familyn1;
            $st = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE reg_code_no='$familyname'");
            $ns = mysqli_fetch_array($st);
            $yearb = $ns['birth_date'] ?? '';
            $age = $yearb ? (date('Y') - date('Y', strtotime($yearb))) : 0;
        }
        if ($RegisteredStatus == "አርሶ አደር") {
            $familyname = $familyn2;
            $st = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no='$familyname'");
            $ns = mysqli_fetch_array($st);
            $yearb = $ns['birth_date'] ?? '';
            $age = $yearb ? (date('Y') - date('Y', strtotime($yearb))) : 0;
        }

        if (!empty($familyname)) {
            $sql = mysqli_query($con, "SELECT * FROM condominium_lot WHERE FARMER_ID = '$familyname'");
            $count = mysqli_num_rows($sql);
            if ($count > 0) {
                $errormsg = "This person has already been allocated a condominium lot!";
            } else {
                if ($age >= 18) {
                    $sql = "INSERT INTO condominium_lot (registered_status, FARMER_ID, SEQUENCE_NUMBER, SPECIAL_TREATMENT, HOUSE_TYPE, HOUSE_NUMBER, FLOOR_NUMBER, BUILDING_NAME, SITE_NAME, subcity_id, woreda_id, users_id) 
                            VALUES ('$RegisteredStatus', '$familyname', '$SEQUENCE_NUMBER', '$specialtreatment', '$housetype', '$housenumber', '$floornumber', '$buildingname', '$sitename', '$subcity_id', '$woreda_id', '$uid')";

                    if ($con->query($sql) === TRUE) {
                        $successmsg = "Successfully Registered Condominium Lot Allocation!";
                    } else {
                        $errormsg = "Error inserting record: " . $con->error;
                    }
                } else {
                    $errormsg = "Beneficiary must be at least 18 years of age!";
                }
            }
        } else {
            $errormsg = "Please select a valid beneficiary!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | Condominium Lot Registration</title>
  <meta name="description" content="Register condominium lot allocation for eligible households in AAFUAMIS.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #4f46e5;
      --primary-dark: #4338ca;
      --primary-light: #eef2ff;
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
      background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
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
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(79,70,229,0.12) !important; }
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
    .btn-step-submit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: 0 4px 15px rgba(79,70,229,0.3); }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(79,70,229,0.4); transform: translateY(-1px); }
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
          <div class="col-sm-6"><h1>Condominium Lot Registration</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Condominium Lot</li>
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
              <div class="hero-avatar"><i class="fas fa-city"></i></div>
              <div class="hero-title-area">
                <h4>Register Condominium Lot Allocation</h4>
                <div class="sub">Assign housing lot numbers, building locations, and unit specifications</div>
              </div>
            </div>
            <a href="viewCondominiumLot.php" class="modal-close-btn" title="Back to Condominium Lots">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Step Navigator -->
          <div class="wizard-steps-nav">
            <div class="step-pill active" id="sp1" onclick="gotoStep(1)">
              <div class="step-num">1</div> Beneficiary &amp; Treatment
            </div>
            <div class="step-connector" id="sc1"></div>
            <div class="step-pill" id="sp2" onclick="gotoStep(2)">
              <div class="step-num">2</div> Lot &amp; Building Details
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
          <form action="regCondominiumLot.php" method="POST" id="regCondoForm"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <!-- STEP 1: Beneficiary & Treatment -->
              <div class="step-pane active" id="pane1">
                <div class="pane-section-title">
                  <i class="fas fa-user-check"></i> Beneficiary Selection &amp; Priority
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
                    <label class="form-label">Special Treatment / ልዩ እንክብካቤ <span style="color:var(--danger)">*</span></label>
                    <select name="specialtreatment" class="form-control select2bs4" required>
                      <option value="የለውም">የለውም (No Special Treatment)</option>
                      <option value="አለው">አለው (Special Priority/Treatment)</option>
                    </select>
                  </div>
                </div>

                <!-- Farmer Member Dropdown -->
                <div class="form-row-1" id="farmerWrap" style="display:none;">
                  <label class="form-label">Farmer Full Name <span style="color:var(--danger)">*</span></label>
                  <select name="familyn2" class="form-control select2bs4" id="farmer2" style="width:100%;">
                    <option value="">Choose Farmer ---</option>
                    <?php
                    $quey = mysqli_query($con, "SELECT * FROM farmersdb WHERE woreda_id='$woreda_id' AND farmerStatus='live' ORDER BY fullname ASC");
                    while ($rows = mysqli_fetch_array($quey)) {
                    ?>
                      <option value="<?= htmlentities($rows['reg_code_no']); ?>"><?= htmlentities($rows['fullname']); ?> (<?= htmlentities($rows['reg_code_no']); ?>)</option>
                    <?php } ?>
                  </select>
                </div>

                <!-- Family Member Dropdown -->
                <div class="form-row-1" id="familyWrap" style="display:none;">
                  <label class="form-label">Family Member Full Name <span style="color:var(--danger)">*</span></label>
                  <select name="familyn1" class="form-control select2bs4" id="family1" style="width:100%;">
                    <option value="">Choose Family Member ---</option>
                    <?php
                    $qu = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE woreda_id='$woreda_id' ORDER BY fullname ASC");
                    while ($rws = mysqli_fetch_array($qu)) {
                    ?>
                      <option value="<?= htmlentities($rws['reg_code_no']); ?>"><?= htmlentities($rws['fullname']); ?> (<?= htmlentities($rws['reg_code_no']); ?>)</option>
                    <?php } ?>
                  </select>
                </div>

                <div class="form-row-1" id="defaultHint">
                  <div style="background:var(--bg-muted);border:1.5px dashed var(--border-color);border-radius:var(--radius-md);padding:18px;text-align:center;color:var(--text-muted);font-size:13.5px;">
                    <i class="fas fa-arrow-up mr-2"></i> Select subscriber status above to load available individuals
                  </div>
                </div>

                <div class="form-row-1">
                  <label class="form-label">Lot Sequence Number / ተ.ቁ <span style="color:var(--danger)">*</span></label>
                  <input type="text" name="SEQUENCE_NUMBER" class="form-control" placeholder="e.g. LOT-2024-001" required>
                </div>

              </div>

              <!-- STEP 2: Lot & Building Details -->
              <div class="step-pane" id="pane2">
                <div class="pane-section-title">
                  <i class="fas fa-building"></i> Building, Floor &amp; Unit Specification
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Site Name / የሳይት ስም <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="sitename" class="form-control" placeholder="e.g. Bole Arabsa Site 03" required>
                  </div>
                  <div>
                    <label class="form-label">Building / Block Name / ህንጻ/ብሎክ <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="buildingname" class="form-control" placeholder="e.g. Building B-14" required>
                  </div>
                </div>

                <div class="form-row-3">
                  <div>
                    <label class="form-label">House Type / የቤት አይነት <span style="color:var(--danger)">*</span></label>
                    <select name="housetype" class="form-control select2bs4" required>
                      <option value="">Choose ---</option>
                      <option value="ስቱዲዮ">ስቱዲዮ (Studio)</option>
                      <option value="ባለ 1 መኝታ">ባለ 1 መኝታ (1 Bedroom)</option>
                      <option value="ባለ 2 መኝታ">ባለ 2 መኝታ (2 Bedroom)</option>
                      <option value="ባለ 3 መኝታ">ባለ 3 መኝታ (3 Bedroom)</option>
                    </select>
                  </div>
                  <div>
                    <label class="form-label">Unit Number / የቤት ቁጥር <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="housenumber" class="form-control" placeholder="e.g. Unit 304" required>
                  </div>
                  <div>
                    <label class="form-label">Floor Number / የወለል ቁጥር <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="floornumber" class="form-control" placeholder="e.g. 3rd Floor" required>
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
                <button type="submit" name="submit" class="btn-step btn-step-submit" id="btnSubmit" style="display:none;">
                  <i class="fas fa-check-circle"></i> Register Condominium Lot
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
<script src="../dist/js/adminlte.min.js"></script>
<script>
  $(function () {
    $('.select2bs4').select2({ theme: 'bootstrap4' });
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