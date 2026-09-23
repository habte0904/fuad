<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errors="";
$succes = "";
$simag="";
$erimg="";
$uid=$_SESSION['id'];
if(strlen($_SESSION['hoadmin'])==0)
  { 
    header('location:../index.php');
}
  if(isset($_POST['submitp']))
  {
    $companyName = "UID00";
    $firstname =$_POST['firstname'];
    $lastname =$_POST['lastname'];
    $gender =$_POST['gender'];
    $email= $_POST['email'];
    $ad= $_POST['ad'];
    $ld= $_POST['ld'];
    $dfr= $_POST['dfr'];
    $phone= $_POST['phone'];
    $city= $_POST['city'];
    $status= $_POST['status'];
    $workplace= $_POST['workplace'];
    $compfile=$_FILES["images"]["name"];
    $cpassword=$_POST['cpassword'];  

    if (isset($email) && !empty($email)) {
      $sql = mysqli_query($con, "SELECT * FROM users WHERE email = '$email'");
      $count = mysqli_num_rows($sql);
      if($count == 0){
        $errormsg = "Email is not exist!";
        }
      else{
            $updateProfile = "UPDATE users SET firstname= '$firstname', lastname='$lastname', phone='$phone', genders='$gender', userStatus='$status', workplace='$workplace', adModule='$ad', ldModule='$ld', fdrModule='$dfr' WHERE id = $uid";
            if ($con->query($updateProfile) === TRUE) {
              
                  $successmsg="Updated successfully." ;
              
              } else {
                  $errormsg= "Error inserting new user: " . $con->error;
              }
        }

    } //end of email checking
            
  }  
 
  if(isset($_POST['updateimage'])){
    $imagename = $_POST['image'];

           move_uploaded_file($_FILES["image"]["tmp_name"],"includes/userimages/".$_FILES["image"]["name"]);
  
            $updateimage = "UPDATE users SET images= '$imagename' WHERE id = $uid";
            if ($con->query($updateimage) === TRUE) {
              
                  $simag="Image Uploaded." ;
              
              } else {
                  $erimg= "Error upload: " . $con->error;
              }
  }



  else{
    $fillmessage="Update the part you want!";
  }

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ፕሮፋይል</title>

  <!-- stylesheet -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="../assets/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <link rel="stylesheet" href="../assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <link rel="stylesheet" href="../assets/plugins/jqvmap/jqvmap.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
  <link rel="stylesheet" href="../assets/plugins/daterangepicker/daterangepicker.css">
  <link rel="stylesheet" href="../assets/plugins/summernote/summernote-bs4.min.css">




  <link rel="stylesheet" href="../assets/plugins/daterangepicker/daterangepicker.css">
  <link rel="stylesheet" href="../assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <link rel="stylesheet" href="../assets/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/bootstrap4-duallistbox/bootstrap-duallistbox.min.css">
  <link rel="stylesheet" href="../assets/plugins/bs-stepper/css/bs-stepper.min.css">
  <link rel="stylesheet" href="../assets/plugins/dropzone/min/dropzone.min.css">
  <link rel="stylesheet" href="../assets/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">
   <!-- DataTables -->
  <link rel="stylesheet" href="../assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-buttons/css/buttons.bootstrap4.min.css">
 <style>
  .exhaust__line {
            animation: thrust 70ms 100 ease-in-out alternate;

          }
          .smoke {
            animation: smoke .1s 70 ease-in-out alternate;
          }
          @keyframes smoke {
            0% {
              transform: translate3d(-5px, 0, 0);
            }
            100% {
              transform: translate3d(5px, 0, 0);
            }
          }
          .flame {
            animation: burnInner2 .1s 70 ease-in-out alternate;
          }
          @keyframes burnInner2 {
            0% {
              transform: translate3d(0, 0, 0);
            }
            100% {
              transform: translate3d(0, 3px, 0);
            }
          }
          @keyframes thrust {
            0% {
              opacity: 1;
            }
            100% {
              opacity: .5;
            }
          }
          @media (prefers-reduced-motion: reduce) {
            .exhaust__line,
            .smoke,
            .flame {
              animation: none;
            }
          }
 </style>

</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">


  <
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
        <a href="amhtransferFarmer.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="transferFarmer.php" class="dropdown-item active">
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
  <!-- Sidebar -->
  <?php include("includes/amhsidebar.php")?>
  

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">የአርሶአደር መረጃ ማዘዋወር</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">ሆም</a></li>
              <li class="breadcrumb-item active">ዳሽቦርድ</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row">
       
              <div class="col-lg-8 col-12">
                <div class="card card-info">
                  <div class="card-header">
                  <?php if($successmsg)
                        {?>
                        <div class="alert alert-success alert-dismissable" id="close">
                        <b>ተሳክቷል!</b> <?php echo htmlentities($successmsg);?></div>
                        <?php }?>

                        <?php if($errormsg)
                        {?>
                        <div class="alert alert-danger alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities($errormsg);?></div>
                        <?php } 
                        ?>
                       
                  </div>
                
                  <?php
                    $fd = $_GET['cid'];
                     $query=mysqli_query($con,"select * from farmersdb where id = '$fd' ");
                      while($row=mysqli_fetch_array($query))
                      {
                    ?>              
                 
                   
                  
                    <form id="quickForm"  action="transferFarmer.php" method="post">
                    <div class="card-body">
                    <div class="form-group">
                        <label>ክ/ከተማ</label>
                        <select name="workplace" class="form-control select2bs4" style="width: 50%;">
                          <?php
                           $n = $row['subcity_id'];
                            $sbc=mysqli_query($con,"select * from subcity where id='$n'");
                              while($rows=mysqli_fetch_array($sbc)){
                            ?>   
                          <option style="background-color:green;color:gray" selected="selected" value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['subcityname']);?></option>
                          <?php } ?>
                          <?php
                            $sb=mysqli_query($con,"select * from subcity");
                              while($rows=mysqli_fetch_array($sb)){
                            ?>   
                              <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['subcityname']);?></option>
                              <?php } ?>
                            </select>
                          </div>
                                <div class="form-group">
                                  <label>ወረዳ</label>
                                    <select name="status" class="form-control select2bs4" style="width: 50%;" >
                                    <?php
                                    $nw = $row['woreda_id'];
                                      $sbc=mysqli_query($con,"select * from woreda where id='$nw'");
                                        while($rows=mysqli_fetch_array($sbc)){
                                      ?>   
                                    <option style="background-color:green;color:gray" selected="selected" value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['woredaname']);?></option>
                                    <?php } ?>
                                    <?php
                                    $sid = $row['subcity_id'];
                                      $sw=mysqli_query($con,"select * from subcity where id='$n'");
                                        while($rows=mysqli_fetch_array($sw)){
                                      ?>   
                                      <?php
                                      $n= $rows['id'];
                                      $sb=mysqli_query($con,"select * from woreda where sc_id='$n'");
                                        while($rowd=mysqli_fetch_array($sb)){
                                      ?>   
                                    <option value="<?php echo htmlentities($rowd['id']);?>"><?php echo htmlentities($rowd['woredaname']);?></option>
                                    <?php }  } ?>

                                    
                                  </select>

                                
                                </div>

                      
                      
                      <div class="form-group">
                        <label>የተመደበው</label>
                          <select name="status" class="form-control select2bs4" style="width: 50%;" >
                          <?php
                           $nw = $row['woreda_id'];
                            $sbc=mysqli_query($con,"select * from users where id='$nw'");
                              while($rows=mysqli_fetch_array($sbc)){
                            ?>   
                          <option style="background-color:green;color:gray" selected="selected" value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['woredaname']);?></option>
                          <?php } ?>
                          <?php
                                    
                                
                           $sid = $row['users_id'];
                           $woredas;
                           $subcitys;
                            $sw=mysqli_query($con,"select * from users");
                              while($rows=mysqli_fetch_array($sw)){
                                $nw= $rows['woreda_id'];
                                $sb=mysqli_query($con,"select * from woreda where id='$nw'");
                                while($rowd=mysqli_fetch_array($sb)){
                                  $woredas = $rowd['woredaname'];
                                
                            ?>   
                          <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($woredas);?> => <?php echo htmlentities($rows['firstname']);?> <?php echo htmlentities($rows['lastname']);?> </option>
                          <?php }  }?>
                        </select>
                      </div>
                      
                     
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">
                      <input type="submit" name="submitp" class="btn btn-warning" value="አዘዋውር">
                    </div>
                  </form>
                  <?php   }?>
              <!-- /.card-body -->
            </div>

            
                </div>

                <div class="col-lg-4 col-12">
            <div class="card card-primary">
                  <div class="card-header card-primary">
                  <?php if($simag)
                        {?>
                        <div class="alert alert-success alert-dismissable" id="close">
                        <b>Well done!</b> <?php echo htmlentities($simag);?></div>
                        <?php }?>

                        <?php if($erimg)
                        {?>
                        <div class="alert alert-danger alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities($erimg);?></div>
                        <?php } 
                        ?>
                       
                  </div>
                    <div class="card-body card-primary">
                    <?php
                     $q=mysqli_query($con,"select * from farmersdb where id = '$fd'");
                      $nm=0;
                      while($row=mysqli_fetch_array($q))
                      {
                    ?>  
                            <div class="">
                                <?php 
                                    $imgfile =$row['images'];
                                    if(!$imgfile){
                                ?>
                                <img src="../dist/img/farmer.jpeg" alt="User Image" height="250px" width="250px">
                                <?php } else { ?>
                                    <img src="includes/userimages/<?php echo htmlentities($imgfile);?>" height="250px" width="250px" alt="User Image">
                                <?php } ?>
                                </div>
                                <div>
                                <svg class="figure" viewBox="0 0 508 268" aria-hidden="true">
                                <path d="M305.2 156.6c0 4.6-.5 9-1.6 13.2-2.5-4.4-5.6-8.4-9.2-12-4.6-4.6-10-8.4-16-11.2 2.8-11.2 4.5-22.9 5-34.6 1.8 1.4 3.5 2.9 5 4.5 10.5 10.3 16.8 24.5 16.8 40.1zm-75-10c-6 2.8-11.4 6.6-16 11.2-3.5 3.6-6.6 7.6-9.1 12-1-4.3-1.6-8.7-1.6-13.2 0-15.7 6.3-29.9 16.6-40.1 1.6-1.6 3.3-3.1 5.1-4.5.6 11.8 2.2 23.4 5 34.6z" fill="#2E3B39" fill-rule="nonzero"/>
                                <path d="M282.981 152.6c16.125-48.1 6.375-104-29.25-142.6-35.625 38.5-45.25 94.5-29.25 142.6h58.5z" stroke="#FFF" stroke-width="3.396" fill="#6DDCBD"/>
                                <path d="M271 29.7c-4.4-10.6-9.9-20.6-16.6-29.7-6.7 9-12.2 19-16.6 29.7H271z" stroke="#FFF" stroke-width="3" fill="#2E3B39"/>
                                <circle fill="#FFF" cx="254.3" cy="76.8" r="15.5"/>
                                <circle stroke="#FFF" stroke-width="7" fill="#6DDCBD" cx="254.3" cy="76.8" r="12.2"/>
                                <path class="smoke" d="M507.812 234.24c0-2.16-.632-4.32-1.58-6.24-3.318-6.72-11.85-11.52-21.804-11.52-1.106 0-2.212.12-3.318.24-.474-11.52-12.956-20.76-28.282-20.76-3.318 0-6.636.48-9.638 1.32-4.74-6.72-14.062-11.28-24.806-11.28-.79 0-1.58 0-2.37.12-.79 0-1.58-.12-2.37-.12-10.744 0-20.066 4.56-24.806 11.28a35.326 35.326 0 00-9.638-1.32c-15.642 0-28.282 9.6-28.282 21.48 0 1.32.158 2.76.474 3.96a26.09 26.09 0 00-4.424-.36c-8.058 0-15.01 3.12-19.118 7.8-3.476-1.68-7.742-2.76-12.324-2.76-12.008 0-21.804 7.08-22.752 15.96h-.158c-9.322 0-17.38 4.32-20.856 10.44-4.108-3.6-10.27-6-17.222-6h-1.264c-6.794 0-12.956 2.28-17.222 6-3.476-6.12-11.534-10.44-20.856-10.44h-.158c-.948-9-10.744-15.96-22.752-15.96-4.582 0-8.69.96-12.324 2.76-4.108-4.68-11.06-7.8-19.118-7.8-1.422 0-3.002.12-4.424.36.316-1.32.474-2.64.474-3.96 0-11.88-12.64-21.48-28.282-21.48-3.318 0-6.636.48-9.638 1.32-4.74-6.72-14.062-11.28-24.806-11.28-.79 0-1.58 0-2.37.12-.79 0-1.58-.12-2.37-.12-10.744 0-20.066 4.56-24.806 11.28a35.326 35.326 0 00-9.638-1.32c-15.326 0-27.808 9.24-28.282 20.76-1.106-.12-2.212-.24-3.318-.24-9.954 0-18.486 4.8-21.804 11.52-.948 1.92-1.58 4.08-1.58 6.24 0 4.8 2.528 9.12 6.636 12.36-.79 1.44-1.264 3.12-1.264 4.8 0 7.2 7.742 13.08 17.222 13.08h462.15c9.48 0 17.222-5.88 17.222-13.08 0-1.68-.474-3.36-1.264-4.8 4.582-3.24 7.11-7.56 7.11-12.36z" fill="#E6E9EE"/>
                                <path fill="#6DDCBD" d="M239 152h30v8h-30z"/>
                                <path class="exhaust__line" fill="#E6E9EE" d="M250 172h7v90h-7z"/>
                                <path class="flame" d="M250.27 178.834l-5.32-8.93s-2.47-5.7 3.458-6.118h10.26s6.232.266 3.306 6.194l-5.244 8.93s-3.23 4.37-6.46 0v-.076z" fill="#AA2247"/>
                              </svg>
                                </div>

                                <div class="form-group">
                                <label for="firstname">የአርሶአደሩ ሙሉ ስም</label>
                                <input type="text" name="firstname" class="form-control" id="firstname" value="<?php echo htmlentities($row['fullname']);?>" disabled>
                                </div>

                                <?php
                                $n = $row['subcity_id'];
                                  $sbc=mysqli_query($con,"select * from subcity where id='$n'");
                                    while($rows=mysqli_fetch_array($sbc)){
                                  ?>   
                                <div class="form-group">
                                <label for="firstname">የበፊት ክ/ከተማ</label>
                                <input type="text" name="firstname" class="form-control" id="firstname" value="<?php echo htmlentities($rows['subcityname']);?>" disabled>
                                </div>
                              <?php } ?>

                              <?php
                                $n = $row['users_id'];
                                  $sbc=mysqli_query($con,"select * from users where id='$n'");
                                    while($rows=mysqli_fetch_array($sbc)){
                                  ?>   
                                <div class="form-group">
                                <label for="firstname">የመዘገበዉ</label>
                                <input type="text" name="firstname" class="form-control" id="firstname" value="<?php echo htmlentities($rows['firstname']);?> <?php echo htmlentities($rows['lastname']);?>" disabled>
                                </div>
                          <?php } ?>
                    <?php } ?>

                   
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer card-info">
                     
                    
                    
                    </div>
                  
                </div>
              </div>
              </div>
              
          </div>
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->
  <?php include("includes/footer.php");?>
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->
<script>
$(function () {
  $.validator.setDefaults({
    submitHandler: function () {
      alert( "Form successful submitted!" );
    }
  });
  $('#quickForm').validate({
    rules: {
      email: {
        required: true,
        email: true,
      },
      password: {
        required: true,
        minlength: 6
      },
      terms: {
        required: true
      },
    },
    messages: {
      email: {
        required: "Please enter a email address",
        email: "Please enter a valid email address"
      },
      password: {
        required: "Please provide a password",
        minlength: "Your password must be at least 5 characters long"
      },
      terms: "Please accept our terms"
    },
    errorElement: 'span',
    errorPlacement: function (error, element) {
      error.addClass('invalid-feedback');
      element.closest('.form-group').append(error);
    },
    highlight: function (element, errorClass, validClass) {
      $(element).addClass('is-invalid');
    },
    unhighlight: function (element, errorClass, validClass) {
      $(element).removeClass('is-invalid');
    }
  });
});
</script>
<script src="includes/js/control.js"></script>
<script src="../assets/plugins/jquery-validation/jquery.validate.min.js"></script>
<script src="../assets/plugins/jquery-validation/additional-methods.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/jquery-ui/jquery-ui.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/chart.js/Chart.min.js"></script>
<script src="../assets/plugins/sparklines/sparkline.js"></script>
<script src="../assets/plugins/jqvmap/jquery.vmap.min.js"></script>
<script src="../assets/plugins/jqvmap/maps/jquery.vmap.usa.js"></script>
<script src="../assets/plugins/jquery-knob/jquery.knob.min.js"></script>
<script src="../assets/plugins/moment/moment.min.js"></script>
<script src="../assets/plugins/daterangepicker/daterangepicker.js"></script>
<script src="../assets/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<script src="../assets/plugins/summernote/summernote-bs4.min.js"></script>
<script src="../assets/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script src="../dist/js/pages/dashboard.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../assets/plugins/bootstrap4-duallistbox/jquery.bootstrap-duallistbox.min.js"></script>
<script src="../assets/plugins/moment/moment.min.js"></script>
<script src="../assets/plugins/inputmask/jquery.inputmask.min.js"></script>
<script src="../assets/plugins/daterangepicker/daterangepicker.js"></script>
<script src="../assets/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js"></script>
<script src="../assets/plugins/bootstrap-switch/js/bootstrap-switch.min.js"></script>
<script src="../assets/plugins/bs-stepper/js/bs-stepper.min.js"></script>
<script src="../assets/plugins/dropzone/min/dropzone.min.js"></script>
<script src="../dist/js/demo.js"></script>

<!-- DataTables  & Plugins -->
<script src="../assets/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="../assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="../assets/plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="../assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="../assets/plugins/datatables-buttons/js/dataTables.buttons.min.js"></script>
<script src="../assets/plugins/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
<script src="../assets/plugins/jszip/jszip.min.js"></script>
<script src="../assets/plugins/pdfmake/pdfmake.min.js"></script>
<script src="../assets/plugins/pdfmake/vfs_fonts.js"></script>
<script src="../assets/plugins/datatables-buttons/js/buttons.html5.min.js"></script>
<script src="../assets/plugins/datatables-buttons/js/buttons.print.min.js"></script>
<script src="../assets/plugins/datatables-buttons/js/buttons.colVis.min.js"></script>

<script>
  $(function () {
    $("#example1").DataTable({
      "responsive": true, "lengthChange": false, "autoWidth": false,
      "buttons": ["copy", "csv", "excel", "pdf", "print",]
    }).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
    $('#example2').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
  });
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

    //Date picker
    $('#reservationdate').datetimepicker({
        format: 'L'
    });

    //Date and time picker
    $('#reservationdatetime').datetimepicker({ icons: { time: 'far fa-clock' } });

    //Date range picker
    $('#reservation').daterangepicker()
    //Date range picker with time picker
    $('#reservationtime').daterangepicker({
      timePicker: true,
      timePickerIncrement: 30,
      locale: {
        format: 'MM/DD/YYYY hh:mm A'
      }
    })
    //Date range as a button
    $('#daterange-btn').daterangepicker(
      {
        ranges   : {
          'Today'       : [moment(), moment()],
          'Yesterday'   : [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
          'Last 7 Days' : [moment().subtract(6, 'days'), moment()],
          'Last 30 Days': [moment().subtract(29, 'days'), moment()],
          'This Month'  : [moment().startOf('month'), moment().endOf('month')],
          'Last Month'  : [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
        },
        startDate: moment().subtract(29, 'days'),
        endDate  : moment()
      },
      function (start, end) {
        $('#reportrange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'))
      }
    )

    //Timepicker
    $('#timepicker').datetimepicker({
      format: 'LT'
    })

    //Bootstrap Duallistbox
    $('.duallistbox').bootstrapDualListbox()

    //Colorpicker
    $('.my-colorpicker1').colorpicker()
    //color picker with addon
    $('.my-colorpicker2').colorpicker()

    $('.my-colorpicker2').on('colorpickerChange', function(event) {
      $('.my-colorpicker2 .fa-square').css('color', event.color.toString());
    })

    $("input[data-bootstrap-switch]").each(function(){
      $(this).bootstrapSwitch('state', $(this).prop('checked'));
    })

  })
  // BS-Stepper Init
  document.addEventListener('DOMContentLoaded', function () {
    window.stepper = new Stepper(document.querySelector('.bs-stepper'))
  })

  // DropzoneJS Demo Code Start
  Dropzone.autoDiscover = false

  // Get the template HTML and remove it from the doumenthe template HTML and remove it from the doument
  var previewNode = document.querySelector("#template")
  previewNode.id = ""
  var previewTemplate = previewNode.parentNode.innerHTML
  previewNode.parentNode.removeChild(previewNode)

  var myDropzone = new Dropzone(document.body, { // Make the whole body a dropzone
    url: "/target-url", // Set the url
    thumbnailWidth: 80,
    thumbnailHeight: 80,
    parallelUploads: 20,
    previewTemplate: previewTemplate,
    autoQueue: false, // Make sure the files aren't queued until manually added
    previewsContainer: "#previews", // Define the container to display the previews
    clickable: ".fileinput-button" // Define the element that should be used as click trigger to select files.
  })

  myDropzone.on("addedfile", function(file) {
    // Hookup the start button
    file.previewElement.querySelector(".start").onclick = function() { myDropzone.enqueueFile(file) }
  })

  // Update the total progress bar
  myDropzone.on("totaluploadprogress", function(progress) {
    document.querySelector("#total-progress .progress-bar").style.width = progress + "%"
  })

  myDropzone.on("sending", function(file) {
    // Show the total progress bar when upload starts
    document.querySelector("#total-progress").style.opacity = "1"
    // And disable the start button
    file.previewElement.querySelector(".start").setAttribute("disabled", "disabled")
  })

  // Hide the total progress bar when nothing's uploading anymore
  myDropzone.on("queuecomplete", function(progress) {
    document.querySelector("#total-progress").style.opacity = "0"
  })

  // Setup the buttons for all transfers
  // The "add files" button doesn't need to be setup because the config
  // `clickable` has already been specified.
  document.querySelector("#actions .start").onclick = function() {
    myDropzone.enqueueFiles(myDropzone.getFilesWithStatus(Dropzone.ADDED))
  }
  document.querySelector("#actions .cancel").onclick = function() {
    myDropzone.removeAllFiles(true)
  }
  // DropzoneJS Demo Code End

</script>
</body>
</html>
