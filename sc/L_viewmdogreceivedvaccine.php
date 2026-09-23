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
    // Get current user subcity
    $uquery = mysqli_query($con, "SELECT workplace FROM users WHERE id='$uid'");
    $udata = mysqli_fetch_array($uquery);
    $subcity_id = $udata['workplace'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>የውሻ ክትባት (Subcity)</title>

  <!-- stylesheet -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">

   <!-- DataTables -->
  <link rel="stylesheet" href="../assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-buttons/css/buttons.bootstrap4.min.css">
  
  <style>
  tr:hover {background-image: linear-gradient(to right, #f0f9ff, #e0f2fe, #f0f9ff);}
  .table thead th { background-color: #008785; color: white; border: none; white-space: nowrap; }
 </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  <?php include("includes/header.php")?>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php")?>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">የውሻ ክትባት (Subcity View)</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">LD Data</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-lg-12 col-12">
            <div class="card card-outline card-info">
              <div class="card-header">
                <h3 class="card-title">All Dog Received Vaccine Records for this Subcity</h3>
              </div>
              <div class="card-body">
                <div class="table-responsive">
                <table id="example1" class="table table-bordered table-striped table-sm">
                  <thead>
                  <tr>
                    <th>No</th>
                    <th>ስም ዝርዝር</th>
                    <th>ወረዳ</th>
                    <th>ብሎክ</th>
                    <th>ፆታ</th>
                    <th>ዕድሜ</th>
                    <th>ሰልክ</th>
                    <th>አደረጃጀት</th>
                    <th>ባለቤት ያላቸው ውሾች (ብዛት)</th>
                    <th>የክትባት ዓይነት</th>
                    <th>የጎዳና ላይ ውሾች (ብዛት)</th>
                    <th>የክትባት ዓይነት</th>
                  </tr>
                  </thead>
                  <tbody>
                  <?php
                     $query=mysqli_query($con,"SELECT t.*, u.workplace, w.woredaname 
                                               FROM L_dog_received_vaccine t 
                                               JOIN users u ON t.users_id = u.id 
                                               LEFT JOIN woreda w ON u.woreda_id = w.id
                                               WHERE u.workplace = '$subcity_id' 
                                               ORDER BY t.id DESC");
                      $nm=0;
                      while($row=mysqli_fetch_array($query))
                      {
                        $nm++;
                        $farmers_id=$row['member_id'];
                        $status = $row['registered_status'];
                        $structure = $row['structure'];
                        
                        $fullname1 = ""; $gender1 = ""; $block = ""; $phone = ""; $birthDate = "";
                        
                        if($structure=="በግል"){
                            if ($status=="አርሶ አደር") {
                                $farmers = mysqli_query($con,"SELECT * FROM farmersdb WHERE reg_code_no = '$farmers_id'");
                                $w=mysqli_fetch_array($farmers);
                                $fullname1= $w['fullname']; $gender1 = $w['gender']; $birthDate = $w['birth_date']; $block = $w['c_seferi']; $phone = $w['c_phone_no'];
                            } elseif($status== "የአርሶ አደር ቤተሰብ") {
                                $farmers = mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE reg_code_no = '$farmers_id'");
                                $w=mysqli_fetch_array($farmers);
                                $fullname1= $w['fullname']; $gender1 = $w['gender']; $block = "--"; $birthDate = $w['birth_date']; $phone = "--";
                            } else {
                                $farmers = mysqli_query($con,"SELECT * FROM l_userinformation WHERE reg_code_no = '$farmers_id'");
                                $w=mysqli_fetch_array($farmers);
                                $fullname1= $w['fullname']; $gender1 = $w['gender']; $block = $w['blocks']; $birthDate = $w['birth_date']; $phone = $w['phone'];
                            }
                        } elseif ($structure=="በተቋም") {
                            $ass = mysqli_query($con,"SELECT * FROM l_institution WHERE code = '$farmers_id'");
                            $sw=mysqli_fetch_array($ass);
                            $fullname1= $sw['institution_name']; $gender1 = "--"; $birthDate = "--"; $block = $sw['blocks']; $phone = $sw['phones'];
                        } else {
                            $ass = mysqli_query($con,"SELECT * FROM l_association WHERE id = '$farmers_id'");
                            $sw=mysqli_fetch_array($ass);
                            $fullname1= $sw['association_name']; $gender1 = "--"; $birthDate = $sw['association_year']; $block = $sw['work_zone']; $phone = $sw['work_phone'];
                        }
                    ?>   
                  <tr>
                    <td><?php echo htmlentities($nm);?></td>
                    <td><?php echo htmlentities($fullname1);?></td>
                    <td><span class="badge badge-info"><?php echo htmlentities($row['woredaname']);?></span></td>
                    <td><?php echo htmlentities($block);?></td>
                    <td><?php echo htmlentities($gender1);?></td>
                    <td>
                      <?php
                        if($birthDate && $birthDate != "--") {
                            $years = (date('Y') - date('Y',strtotime($birthDate)));
                            echo htmlentities($years);
                        } else { echo "--"; }
                      ?>
                    </td>
                    <td><?php echo htmlentities($phone);?></td>
                    <td><?php echo htmlentities($row['structure']);?></td>
                    <td><?php echo htmlentities($row['owners_dg_quantity']);?></td>
                    <td><?php echo htmlentities($row['owners_vaccine_type']);?></td>
                    <td><?php echo htmlentities($row['street_dg_quantity']);?></td>
                    <td><?php echo htmlentities($row['street_vaccine_type']);?></td>
                  </tr>
                  <?php   }?>
                  </tbody>
                </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
  <?php include("includes/footer.php");?>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>

<!-- DataTables -->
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
    $("#example1").DataTable({
      "responsive": false, 
      "lengthChange": true, 
      "autoWidth": false,
      "scrollX": true,
      "buttons": ["copy", "csv", "excel", "pdf", "print", "colvis"]
    }).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
  });
</script>
</body>
</html>
<?php } ?>
