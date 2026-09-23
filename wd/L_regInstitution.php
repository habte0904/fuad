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

        $required_fields = ['associationName', 'types', 'work_type', 'users', 'years', 'zone', 'phone'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $errormsg = "Some of fields are required!";
                break;
            }
        }
        if (empty($errormsg)) 
        {
                $companyName="INST";
                $associationName =$_POST['associationName'];
                // $finance = $_POST['finance'];
                $types = $_POST['types'];
                $workType = $_POST['work_type'];
                $workField = $_POST['work_field'];
                $totusers = $_POST['users'];
                $years = $_POST['years'];
                // $subcity = $_POST['subcity'];
                // $woreda = $_POST['woreda'];
                $zone = $_POST['zone'];
                $phone = $_POST['phone'];
                $diff = "LSI";
                
                $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                $ns=mysqli_fetch_array($st);

                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];
                $approval= 0;
                function generateUniqueUserID($companyName,$subc, $woredaID, $userID) {
                  return $companyName.$subc."0".$userID;
                }


               
                
         
                // Validate numeric fields
                if (!is_numeric($totusers)) {
                  $errormsg = "'በስራው የተሳተፉና የተጠቃሚዎች ብዛት' fields must be numbers!";
                }
    
                  // Validate text input (only letters) for 
                // if (!preg_match('/^[A-Za-z\u1200-\u137F]+$/u', $associationName)) {
                //     $errormsg = "  Invalid input for 'የተቋም ስም'. Please enter only letters (A-Z, a-z) and Amharic characters.";
                // }
                //   // Validate text input (only letters) for 
                // if (!preg_match('/^[A-Za-z\u1200-\u137F]+$/u', $workType)) {
                //   $errormsg = "  Invalid input for 'የተሳተፉበት የስራ ዘርፍ'. Please enter only letters (A-Z, a-z) and Amharic characters.";
                // }
 

                if (empty($errormsg))
                 {
                      $sql = mysqli_query($con, "SELECT * FROM  l_institution WHERE  institution_name = '$associationName' and woreda_id='$woreda_id'");
                      $count = mysqli_num_rows($sql);
                      if($count > 0){
                        $errormsg = "This Institution is already Registred at this woreda!";
                        }
                      else
                      {
                            $sql="INSERT INTO  l_institution (institution_name,institution_type,work_type,totusers,years, blocks,phones,subcity_id ,woreda_id,users_id) 
                                values('$associationName','$types','$workType','$totusers','$years','$zone','$phone','$subcity_id','$woreda_id','$uid')";

                            if ($con->query($sql) === TRUE)
                             {
                                 //take user id
                                 $last_inserted_id = $con->insert_id; 
                                 //woreda name
                                 $wid = mysqli_query($con,"SELECT * FROM l_institution WHERE id = '$last_inserted_id'");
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
                                 $update_sql = "UPDATE l_institution SET code = '$uniqueUserID' WHERE id = $last_inserted_id";
                                 
                                 if ($con->query($update_sql) === TRUE) {

                                     $successmsg="Successfully Registered. Unique ID: " . $uniqueUserID;
                                 } else {
                                     $errormsg= "Error updating! with Unique ID: " . $con->error;
                                 }
                              } 
                              else {
                                  $errormsg= "Error inserting new institution: " . $con->error;
                              }
                         }

                } //end of name checking
                
          }
          else{
            $errormsg= "All fields are required!";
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
  <title>ተቋም መረጃ</title>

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
  <style>
     .red {
            color: red;
        }
  </style>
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
            <h1>ተቋም መረጃ</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">ተቋም መረጃ</li>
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

                 <form action="L_regInstitution.php" method="POST">
                  <div class="card ">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                        ተቋም መረጃ
                        </a>
                      </h4>
                    </div>
                    <div id="collapseOne" class="collapse show" data-parent="#accordion">
                    <div class="card-body">
                      <div class="row">
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">የተቋም ስም <sup class="red">*</sup></label>
                            <input type="text" name="associationName" class="form-control" id="associationName" placeholder="">
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                         
                             <div class="col-md-4">
                            <div class="form-group" >
                            <label for="relationship_status">ተቋም ዓይነት <sup class="red">*</sup></label>
                            <select name="types" class="form-control select2bs4" style="width: 100%;" >
                            <option value="">--- </option>
                            <option value="የመንግስት">የመንግስት ተቋም</option>
                            <option value="መንግሥታዊ ያልሆነ">መንግሥታዊ ያልሆነ ተቋም</option>
                            <option value="የግል">የግል ተቋም</option>
                            </select>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">የተሳተፉበት የስራ ዘርፍ <sup class="red">*</sup></label>
                            <input type="text" name="work_type" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                      </div>
                      <div class="row"> 
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">በስራው የተሳተፉና የተጠቃሚዎች ብዛት <sup class="red">*</sup></label>
                            <input type="text" name="users" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div> 
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">ስራውን የጀመሩበት ዘመን <sup class="red">*</sup></label>
                            <input type="date" name="years" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                            <label for="associationName">ብሎክ <sup class="red">*</sup></label>
                            <input type="text" name="zone" class="form-control" id="associationName" placeholder="" >
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                       
                          
                          <div class="col-md-4">
                            <div class="form-group"  id="inputController4">
                                <label>የተወካዩ ስልክ ቁጥር <sup class="red">*</sup></label>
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