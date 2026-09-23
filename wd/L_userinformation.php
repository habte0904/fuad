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
          function validateFullName($fullName) {
            // Trim whitespace from the input
            $fullName = trim($fullName);

            // Define a regular expression for a valid full name
            $fullNameRegex = "/^[a-zA-Z]+([ '-][a-zA-Z]+)* [a-zA-Z]+([ '-][a-zA-Z]+)*$/";

            // Check if the full name matches the regex pattern
            return preg_match($fullNameRegex, $fullName);
        }

        function validateBirthDate($birthDate) {
          $currentYear = date("Y");
          $birthYear = date("Y", strtotime($birthDate));
          return $birthYear <= $currentYear;
      }
      function validateYear($year) {
        $currentYear = date("Y"); // Get the current year
    
        // Check if the year is a four-digit number and within the specified range
        if (preg_match('/^\d{4}$/', $year) && $year >= 1980 && $year <= $currentYear) {
            return true; // Valid year
        } else {
            return false; // Invalid year
        }
    }

      if(isset($_POST['submitf']))
      {

        // Validation
          $required_fields = ['firstname', 'gender', 'birthDate', 'work_type','block', 'phone', 'reg_year'];
          foreach ($required_fields as $field) {
              if (empty($_POST[$field])) {
                  $errormsg = "Some of fields are required!";
                  break;
              }
          }
          if (empty($errormsg)) 
          {
                $companyName = "L";

                $fullname =$_POST['firstname'];
                $gender =$_POST['gender'];
                $birthDate =$_POST['birthDate'];
                $block =$_POST['block'];
                $work_type =$_POST['work_type'];
                $phone =$_POST['phone'];
                $reg_year = trim($_POST['reg_year'] ?? '');

                //=========================
                //=== phone validation ====
                //=========================

                function validateEthiopianPhoneNumber($phoneNumber)
                  {
                      $phoneNumber = trim($phoneNumber);
                      if (strpos($phoneNumber, '0') === 0) {
                          if (strlen($phoneNumber) === 10 && ctype_digit($phoneNumber)) {
                              return true; 
                          }
                      } elseif (strpos($phoneNumber, '+251') === 0) {
                          if (strlen($phoneNumber) === 13 && ctype_digit(substr($phoneNumber, 5))) {
                          }
                      }
                  
                      return false;
                  }

                  // if (validateEthiopianPhoneNumber($phone)) {
                  //   $errormsg= "Invalid phone number. It must be start with 0 or +251.";
                  // }

            
                       
                     
                      
               
               
                
                $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
                $ns=mysqli_fetch_array($st);

                $woreda_id = $ns['woreda_id'];
                $subcity_id = $ns['workplace'];
                $approval= 0;


              
                          if (empty($errormsg)) 
                             {
                                    $sql = mysqli_query($con, "SELECT * FROM l_userinformation WHERE phone = '$phone'");
                                    $count = mysqli_num_rows($sql);
                                    if($count > 0){

                                      $errormsg = "Already Registred! with this phone No: ". $phone;
                                      }
                                    else{
                                              // Function to generate a unique Farmer ID 
                                            function generateUniqueUserID($companyName, $subcity, $woredaID, $userID) {
                                              return $companyName. "".$subcity."U0I" . $woredaID . "" . $userID;
                                            }
                                            function generateUniqueUserID1($filenames, $fileID) {
                                              return $fileID."".$filenames;
                                            }


                                              $sql="INSERT INTO l_userinformation (fullname,birth_date,gender,blocks, phone ,work_type, reg_year, subcity_id ,woreda_id ,users_id,approval) 
                                                values('$fullname','$birthDate','$gender','$block','$phone','$work_type','$reg_year','$subcity_id','$woreda_id','$uid','$approval')";
                                              
                                              if ($con->query($sql) === TRUE) {
                                                    //take user id
                                                    $last_inserted_id = $con->insert_id; 
                                                    $printID = $last_inserted_id;
                                                    //woreda name
                                                    $wid = mysqli_query($con,"SELECT * FROM l_userinformation WHERE id = '$last_inserted_id'");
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
                                                    $uniqueUserID = generateUniqueUserID($companyName ,$subc ,$woredaName, $last_inserted_id); 
                                                    $upload_file = generateUniqueUserID1($name,$last_inserted_id); 
                                                      
                                                    $update_sql = "UPDATE l_userinformation SET reg_code_no = '$uniqueUserID' WHERE id = $last_inserted_id";
                                                    
                                                    if ($con->query($update_sql) === TRUE || move_uploaded_file($tmp_name, $upload_file)) {
                                                        $successmsg="Data Registered successfully. Unique Code: " . $uniqueUserID;
                                                    } else {
                                                        $errormsg= "Error updating! Users data with Unique code: " . $con->error;
                                                    }
                                                } else {
                                                    $errormsg= "Error inserting new user information Data: " . $con->error;
                                                }
                                      }

                            } 
                            else
                            {
                                
                                if (!validateFullName($fullname)){
                                  $errormsg= "Invalid full name. Please enter a valid first and last name.";
                                }
                                // if (!validateYear($regYear)) {
                                //   $errormsg= "Please enter a valid year (between 1900 and current Year).";
                                // }
                                if (!validateBirthDate($birthDate)){
                                  $errormsg= "Invalid birth date. Please enter a date not exceeding this year.";
                                }
                              }

          
          }
          else{
            $errormsg="All fields are required!";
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
  <title>AAFUAMIS | users information </title>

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
            <h1>users information</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Form</li>
            </ol>
          </div>
        </div>
      </div>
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
                        <div class="col-4">
                       
                      </div>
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

                 <form action="L_userinformation.php" method="POST">
                  <div class="card ">
                    <div class="card-header">
                      <h4 class="card-title w-100">
                        <a class="d-block w-100" data-toggle="collapse" href="#collapseOne">
                         Basic data
                        </a>
                      </h4>
                    </div>
                    <div id="collapseOne" class="collapse show" data-parent="#accordion">
                    <div class="card-body">
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group">
                            <label for="firstname">Full Name</label>
                            <input type="text" name="firstname" class="form-control" id="firstname" placeholder="" onchange="fullname()" oninput="countSpaces()">
                            <p id="f" style="color:red;"></p>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputC1">
                              <label>Gender</label>
                              <select name="gender" class="form-control select2bs4" style="width: 100%;" required>
                                <option selected="selected" value="male">Male</option>
                                <option value="female">Female</option>
                              </select>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputC2">
                            <label for="birthDate">Birth Date</label>
                            <input type="Date" name="birthDate" class="form-control" id="birthDate" required>
                            </div>
                          </div>
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputC3" >
                            <label for="block">block</label>
                            <input type="text" name="block" class="form-control" id="block" placeholder="" required>
                            </div>
                          </div>
                      </div>
                      <div class="row">
                          
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputC4" >
                            <label for="relationship_status">Work Type / የስራ ዘርፍ</label>
                            <select name="work_type" class="form-control select2bs4" style="width: 100%;" required>
                            <option value="">Choose --- </option>
                            <option value="ከተማ ግብርና">ከተማ ግብርና </option>
                            <!-- <option value="ንግድ">ንግድ</option>
                            <option value="ማንፋክቸሪንግ">ማንፋክቸሪንግ</option>
                            <option value="ኮንስትራክሽን">ኮንስትራክሽን</option>
                            <option value="በአገልግሎት">በአገልግሎት</option>
                            <option value="ማእድን ማውጣት">ማእድን ማውጣት</option> -->
                            </select>
                            </div>
                          </div>

                          <div class="col-md-6">
                           <div class="form-group" style="display:none;" id="inputC5">
                              <label>Phone Number</label>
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
                          <div class="col-md-6">
                            <div class="form-group" style="display:none;" id="inputC6">
                              <label for="reg_year"><i class="far fa-calendar-alt mr-1"></i>Registered Year / የተመዘገበበት ዓ/ም</label>
                              <input type="date" name="reg_year" class="form-control" id="reg_year" placeholder="e.g. 2016, 2017..." min="1980" max="2050" required>
                              <small class="form-text text-muted">የምዝገባ ዓመተ ምህረት - አሮጌ እና አዲስ ተጠቃሚዎችን ለመለየት (Identify old and new users)</small>
                            </div>
                          </div>
                      </div>

                      <div class="row">
                         <div class="col-md-12">
                           <input type="submit" name="submitf" class="btn btn-primary" value="Submit">
                         </div>
                      </div>
                    </div>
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

function countSpaces() {
  const fullNameInput = document.getElementById('firstname');
  var data = document.getElementById("firstname").value;
  var fIC1 = document.getElementById("inputC1");
  var fIC2 = document.getElementById("inputC2");
  var fIC3 = document.getElementById("inputC3");
  var fIC4 = document.getElementById("inputC4");
  var fIC5 = document.getElementById("inputC5");
  var fIC6 = document.getElementById("inputC6");

  var c1 = document.getElementById("card1");
  var c2 = document.getElementById("card2");
  var c3 = document.getElementById("card3");


  const fullName = fullNameInput.value;
  const spaceCount = (fullName.match(/ /g) || []).length;

  if(spaceCount==0){
    document.getElementById("firstname").style.borderColor='red';
    document.getElementById("f").style.color = "red";
    document.getElementById("f").innerHTML = "Enter FirstName!";
    fIC1.style.display = 'none';
    fIC2.style.display = 'none';
    fIC3.style.display = 'none';
    fIC4.style.display = 'none';
    fIC5.style.display = 'none';
    if(fIC6) fIC6.style.display = 'none';
    c1.style.display = 'none';
    c2.style.display = 'none';
    c3.style.display = 'none';
  }
  else if(spaceCount==1){
    document.getElementById("firstname").style.borderColor='red';
    document.getElementById("f").style.color = "red";
    document.getElementById("f").innerHTML = "Enter MiddleName";
    fIC1.style.display = 'none';
    fIC2.style.display = 'none';
    fIC3.style.display = 'none';
    fIC4.style.display = 'none';
    fIC5.style.display = 'none';
    if(fIC6) fIC6.style.display = 'none';
    c1.style.display = 'none';
    c2.style.display = 'none';
    c3.style.display = 'none';
  }
  else if(spaceCount==2){
    document.getElementById("firstname").style.borderColor='red';
    document.getElementById("f").style.color = "red";
    document.getElementById("f").innerHTML = "Enter LastName";
    fIC1.style.display = 'none';
    fIC2.style.display = 'none';
    fIC3.style.display = 'none';
    fIC4.style.display = 'none';
    fIC5.style.display = 'none';
    if(fIC6) fIC6.style.display = 'none';
    c1.style.display = 'none';
    c2.style.display = 'none';
    c3.style.display = 'none';
  }
  else if(spaceCount >2){
    document.getElementById("firstname").style.borderColor='green';
    document.getElementById("f").style.color = "green";
    document.getElementById("f").innerHTML = "Wow. You did now!";

    fIC1.style.display = 'block';
    fIC2.style.display = 'block';
    fIC3.style.display = 'block';
    fIC4.style.display = 'block';
    fIC5.style.display = 'block';
    if(fIC6) fIC6.style.display = 'block';
    c1.style.display = 'block';
    c2.style.display = 'block';
    c3.style.display = 'block';
  }
else {
      fIC1.style.display = 'none';
      fIC2.style.display = 'none';
      fIC3.style.display = 'none';
      fIC4.style.display = 'none';
      fIC5.style.display = 'none';
      if(fIC6) fIC6.style.display = 'none';
      c1.style.display = 'none';
      c2.style.display = 'none';
      c3.style.display = 'none';
      document.getElementById("f").innerHTML = "Please enter Your fullname. ";
      document.getElementById("f").style.color = "red";
      document.getElementById("firstname").style.borderColor='red';
    } 


  console.log('Number of spaces:', spaceCount);
}
 //=================================
//== Fullname controller ==
//=================================

  //=================================
  //== Previous Subcity controller ==
  //=================================
  function psubcity(){
      var psubcityValue = document.getElementById("p_subcity").value;
      var previousIC1 = document.getElementById("inputController1");
      var previousIC2 = document.getElementById("inputController2");
      var previousIC3 = document.getElementById("inputController3");
      var previousIC4 = document.getElementById("inputController4");

      if(psubcityValue.length > 3){
        previousIC1.style.display = 'block';
        previousIC2.style.display = 'block';
        previousIC3.style.display = 'block';
        previousIC4.style.display = 'block';
        document.getElementById("demo").innerHTML = "You did correctly";
        document.getElementById("demo").style.color ='green';

      }
      else {
        previousIC1.style.display = 'none';
        previousIC2.style.display = 'none';
        previousIC3.style.display = 'none';
        previousIC4.style.display = 'none';
        document.getElementById("demo").innerHTML = "Please enter subcity. it must greater than 3 charater";
        document.getElementById("demo").style.color ='red';
      } 
      
      
  }

  //=================================
  //== Current Subcity controller ==
  //=================================
  function csubcity(){
      var psubcityValue = document.getElementById("c_subcity").value;
      var previousIC1 = document.getElementById("inputc1");
      var previousIC2 = document.getElementById("inputc2");
      var previousIC3 = document.getElementById("inputc3");
      var previousIC4 = document.getElementById("inputc4");

      if(psubcityValue.length > 3){
        previousIC1.style.display = 'block';
        previousIC2.style.display = 'block';
        previousIC3.style.display = 'block';
        previousIC4.style.display = 'block';
        document.getElementById("c").innerHTML = "correctly you did now!";
        document.getElementById("c").style.color = "green";

      }
      else {
        previousIC1.style.display = 'none';
        previousIC2.style.display = 'none';
        previousIC3.style.display = 'none';
        previousIC4.style.display = 'none';
        document.getElementById("c").innerHTML = "Please enter subcity name greater than 3 charater";
        document.getElementById("c").style.color = "red";
      } 
      
      
  }
  

  //=================================
  //== Control different input ======
  //=================================
function abWork(){
    var works = document.getElementById("workAbility").value;
    var reasonUnable = document.getElementById("reasonUnable");
    var income = document.getElementById("income");
    
    // Perform actions based on the selected value
  switch (works) {
    case "unable to work":
      reasonUnable.style.display = 'block';
      income.style.display = 'block';
      break;

    default:
      reasonUnable.style.display = 'none';
      income.style.display = 'none';
    
  }

}

function disabilitys(){
    var disable = document.getElementById("disability").value;
    var disabilityTypes = document.getElementById("disabilityType");
    
    // Perform actions based on the selected value
    switch (disable) {
      case "Yes":
        disabilityTypes.style.display = 'block';
        break;
      default:
        disabilityTypes.style.display = 'none';


    }

}

function disab(){
    var disable = document.getElementById("unable_reason").value;
    var disabilityTypes = document.getElementById("disabilityType");
    
    // Perform actions based on the selected value
    switch (disable) {
      case "Disability":
        disabilityTypes.style.display = 'block';
        break;
      default:
        disabilityTypes.style.display = 'none';


    }

}
function haveWork(){
    var disable = document.getElementById("have_work").value;
    var workTypes = document.getElementById("workType");
    
    // Perform actions based on the selected value
    switch (disable) {
      case "Yes":
        workTypes.style.display = 'block';
        break;
      default:
      workTypes.style.display = 'none';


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