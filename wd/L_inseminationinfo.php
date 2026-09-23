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

   
   
      // Validation
      $required_fields = ['RegisteredStatus',  'cw1', 'cw2', 'cw3',
                          'cw4','cw5','cw6','cw7','cw8','cw9',
                          'cw10','cw11','cw12','cw13'];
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
                
                $sheepinfo1 = $con->real_escape_string($_POST['sheepinfo']);
               
                
                $quch1=mysqli_query($con,"select * from lsubsubsector where  sub_name='$sheepinfo1'");
                $ns=mysqli_fetch_array($quch1);
                $sheepinfo=$ns['id'];
          


                $RegisteredStatus = $con->real_escape_string($_POST['RegisteredStatus']);
                $familyn1 = $con->real_escape_string($_POST['familyn1']);
                $familyn2 = $con->real_escape_string($_POST['familyn2']);
                $familyn3 = $con->real_escape_string($_POST['familyn3']);
                $structure = $con->real_escape_string($_POST['structure']);

               
                $assoc =$con->real_escape_string($_POST['assoc']);
                $assoc1 =$con->real_escape_string($_POST['assoc1']);
                $diff =$con->real_escape_string($_POST['diff']);

              //=====
              $qeb_quantity;
              $qeb_type;
              $eggdrop_quantity;
              $eggdrop_type;
              $meatch_quantity;
              $meatch_type;

              $milk_quantity;
              $milk_type;
              $cattle_fattening;

              $sheep_fattening;
              $goat_fattening;

              $chick_fish;
              $bee_colony;

              // ====
                $cw1 = $con->real_escape_string($_POST['cw1']);
                $cw2 = $con->real_escape_string($_POST['cw2']);
                $cw3 = $con->real_escape_string($_POST['cw3']);
                $cw4 = $con->real_escape_string($_POST['cw4']);
                $cw5 = $con->real_escape_string($_POST['cw5']);
                $cw6 = $con->real_escape_string($_POST['cw6']);
                $cw7 = $con->real_escape_string($_POST['cw7']);
                $cw8 = $con->real_escape_string($_POST['cw8']);
                $cw9 = $con->real_escape_string($_POST['cw9']);
                $cw10 = $con->real_escape_string($_POST['cw10']);
                $cw11 = $con->real_escape_string($_POST['cw11']);
                $cw12 = $con->real_escape_string($_POST['cw12']);
                $cw13 = $con->real_escape_string($_POST['cw13']);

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
                 
                 

               


               

                  //// Validate numeric fields
                  if (empty($familyname)) {
                    $errormsg = "You must be select Person/Association/Institution!";
                  }

                  

                  // Validate numeric fields
              
                  if (!is_numeric($cw6) || !is_numeric($cw8) || !is_numeric($cw10) || !is_numeric($cw12)) {
                    $errormsg = "Number fields must be number!";
                  }

                  

                  // Proceed only if there are no validation errors
                if (empty($errormsg)) {
                        $sql = mysqli_query($con, "SELECT * FROM l_insemination WHERE member_id = '$familyname'");
                      $count = mysqli_num_rows($sql);
                      if($count > 0){
                        $errormsg = "Data Already registered: You will register depending on provided resource time";
                        }
                      else{
                        
                              
                                    // Function to generate a unique Farmer ID 
                                        function generateUniqueUserID($companyName,$memberid) {
                                          return "LS0INSEM0".$memberid;
                                        }

                                 
                                    $sql="INSERT INTO l_insemination (registered_status,member_id,cow_name,cow_breed,last_caving_date,last_caving_sex, ins_1rd_date,ins_1rd_bull,ins_2rd_date,ins_2rd_bull,ins_3rd_date,ins_3rd_bull,semen_type,aic_no,ai_technician,subcity_id,woreda_id,users_id) 
                                      values('$RegisteredStatus','$familyname','$cw1','$cw2','$cw3','$cw4','$cw5','$cw6','$cw7','$cw8','$cw9','$cw10','$cw11','$cw12','$cw13','$subcity_id','$woreda_id','$uid')";
                                    
                                    if ($con->query($sql) === TRUE) {
                                          //take user id
                                          $last_inserted_id = $con->insert_id; 

                                          // call a function generate unique id
                                          $uniqueUserID = generateUniqueUserID($companyName,$last_inserted_id); 
                                          $update_sql = "UPDATE l_insemination SET code = '$uniqueUserID' WHERE id = $last_inserted_id";
                                          
                                          if ($con->query($update_sql) === TRUE) {

                                              $successmsg="Successfully registered insemination Code:-" . $uniqueUserID;
                                          } else {
                                              $errormsg= "Error updating! data with Unique ID: " . $con->error;
                                          }
                                  } else {
                                      $errormsg= "Error inserting Data: " . $con->error;
                                  }
                        }

                    } //end of name checking
              }
              else{
                $errormsg= "Some of fields are required!";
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
  <title>የማዳቀል አገልግሎት መረጃ</title>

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
            <h1>የማዳቀል አገልግሎት መረጃ</h1>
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
                <form action="L_inseminationinfo.php" method="POST">
                      <div class="card ">
                        <div class="card-header">
                          <h4 class="card-title w-100">
                            <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                            የማዳቀል አገልግሎት መረጃ
                            </a>
                          </h4>
                        </div>
                        <div id="collapseOne" class="collapse show" data-parent="#accordion">
                        <div class="card-body">
                        <div class="row">
                            
                          
                             <div class="col-md-4" style="display:none;" >
                                <div class="form-group" >
                                <label for="relationship_status">አደረጃጀት <sup class="red">*</sup></label>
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


                        
                        
                          <div class="row">
                              <div class="col-md-4" id="def0">
                                <div class="form-group" >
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
                          <div class="hr-container">
                            <hr>
                            <span class="info">Frist select from above dropdown!</span>
                        </div>
                        
                           <!-- ================= -->
                           <!--      አደረጃጀት      -->
                           <!-- ================= -->
                          <div class="row">
                           
                              <div class="col-md-4">
                                <div class="form-group">
                                    <label>Cows name<sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="cw1" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>Cows breed <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="cw2" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>Last caving date <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="date" name="cw3" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                          </div>

                           <!-- ================= -->
                           <!--      End      -->
                           <!-- ================= -->
                          <div class="row">
                             <div class="col-md-4">
                                <div class="form-group">
                                    <label>Last caving sex <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="cw4" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>Insemination 1st date <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="date" name="cw5" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>Insemination 1st bull No <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="cw6" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                              
                          </div>




                          <div class="row">
                             <div class="col-md-4">
                                <div class="form-group">
                                    <label>Insemination 2nd date <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="date" name="cw7" class="form-control"  data-mask id="kr">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>Insemination 2nd bull No <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="cw8" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>Insemination 3rd date <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="date" name="cw9" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                              

                              
                          </div>


                          <!-- row -->
                          <div class="row">
                          <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>Insemination 3rd bull No <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="cw10" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>

                               <div class="col-md-4" >
                                <div class="form-group" >
                                <label for="relationship_status">Semen type<sup class="red">*</sup></label>
                                <select name="cw11" class="form-control select2bs4" style="width: 100%;">
                                    <option selected value="">-------</option>
                                    <option value="conventional">conventional</option>
                                    <option value="sexed">sexed</option>
                                </select>
                                </div>
                            </div>


                               <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>A.I.C.No <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="cw12" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>
                             
                          </div>

                          <!-- row -->
                          <div class="row">
                          <div class="col-md-4" >
                                <div class="form-group" >
                                    <label>Name of AI Technician  <sup class="red">*</sup></label>
                                    <div class="input-group">
                                        <input type="text" name="cw13" id="totalbreeding" class="form-control"  data-mask>
                                    </div>
                                </div>
                               </div>


                            
                               
                              
                          </div>

                        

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
  function lca(){
    var ca0 = document.getElementById("ca0").value;

    var ca1 = document.getElementById("ca1");
    var ca1org = document.getElementById("ca1org");

    var def0 = document.getElementById("def0");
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
      ca1.style.display = 'none';
      ca1org.style.display = 'none';
      def0.style.display = 'block';
      defl.style.display = 'block';
      break;
    
  }

}

// function lca(){
//     var ca0 = document.getElementById("ca0").value;
//     var ca1 = document.getElementById("ca1");

//     var def0 = document.getElementById("def0");
//     var defl = document.getElementById("defl");
//     var farmer = document.getElementById("farmer");
//     var family = document.getElementById("family");
//     var farmer2 = document.getElementById("farmer2");
    
//     // Perform actions based on the selected value
//   switch (ca0) {
//     case "የማህበር":
//       ca1.style.display = 'block';

//       def0.style.display = 'none';
//       defl.style.display = 'none';
//       break;
//     case "በግል":
//       ca1.style.display = 'none';
//       def0.style.display = 'block';
//       defl.style.display = 'block';
//       break;
//     case " ":
//       ca1.style.display = 'none';
//       def0.style.display = 'block';
//       defl.style.display = 'block';
//       break;
//     default:
//       ca1.style.display = 'none';
//       break;
    
//   }

// }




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