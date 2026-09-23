<?php
session_start();
error_reporting(0);
include('../forms/config.php');
$uid=$_SESSION['id'];

if(strlen($_SESSION['admin'])==0)
  { 
    header('location:../index.php');
}
else{
include("../forms/Settings.php");

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">

  <title> <?php
      $qs=mysqli_query($con,"SELECT system_name FROM settings");
        while($rs=mysqli_fetch_array($qs))
        {
      ?> 
        <?php echo htmlentities($rs['system_name']);?>
      <?php } ?> || Users</title>
  <meta content="" name="description">
  <meta content="" name="keywords">

  <!-- Favicons -->
  <?php include("includes/linkfavicon.php"); ?>
  
  <!-- Google Fonts -->
  <link href="../assets/css/googlefonts.css" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
  <link href="../assets/vendor/quill/quill.snow.css" rel="stylesheet">
  <link href="../assets/vendor/quill/quill.bubble.css" rel="stylesheet">
  <link href="../assets/vendor/remixicon/remixicon.css" rel="stylesheet">
  <link href="../assets/vendor/simple-datatables/style.css" rel="stylesheet">
  

  <!-- Template Main CSS File -->
  <link href="../assets/css/style.css" rel="stylesheet">
  <style>
  .imgs {
  border: 5px solid white;
  outline: 2px solid black;
  border-radius: 5px; /* Rounded corners */
  box-shadow: 0 0 10px rgba(0, 0, 0, 0.3); /* Drop shadow */
}
  </style>
</head>

<body>

    <!-- ======= Header ======= -->
    <?php include("includes/header.php"); ?>

    <!-- ======= Sidebar ======= -->
    <?php include("includes/sidebar.php"); ?>

  <main id="main" class="main">

    <div class="pagetitle">
      <h1>Settings</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        </ol>
      </nav>
    </div><!-- End Page Title -->

    <section class="section profile">
      <div class="row">
        <div class="col-xl-2">

        </div>

        <div class="col-xl-8">

          <div class="card">
          <?php if($successmsg)
            {?>
            <div class="card-header">
            <div class="alert alert-success alert-dismissable" id="close">
            <b>Well done!</b> <?php echo htmlentities($successmsg);?></div>
            </div>
            <?php }?>

            <?php if($errormsg)
            {?>
            <div class="card-header">
            <div class="alert alert-danger alert-dismissable" id="close">
            <b></b> </b> <?php echo htmlentities($errormsg);?></div>
            <?php } 
              if($fillmessage){ ?>
              
              <?php }?>
            <div class="card-body pt-3">
              <!-- Bordered Tabs -->
              <ul class="nav nav-tabs nav-tabs-bordered">

                <li class="nav-item">
                  <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#profile-overview"></button>
                </li>


                

              </ul>
              <div class="tab-content pt-2">

                <div class="tab-pane fade show active profile-overview" id="profile-overview">
                    <br>
                <form class="row g-3 needs-validation" novalidate action="settings.php" method="POST" enctype="multipart/form-data">
              
                   <div class="row mb-3">
                        <label for="validationTooltip05" class="col-md-4 col-lg-3 col-form-label">System Fullname</label>
                        <div class="col-md-8 col-lg-9">
                        <input type="text" id="systemName1" name="systemName1" class="form-control" value="<?php echo isset($settings['system_fullname']) ? $settings['system_fullname'] : ''; ?>" required>
                    </div>
                        <div class="invalid-tooltip">
                            Please provide a System fullname.
                        </div>
                 </div>
                 <div class="row mb-3">
                        <label for="validationTooltip06" class="col-md-4 col-lg-3 col-form-label">System Abbreviation Name</label>
                        <div class="col-md-8 col-lg-9">
                        <input type="text" id="systemName" name="systemName" class="form-control" value="<?php echo isset($settings['system_name']) ? $settings['system_name'] : ''; ?>" required>
                       </div>
                        <div class="invalid-tooltip">
                            Please provide a lastname.
                        </div>
                 </div>
                 <div class="row mb-3">
                        <label for="validationTooltip07" class="col-md-4 col-lg-3 col-form-label"> Logo</label>
                        <div class="col-md-8 col-lg-9">
                        <input type="file" id="logo" name="logo" class="form-control" value="<?php echo isset($settings['logo']) ? $settings['logo'] : ''; ?>">
                      </div>
                        <div class="invalid-tooltip">
                            Please provide a correct logo.
                        </div>
                 </div>
                 <div class="row mb-3">
                        <label for="validationTooltip07" class="col-md-4 col-lg-3 col-form-label">Favicon image</label>
                        <div class="col-md-8 col-lg-9">
                        <input type="file" id="favicon" name="favicon" class="form-control" value="<?php echo isset($settings['favicon']) ? $settings['favicon'] : ''; ?>">
                         </div>
                        <div class="invalid-tooltip">
                            Please provide a correct favicon.
                        </div>
                 </div>
                 
                 
                  
                   
                   <div class="text-center">
                     <button type="submit" name="updateSettings" class="btn btn-primary">Submit</button>
                   </div>

                  </form><!-- End Profile Edit Form -->
                </div>


              </div><!-- End Bordered Tabs -->

            </div>
          </div>

        </div>

        <div class="col-xl-2">

        </div>
      </div>
    </section>

  </main><!-- End #main -->

  <!-- ======= Footer ======= -->
  <?php include("includes/footer.php");?>

  <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Vendor JS Files -->
  <script src="../assets/vendor/apexcharts/apexcharts.min.js"></script>
  <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/vendor/chart.js/chart.umd.js"></script>
  <script src="../assets/vendor/echarts/echarts.min.js"></script>
  <script src="../assets/vendor/quill/quill.min.js"></script>
  <script src="../assets/vendor/simple-datatables/simple-datatables.js"></script>
  <script src="../assets/vendor/tinymce/tinymce.min.js"></script>
  <script src="../assets/vendor/php-email-form/validate.js"></script>

  <!-- Template Main JS File -->
  <script src="../assets/js/main.js"></script>

</body>

</html>

<?php } ?>