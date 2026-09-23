<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../database/includes/config.php');

// Version Marker: 2026-03-05-V1
// Helper function for unique ID
function generateUniqueVaccineID($memberid) {
    return "LS0AV0" . $memberid;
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

        $RegisteredStatus = $con->real_escape_string($_POST['RegisteredStatus'] ?? '');
        $structure = $con->real_escape_string($_POST['structure'] ?? '');
        $familyn1 = $con->real_escape_string($_POST['familyn1'] ?? '');
        $familyn2 = $con->real_escape_string($_POST['familyn2'] ?? '');
        $familyn3 = $con->real_escape_string($_POST['familyn3'] ?? '');
        $assoc = $con->real_escape_string($_POST['assoc'] ?? '');
        $assoc1 = $con->real_escape_string($_POST['assoc1'] ?? '');
        $diff = $con->real_escape_string($_POST['diff'] ?? '');

        // Animal Data Extraction & Cleanup
        $fields = [
            'catt1', 'catt2', 'catt3', 'sh1', 'sh2', 'sh3', 'gt1', 'gt2', 'gt3', 'hen1', 'hen2', 'hen3',
            'dc1', 'dc2', 'dc3', 'dg1', 'dg2', 'dg3', 'dp1', 'dp2', 'dp3', 'ds1', 'ds2', 'ds3', 'dn1', 'dn2', 'dn3',
            'gb', 'br', 'dat', 'orgn', 'orgname'
        ];
        $data = [];
        foreach ($fields as $field) {
            $val = $con->real_escape_string($_POST[$field] ?? '');
            // For quantity fields (ending in 1 or 3, or 'br'), ensure numeric
            if (preg_match('/1$|3$|^br$/', $field) && !is_numeric($val)) {
                $data[$field] = 0;
            } else {
                $data[$field] = $val;
            }
        }

        $familyname = "";
        if ($structure == "በግል") {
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

        if (empty($familyname) || empty($structure)) {
            $errormsg = "Please select a Member and Structure.";
        } else {
            // Check for duplicate in last 3 months
            $check = mysqli_query($con, "SELECT created_at FROM l_animal_received_vaccine WHERE member_id = '$familyname' AND created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)");
            if ($row = mysqli_fetch_array($check)) {
                $errormsg = "This member already received service on " . $row['created_at'] . ". Please wait for the next period.";
            } else {
                $sql = "INSERT INTO l_animal_received_vaccine (
                    registered_status, member_id, structure, orgn, orgname, 
                    catt_quantity, catt_case_type, catt_drug_type, 
                    sh_quantity, sh_case_type, sh_drug_type, 
                    gt_quantity, gt_case_type, gt_drug_type, 
                    hen_quantity, hen_case_type, hen_drug_type, 
                    dc1, dc2, dc3, dg1, dg2, dg3, dp1, dp2, dp3, ds1, ds2, ds3, dn1, dn2, dn3, 
                    gb, br, dat, subcity_id, woreda_id, users_id
                ) VALUES (
                    '$RegisteredStatus', '$familyname', '$structure', '{$data['orgn']}', '{$data['orgname']}',
                    '{$data['catt1']}', '{$data['catt2']}', '{$data['catt3']}',
                    '{$data['sh1']}', '{$data['sh2']}', '{$data['sh3']}',
                    '{$data['gt1']}', '{$data['gt2']}', '{$data['gt3']}',
                    '{$data['hen1']}', '{$data['hen2']}', '{$data['hen3']}',
                    '{$data['dc1']}', '{$data['dc2']}', '{$data['dc3']}',
                    '{$data['dg1']}', '{$data['dg2']}', '{$data['dg3']}',
                    '{$data['dp1']}', '{$data['dp2']}', '{$data['dp3']}',
                    '{$data['ds1']}', '{$data['ds2']}', '{$data['ds3']}',
                    '{$data['dn1']}', '{$data['dn2']}', '{$data['dn3']}',
                    '{$data['gb']}', '{$data['br']}', '{$data['dat']}',
                    '$subcity_id', '$woreda_id', '$uid'
                )";

                if ($con->query($sql) === TRUE) {
                    $last_id = $con->insert_id;
                    $uniqueCode = generateUniqueVaccineID($last_id);
                    $con->query("UPDATE l_animal_received_vaccine SET code = '$uniqueCode' WHERE id = $last_id");
                    $successmsg = "Successfully registered. Code: " . $uniqueCode;
                } else {
                    $errormsg = "Database Error: " . $con->error;
                }
            }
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
    <title>የእንስሳት ሕክምና መረጃ</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="../dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
    <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
    <style>
        .animal-section { background: #f8f9fa; border-radius: 8px; padding: 15px; margin-bottom: 20px; border-left: 5px solid #007bff; }
        .section-header { margin-bottom: 15px; color: #007bff; font-weight: bold; border-bottom: 1px solid #dee2e6; padding-bottom: 5px; }
        .red { color: red; }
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
                    <div class="col-sm-6"><h1>የእንስሳት ሕክምና መረጃ</h1></div>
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

                        <form action="L_manimalreceivedvaccine.php" method="POST">
                            <div class="card card-primary">
                                <div class="card-header"><h3 class="card-title">General Information</h3></div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>አደረጃጀት <sup class="red">*</sup></label>
                                                <select name="structure" id="ca0" class="form-control select2bs4" onchange="lca()" required>
                                                    <option value="">Choose ---</option>
                                                    <option value="በግል">በግል</option>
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
                                                <label>የተቋም ሥም </label>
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

                                    <div class="row" id="personal_info_section">
                                        <div class="col-md-4">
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
                                                <label>ስም ዝርዝር (LS)</label>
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
                                </div>
                            </div>

                            <div class="card card-info mt-4">
                                <div class="card-header"><h3 class="card-title">አገልግሎት ሰጪ ተቋም እና የእንስሳት ዓይነት</h3></div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>ተቋም ዓይነት <sup class="red">*</sup></label>
                                                <select name="orgn" class="form-control select2bs4" required>
                                                    <option value="">Choose ---</option>
                                                    <option value="የመንግስት">የመንግስት</option>
                                                    <option value="የግል">የግል</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>ተቋም ስም <sup class="red">*</sup></label>
                                                <input type="text" name="orgname" class="form-control" required>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Animal Grid - Simplified Structure -->
                                    <div class="row">
                                        <?php
                                        $animals = [
                                            ['label' => 'የዳልጋ ከብት', 'prefix' => 'catt'],
                                            ['label' => 'የጋማ ከብት', 'prefix' => 'dc'],
                                            ['label' => 'ግመል', 'prefix' => 'dg'],
                                            ['label' => 'በግ', 'prefix' => 'sh'],
                                            ['label' => 'ፍየል', 'prefix' => 'gt'],
                                            ['label' => 'አሳማ', 'prefix' => 'dp'],
                                            ['label' => 'ዶሮ', 'prefix' => 'hen'],
                                            ['label' => 'ውሻ', 'prefix' => 'ds'],
                                            ['label' => 'ድመት', 'prefix' => 'dn'],
                                        ];

                                        foreach ($animals as $animal): ?>
                                            <div class="col-md-4">
                                                <div class="animal-section">
                                                    <div class="section-header"><?php echo $animal['label']; ?></div>
                                                    <div class="form-group">
                                                        <label>ብዛት</label>
                                                        <input type="number" name="<?php echo $animal['prefix']; ?>1" class="form-control form-control-sm">
                                                    </div>
                                                    <div class="form-group">
                                                        <label>የኬዝ ዓይነት</label>
                                                        <input type="text" name="<?php echo $animal['prefix']; ?>2" class="form-control form-control-sm">
                                                    </div>
                                                    <div class="form-group">
                                                        <label>የመድኃኒት ዓይነት</label>
                                                        <input type="text" name="<?php echo $animal['prefix']; ?>3" class="form-control form-control-sm">
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <div class="row mt-3">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>የተሰበሰበ ገቢ</label>
                                                <select name="gb" class="form-control select2bs4">
                                                    <option value="">Choose ---</option>
                                                    <option value="በመንግስት">በመንግስት</option>
                                                    <option value="በአርቢው">በአርቢው</option>
                                                    <option value="በድጋፍ(ነፃ)">በድጋፍ(ነፃ)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group"><label>ብር</label><input type="number" name="br" class="form-control"></div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group"><label>ቀን</label><input type="date" name="dat" class="form-control"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <button type="submit" name="nextPage" class="btn btn-primary btn-lg">Submit Medical Service Data</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script>
    $(function () { $('.select2bs4').select2({ theme: 'bootstrap4' }); });

    function lca() {
        var val = document.getElementById("ca0").value;
        document.getElementById("ca1").style.display = (val == "የማህበር") ? 'block' : 'none';
        document.getElementById("ca1org").style.display = (val == "በተቋም") ? 'block' : 'none';
        document.getElementById("personal_info_section").style.display = (val == "በግል") ? 'flex' : 'none';
    }

    function abWork() {
        var works = document.getElementById("status").value;
        document.getElementById("defl").style.display = (works == "LS") ? 'block' : 'none';
        document.getElementById("farmer").style.display = (works == "አርሶ አደር") ? 'block' : 'none';
        document.getElementById("family").style.display = (works == "የአርሶ አደር ቤተሰብ") ? 'block' : 'none';
    }
</script>
</body>
</html>