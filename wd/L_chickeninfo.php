<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../database/includes/config.php');

// Version Marker: 2026-03-05-V3
// echo "DEBUG: File Version V3 Loaded<br>"; 

function generateUniqueUserID($memberid) {
    return "LSCH0" . $memberid;
}

$errormsg="";
$successmsg = "";
$fillmessage="";
$uid = isset($_SESSION['id']) ? $_SESSION['id'] : 0;
$farmerss = isset($_GET['farmerUnique']) ? $_GET['farmerUnique'] : "";
$farmerMessage = ""; 
$errorfarmerMessage="";

if(strlen($_SESSION['wadmin'] ?? '') == 0) { 
    header('location:../index.php');
    exit;
} else {
    if(isset($_POST['nextPage'])) {
        $st = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
        $ns = mysqli_fetch_array($st);

        $woreda_id = $ns['woreda_id'] ?? 0;
        $subcity_id = $ns['workplace'] ?? 0;
        
        $companyName = "";
        $familyname = "";
        
        // Extract POST data safely
        $chickeninfo = $con->real_escape_string($_POST['chickeninfo'] ?? '');
        $RegisteredStatus = $con->real_escape_string($_POST['RegisteredStatus'] ?? '');
        $familyn1 = $con->real_escape_string($_POST['familyn1'] ?? '');
        $familyn2 = $con->real_escape_string($_POST['familyn2'] ?? '');
        $familyn3 = $con->real_escape_string($_POST['familyn3'] ?? '');
        $structure = $con->real_escape_string($_POST['structure'] ?? '');
        $totalmember = $con->real_escape_string($_POST['totalmember'] ?? '');
        $breeding = $con->real_escape_string($_POST['breeding'] ?? '');
        $site_area = $con->real_escape_string($_POST['site_area'] ?? '');
        $five = $con->real_escape_string($_POST['five'] ?? '');
        $ten = $con->real_escape_string($_POST['ten'] ?? '');
        $fifty = $con->real_escape_string($_POST['fifty'] ?? '');
        $hundred = $con->real_escape_string($_POST['hundred'] ?? '');
        
        $inputs = $con->real_escape_string($_POST['inputs'] ?? '');
        $breedtype = $con->real_escape_string($_POST['breedtype'] ?? '');
        $chickenage = $con->real_escape_string($_POST['chickenage'] ?? '');
        $datestartedegge = $con->real_escape_string($_POST['datestartedegge'] ?? '');
        $dailyproduct = $con->real_escape_string($_POST['dailyproduct'] ?? '');
        $familyconsumption = $con->real_escape_string($_POST['familyconsumption'] ?? '');

        $assoc = $con->real_escape_string($_POST['assoc'] ?? '');
        $assoc1 = $con->real_escape_string($_POST['assoc1'] ?? '');
        $diff = $con->real_escape_string($_POST['diff'] ?? '');

        // Convert empty strings to 0 for numeric/integer database columns
        $totalmember = (is_numeric($totalmember) && $totalmember !== '') ? $totalmember : 0;
        $site_area = (is_numeric($site_area) && $site_area !== '') ? $site_area : 0;
        $five = (is_numeric($five) && $five !== '') ? $five : 0;
        $ten = (is_numeric($ten) && $ten !== '') ? $ten : 0;
        $fifty = (is_numeric($fifty) && $fifty !== '') ? $fifty : 0;
        $hundred = (is_numeric($hundred) && $hundred !== '') ? $hundred : 0;
        $inputs = (is_numeric($inputs) && $inputs !== '') ? $inputs : 0;
        $chickenage = (is_numeric($chickenage) && $chickenage !== '') ? $chickenage : 0;

        if ($RegisteredStatus == "የአርሶ አደር ቤተሰብ") {
            $familyname = $familyn1;
            $res = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE reg_code_no='$familyname'");
            if ($row = mysqli_fetch_array($res)) { $companyName = $row['reg_code_no']; }
        } elseif ($RegisteredStatus == "አርሶ አደር") {
            $familyname = $familyn2;
            $res = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no='$familyname'");
            if ($row = mysqli_fetch_array($res)) { $companyName = $row['reg_code_no']; }
        } elseif ($RegisteredStatus == "LS") {
            $familyname = $familyn3;
            $res = mysqli_query($con, "SELECT * FROM l_userinformation WHERE reg_code_no='$familyname'");
            if ($row = mysqli_fetch_array($res)) { $companyName = $row['reg_code_no']; }
        }

        if ($structure == "የማህበር") {
            $familyname = $assoc;
            if ($diff == "FA") { $RegisteredStatus = $diff; }
        } elseif ($structure == "በተቋም") {
            $familyname = $assoc1;
            if ($diff == "INS") { $RegisteredStatus = $diff; }
        }

        if (!empty($chickeninfo) && !empty($familyname)) {
            $check_sql = mysqli_query($con, "SELECT * FROM l_chickendb WHERE member_id = '$familyname' AND chicken_type='$chickeninfo'");
            if (mysqli_num_rows($check_sql) > 0) {
                $errormsg = "Data Already registered";
            } else {
                $sql = "INSERT INTO l_chickendb (registered_status, member_id, chicken_type, structure, total_member, breeding, site_area, five, ten, fifty, hundred, inputs, type_breed, chicken_age, day_started_laying_eggs, daily_product, family_consumption, subcity_id, woreda_id, users_id) 
                        VALUES ('$RegisteredStatus', '$familyname', '$chickeninfo', '$structure', '$totalmember', '$breeding', '$site_area', '$five', '$ten', '$fifty', '$hundred', '$inputs', '$breedtype', '$chickenage', '$datestartedegge', '$dailyproduct', '$familyconsumption', '$subcity_id', '$woreda_id', '$uid')";
                
                if ($con->query($sql) === TRUE) {
                    $last_id = $con->insert_id;
                    $uniqueCode = generateUniqueUserID($last_id);
                    $update = "UPDATE l_chickendb SET code = '$uniqueCode' WHERE id = $last_id";
                    if ($con->query($update)) {
                        $successmsg = "Successfully registered. Code: " . $uniqueCode;
                    } else {
                        $errormsg = "Error updating code: " . $con->error;
                    }
                } else {
                    $errormsg = "Error inserting data: " . $con->error;
                }
            }
        } else {
            $errormsg = "Please fill all required data (Chicken Info and Member)!";
        }
    } else {
        $fillmessage = "Welcome: Please fill the form and submit";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>የዶሮ መረጃ</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <style>
    .hr-container { position: relative; width: 100%; margin: 20px 0; }
    hr { border: none; height: 2px; background: linear-gradient(90deg, #ff6f61, #6a11cb); }
    .info { position: absolute; top: -25px; left: 50%; transform: translateX(-50%); font-size: 14px; font-weight: bold; color: #555; }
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
          <div class="col-sm-6"><h1>የዶሮ መረጃ</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Chicken Form</li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-12">
            <?php if($successmsg): ?>
              <div class="alert alert-success alert-dismissible">
                <h5><i class="icon fas fa-check"></i> Well done!</h5>
                <?php echo $successmsg; ?>
              </div>
            <?php endif; ?>

            <?php if($errormsg): ?>
              <div class="alert alert-danger alert-dismissible">
                <h5><i class="icon fas fa-ban"></i> Error!</h5>
                <?php echo $errormsg; ?>
              </div>
            <?php endif; ?>

            <?php if($fillmessage && !$successmsg && !$errormsg): ?>
              <div class="alert alert-info alert-dismissible">
                <h5><i class="icon fas fa-info"></i> Info</h5>
                <?php echo $fillmessage; ?>
              </div>
            <?php endif; ?>

            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Registration Form</h3>
              </div>
              <form action="L_chickeninfo.php" method="POST">
                <div class="card-body">
                  <div class="row">
                    <div class="col-md-4">
                      <div class="form-group">
                        <label>የዶሮ መረጃ</label>
                        <select name="chickeninfo" id="chicken" class="form-control select2bs4" style="width: 100%;" required>
                          <option value="">Choose ---</option>
                          <?php
                          $searchText1 = $con->real_escape_string('chicken');
                          $searchText2 = $con->real_escape_string('ዶሮ');
                          $sec_res = mysqli_query($con,"SELECT * FROM sub_sector WHERE sector_name LIKE '%$searchText1%' OR sector_name LIKE '%$searchText2%'");
                          if($sec_row = mysqli_fetch_array($sec_res)){
                              $chid = $sec_row['id'];
                              $sub_res = mysqli_query($con,"SELECT * FROM lsubsubsector WHERE subsector_id='$chid'");
                              while($rows = mysqli_fetch_array($sub_res)){
                                  echo "<option value='".htmlentities($rows['id'])."'>".htmlentities($rows['sub_name'])."</option>";
                              }
                          }
                          ?>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label>አደረጃጀት</label>
                        <select name="structure" class="form-control select2bs4" style="width: 100%;" id="ca0" onchange="lca()">
                          <option value="በግል" selected>በግል</option>
                          <option value="የማህበር">የማህበር</option>
                          <option value="በተቋም">በተቋም</option>
                        </select>
                      </div>
                    </div>

                    <div class="col-md-4" style="display:none;" id="ca1">
                      <div class="form-group">
                        <label>የማህበር ዝርዝር</label>
                        <select name="assoc" class="form-control select2bs4" style="width: 100%;">
                          <option value="">Choose</option>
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

                    <div class="col-md-4" style="display:none;" id="ca1org">
                      <div class="form-group">
                        <label>የተቋም ሥም</label>
                        <select name="assoc1" class="form-control select2bs4" style="width: 100%;">
                          <option value="">Choose</option>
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

                  <div class="hr-container">
                    <hr><span class="info">Select Personal Info Category</span>
                  </div>

                  <div class="row">
                    <div class="col-md-4" id="def0">
                      <div class="form-group">
                        <label>የተመዝገቢዎች ሁኔታ</label>
                        <select name="RegisteredStatus" id="status" class="form-control select2bs4" style="width: 100%;" onchange="abWork()">
                          <option value="LS">Registered here</option>
                          <option value="አርሶ አደር">አርሶ አደር</option>
                          <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-4" id="defl">
                      <div class="form-group">
                        <label>ስም ዝርዝር</label>
                        <select name="familyn3" class="form-control select2bs4" style="width: 100%;">
                          <option value="">Choose</option>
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
                        <select name="familyn2" class="form-control select2bs4" id="farmer2" style="width: 100%;">
                          <option value="">Choose ---</option>
                          <?php
                          $quey = mysqli_query($con,"SELECT * FROM farmersdb WHERE woreda_id='$woreda' AND farmerStatus='live' ORDER BY id DESC");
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
                        <select name="familyn1" class="form-control select2bs4" style="width: 100%;">
                          <option value="">Choose ---</option>
                          <?php
                          $qu = mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE woreda_id='$woreda' ORDER BY id DESC");
                          while($rws = mysqli_fetch_array($qu)){
                              echo "<option value='".htmlentities($rws['reg_code_no'])."'>".htmlentities($rws['fullname'])."</option>";
                          }
                          ?>
                        </select>
                      </div>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-4">
                      <div class="form-group">
                        <label>እርባታው የሚካሄደው</label>
                        <select name="breeding" class="form-control select2bs4" id="cal0" onchange="lcal()">
                          <option value="በወለል" selected>በወለል</option>
                          <option value="በኬጅ">በኬጅ</option>
                        </select>
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label>የቦታው ስፋት በካሬ</label>
                        <input type="number" name="site_area" id="kr" class="form-control">
                      </div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group">
                        <label>የግብዓት ብዛት</label>
                        <input type="number" name="inputs" class="form-control">
                      </div>
                    </div>
                  </div>

                  <div class="row" id="cage_fields" style="display:none;">
                    <div class="col-md-3">
                      <div class="form-group"><label>በባለ አምስት</label><input type="number" name="five" class="form-control"></div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group"><label>በባለ አስር</label><input type="number" name="ten" class="form-control"></div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group"><label>በባለ ሃምሳ</label><input type="number" name="fifty" class="form-control"></div>
                    </div>
                    <div class="col-md-3">
                      <div class="form-group"><label>በባለ መቶ</label><input type="number" name="hundred" class="form-control"></div>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-4">
                      <div class="form-group"><label>የዝርያ አይነት</label><input type="text" name="breedtype" class="form-control"></div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group"><label>የዶሮዎች ዕድሜ</label><input type="number" name="chickenage" class="form-control"></div>
                    </div>
                    <div class="col-md-4">
                      <div class="form-group"><label>ዕንቁላል መጣል የጀመሩበት ቀን</label><input type="date" name="datestartedegge" class="form-control"></div>
                    </div>
                  </div>

                  <div class="row">
                    <div class="col-md-6">
                      <div class="form-group"><label>በቀን የሚገኝ ምርት</label><input type="text" name="dailyproduct" class="form-control"></div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label>እርባታው የሚከናወንበት ዓላማ</label>
                        <select name="familyconsumption" class="form-control select2bs4">
                          <option value="ለቤተሰብ ፍጆታ" selected>ለቤተሰብ ፍጆታ</option>
                          <option value="ለሥራ እድል">ለሥራ እድል</option>
                          <option value="በቄብ ደረጃ ለመሸጥ">በቄብ ደረጃ ለመሸጥ</option>
                          <option value="እስከ እንቁላል ጣይ ማሳደግ">እስከ እንቁላል ጣይ ማሳደግ</option>
                        </select>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="card-footer">
                  <button type="submit" name="nextPage" class="btn btn-primary btn-block">Submit Data</button>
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
  $(function () {
    $('.select2bs4').select2({ theme: 'bootstrap4' });
  });

  function abWork(){
    var works = document.getElementById("status").value;
    document.getElementById("defl").style.display = (works == "LS") ? 'block' : 'none';
    document.getElementById("farmer").style.display = (works == "አርሶ አደር") ? 'block' : 'none';
    document.getElementById("family").style.display = (works == "የአርሶ አደር ቤተሰብ") ? 'block' : 'none';
  }

  function lca(){
    var val = document.getElementById("ca0").value;
    document.getElementById("ca1").style.display = (val == "የማህበር") ? 'block' : 'none';
    document.getElementById("ca1org").style.display = (val == "በተቋም") ? 'block' : 'none';
    var isPrivate = (val == "በግል");
    document.getElementById("def0").style.display = isPrivate ? 'block' : 'none';
    document.getElementById("defl").style.display = isPrivate ? 'block' : 'none';
  }

  function lcal(){
    var val = document.getElementById("cal0").value;
    document.getElementById("cage_fields").style.display = (val == "በኬጅ") ? 'flex' : 'none';
    document.getElementById("kr").disabled = (val == "በኬጅ");
  }
</script>
</body>
</html>