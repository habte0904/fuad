<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
include('../database/includes/config.php');

$errormsg = "";
$successmsg = "";
$fillmessage = "";
$uid = $_SESSION['id'] ?? '';
$farmerp = (int)($_GET['cid'] ?? 0);
$farmerss = $_GET['farmerIDs'] ?? '';

if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
} else {

    // Process update when form is submitted
    if (isset($_POST['submitfamily'])) {
        $farmerid            = (int)($_POST['household'] ?? 0);
        $fullname            = trim(mysqli_real_escape_string($con, $_POST['family_fulname'] ?? ''));
        $relationship_status = trim(mysqli_real_escape_string($con, $_POST['relationship_status'] ?? ''));
        $gender              = mysqli_real_escape_string($con, $_POST['gender'] ?? 'male');
        $birthDate           = mysqli_real_escape_string($con, $_POST['birthDate'] ?? '');
        $residential_address = trim(mysqli_real_escape_string($con, $_POST['residential_address'] ?? ''));
        $educationlevel      = mysqli_real_escape_string($con, $_POST['educationlevel'] ?? '');
        $workAbility         = mysqli_real_escape_string($con, $_POST['workAbility'] ?? '');
        $unable_reason       = mysqli_real_escape_string($con, $_POST['unable_reason'] ?? '');
        $income              = mysqli_real_escape_string($con, $_POST['income'] ?? '');
        $disability          = mysqli_real_escape_string($con, $_POST['disability'] ?? 'No');
        $typeAmountDamage    = trim(mysqli_real_escape_string($con, $_POST['typeAmountDamage'] ?? ''));
        $have_work           = mysqli_real_escape_string($con, $_POST['have_work'] ?? 'No');
        $work_type           = mysqli_real_escape_string($con, $_POST['work_type'] ?? '');
        $work_field          = trim(mysqli_real_escape_string($con, $_POST['work_field'] ?? ''));
        $c_jobStatus         = trim(mysqli_real_escape_string($con, $_POST['c_jobStatus'] ?? ''));

        if (!empty($fullname) && !empty($relationship_status)) {
            $sql = "UPDATE farmerfamilydb SET 
                        farmers_id               = '$farmerid',
                        fullname                 = '$fullname',
                        relationship             = '$relationship_status',
                        gender                   = '$gender',
                        birth_date               = '$birthDate',
                        education_level          = '$educationlevel',
                        residential_address      = '$residential_address',
                        have_work                = '$have_work',
                        work_type                = '$work_type',
                        work_field_wants_engage  = '$work_field',
                        disabilities             = '$disability',
                        type_of_damage           = '$typeAmountDamage',
                        able_to_work             = '$workAbility',
                        unable_reason            = '$unable_reason',
                        job_current_status       = '$c_jobStatus',
                        income                   = '$income'
                    WHERE id = '$farmerp'";

            if ($con->query($sql) === TRUE) {
                $successmsg = "Farmer family member data successfully updated!";
            } else {
                $errormsg = "Error updating farmer family data: " . $con->error;
            }
        } else {
            $errormsg = "Please enter the family member's full name and relationship status.";
        }
    }

    // Fetch existing family member record
    $q_fam = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE id = '$farmerp' LIMIT 1");
    $fam = mysqli_fetch_assoc($q_fam);

    if (!$fam) {
        $errormsg = "Farmer family member record not found (ID: $farmerp).";
    }

    // Determine current household head farmer ID
    $current_farmer_id = !empty($fam['farmers_id']) ? (int)$fam['farmers_id'] : (int)$farmerss;

    // Fetch household head info
    $head_info = null;
    if ($current_farmer_id > 0) {
        $q_head = mysqli_query($con, "SELECT id, fullname, reg_code_no FROM farmersdb WHERE id = '$current_farmer_id' LIMIT 1");
        $head_info = mysqli_fetch_assoc($q_head);
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | Edit Farmer Family Member</title>
  <meta name="description" content="Edit farmer family member information in the AAFUAMIS system.">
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
    .step-connector { flex: 0 0 50px; height: 2px; background: var(--border-color); border-radius: 2px; }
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

    /* Utility */
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width: 600px) { .form-row-2 { grid-template-columns: 1fr; } }
    .disabled-field { background: var(--bg-muted) !important; color: var(--text-muted) !important; }

    /* Member Badge */
    .member-meta-badge {
      display: inline-flex; align-items: center; gap: 8px;
      background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.25);
      border-radius: 9999px; padding: 4px 12px; font-size: 12px; color: #fff; font-weight: 600;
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
          <div class="col-sm-6"><h1>Edit Farmer Family</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="viewFarmerFamily.php">Family Members</a></li>
              <li class="breadcrumb-item active">Edit Member</li>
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
              <div class="hero-avatar"><i class="fas fa-user-edit"></i></div>
              <div class="hero-title-area">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                  <h4>Edit Farmer Family Member</h4>
                  <?php if (!empty($fam['reg_code_no'])): ?>
                    <span class="member-meta-badge">
                      <i class="fas fa-id-badge"></i> <?= htmlspecialchars($fam['reg_code_no']) ?>
                    </span>
                  <?php endif; ?>
                </div>
                <div class="sub">Update profile, relationship, education & socio-economic data</div>
              </div>
            </div>
            <a href="viewFarmerFamily.php" class="modal-close-btn" title="Back to Family List">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <!-- Step Navigator -->
          <div class="wizard-steps-nav">
            <div class="step-pill active" id="sp1" onclick="gotoStep(1)">
              <div class="step-num">1</div> Member & Household
            </div>
            <div class="step-connector" id="sc1"></div>
            <div class="step-pill" id="sp2" onclick="gotoStep(2)">
              <div class="step-num">2</div> Ability & Disability
            </div>
            <div class="step-connector" id="sc2"></div>
            <div class="step-pill" id="sp3" onclick="gotoStep(3)">
              <div class="step-num">3</div> Work & Economic Status
            </div>
          </div>

          <!-- Alerts -->
          <div style="padding: 0 32px; flex-shrink: 0;">
            <?php if ($successmsg): ?>
            <div class="reg-alert success" style="margin-top:16px;">
              <i class="fas fa-check-circle"></i>
              <div>
                <strong>Success!</strong> <?= htmlentities($successmsg) ?><br>
                <div class="mt-2 d-flex gap-2">
                  <a href="viewFarmerFamily.php"
                     style="display:inline-flex;align-items:center;gap:6px;background:var(--success);color:#fff;padding:6px 14px;border-radius:6px;text-decoration:none;font-size:13px;font-weight:600;">
                    <i class="fas fa-list"></i> View Family List
                  </a>
                  <a href="viewFarmer.php"
                     style="display:inline-flex;align-items:center;gap:6px;background:#065f46;color:#fff;padding:6px 14px;border-radius:6px;text-decoration:none;font-size:13px;font-weight:600;">
                    <i class="fas fa-users"></i> View Farmers
                  </a>
                </div>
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
          <form action="editFarmerFamily.php?cid=<?= htmlentities($farmerp) ?>" method="POST" id="editFamilyForm"
                style="display:flex;flex-direction:column;flex:1;min-height:0;overflow:hidden;">
            <div class="modal-body-scroll">

              <!-- STEP 1: Member & Household Info -->
              <div class="step-pane active" id="pane1">
                <div class="pane-section-title">
                  <i class="fas fa-user-friends"></i> Member & Household Information
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Head of Household (Farmer) <span style="color:var(--danger)">*</span></label>
                    <select name="household" id="household" class="form-control select2bs4" style="width: 100%;" required>
                      <?php if ($head_info): ?>
                        <option value="<?= htmlspecialchars($head_info['id']) ?>" selected>
                          <?= htmlspecialchars($head_info['fullname']) ?> (<?= htmlspecialchars($head_info['reg_code_no'] ?: 'No Code') ?>)
                        </option>
                      <?php endif; ?>
                      <?php
                        $q_other = mysqli_query($con, "SELECT id, fullname, reg_code_no FROM farmersdb WHERE users_id='$uid' AND id != '$current_farmer_id' ORDER BY fullname ASC");
                        while ($f_item = mysqli_fetch_assoc($q_other)):
                      ?>
                        <option value="<?= htmlspecialchars($f_item['id']) ?>">
                          <?= htmlspecialchars($f_item['fullname']) ?> (<?= htmlspecialchars($f_item['reg_code_no'] ?: 'No Code') ?>)
                        </option>
                      <?php endwhile; ?>
                    </select>
                    <div class="field-hint">Select the household head farmer this member belongs to</div>
                  </div>

                  <div>
                    <label class="form-label">Full Name of Family Member <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="family_fulname" id="family_fulname" class="form-control"
                           placeholder="Enter member's full name"
                           value="<?= htmlspecialchars($fam['fullname'] ?? '') ?>" required>
                    <div class="field-hint">First, middle, and last name</div>
                  </div>
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Relationship Status <span style="color:var(--danger)">*</span></label>
                    <?php $curr_rel = $fam['relationship'] ?? ''; ?>
                    <select name="relationship_status" id="relationship_status" class="form-control select2bs4" style="width: 100%;" required>
                      <option value="">Select relationship</option>
                      <?php
                        $relationships = [
                          'Father', 'Mother', 'Wife', 'Husband', 'Son', 'Daughter',
                          'Brother', 'Sister', 'Grandfather', 'Grandmother', 'Uncle', 'Aunt',
                          'Half-brother', 'Half-sister', 'Stepbrother', 'Stepsister',
                          'Stepson', 'Stepdaughter', 'Stepfather', 'Stepmother',
                          'Adopted son', 'Adopted daughter', 'Adoptive father', 'Adoptive mother', 'Other'
                        ];
                        foreach ($relationships as $rel):
                          $sel = (strcasecmp($curr_rel, $rel) === 0 || ($curr_rel === 'Houseband' && $rel === 'Husband')) ? 'selected' : '';
                      ?>
                        <option value="<?= htmlspecialchars($rel) ?>" <?= $sel ?>><?= htmlspecialchars($rel) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div>
                    <label class="form-label">Gender <span style="color:var(--danger)">*</span></label>
                    <?php $curr_gen = strtolower($fam['gender'] ?? 'male'); ?>
                    <select name="gender" id="gender" class="form-control select2bs4" style="width: 100%;" required>
                      <option value="male" <?= $curr_gen === 'male' ? 'selected' : '' ?>>Male</option>
                      <option value="female" <?= $curr_gen === 'female' ? 'selected' : '' ?>>Female</option>
                    </select>
                  </div>
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Birth Date</label>
                    <input type="date" name="birthDate" id="birthDate" class="form-control"
                           value="<?= htmlspecialchars($fam['birth_date'] ?? '') ?>">
                  </div>

                  <div>
                    <label class="form-label">Residential Address</label>
                    <input type="text" name="residential_address" id="residential_address" class="form-control"
                           placeholder="e.g. Seferi / House No / Area"
                           value="<?= htmlspecialchars($fam['residential_address'] ?? '') ?>">
                  </div>
                </div>

                <div class="form-row-1">
                  <label class="form-label">Education Level</label>
                  <?php $curr_edu = $fam['education_level'] ?? ''; ?>
                  <select name="educationlevel" id="educationlevel" class="form-control select2bs4" style="width: 100%;">
                    <option value="">Select education level</option>
                    <?php
                      $edu_levels = [
                        'Preschool/Kindergarten', 'Primary Education', 'Secondary Education',
                        'Higher Education', 'Vocational Education', 'Technical Education',
                        'Online Education', 'Adult Education', 'Special Education',
                        "Bachelor's Degree", "Master's Degree", 'Doctoral Degree (Ph.D.)',
                        'Uneducated', 'others'
                      ];
                      foreach ($edu_levels as $el):
                        $sel = (strcasecmp($curr_edu, $el) === 0 || ($curr_edu === 'Bachelors Degree' && $el === "Bachelor's Degree") || ($curr_edu === 'Masters Degree' && $el === "Master's Degree")) ? 'selected' : '';
                    ?>
                      <option value="<?= htmlspecialchars($el) ?>" <?= $sel ?>><?= htmlspecialchars($el) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <!-- STEP 2: Ability & Disability -->
              <div class="step-pane" id="pane2">
                <div class="pane-section-title">
                  <i class="fas fa-heartbeat"></i> Work Ability & Health Status
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Ability to Work <span style="color:var(--danger)">*</span></label>
                    <?php $curr_work_ability = strtolower($fam['able_to_work'] ?? 'able to work'); ?>
                    <select name="workAbility" id="workAbility" class="form-control select2bs4" style="width: 100%;" onchange="abWork()" required>
                      <option value="able to work" <?= $curr_work_ability === 'able to work' ? 'selected' : '' ?>>Able to work</option>
                      <option value="unable to work" <?= $curr_work_ability === 'unable to work' ? 'selected' : '' ?>>Unable to work</option>
                    </select>
                  </div>

                  <div id="reasonUnableWrap" style="<?= $curr_work_ability === 'unable to work' ? '' : 'display:none;' ?>">
                    <label class="form-label">Reason for Unable to Work</label>
                    <?php $curr_reason = $fam['unable_reason'] ?? ''; ?>
                    <select name="unable_reason" id="unable_reason" class="form-control select2bs4" style="width: 100%;" onchange="disab()">
                      <option value="">Have no problem</option>
                      <option value="Age" <?= $curr_reason === 'Age' ? 'selected' : '' ?>>Age</option>
                      <option value="Health" <?= $curr_reason === 'Health' ? 'selected' : '' ?>>Health</option>
                      <option value="Disability" <?= $curr_reason === 'Disability' ? 'selected' : '' ?>>Disability</option>
                    </select>
                  </div>
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Has Disability? <span style="color:var(--danger)">*</span></label>
                    <?php $curr_dis = $fam['disabilities'] ?? 'No'; ?>
                    <select name="disability" id="disability" class="form-control select2bs4" style="width: 100%;" onchange="disabilitys()" required>
                      <option value="No" <?= strcasecmp($curr_dis, 'No') === 0 ? 'selected' : '' ?>>No</option>
                      <option value="Yes" <?= strcasecmp($curr_dis, 'Yes') === 0 ? 'selected' : '' ?>>Yes</option>
                    </select>
                  </div>

                  <div id="disabilityTypeWrap" style="<?= (strcasecmp($curr_dis, 'Yes') === 0 || $curr_reason === 'Disability') ? '' : 'display:none;' ?>">
                    <label class="form-label">Disability Type & Amount of Damage</label>
                    <input type="text" name="typeAmountDamage" id="typeAmountDamage" class="form-control"
                           placeholder="Describe disability and extent of damage"
                           value="<?= htmlspecialchars($fam['type_of_damage'] ?? '') ?>">
                  </div>
                </div>
              </div>

              <!-- STEP 3: Work & Economic Status -->
              <div class="step-pane" id="pane3">
                <div class="pane-section-title">
                  <i class="fas fa-briefcase"></i> Employment & Socio-Economic Status
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Currently Employed / Has Work? <span style="color:var(--danger)">*</span></label>
                    <?php $curr_have_work = $fam['have_work'] ?? 'No'; ?>
                    <select name="have_work" id="have_work" class="form-control select2bs4" style="width: 100%;" required>
                      <option value="No" <?= strcasecmp($curr_have_work, 'No') === 0 ? 'selected' : '' ?>>No</option>
                      <option value="Yes" <?= strcasecmp($curr_have_work, 'Yes') === 0 ? 'selected' : '' ?>>Yes</option>
                    </select>
                  </div>

                  <div>
                    <label class="form-label">Income Status / ገቢ</label>
                    <?php $curr_inc = trim($fam['income'] ?? ''); ?>
                    <select name="income" id="income" class="form-control select2bs4" style="width: 100%;">
                      <option value="">--- Select Income Status ---</option>
                      <option value="ምንም ገቢ የለላቸዉ" <?= $curr_inc === 'ምንም ገቢ የለላቸዉ' ? 'selected' : '' ?>>ምንም ገቢ የለላቸዉ (No Income)</option>
                      <option value="ገቢ ያላቸዉ" <?= $curr_inc === 'ገቢ ያላቸዉ' ? 'selected' : '' ?>>ገቢ ያላቸዉ (Has Income)</option>
                    </select>
                  </div>
                </div>

                <div class="form-row-2">
                  <div>
                    <label class="form-label">Work Type / Sector (የስራ ዘርፍ)</label>
                    <?php $curr_work_type = trim($fam['work_type'] ?? ''); ?>
                    <select name="work_type" id="work_type" class="form-control select2bs4" style="width: 100%;">
                      <option value="">Select work sector</option>
                      <?php
                        $work_types = ['ከተማ ግብርና', 'ንግድ', 'ማንፋክቸሪንግ', 'ኮንስትራክሽን', 'በአገልግሎት', 'ማእድን ማውጣት'];
                        foreach ($work_types as $wt):
                          $sel = ($curr_work_type === $wt) ? 'selected' : '';
                      ?>
                        <option value="<?= htmlspecialchars($wt) ?>" <?= $sel ?>><?= htmlspecialchars($wt) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div>
                    <label class="form-label">Work Field Wants to Engage</label>
                    <input type="text" name="work_field" id="work_field" class="form-control"
                           placeholder="e.g. Trade, Farming, Services..."
                           value="<?= htmlspecialchars($fam['work_field_wants_engage'] ?? '') ?>">
                  </div>
                </div>

                <div class="form-row-1">
                  <label class="form-label">Current Job Status</label>
                  <input type="text" name="c_jobStatus" id="c_jobStatus" class="form-control"
                         placeholder="e.g. Self-employed, Daily laborer, Government employee..."
                         value="<?= htmlspecialchars($fam['job_current_status'] ?? '') ?>">
                </div>
              </div>

            </div><!-- /.modal-body-scroll -->

            <!-- Modal Footer Nav -->
            <div class="modal-footer-nav">
              <button type="button" class="btn-step btn-step-prev" id="btnPrev" onclick="stepNav(-1)" style="display:none;">
                <i class="fas fa-arrow-left"></i> Previous
              </button>
              <div class="step-progress-text" id="stepProgressText">Step 1 of 3</div>
              <div class="d-flex gap-2">
                <button type="button" class="btn-step btn-step-next" id="btnNext" onclick="stepNav(1)">
                  Continue <i class="fas fa-arrow-right"></i>
                </button>
                <button type="submit" name="submitfamily" class="btn-step btn-step-submit" id="btnSubmit" style="display:none;">
                  <i class="fas fa-save"></i> Save Changes
                </button>
              </div>
            </div>
          </form>

        </div><!-- /.reg-modal-box -->
      </div><!-- /.reg-modal-backdrop -->
    </section>
  </div><!-- /.content-wrapper -->

  <?php include("includes/footer.php"); ?>
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script>
  $(function () {
    $('.select2bs4').select2({
      theme: 'bootstrap4',
      dropdownParent: $('.reg-modal-box')
    });
  });

  var currentStep = 1;
  var totalSteps = 3;

  function gotoStep(n) {
    if (n < 1 || n > totalSteps) return;

    // Validate step 1 required fields when moving forward
    if (currentStep === 1 && n > 1) {
      var fname = document.getElementById('family_fulname').value.trim();
      var rel = document.getElementById('relationship_status').value.trim();
      if (!fname) {
        alert('Please enter the family member\'s full name.');
        document.getElementById('family_fulname').focus();
        return;
      }
      if (!rel) {
        alert('Please select a relationship status.');
        document.getElementById('relationship_status').focus();
        return;
      }
    }

    // Hide all panes & deactivate all pills
    for (var i = 1; i <= totalSteps; i++) {
      var pane = document.getElementById('pane' + i);
      var pill = document.getElementById('sp' + i);
      if (pane) pane.classList.remove('active');
      if (pill) {
        pill.classList.remove('active', 'completed');
        if (i < n) pill.classList.add('completed');
        else if (i === n) pill.classList.add('active');
      }
    }

    // Connectors
    for (var i = 1; i < totalSteps; i++) {
      var con = document.getElementById('sc' + i);
      if (con) con.classList.toggle('done', i < n);
    }

    var targetPane = document.getElementById('pane' + n);
    if (targetPane) targetPane.classList.add('active');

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
    document.getElementById('btnPrev').style.display = currentStep > 1 ? 'inline-flex' : 'none';
    document.getElementById('btnNext').style.display = currentStep < totalSteps ? 'inline-flex' : 'none';
    document.getElementById('btnSubmit').style.display = currentStep === totalSteps ? 'inline-flex' : 'none';
    document.getElementById('stepProgressText').textContent = 'Step ' + currentStep + ' of ' + totalSteps;
  }

  function abWork() {
    var val = document.getElementById('workAbility').value;
    var wrap = document.getElementById('reasonUnableWrap');
    if (wrap) wrap.style.display = (val === 'unable to work') ? '' : 'none';
  }

  function disabilitys() {
    var val = document.getElementById('disability').value;
    var wrap = document.getElementById('disabilityTypeWrap');
    if (wrap) wrap.style.display = (val === 'Yes') ? '' : 'none';
  }

  function disab() {
    var val = document.getElementById('unable_reason').value;
    var wrap = document.getElementById('disabilityTypeWrap');
    if (val === 'Disability') {
      if (wrap) wrap.style.display = '';
      $('#disability').val('Yes').trigger('change');
    }
  }

  updateNav();
</script>
</body>
</html>
<?php } ?>