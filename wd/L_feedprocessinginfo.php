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
    $feedprocessinginfo1=$con->real_escape_string($_POST['feedprocessinginfo']??'');
    $quch1=mysqli_query($con,"SELECT * FROM lsubsubsector WHERE sub_name='$feedprocessinginfo1'");
    $ns2=mysqli_fetch_array($quch1); $feedprocessinginfo=$ns2['id']??0;
    $RegisteredStatus=$con->real_escape_string($_POST['RegisteredStatus']??'');
    $familyn1=$con->real_escape_string($_POST['familyn1']??'');
    $familyn2=$con->real_escape_string($_POST['familyn2']??'');
    $familyn3=$con->real_escape_string($_POST['familyn3']??'');
    $structure=$con->real_escape_string($_POST['structure']??'');
    $breeding=$con->real_escape_string($_POST['breeding']??'');
    $site_area=$con->real_escape_string($_POST['site_area']??'');
    $feedtype=$con->real_escape_string($_POST['feedtype']??'');
    $production=$con->real_escape_string($_POST['production']??'');
    $production2=$con->real_escape_string($_POST['production2']??'');
    $purpose_breeding=$con->real_escape_string($_POST['purpose_breeding']??'');
    $assoc=$con->real_escape_string($_POST['assoc']??'');
    $assoc1=$con->real_escape_string($_POST['assoc1']??'');
    $diff=$con->real_escape_string($_POST['diff']??'');
    $familyname="";
    if($RegisteredStatus=="የአርሶ አደር ቤተሰብ"){$familyname=$familyn1;}
    elseif($RegisteredStatus=="አርሶ አደር"){$familyname=$familyn2;}
    elseif($RegisteredStatus=="LS"){$familyname=$familyn3;}
    if($structure=="የማህበር"){$familyname=$assoc; if($diff=="FA")$RegisteredStatus=$diff;}
    if($structure=="በተቋም"){$familyname=$assoc1; if($diff=="INS")$RegisteredStatus=$diff;}
    $sql=mysqli_query($con,"SELECT * FROM l_feedprocessing WHERE member_id='$familyname' AND types='$feedprocessinginfo'");
    if(mysqli_num_rows($sql)>0){$errormsg="Data Already registered";}
    else{
        function generateFeedID($m){return "LS0FP".$m;}
        $sql="INSERT INTO l_feedprocessing(registered_status,member_id,types,structure,breeding,site_area,feedtype,production,production2,purpose_breeding,subcity_id,woreda_id,users_id) VALUES('$RegisteredStatus','$familyname','$feedprocessinginfo','$structure','$breeding','$site_area','$feedtype','$production','$production2','$purpose_breeding','$subcity_id','$woreda_id','$uid')";
        if($con->query($sql)===TRUE){
            $lid=$con->insert_id; $uniqueUserID=generateFeedID($lid);
            $con->query("UPDATE l_feedprocessing SET code='$uniqueUserID' WHERE id=$lid");
            $successmsg="Successfully registered Code: ".$uniqueUserID;
        }else{$errormsg="Error inserting Data: ".$con->error;}
    }
}else{$fillmessage="Welcome: Please fill form and submit";}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | የመኖ ማቀነባበር መረጃ</title>
  <meta name="description" content="Register feed processing information in the AAFUAMIS system.">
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
    .form-row-1{margin-bottom:16px;}
    @media(max-width:768px){.form-row-3{grid-template-columns:1fr 1fr;}}@media(max-width:600px){.form-row-2,.form-row-3{grid-template-columns:1fr;}}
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
              <div class="hero-avatar"><i class="fas fa-industry"></i></div>
              <div class="hero-title-area">
                <h4>የመኖ ማቀነባበር መረጃ ምዝገባ</h4>
                <div class="sub">Feed Processing Information Registration</div>
              </div>
            </div>
            <a href="index.php" class="modal-close-btn" title="Close"><i class="fas fa-times"></i></a>
          </div>

          <form action="L_feedprocessinginfo.php" method="POST" style="display:flex;flex-direction:column;flex:1;min-height:0;margin:0;">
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

              <div class="pane-section-title"><i class="fas fa-layer-group"></i> 1. አጠቃላይ መረጃ እና አደረጃጀት</div>
              <div class="form-row-2">
                <div>
                  <label class="form-label">የመኖ ማቀነባበር መረጃ <span class="text-danger">*</span></label>
                  <select name="feedprocessinginfo" class="form-control select2bs4" style="width:100%;" required>
                    <option value="">-- ምረጥ / Choose --</option>
                    <?php
                      $searchText1=$con->real_escape_string('food');
                      $searchText2=$con->real_escape_string('መኖ ማቀነባበር');
                      $ch1=mysqli_fetch_array(mysqli_query($con,"SELECT * FROM sub_sector WHERE sector_name LIKE '%$searchText1%' OR sector_name LIKE '%$searchText2%'"));
                      $chid=$ch1['id']??0;
                      $quch=mysqli_query($con,"SELECT * FROM lsubsubsector WHERE subsector_id='$chid'");
                      while($rows=mysqli_fetch_array($quch)){
                    ?>
                      <option value="<?php echo htmlentities($rows['sub_name']);?>"><?php echo htmlentities($rows['sub_name']);?></option>
                    <?php } ?>
                  </select>
                </div>
                <div>
                  <label class="form-label">አደረጃጀት <span class="text-danger">*</span></label>
                  <select name="structure" class="form-control select2bs4" style="width:100%;" id="ca0" onchange="lca()">
                    <option selected value="በግል">በግል</option>
                    <option value="የማህበር">የማህበር</option>
                    <option value="በተቋም">በተቋም</option>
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

              <div id="private_section" class="form-row-2">
                <div id="def0">
                  <label class="form-label">የተመዝገቢዎች ሁኔታ</label>
                  <select name="RegisteredStatus" id="status" class="form-control select2bs4" style="width:100%;" onchange="abWork()">
                    <option value="LS">Registered here</option>
                    <option value="አርሶ አደር">አርሶ አደር</option>
                    <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option>
                  </select>
                </div>
                <div>
                  <div id="defl">
                    <label class="form-label">ስም ዝርዝር</label>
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
                    <label class="form-label">አርሶ አደር ስም</label>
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
                    <label class="form-label">የአርሶ አደር ቤተሰብ ስም</label>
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

              <div class="pane-section-title mt-3"><i class="fas fa-warehouse"></i> 2. የስራ ቦታና የመኖ ምርት ዝርዝር</div>
              <div class="form-row-3">
                <div>
                  <label class="form-label">ስራው የሚከናወነው</label>
                  <select name="breeding" class="form-control select2bs4" style="width:100%;">
                    <option value="በራስ ይዞታ/ስፋት">በራስ ይዞታ/ስፋት</option>
                    <option value="በመንግስት ሼድ/ብዛት">በመንግስት ሼድ/ብዛት</option>
                    <option value="በኪራይ የቦታ ስፋት በካ.ሜ">በኪራይ የቦታ ስፋት በካ.ሜ</option>
                  </select>
                </div>
                <div><label class="form-label">የቦታው ስፋት በካሬ</label><input type="number" name="site_area" class="form-control" placeholder="0"></div>
                <div>
                  <label class="form-label">የሚመረት የመኖ አይነት <span class="text-danger">*</span></label>
                  <select name="feedtype" class="form-control select2bs4" style="width:100%;" required>
                    <option value="">-- ምረጥ / Choose --</option>
                    <option value="የዶሮ">የዶሮ</option>
                    <option value="የወተት ላም">የወተት ላም</option>
                    <option value="የማድለብ">የማድለብ</option>
                    <option value="የአሳ">የአሳ</option>
                    <option value="የአሳማ">የአሳማ</option>
                  </select>
                </div>
              </div>
              <div class="form-row-3">
                <div><label class="form-label">የተመረተ መኖ መጠን በቀን (ኪ/ል)</label><input type="number" name="production" class="form-control" placeholder="0"></div>
                <div><label class="form-label">በአሁኑ ጊዜ በቀን የሚመረት (ኩ/ል)</label><input type="number" name="production2" class="form-control" placeholder="0"></div>
                <div>
                  <label class="form-label">እርባታው የሚከናወንበት ዓላማ</label>
                  <select name="purpose_breeding" class="form-control select2bs4" style="width:100%;">
                    <option value="ለቤተሰብ ፍጆታ">ለቤተሰብ ፍጆታ</option>
                    <option value="ለሥራ እድል">ለሥራ እድል</option>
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
    document.getElementById("private_section").style.display=p?"grid":"none";
  }
</script>
</body>
</html>