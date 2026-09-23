<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errors="";
$succes = "";
$fillmessage="";
$uid=$_SESSION['id'];
if(strlen($_SESSION['scadmin'])==0)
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
  <title>FUADIMS | Farmer Details Data</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
   #farmers {
  font-family: Arial, Helvetica, sans-serif;
  border-collapse: collapse;
  width: 100%;
}

#farmers td, #farmers th {
  border: 1px solid #ddd;
  padding: 8px;
}

#farmers tr:nth-child(even){background-color: #f2f2f2;}

#farmers tr:hover {background-color: #ddd;}

#farmers th {
  padding-top: 12px;
  padding-bottom: 12px;
  text-align: left;
  background-color: #04AA6D;
  color: white;
}
   
  </style>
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
                  <img src="../dist/img/backgroundremove.png" alt="FUA"  width="200px" height="150px" > 
                  <br><br>
                  </h4>
                </div>
                <div class="col-sm-4"></div>
                <!-- /.col -->
              </div>
              <!-- info row -->
              <div class="row invoice-info">
                <div class="col-sm-4 invoice-col">
                    <strong>Printed By</strong>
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
                    <strong>Woreda: </strong> 
                    <?php $wq=mysqli_query($con,"select * from woreda where id='$wn' ");
                      while($rm=mysqli_fetch_array($wq))
                        {
                      ?>  
                      <?php echo htmlentities($rm['woredaname']); 
                    
                      }?> <br>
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
                    <strong>Woreda: </strong> 
                    <?php 
                    $wn = $row['woreda_id'];
                    $wq=mysqli_query($con,"select * from woreda where id='$wn' ");
                      while($rm=mysqli_fetch_array($wq))
                        {
                      ?>  
                      <?php echo htmlentities($rm['woredaname']); 
                    
                      }?> 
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
                  <div class="table-responsive" >
                    <table class="table" style="background-image: linear-gradient(to right, gray);" >
                    <?php
                     $fID = $_GET['cid'];
                     $query=mysqli_query($con,"select * from farmersdb where id='$fID'");
                      $nm=0;
                      while($row=mysqli_fetch_array($query))
                      {
                      $nm=$nm+1 ;
                     
                    ?>  
                     
                      <tr>
                        <th style="width:50%"><strong>Nation</strong></th>
                        <td><?php echo htmlentities($row['nation']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Education Level</strong></th>
                        <td><?php echo htmlentities($row['education_level']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Previous Subcity</strong></th>
                        <td><?php echo htmlentities($row['p_subcity']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Previous Woreda</strong></th>
                        <td><?php echo htmlentities($row['p_woreda']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Previous Seferi</strong></th>
                        <td><?php echo htmlentities($row['p_seferi']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Previous Special Place</strong></th>
                        <td><?php echo htmlentities($row['p_special_place']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Previous Phone</strong></th>
                        <td><?php echo htmlentities($row['p_phone_no']);?></td>
                      </tr>

                      <?php 
                         $woreda_id = $row['c_subcity'];
                         $subcity_id = $row['c_woreda'];

                         $wna = mysqli_query($con,"SELECT * FROM subcity WHERE id = '$subcity_id'");
                         $s=mysqli_fetch_array($wna);
                         $subcityname= $s['subcityname'];
                      
                         $wna = mysqli_query($con,"SELECT * FROM woreda WHERE id = '$woreda_id'");
                         $s=mysqli_fetch_array($wna);
                         $woredaname= $s['woredaname'];
                        
                        ?>
                      <tr>
                        <th style="width:50%"><strong>Current Subcity</strong></th>
                        <td><?php echo htmlentities($woredaname);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Current Woreda</strong></th>
                        <td><?php echo htmlentities($woredaname);?></td>
                      </tr>
                        <th style="width:50%"><strong>Current Seferi</strong></th>
                        <td><?php echo htmlentities($row['c_seferi']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Current Special Place</strong></th>
                        <td><?php echo htmlentities($row['c_special_place']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Current Phone</strong></th>
                        <td><?php echo htmlentities($row['c_phone_no']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Able To Work</strong></th>
                        <td><?php echo htmlentities($row['able_to_work']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Unable Reason</strong></th>
                        <td><?php echo htmlentities($row['unable_reason']);?></td>
                      </tr>


                      <tr>
                        <th style="width:50%"><strong>Disability</strong></th>
                        <td><?php echo htmlentities($row['disability']);?></td>
                      </tr>
                    
                      <tr>
                        <th style="width:50%"><strong>Type and Amount of damage</strong></th>
                        <td><?php echo htmlentities($row['type_of_damage']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Have work</strong></th>
                        <td><?php echo htmlentities($row['have_work']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Work Type</strong></th>
                        <td><?php echo htmlentities($row['work_type']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Work Field wants to engage</strong></th>
                        <td><?php echo htmlentities($row['work_field_wants_engage']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>Current Job Status</strong></th>
                        <td><?php echo htmlentities($row['job_current_status']);?></td>
                      </tr>
                      <?php 
                      $fard=$row['farmer_id'];
                      $farmers = mysqli_query($con,"SELECT * FROM farmersdb WHERE id = '$fard'");
                      $ws=mysqli_fetch_array($farmers);
                      $fid= $ws['replace_id']; 
                      $fst= $ws['farmerStatus'];
                      if ($fid==0 && $fst =="live") {
                      }
                      ?>
                      <tr>
                        <th style="width:50%"><strong>Farmer Status</strong></th>
                        <td id="pending" class="color:black; background-color:yellow;"><?php echo htmlentities("pending");?></td>
                      </tr>
                    <?php 
                      if ($fid==0 && $fst =="unlive") {
                        ?>  
                      <tr>
                        <th style="width:50%"><strong>Farmer Replace Person</strong></th>
                        <td id="pending" class="color:black; background-color:yellow;"><?php echo htmlentities("pending");?></td>
                      </tr>
                      <?php } ?>
                      <?php  
                       if ($fid!=0 && $fst =="unlive") {
                        ?>  
                          <tr>
                        <th style="width:50%"><strong>Farmer Replaced</strong></th>
                        <td id="pending" class="color:black; background-color:yellow;"><?php echo htmlentities("pending");?></td>
                      </tr>
                      <?php } ?> 
                      
                    </table>
                    
                  </div>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <br><br><br><br>
              <hr>
              <div class="row">
                <!-- accepted payments column -->
                
                <!-- /.col -->
                <div class="col-12">
                  <p class="lead" style="font-weight:bold;">Farmer Taken Land Possession</p>

                  <div class="table-responsive">
                    <table class="table" id="farmers">
                      <tr>
                        <th>No</th>
                        <th>Year and Date</th>
                        <th>Project Name</th>
                        <th>Land Area</th>
                        <th>Land Type</th>
                        <th>Compensation Status</th>
                        <th>Substitute Status</th>
                      </tr>
                      <?php
                     $fIa = $_GET['cid'];
                     $qus=mysqli_query($con,"select * from farmerlandpossessiondb where farmer_id='$fIa'");
                      $nm=0;
                      while($row=mysqli_fetch_array($qus))
                      {
                          $nm=$nm+1 ;
                        
                        ?>  
                          <tr>
                          <td><?php echo htmlentities($nm);?></td>
                          <td><?php echo htmlentities($row['year_date']);?></td>
                          <td><?php echo htmlentities($row['project_name_launched']);?></td>
                          <td><?php echo htmlentities($row['land_area']);?></td>
                          <td><?php echo htmlentities($row['taken_land_type']);?></td>
                          <td><?php echo htmlentities($row['compensation_status']);?></td>
                          <td><?php echo htmlentities($row['substitute_status']);?></td>
                            
                          </tr>
                      <?php }?>
                    </table>
                  </div>
                </div>
                <!-- /.col -->
              </div>

                      <hr>
              <div class="row">
                <!-- accepted payments column -->
               
                <!-- /.col -->
                <div class="col-12">
                  <p class="lead" style="font-weight:bold;">Household Farmer Family Data</p>

                  <div class="table-responsive table-border">
                  <table class="table" id="farmers">
                      <tr>
                        <th>No</th>
                        <th>Fullname</th>
                        <th>RelationShip</th>
                        <th>Gender</th>
                        <th>Age</th>
                        <th>Education Level</th>
                        <th>Residential Address</th>
                        <th>Disability</th>
                        <th>Have Work</th>
                      </tr>
                      <?php
                     $fv = $_GET['cid'];
                     $qus=mysqli_query($con,"select * from farmerfamilydb where farmers_id='$fv'");
                      $nm=0;
                      while($row=mysqli_fetch_array($qus))
                      {
                      $nm=$nm+1 ;
                     
                    ?>  
                      <tr>
                      <td><?php echo htmlentities($nm);?></td>
                      <td><?php echo htmlentities($row['fullname']);?></td>
                      <td><?php echo htmlentities($row['relationship']);?></td>
                      <td><?php echo htmlentities($row['gender']);?></td>
                      <td> <?php
                        $birthDate = $row['birth_date'];
                        $years= (date('Y') - date('Y',strtotime($birthDate)));
                        echo htmlentities($years);
                      ?></td>
                      <td><?php echo htmlentities($row['education_level']);?></td>
                      <td><?php echo htmlentities($row['residential_address']);?></td>
                      <td><?php echo htmlentities($row['disabilities']);?></td>
                      <td><?php echo htmlentities($row['have_work']);?></td>
                        
                      </tr>
                      <?php }?>
                    </table>
                  </div>
                </div>
               
                <!-- /.col -->
              </div>
              <!-- this row will not appear when printing -->
              <div class="row no-print">
                <div class="col-12">
                 <?php $f = $_GET['cid'];
                     $query=mysqli_query($con,"select * from farmersdb where id='$f'");
                      $nm=0;
                      while($row=mysqli_fetch_array($query))
                      {
                      $nm=$nm+1 ;
                     
                    ?>  
                  <a href="print-FarmerData.php?cid=<?php echo htmlentities($row['id']);?>" rel="noopener" target="_blank" class="btn btn-primary"><i class="fas fa-print"></i> Print</a>
                  <?php }?>
                </div>
              </div>
              <?php }?>
            </div>
            <!-- /.invoice -->
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>

  <!-- <?php include("includes/footer.php");?> -->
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
</body>
</html>
<?php }?>
