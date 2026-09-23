<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg="";
$successmsg = "";
$fillmessage="";
$uid=$_SESSION['id'];
$farmerss = $_GET['farmerUnique'];
$farmerMessage = ""; 
$errorfarmerMessage="";

if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
  }
else {

  //==================================================================
  //=========    Check Farmer unique Id is exist with farmer data  ===
  //==================================================================
 
      if(isset($_POST['nextPage']))
      {

        $required_fields = ['RegisteredStatus','catt1','catt2', 'catt3',  'sh1', 'sh2','sh3', 'gt1','gt2','gt3', 'hen1', 'hen2','hen3','dg1', 'dg2','dg3'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $errormsg = "Some of fields are required!";
                break;
            }
        }
        if (empty($errormsg)) 
        {

                

                $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                $ns=mysqli_fetch_array($st);

                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];
                
                $companyName;
                $abwork;
                $yearb;
                $age;
                $reason;

                $familyname;
                
                // $sheepinfo1 = $con->real_escape_string($_POST['sheepinfo']);
                // $quch1=mysqli_query($con,"select * from lsubsubsector where  sub_name='$sheepinfo1'");
                // $nsm=mysqli_fetch_array($quch1);
                // $sheepinfo=$nsm['id'];
          


                $RegisteredStatus = $con->real_escape_string($_POST['RegisteredStatus']);
                $familyn1 = $con->real_escape_string($_POST['familyn1']);
                $familyn2 = $con->real_escape_string($_POST['familyn2']);
                $familyn3 = $con->real_escape_string($_POST['familyn3']);
                $structure = $con->real_escape_string($_POST['structure']);

               
                $assoc =$con->real_escape_string($_POST['assoc']);
                $assoc1 =$con->real_escape_string($_POST['assoc1']);
                $diff =$con->real_escape_string($_POST['diff']);

              
              // ====
                $catt1 = $con->real_escape_string($_POST['catt1']);
                $catt2 = $con->real_escape_string($_POST['catt2']);
                $catt3 = $con->real_escape_string($_POST['catt3']);

                $sh1 = $con->real_escape_string($_POST['sh1']);
                $sh2 = $con->real_escape_string($_POST['sh2']);
                $sh3 = $con->real_escape_string($_POST['sh3']);

                $gt1 = $con->real_escape_string($_POST['gt1']);
                $gt2 = $con->real_escape_string($_POST['gt2']);
                $gt3 = $con->real_escape_string($_POST['gt3']);

                $hen1 = $con->real_escape_string($_POST['hen1']);
                $hen2 = $con->real_escape_string($_POST['hen2']);
                $hen3 = $con->real_escape_string($_POST['hen3']);

                $dg1 = $con->real_escape_string($_POST['dg1']);
                $dg2 = $con->real_escape_string($_POST['dg2']);
                $dg3 = $con->real_escape_string($_POST['dg3']);


                // === new added data ===

                $scatt1 = $con->real_escape_string($_POST['scatt1']);
                $scatt2 = $con->real_escape_string($_POST['scatt2']);
                $scatt3 = $con->real_escape_string($_POST['scatt3']);

                $gcatt1 = $con->real_escape_string($_POST['gcatt1']);
                $gcatt2 = $con->real_escape_string($_POST['gcatt2']);
                $gcatt3 = $con->real_escape_string($_POST['gcatt3']);

                $bcatt1 = $con->real_escape_string($_POST['bcatt1']);
                $bcatt2 = $con->real_escape_string($_POST['bcatt2']);
                $bcatt3 = $con->real_escape_string($_POST['bcatt3']);

                $dcatt1 = $con->real_escape_string($_POST['dcatt1']);
                $dcatt2 = $con->real_escape_string($_POST['dcatt2']);
                $dcatt3 = $con->real_escape_string($_POST['dcatt3']);

                $datadate = $con->real_escape_string($_POST['ddate']);

                $orgn = $con->real_escape_string($_POST['orgn']);
                $orgname = $con->real_escape_string($_POST['orgname']);
               

                $chk;
                if ($RegisteredStatus=="የአርሶ አደር ቤተሰብ") {
                    $familyname=$familyn1;
                    $st = mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE reg_code_no='$familyname'");
                    $ns=mysqli_fetch_array($st);
                    $companyName = $ns['reg_code_no'];
                    $chk = "በግል";
                  
                }
                if ($RegisteredStatus=="አርሶ አደር") {
                    $familyname=$familyn2;
                    $st = mysqli_query($con,"SELECT * FROM farmersdb WHERE reg_code_no='$familyname'");
                    $ns=mysqli_fetch_array($st);
                    $companyName = $ns['reg_code_no'];
                    $chk = "በግል";
                }
                if ($RegisteredStatus=="LS") {
                    $chk = "በግል";
                    $familyname=$familyn3;
                    $st = mysqli_query($con,"SELECT * FROM l_userinformation WHERE reg_code_no='$familyname'");
                    $ns=mysqli_fetch_array($st);
                    $companyName = $ns['reg_code_no'];
                    
                  }

                  if ($structure=="የማህበር") {
                    $familyname=$assoc;
                    $chk = "የማህበር";
                    if ($diff=="FA") {
                      $RegisteredStatus=$diff;
                    }
                  }

                  if ($structure=="በተቋም") {
                    $familyname=$assoc1;
                    $chk = "በተቋም";
                    if ($diff=="INS") {
                      $RegisteredStatus=$diff;
                    }
                  }

                  


                  //
                 
                  $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                  $ns=mysqli_fetch_array($st);
                  $woredas= $con->real_escape_string($ns['woreda_id']);
                  $wname=$con->real_escape_string($ns['woredaname']);
                //==========================================================
                // ===================  Data Quantity and type   ===========
                //==========================================================
                //  include('resourceteam/chickendata.php');
                //  include('resourceteam/cattledata.php');
                //  include('resourceteam/sheepdata.php');
                //  include('resourceteam/fishdata.php');
                //  include('resourceteam/beendata.php');

                if (empty($familyname)) {
                  $errormsg = "You must be select Person/Association/Institution!";
                }
    
                // Validate numeric fields
                if (empty($structure)) {
                  $errormsg = "You must be select structure!";
                }
                
         
                // Validate numeric fields
                if (!is_numeric($catt1) || !is_numeric($catt3) || !is_numeric($sh1) || !is_numeric($sh3) || !is_numeric($gt1) || !is_numeric($gt3) || !is_numeric($hen1)|| !is_numeric($hen3) || !is_numeric($dg1)|| !is_numeric($dg3)) {
                  $errormsg = "Invalid input data. Number fields must be numbers!";
                }
    
                   // Validate text input (only letters) for dg2
                    if (!preg_match('/^[a-zA-Z\s]+$/', $catt2) || !preg_match('/^[a-zA-Z\s]+$/', $sh2) || !preg_match('/^[a-zA-Z\s]+$/', $gt2) || !preg_match('/^[a-zA-Z\s]+$/', $hen2) || !preg_match('/^[a-zA-Z\s]+$/', $dg2)) {
                      $errormsg = "Invalid input data. Text fields must be only text!";
                  }

               


               

                    // 
                if (TRUE) {
                      // $sql = mysqli_query($con, "SELECT * FROM l_animal_treated WHERE member_id = '$familyname' AND created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)");
                      // $count = mysqli_num_rows($sql);

                      // $codv=mysqli_fetch_array($sql);
                      // $cod = $codv['created_at'];

                      // if($count > 0){
                      //   $errormsg = "You have already registered on " . $cod . ". Please wait for the next registration period.";
                      //   }
                      // else{
                        
                              
                                    // Function to generate a unique Farmer ID 
                                        function generateUniqueUserID($companyName,$memberid) {
                                          return "LS0AT0".$memberid;
                                        }

                                    

                                    $sql="INSERT INTO l_animal_treated (registered_status,member_id, structure,orgn, orgname, catt_quantity,catt_case_type,catt_drug_type,sh_quantity, sh_case_type,sh_drug_type,gt_quantity,gt_case_type,gt_drug_type,hen_quantity,hen_case_type,hen_drug_type,dg_quantity,dg_case_type,dg_drug_type, g_catt_quantity,g_catt_case_type,g_catt_drug_type,camel_quantity,camel_case_type,camel_drug_type,p_quantity,p_case_type,p_drug_type,cat_quantity,cat_case_type,cat_drug_type,datadate,subcity_id,woreda_id,users_id) 
                                      values('$RegisteredStatus','$familyname','$structure','$orgn','$orgname','$catt1','$catt2','$catt3','$sh1','$sh2','$sh3','$gt1','$gt2','$gt3','$hen1','$hen2','$hen3','$dg1','$dg2','$dg3','$scatt1','$scatt2','$scatt3','$gcatt1','$gcatt2','$gcatt3','$bcatt1','$bcatt2','$bcatt3','$dcatt1','$dcatt2','$dcatt3','$datadate','$subcity_id','$woreda_id','$uid')";
                                    
                                    if ($con->query($sql) === TRUE) {
                                          //take user id
                                          $last_inserted_id = $con->insert_id; 

                                          // call a function generate unique id
                                          $uniqueUserID = generateUniqueUserID($companyName,$last_inserted_id); 
                                          $update_sql = "UPDATE l_animal_treated SET code = '$uniqueUserID' WHERE id = $last_inserted_id";
                                          
                                          if ($con->query($update_sql) === TRUE) {

                                              $successmsg="Successfully registered with Code:-" . $uniqueUserID;
                                          } else {
                                              $errormsg= "Error updating! data with Unique ID: " . $con->error;
                                          }
                                  } else {
                                      $errormsg= "Error inserting Data: " . $con->error;
                                  }
                        // }

                    } //end of name checking
          }
          else{
            $errormsg= "All fields are required!";
          }
                
      
      }  // end to submit if
      else{
        $fillmessage="Welcome: Please fill form and submit";
      }

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ህክምናው የተሰጣቸው የእንስሳት ዓይነት</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/daterangepicker/daterangepicker.css">
  <link rel="stylesheet" href="../assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <link rel="stylesheet" href="../assets/plugins/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css">
  <link rel="stylesheet" href="../assets/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/bootstrap4-duallistbox/bootstrap-duallistbox.min.css">
  <link rel="stylesheet" href="../assets/plugins/bs-stepper/css/bs-stepper.min.css">
  <link rel="stylesheet" href="../assets/plugins/dropzone/min/dropzone.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">
  <style>

    .red {
            color: red;
        }
    .hr-container {
    position: relative;
    width: 100%;
    margin: 0 auto;
}

hr {
    border: none;
    height: 2px;
    background: linear-gradient(90deg, #ff6f61, #6a11cb);
    position: relative;
    overflow: hidden;
    animation: slide 3s linear infinite;
}

@keyframes slide {
    from {
        background-position: 0%;
    }
    to {
        background-position: 200%;
    }
}

.info {
    position: absolute;
    top: -25px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 16px;
    font-weight: bold;
    color: #555;
    opacity: 0;
    transition: all 0.5s ease-in-out;
}

.hr-container:hover .info {
    opacity: 1;
    color: #ff6f61;
    transform: translateX(-50%) translateY(-5px);
}

hr:hover {
    height: 4px;
    transition: height 0.3s ease;
}
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
 
  <?php include("includes/header.php");?>
  <!-- Main Sidebar Container -->
 <?php include("includes/sidebar.php");?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1></h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Form</li>
            </ol>
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
       
        <!-- /.row -->
   
        <div class="row">
        <div class="col-md-12">
                <?php if($successmsg)
                        {?>
                         <div class="card card-success">
                          <div class="card-header ">
                            <h3 class="card-title">
                        <b>Well done!</b> <?php echo htmlentities($successmsg);?>
                        </h3>
                          </div>
                        <?php }?>

                        <?php if($errormsg)
                        {?>
                         <div class="card card-danger">
                          <div class="card-header ">
                            <h3 class="card-title">
                        <b></b> </b> <?php echo htmlentities($errormsg);?>
                        </h3>
                          </div>
                        <?php } 

                         if($fillmessage){ ?>
                         <div class="card card-info">
                          <div class="card-header " >
                            <h3 class="card-title">
                            <b></b> </b> <?php echo htmlentities($fillmessage);?>
                            </h3>
                          </div>
                          <?php }?>

                
              
              <div class="card-body">
                <!-- we are adding the accordion ID so Bootstrap's collapse plugin detects it -->
                <div id="accordion">

                <!-- ===============================================-->
                <!-- ========= Searching Form              =========-->
                <!-- ===============================================-->
                <form action="L_manimaltreated.php" method="POST">
                      <div class="card ">
                        <div class="card-header">
                          <h4 class="card-title w-100">
                            <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                            ህክምናው የተሰጣቸው የእንስሳት ዓይነት መረጃ
                            </a>
                          </h4>
                        </div>
                        <div id="collapseOne" class="collapse show" data-parent="#accordion">
                        <div class="card-body">
                        <div class="row">
                            
                           
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="relationship_status">የእርባታው  አደረጃጀት <sup class="red">*</sup></label>
                            <select name="structure" class="form-control select2bs4" style="width: 100%;" id="ca0" onchange="lca()">
                                <option selected value="">------</option>
                                <option  value="በግል">በግል</option>
                                <option value="የማህበር">የማህበር</option> 
                                <option value="በተቋም">በተቋም</option>
                            </select>
                            </div>
                          </div>

                             <div class="col-md-4" style="display:none;"  id="ca1">
                                <div class="form-group" >
                                      <label for="relationship_status">የማህበር ዝርዝር</label>
                                      <select name="assoc" class="form-control select2bs4" style="width: 100%;" >
                                          <option value="">Choose</option>
                                          <!-- <?php
                                          $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                          $nss=mysqli_fetch_array($sts);
                                          $woreda = $nss['woreda_id'];
                                         
                                              $quey=mysqli_query($con,"select * from l_association where woreda_id='$woreda' order by id DESC ");
                                              while($rows=mysqli_fetch_array($quey)){
                                              ?>   -->

                                          <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['code']);?>: <?php echo htmlentities($rows['association_name']);?></option>
                                          <?php } ?>
                                          <!-- <?php
                                          $wtype="ከተማ ግብርና";
                                          $diff="FA";
                                         
                                              $quey=mysqli_query($con,"select * from farmer_association where  woreda_id='$woreda' and work_type='$wtype' order by id DESC ");
                                              while($rows=mysqli_fetch_array($quey)){
                                              ?>   
                                           <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['code']);?>: <?php echo htmlentities($rows['association_name']);?></option>
                                          <?php } ?> -->
                                      </select>
                               </div>
                              </div>


                              <div class="col-md-4" style="display:none;"  id="ca1org">
                                <div class="form-group" >
                                      <label for="relationship_status">የተቋም ሥም</label>
                                      <select name="assoc1" class="form-control select2bs4" style="width: 100%;" >
                                          <option value="">Choose</option>
                                           <?php
                                          $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                          $nss=mysqli_fetch_array($sts);
                                          $woreda = $nss['woreda_id']; 
                                          $diff="INS";
                                              $quey=mysqli_query($con,"select * from l_institution where woreda_id='$woreda' order by id DESC ");
                                              while($rows=mysqli_fetch_array($quey)){
                                              ?> 

                                          <option value="<?php echo htmlentities($rows['code']);?>"><?php echo htmlentities($rows['institution_type']);?>: <?php echo htmlentities($rows['institution_name']);?></option>
                                          <?php } ?>
                                          
                                      </select>
                                      
                               </div>
                              </div>
                         </div>


                         <div class="hr-container">
                            <hr>
                            <span class="info">Frist select from above dropdown!</span>
                        </div>
                          <div class="row">
                           

                              <div class="col-md-4">
                                <div class="form-group" id="def0">
                                <label for="relationship_status">የተመዝገቢዎች ሁኔታ</label>
                                <select name="RegisteredStatus" id="status" class="form-control select2bs4" style="width: 100%;" onchange="abWork()">
                                <option value="LS">Registered here</option>
                                <option value="አርሶ አደር">አርሶ አደር</option>
                                <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option>
                                </select>
                                </div>
                             </div>
                             <div class="col-md-4">
                                <div class="form-group" id="defl">
                                <label for="relationship_status">ስም ዝርዝር</label>
                                <select name="familyn3" class="form-control select2bs4" style="width: 100%;" >
                                <option value="">Choose</option>
                                <?php
                                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                $nss=mysqli_fetch_array($sts);
                                $woreda = $nss['woreda_id'];
                                    $quey=mysqli_query($con,"select * from l_userinformation where  woreda_id='$woreda' order by id DESC ");
                                    while($rows=mysqli_fetch_array($quey)){
                                    ?>   
                                <option value="<?php echo htmlentities($rows['reg_code_no']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                <?php } ?>

                                </select>
                                </select>
                               </div>
                            

                             
                             

                                <div class="form-group"  id="farmer" style="display:none;">
                                <label for="relationship_status">አርሶ አደር ስም</label>
                                <select name="familyn2" class="form-control select2bs4" style="width: 100%;" id="farmer2" >
                                <option value="">Choose---</option>
                                <?php
                                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                $nss=mysqli_fetch_array($sts);
                                $woreda = $nss['woreda_id'];
                                $able="able to work";
                                $farmerStatus="live";
                                    $quey=mysqli_query($con,"select * from farmersdb where  woreda_id='$woreda' and farmerStatus='$farmerStatus' order by id DESC ");
                                    while($rows=mysqli_fetch_array($quey)){
                                    ?>   
                                <option value="<?php echo htmlentities($rows['reg_code_no']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                <?php } ?>

                                </select>
                              </div>

                              <div class="form-group" style="display:none;" id="family">
                                <label for="relationship_status">የአርሶ አደር ቤተሰብ ስም</label>
                                <select name="familyn1" class="form-control select2bs4" style="width: 100%;"   >
                                <option value="">Choose---</option>
                                <?php
                                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                $nss=mysqli_fetch_array($sts);
                                $woreda = $nss['woreda_id'];
                                    $qu=mysqli_query($con,"select * from farmerfamilydb where  woreda_id='$woreda'  order by id DESC ");
                                    while($rws=mysqli_fetch_array($qu)){
                                    ?>   
                                <option value="<?php echo htmlentities($rws['reg_code_no']);?>"><?php echo htmlentities($rws['fullname']);?></option>
                                <?php } ?>

                                </select>
                              </div>
                             </div>
                            
                            
                             <div class="col-md-2">
                             
                            </div>
                             
                          </div>


                          <!-- ================= -->
                           <!--      አደረጃጀት      -->
                           <!-- ================= -->
                           <br />
                           <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">አገልግሎት ሰጪ ተቋም</h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">

                          <div class="col-md-2">
                               
                         </div>
                           
                          <div class="col-md-4">
                                <div class="form-group">
                                    <label for="orgn">ተቋም ዓይነት</label>
                                    <select name="orgn" class="form-control select2bs4" style="width: 100%;"   >
                                        <option value="">Choose---</option>
                                        <option value="የመንግስት">የመንግስት</option>
                                        <option value="የግል">የግል</option>
                                    </select>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>ተቋም ስም</label>
                                    <div class="input-group">
                                        <input type="text" name="orgname" id="orgname" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                              <div class="col-md-2">
                               
                              </div>
                          </div>

                           <!-- ================= -->
                           <!--      End      -->
                           <!-- ================= -->
                          
                           <!-- ================= -->
                           <!--      አደረጃጀት      -->
                           <!-- ================= -->
                           <br />
                           <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">የዳልጋ ከብት </h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">
                           
                          <div class="col-md-4">
                                <div class="form-group">
                                    <label>ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="catt1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የኬዙ ዓይነት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="catt2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የተሰጠው የመድኃኒት ዓይነት ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="catt3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                              

                          </div>

                           <!-- ================= -->
                           <!--      End      -->
                           <!-- ================= -->
                          
                           <br />
                           <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">የጋማ ከብት </h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">
                           
                          <div class="col-md-4">
                                <div class="form-group">
                                    <label>ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="scatt1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የኬዙ ዓይነት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="scatt2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የተሰጠው የመድኃኒት ዓይነት ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="scatt3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                              

                          </div>

                           <!-- ================= -->
                           <!--      End      -->
                           <!-- ================= -->
                           <br />

                         
                           <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">ግመል </h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">
                           
                          <div class="col-md-4">
                                <div class="form-group">
                                    <label>ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="gcatt1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የኬዙ ዓይነት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="gcatt2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የተሰጠው የመድኃኒት ዓይነት ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="gcatt3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                              

                          </div>

                           <!-- ================= -->
                           <!--      End      -->
                           <!-- ================= -->
                           <br />



                           <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">በግ </h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">
                             
                          <div class="col-md-4">
                                <div class="form-group">
                                    <label>ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="sh1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የኬዙ ዓይነት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="sh2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የተሰጠው የመድኃኒት ዓይነት ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="sh3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                          
                              
                          </div>




                          <br />
                           <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">ፍየል</h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">
                          <div class="col-md-4">
                                <div class="form-group">
                                    <label>ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="gt1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የኬዙ ዓይነት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="gt2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የተሰጠው የመድኃኒት ዓይነት ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="gt3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                          
                          </div>
                          <br />

                           <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">አሳማ </h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">
                           
                          <div class="col-md-4">
                                <div class="form-group">
                                    <label>ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="bcatt1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የኬዙ ዓይነት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="bcatt2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የተሰጠው የመድኃኒት ዓይነት ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="bcatt3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                              

                          </div>

                           <!-- ================= -->
                           <!--      End      -->
                           <!-- ================= -->
                           <br />

                          <!-- row -->
                          <br />
                           <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">ዶሮ</h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">
                          <div class="col-md-4">
                                <div class="form-group">
                                    <label>ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="hen1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የኬዙ ዓይነት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="hen2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የተሰጠው የመድኃኒት ዓይነት ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="hen3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                          
                          </div>

                          <!-- row -->
                          <br />
                           <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">ውሻ</h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">
                             <div class="col-md-4">
                                <div class="form-group">
                                    <label>ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="dg1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የኬዙ ዓይነት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="dg2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የተሰጠው የመድኃኒት ዓይነት ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="dg3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                            </div>

                             <div class="row"> 
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>  
                              <div class="col-md-4" >
                                  
                                <h3 style="text-align: center; font-weight: bold; ">ድመት </h3>
                              </div>  
                              <div class="col-md-4" >
                                  
                                  <hr />
                              </div>    
                           </div> 
                           <br />  
                          <div class="row">
                           
                          <div class="col-md-4">
                                <div class="form-group">
                                    <label>ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="dcatt1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የኬዙ ዓይነት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="dcatt2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>የተሰጠው የመድኃኒት ዓይነት ብዛት <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="dcatt3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                              

                          </div>

                           <!-- ================= -->
                           <!--      End      -->
                           <!-- ================= -->
                           <br />


                         


                        
                            <div class="row">
                              <div class="col-md-4" >
                                  <div class="form-group" >
                                      <label>ቀን <sup class="red">*</sup></label>
                                      <div class="input-group">
                                          <input type="date" name="ddate" id="date" class="form-control">
                                      </div>
                                  </div>
                                </div>
                            </div>
                            <br />
                           <!-- ================= -->
                           <!--      እርባታው የሚካሄደው      -->
                           <!-- ================= -->
                           

                           


                          <div class="row">
                             <input type="submit" name="nextPage" class="btn btn-primary" value="Submit" >
                          </div>
                        </div>
                        </div>
                        </div>
                      </div>
                    </form>

                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->
          </div>
        </div>

      </div>
    </section>
  </div>
  <?php //include("includes/footer.php");?>
  <aside class="control-sidebar control-sidebar-dark">
  </aside>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../assets/plugins/bootstrap4-duallistbox/jquery.bootstrap-duallistbox.min.js"></script>
<script src="../assets/plugins/moment/moment.min.js"></script>
<script src="../assets/plugins/inputmask/jquery.inputmask.min.js"></script>
<script src="../assets/plugins/daterangepicker/daterangepicker.js"></script>
<script src="../assets/plugins/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js"></script>
<script src="../assets/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<script src="../assets/plugins/bootstrap-switch/js/bootstrap-switch.min.js"></script>
<script src="../assets/plugins/bs-stepper/js/bs-stepper.min.js"></script>
<script src="../assets/plugins/dropzone/min/dropzone.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script src="../dist/js/demo.js"></script>

<script>
  function milksinfo(){
    //var chicken1 = document.getElementById("milk").value;
    var subname =document.getElementById('milks').value;
    var cat1 = document.getElementById("cat1");
    var cat2 = document.getElementById("cat2");
    var cat3 = document.getElementById("cat3");

    var ct1 = document.getElementById("ct1");
    var ct2 = document.getElementById("ct2");
    var ct3 = document.getElementById("ct3");
    var ct4 = document.getElementById("ct4");
    var ct5 = document.getElementById("ct5");
    var ct6 = document.getElementById("ct6");
    var ct7 = document.getElementById("ct7");
    var ct8 = document.getElementById("ct8");

    
    
    // Perform actions based on the selected value
  switch (subname) {
    case "ወተት":
      cat1.style.display = 'none';
      cat2.style.display = 'none';
      cat3.style.display = 'none';
      ct1.style.display = 'block';
      ct2.style.display = 'block';
      ct3.style.display = 'block';
      ct4.style.display = 'block';
      ct5.style.display = 'block';
      ct6.style.display = 'block';
      ct7.style.display = 'block';
      ct8.style.display = 'block';
      break;
    case "ዳልጋ":
      cat1.style.display = 'block';
      cat2.style.display = 'block';
      cat3.style.display = 'block';
      ct1.style.display = 'none';
      ct2.style.display = 'none';
      ct3.style.display = 'none';
      ct4.style.display = 'none';
      ct5.style.display = 'none';
      ct6.style.display = 'none';
      ct7.style.display = 'none';
      ct8.style.display = 'none';
      break;

    default:
      cat1.style.display = 'none';
      cat2.style.display = 'none';
      cat3.style.display = 'none';
      ct1.style.display = 'block';
      ct2.style.display = 'block';
      ct3.style.display = 'block';
      ct4.style.display = 'block';
      ct5.style.display = 'block';
      ct6.style.display = 'block';
      ct7.style.display = 'block';
      ct8.style.display = 'block';
      break;
    
  }

}
</script>




<script>
  function abWork(){
    var works = document.getElementById("status").value;
    var defl = document.getElementById("defl");
    var farmer = document.getElementById("farmer");
    var family = document.getElementById("family");
    var farmer2 = document.getElementById("farmer2");
    
    // Perform actions based on the selected value
  switch (works) {
    case "አርሶ አደር":
      defl.style.display = 'none';
      farmer.style.display = 'block';
      family.style.display = 'none';
      farmer2.style.display = 'block';
      break;
    case "የአርሶ አደር ቤተሰብ":
      defl.style.display = 'none';
      farmer.style.display = 'none';
      family.style.display = 'block';
      farmer2.style.display = 'none';
      break;
    default:
      defl.style.display = 'block';
      farmer.style.display = 'none';
      family.style.display = 'none';
      farmer2.style.display = 'none';
      break;
    
  }

}
</script>
<script>
  function lca(){
    var ca0 = document.getElementById("ca0").value;
    var ca1 = document.getElementById("ca1");
    var ca1org = document.getElementById("ca1org");

    var defl = document.getElementById("def0");
    var defl = document.getElementById("defl");
    var farmer = document.getElementById("farmer");
    var family = document.getElementById("family");
    var farmer2 = document.getElementById("farmer2");
    
    // Perform actions based on the selected value
  switch (ca0) {
    case "የማህበር":
      ca1.style.display = 'block';
      ca1org.style.display = 'none';
      def0.style.display = 'none';
      defl.style.display = 'none';
      break;
    case "በግል":
      ca1.style.display = 'none';
      ca1org.style.display = 'none';
      def0.style.display = 'block';
      defl.style.display = 'block';
      break;
    case "በተቋም":
        ca1.style.display = 'none';
        def0.style.display = 'none';
        defl.style.display = 'none';
        ca1org.style.display = 'block';
        break;
    default:
      ca1.style.display = 'block';
      ca1org.style.display = 'none';
      break;
    
  }

}




// =============
function lcal(){
    var cal0 = document.getElementById("cal0").value;
    var cal1 = document.getElementById("cal1");
    var cal2 = document.getElementById("cal2");
    var cal3 = document.getElementById("cal3");
    var kr = document.getElementById("kr");
    
    // Perform actions based on the selected value
  switch (cal0) {
    case "በኬጅ":
      cal1.style.display = 'block';
      cal2.style.display = 'block';
      cal3.style.display = 'block';
      kr.disabled=true;
      break;
    case "በወለል":
      cal1.style.display = 'none';
      cal2.style.display = 'none';
      cal3.style.display = 'none';
      kr.disabled=false;
      break;
    default:
    cal1.style.display = 'none';
    cal2.style.display = 'none';
    cal3.style.display = 'none';
    kr.disabled=false;
      break;
    
  }

}
</script>
<script>
  $(function () {
    //Initialize Select2 Elements
    $('.select2').select2()

    //Initialize Select2 Elements
    $('.select2bs4').select2({
      theme: 'bootstrap4'
    })

    //Datemask dd/mm/yyyy
    $('#datemask').inputmask('dd/mm/yyyy', { 'placeholder': 'dd/mm/yyyy' })
    //Datemask2 mm/dd/yyyy
    $('#datemask2').inputmask('mm/dd/yyyy', { 'placeholder': 'mm/dd/yyyy' })
    //Money Euro
    $('[data-mask]').inputmask()

  

   
   
    //Bootstrap Duallistbox
    $('.duallistbox').bootstrapDualListbox()
    $("input[data-bootstrap-switch]").each(function(){
      $(this).bootstrapSwitch('state', $(this).prop('checked'));
    })

  })


  document.addEventListener('DOMContentLoaded', function () {
    window.stepper = new Stepper(document.querySelector('.bs-stepper'))
  })


var orgID = document.getElementById('organization').value;  //id

fectch





</script>
</body>
</html>
<?php } ?>