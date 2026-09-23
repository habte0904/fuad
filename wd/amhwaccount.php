<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errors="";
$succes = "";
$fillmessage="";
$uid=$_SESSION['id'];
if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
}
else{
   if(isset($_POST['submit']))
  {
            $companyName = "WU00";
                // Insert a new user into the database
            
            $firstname =$_POST['firstname'];
            $lastname =$_POST['lastname'];
            $gender =$_POST['gender'];
            $email= $_POST['email'];
            $password= $_POST['password'];
            $phone= $_POST['phone'];
            $ad= $_POST['ad'];
            $ld= $_POST['ld'];
            $dfr= $_POST['dfr'];
            $city= $_POST['city'];
            $status= $_POST['status'];
            $workplace= $_POST['workplace'];
            $compfile=$_FILES["image"]["name"];
            $cpassword=$_POST['cpassword'];
        
            $wp_check = "wd";

           
            if (isset($email) && !empty($email)) {
                  $sql = mysqli_query($con, "SELECT * FROM users WHERE email = '$email'");
                  $count = mysqli_num_rows($sql);
                  if($count > 0){
                    $errormsg = "This email is already in use !";
                    }
                  else{
                        if($password === $cpassword){
                          $passwordhash = md5($password);
                          $activationcode = rand(999999, 111111);
                          
                             // Function to generate a unique user ID combining company name and user ID
                                    function generateUniqueUserID($companyName, $userID) {
                                      return $companyName . "" . $userID;
                                    }
                                    
                                    $w = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                    $c=mysqli_fetch_array($w);
                                    $prv_wp =$c['workplace'];
                                    $w_id = $c['woreda_id'];
                                    
                                     
                                  $sql="INSERT INTO users (firstname,lastname,email,passwords,phone,images,genders,userStatus,workplace,woreda_id,wp_check,adModule,ldModule,fdrModule,prv_id) 
                                  values('$firstname','$lastname','$email','$passwordhash','$phone','$compfile','$gender','$status','$prv_wp','$w_id','$wp_check','$ad','$ld','$dfr','$uid')";
                                
                                if ($con->query($sql) === TRUE) {
                                  $last_inserted_id = $con->insert_id; // Glastidet the user's auto-incremented ID
                                  //$lastid = mysqli_query($con,"SELECT id FROM users ORDER BY id DESC");
                                  $uniqueUserID = generateUniqueUserID($companyName, $last_inserted_id); // Generate the unique user ID

                                  // Update the user's record with the unique user ID
                                  $update_sql = "UPDATE users SET userid = '$uniqueUserID' WHERE id = $last_inserted_id";
                                  if ($con->query($update_sql) === TRUE) {
                                      $successmsg="New user inserted successfully. Unique User ID: " . $uniqueUserID;
                                  } else {
                                      $errormsg= "Error updating user with Unique User ID: " . $con->error;
                                  }
                              } else {
                                  $errormsg= "Error inserting new user: " . $con->error;
                              }



                          }
                      else {
                          $errormsg = "Password and Confirm password doesn't match!";
                      }
                    }

                } //end of email checking
            
  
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
  <title>AAFUAMIS | Dashboard</title>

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

   <!-- DataTables -->
  <link rel="stylesheet" href="../assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-buttons/css/buttons.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">
 

</head>
<body class="hold-transition sidebar-mini layout-fixed">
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
        <a href="amhwaccount.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="waccount.php" class="dropdown-item active">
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
            <h1 class="m-0">ዩዝር አካዎንት</h1>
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
            <?php if($successmsg)
                        {?>
                        <div class="alert alert-success alert-dismissable" id="close">
                        <b>በትክክል ተመዝግቧል!</b> <?php echo htmlentities($successmsg);?></div>
                        <?php }?>

                        <?php if($errormsg)
                        {?>
                        <div class="alert alert-danger alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities($errormsg);?></div>
                        <?php } 
                         if($fillmessage){ ?>
                        <div class="alert alert-info alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities($fillmessage);?></div>
                          <?php }?>
                 
               <form id="quickForm"  action="waccount.php" method="post">
                    <div class="card-body">
                      <div class="form-group">
                        <label for="firstname">ስም</label>
                        <input type="text" name="firstname" class="form-control" id="firstname" placeholder="Enter first name">
                      </div>
                      <div class="form-group">
                        <label for="lastname">የአባት ስም</label>
                        <input type="text" name="lastname" class="form-control" id="lastname" placeholder="Enter last name">
                      </div>
                      <div class="form-group">
                        <label>ጾታ</label>
                        <select name="gender" class="form-control select2bs4" style="width: 50%;">
                          <option selected="selected" value="male">ወንድ</option>
                          <option value="female">ሴት</option>
                        </select>
                      </div>
                      <div class="form-group">
                        <label>ስልክ</label>
                        <div class="input-group">
                          <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-phone"></i></span>
                          </div>
                          <input type="text" name="phone" class="form-control" data-inputmask='"mask": "999-999-9999"' data-mask>
                        </div>
                        <!-- /.input group -->
                      </div>
                      <div class="form-group">
                        <label for="exampleInputEmail1">ኢሜል  አድራሻ</label>
                        <input type="email" name="email" class="form-control" id="exampleInputEmail1" placeholder="Enter email">
                      </div>
                      <div class="form-group">
                        <label for="exampleInputPassword1">የይለፍቃል</label>
                        <input type="password" name="password" class="form-control" id="exampleInputPassword1" placeholder="Enter Password">
                      </div>
                      <div class="form-group">
                        <label for="exampleInputcpassword">የይለፍቃል ያረጋግጡ</label>
                        <input type="password" name="cpassword" class="form-control" id="exampleInputcpassword" placeholder="Confirm Password">
                      </div>
                      <div class="form-group">
                        <label>ሁኔታ</label>
                        <select name="status" class="form-control select2bs4" style="width: 50%;">
                          <option selected="selected" value="admin">አድሚን</option>
                          <option value="user">ባለሙያ</option>
                          <option value="director">ዳይሬክተሮች</option>
                        </select>
                      </div>
                      <div class="form-group">
                        <label>የስራቦታ</label>
                        <select name="cc" class="form-control select2bs4" style="width: 50%;">
                        <?php
                            $wa = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                            $cb=mysqli_fetch_array($wa);
                            $sd=$cb['woreda_id'];
                            $query=mysqli_query($con,"select * from woreda where id='$sd'");
                              while($rows=mysqli_fetch_array($query)){
                            ?>   
                          <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['woredaname']);?></option>
                          <?php } ?>
                          
                        </select>
                      </div>
                      <?php
                     $query=mysqli_query($con,"select * from users where id = '$uid' ");
                      while($row=mysqli_fetch_array($query))
                      {
                    ?> 
                      <div class="form-group mb-0">
                      <label for="exampleInputPassword1">የመጠቀም ፍቃድ</label>
                        <div class="custom-control custom-checkbox">
                        <?php if ($row['adModule'] == 'on') {
                            $checked = 'checked';?>
                          <input type="checkbox" name="ad" class="custom-control-input" id="exampleCheck1"  <?php echo htmlentities($checked);?> >
                          <label class="custom-control-label" for="exampleCheck1">እጽዋት አስተዳደር</label>
                          <?php } else {?>
                          <input type="checkbox" name="ad" class="custom-control-input" id="exampleCheck1" disabled>
                          <label class="custom-control-label" for="exampleCheck1">እጽዋት አስተዳደር</label>
                          <?php }?>
                        </div>
                      </div>
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                        <?php if ($row['ldModule'] == 'on') {
                            $checked = 'checked';?>
                          <input type="checkbox" name="ld" class="custom-control-input" id="exampleCheck2"  <?php echo htmlentities($checked);?> >
                          <label class="custom-control-label" for="exampleCheck2">እንስሳት አስተዳደር</label>
                          <?php } else {?>
                          <input type="checkbox" name="ld" class="custom-control-input" id="exampleCheck2" disabled>
                          <label class="custom-control-label" for="exampleCheck2">እንስሳት አስተዳደር</label>
                          <?php } ?>
                        </div>
                      </div>
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <?php if ($row['fdrModule'] == 'on') {
                            $checked = 'checked';?>
                          <input type="checkbox" name="dfr" class="custom-control-input" id="exampleCheck3" <?php echo htmlentities($checked);?>>
                          <label class="custom-control-label" for="exampleCheck3">አ/አ/መ/ማ አስተዳደር</label>
                          <?php } else {?>
                          <input type="checkbox" name="dfr" class="custom-control-input" id="exampleCheck3" disabled>
                          <label class="custom-control-label" for="exampleCheck3">አ/አ/መ/ማ አስተዳደር</label>
                          <?php } ?>
                         
                        </div>
                      </div>
                    <?php }?>
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">
                      <input type="submit" name="submit" class="btn btn-primary" value="Submit">
                    </div>
                  </form>
                </div>
              </div>
              <div class="col-lg-4 col-12">
                <div class="card card-info">
                  <div class="card-header">
                    <h3 class="card-title"><small>አካዎንት አስተደደር</small></h3>
                  </div>
                  <div class="card-body">
                    <ul>
                     <li> እጽዋት : እጽዋት ልማት አስተዳደር</li>
                     <li> እንስሳት : እንስሳት ልማት አስተዳደር</li>
                     <li> አ/አ/መ/ማ :አርሶአደር መልሶማቋቋም እና ልማት አስተዳደር</li>
                     <li> 
                         ሁኔታ
                        <ul>
                          <li>አድሚን</li>
                          <li>ባለሙያ</li>
                          <li>ደይሬክተር</li>
                        </ul>
                     </li>
                    </ul>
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
<?php } ?>