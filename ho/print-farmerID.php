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
 <?php include("includes/header.php")?>
<!-- Sidebar -->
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
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              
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
                    <strong>Registered By</strong>
                    <hr>
                  <?php  $query=mysqli_query($con,"select * from users where id = '$uid'");
                  while($row=mysqli_fetch_array($query))
                  {
                    ?>
                  <address>
                    <strong>Name: </strong><?php echo htmlentities($row['firstname']." ".$row['lastname']); ?>
                    <br>
                    <strong>Phone: </strong><?php echo htmlentities($row['phone']); ?><br>
                    <strong>Subcity: </strong>
                    <?php $n = $row['workplace'];
                      $wn = $row['woreda_id'];

                    $qu=mysqli_query($con,"select * from subcity where id='$n' ");
                    
                      while($rm=mysqli_fetch_array($qu))
                      {
                    ?>   
                    <?php echo htmlentities($rm['subcityname']); 
                  
                    }?> 
                    <br>
                    <strong>Date: </strong><?php
                     $dates = date('l, F j, Y');
                    echo htmlentities($dates); ?>
                  </address>

                  <?php } ?>
                </div>
                <!-- /.col -->
                <div class="col-sm-4 invoice-col">
                    <strong>Household</strong>
                    <hr>
                    <?php $fsD = $_GET['cid'];
                     $qf=mysqli_query($con,"select * from farmersdb where id='$fsD'");
                      $nm=0;
                      while($row=mysqli_fetch_array($qf))
                      {
                      $nm=$nm+1 ;
                     
                    ?>  
                    <strong>Farmer Name:</strong> <?php echo htmlentities($row['fullname']);?>
                    <br>
                    <strong>Gender: </strong><?php echo htmlentities($row['gender']); ?><br>
                    <strong>Age: </strong>
                        <?php
                        $birthDate = $row['birth_date'];
                        $years= (date('Y') - date('Y',strtotime($birthDate)));
                        echo htmlentities($years);
                      ?><br>
                    
                    <strong>Nation: </strong><?php echo htmlentities($row['nation']);?>
                
                </div>
                <!-- /.col -->
                <div class="col-sm-4 invoice-col">
                <strong>Registration Code No</strong>
                    <hr>
                <strong> Reg-Code-No: </strong> <?php echo htmlentities($row['reg_code_no']); ?><br>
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
