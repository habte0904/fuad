<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$errormsg="";
$successmsg = "";
$fillmessage="";
$uid=$_SESSION['id'];
$printID="";

if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
  }
else {
          function validateFullName($fullName) {
            // Trim whitespace from the input
            $fullName = trim($fullName);

            // Define a regular expression for a valid full name
            $fullNameRegex = "/^[a-zA-Z]+([ '-][a-zA-Z]+)* [a-zA-Z]+([ '-][a-zA-Z]+)*$/";

            // Check if the full name matches the regex pattern
            return preg_match($fullNameRegex, $fullName);
        }

        function validateBirthDate($birthDate) {
          $currentYear = date("Y");
          $birthYear = date("Y", strtotime($birthDate));
          return $birthYear <= $currentYear;
      }
      if(isset($_POST['submitf']))
      {
                $companyName = "F";

                $fullname =$_POST['firstname'];
                $gender =$_POST['gender'];
                $birthDate =$_POST['birthDate'];
                $nation =$_POST['nation'];
                $educationlevel =$_POST['educationlevel'];

                $p_subcity =$_POST['p_subcity'];
                $p_woreda =$_POST['p_woreda'];
                $p_seferi =$_POST['p_seferi'];
                $p_special_place =$_POST['p_special_place'];
                $p_phone =$_POST['p_phone'];

                $c_subcity =$_POST['c_subcity'];
                $c_woreda =$_POST['c_woreda'];
                $c_seferi =$_POST['c_seferi'];
                $c_special_place =$_POST['c_special_place'];
                $c_phone =$_POST['c_phone'];

                $workAbility =$_POST['workAbility'];
                $unable_reason =$_POST['unable_reason'];
                $disability =$_POST['disability'];
                $typeAmountDamage =$_POST['typeAmountDamage'];
                $income = $_POST['income'];
                $have_work =$_POST['have_work'];
                $work_type =$_POST['work_type'];
                $work_field =$_POST['work_field'];
                $c_jobStatus =$_POST['c_jobStatus'];
                $regYear = $_POST['reg_year'];
                $farmerStatus = "live";

                $name = $_FILES['image']['name'];
                $type = $_FILES['image']['type'];
                $tmp_name = $_FILES['image']['tmp_name'];
                $upload_dir = "../dist/img/farmer_photos/";
                $upload_file = $upload_dir . basename($name);
            
                       
                       // Upload files and store in database
                      
               
               
                
                $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                $ns=mysqli_fetch_array($st);

                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];
                $approval= 0;


                // validation data
                if (validateFullName($fullname) && validateBirthDate($birthDate)){

                              if (validateFullName($fullname) && isset($fullname) && !empty($fullname) && isset($birthDate) && !empty($birthDate)) {
                                    $sql = mysqli_query($con, "SELECT * FROM farmersdb WHERE fullname = '$fullname'");
                                    $count = mysqli_num_rows($sql);
                                    if($count > 0){
                                      $errormsg = "This Data is already Registred!";
                                      }
                                    else{
                                      
                                              // Function to generate a unique Farmer ID 
                                                      function generateUniqueUserID($companyName, $subcity, $woredaID, $userID) {
                                                        return $companyName. "".$subcity."W0" . $woredaID . "" . $userID;
                                                      }
                                                      function generateUniqueUserID1($filenames, $fileID) {
                                                        return $fileID."".$filenames;
                                                      }
                                                  $sql="INSERT INTO farmersdb (fullname,birth_date,gender,nation,education_level,p_subcity,p_woreda,p_seferi,p_special_place,p_phone_no,c_subcity,c_woreda,c_seferi,c_special_place,c_phone_no,able_to_work,unable_reason ,disability,type_of_damage,have_work,work_type,work_field_wants_engage,job_current_status ,woreda_id ,subcity_id ,users_id,approval,farmerStatus, reg_year, income) 
                                                    values('$fullname','$birthDate','$gender','$nation','$educationlevel','$p_subcity','$p_woreda','$p_seferi','$p_special_place','$p_phone','$subcity_id','$woreda_id','$c_seferi','$c_special_place','$c_phone','$workAbility','$unable_reason','$disability','$typeAmountDamage','$have_work','$work_type','$work_field','$c_jobStatus','$woreda_id','$subcity_id','$uid','$approval','$farmerStatus','$regYear', '$income')";
                                                  
                                                  if ($con->query($sql) === TRUE) {
                                                        //take user id
                                                        $last_inserted_id = $con->insert_id; 
                                                        $printID = $last_inserted_id;
                                                        //woreda name
                                                        $wid = mysqli_query($con,"SELECT * FROM farmersdb WHERE id = '$last_inserted_id'");
                                                        $w=mysqli_fetch_array($wid);
                                                        $woredaID = $w['woreda_id'];
                                                        $subcityID = $w['subcity_id'];

                                                        $Sname = mysqli_query($con,"SELECT SUBSTRING(subcityname, 1, 1) AS charName FROM subcity WHERE id = '$subcityID'");
                                                        $ss=mysqli_fetch_array($Sname);
                                                        $subc= $ss['charName'];

                                                        $wname = mysqli_query($con,"SELECT * FROM woreda WHERE id = '$woredaID'");
                                                        $ws=mysqli_fetch_array($wname);
                                                        $woredaName= $ws['woredaname'];

                                                        // call a function generate unique id
                                                        $uniqueUserID = generateUniqueUserID($companyName ,$subc ,$woredaName, $last_inserted_id); 
                                                        $upload_file = generateUniqueUserID1($name,$last_inserted_id); 
                                                          
                                                        $update_sql = "UPDATE farmersdb SET reg_code_no = '$uniqueUserID', photo='$name' WHERE id = $last_inserted_id";
                                                        
                                                        if ($con->query($update_sql) === TRUE || move_uploaded_file($tmp_name, $upload_file)) {
                                                            $successmsg="Farmer Data Registered successfully. Unique Farmer ID: " . $uniqueUserID;
                                                        } else {
                                                            $errormsg= "Error updating! farmer data with Unique framer ID: " . $con->error;
                                                        }
                                                } else {
                                                    $errormsg= "Error inserting new Farmer Data: " . $con->error;
                                                }
                                      }

                                  } //end of name checking
                                  else{
                                    $errormsg= "Please inserting Farmer Data:";
                                  }

                  } //end of name checking
                  else{
                    
                    if (!validateFullName($fullname)){
                      $errormsg= "Invalid full name. Please enter a valid first and last name.";
                    }
                    elseif (!validateBirthDate($birthDate)){
                      $errormsg= "Invalid birth date. Please enter a date not exceeding this year.";
                    }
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
  <title>AAFUAMIS | የአርሶአደር መመዝገብያ </title>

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
        <a href="index.php" class="nav-link">ዋና ምርጫ</a>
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
          <i class="flag-icon flag-icon-et"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right p-0">
        <a href="amhregFarmer.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="regFarmer.php" class="dropdown-item active">
            <i class="flag-icon flag-icon-us mr-2"></i> English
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
 <?php include("includes/amhsidebar.php");?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1>የአርሶአደር መመዝገብያ </h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">የአርሶአደር መመዝገብያ ቅጽ</li>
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
                        <b>በትክክል ተመዝግቧል!</b> <?php echo htmlentities($successmsg);?>
                        </h3>
                        <div class="col-4">
                        <a href="print-farmerID.php?cid=<?php echo htmlentities($printID);?>" rel="noopener" target="_blank" class="btn btn-primary"><i class="fas fa-print"></i> Print farmer ID</a>
                      </div>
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
                          <div class="card-header ">
                            <h3 class="card-title">
                            <b></b> </b> <?php echo htmlentities($fillmessage);?>
                            </h3>
                          </div>
                          <?php }?>

                
              
              <div class="card-body">
                <!-- we are adding the accordion ID so Bootstrap's collapse plugin detects it -->
                <div id="accordion">

                 <form action="regFarmer.php" method="POST">
                  <div class="card ">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                         የመጀመሪያ ቅጽ (Basic data)
                        </a>
                      </h4>
                    </div>
                    <div id="collapseOne" class="collapse show" data-parent="#accordion">
                    <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">የአባወራው ሙሉ ስም</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" placeholder="" onchange="fullname()" oninput="countSpaces()">
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputC1">
                              <label>ጾታ</label>
                              <select name="gender" class="form-control select2bs4" style="width: 100%;" required>
                                <option selected="selected" value="male">ወንድ</option>
                                <option value="female">ሴት</option>
                              </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputC2">
                            <label for="birthDate">የትዉልድ ቀን</label>
                            <input type="Date" name="birthDate" class="form-control" id="birthDate" required>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputC3" >
                            <label for="nation">ዜግነት</label>
                            <input type="text" name="nation" class="form-control" id="nation" placeholder="" required>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputC4">
                            <label for="educationlevel">የትምህርት ደረጃ</label>
                            <select class="select2" name="educationlevel" id="educationlevel" style="width: 100%;" required>
                                <option>ምረጥ</option>
                                <option value="Preschool/Kindergarten">ቅድመ አንደኛ</option>
                                <option value="Primary Education">የመጀመሪያ ደረጃ </option>
                                <option value="Secondary Education">የሁለተኛ ደረጃ</option>
                                <option value="Higher Education">ከፍተኛ ትምህርት</option>
                                <option value="Vocational Education">የሙያ ትምህርት</option>
                                <option value="Technical Education">Technical Education </option>
                                <option value="Online Education">የኦንላይን ትምህርት</option>
                                <option value="Adult Education">Adult Education </option>
                                <option value="Special Education">Special Education </option>
                                <option value="Bachelors Degree">የመጀመሪያ ድግሪ</option>
                                <option value="Masters Degree">የሁለተኛ ድግሪ </option>
                                <option value="Doctoral Degree (Ph.D.)">የዶክሬት ድግሪ (Ph.D.) </option>
                                <option value="Uneducated">ያልተማረ</option> 
                                <option value="others">ሌላ</option>  

                            </select>
                            </div>
                          </div>
                          
                          
                      </div>
                      <!-- <div class="row">
                        <button type="button" class="btn btn-primary" id="next1" onclick="next()">Next </button>
                      </div> -->
                      
                     
                    </div>
                    </div>
                  </div>


                  <div class="card" style="display:none;" id="card1">
                    <div class="card-header ">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseTwo">
                         ሁለተኛ ገጽ (የቀድሞ አድራሻ)
                        </a>
                      </h4>
                    </div>
                    <div id="collapseTwo" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="p_subicy">የቀድሞ ክ/ከተማ</label>
                            <input type="text" name="p_subcity" class="form-control" value="" id="p_subcity"  onchange="psubcity()">
                            <p id="demo"></p>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputController1">
                            <label for="p_woreda">የቀድሞ ወረዳ</label>
                            <input type="text" name="p_woreda" class="form-control" id="p_woreda" placeholder="">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputController2">
                            <label for="p_seferi">የቀድሞ ሰፈር</label>
                            <input type="text" name="p_seferi" class="form-control" id="p_seferi" placeholder="">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputController3">
                            <label for="p_special_place">የቀድሞ ልዩ ቦታ</label>
                            <input type="text" name="p_special_place" class="form-control" id="p_special_place" placeholder="">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                           <div class="form-group" style="display:none;" id="inputController4">
                              <label>የቀድሞ ስልክ ቁጥር</label>
                              <div class="input-group">
                                <div class="input-group-prepend">
                                  <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                </div>
                                <input type="text" name="p_phone" class="form-control" data-inputmask='"mask": "999-999-9999"' data-mask>
                              </div>
                              <!-- /.input group -->
                            </div>
                          </div>
                      </div>
                      </div>
                    </div>
                  </div>

                  <div class="card " style="display:none;" id="card2">
                    <div class="card-header ">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseThree">
                          ሶስተኛ ገጽ(የአሁን አድራሻ)
                        </a>
                      </h4>
                    </div>
                    <div id="collapseThree" class="collapse" data-parent="#accordion">
                      <?php  
                          $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                          $ns=mysqli_fetch_array($st);

                          $woreda_id = $ns['woreda_id'];
                          $subcity_id = $ns['workplace'];

                          $wna = mysqli_query($con,"SELECT * FROM subcity WHERE id = '$subcity_id'");
                          $s=mysqli_fetch_array($wna);
                          $subcityname= $s['subcityname'];
                       
                          $wna = mysqli_query($con,"SELECT * FROM woreda WHERE id = '$woreda_id'");
                          $s=mysqli_fetch_array($wna);
                          $woredaname= $s['woredaname'];
                        

                      ?>
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="c_subicy">የአሁን ክ/ከተማ</label>
                            <input type="text" name="c_subcity" class="form-control" id="c_subcity"  value="<?php echo $subcityname;?>" disabled>
                            <p id="c" style="color:red"></p>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="c_woreda">የአሁን ወረዳ</label>
                            <input type="text" name="c_woreda" class="form-control" id="c_woreda" value="<?php echo $woredaname;?>" disabled>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="c_seferi">የአሁን ሰፈር</label>
                            <input type="text" name="c_seferi" class="form-control" id="c_seferi" required>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="c_special_place">የአሁን ልዩ ቦታ</label>
                            <input type="text" name="c_special_place" class="form-control" id="c_special_place" required>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                           <div class="form-group" >
                              <label>የአሁን ስልክ ቁጥር</label>
                              <div class="input-group">
                                <div class="input-group-prepend">
                                  <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                </div>
                                <input type="text" name="c_phone" class="form-control" data-inputmask='"mask": "999-999-9999"' data-mask required>
                              </div>
                              <!-- /.input group -->
                            </div>
                          </div>
                      </div>
                      </div>
                    </div>
                  </div>



                  <div class="card " style="display:none;" id="card3">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseFour">
                          የመጨረሻ ገጽ 
                        </a>
                      </h4>
                    </div>
                    <div id="collapseFour" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>የመስራት ሁኔታ</label>
                              <select name="workAbility" id="workAbility" class="form-control select2bs4" style="width: 100%;" onchange="abWork()" required>
                                <option selected="selected">ምረጥ</option>
                                <option value="able to work">መስራት የሚችል</option>
                                <option value="unable to work">መስራት የማይችል</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                           <div class="form-group" style="display:none;" id="reasonUnable">
                              <label>መስራት የማይችልበት ምክኒያት</label>
                              <select name="unable_reason" id="unable_reason" class="form-control select2bs4" style="width: 100%;" onchange=" disab()">
                                <option selected="selected" value="">የለም</option>
                                <option value="Age">እድሜ</option>
                                <option value="Health">ጤና</option>
                                <option value="Disability">የአከልጉዳት</option>
                              </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>የአከልጉዳት</label>
                              <select name="disability" id="disability" class="form-control select2bs4" style="width: 100%;" onchange="disabilitys()" required>
                                <option selected="selected" >ምረጥ</option>
                                <option  value="Yes">አዎ</option>
                                <option value="No">አይ</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="disabilityType">
                            <label for="typeAmountDamage">የጉዳቱ አይነትና መጠን</label>
                            <input type="text" name="typeAmountDamage" class="form-control" id="typeAmountDamage" placeholder="">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                          <div class="form-group">
                              <label>ስራ ያለዉ</label>
                              <select name="have_work" id="have_work" class="form-control select2bs4" style="width: 100%;" onchange="haveWork()" required>
                                <option selected="selected" >ምረጥ</option>
                                <option value="Yes">አዎ</option>
                                <option value="No">አይ</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                           <div class="form-group" style="display:none;" id="income">
                              <label>ገቢ</label>
                              <select name="income" id="income" class="form-control select2bs4" style="width: 100%;">
                               
                                <option value="ምንም ገቢ የለላቸዉ ">ምንም ገቢ የለላቸዉ </option>
                                <option value="ገቢ ያላቸዉ">ገቢ ያላቸዉ</option>
                               
                              </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                         <div class="col-md-6">
                            <div class="form-group" >
                            <label for="relationship_status">የስራ ዘርፍ</label>
                            <select name="work_type" class="form-control select2bs4" style="width: 100%;" required>
                            <option value="">ምረጥ--- </option>
                            <option value="ከተማ ግብርና">ከተማ ግብርና </option>
                            <option value="ንግድ">ንግድ</option>
                            <option value="ማንፋክቸሪንግ">ማንፋክቸሪንግ</option>
                            <option value="ኮንስትራክሽን">ኮንስትራክሽን</option>
                            <option value="በአገልግሎት">በአገልግሎት</option>
                            <option value="ማእድን ማውጣት">ማእድን ማውጣት</option>
                            </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                              <label for="work_field">መሰማራት የሚፈልጉበት ስራ መስክ</label>
                              <input type="text" name="work_field" class="form-control" id="work_field" required>
                              
                            </div>
                          </div>

                      </div>

                      <div class="row">
                      <div class="col-md-6">
                            <div class="form-group">
                            <label for="c_jobStatus">አሁን ያለዉ ስራ ሁኔታ</label>
                            <input type="text" name="c_jobStatus" class="form-control" id="c_jobStatus" placeholder="">
                            </div>
                          </div>
                      <div class="col-md-6">
                            <div class="form-group">
                            <label for="reg_year">የተመዘገበበት ዓ/ም</label>
                            <input type="text" name="reg_year" class="form-control" id="reg_year" required>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                      <div class="col-md-6">
                            <div class="form-group">
                            <label for="reg_year">ፎቶ</label>
                            <input type="file" name="image" class="form-control">
                            </div>
                          </div>
                      </div>
                      </div>
                      <div class="row">
                         <input type="submit" name="submitf" class="btn btn-primary" value="Submit">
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

function countSpaces() {
  const fullNameInput = document.getElementById('firstname');
  var data = document.getElementById("firstname").value;
  var fIC1 = document.getElementById("inputC1");
  var fIC2 = document.getElementById("inputC2");
  var fIC3 = document.getElementById("inputC3");
  var fIC4 = document.getElementById("inputC4");

  var c1 = document.getElementById("card1");
  var c2 = document.getElementById("card2");
  var c3 = document.getElementById("card3");


  const fullName = fullNameInput.value;
  const spaceCount = (fullName.match(/ /g) || []).length;

  if(spaceCount==0){
    document.getElementById("firstname").style.borderColor='red';
    document.getElementById("f").style.color = "red";
    document.getElementById("f").innerHTML = "Enter FirstName!";
    fIC1.style.display = 'none';
    fIC2.style.display = 'none';
    fIC3.style.display = 'none';
    fIC4.style.display = 'none';
    c1.style.display = 'none';
    c2.style.display = 'none';
    c3.style.display = 'none';
  }
  else if(spaceCount==1){
    document.getElementById("firstname").style.borderColor='red';
    document.getElementById("f").style.color = "red";
    document.getElementById("f").innerHTML = "Enter MiddleName";
    fIC1.style.display = 'none';
    fIC2.style.display = 'none';
    fIC3.style.display = 'none';
    fIC4.style.display = 'none';
    c1.style.display = 'none';
    c2.style.display = 'none';
    c3.style.display = 'none';
  }
  else if(spaceCount==2){
    document.getElementById("firstname").style.borderColor='red';
    document.getElementById("f").style.color = "red";
    document.getElementById("f").innerHTML = "Enter LastName";
    fIC1.style.display = 'none';
    fIC2.style.display = 'none';
    fIC3.style.display = 'none';
    fIC4.style.display = 'none';
    c1.style.display = 'none';
    c2.style.display = 'none';
    c3.style.display = 'none';
  }
  else if(spaceCount >2){
    document.getElementById("firstname").style.borderColor='green';
    document.getElementById("f").style.color = "green";
    document.getElementById("f").innerHTML = "Wow. You did now!";

    fIC1.style.display = 'block';
    fIC2.style.display = 'block';
    fIC3.style.display = 'block';
    fIC4.style.display = 'block';
    c1.style.display = 'block';
    c2.style.display = 'block';
    c3.style.display = 'block';
  }
else {
      fIC1.style.display = 'none';
      fIC2.style.display = 'none';
      fIC3.style.display = 'none';
      fIC4.style.display = 'none';
      c1.style.display = 'none';
      c2.style.display = 'none';
      c3.style.display = 'none';
      document.getElementById("f").innerHTML = "Please enter Your fullname. ";
      document.getElementById("f").style.color = "red";
      document.getElementById("firstname").style.borderColor='red';
    } 


  console.log('Number of spaces:', spaceCount);
}
 //=================================
//== Fullname controller ==
//=================================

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
    var income = document.getElementById("income");
    
    // Perform actions based on the selected value
  switch (works) {
    case "unable to work":
      reasonUnable.style.display = 'block';
      income.style.display = 'block';
      break;

    default:
      reasonUnable.style.display = 'none';
      income.style.display = 'none';
    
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