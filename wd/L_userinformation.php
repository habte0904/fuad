<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg = "";
$successmsg = "";
$fillmessage = "";
$uid = $_SESSION['id'];
$printID = "";
$uniqueUserID = "";

if (strlen($_SESSION['wadmin']) == 0) {
    header('location:../index.php');
    exit;
} else {
    function validateFullName($fullName) {
        $fullName = trim($fullName);
        $fullNameRegex = "/^[a-zA-Z]+([ '-][a-zA-Z]+)* [a-zA-Z]+([ '-][a-zA-Z]+)*$/";
        return preg_match($fullNameRegex, $fullName);
    }

    function validateBirthDate($birthDate) {
        $currentYear = date("Y");
        $birthYear = date("Y", strtotime($birthDate));
        return $birthYear <= $currentYear;
    }

    function validateYear($year) {
        $currentYear = date("Y");
        if (preg_match('/^\d{4}$/', $year) && $year >= 1980 && $year <= $currentYear) {
            return true;
        } else {
            return false;
        }
    }

    if (isset($_POST['submitf'])) {
        $required_fields = ['firstname', 'gender', 'birthDate', 'work_type', 'block', 'phone', 'reg_year'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $errormsg = "All required fields must be filled!";
                break;
            }
        }

        if (empty($errormsg)) {
            $companyName = "L";
            $fullname = trim($_POST['firstname']);
            $gender = $_POST['gender'];
            $birthDate = $_POST['birthDate'];
            $block = trim($_POST['block']);
            $work_type = $_POST['work_type'];
            $phone = trim($_POST['phone']);
            $reg_year = trim($_POST['reg_year'] ?? '');

            $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
            $ns = mysqli_fetch_array($st);

            $woreda_id = $ns['woreda_id'];
            $subcity_id = $ns['workplace'];
            $approval = 0;

            $sql = mysqli_query($con, "SELECT * FROM l_userinformation WHERE phone = '$phone'");
            $count = mysqli_num_rows($sql);
            if ($count > 0) {
                $errormsg = "Already Registered with this phone number: " . $phone;
            } else {
                function generateUniqueUserID($companyName, $subcity, $woredaID, $userID) {
                    return $companyName . "" . $subcity . "U0I" . $woredaID . "" . $userID;
                }
                function generateUniqueUserID1($filenames, $fileID) {
                    return $fileID . "" . $filenames;
                }

                $insert_sql = "INSERT INTO l_userinformation (fullname,birth_date,gender,blocks, phone ,work_type, reg_year, subcity_id ,woreda_id ,users_id,approval) 
                              VALUES ('$fullname','$birthDate','$gender','$block','$phone','$work_type','$reg_year','$subcity_id','$woreda_id','$uid','$approval')";

                if ($con->query($insert_sql) === TRUE) {
                    $last_inserted_id = $con->insert_id;
                    $printID = $last_inserted_id;

                    $wid = mysqli_query($con, "SELECT * FROM l_userinformation WHERE id = '$last_inserted_id'");
                    $w = mysqli_fetch_array($wid);
                    $woredaID = $w['woreda_id'];
                    $subcityID = $w['subcity_id'];

                    $Sname = mysqli_query($con, "SELECT SUBSTRING(subcityname, 1, 1) AS charName FROM subcity WHERE id = '$subcityID'");
                    $ss = mysqli_fetch_array($Sname);
                    $subc = $ss['charName'];

                    $wname = mysqli_query($con, "SELECT * FROM woreda WHERE id = '$woredaID'");
                    $ws = mysqli_fetch_array($wname);
                    $woredaName = $ws['woredaname'];

                    $uniqueUserID = generateUniqueUserID($companyName, $subc, $woredaName, $last_inserted_id);

                    $update_sql = "UPDATE l_userinformation SET reg_code_no = '$uniqueUserID' WHERE id = $last_inserted_id";

                    if ($con->query($update_sql) === TRUE) {
                        $successmsg = "Data Registered successfully! Unique Code: " . $uniqueUserID;
                    } else {
                        $errormsg = "Error updating Unique Code: " . $con->error;
                    }
                } else {
                    $errormsg = "Error inserting new user information: " . $con->error;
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
  <title>AAFUAMIS | User Information Registration</title>
  <meta name="description" content="Register user information in the AAFUAMIS system.">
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
      width: 100%; max-width: 920px;
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-modal);
      border: 1px solid rgba(255,255,255,0.2);
      display: flex; flex-direction: column;
      height: 90vh;
      max-height: 860px;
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

    /* Modal Body */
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
    .input-with-icon { position: relative; }
    .input-with-icon .fi { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); z-index: 2; }
    .input-with-icon input { padding-left: 40px !important; }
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
      padding: 10px 24px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer;
      border: none; transition: all 0.2s ease; text-decoration: none !important;
    }
    .btn-step-prev { background: #f1f5f9; color: var(--text-main); }
    .btn-step-prev:hover { background: #e2e8f0; color: var(--text-main); }
    .btn-step-submit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: 0 4px 15px rgba(0,135,133,0.3); }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(0,135,133,0.4); transform: translateY(-1px); color: #fff; }

    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width: 600px) { .form-row-2 { grid-template-columns: 1fr; } }

    .unique-id-badge {
      display: inline-block; background: var(--primary-light); color: var(--primary);
      font-family: monospace; font-size: 15px; font-weight: 700;
      padding: 6px 16px; border-radius: 8px; border: 1.5px dashed var(--primary);
      margin-top: 8px;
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
          <div class="col-sm-6"><h1>User Information</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">User Information</li>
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
              <div class="hero-avatar"><i class="fas fa-user-edit"></i></div>
              <div class="hero-title-area">
                <h4>User Information Registration</h4>
                <div class="sub">የተጠቃሚዎች መረጃ ምዝገባ ቅጽ</div>
              </div>
            </div>
            <a href="index.php" class="modal-close-btn" title="Back to Dashboard">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <form action="L_userinformation.php" method="POST" style="display:flex; flex-direction:column; flex:1; min-height:0;">
            <div class="modal-body-scroll">

              <?php if (!empty($successmsg)) { ?>
                <div class="reg-alert success">
                  <i class="fas fa-check-circle"></i>
                  <div>
                    <strong>Well done!</strong> <?php echo htmlentities($successmsg); ?>
                    <?php if (!empty($uniqueUserID)) { ?>
                      <div><span class="unique-id-badge"><?php echo htmlentities($uniqueUserID); ?></span></div>
                    <?php } ?>
                  </div>
                </div>
              <?php } ?>

              <?php if (!empty($errormsg)) { ?>
                <div class="reg-alert error">
                  <i class="fas fa-exclamation-circle"></i>
                  <div>
                    <strong>Error:</strong> <?php echo htmlentities($errormsg); ?>
                  </div>
                </div>
              <?php } ?>

              <!-- Section 1: Basic Information -->
              <div class="pane-section-title">
                <i class="fas fa-id-card"></i> Basic Information / መሠረታዊ መረጃ
              </div>

              <div class="form-row-2">
                <div>
                  <label class="form-label">Full Name / ሙሉ ስም <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-user fi"></i>
                    <input type="text" name="firstname" class="form-control" id="firstname" placeholder="First Middle Last" oninput="countSpaces()" required>
                  </div>
                  <div id="f" class="field-hint" style="color:var(--danger)"></div>
                </div>

                <div>
                  <label class="form-label">Gender / ጾታ <span style="color:var(--danger)">*</span></label>
                  <select name="gender" class="form-control select2bs4" style="width: 100%;" required>
                    <option value="male" selected>Male / ወንድ</option>
                    <option value="female">Female / ሴት</option>
                  </select>
                </div>
              </div>

              <div class="form-row-2">
                <div>
                  <label class="form-label">Birth Date / የትውልድ ቀን <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-calendar-alt fi"></i>
                    <input type="date" name="birthDate" class="form-control" id="birthDate" required>
                  </div>
                </div>

                <div>
                  <label class="form-label">Block / ብሎክ <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-cubes fi"></i>
                    <input type="text" name="block" class="form-control" id="block" placeholder="Enter block number/name" required>
                  </div>
                </div>
              </div>

              <!-- Section 2: Work & Contact Info -->
              <div class="pane-section-title" style="margin-top: 15px;">
                <i class="fas fa-briefcase"></i> Work & Contact Details / የስራ እና አድራሻ መረጃ
              </div>

              <div class="form-row-2">
                <div>
                  <label class="form-label">Work Type / የስራ ዘርፍ <span style="color:var(--danger)">*</span></label>
                  <select name="work_type" class="form-control select2bs4" style="width: 100%;" required>
                    <option value="ከተማ ግብርና" selected>ከተማ ግብርና</option>
                  </select>
                </div>

                <div>
                  <label class="form-label">Phone Number / ስልክ ቁጥር <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-phone fi"></i>
                    <input type="text" name="phone" class="form-control" placeholder="0912345678" data-inputmask='"mask": "999-999-9999"' data-mask required>
                  </div>
                </div>
              </div>

              <div class="form-row-1">
                <label class="form-label">Registered Year / የተመዘገበበት ዓ/ም <span style="color:var(--danger)">*</span></label>
                <div class="input-with-icon">
                  <i class="far fa-calendar-check fi"></i>
                  <input type="date" name="reg_year" class="form-control" id="reg_year" min="1980-01-01" max="2050-12-31" required>
                </div>
                <div class="field-hint">የምዝገባ ዓመተ ምህረት - አሮጌ እና አዲስ ተጠቃሚዎችን ለመለየት (Identify old and new users)</div>
              </div>

            </div>

            <!-- Footer Navigation -->
            <div class="modal-footer-nav">
              <a href="index.php" class="btn-step btn-step-prev">
                <i class="fas fa-times"></i> Cancel
              </a>
              <button type="submit" name="submitf" class="btn-step btn-step-submit">
                <i class="fas fa-user-check"></i> Register User Information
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
<script src="../assets/plugins/inputmask/jquery.inputmask.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script>
  $(function () {
    $('.select2bs4').select2({ theme: 'bootstrap4' });
    $('[data-mask]').inputmask();
  });

  function countSpaces() {
    var val = document.getElementById('firstname').value;
    var spaces = (val.match(/ /g) || []).length;
    var fEl = document.getElementById('f');
    var inp = document.getElementById('firstname');
    if (spaces < 2) {
      inp.style.borderColor = '#ef4444';
      fEl.innerHTML = spaces === 0 ? 'Enter First Name' : spaces === 1 ? 'Enter Middle Name' : 'Enter Last Name';
      fEl.style.color = '#ef4444';
    } else {
      inp.style.borderColor = '#10b981';
      fEl.innerHTML = '✓ Valid Full Name';
      fEl.style.color = '#10b981';
    }
  }
</script>
</body>
</html>
<?php } ?>