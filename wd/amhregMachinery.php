<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg="";
$successmsg = "";
$fillmessage="";
$uid=$_SESSION['id'];
$code = $_GET['code'];
$farmerMessage = ""; 
$errorfarmerMessage="";

if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
  }
else {

      if($code)
      {
        $AssociationName;
        $farmID = mysqli_query($con,"SELECT * FROM farmer_association WHERE code = '$code' and user_id='$uid'");
        $Uniquecount = mysqli_num_rows($farmID);
        $fs = mysqli_fetch_array($farmID);
          if($Uniquecount > 0){
          $farmerMessage = "Continue your work with UnqiueID: ".$code;
          $associationName;
          }else {
            $errorfarmerMessage = "Sorry! This code Not exist:".$code;
          }
      }
  //==================================================================
  //=========    Check Farmer unique Id is exist with farmer data  ===
  //==================================================================
 
      if(isset($_POST['nextPage']))
      {

                

        $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
        $ns=mysqli_fetch_array($st);

        $woreda_id = $ns['woreda_id'];
        $subcity_id = $ns['workplace'];

                $association = $_POST['association'];
                $directSupport =$_POST['directSupport'];
                $revolving =$_POST['revolving'];
                $machinePurchased =$_POST['machinePurchased'];
                $machineType =$_POST['machineType'];
                $repaidLoan =$_POST['repaidLoan'];
                $Crepayment =$_POST['Crepayment'];
                $extension =$_POST['extension'];
                $marketLinkages =$_POST['marketLinkages'];
                $reason =$_POST['reason'];
              
                $companyName = "M";
                



                if (isset($association) && !empty($association)) {
                      $sql = mysqli_query($con, "SELECT * FROM machinery WHERE assoc_id = '$association'");
                      $count = mysqli_num_rows($sql);
                      if($count > 0){
                        $errormsg = "This Association machines! already registered!";
                        }
                      else{
                        
                                // Function to generate a unique Farmer ID 
                                function generateUniqueUserID($companyName, $subcity, $woredaID, $userID) {
                                  return $companyName. "".$subcity."W0" . $woredaID . "" . $userID;
                                }

                                    $sql="INSERT INTO machinery (assoc_id,direct_support,revolve_credit,machine_purchase,machine_type,repaid_loan, c_repay_loan, reason, r_extension_service, market_linkages,subcity_id, woreda_id,users_id) 
                                      values('$association','$directSupport','$revolving','$machinePurchased','$machineType','$repaidLoan','$Crepayment','$reason','$extension','$marketLinkages','$subcity_id','$woreda_id','$uid')";
                                    
                                    if ($con->query($sql) === TRUE) {
                                          //take user id
                                          $last_inserted_id = $con->insert_id; 
                                          $wid = mysqli_query($con,"SELECT * FROM machinery WHERE id = '$last_inserted_id'");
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
                                          $update_sql = "UPDATE machinery SET code = '$uniqueUserID' WHERE id = $last_inserted_id";
                                          
                                          if ($con->query($update_sql) === TRUE) {

                                              $successmsg="Successfully registered. Machinery ID: " . $uniqueUserID;
                                          } else {
                                              $errormsg= "Error updating! data with machinery ID: " . $con->error;
                                          }
                                  } else {
                                      $errormsg= "Error inserting machinery data: " . $con->error;
                                  }
                        }

                    } //end of name checking
                    else{
                      $errormsg= "Please inserting all trainees data!";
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
  <title>የማሽነሪ መረጃ</title>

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
        <a href="amhregMachinery.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="regMachinery.php" class="dropdown-item active">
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
            <h1>የማሽነሪ መመዝገብያ ቅጽ</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">ሆም</a></li>
              <li class="breadcrumb-item active">የማሽነሪ መመዝገብያ ቅጽ</li>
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
               
                <?php
                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                $nss=mysqli_fetch_array($sts);
                $woreda = $nss['woreda_id'];

                $stv = mysqli_query($con,"SELECT * FROM farmer_association WHERE code='$code'");
                $nsv=mysqli_fetch_array($stv);
                $asID = $nsv['id'];
                ?>
                <form action="regMachinery.php" method="POST">
                      <div class="card ">
                        <div class="card-header">
                          <h4 class="card-title w-100">
                            <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                            የማሽነሪ መረጃ
                            </a>
                          </h4>
                        </div>
                        <div id="collapseOne" class="collapse show" data-parent="#accordion">
                        <div class="card-body">
                          <div class="row">
                            <div class="col-md-4">
                                <div class="form-group" >
                              
                              <label for="relationship_status">የማህበሩ ስም</label>  
                          
                                <select name="association" class="form-control select2" style="width: 100%;" >
                                  <?php
                                  $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                  $nss=mysqli_fetch_array($sts);
                                  $woreda = $nss['woreda_id'];
                                  $quey=mysqli_query($con,"select * from farmer_association where woreda_id='$woreda' order by id DESC");
                                  while($rows=mysqli_fetch_array($quey)){
                                  ?>   
                                  <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['association_name']);?></option>
                                  <?php } ?>
                                </select>
                                </div>
                             </div>
                             
                             <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>ቅጥታ ድጋፍ</label>
                                    <div class="input-group">
                                        <input type="text" name="directSupport" class="form-control"   data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>
                               <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>ተዘዋወሪ ብድር</label>
                                    <div class="input-group">
                                        <input type="number" name="revolving" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                          </div>
                          <div class="row">
                            <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>የተገዛ የማሽን ብዛት</label>
                                    <div class="input-group">
                                        <input type="number" name="machinePurchased" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                              <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>የተገዛ መሸነሪ አይነት</label>
                                    <div class="input-group">
                                        <input type="text" name="machineType" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                              <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>የተመለሰ ብድርመጠን</label>
                                    <div class="input-group">
                                        <input type="number" name="repaidLoan" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                          </div>
                          <div class="row">
                            <div class="col-md-6">
                                <div class="form-group"  id="inputController4">
                                    <label>ብድር ጨርሶ የመለሰ መጠን</label>
                                    <div class="input-group">
                                        <input type="number" name="Crepayment" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                              <div class="col-md-6">
                                <div class="form-group"  id="inputController4">
                                    <label>የፋይናንስ ድጋፍ ወስደው ወደ ስራ ያልገቡ/ ያቋረጡ በት ምክኒያት</label>
                                    <div class="input-group">
                                        <input type="number" name="extension" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                              
                              
                          </div>
                          
                          <div class="row">
                          
                            <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>የገበያ ትስስር የተፈጠረላቸዉ ማህበራት ብዛት</label>
                                    <div class="input-group">
                                        <input type="number" name="marketLinkages" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                              <div class="col-md-8">
                                <div class="form-group"  id="inputController4">
                                    <label>የፋይናንስ ድጋፍ ወስደው ወደ ስራ ያልገቡ/ ያቋረጡ በት ምክኒያት</label>
                                    <div class="input-group">
                                        <textarea name="reason" id="inputController4" class="form-control"  cols="100" rows="4"></textarea>
                                    </div>
                                    <!-- /.input group -->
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