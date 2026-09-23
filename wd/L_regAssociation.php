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
                $companyName="LS";
                $associationName =$_POST['associationName'];
                $year =$_POST['year'];
                // $finance = $_POST['finance'];
                $workType = $_POST['work_type'];
                $workField = $_POST['work_field'];
                // $subcity = $_POST['subcity'];
                // $woreda = $_POST['woreda'];
                $zone = $_POST['zone'];
                $phone = $_POST['phone'];
                $diff = "LS";
                
                $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                $ns=mysqli_fetch_array($st);

                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];
                $approval= 0;
                function generateUniqueUserID($companyName,$subc, $woredaID, $userID) {
                  return $companyName.$subc."0".$userID;
                }
 

                if (isset($associationName) && !empty($associationName) )
                 {
                      $sql = mysqli_query($con, "SELECT * FROM  l_association WHERE  association_name = '$associationName' and woreda_id='$woreda_id'");
                      $count = mysqli_num_rows($sql);
                      if($count > 0){
                        $errormsg = "This Association is already Registred at this woreda!";
                        }
                      else
                      {
                            $sql="INSERT INTO  l_association (association_name,association_year, work_type, work_field, work_zone,work_phone,subcity_id ,woreda_id,user_id) 
                                values('$associationName','$year','$workType','$workField','$zone','$phone','$subcity_id','$woreda_id','$uid')";

                            if ($con->query($sql) === TRUE)
                             {
                                 //take user id
                                 $last_inserted_id = $con->insert_id; 
                                 //woreda name
                                 $wid = mysqli_query($con,"SELECT * FROM l_association WHERE id = '$last_inserted_id'");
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
                                 $update_sql = "UPDATE l_association SET code = '$uniqueUserID' WHERE id = $last_inserted_id";
                                 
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
  <title>AAFUAMIS | Farmer form </title>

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
 
  <?php include("includes/header.php");?>
  <!-- Main Sidebar Container -->
 <?php include("includes/sidebar.php");?>

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1>Association Form</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Association Form</li>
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
                        <b>Well done!</b> <?php echo htmlentities($successmsg);?>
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

                 <form action="L_regAssociation.php" method="POST">
                  <div class="card ">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                        Association Registration
                        </a>
                      </h4>
                    </div>
                    <div id="collapseOne" class="collapse show" data-parent="#accordion">
                    <div class="card-body">
                      <div class="row">
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">Association Name / የማህበሩ ስም</label>
                            <input type="text" name="associationName" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group" id="inputC2">
                            <label for="yearInput">Association organized Year </label>
                            <input type="number" name="year" id="yearInput" min="1900" max="2100" class="form-control" placeholder="">
                            </div>
                          </div>
                          <!-- <div class="col-md-4">
                                <div class="form-group" >
                                <label for="relationship_status">Finance / ፋይናንስ </label>
                                <select name="finance" class="form-control select2bs4" style="width: 100%;">
                                <option disabled>Choose --- </option>
                                <option value="የስራ ዕድል በግል ይዞታ በፋይናንስ"> የስራ ዕድል በግል ይዞታ በፋይናንስ </option>
                                <option value="የስራ ዕድል በአካባቢ በግል ይዞታ ያለፋይናንስ"> የስራ ዕድል በአካባቢ በግል ይዞታ ያለፋይናንስ </option>
                                <option value="ሼድ በፋይናንስ">ሼድ በፋይናንስ</option>
                                <option value="ሼድ ያለፋይናንስ">ሼድ ያለፋይናንስ</option>
                                <option value="ሱቅ">ሱቅ</option>
                                </select>
                                </div>
                             </div> -->

                             <div class="col-md-4">
                            <div class="form-group" >
                            <label for="relationship_status">Work Type / የስራ ዘርፍ</label>
                            <select name="work_type" class="form-control select2bs4" style="width: 100%;">
                            <option >Choose --- </option>
                            <option value="ከተማ ግብርና">ከተማ ግብርና </option>
                            </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">  
                         
                          
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">Work Field / የስራ መስክ</label>
                            <input type="text" name="work_field" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">Zone / ቀጠና</label>
                            <input type="text" name="zone" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group"  id="inputController4">
                                <label>Phone Number / ስልክ</label>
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