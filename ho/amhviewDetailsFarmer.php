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
  <title>FUADIMS | የኣርሶኣደሩ ሙሉ መረጃ</title>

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
        <a href="amhviewDetailsFarmer.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="viewDetailsFarmer.php" class="dropdown-item active">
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
 <?php include("includes/amhsidebar.php")?>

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
                  <!-- <img src="../dist/img/backgroundremove.png" alt="FUA"  width="200px" height="150px" >  -->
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
              <div class="row invoice-info" >
                <div class="col-sm-4 invoice-col" >
                    <strong>ፕሪንት ያደረገዉ</strong>
                    <hr>
                  <?php  $query=mysqli_query($con,"select * from users where id = '$uid'");
                  while($row=mysqli_fetch_array($query))
                  {
                    ?>
                  <address>
                    <strong>ስም: </strong><?php echo htmlentities($row['firstname']." ".$row['lastname']); ?>
                    <br>
                    <strong>ስልክ: </strong><?php echo htmlentities($row['phone']); ?><br>
                    
                   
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
                    <strong>የኣርሳኣደር ስም:</strong> <?php echo htmlentities($row['fullname']);?>
                    <br>
                    <strong>ጾታ: </strong><?php echo htmlentities($row['gender']); ?><br>
                    <strong>እድሜ: </strong>
                        <?php
                        $birthDate = $row['birth_date'];
                        $years= (date('Y') - date('Y',strtotime($birthDate)));
                        echo htmlentities($years);
                      ?><br>
                      <strong>Subcity: </strong>
                    <?php $n = $row['subcity_id'];
                    $qu=mysqli_query($con,"select * from subcity where id='$n' ");
                    
                      while($rm=mysqli_fetch_array($qu))
                      {
                    ?>   
                    <?php echo htmlentities($rm['subcityname']); 
                  
                    }?> 
                    <br>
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
                  <strong>የምዝገባ ኮድ ቁጥር</strong>
                      <hr>
                  <strong> ም-ኮድ-ቁ: </strong> <?php echo htmlentities($row['reg_code_no']); ?><br>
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
                        <th style="width:50%"><strong>ዜግነት</strong></th>
                        <td><?php echo htmlentities($row['nation']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>የትምህርት ደረጃ</strong></th>
                        <td><?php echo htmlentities($row['education_level']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>የቀድሞ ክ/ከተማ</strong></th>
                        <td><?php echo htmlentities($row['p_subcity']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>የቀድሞ ወረዳ</strong></th>
                        <td><?php echo htmlentities($row['p_woreda']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>የቀድሞ ሰፈር</strong></th>
                        <td><?php echo htmlentities($row['p_seferi']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>የቀድሞ ልዩ አከባቢ</strong></th>
                        <td><?php echo htmlentities($row['p_special_place']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>የቀድሞ ስልክ</strong></th>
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
                        <th style="width:50%"><strong>አሁን የሚኖሩበት ክ/ከተማ</strong></th>
                        <td><?php echo htmlentities($row['c_subcity']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>አሁን የሚኖሩበት ወረዳ</strong></th>
                        <td><?php echo htmlentities($row['c_woreda']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>አሁን የሚኖሩበት ሰፈር</strong></th>
                        <td><?php echo htmlentities($row['c_seferi']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>አሁን የሚኖሩበት ልዩ አከባቢ</strong></th>
                        <td><?php echo htmlentities($row['c_special_place']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>አሁን ሚጠቀሙት ስልክ</strong></th>
                        <td><?php echo htmlentities($row['c_phone_no']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>መስራት ሚችል</strong></th>
                        <td><?php echo htmlentities($row['able_to_work']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>መስራት ማይችልበት ምክኒያት</strong></th>
                        <td><?php echo htmlentities($row['unable_reason']);?></td>
                      </tr>



                      <tr>
                        <th style="width:50%"><strong>የአካል ጉዳት</strong></th>
                        <td><?php echo htmlentities($row['disability']);?></td>
                      </tr>
                    
                      <tr>
                        <th style="width:50%"><strong>የጉዳቱ መጠን እና አይነት</strong></th>
                        <td><?php echo htmlentities($row['type_of_damage']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>ስራ አለዉ</strong></th>
                        <td><?php echo htmlentities($row['have_work']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>የስራ አይነት</strong></th>
                        <td><?php echo htmlentities($row['work_type']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>መስማራት የሚፈልጉበት የስራ ዘርፍ</strong></th>
                        <td><?php echo htmlentities($row['work_field_wants_engage']);?></td>
                      </tr>
                      <tr>
                        <th style="width:50%"><strong>አሁን ያለው የስራ ሁኔታ</strong></th>
                        <td><?php echo htmlentities($row['job_current_status']);?></td>
                      </tr>
                      
                    </table>
                    
                  </div>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <br><br><br><br>
              <hr>
              <div class="row">
                <div class="col-12">
                  <p class="lead" style="font-weight:bold;">ከኣርሶኣደሩ የተወሰደ የመሬት ይዞታ</p>
                    <?php 
                     $f = $_GET['cid'];
                     $qs=mysqli_query($con,"select * from farmerlandpossessiondb where farmer_id='$f'");
                     $ct = mysqli_num_rows($qs);
                     $errorReport = "Incorrect Username or password!.";
                     if($ct > 0){
                        ?>
                  <div class="table-responsive">
                    <table class="table" id="farmers">
                      <tr>
                      <th>ተ.ቁ</th>
                        <th>ዓ/ምረት and ቀን</th>
                        <th>የፕሮጃክቱ ስም</th>
                        <th>የመሬቱ ስፋት</th>
                        <th>የመሬቱ  አይነት</th>
                        <th>የካሳው ሁኔታ</th>
                        <th>የምትክ  ሁኔታ</th>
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
                  <?php  } else {?>
                    <div>
                      <p>ምንም የማሬት ይዞታ አልተማዘገበም።</p>
                    </div>

                    <?php } ?>

                </div>
                <!-- /.col -->
              </div>

                      <hr>
              <div class="row">
                <!-- accepted payments column -->
               
                <!-- /.col -->
                <div class="col-12">
                  <p class="lead" style="font-weight:bold;">የኣርሶኣደሩ የቤተሰብ መረጃ</p>
                  <?php 
                     $fa = $_GET['cid'];
                     $qsv=mysqli_query($con,"select * from farmerfamilydb where farmers_id='$fa'");
                     $cta = mysqli_num_rows($qsv);
                     if($cta > 0){
                        ?>
                  <div class="table-responsive table-border">
                  <table class="table" id="farmers">
                      <tr>
                      <th>ተ.ቁ</th>
                        <th>ሙሉ ስም</th>
                        <th>RelationShip</th>
                        <th>ጾታ</th>
                        <th>እድሜ</th>
                        <th>የትምህርት ደረጃ</th>
                        <th>የመኖሪያ አድራሻ</th>
                        <th>የአካል ጉዳት</th>
                        <th>ስራ ያለው</th>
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
                  <?php  } else {?>
                    <div>
                      <p>ምንም የተመዘገበ የኣርሶኣደር ቤተሰብ የለም።</p>
                    </div>

                    <?php } ?>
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
