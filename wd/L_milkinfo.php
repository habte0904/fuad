<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../database/includes/config.php');

function generateUniqueMilkID($memberid) { return "LSM0" . $memberid; }

$errormsg = ""; $successmsg = ""; $fillmessage = ""; $uniqueCode = "";
$uid = isset($_SESSION['id']) ? $_SESSION['id'] : 0;

if (strlen($_SESSION['wadmin'] ?? '') == 0) { header('location:../index.php'); exit; }

// Get woreda early for dropdowns
$sts0 = mysqli_query($con, "SELECT woreda_id FROM users WHERE id='$uid'");
$nss0 = mysqli_fetch_array($sts0);
$woreda = $nss0['woreda_id'] ?? 0;

if (isset($_POST['nextPage'])) {
    $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
    $ns = mysqli_fetch_array($st);
    $woreda_id = $ns['woreda_id'] ?? 0;
    $subcity_id = $ns['workplace'] ?? 0;

    $milkinfo_label = $con->real_escape_string($_POST['milkinfo'] ?? '');
    $milkinfo_id = 0;
    if (!empty($milkinfo_label)) {
        $qm = mysqli_query($con, "SELECT id FROM lsubsubsector WHERE sub_name='$milkinfo_label'");
        if ($nm = mysqli_fetch_array($qm)) { $milkinfo_id = $nm['id']; }
    }

    $RegisteredStatus = $con->real_escape_string($_POST['RegisteredStatus'] ?? '');
    $structure        = $con->real_escape_string($_POST['structure'] ?? '');
    $familyn1         = $con->real_escape_string($_POST['familyn1'] ?? '');
    $familyn2         = $con->real_escape_string($_POST['familyn2'] ?? '');
    $familyn3         = $con->real_escape_string($_POST['familyn3'] ?? '');
    $assoc            = $con->real_escape_string($_POST['assoc'] ?? '');
    $assoc1           = $con->real_escape_string($_POST['assoc1'] ?? '');
    $diff             = $con->real_escape_string($_POST['diff'] ?? '');
    $breeding         = $con->real_escape_string($_POST['breeding'] ?? '');
    $breedtype        = $con->real_escape_string($_POST['breedtype'] ?? '');
    $purpose_breeding = $con->real_escape_string($_POST['purpose_breeding'] ?? '');

    $familyname = "";
    if ($structure == "በግል" || $structure == "") {
        if ($RegisteredStatus == "የአርሶ አደር ቤተሰብ") $familyname = $familyn1;
        elseif ($RegisteredStatus == "አርሶ አደር") $familyname = $familyn2;
        else $familyname = $familyn3;
    } elseif ($structure == "የማህበር") { $familyname = $assoc; if ($diff=="FA") $RegisteredStatus=$diff; }
    elseif ($structure == "በተቋም")  { $familyname = $assoc1; if ($diff=="INS") $RegisteredStatus=$diff; }

    $nf = ['site_area','totalbreeding','milking_cows','non_milking_cows','no_heifers','male_calves','female_calves','milk_production','meat_production'];
    $nums = [];
    foreach ($nf as $f) { $v = $_POST[$f] ?? ''; $nums[$f] = (is_numeric($v) && $v!=='') ? $v : 0; }

    if (!empty($familyname) && !empty($milkinfo_label)) {
        $chk = mysqli_query($con, "SELECT * FROM l_milk WHERE member_id='$familyname' AND types='$milkinfo_id'");
        if (mysqli_num_rows($chk) > 0) {
            $errormsg = "Data already registered for this member and type.";
        } else {
            $sql = "INSERT INTO l_milk (registered_status,member_id,types,structure,breeding,site_area,breedtype,milking_cows,non_milking_cows,no_heifers,male_calves,female_calves,milk_production,totalbreeding,meat_production,purpose_breeding,subcity_id,woreda_id,users_id)
                    VALUES ('$RegisteredStatus','$familyname','$milkinfo_id','$structure','$breeding','{$nums['site_area']}','$breedtype','{$nums['milking_cows']}','{$nums['non_milking_cows']}','{$nums['no_heifers']}','{$nums['male_calves']}','{$nums['female_calves']}','{$nums['milk_production']}','{$nums['totalbreeding']}','{$nums['meat_production']}','$purpose_breeding','$subcity_id','$woreda_id','$uid')";
            if ($con->query($sql) === TRUE) {
                $last_id = $con->insert_id;
                $uniqueCode = generateUniqueMilkID($last_id);
                $con->query("UPDATE l_milk SET code='$uniqueCode' WHERE id=$last_id");
                $successmsg = "Successfully registered! Code: " . $uniqueCode;
            } else { $errormsg = "Database Error: " . $con->error; }
        }
    } else { $errormsg = "Please select Member and Cattle Information type."; }
} else { $fillmessage = "Welcome: Please fill the form and submit."; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | ከብት መረጃ</title>
  <meta name="description" content="Register cattle information in the AAFUAMIS system.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root {
      --primary:#008785; --primary-dark:#006967; --primary-light:#e6f6f6;
      --danger:#ef4444; --success:#10b981;
      --text-main:#1e293b; --text-muted:#64748b;
      --border-color:#e2e8f0; --bg-surface:#ffffff; --bg-muted:#f8fafc;
      --radius-lg:16px; --radius-md:10px;
      --shadow-modal:0 25px 50px -12px rgba(15,23,42,0.25);
    }
    body { font-family:'Inter',sans-serif; background-color:#0f172a; color:var(--text-main); }
    .reg-modal-backdrop {
      position:fixed; inset:0;
      background:radial-gradient(circle at center,rgba(15,23,42,0.75) 0%,rgba(2,6,23,0.92) 100%);
      backdrop-filter:blur(8px); z-index:1040;
      display:flex; align-items:center; justify-content:center; padding:20px; overflow-y:auto;
    }
    .reg-modal-box {
      background:var(--bg-surface); width:100%; max-width:980px;
      border-radius:var(--radius-lg); box-shadow:var(--shadow-modal);
      border:1px solid rgba(255,255,255,0.2);
      display:flex; flex-direction:column;
      height:90vh; max-height:900px; min-height:500px;
      animation:modalFadeIn 0.3s cubic-bezier(0.16,1,0.3,1) forwards; overflow:hidden;
    }
    @keyframes modalFadeIn { from{opacity:0;transform:translateY(24px) scale(0.97);} to{opacity:1;transform:translateY(0) scale(1);} }
    .modal-hero-header {
      background:linear-gradient(135deg,#008785 0%,#005655 100%); color:#fff;
      padding:22px 28px 18px; display:flex; align-items:center; justify-content:space-between;
      border-bottom:1px solid rgba(255,255,255,0.1); flex-shrink:0;
    }
    .hero-meta { display:flex; align-items:center; gap:16px; }
    .hero-avatar {
      width:52px; height:52px; background:rgba(255,255,255,0.2);
      border:2px solid rgba(255,255,255,0.4); border-radius:14px;
      display:flex; align-items:center; justify-content:center; font-size:24px; color:#fff;
    }
    .hero-title-area h4 { margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; }
    .hero-title-area .sub { margin-top:4px; font-size:13px; color:rgba(255,255,255,0.85); }
    .modal-close-btn {
      background:rgba(255,255,255,0.15); border:none; color:#fff;
      width:36px; height:36px; border-radius:50%;
      display:flex; align-items:center; justify-content:center;
      cursor:pointer; transition:all 0.2s ease; text-decoration:none !important;
    }
    .modal-close-btn:hover { background:rgba(255,255,255,0.3); color:#fff; transform:rotate(90deg); }
    .modal-body-scroll {
      overflow-y:auto; overflow-x:hidden; flex:1; min-height:0;
      padding:24px 32px 20px; scroll-behavior:smooth;
    }
    .modal-body-scroll::-webkit-scrollbar { width:8px; }
    .modal-body-scroll::-webkit-scrollbar-track { background:#f1f5f9; border-radius:4px; }
    .modal-body-scroll::-webkit-scrollbar-thumb { background:#cbd5e1; border-radius:4px; }
    .pane-section-title {
      font-size:14px; font-weight:700; color:var(--text-main);
      margin:0 0 16px; padding-bottom:10px;
      border-bottom:2px solid var(--primary-light);
      display:flex; align-items:center; gap:10px;
    }
    .pane-section-title i {
      width:30px; height:30px; background:var(--primary-light); color:var(--primary);
      border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:13px;
    }
    .form-label { font-weight:600; font-size:13px; color:var(--text-muted); margin-bottom:6px; }
    .form-control, .select2-container .select2-selection--single {
      border-radius:var(--radius-md) !important; border:1.5px solid var(--border-color) !important;
      font-size:14px !important; height:42px !important; transition:all 0.2s ease;
    }
    .form-control:focus { border-color:var(--primary) !important; box-shadow:0 0 0 3px rgba(0,135,133,0.12) !important; }
    .select2-container--bootstrap4 .select2-selection--single { height:42px !important; display:flex !important; align-items:center !important; }
    .reg-alert {
      border-radius:var(--radius-md); padding:14px 18px; margin-bottom:18px;
      display:flex; align-items:flex-start; gap:12px; font-size:14px; font-weight:500;
    }
    .reg-alert.success { background:#d1fae5; border-left:4px solid var(--success); color:#065f46; }
    .reg-alert.error   { background:#fee2e2; border-left:4px solid var(--danger);  color:#991b1b; }
    .reg-alert.info    { background:#dbeafe; border-left:4px solid #3b82f6;         color:#1e40af; }
    .reg-alert i { font-size:16px; margin-top:1px; flex-shrink:0; }
    .modal-footer-nav {
      padding:14px 28px; border-top:1px solid var(--border-color);
      background:var(--bg-muted); display:flex; justify-content:space-between; align-items:center; flex-shrink:0;
    }
    .btn-step {
      display:inline-flex; align-items:center; gap:8px; padding:10px 24px;
      border-radius:var(--radius-md); font-size:14px; font-weight:600;
      cursor:pointer; border:none; transition:all 0.2s ease; text-decoration:none !important;
    }
    .btn-step-prev { background:#f1f5f9; color:var(--text-main); }
    .btn-step-prev:hover { background:#e2e8f0; color:var(--text-main); }
    .btn-step-submit { background:linear-gradient(135deg,var(--primary),var(--primary-dark)); color:#fff; box-shadow:0 4px 15px rgba(0,135,133,0.3); }
    .btn-step-submit:hover { box-shadow:0 6px 20px rgba(0,135,133,0.4); transform:translateY(-1px); color:#fff; }
    .form-row-2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px; }
    .form-row-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; margin-bottom:16px; }
    .form-row-4 { display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:14px; margin-bottom:16px; }
    .form-row-1 { margin-bottom:16px; }
    @media(max-width:768px) { .form-row-3,.form-row-4 { grid-template-columns:1fr 1fr; } }
    @media(max-width:600px) { .form-row-2,.form-row-3,.form-row-4 { grid-template-columns:1fr; } }
    .unique-id-badge {
      display:inline-block; background:var(--primary-light); color:var(--primary);
      font-family:monospace; font-size:15px; font-weight:700;
      padding:5px 14px; border-radius:8px; border:1.5px dashed var(--primary); margin-top:6px;
    }
    .select2-container { z-index:1060 !important; }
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
          <div class="col-sm-6"><h1>ከብት መረጃ</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Cattle Form</li>
            </ol>
          </div>
        </div>
      </div>
    </section>
    <section class="content">
      <div class="reg-modal-backdrop">
        <div class="reg-modal-box">
          <div class="modal-hero-header">
            <div class="hero-meta">
              <div class="hero-avatar"><i class="fas fa-paw"></i></div>
              <div class="hero-title-area">
                <h4>Cattle Information / ከብት መረጃ ምዝገባ</h4>
                <div class="sub">Fill all details to register cattle farming data</div>
              </div>
            </div>
            <a href="index.php" class="modal-close-btn" title="Back"><i class="fas fa-times"></i></a>
          </div>

          <form action="L_milkinfo.php" method="POST" style="display:flex; flex-direction:column; flex:1; min-height:0;">
            <div class="modal-body-scroll">

              <?php if(!empty($successmsg)): ?>
                <div class="reg-alert success"><i class="fas fa-check-circle"></i>
                  <div><strong>Well done!</strong> <?php echo htmlentities($successmsg); ?>
                    <?php if(!empty($uniqueCode)): ?><div><span class="unique-id-badge"><?php echo htmlentities($uniqueCode); ?></span></div><?php endif; ?>
                  </div></div>
              <?php endif; ?>
              <?php if(!empty($errormsg)): ?>
                <div class="reg-alert error"><i class="fas fa-exclamation-circle"></i><div><strong>Error:</strong> <?php echo htmlentities($errormsg); ?></div></div>
              <?php endif; ?>
              <?php if(!empty($fillmessage) && empty($successmsg) && empty($errormsg)): ?>
                <div class="reg-alert info"><i class="fas fa-info-circle"></i><div><?php echo htmlentities($fillmessage); ?></div></div>
              <?php endif; ?>

              <!-- Type & Structure -->
              <div class="pane-section-title"><i class="fas fa-paw"></i> Cattle Type & Organisation / ከብት አይነት እና አደረጃጀት</div>
              <div class="form-row-3">
                <div>
                  <label class="form-label">ከብት መረጃ <span style="color:var(--danger)">*</span></label>
                  <select name="milkinfo" id="milks" class="form-control select2bs4" style="width:100%;" onchange="milksinfo()" required>
                    <option value="">Choose ---</option>
                    <option value="ወተት">ወተት</option>
                    <option value="ዳልጋ">ዳልጋ</option>
                  </select>
                </div>
                <div>
                  <label class="form-label">አደረጃጀት</label>
                  <select name="structure" id="ca0" class="form-control select2bs4" style="width:100%;" onchange="lca()">
                    <option value="በግል" selected>በግል</option>
                    <option value="የማህበር">የማህበር</option>
                    <option value="በተቋም">በተቋም</option>
                  </select>
                </div>
                <div id="ca1" style="display:none;">
                  <label class="form-label">የማህበር ዝርዝር</label>
                  <select name="assoc" class="form-control select2bs4" style="width:100%;">
                    <option value="">Choose ---</option>
                    <?php $qa=mysqli_query($con,"SELECT * FROM l_association WHERE woreda_id='$woreda' ORDER BY id DESC"); while($ra=mysqli_fetch_array($qa)){echo "<option value='".htmlentities($ra['id'])."'>".htmlentities($ra['code']).": ".htmlentities($ra['association_name'])."</option>";} ?>
                  </select>
                </div>
                <div id="ca1org" style="display:none;">
                  <label class="form-label">የተቋም ሥም</label>
                  <select name="assoc1" class="form-control select2bs4" style="width:100%;">
                    <option value="">Choose ---</option>
                    <?php $qo=mysqli_query($con,"SELECT * FROM l_institution WHERE woreda_id='$woreda' ORDER BY id DESC"); while($ro=mysqli_fetch_array($qo)){echo "<option value='".htmlentities($ro['code'])."'>".htmlentities($ro['institution_type']).": ".htmlentities($ro['institution_name'])."</option>";} ?>
                  </select>
                </div>
              </div>

              <!-- Member Info -->
              <div class="pane-section-title" style="margin-top:8px;"><i class="fas fa-id-badge"></i> Member Information / የአባሉ መረጃ</div>
              <div class="form-row-3" id="private_fields">
                <div id="def0">
                  <label class="form-label">የተመዝገቢዎች ሁኔታ</label>
                  <select name="RegisteredStatus" id="status" class="form-control select2bs4" style="width:100%;" onchange="abWork()">
                    <option value="LS">Registered here</option>
                    <option value="አርሶ አደር">አርሶ አደር</option>
                    <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option>
                  </select>
                </div>
                <div id="defl">
                  <label class="form-label">ስም ዝርዝር (LS)</label>
                  <select name="familyn3" class="form-control select2bs4" style="width:100%;">
                    <option value="">Choose ---</option>
                    <?php $ql=mysqli_query($con,"SELECT * FROM l_userinformation WHERE woreda_id='$woreda' ORDER BY id DESC"); while($rl=mysqli_fetch_array($ql)){echo "<option value='".htmlentities($rl['reg_code_no'])."'>".htmlentities($rl['fullname'])."</option>";} ?>
                  </select>
                </div>
                <div id="farmer" style="display:none;">
                  <label class="form-label">አርሶ አደር ስም</label>
                  <select name="familyn2" class="form-control select2bs4" style="width:100%;">
                    <option value="">Choose ---</option>
                    <?php $qf=mysqli_query($con,"SELECT * FROM farmersdb WHERE woreda_id='$woreda' AND farmerStatus='live' ORDER BY id DESC"); while($rf=mysqli_fetch_array($qf)){echo "<option value='".htmlentities($rf['reg_code_no'])."'>".htmlentities($rf['fullname'])."</option>";} ?>
                  </select>
                </div>
                <div id="family" style="display:none;">
                  <label class="form-label">የአርሶ አደር ቤተሰብ ስም</label>
                  <select name="familyn1" class="form-control select2bs4" style="width:100%;">
                    <option value="">Choose ---</option>
                    <?php $qff=mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE woreda_id='$woreda' ORDER BY id DESC"); while($rff=mysqli_fetch_array($qff)){echo "<option value='".htmlentities($rff['reg_code_no'])."'>".htmlentities($rff['fullname'])."</option>";} ?>
                  </select>
                </div>
              </div>

              <!-- Farming Details -->
              <div class="pane-section-title" style="margin-top:8px;"><i class="fas fa-warehouse"></i> Farming Details / የእርባታ ዝርዝር</div>
              <div class="form-row-3">
                <div>
                  <label class="form-label">እርባታው የሚከናወነው</label>
                  <select name="breeding" class="form-control select2bs4" style="width:100%;">
                    <option value="በራስ ይዞታ/ስፋት">በራስ ይዞታ/ስፋት</option>
                    <option value="በመንግስት ሼድ/ብዛት">በመንግስት ሼድ/ብዛት</option>
                    <option value="በኪራይ የቦታ ስፋት በካ.ሜ">በኪራይ የቦታ ስፋት በካ.ሜ</option>
                  </select>
                </div>
                <div><label class="form-label">የቦታው ስፋት በካሬ</label><input type="number" name="site_area" class="form-control" placeholder="0"></div>
                <div id="cat1" style="display:none;"><label class="form-label">የግብዓት ብዛት (ዳልጋ)</label><input type="number" name="totalbreeding" class="form-control" placeholder="0"></div>
              </div>

              <!-- Milk Fields -->
              <div id="milk_only_fields">
                <div class="form-row-4">
                  <div><label class="form-label">የምትታለብ ላም ብዛት</label><input type="number" name="milking_cows" class="form-control" placeholder="0"></div>
                  <div><label class="form-label">የማትታለብ ላም ብዛት</label><input type="number" name="non_milking_cows" class="form-control" placeholder="0"></div>
                  <div><label class="form-label">ጊደር ብዛት</label><input type="number" name="no_heifers" class="form-control" placeholder="0"></div>
                  <div><label class="form-label">ወንድ ጥጃ ብዛት</label><input type="number" name="male_calves" class="form-control" placeholder="0"></div>
                </div>
              </div>
              <div id="more_milk_fields">
                <div class="form-row-3">
                  <div><label class="form-label">ሴት ጥጃ ብዛት</label><input type="number" name="female_calves" class="form-control" placeholder="0"></div>
                  <div><label class="form-label">የወተት ምርት (ሊትር/ቀን)</label><input type="number" name="milk_production" class="form-control" placeholder="0"></div>
                  <div>
                    <label class="form-label">ዝርያ</label>
                    <select name="breedtype" class="form-control select2bs4" style="width:100%;">
                      <option value="">Choose ---</option>
                      <option value="የሀገረሰብ">የሀገረሰብ</option>
                      <option value="የተዳቀለ">የተዳቀለ</option>
                    </select>
                  </div>
                </div>
              </div>
              <div class="form-row-2">
                <div id="cat2" style="display:none;"><label class="form-label">የሚገኝ የሥጋ ምርት (ኪ/ግ)</label><input type="number" name="meat_production" class="form-control" placeholder="0"></div>
                <div>
                  <label class="form-label">እርባታው የሚከናወንበት ዓላማ</label>
                  <select name="purpose_breeding" class="form-control select2bs4" style="width:100%;">
                    <option value="ለቤተሰብ ፍጆታ">ለቤተሰብ ፍጆታ</option>
                    <option value="ለሥራ እድል በቋሚነት">ለሥራ እድል በቋሚነት</option>
                    <option value="ለሥራ እድል በጊዜያዊነት">ለሥራ እድል በጊዜያዊነት</option>
                  </select>
                </div>
              </div>

            </div>
            <div class="modal-footer-nav">
              <a href="index.php" class="btn-step btn-step-prev"><i class="fas fa-times"></i> Cancel</a>
              <button type="submit" name="nextPage" class="btn-step btn-step-submit"><i class="fas fa-check-circle"></i> Submit / ያስገቡ</button>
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
  $(function(){$('.select2bs4').select2({theme:'bootstrap4'});});

  function milksinfo(){
    var val = document.getElementById('milks').value;
    var isDarga = (val === 'ዳልጋ');
    document.getElementById("cat1").style.display = isDarga ? 'block' : 'none';
    document.getElementById("cat2").style.display = isDarga ? 'block' : 'none';
    document.getElementById("milk_only_fields").style.display = isDarga ? 'none' : 'block';
    document.getElementById("more_milk_fields").style.display = isDarga ? 'none' : 'block';
  }

  function abWork(){
    var works = document.getElementById("status").value;
    document.getElementById("defl").style.display   = (works=="LS") ? 'block' : 'none';
    document.getElementById("farmer").style.display = (works=="አርሶ አደር") ? 'block' : 'none';
    document.getElementById("family").style.display = (works=="የአርሶ አደር ቤተሰብ") ? 'block' : 'none';
  }

  function lca(){
    var val = document.getElementById("ca0").value;
    document.getElementById("ca1").style.display    = (val=="የማህበር") ? 'block' : 'none';
    document.getElementById("ca1org").style.display = (val=="በተቋም")  ? 'block' : 'none';
    document.getElementById("private_fields").style.display = (val=="በግል") ? 'grid' : 'none';
  }
</script>
</body>
</html>