<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errors="";
$succes = "";
$fillmessage="";
$uid=$_SESSION['id'];
if(strlen($_SESSION['hoadmin'])==0)
  { 
    header('location:../index.php');
}
else {


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Farmer Unique ID</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <!-- Navbar -->
 <!-- Navbar -->
 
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
        <a href="amhprint-farmerID.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="print-farmerID.php" class="dropdown-item active">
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
          <i class="fas fa-sign-out-alt mr-2" style="color:red"></i>ዉጣ
          </a>
        </div>
      </li>
     
    </ul>
  </nav>
 <?php include("includes/sidebar.php")?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
           
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">ሆም</a></li>
              
            </ol>
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-12">
            


            <!-- Main content -->
            <div class="invoice p-3 mb-3">
              <!-- title row -->
              <div class="row">
                <div class="col-sm-4"></div>
                <div class="col-4">
                <h4>
                 
                 <?php 
                 $setting = mysqli_query($con,"SELECT * FROM settings");
                 $st_num=mysqli_fetch_array($setting);
                 ?>
                 <img src="<?php echo $st_num['logo']; ?> " alt="FUA"  style="margin-left:80px;"> 
                 
                 
                 </h4>
                 <p style="text-align: center; text-justify: inter-word;"><?php echo $st_num['system_fullname']; ?> </p>
                 <br><br>
                </div>
                <div class="col-sm-4"></div>
               
                <!-- /.col -->
              </div>
              
              <!-- info row -->
              <div class="row invoice-info">
                <div class="col-sm-4 invoice-col">
                    <strong>የመዝጋቢው</strong>
                    <hr>
                  <?php  $query=mysqli_query($con,"select * from users where id = '$uid'");
                  while($row=mysqli_fetch_array($query))
                  {
                    ?>
                  <address>
                    <strong>ስም: </strong><?php echo htmlentities($row['firstname']." ".$row['lastname']); ?>
                    <br>
                    <strong>ስልክ: </strong><?php echo htmlentities($row['phone']); ?><br>
                    <strong>ክ/ከተማ: </strong>
                    <?php $n = $row['workplace'];
                      $wn = $row['woreda_id'];

                    $qu=mysqli_query($con,"select * from subcity where id='$n' ");
                    
                      while($rm=mysqli_fetch_array($qu))
                      {
                    ?>   
                    <?php echo htmlentities($rm['subcityname']); 
                  
                    }?> 
                    <br>
                    <strong>ቀን: </strong><?php
                     $dates = date('l, F j, Y');
                    echo htmlentities($dates); ?>
                  </address>

                  <?php } ?>
                </div>
                <!-- /.col -->
                <div class="col-sm-4 invoice-col">
                    <strong>አባወራ</strong>
                    <hr>
                    <?php $fsD = $_GET['cid'];
                     $qf=mysqli_query($con,"select * from farmersdb where id='$fsD'");
                      $nm=0;
                      while($row=mysqli_fetch_array($qf))
                      {
                      $nm=$nm+1 ;
                     
                    ?>  
                    <strong>የአርሶአደሩ ስም:</strong> <?php echo htmlentities($row['fullname']);?>
                    <br>
                    <strong>ጾታ: </strong><?php echo htmlentities($row['gender']); ?><br>
                    <strong>እድሜ: </strong>
                        <?php
                        $birthDate = $row['birth_date'];
                        $years= (date('Y') - date('Y',strtotime($birthDate)));
                        echo htmlentities($years);
                      ?><br>
                    
                    <strong>ዜግነት: </strong><?php echo htmlentities($row['nation']);?>
                
                </div>
                <!-- /.col -->
                <div class="col-sm-4 invoice-col">
                <strong>የምዝገባ ኮድ ቁጥር</strong>
                    <hr>
                <strong> የም-ኮድ-ቁ: </strong> <?php echo htmlentities($row['reg_code_no']); ?><br>
                </div>
                <?php } ?>
                <!-- /.col -->
              </div>
              
              <div class="row">
                
                
                <div class="col-12">
                   
                  
                  <div class="table-responsive">
                   
                  </div>
                </div>
                <!-- /.col -->
              </div>
              
            </div>
            <!-- /.invoice -->
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>

  <aside class="control-sidebar control-sidebar-dark">
  </aside>
</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="../dist/js/adminlte.min.js"></script>
<!-- AdminLTE for demo purposes -->
<script src="../dist/js/demo.js"></script>
<script>
  window.addEventListener("load", window.print());
</script>
</body>
</html>
<?php }?>
