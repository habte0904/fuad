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
} else {
    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id = $ns['woreda_id'] ?? '';
    $subcity_id = $ns['workplace'] ?? '';

    $farmerName = "";
    if (!empty($farmerss)) {
        $farmID = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmerss' AND users_id='$uid'");
        $Uniquecount = mysqli_num_rows($farmID);
        $fRow = mysqli_fetch_array($farmID);
        if ($Uniquecount > 0) {
            $farmerMessage = "Farmer found: " . ($fRow['fullname'] ?? $farmerss);
            $farmerName = $fRow['fullname'] ?? '';
        } else {
            $errorfarmerMessage = "Farmer not found with Unique ID: " . htmlspecialchars($farmerss);
        }
    }

    if (isset($_POST['submit'])) {
        $familyname = '';
        $familyn1 = $_POST['familyn1'] ?? '';
        $familyn2 = $_POST['familyn2'] ?? '';
        $RegisteredStatus = $_POST['RegisteredStatus'] ?? '';

        if ($RegisteredStatus == "የአርሶ አደር ቤተሰብ") {
            $familyname = $familyn1;
        }
        if ($RegisteredStatus == "አርሶ አደር") {
            $familyname = $familyn2;
        }

        if (!empty($familyname) && !empty($RegisteredStatus)) {
            $sql = mysqli_query($con, "SELECT * FROM kulifina_karita_yewesedu WHERE family_member_id = '$familyname' AND registered_status ='$RegisteredStatus'");
            $count = mysqli_num_rows($sql);
            if ($count > 0) {
                $errormsg = "This person is already registered as having received their Key & Map!";
            } else {
                $sql = "INSERT INTO kulifina_karita_yewesedu (registered_status, family_member_id, woreda_id, SUBCITY, users_id) 
                        VALUES ('$RegisteredStatus', '$familyname', '$woreda_id', '$subcity_id', '$uid')";

                if ($con->query($sql) === TRUE) {
                    $successmsg = "Successfully Registered Key & Map Handover!";
                } else {
                    $errormsg = "Error inserting record: " . $con->error;
                }
            }
        } else {
            $errormsg = "Please select a valid beneficiary and status!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | Key &amp; Map Handover Registration</title>
  <meta name="description" content="Register Key and Title Map handover for relocated farmers in AAFUAMIS.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #0284c7;
      --primary-dark: #0369a1;
      --primary-light: #e0f2fe;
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
      width: 100%; max-width: 820px;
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
      background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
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

    /* Search Bar */
    .farmer-search-bar {
      background: var(--bg-muted); border-bottom: 1px solid var(--border-color);
      padding: 14px 28px; display: flex; align-items: center; gap: 12px; flex-shrink: 0;
    }
    .farmer-search-bar form { display: flex; align-items: center; gap: 10px; flex: 1; }
    .farmer-search-bar input[type="search"] {
      flex: 1; border: 1.5px solid var(--border-color); border-radius: var(--radius-md);
      padding: 9px 14px; font-size: 14px; outline: none; transition: border 0.2s;
    }
    .farmer-search-bar input[type="search"]:focus { border-color: var(--primary); }
    .btn-search {
      background: var(--primary); color: #fff; border: none;
      padding: 9px 18px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer;
      display: flex; align-items: center; gap: 6px;
    }
    .farmer-id-badge { padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; }
    .farmer-id-badge.found { background: #d1fae5; color: #065f46; }
    .farmer-id-badge.notfound { background: #fee2e2; color: #991b1b; }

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
    .form-control:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(2,132,199,0.12) !important; }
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
      color: #fff; box-shadow: 0 4px 15px rgba(2,132,199,0.3);
      transition: all 0.2s ease;
    }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(2,132,199,0.4); transform: translateY(-1px); }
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
          <div class="col-sm-6"><h1>Key &amp; Map Handover Registration</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Key &amp; Map Handover</li>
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
              <div class="hero-avatar"><i class="fas fa-key"></i></div>
              <div class="hero-title-area">
                <h4>Register Key &amp; Map Handover (ቁልፍና ካርታ)</h4>
                <div class="sub">
                  <?php if ($farmerName): ?>
                    Farmer: <strong><?= htmlspecialchars($farmerName) ?></strong> (<?= htmlspecialchars($farmerss) ?>)
                  <?php else: ?>
                    Confirm handover of property keys and title maps
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <a href="viewKulifnakartaYewosaduAll.php" class="modal-close-btn" title="Back to Handover Records">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Farmer Lookup Bar -->
          <div class="farmer-search-bar">
            <i class="fas fa-search" style="color:var(--text-muted);"></i>
            <form action="regkulifnakartaYewosadu.php" method="GET">
              <input type="search" name="farmerUnique" placeholder="Enter Farmer Unique ID..." value="<?= htmlspecialchars($farmerss) ?>">
              <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
            </form>
            <?php if ($farmerMessage): ?>
              <span class="farmer-id-badge found"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($farmerMessage) ?></span>
            <?php elseif ($errorfarmerMessage): ?>
              <span class="farmer-id-badge notfound"><i class="fas fa-times-circle"></i> <?= htmlspecialchars($errorfarmerMessage) ?></span>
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
          <form action="regkulifnakartaYewosadu.php<?= !empty($farmerss) ? '?farmerUnique='.urlencode($farmerss) : '' ?>" method="POST" id="regKeyForm"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <div class="pane-section-title">
                <i class="fas fa-clipboard-check"></i> Key &amp; Title Map Recipient Details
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
                <div id="defaultHint">
                  <label class="form-label">&nbsp;</label>
                  <div style="background:var(--bg-muted);border:1.5px dashed var(--border-color);border-radius:var(--radius-md);padding:10px 14px;color:var(--text-muted);font-size:13px;">
                    Select subscriber status to load candidate list
                  </div>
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
                    $sel = ($rows['reg_code_no'] == $farmerss) ? 'selected' : '';
                  ?>
                    <option value="<?= htmlentities($rows['reg_code_no']); ?>" <?= $sel ?>><?= htmlentities($rows['fullname']); ?> (<?= htmlentities($rows['reg_code_no']); ?>)</option>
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

            </div><!-- end modal-body-scroll -->

            <!-- Footer Navigation -->
            <div class="modal-footer-nav">
              <div style="font-size:13px;color:var(--text-muted);">Confirm keys and official cadastral title map documents have been handed over</div>
              <button type="submit" name="submit" class="btn-step-submit">
                <i class="fas fa-check-circle"></i> Confirm Handover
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
      if (hint) hint.style.display = 'none';
    } else if (val === 'የአርሶ አደር ቤተሰብ') {
      fWrap.style.display = 'none';
      famWrap.style.display = 'block';
      if (hint) hint.style.display = 'none';
    } else {
      fWrap.style.display = 'none';
      famWrap.style.display = 'none';
      if (hint) hint.style.display = 'block';
    }
  }
</script>
</body>
</html>