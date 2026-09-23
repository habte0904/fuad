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

    $assocName = "";
    if (!empty($code)) {
        $farmID = mysqli_query($con, "SELECT * FROM farmer_association WHERE code = '$code' AND user_id='$uid'");
        $Uniquecount = mysqli_num_rows($farmID);
        $fs = mysqli_fetch_array($farmID);
        if ($Uniquecount > 0) {
            $farmerMessage = "Association loaded: " . ($fs['association_name'] ?? $code);
            $assocName = $fs['association_name'] ?? '';
        } else {
            $errorfarmerMessage = "Association with code " . htmlspecialchars($code) . " was not found!";
        }
    }

    if (isset($_POST['nextPage'])) {
        $familyname = '';
        $familyn1 = $_POST['familyn1'] ?? '';
        $familyn2 = $_POST['familyn2'] ?? '';
        $RegisteredStatus = $_POST['RegisteredStatus'] ?? '';
        $association = '';
        $zone = $_POST['zone'] ?? '';
        $trianing_type = $_REQUEST['trianing_type'] ?? '';
        $role = $_POST['role'] ?? '';
        $companyName = '';
        $phone = '';

        if ($RegisteredStatus == "የአርሶ አደር ቤተሰብ") {
            $familyname = $familyn1;
            $stv = mysqli_query($con, "SELECT * FROM associationmember WHERE member_id='$familyname' AND registered_status ='$RegisteredStatus'");
            $nsv = mysqli_fetch_array($stv);
            $association = $nsv['assoc_id'] ?? '';

            $st = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE reg_code_no='$familyname'");
            $ns = mysqli_fetch_array($st);
            $companyName = $ns['reg_code_no'] ?? '';
            $phone = $ns['phone'] ?? '';
        }
        if ($RegisteredStatus == "አርሶ አደር") {
            $familyname = $familyn2;
            $stv = mysqli_query($con, "SELECT * FROM associationmember WHERE member_id='$familyname' AND registered_status ='$RegisteredStatus'");
            $nsv = mysqli_fetch_array($stv);
            $association = $nsv['assoc_id'] ?? '';

            $st = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no='$familyname'");
            $ns = mysqli_fetch_array($st);
            $companyName = $ns['reg_code_no'] ?? '';
            $phone = $ns['phone'] ?? '';
        }

        if (!empty($familyname)) {
            if (!function_exists('generateUniqueUserID')) {
                function generateUniqueUserID($companyName, $memberid) {
                    return $companyName . "0" . $memberid;
                }
            }

            $sql = "INSERT INTO trainees_information (assoc_id, member_id, registered_status, role_in_assoc, trianing_type, woreda_id, subcity_id, users_id) 
                    VALUES ('$association', '$familyname', '$RegisteredStatus', '$role', '$trianing_type', '$woreda_id', '$subcity_id', '$uid')";

            if ($con->query($sql) === TRUE) {
                $last_inserted_id = $con->insert_id;
                $uniqueUserID = generateUniqueUserID($companyName, $last_inserted_id);
                $update_sql = "UPDATE trainees_information SET code = '$uniqueUserID' WHERE id = $last_inserted_id";

                if ($con->query($update_sql) === TRUE) {
                    $successmsg = "Successfully Added Trainee! ID: " . $uniqueUserID;
                } else {
                    $errormsg = "Error updating trainee ID: " . $con->error;
                }
            } else {
                $errormsg = "Error inserting trainee data: " . $con->error;
            }
        } else {
            $errormsg = "Please select a valid member to enroll as trainee!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | Trainees Registration</title>
  <meta name="description" content="Register association members for training programs in AAFUAMIS.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #7c3aed;
      --primary-dark: #6d28d9;
      --primary-light: #f5f3ff;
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
      width: 100%; max-width: 900px;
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
      background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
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
    .badge-assoc {
      display: inline-block; background: rgba(255,255,255,0.25);
      padding: 2px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; font-family: monospace;
    }
    .modal-close-btn {
      background: rgba(255,255,255,0.15); border: none; color: #fff;
      width: 36px; height: 36px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      cursor: pointer; transition: all 0.2s ease; text-decoration: none !important;
    }
    .modal-close-btn:hover { background: rgba(255,255,255,0.3); color:#fff; transform: rotate(90deg); }

    /* Lookup Bar */
    .assoc-search-bar {
      background: var(--bg-muted); border-bottom: 1px solid var(--border-color);
      padding: 14px 28px; display: flex; align-items: center; gap: 12px; flex-shrink: 0;
    }
    .assoc-search-bar form { display: flex; align-items: center; gap: 10px; flex: 1; }
    .assoc-search-bar input[type="search"] {
      flex: 1; border: 1.5px solid var(--border-color); border-radius: var(--radius-md);
      padding: 9px 14px; font-size: 14px; outline: none; transition: border 0.2s;
    }
    .assoc-search-bar input[type="search"]:focus { border-color: var(--primary); }
    .btn-search {
      background: var(--primary); color: #fff; border: none;
      padding: 9px 18px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer;
      display: flex; align-items: center; gap: 6px;
    }
    .id-badge { padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; }
    .id-badge.found { background: #d1fae5; color: #065f46; }
    .id-badge.notfound { background: #fee2e2; color: #991b1b; }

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
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(124,58,237,0.12) !important; }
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
    .btn-step-submit {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 10px 24px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer; border: none;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: #fff; box-shadow: 0 4px 15px rgba(124,58,237,0.3);
      transition: all 0.2s ease;
    }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(124,58,237,0.4); transform: translateY(-1px); }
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
          <div class="col-sm-6"><h1>Trainees Information</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Register Trainees</li>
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
              <div class="hero-avatar"><i class="fas fa-graduation-cap"></i></div>
              <div class="hero-title-area">
                <h4>Register Trainee Information</h4>
                <div class="sub">
                  <?php if ($assocName): ?>
                    Association: <span class="badge-assoc"><?= htmlspecialchars($assocName) ?></span> (<?= htmlspecialchars($code) ?>)
                  <?php else: ?>
                    Enroll an association member into a capacity-building training program
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <a href="viewTraineesInformation.php" class="modal-close-btn" title="Back to Trainees">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Lookup Bar -->
          <div class="assoc-search-bar">
            <i class="fas fa-search" style="color:var(--text-muted);"></i>
            <form action="regTraineesInformation.php" method="GET">
              <input type="search" name="code" placeholder="Enter Association Code (e.g. FA...)" value="<?= htmlspecialchars($code) ?>">
              <button type="submit" class="btn-search"><i class="fas fa-filter"></i> Search</button>
            </form>
            <?php if ($farmerMessage): ?>
              <span class="id-badge found"><i class="fas fa-check-circle"></i> Association Found</span>
            <?php elseif ($errorfarmerMessage): ?>
              <span class="id-badge notfound"><i class="fas fa-times-circle"></i> Not Found</span>
            <?php endif; ?>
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
          <form action="regTraineesInformation.php<?= !empty($code) ? '?code='.urlencode($code) : '' ?>" method="POST" id="regTraineeForm"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <div class="pane-section-title">
                <i class="fas fa-user-check"></i> Trainee Member & Training Details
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
                  <label class="form-label">Training Type / የስልጠና አይነት <span style="color:var(--danger)">*</span></label>
                  <input type="text" name="trianing_type" class="form-control" placeholder="e.g. Modern Beekeeping, Dairy Mgmt" required>
                </div>
              </div>

              <!-- Farmer Member Dropdown -->
              <div class="form-row-1" id="farmerWrap" style="display:none;">
                <label class="form-label">Farmer Trainee Name <span style="color:var(--danger)">*</span></label>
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
                <label class="form-label">Family Member Trainee Name <span style="color:var(--danger)">*</span></label>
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

              <div class="form-row-1">
                <label class="form-label">Responsibility in the Association / በማህበሩ ውስጥ ያለው ኃላፊነት <span style="color:var(--danger)">*</span></label>
                <input type="text" name="role" class="form-control" placeholder="e.g. Leader, Member, Cashier, Auditor" required>
              </div>

            </div><!-- end modal-body-scroll -->

            <!-- Footer Navigation -->
            <div class="modal-footer-nav">
              <div style="font-size:13px;color:var(--text-muted);">Ensure the member is registered in an active association before assigning training</div>
              <button type="submit" name="nextPage" class="btn-step-submit">
                <i class="fas fa-user-graduate"></i> Register Trainee
              </button>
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
</script>
</body>
</html>