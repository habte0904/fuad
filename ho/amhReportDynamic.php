
<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errors="";
$succes = "";
$uid=$_SESSION['id']; 
$sql="";
if(strlen($_SESSION['hoadmin'])==0)
  { 
    header('location:../index.php');
}
else {
     
  if (!isset($_POST['submit'])) {
    $sql = "select * from farmersdb";
  }
  if(isset($_POST['submit']))
  {

    $uid=$_SESSION['id'];
    $databasename =$_POST['level'];
    $start =$_POST['start'];
    $end =$_POST['ends'];
    $regLevel =$_POST['reglevels'];
    $colles=$_POST['colleges'];

    $subcity =  $_POST['subcity'];
    $gender =  $_POST['gender'];
    $ableWork =  $_POST['ableWork'];

      // =========================
      // ==== Subcity ============
      // =========================
      
    
      if (!empty($subcity) && !empty($ableWork) && empty($gender)) {
        $sql = "select * FROM farmersdb where subcity_id = '$subcity' and able_to_work = '$ableWork'";
        $succes ="Report Generated successfully!";
      }
      elseif (!empty($subcity) && !empty($gender)) {
        $sql = "select * FROM farmersdb where subcity_id = '$subcity' and gender = '$gender'";
        $succes ="Report Generated successfully!";
      }
      elseif (!empty($subcity) && !empty($ableWork)) {
        $sql = "select * FROM farmersdb where subcity_id = '$subcity' and able_to_work = '$ableWork'";
        $succes ="Report Generated successfully!";
      }
      elseif (!empty($subcity)) {
        $sql = "select * FROM farmersdb where subcity_id = '$subcity'";
        $succes ="Report Generated successfully!";
      }
   
    
      // =========================
      // ==== gender ============
      // =========================
     

      elseif (!empty($gender) && !empty($ableWork)) {
        $sql = "select * FROM farmersdb where gender = '$gender' and able_to_work = '$ableWork'";
        $succes ="Report Generated successfully!";
      }

      elseif (!empty($gender)) {
        $sql = "select * FROM farmersdb where gender = '$gender'";
        $succes ="Report Generated successfully!";
      }


      // =========================
      // ==== able to Work =======
      // =========================
       if (!empty($ableWork)) {
         $sql = "select * FROM farmersdb where able_to_work = '$ableWork'";
       }

      else {
        $errors="There is select data problem! please check again!";
      }

       
  }

     
    
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ሪፖርት | ዳይናሚክ ሪፖርት</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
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
        <a href="amhReportDynamic.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="ReportDynamic.php" class="dropdown-item active">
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

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <section class="content-header">
     
    </section>
    <section class="content">
        <div class="container-fluid">

        <div class="card ">
            <div class="card-body">
              <form class="form-horizontal style-form" method="post" name="complaint" enctype="multipart/form-data">

                <!-- First row -->
                  <div class="row">
                      <div class="col-md-12">
                          <div class="row">
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="subcity">ክ/ከተማ:</label>
                                      <select class="select2" name="subcity"  style="width: 100%;" id="subcity"  onchange="subcity()">
                                        <option>ምረጥ</option>
                                         <?php
                                          $query=mysqli_query($con,"select * from subcity ");
                                            $nm=0;
                                            while($row=mysqli_fetch_array($query))
                                            {
                                            $nm=$nm+1 ;
                                          ?>    
                                          <option value="<?php echo htmlentities($row['id']);?>"><?php echo htmlentities($row['subcityname']);?></option>

                                          <?php   }?>
                                      </select>
                                  </div>
                              </div>
                             
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="gender">ጾታ:</label>
                                      <select class="select2" name="gender" id="gender" style="width: 100%;">
                                          <option>ምረጥ</option>
                                          <option value="male">ወንድ</option>
                                          <option value="female">ሴት</option>
                                      </select>
                                  </div>
                              </div>
                              <div class="col-3">
                                  <div class="form-group">
                                  <label for="educationlevel">የትምህርት ደረጃ:</label>
                                  <select class="select2" name="educationlevel" id="educationlevel" style="width: 100%;">
                                      <option>ምረጥ</option>
                                      <option value="Preschool/Kindergarten">ቅድመ አንደኛ ደረጃ/Kindergarten</option>
                                      <option value="Primary Education">አንደኛ ደረጃ</option>
                                      <option value="Secondary Education">ሁለተኛ ደረጃ </option>
                                      <option value="Higher Education">ከፍተኛ የት/ም ደረጃ</option>
                                      <option value="Vocational Education">የሙያ ትምህርት </option>
                                      <option value="Technical Education">Technical Education </option>
                                      <option value="Online Education">Online Education </option>
                                      <option value="Adult Education">Adult Education </option>
                                      <option value="Special Education">Special Education </option>
                                      <option value="Bachelor's Degree"> የመጀመሪያ ድግሪ</option>
                                      <option value="Master's Degree">ሁለተኛ ድግሪ </option>
                                      <option value="Doctoral Degree (Ph.D.)">የዶክትሬት ድግሪ (Ph.D.) </option>

                                  </select>
                                  </div>
                              </div>
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="years">ዓ/ም:</label>
                                      <select class="select2" name="years" id="years" style="width: 100%;">
                                          <option selected>ASC</option>
                                          <option>DESC</option>
                                      </select>
                                  </div>
                              </div>
                          </div>
                          
                      </div>
                  </div>

                  <!-- Second row -->
                  <div class="row">
                      <div class="col-md-12">
                          <div class="row">
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="ablework">የመስራት ሁኔታ:</label>
                                      <select class="select2" name="ableWork" id="ablework" style="width: 100%;">
                                          <option>Choose</option>
                                          <option value="able to work">መስራት የሚችል</option>
                                          <option value="unable to work">መስራት የማይችል</option>
                                          
                                      </select>
                                  </div>
                              </div>
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="reason">የማይችልበት ምክንያት:</label>
                                      <select class="select2" name="reason" id="reason" style="width: 100%;">
                                      <option selected="selected" value="">የለም</option>
                                      <option value="Age">እድሜ</option>
                                      <option value="Health">ጤና</option>
                                      <option value="Disability">አካል ጉዳት</option>
                                      </select>
                                  </div>
                              </div>
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="disability">አካል ጉዳት:</label>
                                      <select class="select2" name="disability" id="disability" style="width: 100%;">
                                          <option selected>ASC</option>
                                          <option>DESC</option>
                                      </select>
                                  </div>
                              </div>
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="work">ስረ ያለዉ Work:</label>
                                      <select class="select2" name="work" id="work" style="width: 100%;">
                                          <option selected>Title</option>
                                          <option>ቀን</option>
                                      </select>
                                  </div>
                              </div>
                          </div>
                          
                      </div>
                  </div>

                  <!-- Third row -->
                  <div class="row">
                      <div class="col-md-12">
                          <div class="row">
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="workfield">ሊሰማሩበት የፈለጉት የስራ ዘርፍ:</label>
                                      <select class="select2" name="workfield" id="workfield"  style="width: 100%;">
                                      
                                          <option>መረጥ</option>
                                          <option>ምሰል</option>
                                          <option>ቪድዮ</option>
                                      </select>
                                  </div>
                              </div>
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="jobstatus">የስራ ሁኔታ:</label>
                                      <select class="select2" name="jobstatus" id="jobstatus" style="width: 100%;">
                                          <option selected>ASC</option>
                                          <option>DESC</option>
                                      </select>
                                  </div>
                              </div>
                             
                              <div class="col-3">
                                  <div class="form-group">
                                      <label for="woreda">ወረዳ:</label>
                                      <select class="select2" style="width: 100%;" name="woreda" id="woreda">
                                      <option>ምረጥ</option>
                                      <?php
                                          $query=mysqli_query($con,"select * from woreda ");
                                            $nm=0;
                                            while($row=mysqli_fetch_array($query))
                                            {
                                            $nm=$nm+1 ;
                                          ?>    
                                          <option value="<?php echo htmlentities($row['id']);?>"><?php echo htmlentities($row['woredaname']);?></option>

                                          <?php   }?>
                                      </select>
                                  </div>
                              </div>
                              
                          </div>
                          
                      </div>
                  </div>

                  <!-- Forth row -->
                  <div class="row">
                      <div class="col-4"></div>
                      <div class="col-4">
                        <div class="form-group">
                        <input type="submit" name="submit" class="btn btn-primary" >   
                        </div>
                      </div>
                      <div class="col-4"></div>
                  </div>
                </form>
              </div>
            </div>



            <div class="row mt-3">
              <div class="col-md-12">
              
              <div class="card">
              <?php if($succes)
                        {?>
                         <div class="card card-success">
                          <div class="card-header ">
                            <h3 class="card-title">
                        <b>ተሳክቷል!</b> <?php echo htmlentities($succes);?>
                        </h3>
                        
                          </div>
                        <?php }?>

                        <?php if($errors)
                        {?>
                         <div class="card card-danger">
                          <div class="card-header ">
                            <h3 class="card-title">
                        <b></b> </b> <?php echo htmlentities($errors);?>
                        </h3>
                          </div>
                        <?php } 
                        ?>

                <div class="card-body">
                    <table id="example1" class="display table-bordered ">
                      <thead>
                      <tr>
                        <th style="background:#FE5011; color:white;" scope="col">ተ.ቁ</th>
                        <th style="background:#FE5011; color:white;" scope="col">ክ/ከተማ</th>
                        <th style="background:#FE5011; color:white;" scope="col">የምዝገባ ኮድ</th>
                        <th style="background:#FE5011; color:white;" scope="col">ሙሉ ስም</th>
                        <th style="background:#FE5011; color:white;" scope="col">ጾታ</th>
                        <th style="background:#FE5011; color:white;" scope="col">እድሜ</th>
                        <th style="background:#FE5011; color:white;" scope="col">የትምህርት ደረጃ</th>
                        <th style="background:#FE5011; color:white;" scope="col">የመስራት ሁኔታ</th>
                        <th style="background:#FE5011; color:white;" scope="col">የስራ ሁኔታ</th>
                        
                      </tr>
                      </thead>
                      <tbody>
                        <?php
                        if (!isset($_POST['submit'])) {
                          $nm=0;
                          $result = mysqli_query($con, $sql);
                          if(mysqli_num_rows($result) > 0){
                            while ($row = mysqli_fetch_array($result)) {
                              $nm=$nm+1 ;
                              ?>
                               <tr>
                               <td><?php echo htmlentities($nm);?></td>
                                <td>
                                  <?php
                                   $sb_id = $row['subcity_id'];
                                    $query=mysqli_query($con,"select * from subcity where id = '$sb_id'");
                                     
                                     while($rows=mysqli_fetch_array($query))
                                     {
                                     
                                   ?>    
                                   <?php echo htmlentities($rows['subcityname']);
                                     }
                                   ?>
                                </td>
                                <td><?php echo htmlentities($row['reg_code_no']);?></td>
                                <td><?php echo htmlentities($row['fullname']);?></td>
                                <td><?php echo htmlentities($row['gender']);?></td>
                                <td>
                                  <?php
                                    $birthDate = $row['birth_date'];
                                    $years= (date('Y') - date('Y',strtotime($birthDate)));
                                    echo htmlentities($years);
                                  ?>
                                </td>
                                <td><?php echo htmlentities($row['education_level']);?></td>
                                <td><?php echo htmlentities($row['able_to_work']);?></td>
                                </tr>

                                <?php
                            }
                          }
                        }
                       
                         if(isset($_POST['submit']))
                          {
                            $nms=0;
                            $result = mysqli_query($con, $sql);
                            if(mysqli_num_rows($result) > 0){
                              while ($row = mysqli_fetch_array($result)) 
                              {
                                $nms=$nms+1;
                                ?>
                                 <tr>
                                 <td><?php echo htmlentities($nms);?></td>
                                  <td>
                                    <?php
                                     $sb_id = $row['subcity_id'];
                                     $query=mysqli_query($con,"select * from subcity where id = '$sb_id'");
                                       $nm=0;
                                       while($rowa=mysqli_fetch_array($query))
                                       {
                                       $nm=$nm+1 ;
                                     ?>    
                                     <?php echo htmlentities($rowa['subcityname']);
                                       }
                                     ?>
                                  </td>
                                  <td><?php echo htmlentities($row['reg_code_no']);?></td>
                                  <td><?php echo htmlentities($row['fullname']);?></td>
                                  <td><?php echo htmlentities($row['gender']);?></td>
                                  <td>
                                    <?php
                                      $birthDate = $row['birth_date'];
                                      $years= (date('Y') - date('Y',strtotime($birthDate)));
                                      echo htmlentities($years);
                                    ?>
                                  </td>
                                  <td><?php echo htmlentities($row['nation']);?></td>
                                  <td><?php echo htmlentities($row['education_level']);?></td>
                                  <td><?php echo htmlentities($row['able_to_work']);?></td>
                                  </tr>

                                  <?php
                              }
                            }
                          }
                                                    
                        ?>
                      </tbody>
                    </table>    
                  </div>
                </div>


                </div>
            </div>
        </div>
    </section>
  </div>

  <?php include("includes/footer.php");?>

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/select2/js/select2.full.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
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

<script>

    $(function () {
      $('.select2').select2()
    });
</script>
<script>
  $(function () {
    $("#example1").DataTable({
      "responsive": true, "lengthChange": false, "autoWidth": false,
      "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#example1_wrapper .col-md-12:eq(0)');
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
<script type="text/javascript"> 
    $('#example').DataTable( {
        dom: 'Bfrtip',
        lengthMenu: [
            [ 5,10, 25, 50, -1 ],
            [ '5 rows','10 rows', '25 rows', '50 rows', 'Show all' ]
        ],
        buttons: [
            'copy', 'csv', 'excel', 'pdf', 'print',"colvis",'pageLength', 
        ],
        
    } );
    </script> 
<script>
  function subcity(){
    var subcityvalue = document.getElementById("subcity").value;
    var woredas = document.getElementById("woreda");
    
    // Perform actions based on the selected value
    if (subcityvalue != "all") {
      woredas.style.display = 'none';
    }else {
      woredas.style.display = 'block';
    }

}
</script>
</body>
</html>

<?php }?>