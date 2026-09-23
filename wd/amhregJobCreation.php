<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg="";
$successmsg = "";
$fillmessage="";
if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
}
$uid=$_SESSION['id'];

  if(isset($_POST['submits']))
  {
            $companyName = "UID00";
            $firstname =$_POST['firstname'];
            $lastname =$_POST['lastname'];
            $gender =$_POST['gender'];
            $email= $_POST['email'];
            $password= $_POST['password'];
            $ad= $_POST['ad'];
            $ld= $_POST['ld'];
            $dfr= $_POST['dfr'];
            $phone= $_POST['phone'];
            $city= $_POST['city'];
            $status= $_POST['status'];
            $workplace= $_POST['workplace'];
            $compfile=$_FILES["images"]["name"];
            $cpassword=$_POST['cpassword'];

            //check user workplace....headoffice or subcity
            $name = "Head Office";
            $wp_check;
            if($workplace==$name){
              $wp_check = "ho";
            }
            if($workplace!=$name){
              $wp_check = "sc";
            }
            
           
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




                                  move_uploaded_file($_FILES["images"]["tmp_name"],"includes/userimages/".$_FILES["images"]["name"]);
                                 // $sql="INSERT INTO users (firstname,lastname,email,passwords,phone,images,genders,userStatus,workplace,wp_check,adModule,ldModule,fdrModule,prv_id) 
                                  //values('$firstname','$lastname','$email','$passwordhash','$phone','$compfile','$gender','$status',' $workplace','$wp_check','$ad','$ld','$dfr','$uid')";
                                  $sql;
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
 
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AAFUAMIS | የስራ ዕድል መመዝገብያ</title>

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
        <a href="amhregJobCreation.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="regJobCreation.php" class="dropdown-item active">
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
            <h1>የስራ ዕድል መመዝገብያ ቅጽ</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">ሆም</a></li>
              <li class="breadcrumb-item active">የስራ ዕድል መመዝገብያ ቅጽ</li>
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
                          የመጀመሪያ ገጽ
                        </a>
                      </h4>
                    </div>
                    <div id="collapseOne" class="collapse show" data-parent="#accordion">
                    <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">ስም</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" placeholder="Enter first name">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="lastname">የአባት ስም</label>
                            <input type="text" name="lastname" class="form-control" id="lastname" placeholder="Enter last name">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">የአያት ስም</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" placeholder="Enter first name">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="lastname">Wellcome Name</label>
                            <input type="text" name="lastname" class="form-control" id="lastname" placeholder="Enter last name">
                            </div>
                          </div>
                      </div>
                      
                      
                     
                    </div>
                    </div>
                  </div>


                  <div class="card ">
                    <div class="card-header ">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseTwo">
                          ሁለትኛ ገጽ
                        </a>
                      </h4>
                    </div>
                    <div id="collapseTwo" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">ስም</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" placeholder="Enter first name">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="lastname">ያባት ስም</label>
                            <input type="text" name="lastname" class="form-control" id="lastname" placeholder="Enter last name">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">ስም</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" placeholder="Enter first name">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="lastname">ያባት ስም</label>
                            <input type="text" name="lastname" class="form-control" id="lastname" placeholder="Enter last name">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">ስም</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" placeholder="Enter first name">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="lastname">ያባት ስም</label>
                            <input type="text" name="lastname" class="form-control" id="lastname" placeholder="Enter last name">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>ጾታ</label>
                              <select name="gender" class="form-control select2bs4" style="width: 100%;">
                                <option selected="selected" value="male">ወንድ</option>
                                <option value="female">ሴት</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>ስል</label>
                              <div class="input-group">
                                <div class="input-group-prepend">
                                  <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                </div>
                                <input type="text" name="phone" class="form-control" data-inputmask='"mask": "999-999-9999"' data-mask>
                              </div>
                              <!-- /.input group -->
                            </div>
                          </div>
                      </div>
                      </div>
                    </div>
                  </div>
                  <div class="card ">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseThree">
                          ሶስተኛ ገጽ                        </a>
                      </h4>
                    </div>
                    <div id="collapseThree" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">ስም</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" placeholder="Enter first name">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="lastname">ያባት ስም</label>
                            <input type="text" name="lastname" class="form-control" id="lastname" placeholder="Enter last name">
                            </div>
                          </div>
                      </div>
                    
                      
                      


                      </div>
                    </div>
                  </div>

                  <div class="card">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapsefour">
                          ቅጽን ላክ
                        </a>
                      </h4>
                    </div>
                    <div id="collapsefour" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">ስም</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" placeholder="Enter first name">
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="lastname">ያባት ስም</label>
                            <input type="text" name="lastname" class="form-control" id="lastname" placeholder="Enter last name">
                            </div>
                          </div>
                      </div>
                     
                      
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>ጾታ</label>
                              <select name="gender" class="form-control select2bs4" style="width: 100%;">
                                <option selected="selected" value="male">ወንድ</option>
                                <option value="female">ሴት</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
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
                          </div>
                      </div>
                      <div class="row">
                         <input type="submit" name="submit" class="btn btn-primary" value="Submit">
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
    file.previewElement.querySelector(".start").onclick = function() { myDropzone.enqueueFile(file) }
  })

  myDropzone.on("totaluploadprogress", function(progress) {
    document.querySelector("#total-progress .progress-bar").style.width = progress + "%"
  })

  myDropzone.on("sending", function(file) {
    document.querySelector("#total-progress").style.opacity = "1"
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