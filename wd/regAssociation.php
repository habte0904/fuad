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
    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id = $ns['woreda_id'] ?? '';
    $subcity_id = $ns['workplace'] ?? '';

    $wna = mysqli_query($con, "SELECT * FROM subcity WHERE id = '$subcity_id'");
    $s = mysqli_fetch_array($wna);
    $subcityname = $s['subcityname'] ?? '';

    $wna2 = mysqli_query($con, "SELECT * FROM woreda WHERE id = '$woreda_id'");
    $s2 = mysqli_fetch_array($wna2);
    $woredaname = $s2['woredaname'] ?? '';

    if (isset($_POST['submit'])) {
        $companyName = "F";
        $associationName = trim($_POST['associationName'] ?? '');
        $year = $_POST['year'] ?? '';
        $finance = $_POST['finance'] ?? '';
        $workType = $_POST['work_type'] ?? '';
        $workField = $_POST['work_field'] ?? '';
        $subcity = $_POST['subcity'] ?? '';
        $woreda = $_POST['woreda'] ?? '';
        $zone = $_POST['zone'] ?? '';
        $phone = $_POST['phone'] ?? '';

        if (!function_exists('generateUniqueUserID')) {
            function generateUniqueUserID($companyName, $subc, $woredaID, $userID) {
                return $companyName . $subc . "W0" . $userID;
            }
        }

        if (!empty($associationName) && !empty($finance) && !empty($subcity)) {
            $sql = mysqli_query($con, "SELECT * FROM farmer_association WHERE association_name = '$associationName' AND woreda_id='$woreda_id'");
            $count = mysqli_num_rows($sql);
            if ($count > 0) {
                $errormsg = "This Association is already registered in this woreda!";
            } else {
                $sql = "INSERT INTO farmer_association (association_name, association_year, finance, work_type, work_field, work_subcity, work_woreda, work_zone, work_phone, subcity_id, woreda_id, user_id) 
                        VALUES ('$associationName', '$year', '$finance', '$workType', '$workField', '$subcity', '$woreda', '$zone', '$phone', '$subcity_id', '$woreda_id', '$uid')";

                if ($con->query($sql) === TRUE) {
                    $last_inserted_id = $con->insert_id;

                    $wid = mysqli_query($con, "SELECT * FROM farmer_association WHERE id = '$last_inserted_id'");
                    $w = mysqli_fetch_array($wid);
                    $woredaID = $w['woreda_id'];
                    $subcityID = $w['subcity_id'];

                    $Sname = mysqli_query($con, "SELECT SUBSTRING(subcityname, 1, 1) AS charName FROM subcity WHERE id = '$subcityID'");
                    $ss = mysqli_fetch_array($Sname);
                    $subc = $ss['charName'] ?? 'S';

                    $wname = mysqli_query($con, "SELECT * FROM woreda WHERE id = '$woredaID'");
                    $ws = mysqli_fetch_array($wname);
                    $woredaName = $ws['woredaname'] ?? 'W';

                    $uniqueUserID = generateUniqueUserID($companyName, $subc, $woredaName, $last_inserted_id);
                    $update_sql = "UPDATE farmer_association SET code = '$uniqueUserID' WHERE id = $last_inserted_id";

                    if ($con->query($update_sql) === TRUE) {
                        $successmsg = "Successfully Registered Association! Unique ID: " . $uniqueUserID;
                    } else {
                        $errormsg = "Error updating Unique ID: " . $con->error;
                    }
                } else {
                    $errormsg = "Error inserting new association: " . $con->error;
                }
            }
        } else {
            $errormsg = "Please fill in all required fields (Association Name, Finance, Subcity)!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | Register Association</title>
  <meta name="description" content="Register a new farmer association into AAFUAMIS.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #059669;
      --primary-dark: #047857;
      --primary-light: #ecfdf5;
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
      background: linear-gradient(135deg, #059669 0%, #047857 100%);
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
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(5,150,105,0.12) !important; }
    .select2-container--bootstrap4 .select2-selection--single { height: 44px !important; display: flex !important; align-items: center !important; }
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width: 600px) { .form-row-2 { grid-template-columns: 1fr; } }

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
    .btn-step-submit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: 0 4px 15px rgba(5,150,105,0.3); }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(5,150,105,0.4); transform: translateY(-1px); }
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
          <div class="col-sm-6"><h1>Association Registration</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Register Association</li>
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
                <h4>Register New Association</h4>
                <div class="sub">Complete all steps to register an agricultural association</div>
              </div>
            </div>
            <a href="viewAssociation.php" class="modal-close-btn" title="Back to Associations">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Step Navigator -->
          <div class="wizard-steps-nav">
            <div class="step-pill active" id="sp1" onclick="gotoStep(1)">
              <div class="step-num">1</div> Association & Finance
            </div>
            <div class="step-connector" id="sc1"></div>
            <div class="step-pill" id="sp2" onclick="gotoStep(2)">
              <div class="step-num">2</div> Location & Contact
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
          <form action="regAssociation.php" method="POST" id="regAssociationForm"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <!-- STEP 1: Association & Finance -->
              <div class="step-pane active" id="pane1">
                <div class="pane-section-title">
                  <i class="fas fa-info-circle"></i> General Information & Finance
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Association Name / የማህበሩ ስም <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="associationName" class="form-control" placeholder="e.g. Birhan Agricultural Association" required>
                  </div>
                  <div>
                    <label class="form-label">Organized Year / የተደራጀበት ዓመት <span style="color:var(--danger)">*</span></label>
                    <input type="number" name="year" min="1900" max="2100" class="form-control" placeholder="e.g. 2016" required>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Finance / ፋይናንስ <span style="color:var(--danger)">*</span></label>
                    <select name="finance" class="form-control select2bs4" required>
                      <option value="">Choose ---</option>
                      <option value="የስራ ዕድል በግል ይዞታ በፋይናንስ">የስራ ዕድል በግል ይዞታ በፋይናንስ</option>
                      <option value="የስራ ዕድል በአካባቢ በግል ይዞታ ያለፋይናንስ">የስራ ዕድል በአካባቢ በግል ይዞታ ያለፋይናንስ</option>
                      <option value="ሼድ በፋይናንስ">ሼድ በፋይናንስ</option>
                      <option value="ሼድ ያለፋይናንስ">ሼድ ያለፋይናንስ</option>
                      <option value="ሱቅ">ሱቅ</option>
                    </select>
                  </div>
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
                </div>
                <div class="form-row-1">
                  <label class="form-label">Work Field / የስራ መስክ <span style="color:var(--danger)">*</span></label>
                  <input type="text" name="work_field" class="form-control" placeholder="e.g. Poultry, Dairy, Crop production..." required>
                </div>
              </div>

              <!-- STEP 2: Location & Contact -->
              <div class="step-pane" id="pane2">
                <div class="pane-section-title">
                  <i class="fas fa-map-marker-alt"></i> Location & Contact Details
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Subcity / ክ/ከተማ <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="subcity" class="form-control" value="<?= htmlspecialchars($subcityname) ?>" placeholder="Subcity name" required>
                  </div>
                  <div>
                    <label class="form-label">Woreda / ወረዳ <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="woreda" class="form-control" value="<?= htmlspecialchars($woredaname) ?>" placeholder="Woreda name" required>
                  </div>
                </div>
                <div class="form-row-2">
                  <div>
                    <label class="form-label">Zone / ቀጠና</label>
                    <input type="text" name="zone" class="form-control" placeholder="e.g. Zone 03">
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
                  <i class="fas fa-check-circle"></i> Register Association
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