<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../database/includes/config.php');

// Version Marker: 2026-03-05-V2
function generateUniqueMilkID($memberid) {
    return "LSM0" . $memberid;
}

$errormsg = "";
$successmsg = "";
$fillmessage = "";
$uid = isset($_SESSION['id']) ? $_SESSION['id'] : 0;

if (strlen($_SESSION['wadmin'] ?? '') == 0) {
    header('location:../index.php');
    exit;
} else {
    if (isset($_POST['nextPage'])) {
        $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
        $ns = mysqli_fetch_array($st);
        $woreda_id = $ns['woreda_id'] ?? 0;
        $subcity_id = $ns['workplace'] ?? 0;

        $milkinfo_label = $con->real_escape_string($_POST['milkinfo'] ?? '');
        
        // Find subsector ID if it exists in the database
        $milkinfo_id = 0;
        if (!empty($milkinfo_label)) {
            $quch1 = mysqli_query($con, "SELECT id FROM lsubsubsector WHERE sub_name = '$milkinfo_label'");
            if ($nsm = mysqli_fetch_array($quch1)) {
                $milkinfo_id = $nsm['id'];
            }
        }

        $RegisteredStatus = $con->real_escape_string($_POST['RegisteredStatus'] ?? '');
        $structure = $con->real_escape_string($_POST['structure'] ?? '');
        $familyn1 = $con->real_escape_string($_POST['familyn1'] ?? '');
        $familyn2 = $con->real_escape_string($_POST['familyn2'] ?? '');
        $familyn3 = $con->real_escape_string($_POST['familyn3'] ?? '');
        $assoc = $con->real_escape_string($_POST['assoc'] ?? '');
        $assoc1 = $con->real_escape_string($_POST['assoc1'] ?? '');
        $diff = $con->real_escape_string($_POST['diff'] ?? '');

        // Standard logic for familyname
        $familyname = "";
        if ($structure == "በግል" || $structure == "") {
            if ($RegisteredStatus == "የአርሶ አደር ቤተሰብ") $familyname = $familyn1;
            elseif ($RegisteredStatus == "አርሶ አደር") $familyname = $familyn2;
            else $familyname = $familyn3;
        } elseif ($structure == "የማህበር") {
            $familyname = $assoc;
            if ($diff == "FA") $RegisteredStatus = $diff;
        } elseif ($structure == "በተቋም") {
            $familyname = $assoc1;
            if ($diff == "INS") $RegisteredStatus = $diff;
        }

        // Numeric fields - Ensure they are integer 0 if blank
        $numeric_fields = [
            'site_area', 'totalbreeding', 'milking_cows', 'non_milking_cows', 
            'no_heifers', 'male_calves', 'female_calves', 'milk_production', 'meat_production'
        ];
        $nums = [];
        foreach ($numeric_fields as $f) {
            $val = $_POST[$f] ?? '';
            $nums[$f] = (is_numeric($val) && $val !== '') ? $val : 0;
        }

        $breeding = $con->real_escape_string($_POST['breeding'] ?? '');
        $breedtype = $con->real_escape_string($_POST['breedtype'] ?? '');
        $purpose_breeding = $con->real_escape_string($_POST['purpose_breeding'] ?? '');

        if (!empty($familyname) && !empty($milkinfo_label)) {
            // Check if already registered
            $check_sql = mysqli_query($con, "SELECT * FROM l_milk WHERE member_id = '$familyname' AND types='$milkinfo_id'");
            if (mysqli_num_rows($check_sql) > 0) {
                $errormsg = "Data already registered for this member and type.";
            } else {
                $sql = "INSERT INTO l_milk (
                    registered_status, member_id, types, structure, breeding, site_area, breedtype, 
                    milking_cows, non_milking_cows, no_heifers, male_calves, female_calves, 
                    milk_production, totalbreeding, meat_production, purpose_breeding, 
                    subcity_id, woreda_id, users_id
                ) VALUES (
                    '$RegisteredStatus', '$familyname', '$milkinfo_id', '$structure', '$breeding', 
                    '{$nums['site_area']}', '$breedtype', '{$nums['milking_cows']}', '{$nums['non_milking_cows']}', 
                    '{$nums['no_heifers']}', '{$nums['male_calves']}', '{$nums['female_calves']}', 
                    '{$nums['milk_production']}', '{$nums['totalbreeding']}', '{$nums['meat_production']}', 
                    '$purpose_breeding', '$subcity_id', '$woreda_id', '$uid'
                )";

                if ($con->query($sql) === TRUE) {
                    $last_id = $con->insert_id;
                    $uniqueCode = generateUniqueMilkID($last_id);
                    $con->query("UPDATE l_milk SET code = '$uniqueCode' WHERE id = $last_id");
                    $successmsg = "Successfully registered. Code: " . $uniqueCode;
                } else {
                    $errormsg = "Database Error: " . $con->error;
                }
            }
        } else {
            $errormsg = "Please select Member and Cattle Information type.";
        }
    } else {
        $fillmessage = "Welcome: Please fill the form and submit.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ከብት መረጃ</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <style>
    .hr-container { position: relative; width: 100%; margin: 20px 0; }
    hr { border: none; height: 1px; background: #dee2e6; }
    .info { position: absolute; top: -10px; left: 50%; transform: translateX(-50%); background: #fff; padding: 0 10px; font-size: 12px; color: #6c757d; font-weight: bold; }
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
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-12">
            <?php if($successmsg): ?>
              <div class="alert alert-success alert-dismissible"><h5><i class="icon fas fa-check"></i> Success!</h5><?php echo $successmsg; ?></div>
            <?php endif; ?>
            <?php if($errormsg): ?>
              <div class="alert alert-danger alert-dismissible"><h5><i class="icon fas fa-ban"></i> Error!</h5><?php echo $errormsg; ?></div>
            <?php endif; ?>
            <?php if($fillmessage && !$successmsg && !$errormsg): ?>
              <div class="alert alert-info alert-dismissible"><h5><i class="icon fas fa-info"></i> Info</h5><?php echo $fillmessage; ?></div>
            <?php endif; ?>

            <div class="card card-primary">
              <div class="card-header"><h3 class="card-title">Registration Form</h3></div>
              <form action="L_milkinfo.php" method="POST">
                <div class="card-body">
                  <div class="row">
                    <div class="col-md-4">
                      <div class="form-group">
                        <label>ከብት መረጃ</label>
                        <select name="milkinfo" id="milks" class="form-control select2bs4" onchange="milksinfo()" required>
                          <option value="">Choose ---</option>
                          <option value="ወተት">ወተት</option>
                          <option value="ዳልጋ">ዳልጋ</option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label>አደረጃጀት</label>
                        <select name="structure" id="ca0" class="form-control select2bs4" onchange="lca()">
                          <option value="በግል" selected>በግል</option>
                          <option value="የማህበር">የማህበር</option>
                          <option value="በተቋም">በተቋም</option>
                        </select>
                      </div>
                    </div>

                    <div class="col-md-4" id="ca1" style="display:none;">
                      <div class="form-group">
                        <label>የማህበር ዝርዝር</label>
                        <select name="assoc" class="form-control select2bs4">
                          <option value="">Choose ---</option>
                          <?php
                          $sts = mysqli_query($con,"SELECT woreda_id FROM users WHERE id='$uid'");
                          $nss = mysqli_fetch_array($sts);
                          $woreda = $nss['woreda_id'] ?? 0;
                          $quey = mysqli_query($con,"SELECT * FROM l_association WHERE woreda_id='$woreda' ORDER BY id DESC");
                          while($rows = mysqli_fetch_array($quey)){
                              echo "<option value='".htmlentities($rows['id'])."'>".htmlentities($rows['code']).": ".htmlentities($rows['association_name'])."</option>";
                          }
                          ?>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-4" id="ca1org" style="display:none;">
                      <div class="form-group">
                        <label>የተቋም ሥም</label>
                        <select name="assoc1" class="form-control select2bs4">
                          <option value="">Choose ---</option>
                          <?php
                          $quey = mysqli_query($con,"SELECT * FROM l_institution WHERE woreda_id='$woreda' ORDER BY id DESC");
                          while($rows = mysqli_fetch_array($quey)){
                              echo "<option value='".htmlentities($rows['code'])."'>".htmlentities($rows['institution_type']).": ".htmlentities($rows['institution_name'])."</option>";
                          }
                          ?>
                        </select>
                      </div>
                    </div>
                  </div>

                  <div class="hr-container"><hr><span class="info">Personal Information</span></div>

                  <div class="row" id="private_fields">
                    <div class="col-md-4" id="def0">
                      <div class="form-group">
                        <label>የተመዝገቢዎች ሁኔታ</label>
                        <select name="RegisteredStatus" id="status" class="form-control select2bs4" onchange="abWork()">
                          <option value="LS">Registered here</option>
                          <option value="አርሶ አደር">አርሶ አደር</option>
                          <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-4" id="defl">
                      <div class="form-group">
                        <label>ስም ዝርዝር</label>
                        <select name="familyn3" class="form-control select2bs4">
                          <option value="">Choose ---</option>
                          <?php
                          $quey = mysqli_query($con,"SELECT * FROM l_userinformation WHERE woreda_id='$woreda' ORDER BY id DESC");
                          while($rows = mysqli_fetch_array($quey)){
                              echo "<option value='".htmlentities($rows['reg_code_no'])."'>".htmlentities($rows['fullname'])."</option>";
                          }
                          ?>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-4" id="farmer" style="display:none;">
                      <div class="form-group">
                        <label>አርሶ አደር ስም</label>
                        <select name="familyn2" class="form-control select2bs4">
                          <option value="">Choose ---</option>
                          <?php
                          $quey = mysqli_query($con, "SELECT * FROM farmersdb WHERE woreda_id='$woreda' AND farmerStatus='live' ORDER BY id DESC");
                          while($rows = mysqli_fetch_array($quey)){
                              echo "<option value='".htmlentities($rows['reg_code_no'])."'>".htmlentities($rows['fullname'])."</option>";
                          }
                          ?>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-4" id="family" style="display:none;">
                      <div class="form-group">
                        <label>የአርሶ አደር ቤተሰብ ስም</label>
                        <select name="familyn1" class="form-control select2bs4">
                          <option value="">Choose ---</option>
                          <?php
                          $quey = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE woreda_id='$woreda' ORDER BY id DESC");
                          while($rows = mysqli_fetch_array($quey)){
                              echo "<option value='".htmlentities($rows['reg_code_no'])."'>".htmlentities($rows['fullname'])."</option>";
                          }
                          ?>
                        </select>
                      </div>
                    </div>
                  </div>

                  <div class="hr-container"><hr><span class="info">Cattle Details</span></div>

                  <div class="row">
                    <div class="col-md-4">
                      <div class="form-group">
                        <label>እርባታው የሚከናወነው</label>
                        <select name="breeding" class="form-control select2bs4">
                          <option value="በራስ ይዞታ/ስፋት">በራስ ይዞታ/ስፋት</option>
                          <option value="በመንግስት ሼድ/ብዛት">በመንግስት ሼድ/ብዛት</option>
                          <option value="በኪራይ የቦታ ስፋት በካ.ሜ">በኪራይ የቦታ ስፋት በካ.ሜ</option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group"><label>የቦታው ስፋት በካሬ</label><input type="number" name="site_area" class="form-control"></div>
                    </div>
                    <div class="col-md-4" id="cat1" style="display:none;">
                      <div class="form-group"><label>የግብዓት ብዛት</label><input type="number" name="totalbreeding" class="form-control"></div>
                    </div>
                  </div>

                  <div class="row" id="milk_only_fields">
                    <div class="col-md-3">
                      <div class="form-group"><label>የምትታለብ ላም ብዛት</label><input type="number" name="milking_cows" class="form-control"></div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group"><label>የማትታለብ ላም ብዛት</label><input type="number" name="non_milking_cows" class="form-control"></div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group"><label>ጊደር ብዛት</label><input type="number" name="no_heifers" class="form-control"></div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group"><label>ወንድ ጥጃ ብዛት</label><input type="number" name="male_calves" class="form-control"></div>
                    </div>
                  </div>

                  <div class="row" id="more_milk_fields">
                    <div class="col-md-4">
                      <div class="form-group"><label>ሴት ጥጃ ብዛት</label><input type="number" name="female_calves" class="form-control"></div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group"><label>የወተት ምርት በሊትር/ቀን</label><input type="number" name="milk_production" class="form-control"></div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label>ዝርያ</label>
                        <select name="breedtype" class="form-control select2bs4">
                           <option value="">Choose ---</option>
                           <option value="የሀገረሰብ">የሀገረሰብ</option>
                           <option value="የተዳቀለ">የተዳቀለ</option>
                        </select>
                      </div>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-4" id="cat2" style="display:none;">
                      <div class="form-group"><label>የሚገኝ የሥጋ ምርት በኪ/ግ</label><input type="number" name="meat_production" class="form-control"></div>
                    </div>
                    <div class="col-md-8">
                       <div class="form-group">
                         <label>እርባታው የሚከናወንበት ዓላማ</label>
                         <select name="purpose_breeding" class="form-control select2bs4">
                            <option value="ለቤተሰብ ፍጆታ">ለቤተሰብ ፍጆታ</option>
                            <option value="ለሥራ እድል በቋሚነት">ለሥራ እድል በቋሚነት</option>
                            <option value="ለሥራ እድል በጊዜያዊነት">ለሥራ እድል በጊዜያዊነት</option>
                         </select>
                       </div>
                    </div>
                  </div>
                </div>
                <div class="card-footer">
                  <button type="submit" name="nextPage" class="btn btn-primary btn-lg">Submit Cattle Data</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
  <?php include("includes/footer.php"); ?>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script>
  $(function () { $('.select2bs4').select2({ theme: 'bootstrap4' }); });

  function milksinfo() {
    var val = document.getElementById('milks').value;
    var isDarga = (val === 'ዳልጋ');
    document.getElementById("cat1").style.display = isDarga ? 'block' : 'none';
    document.getElementById("cat2").style.display = isDarga ? 'block' : 'none';
    
    document.getElementById("milk_only_fields").style.display = isDarga ? 'none' : 'flex';
    document.getElementById("more_milk_fields").style.display = isDarga ? 'none' : 'flex';
  }

  function abWork() {
    var works = document.getElementById("status").value;
    document.getElementById("defl").style.display = (works == "LS") ? 'block' : 'none';
    document.getElementById("farmer").style.display = (works == "አርሶ አደር") ? 'block' : 'none';
    document.getElementById("family").style.display = (works == "የአርሶ አደር ቤተሰብ") ? 'block' : 'none';
  }

  function lca() {
    var val = document.getElementById("ca0").value;
    document.getElementById("ca1").style.display = (val == "የማህበር") ? 'block' : 'none';
    document.getElementById("ca1org").style.display = (val == "በተቋም") ? 'block' : 'none';
    document.getElementById("private_fields").style.display = (val == "በግል") ? 'flex' : 'none';
  }
</script>
</body>
</html>