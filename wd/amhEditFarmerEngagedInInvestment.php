<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg="";
$successmsg = "";
$fillmessage="";
$uid=$_SESSION['id'];
$farmerss = $_GET['farmerUnique'];
$farmerMessage = ""; 
$errorfarmerMessage="";
$unclaimed_k=0;
$count=0;
$dataID = $_GET['cid'];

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
                $companyName;
                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];

                $familyname;
                $familyn1 = $_POST['familyn1'];
                $familyn2 = $_POST['familyn2'];
                $RegisteredStatus =$_POST['RegisteredStatus'];
                $sector_engaged_in =$_POST['sector_engaged_in'];
                $year_started_work =$_POST['year_started_work'];
                $land_area =$_POST['land_area'];
                $with_map =$_POST['with_map'];
                $registered_capital =$_POST['registered_capital'];
                $investment_status =$_POST['investment_status'];
                $phone =$_POST['phone'];
              
      
                if ($RegisteredStatus=="የአርሶ አደር ቤተሰብ") {
                  $familyname=$familyn1;
                  $st = mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE id='$familyname'");
                  $ns=mysqli_fetch_array($st);
                  $companyName = $ns['reg_code_no'];
                  $abwork = $ns['able_to_work'];
                  $yearb = $ns['birth_date'];
                  $age = (date('Y') - date('Y',strtotime($yearb)));
                  $reason = $ns['unable_reason']; 
                  $farmerIDs = $ns['farmers_id'];
                 
                  $unclaimed = mysqli_query($con,"SELECT * FROM farmer_unclaimed_possession WHERE farmer_id='$farmerIDs'");
                  while($rc=mysqli_fetch_array($unclaimed))
                  {
                  $cnm=$rc['land_area'];
                  $unclaimed_k = $unclaimed_k + $cnm;
                  }

                  $uncl= mysqli_query($con, "SELECT * FROM farmers_engaged_in_investment WHERE family_id = '$farmerIDs' and registered_status='$RegisteredStatus'");
                  while($rca=mysqli_fetch_array($uncl))
                  {
                  $cn=$rca['land_area'];
                  $count = $count + $cn;
                  }
                  $count =$unclaimed_k-$count;
                }

                if ($RegisteredStatus=="አርሶ አደር") {
                  $familyname=$familyn2;
                  $st = mysqli_query($con,"SELECT * FROM farmersdb WHERE id='$familyname'");
                  $ns=mysqli_fetch_array($st);
                  $companyName = $ns['reg_code_no'];
                  $abwork = $ns['able_to_work'];
                  $yearb = $ns['birth_date'];
                  $age = (date('Y') - date('Y',strtotime($yearb)));
                  $reason = $ns['unable_reason'];
                  
                  
                  $unclaimed = mysqli_query($con,"SELECT * FROM farmer_unclaimed_possession WHERE farmer_id='$familyname'");
                  while($rc=mysqli_fetch_array($unclaimed))
                  {
                  $cnm=$rc['land_area'];
                  $unclaimed_k = $unclaimed_k + $cnm;
                  }

                  $uncl= mysqli_query($con, "SELECT * FROM farmers_engaged_in_investment WHERE family_id = '$familyname' and registered_status='$RegisteredStatus'");
                  while($rca=mysqli_fetch_array($uncl))
                  {
                  $cn=$rca['land_area'];
                  $count = $count + $cn;
                  }
                  $count =$unclaimed_k-$count;
                }
               
                

                if (isset($familyname) && !empty($familyname) && isset($sector_engaged_in) && !empty($sector_engaged_in) && isset($registered_capital) && !empty($registered_capital)) {

                      if($unclaimed_k <= $land_area){
                        $errormsg = "Sorry! Your unclaimed land area=".$unclaimed_k.", but you asked for investment=".$land_area;
                        }
                      else{ 
                            $sql="UPDATE farmers_engaged_in_investment SET family_id='$familyname',registered_status='$RegisteredStatus',sector_engaged_in='$sector_engaged_in',year_started_work='$year_started_work',land_area='$land_area',with_map='$with_map',registered_capital='$registered_capital',investment_status='$investment_status',phone='$phone' where id='$dataID'";
                            if ($con->query($sql) === TRUE) {
                                    $successmsg="Successfully Updated!!";
                                
                            } else {
                                $errormsg= "Error inserting Data:" . $con->error;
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
  <title>በራሳቸዉ ይዞታ ላይ በተለያዩ ስራ ዘርፍ   ወደ ኢንቨስትመንት  የተሰማሩ አ/አደሮች</title>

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
        <a href="amhEditFarmerEngagedInInvestment.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="EditFarmerEngagedInInvestment.php" class="dropdown-item active">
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
            <h1>በራሳቸዉ ይዞታ ላይ በተለያዩ ስራ ዘርፍ ወደ ኢንቨስትመንት  የተሰማሩ አ/አደሮች</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">ሆም</a></li>
              <li class="breadcrumb-item active">የኢንቨስትመንት ቅጽ</li>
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
                $query=mysqli_query($con,"select * from farmers_engaged_in_investment where id='$dataID'");
                while($row=mysqli_fetch_array($query))
                {
                ?>
                <form action="EditFarmerEngagedInInvestment.php?cid=<?php echo htmlentities($dataID);?>" method="POST">
                      <div class="card ">
                        <div class="card-header">
                          <h4 class="card-title w-100">
                            <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                             ቅጽ
                            </a>
                          </h4>
                        </div>
                        <div id="collapseOne" class="collapse show" data-parent="#accordion">
                        <div class="card-body">
                          <div class="row">
                          <div class="col-md-4">
                                <div class="form-group" >
                                <label for="relationship_status">የተመዝገቢዎች ሁኔታ</label>
                                <select name="RegisteredStatus" id="status" class="form-control select2bs4" style="width: 100%;" onchange="abWork()">
                                <option value="አርሶ አደር">አርሶ አደር</option>
                                <!-- <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option> -->
                                </select>
                                </div>
                             </div>
                            <div class="col-md-4">
                                
                            

                             
                             

                              <div class="form-group"  id="farmer" >
                                <label for="relationship_status">አርሶ አደር ስም</label>
                                <select name="familyn2" class="form-control select2bs4" style="width: 100%;" id="farmer2" >
                                <?php
                                    $quey=mysqli_query($con,"select * from farmersdb where id='$dataID' order by id DESC ");
                                    while($rows=mysqli_fetch_array($quey)){
                                    ?>   
                                <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                <?php } ?>
                                <?php
                                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                $nss=mysqli_fetch_array($sts);
                                $woreda = $nss['woreda_id'];
                                    $quey=mysqli_query($con,"select * from farmersdb where woreda_id='$woreda' order by id DESC ");
                                    while($rows=mysqli_fetch_array($quey)){
                                    ?>   
                                <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                <?php } ?>

                                </select>
                              </div>
                             </div>
                            
                             <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>የተሰማሩበት ዘርፍ</label>
                                    <div class="input-group">
                                        <input type="text" name="sector_engaged_in" class="form-control" value="<?php echo htmlentities($row['sector_engaged_in']);?>"   data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>
                          </div>
                          <div class="row">
                            <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>ወደ ስራ የገቡበት ዓ.ም </label>
                                    <div class="input-group">
                                        <input type="text" name="year_started_work" class="form-control" value="<?php echo htmlentities($row['year_started_work']);?>"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                              <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>የመሬት ስፋት</label>
                                    <div class="input-group">
                                        <input type="text" name="land_area" class="form-control" value="<?php echo htmlentities($row['land_area']);?>"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                              <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>የመሬት ካርታ</label>
                                    <select name="with_map" class="form-control select2bs4" style="width: 100%;"   >
                                        <option value="<?php echo htmlentities($row['with_map']);?>"><?php echo htmlentities($row['with_map']);?></option>
                                        <option value="ካርታ ያለው">ካርታ ያለው</option>
                                        <option value="ካርታ የሌለው">ካርታ የሌለው</option>
                                    </select>
                                    
                                    <!-- /.input group -->
                                </div>
                              </div>
                          </div>
                          <div class="row">
                        
                              <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>ያስመዘገቡት ካፒታል</label>
                                    <div class="input-group">
                                        <input type="text" name="registered_capital" class="form-control" value="<?php echo htmlentities($row['registered_capital']);?>"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                              </div>
                             <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>አሁን ያሉበት ደረጃ</label>
                                    <div class="input-group">
                                        <input type="text" name="investment_status" class="form-control" value="<?php echo htmlentities($row['investment_status']);?>"  data-mask>
                                    </div>
                                    <!-- /.input group -->
                                </div>
                               </div>
                               <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>ስልክ ቁጥር</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                        </div>
                                        <input type="text" name="phone" class="form-control" data-inputmask='"mask": "999-999-9999"' value="<?php echo htmlentities($row['phone']);?>" data-mask>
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