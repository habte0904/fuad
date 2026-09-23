<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errors="";
$succes = "";
$fillmessage="";
if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
}
$uid=$_SESSION['id'];

// Check if the form for adding columns has been submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['columns'])) {
    // Loop through the selected columns and add them to the table
    foreach ($_POST['columns'] as $column) {
        $columnName = mysqli_real_escape_string($con, $column);
        $sql = "ALTER TABLE permissions ADD $columnName VARCHAR(255)"; // Adjust type as needed

        if ($con->query($sql) === TRUE) {
            echo "Column '$columnName' added successfully.<br>";
        } else {
            echo "Error adding column '$columnName': " . $con->error . "<br>";
        }
    }
}




  if(isset($_POST['ldpermission']))
  {
            
            $users    = $_POST['users'];
            $ld1      = $_POST['ld1']   ?? '';
            $ld2      = $_POST['ld2']   ?? '';
            $ld3      = $_POST['ld3']   ?? '';
            $ld4      = $_POST['ld4']   ?? '';
            $ld5      = $_POST['ld5']   ?? '';
            $ld6      = $_POST['ld6']   ?? '';
            $ld7      = $_POST['ld7']   ?? '';
            $ld8      = $_POST['ld8']   ?? '';
            $ld9      = $_POST['ld9']   ?? '';
            $ld0      = $_POST['ld0']   ?? '';
            $ldedit   = isset($_POST['ld_can_edit'])   ? 'on' : '';
            $lddelete = isset($_POST['ld_can_delete']) ? 'on' : '';
            
            if (isset($users) && !empty($users)) {
                  $sql = mysqli_query($con, "SELECT * FROM permissions WHERE users_id = '$users'");
                  $count = mysqli_num_rows($sql);
                  if($count > 0){
                    
                    $sqls="UPDATE permissions SET userinfo='$ld1',hen='$ld2',kebiti='$ld3',sheep='$ld4',beens='$ld5',asema='$ld6',fish='$ld7',meno='$ld8',resources='$ld9',health='$ld0',can_edit='$ldedit',can_delete='$lddelete' WHERE users_id = '$users'";
                        
                        if ($con->query($sqls) === TRUE) {
                            $successmsg="Permission updated successfully.";
                            
                        } else {
                            $errormsg= "Error updating permission" . $con->error;
                        }
                    }
                  else{
                        $sql="INSERT INTO permissions (users_id,userinfo,hen,kebiti,sheep,beens,asema,fish,meno,resources,health,can_edit,can_delete) 
                            values('$users','$ld1','$ld2','$ld3','$ld4','$ld5','$ld6','$ld7','$ld8','$ld9','$ld0','$ldedit','$lddelete')";
                        
                        if ($con->query($sql) === TRUE) {
                            $successmsg="Permission given successfully.";
                            
                        } else {
                            $errormsg= "Error giving permission" . $con->error;
                        }

                    }

                } //end of email checking
                else {
                    $errormsg= "Please choose one user from dropdown" ;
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
  <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">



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
 

</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">


  <!-- Navbar -->
  <?php include("includes/header.php")?>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php")?>
  

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Access Permission</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">permission</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row">


<!-- ======================================== -->
 <!--      LiveStock                          -->
<!-- ======================================== -->
          <div class="col-lg-4 col-12">
            <div class="card card-info">
                    <?php if($successmsg)
                        {?>
                        <div class="alert alert-success alert-dismissable" id="close">
                        <b>Well done!</b> <?php echo htmlentities($successmsg);?></div>
                        <?php }?>

                        <?php if($errormsg)
                        {?>
                        <div class="alert alert-danger alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities($errormsg);?></div>
                        <?php } 
                         if($fillmessage){ ?>
                        <div class="alert alert-info alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities("Live Stock Permission");?></div>
                          <?php }?>

                          <!-- <form method="POST" action="">
                            <h3>Select Columns to Add:</h3>
                            <input type="checkbox" name="columns[]" value="userinfo"> userinformation<br>
                            <input type="checkbox" name="columns[]" value="hen"> hen<br>
                            <input type="checkbox" name="columns[]" value="kebiti"> kebiti<br>
                            <input type="checkbox" name="columns[]" value="sheep"> Sheep<br>
                            <input type="checkbox" name="columns[]" value="beens"> beens<br>
                            <input type="checkbox" name="columns[]" value="asema">asema <br>
                            <input type="checkbox" name="columns[]" value="fish"> Fish<br>
                            <input type="checkbox" name="columns[]" value="meno">Feed processing <br>
                            <input type="checkbox" name="columns[]" value="resource"> resource <br>
                            <input type="checkbox" name="columns[]" value="health"> Health <br>
                            
                            <input type="submit" value="Add Columns">
                        </form> -->

                        <?php



?>

                 
                  <form id="quickForm"  action="permission.php" method="post">
                    <div class="card-body">
                      
                      
                      
                      
                      <div class="form-group">
                        <label>Users</label>
                        <select name="users" id="ldUsersSelect" class="form-control select2bs4" style="width: 100%;" onchange="loadLdPermissions(this.value)">
                        <option value="">Choose users ---</option>
                        <?php
                            $ldp='on';
                            $queryl=mysqli_query($con,"select * from users where ldModule='$ldp'");
                              while($rowl=mysqli_fetch_array($queryl)){
                            ?>   
                            <option value="<?php echo htmlentities($rowl['id']);?>"><?php echo htmlentities($rowl['firstname']); echo htmlentities(" ");echo htmlentities($rowl['lastname']);?></option>
                          <?php } ?>
                          
                        </select>
                      </div>

                      <!-- LD Module Access Permissions -->
                      <div class="form-group mb-0">
                        <label class="font-weight-bold text-muted" style="font-size:12px; text-transform:uppercase; letter-spacing:.5px;">📋 Module Access</label>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="checkAll" onclick="toggleCheckboxes(this)" class="custom-control-input" id="ldCheckAll">
                          <label class="custom-control-label" for="ldCheckAll">Select All Modules</label><br>
                          <hr />
                        </div>
                        
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld1" class="checkbox custom-control-input" id="ldCheck1">
                          <label class="custom-control-label" for="ldCheck1">የተጠቃሚው መረጃ</label>
                        </div>
                      </div>
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld2" class="checkbox custom-control-input" id="ldCheck2">
                          <label class="custom-control-label" for="ldCheck2">ዶሮ</label>
                        </div>
                      </div>
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld3" class="checkbox custom-control-input" id="ldCheck3">
                          <label class="custom-control-label" for="ldCheck3"> ከብት</label>
                        </div>
                      </div>
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld4" class="checkbox custom-control-input" id="ldCheck4">
                          <label class="custom-control-label" for="ldCheck4"> በግና ፍየል</label>
                        </div>
                      </div> 
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld5" class="checkbox custom-control-input" id="ldCheck5">
                          <label class="custom-control-label" for="ldCheck5"> ንብ</label>
                        </div>
                      </div> 
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld6" class="checkbox custom-control-input" id="ldCheck6">
                          <label class="custom-control-label" for="ldCheck6"> አሳማ</label>
                        </div>
                      </div> 
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld7" class="checkbox custom-control-input" id="ldCheck7">
                          <label class="custom-control-label" for="ldCheck7"> አሳ ዕርባታ</label>
                        </div>
                      </div> 
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld8" class="checkbox custom-control-input" id="ldCheck8">
                          <label class="custom-control-label" for="ldCheck8"> መኖ ማቀነባበር</label>
                        </div>
                      </div> 
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld9" class="checkbox custom-control-input" id="ldCheck9">
                          <label class="custom-control-label" for="ldCheck9"> የግብአት ቡድን</label>
                        </div>
                      </div> 
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld0" class="checkbox custom-control-input" id="ldCheck0">
                          <label class="custom-control-label" for="ldCheck0">የጤና ቡድን</label>
                        </div>
                      </div>

                      <!-- Edit & Delete Action Permissions -->
                      <hr style="border-color:#e2e8f0; margin:12px 0;">
                      <div class="form-group mb-0">
                        <label class="font-weight-bold" style="font-size:12px; text-transform:uppercase; letter-spacing:.5px; color:#e74c3c;">⚡ Action Permissions</label>
                        <div style="background:#fff8e1; border:1px solid #ffe082; border-radius:8px; padding:10px 14px; margin-top:6px;">
                          <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" name="ld_can_edit" class="checkbox custom-control-input" id="ldCanEdit">
                            <label class="custom-control-label font-weight-bold" for="ldCanEdit">
                              <i class="fas fa-edit mr-1" style="color:#0284c7;"></i> ፈቃድ ማስተካከል (Can Edit)
                            </label>
                          </div>
                          <div class="custom-control custom-checkbox">
                            <input type="checkbox" name="ld_can_delete" class="checkbox custom-control-input" id="ldCanDelete">
                            <label class="custom-control-label font-weight-bold" for="ldCanDelete">
                              <i class="fas fa-trash-alt mr-1" style="color:#dc2626;"></i> ፈቃድ መሰረዝ (Can Delete)
                            </label>
                          </div>
                        </div>
                      </div>

                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">
                      <input type="submit" name="ldpermission" class="btn btn-primary" value="LD Permission">
                    </div>
                  </form>
                </div>
              </div>

<!-- ======================================== -->
 <!--      Agriculture Development            -->
<!-- ======================================== -->

            <div class="col-lg-4 col-12">
            <div class="card card-info">
                    <?php if($successmsgad)
                        {?>
                        <div class="alert alert-success alert-dismissable" id="close">
                        <b>Well done!</b> <?php echo htmlentities($successmsgad);?></div>
                        <?php }?>

                        <?php if($errormsgad)
                        {?>
                        <div class="alert alert-danger alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities($errormsgad);?></div>
                        <?php } 
                         if($fillmessagead){ ?>
                        <div class="alert alert-info alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities("AD Permission");?></div>
                          <?php }?>
                 
               <form id="quickForm"  action="account.php" method="post">
                    <div class="card-body">
                      
                      
                      
                      
                      <div class="form-group">
                        <label>WorkPlace</label>
                        <select name="workplace" class="form-control select2bs4" style="width: 50%;">
                        <option selected="selected" value="Head Office">Head Office</option>
                          <?php
                            $query=mysqli_query($con,"select * from subcity ");
                              while($rows=mysqli_fetch_array($query)){
                            ?>   
                          <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['subcityname']);?></option>
                          <?php } ?>
                          
                        </select>
                      </div>
                      <div class="form-group mb-0">
                        <label for="exampleInputPassword1">Access permission</label>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ad" class="custom-control-input" id="exampleCheck1">
                          <label class="custom-control-label" for="exampleCheck1">AD Management</label>
                        </div>
                      </div>
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld" class="custom-control-input" id="exampleCheck2">
                          <label class="custom-control-label" for="exampleCheck2">LD Management</label>
                        </div>
                      </div>
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="dfr" class="custom-control-input" id="exampleCheck3">
                          <label class="custom-control-label" for="exampleCheck3">DFR Management</label>
                        </div>
                      </div>
                      

                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">
                      <input type="submit" name="submit" class="btn btn-primary" value="Submit">
                    </div>
                  </form>
                </div>
            </div>


<!-- ======================================== -->
 <!--      DFR                                -->
<!-- ======================================== -->
            <div class="col-lg-4 col-12">
            <div class="card card-info">
                    <?php if($successmsgdfr)
                        {?>
                        <div class="alert alert-success alert-dismissable" id="close">
                        <b>Well done!</b> <?php echo htmlentities($successmsgdfr);?></div>
                        <?php }?>

                        <?php if($errormsgdfr)
                        {?>
                        <div class="alert alert-danger alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities($errormsgdfr);?></div>
                        <?php } 
                         if($fillmessagedfr){ ?>
                        <div class="alert alert-info alert-dismissable" id="close">
                        <b></b> </b> <?php echo htmlentities("DFR Permission");?></div>
                          <?php }?>
                 
               <form id="quickForm"  action="account.php" method="post">
                    <div class="card-body">
                      
                      
                      
                      
                      <div class="form-group">
                        <label>WorkPlace</label>
                        <select name="workplace" class="form-control select2bs4" style="width: 50%;">
                        <option selected="selected" value="Head Office">Head Office</option>
                          <?php
                            $query=mysqli_query($con,"select * from subcity ");
                              while($rows=mysqli_fetch_array($query)){
                            ?>   
                          <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['subcityname']);?></option>
                          <?php } ?>
                          
                        </select>
                      </div>
                      <div class="form-group mb-0">
                        <label for="exampleInputPassword1">Access permission</label>
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ad" class="custom-control-input" id="exampleCheck1">
                          <label class="custom-control-label" for="exampleCheck1">AD Management</label>
                        </div>
                      </div>
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="ld" class="custom-control-input" id="exampleCheck2">
                          <label class="custom-control-label" for="exampleCheck2">LD Management</label>
                        </div>
                      </div>
                      <div class="form-group mb-0">
                        <div class="custom-control custom-checkbox">
                          <input type="checkbox" name="dfr" class="custom-control-input" id="exampleCheck3">
                          <label class="custom-control-label" for="exampleCheck3">DFR Management</label>
                        </div>
                      </div>
                      

                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">
                      <input type="submit" name="submit" class="btn btn-primary" value="Submit">
                    </div>
                  </form>
                </div>
            </div>
      <!-- end of DFR -->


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
    function toggleCheckboxes(masterCheckbox) {
        const checkboxes = document.querySelectorAll('.checkbox');
        checkboxes.forEach((checkbox) => {
            checkbox.checked = masterCheckbox.checked;
        });
    }

    // Auto-load existing LD permissions when a user is selected
    function loadLdPermissions(userId) {
        if (!userId) return;
        fetch('get_ld_permission.php?uid=' + encodeURIComponent(userId))
            .then(r => r.json())
            .then(p => {
                document.getElementById('ldCheck1').checked  = (p.userinfo   === 'on');
                document.getElementById('ldCheck2').checked  = (p.hen        === 'on');
                document.getElementById('ldCheck3').checked  = (p.kebiti     === 'on');
                document.getElementById('ldCheck4').checked  = (p.sheep      === 'on');
                document.getElementById('ldCheck5').checked  = (p.beens      === 'on');
                document.getElementById('ldCheck6').checked  = (p.asema      === 'on');
                document.getElementById('ldCheck7').checked  = (p.fish       === 'on');
                document.getElementById('ldCheck8').checked  = (p.meno       === 'on');
                document.getElementById('ldCheck9').checked  = (p.resources  === 'on');
                document.getElementById('ldCheck0').checked  = (p.health     === 'on');
                document.getElementById('ldCanEdit').checked   = (p.can_edit   === 'on');
                document.getElementById('ldCanDelete').checked = (p.can_delete === 'on');
            })
            .catch(() => {});
    }
</script>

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

<script src="../assets/plugins/bs-custom-file-input/bs-custom-file-input.min.js"></script>
<script>
$(function () {
  bsCustomFileInput.init();
});
</script>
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
