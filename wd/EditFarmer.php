<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
$farmerID = intval($_GET['cid'] ?? $_POST['cid'] ?? 0);

if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}

// Permission Resolution
$can_edit = false;
if (!empty($uid)) {
    $u_res = mysqli_query($con, "SELECT userStatus FROM users WHERE id = '$uid' LIMIT 1");
    $u_row = mysqli_fetch_assoc($u_res);
    $u_status = $u_row['userStatus'] ?? '';
    if ($u_status === 'admin') {
        $can_edit = true;
    } else {
        $p_res = mysqli_query($con, "SELECT can_edit FROM permissions1 WHERE users_id = '$uid' LIMIT 1");
        if ($p_res && mysqli_num_rows($p_res) > 0) {
            $p_row = mysqli_fetch_assoc($p_res);
            $can_edit = ($p_row['can_edit'] === 'on');
        }
    }
}

$errormsg = "";
$successmsg = "";

// Handle Form Submission
if (isset($_POST['submitf'])) {
    if (!$can_edit) {
        $errormsg = "Permission Denied: You do not have permission to edit farmer records.";
    } else {
        $fullname         = mysqli_real_escape_string($con, trim($_POST['firstname'] ?? ''));
        $gender           = mysqli_real_escape_string($con, trim($_POST['gender'] ?? ''));
        $birthDate        = mysqli_real_escape_string($con, trim($_POST['birthDate'] ?? ''));
        $nation           = mysqli_real_escape_string($con, trim($_POST['nation'] ?? ''));
        $educationlevel   = mysqli_real_escape_string($con, trim($_POST['educationlevel'] ?? ''));

        $p_subcity        = mysqli_real_escape_string($con, trim($_POST['p_subcity'] ?? ''));
        $p_woreda         = mysqli_real_escape_string($con, trim($_POST['p_woreda'] ?? ''));
        $p_seferi         = mysqli_real_escape_string($con, trim($_POST['p_seferi'] ?? ''));
        $p_special_place  = mysqli_real_escape_string($con, trim($_POST['p_special_place'] ?? ''));
        $p_phone          = mysqli_real_escape_string($con, trim($_POST['p_phone'] ?? ''));

        $c_subcity        = mysqli_real_escape_string($con, trim($_POST['c_subcity'] ?? ''));
        $c_woreda         = mysqli_real_escape_string($con, trim($_POST['c_woreda'] ?? ''));
        $c_seferi         = mysqli_real_escape_string($con, trim($_POST['c_seferi'] ?? ''));
        $c_special_place  = mysqli_real_escape_string($con, trim($_POST['c_special_place'] ?? ''));
        $c_phone          = mysqli_real_escape_string($con, trim($_POST['c_phone'] ?? ''));

        $workAbility      = mysqli_real_escape_string($con, trim($_POST['workAbility'] ?? ''));
        $unable_reason    = mysqli_real_escape_string($con, trim($_POST['unable_reason'] ?? ''));
        $income           = mysqli_real_escape_string($con, trim($_POST['income'] ?? ''));
        $disability       = mysqli_real_escape_string($con, trim($_POST['disability'] ?? ''));
        $typeAmountDamage = mysqli_real_escape_string($con, trim($_POST['typeAmountDamage'] ?? ''));
        $have_work        = mysqli_real_escape_string($con, trim($_POST['have_work'] ?? ''));
        $work_type        = mysqli_real_escape_string($con, trim($_POST['work_type'] ?? ''));
        $work_field       = mysqli_real_escape_string($con, trim($_POST['work_field'] ?? ''));
        $c_jobStatus      = mysqli_real_escape_string($con, trim($_POST['c_jobStatus'] ?? ''));
        $farmerStatus     = mysqli_real_escape_string($con, trim($_POST['lifeStatus'] ?? 'live'));

        $frd = 0;
        if ($farmerStatus !== "live") {
            $farmers_q = mysqli_query($con, "SELECT replace_id FROM farmersdb WHERE id = '$farmerID' LIMIT 1");
            $ws = mysqli_fetch_array($farmers_q);
            $frd = intval($ws['replace_id'] ?? 0);
        }

        if (!empty($fullname)) {
            $sql = "UPDATE farmersdb SET 
                fullname='$fullname',
                birth_date='$birthDate',
                gender='$gender',
                nation='$nation',
                education_level='$educationlevel',
                p_subcity='$p_subcity',
                p_woreda='$p_woreda',
                p_seferi='$p_seferi',
                p_special_place='$p_special_place',
                p_phone_no='$p_phone',
                c_subcity='$c_subcity',
                c_woreda='$c_woreda',
                c_seferi='$c_seferi',
                c_special_place='$c_special_place',
                c_phone_no='$c_phone',
                able_to_work='$workAbility',
                unable_reason='$unable_reason',
                disability='$disability',
                type_of_damage='$typeAmountDamage',
                have_work='$have_work',
                work_type='$work_type',
                work_field_wants_engage='$work_field',
                job_current_status='$c_jobStatus',
                farmerStatus='$farmerStatus',
                replace_id='$frd',
                income='$income' 
                WHERE id ='$farmerID'";

            if (mysqli_query($con, $sql)) {
                $successmsg = "Farmer record successfully updated!";
            } else {
                $errormsg = "Error updating Farmer record: " . mysqli_error($con);
            }
        } else {
            $errormsg = "Please enter the Farmer's Full Name.";
        }
    }
}

// Fetch Farmer Record
$query = mysqli_query($con, "SELECT f.*, s.subcityname, w.woredaname FROM farmersdb f LEFT JOIN subcity s ON s.id = f.subcity_id LEFT JOIN woreda w ON w.id = f.woreda_id WHERE f.id='$farmerID' LIMIT 1");
$row = mysqli_fetch_array($query);

// Fetch Subcities list for datalist/autocomplete
$subcities_res = mysqli_query($con, "SELECT subcityname FROM subcity ORDER BY subcityname ASC");
$subcities = [];
if ($subcities_res) {
    while ($sc = mysqli_fetch_assoc($subcities_res)) {
        $subcities[] = $sc['subcityname'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Farmer | <?= htmlspecialchars($row['fullname'] ?? 'Record') ?> | AAFUAMIS</title>

  <!-- Google Font: Inter & Source Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #008785;
      --primary-dark: #006967;
      --primary-light: #e6f6f6;
      --accent: #f59e0b;
      --accent-light: #fef3c7;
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
      min-height: 100vh;
      margin: 0;
      padding: 0;
      overflow-x: hidden;
    }

    /* Modal Backdrop Layer */
    .farmer-modal-backdrop {
      position: fixed;
      inset: 0;
      background: radial-gradient(circle at center, rgba(15, 23, 42, 0.75) 0%, rgba(2, 6, 23, 0.92) 100%);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      z-index: 1040;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      overflow-y: auto;
    }

    /* Multi-Step Modal Container */
    .farmer-modal-box {
      background: var(--bg-surface);
      width: 100%;
      max-width: 960px;
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-modal);
      border: 1px solid rgba(255, 255, 255, 0.2);
      display: flex;
      flex-direction: column;
      height: 90vh;
      max-height: 880px;
      min-height: 480px;
      animation: modalFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
      overflow: hidden;
      position: relative;
    }

    @keyframes modalFadeIn {
      from {
        opacity: 0;
        transform: translateY(24px) scale(0.97);
      }
      to {
        opacity: 1;
        transform: translateY(0) scale(1);
      }
    }

    /* Header */
    .modal-hero-header {
      background: linear-gradient(135deg, #008785 0%, #005655 100%);
      color: #ffffff;
      padding: 22px 28px 18px;
      position: relative;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .modal-hero-header .hero-meta {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .hero-avatar {
      width: 52px;
      height: 52px;
      background: rgba(255, 255, 255, 0.2);
      border: 2px solid rgba(255, 255, 255, 0.4);
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .hero-title-area h4 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
      letter-spacing: -0.02em;
    }

    .hero-title-area .sub {
      margin-top: 4px;
      font-size: 13px;
      color: rgba(255, 255, 255, 0.85);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .badge-code {
      background: rgba(255, 255, 255, 0.25);
      padding: 2px 8px;
      border-radius: 6px;
      font-weight: 600;
      font-family: monospace;
      font-size: 12px;
    }

    .badge-live-status {
      padding: 2px 8px;
      border-radius: 6px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .badge-live { background: #10b981; color: #fff; }
    .badge-unlive { background: #ef4444; color: #fff; }

    .modal-close-btn {
      background: rgba(255, 255, 255, 0.15);
      border: none;
      color: #ffffff;
      width: 36px;
      height: 36px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.2s ease;
      text-decoration: none !important;
    }
    .modal-close-btn:hover {
      background: rgba(255, 255, 255, 0.3);
      color: #ffffff;
      transform: rotate(90deg);
    }

    /* Stepper Navigation Bar */
    .wizard-steps-nav {
      background: var(--bg-muted);
      border-bottom: 1px solid var(--border-color);
      padding: 12px 24px 0;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: relative;
    }

    .step-pill {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      padding: 10px 14px 14px;
      cursor: pointer;
      position: relative;
      transition: all 0.2s ease;
      color: var(--text-muted);
      font-weight: 600;
      font-size: 13.5px;
      user-select: none;
      border-bottom: 3px solid transparent;
      margin-bottom: -1px;
    }

    .step-pill:hover {
      color: var(--primary);
    }

    .step-num {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      background: #e2e8f0;
      color: #475569;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: 700;
      transition: all 0.2s ease;
    }

    .step-pill.active {
      color: var(--primary);
      border-bottom-color: var(--primary);
    }
    .step-pill.active .step-num {
      background: var(--primary);
      color: #ffffff;
      box-shadow: 0 0 0 4px var(--primary-light);
    }

    .step-pill.completed {
      color: #059669;
    }
    .step-pill.completed .step-num {
      background: #10b981;
      color: #ffffff;
    }

    /* Animated Wizard Progress Line */
    .wizard-progress-bar {
      height: 3px;
      background: #e2e8f0;
      width: 100%;
    }
    .wizard-progress-fill {
      height: 100%;
      background: linear-gradient(90deg, #008785, #10b981);
      width: 25%;
      transition: width 0.3s ease;
    }

    /* Modal Form Body */
    .modal-scroll-body {
      padding: 24px 28px;
      overflow-y: auto;
      overflow-x: hidden;
      flex: 1;
      min-height: 0;
      scroll-behavior: smooth;
    }
    .modal-scroll-body::-webkit-scrollbar { width: 8px; }
    .modal-scroll-body::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 4px; }
    .modal-scroll-body::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    .modal-scroll-body::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    .select2-container { z-index: 1060 !important; }

    .step-pane {
      display: none;
      animation: stepFade 0.25s ease-out;
    }
    .step-pane.active {
      display: block;
    }

    @keyframes stepFade {
      from { opacity: 0; transform: translateX(10px); }
      to { opacity: 1; transform: translateX(0); }
    }

    /* Step Section Banner */
    .step-section-banner {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 20px;
      padding-bottom: 12px;
      border-bottom: 1px dashed var(--border-color);
    }
    .step-section-banner .banner-icon {
      width: 38px;
      height: 38px;
      background: var(--primary-light);
      color: var(--primary);
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 17px;
    }
    .step-section-banner h5 {
      margin: 0;
      font-size: 16px;
      font-weight: 700;
      color: var(--text-main);
    }
    .step-section-banner p {
      margin: 2px 0 0;
      font-size: 12px;
      color: var(--text-muted);
    }

    /* Form Grid Controls */
    .form-grid-2 {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px 20px;
    }
    .form-grid-full {
      grid-column: 1 / -1;
    }

    @media (max-width: 768px) {
      .form-grid-2 {
        grid-template-columns: 1fr;
      }
      .step-pill span.step-title {
        display: none;
      }
    }

    .custom-fg {
      display: flex;
      flex-direction: column;
      gap: 5px;
    }

    .custom-fg label {
      font-size: 12.5px;
      font-weight: 600;
      color: #334155;
      margin-bottom: 0;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .custom-fg label i {
      color: var(--primary);
      font-size: 12px;
      opacity: 0.85;
    }

    .custom-fg .form-control,
    .custom-fg select.form-control {
      height: 42px;
      border: 1.5px solid #cbd5e1;
      border-radius: 8px;
      padding: 8px 12px;
      font-size: 13.5px;
      color: #1e293b;
      background-color: #ffffff;
      transition: all 0.15s ease-in-out;
      box-shadow: none;
    }

    .custom-fg .form-control:focus,
    .custom-fg select.form-control:focus {
      border-color: var(--primary);
      background-color: #ffffff;
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
      outline: none;
    }

    /* Footer Buttons Bar */
    .modal-action-footer {
      background: var(--bg-muted);
      border-top: 1px solid var(--border-color);
      padding: 14px 28px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }

    .btn-step-action {
      height: 42px;
      padding: 0 20px;
      font-size: 13.5px;
      font-weight: 600;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      cursor: pointer;
      transition: all 0.2s ease;
      border: 1.5px solid transparent;
      text-decoration: none !important;
    }

    .btn-step-prev {
      background: #ffffff;
      border-color: #cbd5e1;
      color: #475569;
    }
    .btn-step-prev:hover {
      background: #f1f5f9;
      color: #1e293b;
    }

    .btn-step-next {
      background: var(--primary);
      color: #ffffff;
      border-color: var(--primary);
    }
    .btn-step-next:hover {
      background: var(--primary-dark);
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(0, 135, 133, 0.25);
    }

    .btn-step-save {
      background: #10b981;
      color: #ffffff;
      border-color: #10b981;
    }
    .btn-step-save:hover {
      background: #059669;
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    }

    .btn-step-cancel {
      color: #64748b;
      background: transparent;
      border-color: transparent;
    }
    .btn-step-cancel:hover {
      color: #dc2626;
      background: #fee2e2;
    }

    /* Alerts */
    .flash-alert {
      padding: 12px 18px;
      border-radius: 8px;
      margin-bottom: 18px;
      font-size: 13.5px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .flash-alert.success {
      background: #ecfdf5;
      color: #065f46;
      border: 1px solid #a7f3d0;
    }
    .flash-alert.danger {
      background: #fef2f2;
      color: #991b1b;
      border: 1px solid #fecaca;
    }
  </style>
</head>
<body>

<div class="farmer-modal-backdrop">
  <div class="farmer-modal-box">

    <!-- Modal Header -->
    <div class="modal-hero-header">
      <div class="hero-meta">
        <div class="hero-avatar">
          <i class="fas fa-user-edit"></i>
        </div>
        <div class="hero-title-area">
          <h4>Edit Farmer Information <span style="font-weight:400; opacity:0.85;">(የአርሶ አደር መረጃ)</span></h4>
          <div class="sub">
            <span class="badge-code"><i class="fas fa-id-card mr-1"></i> <?= htmlspecialchars($row['reg_code_no'] ?? 'N/A') ?></span>
            <span>&bull;</span>
            <strong><?= htmlspecialchars($row['fullname'] ?? 'Farmer Record') ?></strong>
            <span>&bull;</span>
            <span class="badge-live-status <?= ($row['farmerStatus'] === 'live') ? 'badge-live' : 'badge-unlive' ?>">
              <?= htmlspecialchars($row['farmerStatus'] ?? 'live') ?>
            </span>
          </div>
        </div>
      </div>
      <a href="viewFarmer.php" class="modal-close-btn" title="Back to Farmers List">
        <i class="fas fa-times"></i>
      </a>
    </div>

    <!-- Stepper Navigation -->
    <div class="wizard-steps-nav">
      <div class="step-pill active" id="pill-1" onclick="jumpToStep(1)">
        <div class="step-num" id="snum-1">1</div>
        <span class="step-title">1. የግል መረጃ (Basic)</span>
      </div>
      <div class="step-pill" id="pill-2" onclick="jumpToStep(2)">
        <div class="step-num" id="snum-2">2</div>
        <span class="step-title">2. የቀድሞ አድራሻ (Prev Address)</span>
      </div>
      <div class="step-pill" id="pill-3" onclick="jumpToStep(3)">
        <div class="step-num" id="snum-3">3</div>
        <span class="step-title">3. የአሁን አድራሻ (Current Address)</span>
      </div>
      <div class="step-pill" id="pill-4" onclick="jumpToStep(4)">
        <div class="step-num" id="snum-4">4</div>
        <span class="step-title">4. ስራና ሁኔታ (Work &amp; Status)</span>
      </div>
    </div>
    <div class="wizard-progress-bar">
      <div class="wizard-progress-fill" id="progressFill"></div>
    </div>

    <!-- Modal Scroll Body & Form -->
    <form method="POST" action="EditFarmer.php?cid=<?= $farmerID ?>" id="farmerEditForm" class="d-flex flex-column" style="flex:1; min-height:0; overflow:hidden;">
      <input type="hidden" name="cid" value="<?= $farmerID ?>">

      <div class="modal-scroll-body">
        <?php if (!empty($successmsg)): ?>
          <div class="flash-alert success">
            <i class="fas fa-check-circle fa-lg"></i>
            <div>
              <strong>Success!</strong> <?= htmlspecialchars($successmsg) ?>
              <div class="mt-1">
                <a href="viewFarmer.php" class="text-success font-weight-bold" style="text-decoration:underline;">&larr; Return to Farmer Registry</a>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($errormsg)): ?>
          <div class="flash-alert danger">
            <i class="fas fa-exclamation-triangle fa-lg"></i>
            <div><strong>Error!</strong> <?= htmlspecialchars($errormsg) ?></div>
          </div>
        <?php endif; ?>

        <!-- STEP 1: Basic Information -->
        <div class="step-pane active" id="step-pane-1">
          <div class="step-section-banner">
            <div class="banner-icon"><i class="fas fa-user"></i></div>
            <div>
              <h5>Step 1: Household Personal &amp; Basic Data</h5>
              <p>የአርሶ አደሩ የግል እና ቤተሰባዊ መሰረታዊ መረጃዎች</p>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="custom-fg form-grid-full">
              <label for="firstname"><i class="fas fa-user-tag"></i> Full Name of Household (የአባወራው/እመወራዋ ሙሉ ስም) <span class="text-danger">*</span></label>
              <input type="text" name="firstname" id="firstname" class="form-control" required value="<?= htmlspecialchars($row['fullname'] ?? '', ENT_QUOTES) ?>" placeholder="Enter complete full name">
            </div>

            <div class="custom-fg">
              <label for="gender"><i class="fas fa-venus-mars"></i> Gender (ፆታ)</label>
              <select name="gender" id="gender" class="form-control">
                <option value="male" <?= ($row['gender'] === 'male') ? 'selected' : '' ?>>Male (ወንድ)</option>
                <option value="female" <?= ($row['gender'] === 'female') ? 'selected' : '' ?>>Female (ሴት)</option>
              </select>
            </div>

            <div class="custom-fg">
              <label for="birthDate"><i class="fas fa-calendar-alt"></i> Birth Date (የትውልድ ቀን)</label>
              <input type="date" name="birthDate" id="birthDate" class="form-control" value="<?= htmlspecialchars($row['birth_date'] ?? '', ENT_QUOTES) ?>">
            </div>

            <div class="custom-fg">
              <label for="nation"><i class="fas fa-flag"></i> Nation / Ethnicity (ብሔር)</label>
              <input type="text" name="nation" id="nation" class="form-control" value="<?= htmlspecialchars($row['nation'] ?? '', ENT_QUOTES) ?>" placeholder="e.g. Ethiopian, Oromo, Amhara, etc.">
            </div>

            <div class="custom-fg">
              <label for="educationlevel"><i class="fas fa-graduation-cap"></i> Education Level (የትምህርት ደረጃ)</label>
              <select name="educationlevel" id="educationlevel" class="form-control">
                <?php
                  $edu_options = [
                    "Uneducated" => "Uneducated (ያልተማረ)",
                    "Preschool/Kindergarten" => "Preschool / Kindergarten",
                    "Primary Education" => "Primary Education (1-8)",
                    "Secondary Education" => "Secondary Education (9-12)",
                    "Vocational Education" => "Vocational Education (TVET)",
                    "Technical Education" => "Technical Education",
                    "Diploma" => "Diploma",
                    "Bachelors Degree" => "Bachelor's Degree",
                    "Masters Degree" => "Master's Degree",
                    "Doctoral Degree (Ph.D.)" => "Doctoral Degree (Ph.D.)",
                    "Adult Education" => "Adult Education (የጎልማሶች ትምህርት)",
                    "Special Education" => "Special Education",
                    "Online Education" => "Online Education",
                    "others" => "Others"
                  ];
                  $current_edu = $row['education_level'] ?? '';
                  if (!empty($current_edu) && !array_key_exists($current_edu, $edu_options)) {
                      $edu_options[$current_edu] = $current_edu;
                  }
                  foreach ($edu_options as $val => $lbl):
                ?>
                  <option value="<?= htmlspecialchars($val) ?>" <?= ($current_edu === $val) ? 'selected' : '' ?>><?= htmlspecialchars($lbl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>

        <!-- STEP 2: Previous Address -->
        <div class="step-pane" id="step-pane-2">
          <div class="step-section-banner">
            <div class="banner-icon"><i class="fas fa-map-marked-alt"></i></div>
            <div>
              <h5>Step 2: Previous Address Details</h5>
              <p>አርሶ አደሩ ቀደም ሲል ይኖርበት የነበረው አድራሻ መረጃ</p>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="custom-fg">
              <label for="p_subcity"><i class="fas fa-city"></i> Previous Subcity (የቀድሞ ክፍለ ከተማ)</label>
              <input type="text" name="p_subcity" id="p_subcity" class="form-control" list="subcityList" value="<?= htmlspecialchars($row['p_subcity'] ?? '', ENT_QUOTES) ?>" placeholder="Select or type subcity">
            </div>

            <div class="custom-fg">
              <label for="p_woreda"><i class="fas fa-map-pin"></i> Previous Woreda (የቀድሞ ወረዳ)</label>
              <input type="text" name="p_woreda" id="p_woreda" class="form-control" value="<?= htmlspecialchars($row['p_woreda'] ?? '', ENT_QUOTES) ?>" placeholder="e.g. 05, Woreda 1">
            </div>

            <div class="custom-fg">
              <label for="p_seferi"><i class="fas fa-compass"></i> Previous Seferi (የቀድሞ ሰፈር)</label>
              <input type="text" name="p_seferi" id="p_seferi" class="form-control" value="<?= htmlspecialchars($row['p_seferi'] ?? '', ENT_QUOTES) ?>" placeholder="e.g. Kombe, Kebele 02">
            </div>

            <div class="custom-fg">
              <label for="p_special_place"><i class="fas fa-landmark"></i> Previous Special Place (የቀድሞ ልዩ ቦታ)</label>
              <input type="text" name="p_special_place" id="p_special_place" class="form-control" value="<?= htmlspecialchars($row['p_special_place'] ?? '', ENT_QUOTES) ?>" placeholder="e.g. Near St. Michael Church">
            </div>

            <div class="custom-fg form-grid-full">
              <label for="p_phone"><i class="fas fa-phone-alt"></i> Previous Phone Number (የቀድሞ ስልክ ቁጥር)</label>
              <input type="text" name="p_phone" id="p_phone" class="form-control" value="<?= htmlspecialchars($row['p_phone_no'] ?? '', ENT_QUOTES) ?>" placeholder="09XX-XXX-XXX">
            </div>
          </div>
        </div>

        <!-- STEP 3: Current Address -->
        <div class="step-pane" id="step-pane-3">
          <div class="step-section-banner">
            <div class="banner-icon"><i class="fas fa-home"></i></div>
            <div>
              <h5>Step 3: Current Address Details</h5>
              <p>አርሶ አደሩ በአሁኑ ወቅት የሚገኝበት ትክክለኛ አድራሻ</p>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="custom-fg">
              <label for="c_subcity"><i class="fas fa-city"></i> Current Subcity (የአሁን ክፍለ ከተማ)</label>
              <input type="text" name="c_subcity" id="c_subcity" class="form-control" list="subcityList" value="<?= htmlspecialchars($row['c_subcity'] ?? '', ENT_QUOTES) ?>" placeholder="Select or type current subcity">
            </div>

            <div class="custom-fg">
              <label for="c_woreda"><i class="fas fa-map-pin"></i> Current Woreda (የአሁን ወረዳ)</label>
              <input type="text" name="c_woreda" id="c_woreda" class="form-control" value="<?= htmlspecialchars($row['c_woreda'] ?? '', ENT_QUOTES) ?>" placeholder="Current Woreda">
            </div>

            <div class="custom-fg">
              <label for="c_seferi"><i class="fas fa-compass"></i> Current Seferi (የአሁን ሰፈር)</label>
              <input type="text" name="c_seferi" id="c_seferi" class="form-control" value="<?= htmlspecialchars($row['c_seferi'] ?? '', ENT_QUOTES) ?>" placeholder="Current Seferi / Neighborhood">
            </div>

            <div class="custom-fg">
              <label for="c_special_place"><i class="fas fa-landmark"></i> Current Special Place (የአሁን ልዩ ቦታ)</label>
              <input type="text" name="c_special_place" id="c_special_place" class="form-control" value="<?= htmlspecialchars($row['c_special_place'] ?? '', ENT_QUOTES) ?>" placeholder="Notable landmark">
            </div>

            <div class="custom-fg form-grid-full">
              <label for="c_phone"><i class="fas fa-phone-alt"></i> Current Phone Number (የአሁን ስልክ ቁጥር)</label>
              <input type="text" name="c_phone" id="c_phone" class="form-control" value="<?= htmlspecialchars($row['c_phone_no'] ?? '', ENT_QUOTES) ?>" placeholder="09XX-XXX-XXX">
            </div>
          </div>
        </div>

        <!-- STEP 4: Work, Health & Socio-Economic Status -->
        <div class="step-pane" id="step-pane-4">
          <div class="step-section-banner">
            <div class="banner-icon"><i class="fas fa-briefcase"></i></div>
            <div>
              <h5>Step 4: Employment, Health &amp; Living Status</h5>
              <p>የስራ አቅም፣ የጤና ሁኔታ፣ የገቢ ደረጃ እና የህይወት ሁኔታ</p>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="custom-fg">
              <label for="workAbility"><i class="fas fa-dumbbell"></i> Ability to Work (የመስራት አቅም)</label>
              <select name="workAbility" id="workAbility" class="form-control">
                <option value="able to work" <?= ($row['able_to_work'] === 'able to work') ? 'selected' : '' ?>>Able to work (የመስራት አቅም ያለው)</option>
                <option value="unable to work" <?= ($row['able_to_work'] === 'unable to work') ? 'selected' : '' ?>>Unable to work (የመስራት አቅም የሌለው)</option>
              </select>
            </div>

            <div class="custom-fg">
              <label for="unable_reason"><i class="fas fa-question-circle"></i> Reason of Unable to Work (አቅም የሌለበት ምክንያት)</label>
              <select name="unable_reason" id="unable_reason" class="form-control">
                <option value="">--- None / አልተጠቀሰም ---</option>
                <option value="Age" <?= ($row['unable_reason'] === 'Age') ? 'selected' : '' ?>>Age (እድሜ)</option>
                <option value="Health" <?= ($row['unable_reason'] === 'Health') ? 'selected' : '' ?>>Health (ጤና ችግር)</option>
                <option value="Disability" <?= ($row['unable_reason'] === 'Disability') ? 'selected' : '' ?>>Disability (የአካል ጉዳት)</option>
              </select>
            </div>

            <div class="custom-fg">
              <label for="disability"><i class="fas fa-wheelchair"></i> Disability (የአካል ጉዳት)</label>
              <select name="disability" id="disability" class="form-control">
                <option value="No" <?= ($row['disability'] === 'No' || empty($row['disability'])) ? 'selected' : '' ?>>No (የለውም)</option>
                <option value="Yes" <?= ($row['disability'] === 'Yes') ? 'selected' : '' ?>>Yes (አለው)</option>
              </select>
            </div>

            <div class="custom-fg">
              <label for="typeAmountDamage"><i class="fas fa-crutch"></i> Damage Type &amp; Amount (የጉዳቱ አይነትና መጠን)</label>
              <input type="text" name="typeAmountDamage" id="typeAmountDamage" class="form-control" value="<?= htmlspecialchars($row['type_of_damage'] ?? '', ENT_QUOTES) ?>" placeholder="e.g. Leg, Eye, Hand damage">
            </div>

            <div class="custom-fg">
              <label for="have_work"><i class="fas fa-user-check"></i> Has Current Work? (ስራ አለው/ላት?)</label>
              <select name="have_work" id="have_work" class="form-control">
                <option value="Yes" <?= ($row['have_work'] === 'Yes') ? 'selected' : '' ?>>Yes (አለው)</option>
                <option value="No" <?= ($row['have_work'] === 'No') ? 'selected' : '' ?>>No (የለውም)</option>
              </select>
            </div>

            <div class="custom-fg">
              <label for="income"><i class="fas fa-coins"></i> Income Level (የገቢ ሁኔታ)</label>
              <select name="income" id="income" class="form-control">
                <option value="">--- Select Income ---</option>
                <option value="ምንም ገቢ የለላቸዉ " <?= (trim($row['income'] ?? '') === 'ምንም ገቢ የለላቸዉ') ? 'selected' : '' ?>>ምንም ገቢ የሌላቸው (No Income)</option>
                <option value="ገቢ ያላቸዉ" <?= (trim($row['income'] ?? '') === 'ገቢ ያላቸዉ') ? 'selected' : '' ?>>ገቢ ያላቸው (Has Income)</option>
              </select>
            </div>

            <div class="custom-fg">
              <label for="work_type"><i class="fas fa-industry"></i> Work Type / Sector (የስራ ዘርፍ)</label>
              <select name="work_type" id="work_type" class="form-control">
                <?php
                  $work_types = ["ከተማ ግብርና", "ንግድ", "ማንፋክቸሪንግ", "ኮንስትራክሽን", "በአገልግሎት", "ማእድን ማውጣት"];
                  $cur_wt = trim($row['work_type'] ?? '');
                  if (!empty($cur_wt) && !in_array($cur_wt, $work_types)) {
                      $work_types[] = $cur_wt;
                  }
                  foreach ($work_types as $wt):
                ?>
                  <option value="<?= htmlspecialchars($wt) ?>" <?= ($cur_wt === $wt) ? 'selected' : '' ?>><?= htmlspecialchars($wt) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="custom-fg">
              <label for="work_field"><i class="fas fa-bullseye"></i> Desired Work Field (ሊሰማሩበት የሚፈልጉት)</label>
              <input type="text" name="work_field" id="work_field" class="form-control" value="<?= htmlspecialchars($row['work_field_wants_engage'] ?? '', ENT_QUOTES) ?>" placeholder="Field of interest">
            </div>

            <div class="custom-fg">
              <label for="c_jobStatus"><i class="fas fa-tasks"></i> Current Job Status (የስራ ሁኔታ)</label>
              <input type="text" name="c_jobStatus" id="c_jobStatus" class="form-control" value="<?= htmlspecialchars($row['job_current_status'] ?? '', ENT_QUOTES) ?>" placeholder="Current status description">
            </div>

            <div class="custom-fg">
              <label for="lifeStatus"><i class="fas fa-heartbeat"></i> Farmer Life Status (የአርሶ አደሩ ሁኔታ)</label>
              <select name="lifeStatus" id="lifeStatus" class="form-control">
                <option value="live" <?= ($row['farmerStatus'] === 'live') ? 'selected' : '' ?>>Live (በህይወት ያለ)</option>
                <option value="unlive" <?= ($row['farmerStatus'] === 'unlive') ? 'selected' : '' ?>>Unlive (የተተካ / ያረፈ)</option>
              </select>
            </div>
          </div>
        </div>

      </div><!-- /.modal-scroll-body -->

      <!-- Footer Buttons -->
      <div class="modal-action-footer">
        <div>
          <a href="viewFarmer.php" class="btn-step-action btn-step-cancel">
            <i class="fas fa-arrow-left"></i> Back to List
          </a>
        </div>

        <div class="d-flex align-items-center" style="gap:10px;">
          <button type="button" class="btn-step-action btn-step-prev" id="btnPrev" onclick="stepNav(-1)" style="display:none;">
            <i class="fas fa-chevron-left"></i> Previous
          </button>
          
          <button type="button" class="btn-step-action btn-step-next" id="btnNext" onclick="stepNav(1)">
            Next <i class="fas fa-chevron-right"></i>
          </button>

          <?php if ($can_edit): ?>
            <button type="submit" name="submitf" class="btn-step-action btn-step-save" id="btnSave">
              <i class="fas fa-save"></i> Save Changes
            </button>
          <?php else: ?>
            <span class="badge badge-warning p-2"><i class="fas fa-lock mr-1"></i> Read-only</span>
          <?php endif; ?>
        </div>
      </div>
    </form>

  </div><!-- /.farmer-modal-box -->
</div><!-- /.farmer-modal-backdrop -->

<!-- Datalist for Subcities -->
<datalist id="subcityList">
  <?php foreach ($subcities as $sc): ?>
    <option value="<?= htmlspecialchars($sc) ?>">
  <?php endforeach; ?>
</datalist>

<script>
var currentStep = 1;
var totalSteps = 4;

function updateStepUI() {
  // Update Step Panes
  for (var i = 1; i <= totalSteps; i++) {
    var pane = document.getElementById('step-pane-' + i);
    var pill = document.getElementById('pill-' + i);
    var snum = document.getElementById('snum-' + i);

    if (i === currentStep) {
      pane.classList.add('active');
      pill.classList.add('active');
      pill.classList.remove('completed');
      snum.innerHTML = i;
    } else if (i < currentStep) {
      pane.classList.remove('active');
      pill.classList.remove('active');
      pill.classList.add('completed');
      snum.innerHTML = '<i class="fas fa-check" style="font-size:11px;"></i>';
    } else {
      pane.classList.remove('active');
      pill.classList.remove('active');
      pill.classList.remove('completed');
      snum.innerHTML = i;
    }
  }

  // Update Progress Fill
  var fillPct = (currentStep / totalSteps) * 100;
  document.getElementById('progressFill').style.width = fillPct + '%';

  // Toggle Prev Button
  var btnPrev = document.getElementById('btnPrev');
  if (currentStep === 1) {
    btnPrev.style.display = 'none';
  } else {
    btnPrev.style.display = 'inline-flex';
  }

  // Toggle Next / Save Button styling
  var btnNext = document.getElementById('btnNext');
  if (currentStep === totalSteps) {
    btnNext.style.display = 'none';
  } else {
    btnNext.style.display = 'inline-flex';
  }

  // Scroll to top of modal body on step change
  var scrollBody = document.querySelector('.modal-scroll-body');
  if (scrollBody) scrollBody.scrollTop = 0;
}

function stepNav(delta) {
  // Validate Step 1 before leaving
  if (currentStep === 1 && delta > 0) {
    var fnInput = document.getElementById('firstname');
    if (!fnInput.value.trim()) {
      fnInput.focus();
      fnInput.style.borderColor = '#ef4444';
      alert('Please enter the Farmer Full Name before proceeding.');
      return;
    } else {
      fnInput.style.borderColor = '#cbd5e1';
    }
  }

  var targetStep = currentStep + delta;
  if (targetStep >= 1 && targetStep <= totalSteps) {
    currentStep = targetStep;
    updateStepUI();
  }
}

function jumpToStep(step) {
  if (step >= 1 && step <= totalSteps) {
    // If jumping forward from step 1, ensure name is not empty
    if (currentStep === 1 && step > 1) {
      var fnInput = document.getElementById('firstname');
      if (!fnInput.value.trim()) {
        fnInput.focus();
        fnInput.style.borderColor = '#ef4444';
        alert('Please enter the Farmer Full Name first.');
        return;
      }
    }
    currentStep = step;
    updateStepUI();
  }
}

// Keyboard arrow navigation
document.addEventListener('keydown', function(e) {
  if (e.target.tagName === 'INPUT' || e.target.tagName === 'SELECT' || e.target.tagName === 'TEXTAREA') {
    return; // Don't trigger when user is typing
  }
  if (e.key === 'ArrowRight' && currentStep < totalSteps) {
    stepNav(1);
  } else if (e.key === 'ArrowLeft' && currentStep > 1) {
    stepNav(-1);
  } else if (e.key === 'Escape') {
    window.location.href = 'viewFarmer.php';
  }
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
  updateStepUI();
});
</script>
</body>
</html>