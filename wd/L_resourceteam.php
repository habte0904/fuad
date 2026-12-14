<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg=""; $successmsg=""; $fillmessage=""; $uniqueUserID="";
$uid=$_SESSION['id'];
if(strlen($_SESSION['wadmin'])==0){ header('location:../index.php'); exit; }

$sts0=mysqli_query($con,"SELECT woreda_id FROM users WHERE id='$uid'");
$nss0=mysqli_fetch_array($sts0); $woreda=$nss0['woreda_id']??0;

if(isset($_POST['nextPage'])){
    $st=mysqli_query($con,"SELECT * FROM users WHERE id='$uid'"); $ns=mysqli_fetch_array($st);
    $woreda_id=$ns['woreda_id']; $subcity_id=$ns['workplace'];
    $woredas=$con->real_escape_string($ns['woreda_id']);
    $wname=$con->real_escape_string($ns['woredaname']);
    
    $RegisteredStatus=$con->real_escape_string($_POST['RegisteredStatus']??'');
    $familyn1=$con->real_escape_string($_POST['familyn1']??'');
    $familyn2=$con->real_escape_string($_POST['familyn2']??'');
    $familyn3=$con->real_escape_string($_POST['familyn3']??'');
    $structure=$con->real_escape_string($_POST['structure']??'');
    $assoc=$con->real_escape_string($_POST['assoc']??'');
    $assoc1=$con->real_escape_string($_POST['assoc1']??'');
    $diff=$con->real_escape_string($_POST['diff']??'');
    
    $eggdrop_fp=$con->real_escape_string($_POST['eggdrop_fp']??'0');
    $qeb_fp=$con->real_escape_string($_POST['qeb_fp']??'0');
    $chick_fp=$con->real_escape_string($_POST['chick_fp']??'0');
    $meat_fp=$con->real_escape_string($_POST['meat_fp']??'0');
    $milk_fp=$con->real_escape_string($_POST['milk_fp']??'0');
    $cattle_fp=$con->real_escape_string($_POST['cattle_fp']??'0');
    $sheep_fp=$con->real_escape_string($_POST['sheep_fp']??'0');
    $fish_fp=$con->real_escape_string($_POST['fish_fp']??'0');
    
    $cage_five=$con->real_escape_string($_POST['cage_five']??'0');
    $cage_ten=$con->real_escape_string($_POST['cage_ten']??'0');
    $cage_fifty=$con->real_escape_string($_POST['cage_fifty']??'0');
    $cage_hundred=$con->real_escape_string($_POST['cage_hundred']??'0');
    $modern_hive=$con->real_escape_string($_POST['modern_hive']??'0');
    $transition_hive=$con->real_escape_string($_POST['transition_hive']??'0');
    $em_technology=$con->real_escape_string($_POST['em_technology']??'');
    $aquaculture=$con->real_escape_string($_POST['aquaculture']??'');
    $hydroponic=$con->real_escape_string($_POST['hydroponic']??'');
    
    $resource_obtained=$con->real_escape_string($_POST['resource_obtained']??'');
    $resource_place=$con->real_escape_string($_POST['resource_place']??'');
    $resource_distributed_date=$con->real_escape_string($_POST['resource_distributed_date']??'');
    
    $familyname="";
    if($RegisteredStatus=="የአርሶ አደር ቤተሰብ"){$familyname=$familyn1;}
    elseif($RegisteredStatus=="አርሶ አደር"){$familyname=$familyn2;}
    elseif($RegisteredStatus=="LS"){$familyname=$familyn3;}
    if($structure=="የማህበር"){$familyname=$assoc; if($diff=="FA")$RegisteredStatus=$diff;}
    if($structure=="በተቋም"){$familyname=$assoc1; if($diff=="INS")$RegisteredStatus=$diff;}
    
    // Auto calculated data
    include('resourceteam/chickendata.php');
    include('resourceteam/cattledata.php');
    include('resourceteam/sheepdata.php');
    include('resourceteam/fishdata.php');
    include('resourceteam/beendata.php');
    
    if(empty($familyname)){
        $errormsg="Please select Person/Association/Institution!";
    } elseif(empty($structure)){
        $errormsg="Please select structure!";
    } else {
        $sql=mysqli_query($con,"SELECT * FROM l_resource WHERE member_id='$familyname'");
        if(mysqli_num_rows($sql)>0){
            $errormsg="Data already registered for this member!";
        } else {
            function generateResourceID($m){return "LS0R0".$m;}
            $ins_sql="INSERT INTO l_resource (registered_status,member_id,types,structure,qeb_quantity,qeb_type,eggdrop_quantity,eggdrop_type,meatch_quantity,meatch_type,milk_quantity,milk_type,cattle_fattening,sheep_fattening,goat_fattening,chick_fish,bee_colony,eggdrop_fp,qeb_fp,chick_fp,meat_fp,milk_fp,cattle_fp,sheep_fp,fish_fp,cage_five,cage_ten,cage_fifty,cage_hundred,modern_hive,transition_hive,em_technology,aquaculture,hydroponic,resource_obtained,resource_place,resource_distributed_date,subcity_id,woreda_id,users_id) VALUES ('$RegisteredStatus','$familyname','$sheepinfo','$structure','$qeb_quantity','$qeb_type','$eggdrop_quantity','$eggdrop_type','$meatch_quantity','$meatch_type','$milk_quantity','$milk_type','$cattle_fattening','$sheep_fattening','$goat_fattening','$chick_fish','$bee_colony','$eggdrop_fp','$qeb_fp','$chick_fp','$meat_fp','$milk_fp','$cattle_fp','$sheep_fp','$fish_fp','$cage_five','$cage_ten','$cage_fifty','$cage_hundred','$modern_hive','$transition_hive','$em_technology','$aquaculture','$hydroponic','$resource_obtained','$resource_place','$resource_distributed_date','$subcity_id','$woreda_id','$uid')";
            if($con->query($ins_sql)===TRUE){
                $lid=$con->insert_id; $uniqueUserID=generateResourceID($lid);
                $con->query("UPDATE l_resource SET code='$uniqueUserID' WHERE id=$lid");
                $successmsg="Successfully registered resource Code: ".$uniqueUserID;
            } else {
                $errormsg="Error inserting Data: ".$con->error;
            }
        }
    }
} else {
    $fillmessage="Welcome: Please fill form and submit";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | የግብአት መረጃ</title>
  <meta name="description" content="Register resource team information in the AAFUAMIS system.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root{--primary:#008785;--primary-dark:#006967;--primary-light:#e6f6f6;--danger:#ef4444;--success:#10b981;--text-main:#1e293b;--text-muted:#64748b;--border-color:#e2e8f0;--bg-surface:#fff;--bg-muted:#f8fafc;--radius-lg:16px;--radius-md:10px;--shadow-modal:0 25px 50px -12px rgba(15,23,42,0.25);}
    body{font-family:'Inter',sans-serif;background-color:#0f172a;color:var(--text-main);}
    .reg-modal-backdrop{position:fixed;inset:0;background:radial-gradient(circle at center,rgba(15,23,42,0.75) 0%,rgba(2,6,23,0.92) 100%);backdrop-filter:blur(8px);z-index:1040;display:flex;align-items:center;justify-content:center;padding:20px;overflow-y:auto;}
    .reg-modal-box{background:var(--bg-surface);width:100%;max-width:980px;border-radius:var(--radius-lg);box-shadow:var(--shadow-modal);border:1px solid rgba(255,255,255,0.2);display:flex;flex-direction:column;height:90vh;max-height:860px;min-height:500px;animation:modalFadeIn .3s cubic-bezier(.16,1,.3,1) forwards;overflow:hidden;}
    @keyframes modalFadeIn{from{opacity:0;transform:translateY(24px) scale(.97);}to{opacity:1;transform:translateY(0) scale(1);}}
    .modal-hero-header{background:linear-gradient(135deg,#008785 0%,#005655 100%);color:#fff;padding:22px 28px 18px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,.1);flex-shrink:0;}
    .hero-meta{display:flex;align-items:center;gap:16px;}
    .hero-avatar{width:52px;height:52px;background:rgba(255,255,255,.2);border:2px solid rgba(255,255,255,.4);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:24px;color:#fff;}
    .hero-title-area h4{margin:0;font-size:20px;font-weight:700;letter-spacing:-.02em;}
    .hero-title-area .sub{margin-top:4px;font-size:13px;color:rgba(255,255,255,.85);}
    .modal-close-btn{background:rgba(255,255,255,.15);border:none;color:#fff;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .2s;text-decoration:none!important;}
    .modal-close-btn:hover{background:rgba(255,255,255,.3);color:#fff;transform:rotate(90deg);}
    .modal-body-scroll{overflow-y:auto;overflow-x:hidden;flex:1;min-height:0;padding:24px 32px 20px;}
    .modal-body-scroll::-webkit-scrollbar{width:8px;}.modal-body-scroll::-webkit-scrollbar-track{background:#f1f5f9;border-radius:4px;}.modal-body-scroll::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:4px;}
    .pane-section-title{font-size:14px;font-weight:700;color:var(--text-main);margin:0 0 16px;padding-bottom:10px;border-bottom:2px solid var(--primary-light);display:flex;align-items:center;gap:10px;}
    .pane-section-title i{width:30px;height:30px;background:var(--primary-light);color:var(--primary);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px;}
    .form-label{font-weight:600;font-size:13px;color:var(--text-muted);margin-bottom:6px;}
    .form-control,.select2-container .select2-selection--single{border-radius:var(--radius-md)!important;border:1.5px solid var(--border-color)!important;font-size:14px!important;height:42px!important;transition:all .2s;}
    .form-control:focus{border-color:var(--primary)!important;box-shadow:0 0 0 3px rgba(0,135,133,.12)!important;}
    .select2-container--bootstrap4 .select2-selection--single{height:42px!important;display:flex!important;align-items:center!important;}
    .reg-alert{border-radius:var(--radius-md);padding:14px 18px;margin-bottom:18px;display:flex;align-items:flex-start;gap:12px;font-size:14px;font-weight:500;}
    .reg-alert.success{background:#d1fae5;border-left:4px solid var(--success);color:#065f46;}.reg-alert.error{background:#fee2e2;border-left:4px solid var(--danger);color:#991b1b;}.reg-alert.info{background:#dbeafe;border-left:4px solid #3b82f6;color:#1e40af;}
    .reg-alert i{font-size:16px;margin-top:1px;flex-shrink:0;}
    .modal-footer-nav{padding:14px 28px;border-top:1px solid var(--border-color);background:var(--bg-muted);display:flex;justify-content:space-between;align-items:center;flex-shrink:0;}
    .btn-step{display:inline-flex;align-items:center;gap:8px;padding:10px 24px;border-radius:var(--radius-md);font-size:14px;font-weight:600;cursor:pointer;border:none;transition:all .2s;text-decoration:none!important;}
    .btn-step-prev{background:#f1f5f9;color:var(--text-main);}.btn-step-prev:hover{background:#e2e8f0;color:var(--text-main);}
    .btn-step-submit{background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:#fff;box-shadow:0 4px 15px rgba(0,135,133,.3);}.btn-step-submit:hover{box-shadow:0 6px 20px rgba(0,135,133,.4);transform:translateY(-1px);color:#fff;}
    .form-row-2{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
    .form-row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:16px;}
    .form-row-4{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:16px;margin-bottom:16px;}
    .form-row-1{margin-bottom:16px;}
    @media(max-width:768px){.form-row-3,.form-row-4{grid-template-columns:1fr 1fr;}}@media(max-width:600px){.form-row-2,.form-row-3,.form-row-4{grid-template-columns:1fr;}}
    .select2-container{z-index:1060!important;}
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/navbar.php");?>
  <?php include("includes/sidebar.php");?>
  <div class="content-wrapper">
    <section class="content">
      <div class="reg-modal-backdrop">
        <div class="reg-modal-box">
          <div class="modal-hero-header">
            <div class="hero-meta">
              <div class="hero-avatar"><i class="fas fa-boxes"></i></div>
              <div class="hero-title-area">
                <h4>የግብአት መረጃ ምዝገባ</h4>
                <div class="sub">Resource Distribution Information Registration</div>
              </div>
            </div>
            <a href="index.php" class="modal-close-btn" title="Close"><i class="fas fa-times"></i></a>
          </div>

          <form action="L_resourceteam.php" method="POST" style="display:flex;flex-direction:column;flex:1;min-height:0;margin:0;">
            <div class="modal-body-scroll">
              <?php if($successmsg){ ?>
                <div class="reg-alert success"><i class="fas fa-check-circle"></i><div><strong>ምዝገባው ተሳክቷል!</strong><br><?php echo htmlentities($successmsg);?></div></div>
              <?php } ?>
              <?php if($errormsg){ ?>
                <div class="reg-alert error"><i class="fas fa-exclamation-circle"></i><div><strong>ስህተት:</strong> <?php echo htmlentities($errormsg);?></div></div>
              <?php } ?>
              <?php if($fillmessage && !$successmsg && !$errormsg){ ?>
                <div class="reg-alert info"><i class="fas fa-info-circle"></i><div><?php echo htmlentities($fillmessage);?></div></div>
              <?php } ?>

              <div class="pane-section-title"><i class="fas fa-user-tag"></i> 1. የተጠቃሚ እና የአደረጃጀት መረጃ</div>
              <div class="form-row-2">
                <div>
                  <label class="form-label">አደረጃጀት <span class="text-danger">*</span></label>
                  <select name="structure" class="form-control select2bs4" style="width:100%;" id="ca0" onchange="lca()">
                    <option selected value="በግል">በግል</option>
                    <option value="የማህበር">የማህበር</option>
                    <option value="በተቋም">በተቋም</option>
                  </select>
                </div>
                <div id="def0">
                  <label class="form-label">የተመዝገቢዎች ሁኔታ</label>
                  <select name="RegisteredStatus" id="status" class="form-control select2bs4" style="width:100%;" onchange="abWork()">
                    <option value="LS">Registered here</option>
                    <option value="አርሶ አደር">አርሶ አደር</option>
                    <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option>
                  </select>
                </div>
              </div>

              <div class="form-row-2" id="assoc_row">
                <div style="display:none;" id="ca1">
                  <label class="form-label">የማህበር ዝርዝር</label>
                  <select name="assoc" class="form-control select2bs4" style="width:100%;">
                    <option value="">-- ምረጥ / Choose --</option>
                    <?php
                      $quey=mysqli_query($con,"SELECT * FROM l_association WHERE woreda_id='$woreda' ORDER BY id DESC");
                      while($r=mysqli_fetch_array($quey)){
                    ?>
                      <option value="<?php echo htmlentities($r['id']);?>"><?php echo htmlentities($r['code'].': '.$r['association_name']);?></option>
                    <?php } ?>
                  </select>
                </div>
                <div style="display:none;" id="ca1org">
                  <label class="form-label">የተቋም ሥም</label>
                  <input type="hidden" name="diff" value="INS">
                  <select name="assoc1" class="form-control select2bs4" style="width:100%;">
                    <option value="">-- ምረጥ / Choose --</option>
                    <?php
                      $quey=mysqli_query($con,"SELECT * FROM l_institution WHERE woreda_id='$woreda' ORDER BY id DESC");
                      while($r=mysqli_fetch_array($quey)){
                    ?>
                      <option value="<?php echo htmlentities($r['code']);?>"><?php echo htmlentities($r['institution_type'].': '.$r['institution_name']);?></option>
                    <?php } ?>
                  </select>
                </div>
              </div>

              <div id="private_section" class="form-row-1">
                <div>
                  <div id="defl">
                    <label class="form-label">ስም ዝርዝር <span class="text-danger">*</span></label>
                    <select name="familyn3" class="form-control select2bs4" style="width:100%;">
                      <option value="">-- ምረጥ / Choose --</option>
                      <?php
                        $quey=mysqli_query($con,"SELECT * FROM l_userinformation WHERE woreda_id='$woreda' ORDER BY id DESC");
                        while($r=mysqli_fetch_array($quey)){
                      ?>
                        <option value="<?php echo htmlentities($r['reg_code_no']);?>"><?php echo htmlentities($r['fullname']);?></option>
                      <?php } ?>
                    </select>
                  </div>
                  <div id="farmer" style="display:none;">
                    <label class="form-label">አርሶ አደር ስም <span class="text-danger">*</span></label>
                    <select name="familyn2" class="form-control select2bs4" style="width:100%;">
                      <option value="">-- ምረጥ / Choose --</option>
                      <?php
                        $quey=mysqli_query($con,"SELECT * FROM farmersdb WHERE woreda_id='$woreda' AND farmerStatus='live' ORDER BY id DESC");
                        while($r=mysqli_fetch_array($quey)){
                      ?>
                        <option value="<?php echo htmlentities($r['reg_code_no']);?>"><?php echo htmlentities($r['fullname']);?></option>
                      <?php } ?>
                    </select>
                  </div>
                  <div id="family" style="display:none;">
                    <label class="form-label">የአርሶ አደር ቤተሰብ ስም <span class="text-danger">*</span></label>
                    <select name="familyn1" class="form-control select2bs4" style="width:100%;">
                      <option value="">-- ምረጥ / Choose --</option>
                      <?php
                        $qu=mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE woreda_id='$woreda' ORDER BY id DESC");
                        while($r=mysqli_fetch_array($qu)){
                      ?>
                        <option value="<?php echo htmlentities($r['reg_code_no']);?>"><?php echo htmlentities($r['fullname']);?></option>
                      <?php } ?>
                    </select>
                  </div>
                </div>
              </div>

              <div class="pane-section-title mt-3"><i class="fas fa-seedling"></i> 2. የመኖ ግብዓት (በኩ/ል)</div>
              <div class="form-row-4">
                <div><label class="form-label">የዕንቁላል ጣይ</label><input type="number" name="eggdrop_fp" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">የቄብ</label><input type="number" name="qeb_fp" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">የጫጩት</label><input type="number" name="chick_fp" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">የስጋ ዶሮ</label><input type="number" name="meat_fp" class="form-control" value="0" placeholder="0"></div>
              </div>
              <div class="form-row-4">
                <div><label class="form-label">የወተት ላም</label><input type="number" name="milk_fp" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">ለዳልጋ ከብት ማድለብ</label><input type="number" name="cattle_fp" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">ለበግና ፍየል ማድለብ</label><input type="number" name="sheep_fp" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">ለአሳ</label><input type="number" name="fish_fp" class="form-control" value="0" placeholder="0"></div>
              </div>

              <div class="pane-section-title mt-3"><i class="fas fa-tools"></i> 3. የቁሳቁስ እና ቴክኖሎጂ ግብዓት</div>
              <div class="form-row-4">
                <div><label class="form-label">የዶሮ ኬጅ (ባለ 5)</label><input type="number" name="cage_five" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">የዶሮ ኬጅ (ባለ 10)</label><input type="number" name="cage_ten" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">የዶሮ ኬጅ (ባለ 50)</label><input type="number" name="cage_fifty" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">የዶሮ ኬጅ (ባለ 100)</label><input type="number" name="cage_hundred" class="form-control" value="0" placeholder="0"></div>
              </div>
              <div class="form-row-3">
                <div><label class="form-label">ዘመናዊ ቀፎ</label><input type="number" name="modern_hive" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">የሽግግር ቀፎ</label><input type="number" name="transition_hive" class="form-control" value="0" placeholder="0"></div>
                <div><label class="form-label">ኢ.ኤም ቴክኖሎጂ</label><input type="text" name="em_technology" class="form-control" placeholder="ኢ.ኤም"></div>
              </div>
              <div class="form-row-2">
                <div><label class="form-label">አኳካልቸር</label><input type="text" name="aquaculture" class="form-control" placeholder="አኳካልቸር"></div>
                <div><label class="form-label">ሃይድሮ ፖኒክ /መኖ</label><input type="text" name="hydroponic" class="form-control" placeholder="ሃይድሮ ፖኒክ"></div>
              </div>

              <div class="pane-section-title mt-3"><i class="fas fa-truck-loading"></i> 4. የስርጭት ሁኔታ</div>
              <div class="form-row-3">
                <div>
                  <label class="form-label">ግብዓቱ የተገኘበት አግባብ <span class="text-danger">*</span></label>
                  <select name="resource_obtained" class="form-control select2bs4" style="width:100%;" required>
                    <option value="">-- ምረጥ / Choose --</option>
                    <option value="በራስ አቅም">በራስ አቅም</option>
                    <option value="በመንግስት ድጋፍ">በመንግስት ድጋፍ</option>
                    <option value="በባለድርሻ ድጋፍ">በባለድርሻ ድጋፍ</option>
                  </select>
                </div>
                <div><label class="form-label">ግብዓቱ የተገኘበት ቦታ/ድርጅት/ከግል <span class="text-danger">*</span></label><input type="text" name="resource_place" class="form-control" required placeholder="ቦታ / ድርጅት"></div>
                <div><label class="form-label">ግብዓቱ የገባበት / የተሰራጨበት ቀን <span class="text-danger">*</span></label><input type="date" name="resource_distributed_date" class="form-control" required></div>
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
  <?php include("includes/footer.php");?>
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script>
  $(function(){$('.select2bs4').select2({theme:'bootstrap4'});});
  function abWork(){
    var w=document.getElementById("status").value;
    document.getElementById("defl").style.display=(w=="LS")?"block":"none";
    document.getElementById("farmer").style.display=(w=="አርሶ አደር")?"block":"none";
    document.getElementById("family").style.display=(w=="የአርሶ አደር ቤተሰብ")?"block":"none";
  }
  function lca(){
    var v=document.getElementById("ca0").value;
    document.getElementById("ca1").style.display=(v=="የማህበር")?"block":"none";
    document.getElementById("ca1org").style.display=(v=="በተቋም")?"block":"none";
    var p=(v=="በግል");
    document.getElementById("def0").style.display=p?"block":"none";
    document.getElementById("defl").style.display=p?"block":"none";
    document.getElementById("private_section").style.display=p?"block":"none";
  }
</script>
</body>
</html>