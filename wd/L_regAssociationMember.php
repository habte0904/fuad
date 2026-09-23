<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg="";
$successmsg = "";
$fillmessage="";
$uid=$_SESSION['id'];
$farmerss = $_GET['farmerUnique'] ?? '';
$farmerMessage = ""; 
$errorfarmerMessage="";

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
                
                $companyName = '';
                $abwork = '';
                $yearb = '';
                $age = 0;
                $reason = '';

                $familyname = '';
                $familyn1 = $con->real_escape_string($_POST['familyn1'] ?? '');
                $familyn2 = $con->real_escape_string($_POST['familyn2'] ?? '');
                $familyn3 = $con->real_escape_string($_POST['familyn3'] ?? '');
                $RegisteredStatus =$con->real_escape_string($_POST['RegisteredStatus'] ?? '');
                $association =$con->real_escape_string($_POST['association'] ?? '');
                $diff =$con->real_escape_string("LS");
               
              
               
                if ($RegisteredStatus=="የአርሶ አደር ቤተሰብ") {
                  $familyname=$familyn1;
                  $st = mysqli_query($con,"SELECT * FROM farmerfamilydb WHERE reg_code_no='$familyname'");
                  $ns=mysqli_fetch_array($st);
                  $companyName = $ns['reg_code_no'];
                  $abwork = $ns['able_to_work'];
                  $yearb = $ns['birth_date'];
                  $age = (date('Y') - date('Y',strtotime($yearb)));
                  $reason = $ns['unable_reason'];
                }
                if ($RegisteredStatus=="አርሶ አደር") {
                  $familyname=$familyn2;
                  $st = mysqli_query($con,"SELECT * FROM farmersdb WHERE reg_code_no='$familyname'");
                  $ns=mysqli_fetch_array($st);
                  $companyName = $ns['reg_code_no'];
                  $abwork = $ns['able_to_work'];
                  $yearb = $ns['birth_date'];
                  $age = (date('Y') - date('Y',strtotime($yearb)));
                  $reason = $ns['unable_reason'];
                }
                if ($RegisteredStatus=="LS") {
                  $familyname=$familyn3;
                  $st = mysqli_query($con,"SELECT * FROM l_userinformation WHERE reg_code_no='$familyname'");
                  $ns=mysqli_fetch_array($st);
                  $companyName = $ns['reg_code_no'];
                  
                }
               


               


                if (isset($familyname) && !empty($familyname) && isset($association) && !empty($association)  ) {
                      $sql = mysqli_query($con, "SELECT * FROM l_associationmember WHERE member_id = '$familyname' and registered_status='$RegisteredStatus'");
                      $count = mysqli_num_rows($sql);
                      if($count > 0){
                        $errormsg = "He/she is a member of another Association!";
                        }
                      else{
                        
                             
                                    // Function to generate a unique Farmer ID 
                                        function generateUniqueUserID($companyName,$memberid) {
                                          return $companyName ."".$memberid;
                                        }

                                    $sql="INSERT INTO l_associationmember (assoc_id,member_id,registered_status,woreda_id,subcity_id,users_id) 
                                      values('$association','$familyname','$RegisteredStatus','$woreda_id','$subcity_id','$uid')";
                                    
                                    if ($con->query($sql) === TRUE) {
                                          //take user id
                                          $last_inserted_id = $con->insert_id; 

                                          // call a function generate unique id
                                          $uniqueUserID = generateUniqueUserID($companyName,$last_inserted_id); 
                                          $update_sql = "UPDATE l_associationmember SET code = '$uniqueUserID' WHERE id = $last_inserted_id";
                                          
                                          if ($con->query($update_sql) === TRUE) {

                                              $successmsg="Successfully Added. member ID: " . $uniqueUserID;
                                          } else {
                                              $errormsg= "Error updating! Member data with Unique ID: " . $con->error;
                                          }
                                  } else {
                                      $errormsg= "Error inserting Member Data: " . $con->error;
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
  <title>Association Member</title>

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
            <h1>Association Member Form</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Member Form</li>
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
                <form action="L_regAssociationMember.php" method="POST">
                      <div class="card ">
                        <div class="card-header">
                          <h4 class="card-title w-100">
                            <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                            Association Member
                            </a>
                          </h4>
                        </div>
                        <div id="collapseOne" class="collapse show" data-parent="#accordion">
                        <div class="card-body">
                          <div class="row">
                          <div class="col-md-4">
                                <div class="form-group" >
                                <label for="relationship_status">Subscribers status / የተመዝገቢዎች ሁኔታ</label>
                                <select name="RegisteredStatus" id="status" class="form-control select2bs4" style="width: 100%;" onchange="abWork()">
                                <option >Choose</option>
                                <option value="LS">Registered here</option>
                                <option value="አርሶ አደር">አርሶ አደር</option>
                                <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option>
                                </select>
                                </div>
                             </div>
                             <div class="col-md-4">
                             <div class="form-group" id="defl">
                                <label for="relationship_status">Registered here</label>
                                <select name="familyn3" class="form-control select2bs4" style="width: 100%;" >
                                <option >Choose</option>
                                <?php
                                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                $nss=mysqli_fetch_array($sts);
                                $woreda = $nss['woreda_id'];
                                    $quey=mysqli_query($con,"select * from l_userinformation where  woreda_id='$woreda' order by id DESC ");
                                    while($rows=mysqli_fetch_array($quey)){
                                    ?>   
                                <option value="<?php echo htmlentities($rows['reg_code_no']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                <?php } ?>

                                </select>
                                </select>
                               </div>
                            

                             
                             

                                <div class="form-group"  id="farmer" style="display:none;">
                                <label for="relationship_status">አርሶ አደር ስም</label>
                                <select name="familyn2" class="form-control select2bs4" style="width: 100%;" id="farmer2" >
                                <option >Choose---</option>
                                <?php
                                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                $nss=mysqli_fetch_array($sts);
                                $woreda = $nss['woreda_id'];
                                $able="able to work";
                                $farmerStatus="live";
                                    $quey=mysqli_query($con,"select * from farmersdb where  woreda_id='$woreda' and farmerStatus='$farmerStatus' order by id DESC ");
                                    while($rows=mysqli_fetch_array($quey)){
                                    ?>   
                                <option value="<?php echo htmlentities($rows['reg_code_no']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                <?php } ?>

                                </select>
                              </div>

                              <div class="form-group" style="display:none;" id="family">
                                <label for="relationship_status">የአርሶ አደር ቤተሰብ ስም</label>
                                <select name="familyn1" class="form-control select2bs4" style="width: 100%;"   >
                                <option >Choose---</option>
                                <?php
                                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                $nss=mysqli_fetch_array($sts);
                                $woreda = $nss['woreda_id'];
                                    $qu=mysqli_query($con,"select * from farmerfamilydb where  woreda_id='$woreda'  order by id DESC ");
                                    while($rws=mysqli_fetch_array($qu)){
                                    ?>   
                                <option value="<?php echo htmlentities($rws['reg_code_no']);?>"><?php echo htmlentities($rws['fullname']);?></option>
                                <?php } ?>

                                </select>
                              </div>
                             </div>
                            
                             <div class="col-md-4">
                                <div class="form-group" >
                                <label for="relationship_status">የተደረጃበት ማህበር</label>
                                <select name="association" class="form-control select2bs4" style="width: 100%;" required>
                                <option>choose---</option>
                                <?php
                                          $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                          $nss=mysqli_fetch_array($sts);
                                          $woreda = $nss['woreda_id'];
                                          $diff="LS";
                                              $quey=mysqli_query($con,"select * from l_association where  woreda_id='$woreda' order by id DESC ");
                                              while($rows=mysqli_fetch_array($quey)){
                                              ?>   
                                          <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['code']);?>: <?php echo htmlentities($rows['association_name']);?></option>
                                          <?php } ?>
                                </select>
                                </div>
                             </div>
                             
                          </div>
                          <div class="row">
                          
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


var orgID = document.getElementById('organization').value;  //id

fectch





</script>
</body>
</html>
<?php } ?>