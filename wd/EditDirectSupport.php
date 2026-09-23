<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg = "";
$successmsg = "";
$fillmessage = "";
$uid=$_SESSION['id'];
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
                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];

                $farmer;
                $familyn1 = $_POST['familyn1'];
                $familyn2 = $_POST['familyn2'];
                $RegisteredStatus ="አርሶ አደር";
                $basic =$_POST['basic'];
                $accommodation =$_POST['accommodation'];
                $month =$_POST['totalmonth'];
                $account =$_POST['account'];
                $companyName = "DS";

                
                  $farmer=$familyn2;
                  $st = mysqli_query($con,"SELECT * FROM farmersdb WHERE id='$farmer'");
                  $ns=mysqli_fetch_array($st);
                  //$companyName = $ns['reg_code_no'];
                  $abwork = $ns['able_to_work'];
                  $yearb = $ns['birth_date'];
                  $age = (date('Y') - date('Y',strtotime($yearb)));
                  $reason = $ns['unable_reason'];
             
               
                


               


                if (isset($farmer) && !empty($farmer) && isset($basic) && !empty($basic) ) 
                {
                      
                      
                          $sq = mysqli_query($con, "SELECT * FROM direct_support WHERE account_no = '$account'");
                          $ac = mysqli_num_rows($sq);
                          
                                          $sql="UPDATE direct_support SET farmer_id='$farmer', basic_consumption='$basic', accommodation='$accommodation' ,total_month='$month', account_no='$account' where id='$dataID'";
                                          
                                        if ($con->query($sql) === TRUE) {
                                            $successmsg="Successfully Updated!!";
                                                
                                        } else {
                                            $errormsg= "Error Updating ".$con->error;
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
  <title>Direct Support</title>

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
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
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
            <h1>Direct Support Form</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Direct Support</li>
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
                <form action="EditDirectSupport.php?cid=<?php echo $dataID;?>" method="POST">
                <?php
                     
                     $query=mysqli_query($con,"select * from direct_support where id='$dataID'");
                      $nm=0;
                      while($row=mysqli_fetch_array($query))
                      {
                      $nm=$nm+1 ;
                     
                    ?>  
                      <div class="card ">
                        <div class="card-header">
                          <h4 class="card-title w-100">
                            <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                            Direct Support 
                            </a>
                          </h4>
                        </div>
                        <div id="collapseOne" class="collapse show" data-parent="#accordion">
                        <div class="card-body">
                          <div class="row">
                          
                             <div class="col-md-4">
                                <div class="form-group"  id="farmer">
                                <label for="relationship_status">የአርሶ አደር ስም</label>
                                <select name="familyn2" class="form-control select2bs4" style="width: 100%;" id="farmer2" >
                                <?php
                                 $frm = $row['farmer_id'];
                                 $quey=mysqli_query($con,"select * from farmersdb where id='$frm'");
                                    while($rows=mysqli_fetch_array($quey)){
                                    ?>   
                                  <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                <?php } ?>
                                <?php
                                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                $nss=mysqli_fetch_array($sts);
                                $woreda = $nss['woreda_id'];
                                $able="unable to work";
                                $income="ምንም ገቢ የለላቸዉ ";
                                $farmerStatus="live";
                                
                                    $quey=mysqli_query($con,"select * from farmersdb where woreda_id='$woreda' and income='$income' and  able_to_work='$able' and farmerStatus='$farmerStatus' order by id DESC ");
                                    while($rows=mysqli_fetch_array($quey)){
                                    ?>   
                                  <option value="<?php echo htmlentities($rows['id']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                <?php } ?>

                                </select>
                              </div>
                             </div>
                            
                            
                             <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>Basic consumption Per-month</label>
                                    <div class="input-group">
                                        <input type="number" name="basic" class="form-control"  data-mask value="<?php echo htmlentities($row['basic_consumption']);?>">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                             </div>
                             <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>Accommodation Per-month</label>
                                    <div class="input-group">
                                        <input type="number" name="accommodation" class="form-control"  data-mask value="<?php echo htmlentities($row['accommodation']);?>">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                            </div>


                          </div>
                          <div class="row">
                          
                          <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>Total Month support given</label>
                                    <div class="input-group">
                                        <input type="number" name="totalmonth" class="form-control"  data-mask value="<?php echo htmlentities($row['total_month']);?>">
                                    </div>
                                    <!-- /.input group -->
                                </div>
                            </div>
                             <div class="col-md-4">
                                <div class="form-group"  id="inputController4">
                                    <label>Account Number</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-bank" style="color:green"></i></span>
                                        </div>
                                        <input type="text" name="account" class="form-control" data-inputmask='"mask": "99999-9999-9999"' data-mask value="<?php echo htmlentities($row['account_no']);?>">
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
                      <?php   }?>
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


</script>
</body>
</html>
<?php } ?>