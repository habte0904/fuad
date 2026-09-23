<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg="";
$successmsg = "";
$fillmessage="";
$uid=$_SESSION['id'];
$printID="";
$farmerID = $_GET['cid'];

if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
  }
else {

      if(isset($_POST['submitf']))
      {
                $companyName = "FBW";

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
                $income = $_POST['income'];
                $disability =$_POST['disability'];
                $typeAmountDamage =$_POST['typeAmountDamage'];
                $have_work =$_POST['have_work'];
                $work_type =$_POST['work_type'];
                $work_field =$_POST['work_field'];
                $c_jobStatus =$_POST['c_jobStatus'];
                $farmerStatus = $_POST['lifeStatus'];

                $fard=$row['farmer_id'];
                $farmers = mysqli_query($con,"SELECT * FROM farmersdb WHERE id = '$farmerID'");
                $ws=mysqli_fetch_array($farmers);
                $frd= $ws['replace_id'];
                if($farmerStatus=="live"){
                  $frd=0;
                }
                
               

                if (isset($fullname) && !empty($fullname) && isset($birthDate) && !empty($birthDate)) {
                         
                          $sql="UPDATE  farmersdb set fullname='$fullname',birth_date='$birthDate',gender='$gender',nation='$nation',education_level='$educationlevel',p_subcity='$p_subcity',p_woreda='$p_woreda', p_seferi='$p_seferi', p_special_place='$p_special_place', p_phone_no='$p_phone', c_subcity='$c_subcity', c_woreda='$c_woreda', c_seferi='$c_seferi', c_special_place='$c_special_place', c_phone_no='$c_phone', able_to_work='$workAbility', unable_reason='$unable_reason', disability='$disability', type_of_damage='$typeAmountDamage', have_work='$have_work', work_type='$work_type', work_field_wants_engage='$work_field', job_current_status='$c_jobStatus', farmerStatus='$farmerStatus', replace_id='$frd', income='$income' WHERE id ='$farmerID'";
                          if ($con->query($sql) === TRUE) {
                                    $successmsg="Farmer Data successfully updated!!!" ;
                              
                        } else {
                            $errormsg= "Error updating  Farmer Data: " . $con->error;
                        }
                        

                    } //end of name checking
                    else{
                      $errormsg= "Please inserting Farmer Data:";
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
  <title>AAFUAMIS | Farmer form </title>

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
        <a href="index.php" class="nav-link">ዋና ሜኑ</a>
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
        <a href="amhEditFarmer.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="EditFarmer.php" class="dropdown-item active">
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
            <h1>የአርሶአደር ቅጽ</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">ሆም</a></li>
              <li class="breadcrumb-item active">የአርሶአደር ቅጽ</li>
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
                        <b>ተሳክቷል</b> <?php echo htmlentities($successmsg);?>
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
                          <div class="card-header ">
                            <h3 class="card-title">
                            <b></b> </b> <?php echo htmlentities($fillmessage);?>
                            </h3>
                          </div>
                          <?php }?>

                
              
              <div class="card-body">
                <!-- we are adding the accordion ID so Bootstrap's collapse plugin detects it -->
                <div id="accordion">
                <?php
                     $farmerID = $_GET['cid'];
                     $query=mysqli_query($con,"select * from farmersdb where id='$farmerID'");
                      while($row=mysqli_fetch_array($query))
                      {
                    ?>   

                 <form action="EditFarmer.php?cid=<?php echo $farmerID?>" method="POST">
                  <div class="card ">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                          የመጀመሪያ ገጽ (መሰረታዊ መረጀ)
                        </a>
                      </h4>
                    </div>
                    <div id="collapseOne" class="collapse show" data-parent="#accordion">
                    <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">የአባወራ ሙሉ ስም</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" value="<?php echo htmlentities($row['fullname']);?>" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" >
                              <label>ጾታ</label>
                              <select name="gender" class="form-control select2bs4" style="width: 100%;">
                                <option selected="selected" value="<?php echo htmlentities($row['gender']);?>"><?php echo htmlentities($row['gender']);?></option>
                                <option value="male">ወንድ</option>
                                <option value="female">ሴት</option>
                              </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="birthDate">የትዉልድ ቀን</label>
                            <input type="Date" name="birthDate" class="form-control" id="birthDate" value="<?php echo htmlentities($row['birth_date']);?>">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="nation"> ዜግነት </label>
                            <input type="text" name="nation" class="form-control" id="nation" value="<?php echo htmlentities($row['nation']);?>">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="educationlevel">የትምህርት ደረጃ</label>
                             <select class="select2" name="educationlevel" id="educationlevel" style="width: 100%;">
                                <option value="<?php echo htmlentities($row['education_level']);?>"><?php echo htmlentities($row['education_level']);?></option>
                                <option value="Preschool/Kindergarten">ቅድመ አንደኛ ደረጃ</option>
                                <option value="Primary Education">አንደኛ ደረጃ </option>
                                <option value="Secondary Education">ሁለተኛ ደረጃ </option>
                                <option value="Higher Education">ከፍተኛ ደረጃ </option>
                                <option value="Vocational Education">ሙያ ደረጃ</option>
                                <option value="Technical Education">Technical Education </option>
                                <option value="Online Education">Online Education </option>
                                <option value="Adult Education">Adult Education </option>
                                <option value="Special Education">Special Education </option>
                                <option value="Bachelors Degree">የመጀመሪያ ድግሪ </option>
                                <option value="Masters Degree">ሁለተኛ ድግሪ </option>
                                <option value="Doctoral Degree (Ph.D.)">ዶክትሬት ድግሪ (Ph.D.) </option>
                                <option value="Uneducated">ያልተማረ </option> 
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


                  <div class="card" >
                    <div class="card-header ">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseTwo">
                        ሁለተኛ ጋጽ (የቀድሞ አድራሻ)
                        </a>
                      </h4>
                    </div>
                    <div id="collapseTwo" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="p_subicy">የቀድሞ ክ/ከተማ</label>
                            <input type="text" name="p_subcity" class="form-control" id="p_subcity"  value="<?php echo htmlentities($row['p_subcity']);?>">
                            <p id="demo"></p>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group"  >
                            <label for="p_woreda">የቀድሞ ወረዳ</label>
                            <input type="text" name="p_woreda" class="form-control" id="p_woreda" value="<?php echo htmlentities($row['p_woreda']);?>">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="p_seferi">የቀድሞ ሰፍር</label>
                            <input type="text" name="p_seferi" class="form-control" id="p_seferi" value="<?php echo htmlentities($row['p_seferi']);?>">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="p_special_place">የቀድሞ ልዩ ቦታ</label>
                            <input type="text" name="p_special_place" class="form-control" id="p_special_place" value="<?php echo htmlentities($row['p_special_place']);?>">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                           <div class="form-group" >
                              <label>የቀድሞ ስልክ ቁጥር </label>
                              <div class="input-group">
                                <div class="input-group-prepend">
                                  <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                </div>
                                <input type="text" name="p_phone" class="form-control" data-inputmask='"mask": "999-999-9999"'  value="<?php echo htmlentities($row['p_phone_no']);?>">
                              </div>
                              <!-- /.input group -->
                            </div>
                          </div>
                      </div>
                      </div>
                    </div>
                  </div>

                  <div class="card " >
                    <div class="card-header ">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseThree">
                         ሶስተኛ ገጽ (አሁን ያለዉ አድራሻ)
                        </a>
                      </h4>
                    </div>
                    <div id="collapseThree" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="c_subicy">አሁን ያለዉ ክ/ከተማ</label>
                            <input type="text" name="c_subcity" class="form-control" id="c_subcity" value="<?php echo htmlentities($row['c_subcity']);?>">
                            <p id="c" style="color:red"></p>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="c_woreda">አሁን ያለዉ ወረዳ</label>
                            <input type="text" name="c_woreda" class="form-control" id="c_woreda" value="<?php echo htmlentities($row['c_woreda']);?>">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="c_seferi">አሁን ያለዉ ሰፈር</label>
                            <input type="text" name="c_seferi" class="form-control" id="c_seferi" value="<?php echo htmlentities($row['c_seferi']);?>">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none" id="inputc3">
                            <label for="c_special_place">አሁን ያለዉ ልዩቦታ</label>
                            <input type="text" name="c_special_place" class="form-control" id="c_special_place" value="<?php echo htmlentities($row['c_special_place']);?>">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                           <div class="form-group" >
                              <label>አሁን ያለዉ ስልክ</label>
                              <div class="input-group">
                                <div class="input-group-prepend">
                                  <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                </div>
                                <input type="text" name="c_phone" class="form-control" data-inputmask='"mask": "999-999-9999"' data-mask value="<?php echo htmlentities($row['c_phone_no']);?>">
                              </div>
                              <!-- /.input group -->
                            </div>
                          </div>
                      </div>
                      </div>
                    </div>
                  </div>



                  <div class="card " >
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
                              <select name="workAbility"  class="form-control select2bs4" style="width: 100%;">
                                <option selected="selected" value="<?php echo htmlentities($row['able_to_work']);?>"><?php echo htmlentities($row['able_to_work']);?></option>
                                <option value="able to work"> መስራት ሚችል</option>
                                <option value="unable to work">መስራት የማይችል</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                           <div class="form-group"  >
                              <label>መስራት የማይችል ምክኒያት</label>
                              <select name="unable_reason" id="unable_reason" class="form-control select2bs4" style="width: 100%;" onchange=" disab()">
                                <option selected="selected" value="<?php echo htmlentities($row['unable_reason']);?>"><?php echo htmlentities($row['unable_reason']);?></option>
                                <option value="">---</option>
                                <option value="Age">እድሜ</option>
                                <option value="Health">ጤና</option>
                                <option value="Disability">የአከል ጉዳት</option>
                              </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>የአከል ጉዳት</label>
                              <select name="disability"  class="form-control select2bs4" style="width: 100%;" onchange="disabilitys()">
                                <option selected="selected" value="<?php echo htmlentities($row['disability']);?>"><?php echo htmlentities($row['disability']);?></option>
                                <option  value="Yes">አዎ</option>
                                <option value="No">አይ</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group"  >
                            <label for="typeAmountDamage">የአከል ጉዳት አይነት እና የጉዳት መጠን</label>
                            <input type="text" name="typeAmountDamage" class="form-control" id="typeAmountDamage" value="<?php echo htmlentities($row['type_of_damage']);?>">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                          <div class="form-group">
                              <label>ስራ ያለዉ</label>
                              <select name="have_work" id="have_work" class="form-control select2bs4" style="width: 100%;" >
                                <option selected="selected" value="<?php echo htmlentities($row['have_work']);?>"><?php echo htmlentities($row['have_work']);?></option>
                                <option value="Yes">አዎ</option>
                                <option value="No">አይ</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                           <div class="form-group"  id="income">
                              <label>ገቢ</label>
                              <select name="income" id="income" class="form-control select2bs4" style="width: 100%;">
                                <option selected="selected" value="<?php echo htmlentities($row['income']);?>"><?php echo htmlentities($row['income']);?></option> 
                                <option value="">---</option>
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
                            <select name="work_type" class="form-control select2bs4" style="width: 100%;">
                            <option selected="selected" value="<?php echo htmlentities($row['work_type']);?>"><?php echo htmlentities($row['work_type']);?></option>    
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
                              <label for="work_field">መሰማራት የሚፈልጉበት የስራ ዘርፍ</label>
                              <input type="text" name="work_field" class="form-control" id="work_field" value="<?php echo htmlentities($row['work_field_wants_engage']);?>">
                              
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="c_jobStatus">አሁን ያለዉ የስራሁኔታ</label>
                            <input type="text" name="c_jobStatus" class="form-control" id="c_jobStatus" value="<?php echo htmlentities($row['job_current_status']);?>">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="c_jobStatus">አርሶአደር የሂወት ሁኔታ</label>
                            <select name="lifeStatus" class="form-control select2bs4" style="width: 100%;">
                                <option selected="selected" value="<?php echo htmlentities($row['farmerStatus']);?>"><?php echo htmlentities($row['farmerStatus']);?></option>    
                                <option value="live">በሂወት ያለ</option>
                                <option value="unlive">በሂወት የሌለ</option>
                            </select>
                          </div>
                          </div>
                      </div>

                      <div class="row"></div>
                      <div class="row">
                         <input type="submit" name="submitf" class="btn btn-primary" value="Submit">
                      </div>
                      


                      </div>
                    </div>
                  </div>

                 


                  </form>

                <?php } ?>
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
      var data = document.getElementById("firstname").value;
      var fIC1 = document.getElementById("inputC1");
      var fIC2 = document.getElementById("inputC2");
      var fIC3 = document.getElementById("inputC3");
      var fIC4 = document.getElementById("inputC4");

      var c1 = document.getElementById("card1");
      var c2 = document.getElementById("card2");
      var c3 = document.getElementById("card3");
     

      if(data.length > 12){
        fIC1.style.display = 'block';
        fIC2.style.display = 'block';
        fIC3.style.display = 'block';
        fIC4.style.display = 'block';
        c1.style.display = 'block';
        c2.style.display = 'block';
        c3.style.display = 'block';
        document.getElementById("firstname").style.borderColor='green';
        document.getElementById("f").style.color = "green";
        document.getElementById("f").innerHTML = "Wow. You did now!";
        
      }
      else {
        fIC1.style.display = 'none';
        fIC2.style.display = 'none';
        fIC3.style.display = 'none';
        fIC4.style.display = 'none';
        c1.style.display = 'none';
        c2.style.display = 'none';
        c3.style.display = 'none';
        document.getElementById("f").innerHTML = "Please enter Your fullname. It must be greater than 12 charater";
        document.getElementById("f").style.color = "red";
        document.getElementById("firstname").style.borderColor='red';
      } 
      
      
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