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
$checkData;

if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
  }
else {

  //==================================================================
  //=========    Check Farmer unique Id is exist with farmer data  ===
  //==================================================================
 
      if(isset($_POST['nextPage']))
      {

                

        $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
        $ns=mysqli_fetch_array($st);

        $woreda_id = $ns['woreda_id'];
        $subcity_id = $ns['workplace'];

                $familyname;
                $familyn1 = $_POST['familyn1'];
                $familyn2 = $_POST['familyn2'];
                $RegisteredStatus =$_POST['RegisteredStatus'];
                $association;
                $zone =$_POST['zone'];
                $phone =$_POST['phone'];
                $projectsite =$_POST['projectsite'];
                $blockno =$_POST['blockno'];
                $squarem =$_POST['squarem'];
                $housetype =$_POST['housetype'];
                $housenumber =$_POST['housenumber'];
                $floornumber =$_POST['floornumber'];
                $shopStatus =$_POST['shopStatus'];
              
               
                if ($RegisteredStatus=="የአርሶ አደር ቤተሰብ") {
                  $familyname=$familyn1;

                  $stv = mysqli_query($con,"SELECT * FROM associationmember WHERE member_id='$familyname' and registered_status ='$RegisteredStatus' ");
                  $nsv=mysqli_fetch_array($stv);
                  $association = $nsv['assoc_id'];

                  $st = mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE reg_code_no='$familyname'");
                  $ns=mysqli_fetch_array($st);
                  $companyName = $ns['reg_code_no'];
                  
                }
                if ($RegisteredStatus=="አርሶ አደር") {
                  $familyname=$familyn2;
                  $stv = mysqli_query($con,"SELECT * FROM associationmember WHERE member_id='$familyname' and registered_status ='$RegisteredStatus' ");
                  $nsv=mysqli_fetch_array($stv);
                  $association = $nsv['assoc_id'];

                  $st = mysqli_query($con,"SELECT * FROM farmersdb WHERE reg_code_no='$familyname'");
                  $ns=mysqli_fetch_array($st);
                  $companyName = $ns['reg_code_no'];
                 
                }
               

                if (isset($familyname) && !empty($familyname) && isset($zone) && !empty($zone) && isset($phone) && !empty($phone)  ) {
                      $sql = mysqli_query($con, "SELECT * FROM shop_house_info WHERE member_id = '$familyname' and registered_status='$RegisteredStatus'");
                      $count = mysqli_num_rows($sql);
                      $checkData =mysqli_fetch_array($sql);
                      if($count > 0){
                        $data = $checkData['assoc_id'];
                        $sv = mysqli_query($con,"SELECT * FROM farmer_association WHERE id='$data'");
                        $nv=mysqli_fetch_array($sv);
                        $nameAs = $nv['association_name'];

                        $errormsg = "This person! Already have shop in ".$nameAs." Association!";

                        }
                      else{
                        
                                // Function to generate a unique Farmer ID 
                                        function generateUniqueUserID($companyName,$memberid) {
                                          return $companyName ."0".$memberid;
                                        }

                                    $sql="INSERT INTO shop_house_info (assoc_id,member_id, registered_status,project_site,block_no,square_m,phone,zones, housetype, housenumber, floornumber, shopStatus,woreda_id,subcity_id,users_id) 
                                      values('$association','$familyname','$RegisteredStatus','$projectsite','$blockno','$squarem','$phone','$zone', '$housetype', '$housenumber', '$floornumber', '$shopStatus','$woreda_id','$subcity_id','$uid')";
                                    
                                    if ($con->query($sql) === TRUE) {
                                          //take user id
                                          $last_inserted_id = $con->insert_id; 

                                          // call a function generate unique id
                                          $uniqueUserID = generateUniqueUserID($companyName,$last_inserted_id); 
                                          $update_sql = "UPDATE shop_house_info SET code = '$uniqueUserID' WHERE id = $last_inserted_id";
                                          
                                          if ($con->query($update_sql) === TRUE) {

                                              $successmsg="Successfully Added. ID: " . $uniqueUserID;
                                          } else {
                                              $errormsg= "Error updating! data with Unique ID: " . $con->error;
                                          }
                                  } else {
                                      $errormsg= "Error inserting Data: " . $con->error;
                                  }
                        }

                    } //end of name checking
                    else{
                      $errormsg= "Please inserting all data!";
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
  <title>AAFUAMIS |የማህበሩ አባላት</title>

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
        <a href="amhregShopHouseInfo.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="regShopHouseInfo.php" class="dropdown-item active">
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
            <h1>የጋራ መኖሪያ ቤት ሱቅ መረጃ </h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">የጋራ መኖሪያ ቤት ሱቅ መረጃ መመዝገብያ</li>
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
                <form action="regShopHouseInfo.php" method="POST">
                      <div class="card ">
                        <div class="card-header">
                          <h4 class="card-title w-100">
                            <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                            የጋራ መኖሪያ ቤት ሱቅ መረጃ
                            </a>
                          </h4>
                        </div>
                        <div id="collapseOne" class="collapse show" data-parent="#accordion">
                        <div class="card-body">
                          <div class="row">
                          <div class="col-md-4">
                                <div class="form-group" >
                                <label for="relationship_status"> የተመዝገቢዎች ሁኔታ</label>
                                <select name="RegisteredStatus" id="status" class="form-control select2bs4" style="width: 100%;" onchange="abWork()">
                                <option >ምረጥ</option>
                                <option value="አርሶ አደር">አርሶ አደር</option>
                                <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option>
                                </select>
                                </div>
                             </div>
                             <div class="col-md-4">
                                <div class="form-group" id="defl">
                                <label for="relationship_status">ስም ዝርዝር</label>
                                <select class="form-control select2bs4" style="width: 100%;" >
                                <option >ምረጥ</option>
                                </select>
                               </div>
                                <div class="form-group"  id="farmer" style="display:none;">
                                <label for="relationship_status">አርሶ አደር ስም</label>
                                <select name="familyn2" class="form-control select2bs4" style="width: 100%;" id="farmer2" >
                                <option >ምረጥ---</option>
                                <?php
                                    $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                    $nss=mysqli_fetch_array($sts);
                                    $woreda = $nss['woreda_id'];
                                
                                    $a = "አርሶ አደር";
                                    $stv = mysqli_query($con,"SELECT * FROM associationmember WHERE registered_status='$a' and woreda_id ='$woreda'");

                                        while($n=mysqli_fetch_array($stv)){
                                          $m = $n['member_id'];
                                          $farmerStatus="live";
                                          $quey=mysqli_query($con,"select * from farmersdb where reg_code_no = '$m' and farmerStatus='$farmerStatus'");
                                          while($rows=mysqli_fetch_array($quey)){
                                          ?>   
                                          <option value="<?php echo htmlentities($rows['reg_code_no']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                          <?php } 
                                      
                                          }?>

                                </select>
                              </div>

                              <div class="form-group" style="display:none;" id="family">
                                <label for="relationship_status">የአርሶ አደር ቤተሰብ ስም</label>
                                <select name="familyn1" class="form-control select2bs4" style="width: 100%;"   >
                                <option >ምረጥ---</option>
                                <?php
                                    $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                    $nss=mysqli_fetch_array($sts);
                                    $woreda = $nss['woreda_id'];
                                
                                    $a = "የአርሶ አደር ቤተሰብ";
                                    $stv = mysqli_query($con,"SELECT * FROM associationmember WHERE registered_status='$a' and woreda_id ='$woreda'");

                                        while($n=mysqli_fetch_array($stv)){
                                          $m = $n['member_id'];
                                          $quey=mysqli_query($con,"select * from farmerfamilydb where reg_code_no = '$m' order by id desc");
                                          while($rows=mysqli_fetch_array($quey)){
                                          ?>   
                                          <option value="<?php echo htmlentities($rows['reg_code_no']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                          <?php } 
                                      
                                          }?>
                                </select>
                              </div>
                             </div>
                          
                             
                             <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>ዞን</label>
                                    <div class="input-group">
                                        <input type="text" name="zone" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>
                               
                          </div>
                          <div class="row">
                            
                            <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                <label>የፕሮጀክት ሳይት</label>
                                    <div class="input-group">
                                        <input type="text" name="projectsite" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                              <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>የብሎክ ቁጥር</label>
                                    <div class="input-group">
                                        <input type="text" name="blockno" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>

                               <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>ካሬ ሜትር</label>
                                    <div class="input-group">
                                        <input type="text" name="squarem" class="form-control"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>
                          </div>
                          <div class="row">
                       
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="birthDate">የቤት አይነት</label>
                            <input type="text" name="housetype" class="form-control" id="housetype" placeholder="">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">የቤት ቁጥር</label>
                            <input type="text" name="housenumber" class="form-control" id="housenumber" placeholder="">
                            </div>
                          </div>
                          
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">የወለል ቁጥር</label>
                            <input type="text" name="floornumber" class="form-control" id="floornumber" placeholder="">
                            </div>
                          </div>
                      </div>
                          <div class="row">
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">የሱቁ ሁኔታ</label>
                            <input type="text" name="shopStatus" class="form-control" id="floornumber" placeholder="">
                            </div>
                          </div>
                          <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>ስልክ ቁጥር</label>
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
  function abWork(){
    var works = document.getElementById("status").value;
    var defl = document.getElementById("defl");
    var farmer = document.getElementById("farmer");
    var family = document.getElementById("family");
    var farmer2 = document.getElementById("farmer2");
    
    // Perform actions based on the selected value
  switch (works) {
    case "አርሶ አደር":
      defl.style.display = 'none';
      farmer.style.display = 'block';
      family.style.display = 'none';
      farmer2.style.display = 'block';
      break;
    case "የአርሶ አደር ቤተሰብ":
      defl.style.display = 'none';
      farmer.style.display = 'none';
      family.style.display = 'block';
      farmer2.style.display = 'none';
      break;
    default:
      defl.style.display = 'block';
      farmer.style.display = 'none';
      family.style.display = 'none';
      farmer2.style.display = 'none';
      break;
    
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