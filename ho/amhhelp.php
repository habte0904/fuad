<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$uid=$_SESSION['id'];
$nm=0;
$nv=0;
if(strlen($_SESSION['hoadmin'])==0)
  { 
    header('location:../index.php');
}
else{
  

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AdminLTE 3 | Navbar & Tabs</title>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../assets/plugins/sweetalert2/sweetalert2.min.css">
  <link rel="stylesheet" href="../assets/plugins/toastr/toastr.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">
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
        <a href="index.php" class="nav-link">Mega Menu</a>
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
          <i class="flag-icon flag-icon-us"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right p-0">
        <a href="help.php" class="dropdown-item active">
            <i class="flag-icon flag-icon-us mr-2"></i> English
          </a>
          <a href="amhhelp.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> Amharic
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
 <?php include("includes/sidebar.php");?>
   
 
  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1>
              <small>Helps</small>
            </h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">Helps</li>
            </ol>
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- /.row -->
        <?php
        $query=mysqli_query($con,"select * from users where id = '$uid'");
        while($row=mysqli_fetch_array($query))
        {
            ?>
        <div class="card card-primary card-outline">
          <div class="card-header">
          </div>
          <div class="card-body">
            <h4 class="mt-4"> <small></small></h4>
            <div class="row">
              <div class="col-7 col-sm-9">
                <div class="tab-content" id="vert-tabs-right-tabContent">
                    
                    <div class="tab-pane fade show active" id="vert-tabs-right-general" role="tabpanel" aria-labelledby="vert-tabs-right-general-tab">
                     <dl class="row">
                        <dt class="col-sm-4" style="color:green;">DESCRIPTION LISTS</dt>
                        <dd class="col-sm-8" style="color:green;">A DESCRIPTION LIST IS PERFECT FOR DEFINING TERMS.</dd>
                        <hr />
                        <dt class="col-sm-4"> Dashboard</dt>
                        <dd class="col-sm-8">
                          <img src="../assets/img/help/dashboard.png" alt="" width="100%" height="100%">
                        </dd>
                        <dt class="col-sm-4">AD</dt>
                        <dd class="col-sm-8">Agriculture Development Management <br><br>
                         <img src="../assets/img/help/AD.png" alt="" width="100%" height="80%">
                        </dd>

                        <dt class="col-sm-4">LD</dt>
                        <dd class="col-sm-8">LiveStock Development Management <br><br>
                          <img src="../assets/img/help/LD.png" alt="" width="100%" height="80%">
                        </dd>
                        
                        <dt class="col-sm-4">DFR</dt>
                        <dd class="col-sm-8">Displayed Framer and Rehibilation Development Management <br><br>
                          <img src="../assets/img/help/DFR.png" alt="" width="100%" height="80%">
                        </dd>

                        <dt class="col-sm-4">Responsibility</dt>
                        <dd class="col-sm-8">We must work with our responsibility. Fulfulling your responsibility is the very key to success on your daily work.</dd>
                        <dd class="col-sm-8 offset-sm-4"></dd>

                        <dt class="col-sm-4">Time Management</dt>
                        <dd class="col-sm-8">Save your time and work quickly. Don't take a time to give a response.</dd>
                        <dd class="col-sm-8 offset-sm-4"></dd>

                        </dl> 
                    </div>
                        
                  <div class="tab-pane fade " id="vert-tabs-right-account" role="tabpanel" aria-labelledby="vert-tabs-right-account-tab">
                    <dl class="row">
                        <dt class="col-sm-4" style="color:green;">DESCRIPTION LISTS</dt>
                        <dd class="col-sm-8" style="color:green;">A DESCRIPTION LIST IS PERFECT FOR DEFINING TERMS.</dd>
                        <hr />
                      
                        <dt class="col-sm-4">Registration of Subcity</dt>
                        <dd class="col-sm-8">First we must register to create account for each admin of subcity.</dd>
                        <dd class="col-sm-8 offset-sm-4">When we register it we must fill name filled and phone filled. 
                          <br><br>
                          <img src="../assets/img/help/subcityReg.png" alt="" width="100%" height="80%">
                        </dd>
                       
                        
                        <dt class="col-sm-4">Account Creation</dt>
                        <dd class="col-sm-8"> we must Fill all forms</dd>
                        <dd class="col-sm-8 offset-sm-4">
                          <br><br>
                          <img src="../assets/img/help/account.png" alt="" width="100%" height="80%">
                        </dd>
                        
                        <dt class="col-sm-4">Permission</dt>
                        <dd class="col-sm-8"><b>Status:</b> we must choose user status such as Admin, user and director.</dd>
                        <dd class="col-sm-8 offset-sm-4">Before give status of user, we must identify his/her correct status.
                        </dd>
                        <dd class="col-sm-8 offset-sm-4">We have three option to choose such as AD management, LD management and DFR management. If employee is work on three options we can select three of them.
                          <br><br>
                          <img src="../assets/img/help/permission.png" alt="" width="100%" height="80%">
                        </dd>
                    </dl>
                  </div>
                
                  <div class="tab-pane fade" id="vert-tabs-right-home" role="tabpanel" aria-labelledby="vert-tabs-right-home-tab">
                    <dl class="row">
                        <dt class="col-sm-4" style="color:green;">DESCRIPTION LISTS</dt>
                        <dd class="col-sm-8" style="color:green;">A DESCRIPTION LIST IS PERFECT FOR DEFINING TERMS.</dd>
                        <hr />
                        <dt class="col-sm-4">AD Management</dt>
                        <dd class="col-sm-8">Agricultural Development Management</dd>
                        <dd class="col-sm-8 offset-sm-4"></dd>
                        <dt class="col-sm-4">Malesuada porta</dt>
                        <dd class="col-sm-8">Etiam porta sem malesuada magna mollis euismod.</dd>
                        <dt class="col-sm-4">Felis euismod semper eget lacinia</dt>
                        <dd class="col-sm-8">Fusce dapibus, tellus ac cursus commodo, tortor mauris condimentum nibh, ut fermentum massa justo
                            sit amet risus.
                        </dd>

                        <dt class="col-sm-4">Description lists</dt>
                        <dd class="col-sm-8">A description list is perfect for defining terms.</dd>
                        <dt class="col-sm-4">Euismod</dt>
                        <dd class="col-sm-8">Vestibulum id ligula porta felis euismod semper eget lacinia odio sem nec elit.</dd>
                        <dd class="col-sm-8 offset-sm-4">Donec id elit non mi porta gravida at eget metus.</dd>
                        <dt class="col-sm-4">Malesuada porta</dt>
                        <dd class="col-sm-8">Etiam porta sem malesuada magna mollis euismod.</dd>
                        <dt class="col-sm-4">Felis euismod semper eget lacinia</dt>
                        <dd class="col-sm-8">Fusce dapibus, tellus ac cursus commodo, tortor mauris condimentum nibh, ut fermentum massa justo
                            sit amet risus.
                        </dd>
                    </dl>
                  </div>
                  <div class="tab-pane fade" id="vert-tabs-right-profile" role="tabpanel" aria-labelledby="vert-tabs-right-profile-tab">
                  <dl class="row">
                        <dt class="col-sm-4">Description lists</dt>
                        <dd class="col-sm-8">A description list is perfect for defining terms.</dd>
                        <dt class="col-sm-4">Euismod</dt>
                        <dd class="col-sm-8">Vestibulum id ligula porta felis euismod semper eget lacinia odio sem nec elit.</dd>
                        <dd class="col-sm-8 offset-sm-4">Donec id elit non mi porta gravida at eget metus.</dd>
                        <dt class="col-sm-4">Malesuada porta</dt>
                        <dd class="col-sm-8">Etiam porta sem malesuada magna mollis euismod.</dd>
                        <dt class="col-sm-4">Felis euismod semper eget lacinia</dt>
                        <dd class="col-sm-8">Fusce dapibus, tellus ac cursus commodo, tortor mauris condimentum nibh, ut fermentum massa justo
                            sit amet risus.
                        </dd>

                        <dt class="col-sm-4">Description lists</dt>
                        <dd class="col-sm-8">A description list is perfect for defining terms.</dd>
                        <dt class="col-sm-4">Euismod</dt>
                        <dd class="col-sm-8">Vestibulum id ligula porta felis euismod semper eget lacinia odio sem nec elit.</dd>
                        <dd class="col-sm-8 offset-sm-4">Donec id elit non mi porta gravida at eget metus.</dd>
                        <dt class="col-sm-4">Malesuada porta</dt>
                        <dd class="col-sm-8">Etiam porta sem malesuada magna mollis euismod.</dd>
                        <dt class="col-sm-4">Felis euismod semper eget lacinia</dt>
                        <dd class="col-sm-8">Fusce dapibus, tellus ac cursus commodo, tortor mauris condimentum nibh, ut fermentum massa justo
                            sit amet risus.
                        </dd>
                    </dl>
                  </div>
                  <div class="tab-pane fade" id="vert-tabs-right-messages" role="tabpanel" aria-labelledby="vert-tabs-right-messages-tab">
                     Morbi turpis dolor, vulputate vitae felis non, tincidunt congue mauris. Phasellus volutpat augue id mi placerat mollis. Vivamus faucibus eu massa eget condimentum. Fusce nec hendrerit sem, ac tristique nulla. Integer vestibulum orci odio. Cras nec augue ipsum. Suspendisse ut velit condimentum, mattis urna a, malesuada nunc. Curabitur eleifend facilisis velit finibus tristique. Nam vulputate, eros non luctus efficitur, ipsum odio volutpat massa, sit amet sollicitudin est libero sed ipsum. Nulla lacinia, ex vitae gravida fermentum, lectus ipsum gravida arcu, id fermentum metus arcu vel metus. Curabitur eget sem eu risus tincidunt eleifend ac ornare magna.
                  </div>
                  <div class="tab-pane fade" id="vert-tabs-right-settings" role="tabpanel" aria-labelledby="vert-tabs-right-settings-tab">
                     Pellentesque vestibulum commodo nibh nec blandit. Maecenas neque magna, iaculis tempus turpis ac, ornare sodales tellus. Mauris eget blandit dolor. Quisque tincidunt venenatis vulputate. Morbi euismod molestie tristique. Vestibulum consectetur dolor a vestibulum pharetra. Donec interdum placerat urna nec pharetra. Etiam eget dapibus orci, eget aliquet urna. Nunc at consequat diam. Nunc et felis ut nisl commodo dignissim. In hac habitasse platea dictumst. Praesent imperdiet accumsan ex sit amet facilisis.
                  </div>

                </div>
              </div>
              <div class="col-5 col-sm-3">
                <div class="nav flex-column nav-tabs nav-tabs-right h-100" id="vert-tabs-right-tab" role="tablist" aria-orientation="vertical">
                   
                        <a class="nav-link active" id="vert-tabs-right-general-tab" data-toggle="pill" href="#vert-tabs-right-general" role="tab" aria-controls="vert-tabs-right-general" aria-selected="true">General Help</a>
                        <a class="nav-link" id="vert-tabs-right-account-tab" data-toggle="pill" href="#vert-tabs-right-account" role="tab" aria-controls="vert-tabs-right-account" aria-selected="true">Account Management</a>
                        
                        <a class="nav-link" id="vert-tabs-right-home-tab" data-toggle="pill" href="#vert-tabs-right-home" role="tab" aria-controls="vert-tabs-right-home" aria-selected="true">AD Management</a>
                        <a class="nav-link" id="vert-tabs-right-profile-tab" data-toggle="pill" href="#vert-tabs-right-profile" role="tab" aria-controls="vert-tabs-right-profile" aria-selected="false">LD Management</a>
                        <a class="nav-link" id="vert-tabs-right-messages-tab" data-toggle="pill" href="#vert-tabs-right-messages" role="tab" aria-controls="vert-tabs-right-messages" aria-selected="false">DFR Management </a>
                        <a class="nav-link" id="vert-tabs-right-settings-tab" data-toggle="pill" href="#vert-tabs-right-settings" role="tab" aria-controls="vert-tabs-right-settings" aria-selected="false">Complain</a>
                    
                </div>
              </div>
            </div>
          </div>
          <!-- /.card -->
        </div>
        <?php } ?>


      </div>
     
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->
 <?php include("includes/footer.php");?>
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script src="../dist/js/demo.js"></script>
</body>
</html>
<?php } ?>