<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errormsg="";
$successmsg = "";
$fillmessage="";
$uid=$_SESSION['id'];
$conlot = $_GET['cid'];


if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
  }
else {

      if(isset($_POST['update']))
      {

      

               

                $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                $ns=mysqli_fetch_array($st);
                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];
                
                
                
                $familyname;
                $familyn1 = $_POST['familyn1'];
                $familyn2 = $_POST['familyn2'];
                $RegisteredStatus =$_GET['status'];
                $SEQUENCE_NUMBER =$_POST['SEQUENCE_NUMBER'];
                $specialtreatment =$_POST['specialtreatment'];
                $housetype =$_POST['housetype'];
                $housenumber =$_POST['housenumber'];
                $floornumber =$_POST['floornumber'];
                $buildingname =$_POST['buildingname'];
                $sitename =$_POST['sitename'];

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

                if (isset($familyname) && !empty($familyname)) {
                            if($age > 18)
                            {
                                  
                                 
                                 $sql="UPDATE condominium_lot SET FARMER_ID ='$familyname',SEQUENCE_NUMBER='$SEQUENCE_NUMBER', SPECIAL_TREATMENT='$specialtreatment',HOUSE_TYPE='$housetype',HOUSE_NUMBER='$housenumber',FLOOR_NUMBER='$floornumber',BUILDING_NAME='$buildingname',SITE_NAME='$sitename'  WHERE id ='$conlot'";
                            
                                   if ($con->query($sql) === TRUE) {
                                            $successmsg="Successfully Registered.";
                                    
                                    } else {
                                        $errormsg= "Error inserting Data: " . $con->error;
                                    }
                                
                            }else {
                                $errormsg ="He/she is below 18 age!";
                            }
                       

                    } //end of name checking
                    else{
                      $errormsg= "Please inserting valid Data:";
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
  <title>FUA | Condominium Lot  </title>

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
            <h1>የጋራ መኖሪያ ቤት እጣ የወጣላቸው</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Form</li>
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

                <?php
                     $query=mysqli_query($con,"select * from condominium_lot where id='$conlot'");
                     
                      while($row=mysqli_fetch_array($query))
                      {
                     
                    ?>   
                 <form action="EditCondominiumLot.php?cid=<?php echo $conlot;?>&&status=<?php echo htmlentities($row['registered_status']);?>" method="POST">
                   <!-- ===============================================-->
                  <!-- ========= Register Farmer family      =========-->
                  <!-- ===============================================-->
               
                  <div class="card" style="display:block" id="card0">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                        Condominium Lot Form
                        </a>
                      </h4>
                    </div>
                    <div id="collapseOne" class="collapse show" data-parent="#accordion">
                    <div class="card-body">
                      
                      <div class="row">
                      <div class="col-md-4">
                             
                            <?php 
                            $status = $row['registered_status'];
                            if ($status=="አርሶ አደር") {
                              # code...
                           ?>
                                <div class="form-group"  >
                                <label for="relationship_status">አርሶ አደር ስም</label>
                                <select name="familyn2" class="form-control select2bs4" style="width: 100%;" id="farmer2" >
                                <?php 
                                $FARMER_ID = $row['FARMER_ID'];
                                $quey=mysqli_query($con,"select * from farmersdb where reg_code_no='$FARMER_ID' order by id DESC ");
                                while($rows=mysqli_fetch_array($quey)){
                                ?>   
                                <option value="<?php echo htmlentities($rows['reg_code_no']);?>"><?php echo htmlentities($rows['fullname']);?></option>
                                <?php } ?>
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
                              </div>

                              <?php  } if ($status== "የአርሶ አደር ቤተሰብ") {
                              # code...
                            ?>
                              <div class="form-group" >
                                <label for="relationship_status">የአርሶ አደር ቤተሰብ ስም</label>
                                <select name="familyn1" class="form-control select2bs4" style="width: 100%;"   >
                                <?php
                                
                                    $FARMER_ID = $row['FARMER_ID'];
                                    $qu=mysqli_query($con,"select * from farmerfamilydb where  reg_code_no='$FARMER_ID' order by id DESC ");
                                    while($rws=mysqli_fetch_array($qu)){
                                    ?>   
                                <option value="<?php echo htmlentities($rws['reg_code_no']);?>"><?php echo htmlentities($rws['fullname']);?></option>
                                <?php } ?>

                                <?php
                                $sts = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                                $nss=mysqli_fetch_array($sts);
                                $woreda = $nss['woreda_id'];
                                    $qu=mysqli_query($con,"select * from farmerfamilydb where  woreda_id='$woreda' order by id DESC ");
                                    while($rws=mysqli_fetch_array($qu)){
                                    ?>   
                                <option value="<?php echo htmlentities($rws['reg_code_no']);?>"><?php echo htmlentities($rws['fullname']);?></option>
                                <?php } ?>

                                </select>
                              </div>
                             </div>
                            <?php } ?>
                           

                          <div class="col-md-4">
                            <div class="form-group">
                              <label>SEQUENCE NUMBER</label>
                              <input type="text" name="SEQUENCE_NUMBER" class="form-control" id="residential_address" value="<?php echo htmlentities($row['SEQUENCE_NUMBER']);?>">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group">
                              <label>SPECIAL TREATMENT</label>
                              <input type="text" name="specialtreatment" class="form-control" id="residential_address" value="<?php echo htmlentities($row['SPECIAL_TREATMENT']);?>">
                            </div>
                          </div>
                          
                      </div>
                      
                      <div class="row">
                       
                      <div class="col-md-4">
                            <div class="form-group" >
                            <label for="birthDate">HOUSE TYPE</label>
                            <input type="text" name="housetype" class="form-control" id="housetype" value="<?php echo htmlentities($row['HOUSE_TYPE']);?>">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">HOUSE NUMBER</label>
                            <input type="text" name="housenumber" class="form-control" id="housenumber" value="<?php echo htmlentities($row['HOUSE_NUMBER']);?>">
                            </div>
                          </div>
                          
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">FLOOR NUMBER</label>
                            <input type="text" name="floornumber" class="form-control" id="floornumber" value="<?php echo htmlentities($row['FLOOR_NUMBER']);?>">
                            </div>
                          </div>
                          
                      </div>
                      <div class="row">
                      <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">BUILDING NAME</label>
                            <input type="text" name="buildingname" class="form-control" id="buildingname" value="<?php echo htmlentities($row['BUILDING_NAME']);?>">
                            </div>
                          </div>
                          <div class="col-md-4">
                            <div class="form-group" >
                            <label for="residential_address">SITE NAME</label>
                            <input type="text" name="sitename" class="form-control" id="sitename" value="<?php echo htmlentities($row['SITE_NAME']);?>">
                            </div>
                          </div>
                      </div>
                     
                      <div class="row"></div>
                      <div class="row"></div>
                      <div class="row">
                      <input type="submit" name="update" class="btn btn-primary" value="Update">
                      </div> 
                      
                     
                    </div>
                    </div>
                  </div>


                  <div class="card" style="display:none;" id="card1">
                    <div class="card-header ">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseTwo">
                         Page 2
                        </a>
                      </h4>
                    </div>
                    <div id="collapseTwo" class="collapse" data-parent="#accordion">
                      <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>Ability to Work</label>
                              <select name="workAbility" id="workAbility" class="form-control select2bs4" style="width: 100%;" onchange="abWork()">
                                <option selected="selected">Select</option>
                                <option value="able to work">Able to work</option>
                                <option value="unable to work">Unable to work</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                           <div class="form-group" style="display:none;" id="reasonUnable">
                              <label>Reason of unable to work</label>
                              <select name="unable_reason" id="unable_reason" class="form-control select2bs4" style="width: 100%;" onchange=" disab()">
                                <option selected="selected" value="">None</option>
                                <option value="Age">Age</option>
                                <option value="Health">Health</option>
                                <option value="Disability">Disability</option>
                              </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label>Disability</label>
                              <select name="disability" id="disability" class="form-control select2bs4" style="width: 100%;" onchange="disabilitys()">
                                <option selected="selected" >Select</option>
                                <option  value="Yes">Yes</option>
                                <option value="No">No</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="disabilityType">
                            <label for="typeAmountDamage">Disability type and amount of damage</label>
                            <input type="text" name="typeAmountDamage" class="form-control" id="typeAmountDamage" placeholder="">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                          <div class="form-group">
                              <label>Have Work</label>
                              <select name="have_work" id="have_work" class="form-control select2bs4" style="width: 100%;" onchange="haveWork()">
                                <option selected="selected" >Select</option>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                              </select>
                            </div>
                          </div>
                          <div class="col-md-6">
                          <div class="form-group" style="display:none;" id="workType">
                            <label for="work_type">Work Type</label>
                            <input type="text" name="work_type" class="form-control" id="work_type" placeholder="">
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                              <label for="work_field">Work field wants to engage</label>
                              <input type="text" name="work_field" class="form-control" id="work_field" placeholder="">
                              
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="c_jobStatus">Current Job Status</label>
                            <input type="text" name="c_jobStatus" class="form-control" id="c_jobStatus" placeholder="">
                            </div>
                          </div>
                      </div>

                      <div class="row"></div>
                      <div class="row">
                         <input type="submit" name="submitfamily" class="btn btn-primary" value="Submit">
                      </div>
                      </div>
                    </div>
                  </div>

                  </form>
                  <?php } ?>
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