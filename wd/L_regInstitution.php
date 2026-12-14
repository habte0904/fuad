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

    if (isset($_POST['submit'])) {
        $required_fields = ['associationName', 'types', 'work_type', 'users', 'years', 'zone', 'phone'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $errormsg = "All required fields must be filled!";
                break;
            }
        }

        if (empty($errormsg)) {
            $companyName = "INST";
            $associationName = $_POST['associationName'];
            $types = $_POST['types'];
            $workType = $_POST['work_type'];
            $workField = $_POST['work_field'] ?? '';
            $totusers = $_POST['users'];
            $years = $_POST['years'];
            $zone = $_POST['zone'];
            $phone = $_POST['phone'];

            $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
            $ns = mysqli_fetch_array($st);

            $woreda_id = $ns['woreda_id'];
            $subcity_id = $ns['workplace'];
            $approval = 0;

            function generateUniqueUserID($companyName, $subc, $woredaID, $userID) {
                return $companyName . $subc . "0" . $userID;
            }

            if (!is_numeric($totusers)) {
                $errormsg = "'የተሳታፊዎች ብዛት' field must be a number!";
            }

            if (empty($errormsg)) {
                $sql = mysqli_query($con, "SELECT * FROM l_institution WHERE institution_name = '$associationName' AND woreda_id='$woreda_id'");
                $count = mysqli_num_rows($sql);
                if ($count > 0) {
                    $errormsg = "This Institution is already Registered at this woreda!";
                } else {
                    $insert_sql = "INSERT INTO l_institution (institution_name,institution_type,work_type,totusers,years, blocks,phones,subcity_id ,woreda_id,users_id) 
                                  VALUES ('$associationName','$types','$workType','$totusers','$years','$zone','$phone','$subcity_id','$woreda_id','$uid')";

                    if ($con->query($insert_sql) === TRUE) {
                        $last_inserted_id = $con->insert_id;

                        $wid = mysqli_query($con, "SELECT * FROM l_institution WHERE id = '$last_inserted_id'");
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
                        $update_sql = "UPDATE l_institution SET code = '$uniqueUserID' WHERE id = $last_inserted_id";

                        if ($con->query($update_sql) === TRUE) {
                            $successmsg = "Institution Registered successfully! Unique ID: " . $uniqueUserID;
                        } else {
                            $errormsg = "Error updating Unique ID: " . $con->error;
                        }
                    } else {
                        $errormsg = "Error inserting new institution: " . $con->error;
                    }
                }
            }
        }
    } else {
        $fillmessage = "Welcome: Please fill the form and submit.";
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | ተቋም ምዝገባ</title>
  <meta name="description" content="Register a new institution in the AAFUAMIS system.">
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
    .modal-close-btn:hover { background: rgba(255,255,255,0.3); color: #fff; transform: rotate(90deg); }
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
    .input-with-icon { position: relative; }
    .input-with-icon .fi { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); z-index: 2; }
    .input-with-icon input { padding-left: 40px !important; }
    .field-hint { font-size: 11.5px; color: var(--text-muted); margin-top: 4px; }
    .reg-alert {
      border-radius: var(--radius-md); padding: 14px 18px;
      margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px;
      font-size: 14px; font-weight: 500;
    }
    .reg-alert.success { background: #d1fae5; border-left: 4px solid var(--success); color: #065f46; }
    .reg-alert.error   { background: #fee2e2; border-left: 4px solid var(--danger); color: #991b1b; }
    .reg-alert.info    { background: #dbeafe; border-left: 4px solid #3b82f6; color: #1e40af; }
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
      padding: 10px 24px; border-radius: var(--radius-md);
      font-size: 14px; font-weight: 600; cursor: pointer;
      border: none; transition: all 0.2s ease; text-decoration: none !important;
    }
    .btn-step-prev { background: #f1f5f9; color: var(--text-main); }
    .btn-step-prev:hover { background: #e2e8f0; color: var(--text-main); }
    .btn-step-submit { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: 0 4px 15px rgba(0,135,133,0.3); }
    .btn-step-submit:hover { box-shadow: 0 6px 20px rgba(0,135,133,0.4); transform: translateY(-1px); color: #fff; }
    .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 18px; margin-bottom: 18px; }
    .form-row-1 { margin-bottom: 18px; }
    @media (max-width: 768px) { .form-row-3 { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 600px) { .form-row-2, .form-row-3 { grid-template-columns: 1fr; } }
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
          <div class="col-sm-6"><h1>ተቋም ምዝገባ</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">ተቋም ምዝገባ</li>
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
              <div class="hero-avatar"><i class="fas fa-university"></i></div>
              <div class="hero-title-area">
                <h4>Institution Registration / ተቋም ምዝገባ</h4>
                <div class="sub">ሁሉንም አስፈላጊ መረጃ ሞልተው ቅጹን ያስገቡ</div>
              </div>
            </div>
            <a href="index.php" class="modal-close-btn" title="Back to Dashboard">
              <i class="fas fa-times"></i>
            </a>
          </div>

          <form action="L_regInstitution.php" method="POST" style="display:flex; flex-direction:column; flex:1; min-height:0;">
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
                  <div><strong>Error:</strong> <?php echo htmlentities($errormsg); ?></div>
                </div>
              <?php } ?>

              <?php if (!empty($fillmessage) && empty($successmsg) && empty($errormsg)) { ?>
                <div class="reg-alert info">
                  <i class="fas fa-info-circle"></i>
                  <div><?php echo htmlentities($fillmessage); ?></div>
                </div>
              <?php } ?>

              <!-- Section 1: Institution Identity -->
              <div class="pane-section-title">
                <i class="fas fa-landmark"></i> Institution Identity / የተቋሙ መለያ
              </div>

              <div class="form-row-3">
                <div>
                  <label class="form-label">የተቋም ስም <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-building fi"></i>
                    <input type="text" name="associationName" class="form-control" placeholder="Enter institution name" required>
                  </div>
                </div>

                <div>
                  <label class="form-label">ተቋም ዓይነት <span style="color:var(--danger)">*</span></label>
                  <select name="types" class="form-control select2bs4" style="width: 100%;" required>
                    <option value="">---</option>
                    <option value="የመንግስት">የመንግስት ተቋም</option>
                    <option value="መንግሥታዊ ያልሆነ">መንግሥታዊ ያልሆነ ተቋም</option>
                    <option value="የግል">የግል ተቋም</option>
                  </select>
                </div>

                <div>
                  <label class="form-label">የተሳተፉበት የስራ ዘርፍ <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-briefcase fi"></i>
                    <input type="text" name="work_type" class="form-control" placeholder="e.g. ግብርና, ንግድ..." required>
                  </div>
                </div>
              </div>

              <!-- Section 2: Details -->
              <div class="pane-section-title" style="margin-top: 10px;">
                <i class="fas fa-info-circle"></i> Additional Details / ተጨማሪ መረጃ
              </div>

              <div class="form-row-3">
                <div>
                  <label class="form-label">የተሳተፉና የተጠቃሚዎች ብዛት <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-users fi"></i>
                    <input type="number" name="users" class="form-control" placeholder="e.g. 150" min="1" required>
                  </div>
                </div>

                <div>
                  <label class="form-label">ስራውን የጀመሩበት ዘመን <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-calendar-alt fi"></i>
                    <input type="date" name="years" class="form-control" required>
                  </div>
                </div>

                <div>
                  <label class="form-label">ብሎክ <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-map-marker-alt fi"></i>
                    <input type="text" name="zone" class="form-control" placeholder="Enter block/zone" required>
                  </div>
                </div>
              </div>

              <div class="form-row-2">
                <div>
                  <label class="form-label">የተወካዩ ስልክ ቁጥር <span style="color:var(--danger)">*</span></label>
                  <div class="input-with-icon">
                    <i class="fas fa-phone fi"></i>
                    <input type="text" name="phone" class="form-control" placeholder="0912345678" data-inputmask='"mask": "999-999-9999"' data-mask required>
                  </div>
                </div>

                <div>
                  <label class="form-label">Work Field / የስራ መስክ</label>
                  <div class="input-with-icon">
                    <i class="fas fa-tasks fi"></i>
                    <input type="text" name="work_field" class="form-control" placeholder="Optional - work field detail">
                  </div>
                </div>
              </div>

            </div>

            <!-- Footer -->
            <div class="modal-footer-nav">
              <a href="index.php" class="btn-step btn-step-prev">
                <i class="fas fa-times"></i> Cancel
              </a>
              <button type="submit" name="submit" class="btn-step btn-step-submit">
                <i class="fas fa-check-circle"></i> Register Institution / ተቋሙን ምዝገባ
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
</script>
</body>
</html>
<?php } ?>