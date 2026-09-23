<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg="";
$successmsg = "";
$fillmessage="";
$uid=$_SESSION['id'];
$farmerss = $_GET['farmerIDs'];
$farmerp = $_GET['cid'];
$dataID = $_GET['cid'];
$farmerMessage = ""; 
$errorfarmerMessage="";

if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
  }
else {

  if(isset($_POST['update']))
  {

 
         

          
            $farmerid = $_POST['household'];
            $years =$_POST['years'];
            $projectname =$_POST['projectname'];
            $land_area =$_POST['land_area'];
            $land_type =$_POST['land_type'];

            $compensation_status =$_POST['compensation_status'];
            $substitute_status =$_POST['substitute_status'];
           
            

           
            
           

            if (isset($land_area) && !empty($land_area) && isset($land_type) && !empty($land_type)) {
              
                    $sql ="UPDATE farmerlandpossessiondb SET farmer_id='$farmerid',year_date='$years', project_name_launched='$projectname', land_area='$land_area', taken_land_type='$land_type',compensation_status='$compensation_status',substitute_status='$substitute_status' where id='$dataID'";
                    if ($con->query($sql) === TRUE) {
                              $successmsg="Updated Successfully!!!";
                              header("Location: amhviewFarmer.php");
                              exit(); // Always call exit after a redirect
                          
                  } else {
                      $errormsg= "Error inserting Possession Data: " . $con->error;
                  }
                    

                } //end of name checking
                else{
                  $errormsg= "Please inserting Land Possession Data:";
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
  <title>AAFUAMIS | የአርሶአዳር ቅጽ </title>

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
        <a href="amhEditFarmeraPossession.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="EditFarmerPossession.php" class="dropdown-item active">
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
            <h1>የተወሰደ ይዞታ ቅጽ</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">ሆም</a></li>
              <li class="breadcrumb-item active">የተወሰደ ይዞታ </li>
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
                        <b>ተሳክቷል!</b> <?php echo htmlentities($successmsg);?>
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

               


                 <form action="amheditFarmerPossession.php?cid=<?php echo $dataID;?>&&farmerUnique=<?php echo htmlentities($farmerss);?>" method="POST">
                 <div class="row" >
                          <div class="col-md-3">
                          </div>
                          <div class="col-md-6" >
                          <div class="form-group">
                            <label for="dkdkd">Household FullName </label>
                            <?php $query=mysqli_query($con,"SELECT * from farmersdb where  id='$farmerss'");
                                while($row=mysqli_fetch_array($query))
                                {
                                ?> 
                            <input type="text" name="dkdkd" class="form-control" id="dkdkd" value="<?php echo htmlentities($row['fullname']);?>"   disabled>
                            <p id="f" style="color:red;"></p>
                            <?php } ?>
                           
                             <select name="household" class="form-control select2bs4" style="width: 100%;">
                             <?php $query=mysqli_query($con,"SELECT * from farmersdb where  id='$farmerss'");
                                while($row=mysqli_fetch_array($query))
                                {
                                ?> 
                              <option style="background-color:green; color:red;" value="<?php echo htmlentities($row['id']);?>"><?php echo htmlentities($row['fullname']);?></option>
                                <?php } ?>
                              <?php $query=mysqli_query($con,"SELECT * from farmersdb where users_id='$uid'");
                                while($row=mysqli_fetch_array($query))
                                {
                                ?> 
                                <option  value="<?php echo htmlentities($row['id']);?>"><?php echo htmlentities($row['fullname']);?></option>
                                <?php } ?>
                              </select>
                           
                            </div>
                          </div>
                          <div class="col-md-3">
                          </div>
                      </div>
                      <div class="row"><hr></div>

                 
                      <?php
                       $query=mysqli_query($con,"SELECT * from farmerlandpossessiondb where  id='$farmerp'");
                        while($row=mysqli_fetch_array($query))
                        {
                        ?> 
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="years">ለልማት የተነሱበት ቀንና ዓ/ም</label>
                            <input type="Date" name="years" class="form-control" id="years" value="<?php echo htmlentities($row['year_date']);?>">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="projectname">ያስነሳቸዉ የፕሮጀክት ስም</label>
                            <input type="text" name="projectname" class="form-control" id="projectname" value="<?php echo htmlentities($row['project_name_launched']);?>">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" >
                            <label for="land_area">የተወሰደባቸዉ የመሬት ስፋት በካ፣ሜ</label>
                            <input type="text" name="land_area" class="form-control" id="land_area" value="<?php echo htmlentities($row['land_area']);?>">
                            </div>
                          </div>
                          
                          
                      </div>
                      <div class="row">
                        <button type="button" class="btn btn-primary" id="next1" name="next" onclick="fullname()">ቀጣይ ገጽ</button>
                      </div> 
                      
                     
                    </div>
                    </div>
                  </div>


                  <div class="card" style="display:none;" id="card1">
                    <div class="card-header ">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseTwo">
                        ገጽ 2
                        </a>
                      </h4>
                    </div>
                    <div id="collapseTwo" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="land_type">የተወሰደ መሬት አይነት</label>
                            <select name="land_type" id="land_type" class="form-control select2bs4" style="width: 100%;">
                                <option value="<?php echo htmlentities($row['taken_land_type']);?>"><?php echo htmlentities($row['taken_land_type']);?></option>
                                <option value="የእርሻ">የእርሻ</option>
                                <option value="የግጦሽ">የግጦሽ</option>
                                <option value="የደን">የደን</option>
                                <option value="ድርጅት">ድርጅት</option>
                                <option value="መኖሪያ ቤት">መኖሪያ ቤት</option>
                                <option value="ሌላ">ሌላ</option>
                              </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>የካሳ ሁኔታ</label>
                              <select name="compensation_status" id="compensation_status" class="form-control select2bs4" style="width: 100%;" onchange="abWork()">
                                <option selected="selected" value="<?php echo htmlentities($row['compensation_status']);?>"><?php echo htmlentities($row['compensation_status']);?></option>
                                <option value="የተከፈለ">የተከፈለ</option>
                                <option value="ያልተከፈለ">ያልተከፈለ</option>
                              </select>
                            </div>
                          </div>
                        </div>
                        <div class="row">
                          <div class="col-md-6">
                           <div class="form-group" >
                              <label>የምትክ ሁኔታ</label>
                              <select name="substitute_status" id="substitute_status" class="form-control select2bs4" style="width: 100%;" onchange=" disab()">
                                <option selected="selected" value="<?php echo htmlentities($row['substitute_status']);?>"><?php echo htmlentities($row['substitute_status']);?></option>
                                <option value="ያገኘ">ያገኘ</option>
                                <option value="ያለገኘ">ያለገኘ</option>
                              </select>
                            </div>
                          </div>
                      </div>

                      <div class="row"></div>
                      <div class="row">
                         <input type="submit" name="update" class="btn btn-primary" value="Update">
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