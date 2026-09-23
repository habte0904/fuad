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

      if(isset($_POST['submit']))
      {
                $companyName="F";
                $associationName =$_POST['associationName'];
                $year =$_POST['year'];
                $finance = $_POST['finance'];
                $workType = $_POST['work_type'];
                $workField = $_POST['work_field'];
                $subcity = $_POST['subcity'];
                $woreda = $_POST['woreda'];
                $zone = $_POST['zone'];
                $phone = $_POST['phone'];
                
                $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                $ns=mysqli_fetch_array($st);

                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];
                $approval= 0;
                function generateUniqueUserID($companyName,$subc, $woredaID, $userID) {
                  return $companyName.$subc."W0".$userID;
                }
 

                if (isset($associationName) && !empty($associationName) && isset($finance) && !empty($finance) && isset($subcity) && !empty($subcity))
                 {
                      $sql = mysqli_query($con, "SELECT * FROM farmer_association WHERE association_name = '$associationName' and woreda_id='$woreda_id'");
                      $count = mysqli_num_rows($sql);
                      if($count > 0){
                        $errormsg = "This Association is already Registred at this woreda!";
                        }
                      else
                      {
                            $sql="INSERT INTO farmer_association (association_name,association_year, finance, work_type, work_field, work_subcity, work_woreda, work_zone,work_phone,subcity_id ,woreda_id,user_id) 
                                values('$associationName','$year','$finance','$workType','$workField','$subcity','$woreda','$zone','$phone','$subcity_id','$woreda_id','$uid')";

                            if ($con->query($sql) === TRUE)
                             {
                                 //take user id
                                 $last_inserted_id = $con->insert_id; 
                                 //woreda name
                                 $wid = mysqli_query($con,"SELECT * FROM farmer_association WHERE id = '$last_inserted_id'");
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
                                 $uniqueUserID = generateUniqueUserID($companyName,$subc,$woredaName, $last_inserted_id); 
                                 $update_sql = "UPDATE farmer_association SET code = '$uniqueUserID' WHERE id = $last_inserted_id";
                                 
                                 if ($con->query($update_sql) === TRUE) {

                                     $successmsg="Successfully Registered.with Unique ID: " . $uniqueUserID;
                                 } else {
                                     $errormsg= "Error updating!with Unique ID: " . $con->error;
                                 }
                              } 
                              else {
                                  $errormsg= "Error inserting new association: " . $con->error;
                              }
                         }

                } //end of name checking
                else{
                  $errormsg= "Please inserting Data:";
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
  <title>AAFUAMIS | አርሶአድር ቅጽ </title>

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
        <a href="amhEditAssociation.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="EditAssociation.php" class="dropdown-item active">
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
            <h1>ማህበር መመዝገብያ ቅጽ</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">ሆም</a></li>
              <li class="breadcrumb-item active">ማህበር መመዝገብያ ቅጽ</li>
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
                        <b>ተሳክቷል!!</b> <?php echo htmlentities($successmsg);?>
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

                 <form action="regAssociation.php" method="POST">
                  <div class="card ">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                        ማህበር መዝግባ
                        </a>
                      </h4>
                    </div>
                    <div id="collapseOne" class="collapse show" data-parent="#accordion">
                    <div class="card-body">
                      <div class="row">
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">የማህበሩ ስም</label>
                            <input type="text" name="associationName" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group" id="inputC2">
                            <label for="yearInput">ማህበሩ የተመሰረተበት ዓመት </label>
                            <input type="number" name="year" id="yearInput" min="1900" max="2100" class="form-control" placeholder="">
                            </div>
                          </div>
                          <div class="col-md-4">
                                <div class="form-group" >
                                <label for="relationship_status">ፋይናንስ</label>
                                <select name="finance" class="form-control select2bs4" style="width: 100%;">
                                <option disabled>ምረጥ --- </option>
                                <option value="የስራ ዕድል በግል ይዞታ በፋይናንስ"> የስራ ዕድል በግል ይዞታ በፋይናንስ </option>
                                <option value="የስራ ዕድል በአካባቢ በግል ይዞታ ያለፋይናንስ"> የስራ ዕድል በአካባቢ በግል ይዞታ ያለፋይናንስ </option>
                                <option value="ሼድ">ሼድ</option>
                                </select>
                                </div>
                             </div>
                      </div>
                      <div class="row">  
                         
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="relationship_status">የስራ ዘርፍ</label>
                            <select name="work_type" class="form-control select2bs4" style="width: 100%;">
                            <option >ምረጥ --- </option>
                            <option value="ከተማ ግብርና">ከተማ ግብርና </option>
                            <option value="ንግድ">ንግድ</option>
                            <option value="ማንፋክቸሪንግ">ማንፋክቸሪንግ</option>
                            <option value="ኮንስትራክሽን">ኮንስትራክሽን</option>
                            <option value="በአገልግሎት">በአገልግሎት</option>
                            <option value="ማእድን ማውጣት">ማእድን ማውጣት</option>
                            </select>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">የስራ መስክ</label>
                            <input type="text" name="work_field" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">ክ/ከተማ</label>
                            <input type="text" name="subcity" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                      </div>
                      
                     
                      <div class="row">
                        
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">ወረዳ</label>
                            <input type="text" name="woreda" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">ቀጠና</label>
                            <input type="text" name="zone" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group"  id="inputController4">
                                <label> ስልክ</label>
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
                          <div class="col-md-6">
                            <div class="form-group" id="inputC2">
                            <input type="submit" name="submit" class="btn btn-primary" value="Submit">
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
    $("#example1").DataTable({
      "responsive": true, "lengthChange": false, "autoWidth": false,
      "buttons": []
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

</body>
</html>
<?php } ?>