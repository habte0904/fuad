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
  if($farmerss)
      {

            $farmID = mysqli_query($con,"SELECT * FROM farmersdb WHERE reg_code_no = '$farmerss' and users_id='$uid'");
            $Uniquecount = mysqli_num_rows($farmID);
              if($Uniquecount > 0){
              $farmerMessage = "This Farmer is exist! Continue your work with UnqiueID: ". $farmerss;
              }else {
                $errorfarmerMessage = "This Farmer is Not registered! with UnqiueID:". $farmerss;
              }
    }


  //=====================================================================
  //=========    Register farmer family when submit button is clicked ===
  //=====================================================================

      if(isset($_POST['submit']))
      {

        $companyName = "$farmerss";

                $sql = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$companyName'");
                $nf=mysqli_fetch_array($sql);
                $farmerid = $nf['id'];
                $familyid =$_POST['familyname'];

                $st = mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE id='$familyid'");
                $ns=mysqli_fetch_array($st);
                $gender =$ns['gender'];
                $relationship_status =$ns['relationship'];
                
                $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                $ns=mysqli_fetch_array($st);
                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];
                $approval= 0;

                $specialtreatment =$_POST['specialtreatment'];
                $housetype =$_POST['housetype'];
                $housenumber =$_POST['housenumber'];
                $floornumber =$_POST['floornumber'];
                $buildingname =$_POST['buildingname'];
                $sitename =$_POST['sitename'];

                if (isset($familyid) && !empty($familyid) && isset($relationship_status) && !empty($relationship_status)) {
                      $sql = mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmerss'");
                      $count = mysqli_num_rows($sql);
                      if($count < 0){
                        $errormsg = "Farmer data is not exist";
                        }
                      else{
                        
                                // Function to generate a unique Farmer ID 
                                        function generateUniqueUserID($companyName, $woredaID, $userID) {
                                          return $companyName . "" ."0" . $userID;
                                        }

                                    $sql="INSERT INTO yetewawalu (FARMER_CODE,woreda_id,SUBCITY_ID,FULL_NAME,GENDER,RELATIONSHIP_TYPE, SPECIAL_TREATMENT,HOUSE_TYPE,HOUSE_NUMBER,FLOOR_NUMBER,BUILDING_NAME,SITE_NAME,users_id) 
                                      values('$farmerss','$woreda_id','$subcity_id','$familyid','$gender','$relationship_status','$specialtreatment','$housetype','$housenumber','$floornumber','$buildingname','$sitename','$uid')";
                                    
                                    if ($con->query($sql) === TRUE) {
                                          //take user id
                                          $last_inserted_id = $con->insert_id; 
                                          //woreda name
                                          $wid = mysqli_query($con,"SELECT * FROM yetewawalu WHERE id = '$last_inserted_id'");
                                          $w=mysqli_fetch_array($wid);
                                          $woredaID = $w['woreda_id'];

                                          $wname = mysqli_query($con,"SELECT * FROM woreda WHERE id = '$woredaID'");
                                          $ws=mysqli_fetch_array($wname);
                                          $woredaName= $ws['woredaname'];

                                          // call a function generate unique id
                                          $uniqueUserID = generateUniqueUserID($companyName,$woredaName, $last_inserted_id); 
                                          $update_sql = "UPDATE yetewawalu SET SEQUENCE_NUMBER = '$uniqueUserID' WHERE id = $last_inserted_id";
                                          
                                          if ($con->query($update_sql) === TRUE) {

                                              $successmsg="Successfully Registered. Unique ID: " . $uniqueUserID;
                                          } else {
                                              $errormsg= "Error updating! data with Unique ID: " . $con->error;
                                          }
                                  } else {
                                      $errormsg= "Error inserting Data: " . $con->error;
                                  }
                        }

                    } //end of name checking
                    else{
                      $errormsg= "Please inserting valid Data:";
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
  <title>FUA | Yetawawalu  </title>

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
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
 
  
  <!-- Navbar -->
 <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="index.php" class="nav-link">Mega Menu</a>
      </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">

      <!-- Navbar Search -->
      <li class="nav-item">
       <div class="form-inline">
           <div class="input-group" data-widget="sidebar-search">
              <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
              <div class="input-group-append">
                <button class="btn btn-sidebar">
                  <i class="fas fa-search fa-fw"></i>
                </button>
              </div>
            </div>
          </div>
      </li>

      <!-- Notifications Dropdown Menu -->
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#">
          <i class="far fa-bell"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
          <span class="dropdown-item dropdown-header">15 Notifications</span>
          <div class="dropdown-divider"></div>
          <a href="#" class="dropdown-item">
            <i class="fas fa-envelope mr-2"></i> 4 new messages
            <span class="float-right text-muted text-sm">3 mins</span>
          </a>
          <div class="dropdown-divider"></div>
          <a href="#" class="dropdown-item">
            <i class="fas fa-users mr-2"></i> 8 friend requests
            <span class="float-right text-muted text-sm">12 hours</span>
          </a>
          <div class="dropdown-divider"></div>
          <a href="#" class="dropdown-item">
            <i class="fas fa-file mr-2"></i> 3 new reports
            <span class="float-right text-muted text-sm">2 days</span>
          </a>
          <div class="dropdown-divider"></div>
          <a href="#" class="dropdown-item dropdown-footer">See All Notifications</a>
        </div>
      </li>
      <!-- Language Dropdown Menu -->
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#">
          <i class="flag-icon flag-icon-us"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right p-0">
        <a href="regyetawawalu.php" class="dropdown-item active">
            <i class="flag-icon flag-icon-us mr-2"></i> English
          </a>
          <a href="amhregyetawawalu.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> Amharic
          </a>
         
         
        </div>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <ion-icon name="help-buoy-outline"></ion-icon>
        <a href="help.php" class="nav-link">Help</a>
      </li>
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#">
          <?php
          $query=mysqli_query($con,"select * from users where id = '$uid'");
          while($row=mysqli_fetch_array($query))
          {
            ?> 
          <div class="user-panel">
          <div class="image">
            <?php 
                $imgfile =$row['images'];
                if(!$imgfile){
               ?>
              <img src="includes/userimages/user.png" class="img-circle " alt="User Image">
              <?php } else { ?>
                <img src="includes/userimages/<?php echo htmlentities($imgfile);?>" class="img-circle " alt="User Image">
              <?php } ?>
            </div>
          </div>
          <?php } ?>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
         
          <a href="profile.php" class="dropdown-item">
            <i class="fas fa-users mr-2"></i>   profile
          </a>
         
          <div class="dropdown-divider"></div>
          <a class="nav-link" data-widget="fullscreen" href="#" role="button">
          <i class="fas fa-expand-arrows-alt mr-2"></i>   FullScreen
          </a>
         
          <div class="dropdown-divider"></div>
          <a href="logout.php" class="dropdown-item">
          <i class="fas fa-sign-out-alt mr-2" style="color:red"></i>   Logout
          </a>
        </div>
      </li>
     
    </ul>
  </nav>
  <!-- Main Sidebar Container -->
 <?php include("includes/sidebar.php");?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1>የተዋዋሉ መረጃ</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">የተዋዋሉ መረጃ</li>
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
                <form action="regyetawawalu.php">
                      <div class="card ">
                        <div class="card-header">
                          <h4 class="card-title w-100">
                            <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                            FARMER CODE
                            </a>
                          </h4>
                        </div>
                        <div id="collapseOne" class="collapse show" data-parent="#accordion">
                        <div class="card-body">
                          <div class="row">
                              <div class="col-md-6">
                                  <div class="form-group">
                                              <div class="input-group input-group-lg" style="width:100%;">
                                                  <input type="search" name="farmerUnique" class="form-control form-control-sm" placeholder="">
                                                  <div class="input-group-append">
                                                      <button type="submit" class="btn btn-lg btn-primary">
                                                          <i class="fa fa-search"></i>
                                                      </button>
                                                  </div>
                                              </div>
                                              <?php if($farmerMessage)
                                              {?>
                                              <p id="farmer" style="color:green;"><?php echo htmlentities($farmerMessage);?></p>
                                              <?php }?>
                                              <?php if($errorfarmerMessage)
                                              {?>
                                              <p id="farmer" style="color:red;"><?php echo htmlentities($errorfarmerMessage);?></p>
                                              <?php }?>
                                          </div>
                          
                              </div>


                              <div class="col-md-6">
                                <div class="form-group" >
                                </div>
                              </div>
                          </div>
                          </div>
                        </div>
                        </div>
                      </div>
                    </form>


                 <form action="regyetawawalu.php?farmerUnique=<?php echo htmlentities($farmerss);?>" method="POST">
                   <!-- ===============================================-->
                  <!-- ========= Register Farmer family      =========-->
                  <!-- ===============================================-->
                  <?php $query=mysqli_query($con,"SELECT * from farmersdb where reg_code_no = '$farmerss' and users_id='$uid'");
                      while($row=mysqli_fetch_array($query))
                      {
                      ?> 
                  <div class="card" style="display:block" id="card0">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                          Page 1
                        </a>
                      </h4>
                    </div>
                    <div id="collapseOne" class="collapse show" data-parent="#accordion">
                    <div class="card-body">
                      <div class="row" style="border-color:yellow; background-image: linear-gradient(to right, blue,green,orange,yellow,green,blue);">
                          <div class="col-md-3">
                          </div>
                          <div class="col-md-6" >
                            <div class="form-group">
                            <label for="firstname">FullName of Household</label>
                            <input type="text" sytle="text-transform: uppercase; " name="firstname" class="form-control" id="firstname" value="<?php echo htmlentities($row['fullname']);?>"  disabled>
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-3">
                          </div>
                      </div>
                      <div class="row"><hr></div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="relationship_status">Family Name</label>
                              <select name="familyname" class="form-control select2bs4" style="width: 100%;">
                              <?php
                                $fid = $row['id'];
                                $quey=mysqli_query($con,"select * from farmerfamilydb where farmers_id='$fid' ");
                                  while($rows=mysqli_fetch_array($quey)){
                                ?>   
                              <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                              <?php } ?>
                              </select>
                            </div>
                          </div>
                      </div>
                      
                      <div class="row">
                       <div class="col-md-4">
                            <div class="form-group">
                              <label>SPECIAL TREATMENT</label>
                              <input type="text" name="specialtreatment" class="form-control" id="residential_address" placeholder="">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="birthDate">HOUSE TYPE</label>
                            <input type="text" name="housetype" class="form-control" id="housetype" placeholder="">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">HOUSE NUMBER</label>
                            <input type="text" name="housenumber" class="form-control" id="housenumber" placeholder="">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">FLOOR NUMBER</label>
                            <input type="text" name="floornumber" class="form-control" id="floornumber" placeholder="">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">BUILDING NAME</label>
                            <input type="text" name="buildingname" class="form-control" id="buildingname" placeholder="">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">SITE NAME</label>
                            <input type="text" name="sitename" class="form-control" id="sitename" placeholder="">
                            </div>
                          </div>
                      </div>
                     
                      <div class="row"></div>
                      <div class="row"></div>
                      <div class="row">
                      <input type="submit" name="submit" class="btn btn-primary" value="Submit">
                      </div> 
                      
                     
                    </div>
                    </div>
                  </div>


                  <div class="card" style="display:none;" id="card1">
                    <div class="card-header ">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseTwo">
                         Page 2
                        </a>
                      </h4>
                    </div>
                    <div id="collapseTwo" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>Ability to Work</label>
                              <select name="workAbility" id="workAbility" class="form-control select2bs4" style="width: 100%;" onchange="abWork()">
                                <option selected="selected">Select</option>
                                <option value="able to work">Able to work</option>
                                <option value="unable to work">Unable to work</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                           <div class="form-group" style="display:none;" id="reasonUnable">
                              <label>Reason of unable to work</label>
                              <select name="unable_reason" id="unable_reason" class="form-control select2bs4" style="width: 100%;" onchange=" disab()">
                                <option selected="selected" value="">None</option>
                                <option value="Age">Age</option>
                                <option value="Health">Health</option>
                                <option value="Disability">Disability</option>
                              </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>Disability</label>
                              <select name="disability" id="disability" class="form-control select2bs4" style="width: 100%;" onchange="disabilitys()">
                                <option selected="selected" >Select</option>
                                <option  value="Yes">Yes</option>
                                <option value="No">No</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="disabilityType">
                            <label for="typeAmountDamage">Disability type and amount of damage</label>
                            <input type="text" name="typeAmountDamage" class="form-control" id="typeAmountDamage" placeholder="">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                          <div class="form-group">
                              <label>Have Work</label>
                              <select name="have_work" id="have_work" class="form-control select2bs4" style="width: 100%;" onchange="haveWork()">
                                <option selected="selected" >Select</option>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                          <div class="form-group" style="display:none;" id="workType">
                            <label for="work_type">Work Type</label>
                            <input type="text" name="work_type" class="form-control" id="work_type" placeholder="">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label for="work_field">Work field wants to engage</label>
                              <input type="text" name="work_field" class="form-control" id="work_field" placeholder="">
                              
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="c_jobStatus">Current Job Status</label>
                            <input type="text" name="c_jobStatus" class="form-control" id="c_jobStatus" placeholder="">
                            </div>
                          </div>
                      </div>

                      <div class="row"></div>
                      <div class="row">
                         <input type="submit" name="submitfamily" class="btn btn-primary" value="Submit">
                      </div>
                      </div>
                    </div>
                  </div>



                 
                 

                    <?php } ?>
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
  <?php include("includes/footer.php");?>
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
 //=================================
//== Fullname controller ==
//=================================

function fullname(){
      //var data = document.getElementById("next1").value;
      var c0 = document.getElementById("card0");
      var c1 = document.getElementById("card1");
        c1.style.display = 'block';
  }
 
  //=================================
  //== Previous Subcity controller ==
  //=================================
  function psubcity(){
      var psubcityValue = document.getElementById("p_subcity").value;
      var previousIC1 = document.getElementById("inputController1");
      var previousIC2 = document.getElementById("inputController2");
      var previousIC3 = document.getElementById("inputController3");
      var previousIC4 = document.getElementById("inputController4");

      if(psubcityValue.length > 3){
        previousIC1.style.display = 'block';
        previousIC2.style.display = 'block';
        previousIC3.style.display = 'block';
        previousIC4.style.display = 'block';
        document.getElementById("demo").innerHTML = "You did correctly";
        document.getElementById("demo").style.color ='green';

      }
      else {
        previousIC1.style.display = 'none';
        previousIC2.style.display = 'none';
        previousIC3.style.display = 'none';
        previousIC4.style.display = 'none';
        document.getElementById("demo").innerHTML = "Please enter subcity. it must greater than 3 charater";
        document.getElementById("demo").style.color ='red';
      } 
      
      
  }

  //=================================
  //== Current Subcity controller ==
  //=================================
  function csubcity(){
      var psubcityValue = document.getElementById("c_subcity").value;
      var previousIC1 = document.getElementById("inputc1");
      var previousIC2 = document.getElementById("inputc2");
      var previousIC3 = document.getElementById("inputc3");
      var previousIC4 = document.getElementById("inputc4");

      if(psubcityValue.length > 3){
        previousIC1.style.display = 'block';
        previousIC2.style.display = 'block';
        previousIC3.style.display = 'block';
        previousIC4.style.display = 'block';
        document.getElementById("c").innerHTML = "correctly you did now!";
        document.getElementById("c").style.color = "green";

      }
      else {
        previousIC1.style.display = 'none';
        previousIC2.style.display = 'none';
        previousIC3.style.display = 'none';
        previousIC4.style.display = 'none';
        document.getElementById("c").innerHTML = "Please enter subcity name greater than 3 charater";
        document.getElementById("c").style.color = "red";
      } 
      
      
  }
  

  //=================================
  //== Control different input ======
  //=================================
function abWork(){
    var works = document.getElementById("workAbility").value;
    var reasonUnable = document.getElementById("reasonUnable");
    
    // Perform actions based on the selected value
  switch (works) {
    case "unable to work":
      reasonUnable.style.display = 'block';
      break;

    default:
      reasonUnable.style.display = 'none';
    
  }

}

function disabilitys(){
    var disable = document.getElementById("disability").value;
    var disabilityTypes = document.getElementById("disabilityType");
    
    // Perform actions based on the selected value
    switch (disable) {
      case "Yes":
        disabilityTypes.style.display = 'block';
        break;
      default:
        disabilityTypes.style.display = 'none';


    }

}

function disab(){
    var disable = document.getElementById("unable_reason").value;
    var disabilityTypes = document.getElementById("disabilityType");
    
    // Perform actions based on the selected value
    switch (disable) {
      case "Disability":
        disabilityTypes.style.display = 'block';
        break;
      default:
        disabilityTypes.style.display = 'none';


    }

}
function haveWork(){
    var disable = document.getElementById("have_work").value;
    var workTypes = document.getElementById("workType");
    
    // Perform actions based on the selected value
    switch (disable) {
      case "Yes":
        workTypes.style.display = 'block';
        break;
      default:
      workTypes.style.display = 'none';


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


</script>
</body>
</html>
<?php } ?>