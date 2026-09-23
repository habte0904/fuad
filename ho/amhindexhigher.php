<?php
session_start();
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
include('variables.php');
if (empty($_SESSION['hoadmin'])) { 
    header('location:../index.php');
    exit();
} else {
?>
<?php include("graphReport/sectorGraph.php")?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ዳሽቦርድ </title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">
       
  <style>
    .page-head-line {
    font-weight: 900;
    padding-bottom: 20px;
    border-bottom: 2px solid #06BBCC;
    text-transform: uppercase;
    /* color: #F0677C; */
    color:#06BBCC;
    font-size: 20px;
    margin-bottom: 40px;
}
   </style>    
</head>
<!--
`body` tag options:

  Apply one or more of the following classes to to the body tag
  to get the desired effect

  * sidebar-collapse
  * sidebar-mini
-->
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
          <i class="flag-icon flag-icon-et"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right p-0">
        </a>      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#">

          <a href="amhindexhigher.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="indexhigher.php" class="dropdown-item active">
            <i class="flag-icon flag-icon-us mr-2"></i> English
          
         
         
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

  <!-- Sidebar -->
  <?php include("includes/amhsidebar.php")?>


 
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">ዳሽቦርድ </h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="indexhigher.php">ሆም</a></li>
              <li class="breadcrumb-item active">ዳሽቦርድ </li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->


    <!-- Main content -->
    <div class="content">
      <div class="container-fluid">

      <?php
      $query=mysqli_query($con,"select * from users where id = '$uid'");
      while($row=mysqli_fetch_array($query))
      {
        ?>
        <!-- header line -->
      <?php if ($row['fdrModule'] == 'on') 
        { $checked = 'checked';?>

              <div class="row">
                  <div class="col-md-12">
                      <h1 class="page-head-line"> DFR Summary Reports  </h1>
                  </div>
              </div>
        <div class="row">
        <!-- Column 1 - -->
        <div class="col-12 col-sm-6 col-md-3">
          <a href="ViewFarmer.php">
          <div class="info-box mb-3 ">
            <span class="info-box-icon  elevation-1"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Farmers </span>
                <span class="info-box-number"><?php echo $totalFarmer;?>  </span>
            </div>
          </div>
          </a>
        </div>

        <!-- Column 2 - -->
        <div class="col-12 col-sm-6 col-md-3 ">
        <a href="viewFarmerFamilyAll.php">
          <div class="info-box ">
            <span class="info-box-icon  elevation-1"><i class="fas fa-user"></i></span>

            <div class="info-box-content">
              <span class="info-box-text">Farmer family</span>
              <span class="info-box-number">
              <?php echo $totalFamily;?>
                <small></small>
              </span>
            </div>
          </div>
        </a>
        </div>

        <!-- Column 3 - -->
        <div class="col-12 col-sm-6 col-md-3">
        <a href="viewAssociation.php">
          <div class="info-box mb-3 ">
            <span class="info-box-icon bg-primary elevation-1"><i class="far fa-plus-square"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Association</span>
              <span class="info-box-number"> <?php echo $Totalassociation;?></span>
            </div>
          </div>
        </a>
        </div>

        <!-- fix for small devices only -->
        <div class="clearfix hidden-md-up"></div>

        <!-- Column 4 - -->
          
          <div class="col-12 col-sm-6 col-md-3">
          <a href="viewAssociationMember.php">
            <div class="info-box mb-3">
              <span class="info-box-icon  elevation-1"><i class="fas fa-users"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Assoc members</span>
                <span class="info-box-number"><?php echo $Totalassociation_member;?>  </span>
              </div>
            </div>
          </a>
        </div>
        </div>

        <div class="row">

        <!-- Column 1 - -->
        <div class="col-12 col-sm-6 col-md-3">
        <a href="viewDirectSupport.php">
            <div class="info-box mb-3">
              <span class="info-box-icon elevation-1"><i class="fas fa-tachometer-alt"></i></span>

              <div class="info-box-content">
                <span class="info-box-text">Direct support</span>
                <span class="info-box-number"> <?php echo $TotalSupport;?></span>
              </div>
            </div>
          </a>
          </div>

          

        <!-- Column 3 - -->
        <div class="col-12 col-sm-6 col-md-3">
          <a href="viewDirectSupport.php">
            <div class="info-box">
              <span class="info-box-icon elevation-1"><i class="fas fa-file"></i></span>

              <div class="info-box-content">
                <span class="info-box-text">Basic consumption Support</span>
                <span class="info-box-number">
                <?php echo $Totalbasic_consumption; echo " birr";?>
                  <small></small>
                </span>
              </div>
            </div>
          </a>
        </div>

        <!-- Column 4 - -->
        <div class="col-12 col-sm-6 col-md-3">
          <a href="viewDirectSupport.php">
            <div class="info-box">
              <span class="info-box-icon elevation-1"><i class="fas fa-file"></i></span>

              <div class="info-box-content">
                <span class="info-box-text">Accommodation support</span>
                <span class="info-box-number">
                <?php echo $Totalaccommodation; echo " birr";?>
                  <small></small>
                </span>
              </div>
            </div>
          </a>
        </div>
 
        <!-- Column 4 - -->
      <div class="col-12 col-sm-6 col-md-3">
        <a href="viewDirectSupport.php">
            <div class="info-box mb-3">
              <span class="info-box-icon elevation-1"><i class="fas fa-tachometer-alt"></i></span>

              <div class="info-box-content">
                <span class="info-box-text">Total Direct support</span>
                <span class="info-box-number"> <?php echo $total_month_support;?> birr</span>
              </div>
            </div>
          </a>
          </div>
        <!-- fix for small devices only -->
        <div class="clearfix hidden-md-up"></div>

        
        </div>
            
        <div class="row">
      <!-- Column 1 - -->
      <div class="col-12 col-sm-6 col-md-3">
                <a href="viewFarmerPossessionAll.php">
                  <div class="info-box">
                    <span class="info-box-icon elevation-1"><i class="fas fa-file"></i></span>

                    <div class="info-box-content">
                      <span class="info-box-text">Claimed Land</span>
                      <span class="info-box-number">
                      <?php echo $TotalclaimedLand; echo " Sq.m";?>
                        <small></small>
                      </span>
                    </div>
                  </div>
                </a>
              </div>

        <!-- Column 2 - -->
        <div class="col-12 col-sm-6 col-md-3">
          <a href="viewFarmerUnclaimedPossession.php">
            <div class="info-box">
              <span class="info-box-icon elevation-1"><i class="fas fa-file"></i></span>

              <div class="info-box-content">
                <span class="info-box-text">UnClaimed Land</span>
                <span class="info-box-number">
                <?php echo $TotalunclaimedLand; echo " Sq.m";?>
                  <small></small>
                </span>
              </div>
            </div>
          </a>
        </div>
        <!-- Column 3 - -->
        <div class="col-12 col-sm-6 col-md-3">
            <a href="viewCondominiumLot.php">
            <div class="info-box mb-3">
              <span class="info-box-icon  elevation-1"><i class="fas fa-tachometer-alt"></i></span>

              <div class="info-box-content">
                <span class="info-box-text">Condominium Lot</span>
                <span class="info-box-number"> <?php echo $condominium_lot;?></span>

              </div>
            </div>
            </a>
          </div>
        <!-- Column 2 - -->
        <div class="col-12 col-sm-6 col-md-3">
        <a href="viewYetawawaluAll.php">
          <div class="info-box mb-3">
            <span class="info-box-icon  elevation-1"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Contracted </span>
                
                <span class="info-box-number"><?php echo $Tcontracted;?>  </span>
                
            </div>
          </div>
        </a>
        </div>

        </div>
      <?php } ?>
      <?php if ($row['adModule'] == 'on') 
        { $checked = 'checked';?>
          <div class="row">
              <div class="col-md-12">
                  <h1 class="page-head-line">AD Summary Reports </h1>
              </div>
          </div>

          <div class="row">
              <!-- Column 1 - -->
              <div class="col-12 col-sm-6 col-md-3">
                <div class="info-box mb-3">
                  <span class="info-box-icon  elevation-1"><i class="fas fa-users"></i></span>
                  <div class="info-box-content">
                    <span class="info-box-text">AD Reports </span>
                      <span class="info-box-number">0  </span>
                  </div>
                </div>

              </div>
          </div>
          <?php } ?>

<?php if ($row['ldModule'] == 'on') 
        { $checked = 'checked';?>
          <div class="row">
              <div class="col-md-12">
                  <h1 class="page-head-line">LD Summary Reports </h1>
              </div>
          </div>
          <div class="row">
              <!-- Column 1 - -->
              <div class="col-12 col-sm-6 col-md-3">

                <div class="info-box mb-3">
                  <span class="info-box-icon  elevation-1"><i class="fas fa-users"></i></span>
                  <div class="info-box-content">
                    <span class="info-box-text">LD Reports </span>
                      
                      <span class="info-box-number">0  </span>
                      
                  </div>
                </div>

              </div>
          </div>
      <?php } ?>

      <?php if ($row['fdrModule'] == 'on') 
        { $checked = 'checked';?>

          <div class="row">
              <div class="col-md-12">
                  <h1 class="page-head-line">Total Graphs </h1>
              </div>
          </div>
         <div class="row">
          <div class="col-lg-6">
            <div class="card">
              <div class="card-header border-0">
                <div class="d-flex justify-content-between">
                  <h3 class="card-title">DFR Data </h3>
                  <a href="javascript:void(0);">DFR Report</a>
                </div>
              </div>
              <div class="card-body">

                <div class="position-relative mb-4">
                  <!-- <canvas id="visitors-chart" height="200"></canvas> -->
                  <canvas id="myChart" height="200"></canvas>
                </div>

                
              </div>
            </div>
            <!-- /.card -->

            <!-- /.card -->
          </div>



          <!-- /.col-md-6 -->
          <div class="col-lg-6">
            <div class="card">
              <div class="card-header border-0">
                <div class="d-flex justify-content-between">
                  <h3 class="card-title">Gender Data </h3>
                  <a href="javascript:void(0);">Gender Report</a>
                </div>
              </div>
              <div class="card-body">

                <div class="position-relative mb-4">
                  <!-- <canvas id="visitors-chart" height="200"></canvas> -->
                  <canvas id="myChart2" height="200"></canvas>
                </div>

                
              </div>
            </div>
            <!-- /.card -->

            <!-- /.card -->
          </div>
        </div>
        <!-- /.row -->

    
        <div class="row">
          <div class="col-lg-6">
          <div class="card ">
              <div class="card-header">
                <h3 class="card-title">Farmer Status</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <canvas id="donutChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

            <!-- /.card -->
          </div>
          <!-- /.col-md-6 -->
          <div class="col-lg-6">
          <div class="card ">
              <div class="card-header">
                <h3 class="card-title">Farmer Family Status</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <canvas id="Farmerchart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->
          </div>
          <!-- /.col-md-6 -->
        </div>
        <!-- /.row -->
        <?php } ?>
        
       <?php } ?>
        
      </div>
      <!-- /.container-fluid -->
    </div>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>

  <?php include("includes/footer.php");?>
</div>
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script src="../assets/plugins/chart.js/Chart.min.js"></script>
<script src="../dist/js/demo.js"></script>
<script src="../dist/js/pages/dashboard3.js"></script>
<script src="../assets/plugins/flot/jquery.flot.js"></script>
<script src="../assets/plugins/flot/plugins/jquery.flot.resize.js"></script>
<script src="../assets/plugins/flot/plugins/jquery.flot.pie.js"></script>
<script>
  //-------------
    //- DONUT CHART -
    //-------------
    // Get context with jQuery - using jQuery's .get() method.
    var donutChartCanvas = $('#donutChart').get(0).getContext('2d')
    var donutData        = {
      labels: [
          'Live = <?php echo $Fstatus1;?>',
          'Unlive = <?php echo $Fstatus2;?>',
          'Able to work = <?php echo $AbleTw;?>',
          'Unable to work = <?php echo $UnableTw;?>',
          'Disability = <?php echo $Disability;?>'
      ],
      datasets: [ 
        {
          data: [<?php echo $Fstatus1;?>,<?php echo $Fstatus2;?>, <?php echo $AbleTw;?>,<?php echo $UnableTw;?>,<?php echo $Disability;?>],
          backgroundColor : ['#f39c12', 'red', '#3c8dbc', '#00c0ef', '#d2d6de'],
        }
      ]
    }
    var donutOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(donutChartCanvas, {
      type: 'doughnut',
      data: donutData,
      options: donutOptions
    })

    //-------------
    //- PIE CHART -
    //-------------
    // Get context with jQuery - using jQuery's .get() method.

    var pieChartCanvas = $('#Farmerchart').get(0).getContext('2d')
    var pieDatas        = {
      labels: [
          'Able to work = <?php echo $ffAbleTw;?>',
          'Unable to work = <?php echo $ffUnableTw;?>',
          'Disability = <?php echo $ffDisab;?>',
          'Not Disable = <?php echo $ffDisaba;?>'
      ],
      datasets: [ 
        {
          data: [<?php echo $ffAbleTw;?>,<?php echo $ffUnableTw;?>,<?php echo $ffDisab;?>,<?php echo $ffDisaba;?>],
          backgroundColor : ['#3c8dbc', '#00c0ef','red', '#d2d6de'],
        }
      ]
    }
    var pieData        = pieDatas;
    var pieOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(pieChartCanvas, {
      type: 'pie',
      data: pieData,
      options: pieOptions
    })


   
    //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(donutChartCanvas, {
      type: 'doughnut',
      data: donutData,
      options: donutOptions
    })

    //-------------
    //- PIE CHART -
    //-------------
    // Get context with jQuery - using jQuery's .get() method.
    var pieChartCanvas = $('#pieChart2').get(0).getContext('2d')
    var pieData        = donutData;
    var pieOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(pieChartCanvas, {
      type: 'pie',
      data: pieData,
      options: pieOptions
    })


</script> 
<script>
var xValues = ["Farmer", "Farmer Family", "Direct Support", "Association"];
var yValues = [<?php echo $totalFarmer;?>, <?php echo $totalFamily;?>, <?php echo $TotalSupport; ?>, <?php echo $Totalassociation;?>, 0];
var barColors = ["blue","red", "green","orange","brown"];

new Chart("myChart", {
  type: "bar",
  data: {
    labels: xValues,
    datasets: [{
      backgroundColor: barColors,
      data: yValues
    }]
  },
  options: {
    legend: {display: false},
    title: {
      display: true,
      text: "DFR"
    }
  }
});
</script>

<!-- Gender checking -->
<script>
var xValues = ["Male Farmer","Female Farmer","Male Farmer Family", "Female Farmer Family", "Male Assocation Member", "Female Assocation Member"];
var yValues = [<?php echo $totalMaleFarmer;?>,<?php echo $totalFemaleFarmer;?>,<?php echo $totalMaleFamily;?>, <?php echo $TotalMaleMember;?>, <?php echo $TotalFemaleMember; ?>, 0];
var barColors = ["#06BBCC","#fd7e14", "green","orange","brown"];

new Chart("myChart2", {
  type: "bar",
  data: {
    labels: xValues,
    datasets: [{
      backgroundColor: barColors,
      data: yValues
    }]
  },
  options: {
    legend: {display: false},
    title: {
      display: true,
      text: "Family and Association Member gender"
    }
  }
});
</script>

<!-- Total checking -->
<script>
var xValues = ["Male Farmer Family", "Female Farmer Family", "Male Assocation Member", "Female Assocation Member","Male Farmer Family", "Female Farmer Family", "Male Assocation Member", "Female Assocation Member","Male Farmer Family", "Female Farmer Family", "Male Assocation Member", "Female Assocation Member"];
var yValues = [<?php echo $totalFarmer;?>, <?php echo $totalFamily;?>, <?php echo $TotalSupport; ?>, <?php echo $Totalassociation;?>,<?php echo $totalFarmer;?>, <?php echo $totalFamily;?>, <?php echo $TotalSupport; ?>, <?php echo $Totalassociation;?>,  0];
var barColors = ["#06BBCC","#fd7e14", "green","orange","brown","#06BBCC","#fd7e14", "green","orange","brown","#06BBCC","#fd7e14", "green","orange","brown"];

new Chart("myChart3", {
  type: "bar",
  data: {
    labels: xValues,
    datasets: [{
      backgroundColor: barColors,
      data: yValues
    }]
  },
  options: {
    legend: {display: false},
    title: {
      display: true,
      text: "Family and Association Member gender"
    }
  }
});
</script>

<script>
  $(function () {
    /*
     * Flot Interactive Chart
     * -----------------------
     */
    // We use an inline data source in the example, usually data would
    // be fetched from a server
    var data        = [],
        totalPoints = 100

    function getRandomData() {

      if (data.length > 0) {
        data = data.slice(1)
      }

      // Do a random walk
      while (data.length < totalPoints) {

        var prev = data.length > 0 ? data[data.length - 1] : 50,
            y    = prev + Math.random() * 10 - 5

        if (y < 0) {
          y = 0
        } else if (y > 100) {
          y = 100
        }

        data.push(y)
      }

      // Zip the generated y values with the x values
      var res = []
      for (var i = 0; i < data.length; ++i) {
        res.push([i, data[i]])
      }

      return res
    }

    var interactive_plot = $.plot('#interactive', [
        {
          data: getRandomData(),
        }
      ],
      {
        grid: {
          borderColor: '#f3f3f3',
          borderWidth: 1,
          tickColor: '#f3f3f3'
        },
        series: {
          color: '#3c8dbc',
          lines: {
            lineWidth: 2,
            show: true,
            fill: true,
          },
        },
        yaxis: {
          min: 0,
          max: 100,
          show: true
        },
        xaxis: {
          show: true
        }
      }
    )

    var updateInterval = 500 //Fetch data ever x milliseconds
    var realtime       = 'on' //If == to on then fetch data every x seconds. else stop fetching
    function update() {

      interactive_plot.setData([getRandomData()])

      // Since the axes don't change, we don't need to call plot.setupGrid()
      interactive_plot.draw()
      if (realtime === 'on') {
        setTimeout(update, updateInterval)
      }
    }

    //INITIALIZE REALTIME DATA FETCHING
    if (realtime === 'on') {
      update()
    }
    //REALTIME TOGGLE
    $('#realtime .btn').click(function () {
      if ($(this).data('toggle') === 'on') {
        realtime = 'on'
      }
      else {
        realtime = 'off'
      }
      update()
    })
    /*
     * END INTERACTIVE CHART
     */


    /*
     * LINE CHART
     * ----------
     */
    //LINE randomly generated data

    var sin = [],
        cos = []
    for (var i = 0; i < 14; i += 0.5) {
      sin.push([i, Math.sin(i)])
      cos.push([i, Math.cos(i)])
    }
    var line_data1 = {
      data : sin,
      color: '#3c8dbc'
    }
    var line_data2 = {
      data : cos,
      color: '#00c0ef'
    }
    $.plot('#line-chart', [line_data1, line_data2], {
      grid  : {
        hoverable  : true,
        borderColor: '#f3f3f3',
        borderWidth: 1,
        tickColor  : '#f3f3f3'
      },
      series: {
        shadowSize: 0,
        lines     : {
          show: true
        },
        points    : {
          show: true
        }
      },
      lines : {
        fill : false,
        color: ['#3c8dbc', '#f56954']
      },
      yaxis : {
        show: true
      },
      xaxis : {
        show: true
      }
    })
    //Initialize tooltip on hover
    $('<div class="tooltip-inner" id="line-chart-tooltip"></div>').css({
      position: 'absolute',
      display : 'none',
      opacity : 0.8
    }).appendTo('body')
    $('#line-chart').bind('plothover', function (event, pos, item) {

      if (item) {
        var x = item.datapoint[0].toFixed(2),
            y = item.datapoint[1].toFixed(2)

        $('#line-chart-tooltip').html(item.series.label + ' of ' + x + ' = ' + y)
          .css({
            top : item.pageY + 5,
            left: item.pageX + 5
          })
          .fadeIn(200)
      } else {
        $('#line-chart-tooltip').hide()
      }

    })
    /* END LINE CHART */

    /*
     * FULL WIDTH STATIC AREA CHART
     * -----------------
     */
    var areaData = [[2, 88.0], [3, 93.3], [4, 102.0], [5, 108.5], [6, 115.7], [7, 115.6],
      [8, 124.6], [9, 130.3], [10, 134.3], [11, 141.4], [12, 146.5], [13, 151.7], [14, 159.9],
      [15, 165.4], [16, 167.8], [17, 168.7], [18, 169.5], [19, 168.0]]
    $.plot('#area-chart', [areaData], {
      grid  : {
        borderWidth: 0
      },
      series: {
        shadowSize: 0, // Drawing is faster without shadows
        color     : '#00c0ef',
        lines : {
          fill: true //Converts the line chart to area chart
        },
      },
      yaxis : {
        show: false
      },
      xaxis : {
        show: false
      }
    })

    /* END AREA CHART */

    /*
     * BAR CHART
     * ---------
     */

    var bar_data = {
      data : [[1,10], [2,8], [3,4], [4,13], [5,17], [6,9]],
      bars: { show: true }
    }
    $.plot('#bar-chart', [bar_data], {
      grid  : {
        borderWidth: 1,
        borderColor: '#f3f3f3',
        tickColor  : '#f3f3f3'
      },
      series: {
         bars: {
          show: true, barWidth: 0.5, align: 'center',
        },
      },
      colors: ['#3c8dbc'],
      xaxis : {
        ticks: [[1,'January'], [2,'February'], [3,'March'], [4,'April'], [5,'May'], [6,'June']]
      }
    })
    /* END BAR CHART */

    /*
     * DONUT CHART
     * -----------
     */

    
    /*
     * END DONUT CHART
     */

  })

  /*
   * Custom Label formatter
   * ----------------------
   */
  function labelFormatter(label, series) {
    return '<div style="font-size:13px; text-align:center; padding:2px; color: #fff; font-weight: 600;">'
      + label
      + '<br>'
      + Math.round(series.percent) + '%</div>'
  }
</script>
</body>
</html>

<?php } ?>