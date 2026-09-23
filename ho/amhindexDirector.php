<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$uid=$_SESSION['id'];
if(strlen($_SESSION['hoadmin'])==0)
  { 
    header('location:../index.php');
}
else{
 //include("includes/DB/indexdata.php");

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title> ዳሽቦርድ  </title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">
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

<nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="index.php" class="nav-link">ዋና ሜኑ</a>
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
          <i class="flag-icon flag-icon-et"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right p-0">
        <a href="amhReportDynamic.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> አማርኛ
          </a>
        <a href="ReportDynamic.php" class="dropdown-item active">
            <i class="flag-icon flag-icon-us mr-2"></i> English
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

  <!-- Sidebar -->
  <?php include("includes/amhsidebar.php")?>


 
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"> ዳሽቦርድ </h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">ሆም</a></li>
              <li class="breadcrumb-item active"> ዳሽቦርድ </li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <div class="content">
      <div class="container-fluid">
      <div class="row">

<!-- Column 1 - -->
<div class="col-12 col-sm-6 col-md-3">
  <div class="info-box mb-3">
    <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-users"></i></span>
    <div class="info-box-content">
      <span class="info-box-text">አባላት</span>
      <?php
           $query=mysqli_query($con,"select * from users");
            $nm=0;
            while($row=mysqli_fetch_array($query))
            {
            $nm=$nm+1 ;
            }
          ?>  
         <span class="info-box-number"><?php echo htmlentities($nm); ?></span>
        
    </div>
  </div>
</div>

<!-- Column 2 - -->
<div class="col-12 col-sm-6 col-md-3">
  <div class="info-box">
    <span class="info-box-icon bg-info elevation-1"><i class="fas fa-file"></i></span>

    <div class="info-box-content">
      <span class="info-box-text">እጸዋት ዳታ</span>
      <span class="info-box-number">
        <?php echo htmlentities($ADdata);?>
        <small></small>
      </span>
    </div>
  </div>
</div>

<!-- Column 3 - -->
<div class="col-12 col-sm-6 col-md-3">
  <div class="info-box mb-3">
    <span class="info-box-icon bg-info elevation-1"><i class="fas fa-file"></i></span>
    <div class="info-box-content">
      <span class="info-box-text">እንስሳት ዳታ</span>
      <span class="info-box-number"><?php echo htmlentities($LDdata);?></span>
    </div>
  </div>
</div>

<!-- fix for small devices only -->
<div class="clearfix hidden-md-up"></div>

<!-- Column 4 - -->
<div class="col-12 col-sm-6 col-md-3">
  <div class="info-box mb-3">
    <span class="info-box-icon bg-success elevation-1"><i class="fas fa-file"></i></span>

    <div class="info-box-content">
      <span class="info-box-text">አርሶአደር መልሶማቋቋም ዳታ</span>
      <span class="info-box-number"><?php echo htmlentities($DFRdata);?></span>
    </div>
  </div>
</div>
</div>


        <div class="row">
          
          <!-- /.col-md-6 -->
          <div class="col-lg-6">
            <div class="card">
              <div class="card-header border-0">
                <div class="d-flex justify-content-between">
                  <h3 class="card-title">
                  <i class="far fa-chart-bar"></i>
                  አጠቃላይ ዳታ ሪፖርት</h3>
                  <a href="javascript:void(0);">ሪፖርት ተመልከት</a>
                </div>
              </div>
              <div class="card-body">
                <div class="d-flex">
                  
                  <p class="ml-auto d-flex flex-column text-right">
                    <span class="text-success">
                     
                    </span>
                    <span class="text-muted"></span>
                  </p>
                </div>
                <!-- /.d-flex -->

                <div class="position-relative mb-4">
                  <canvas id="total-chart" height="250"></canvas>
                </div>

                <div class="d-flex flex-row justify-content-end">
                  <span class="mr-2">
                    <i class="fas fa-square " style="color:#40E0D0;"></i> የጸደቁ ዳታ
                  </span>
                  <span class="mr-2">
                    <i class="fas fa-square " style="color:#C71585;"></i> በሂደት ያሉ ዳታ
                  </span>
                  <span>
                    <i class="fas fa-square " style="color:#0000CD;"></i>ያልጸደቁ ዳታ
                  </span>
                </div>
              </div>
            </div>
            


          </div>
          <!-- /.col-md-6 -->
          <div class="col-md-6">
            
              <div class="card ">
                <div class="card-header">
                  <h3 class="card-title">Total Complain</h3>
                </div>
                <div class="card-body">
                  <div class="position-relative mb-4">
                  <canvas id="complain" style="min-height: 250px; height: 300px; max-height: 250px; max-width: 100%;" height="300"></canvas>
                  </div>

                  <div class="d-flex flex-row justify-content-end">
                  <span class="mr-2">
                    <i class="fas fa-square " style="color:#40E0D0;"></i>የጸደቁ ዳታ
                  </span>
                  <span class="mr-2">
                    <i class="fas fa-square " style="color:#C71585;"></i> በሂደት ያሉ ዳታ
                  </span>
                  <span>
                    <i class="fas fa-square " style="color:#0000CD;"></i> ያልጸደቁ ዳታ
                  </span>
                </div>
                </div>
              </div>
            
          </div>
        </div>
        <!-- /.row -->

        <div class="row">
          <div class="col-md-6">
            <div class="card ">
              <div class="card-header">
                <h3 class="card-title">ቀላል ሪፖርት</h3>
              </div>
              <div class="card-body">
                <canvas id="pieChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
              </div>
              <!-- /.card-body -->
            </div>
          </div>

          

        </div>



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

<script src="../assets/plugins/flot/jquery.flot.js"></script>
<script src="../assets/plugins/flot/plugins/jquery.flot.resize.js"></script>
<script src="../assets/plugins/flot/plugins/jquery.flot.pie.js"></script>
<script>
$(function () {
  'use strict'

  var ticksStyle = {
    fontColor: '#495057',
    fontStyle: 'bold'
  }

  var mode = 'index'
  var intersect = true

  var $salesChart = $('#total-chart')
  // eslint-disable-next-line no-unused-vars
  var salesChart = new Chart($salesChart, {
    type: 'bar',
    data: {
      labels: ['AD', 'LD', 'DFR', 'Livestock'],
      datasets: [
        {
          backgroundColor: '#40E0D0',
          borderColor: '#40E0D0',
          data: [<?php echo $ADdatap;?>, 0, 0, 0]
        },
        {
          backgroundColor: '#C71585',
          borderColor: '#C71585',
          data: [<?php echo $ADdataNotap;?>, 0, 0, 0]
        },
        {
          backgroundColor: '#0000CD',
          borderColor: '#0000CD',
          data: [2, 0, 0, 0]
        }
      ]
    },
    options: {
      maintainAspectRatio: false,
      tooltips: {
        mode: mode,
        intersect: intersect
      },
      hover: {
        mode: mode,
        intersect: intersect
      },
      legend: {
        display: false
      },
      scales: {
        yAxes: [{
          // display: false,
          gridLines: {
            display: true,
            lineWidth: '41px',
            lineHeight:'41px',
            color: 'rgba(0, 0, 0, .2)',
            zeroLineColor: '#008080',
          },
          ticks: $.extend({
            beginAtZero: true,
            callback: function (value) {
              if (value >= 1000) {
                value /= 1000
                value += 'k'
              }

              return value
            }
          }, ticksStyle)
        }],
        xAxes: [{
          //display: true,
          gridLines: {
            display: true,
            lineWidth: '41px',
            lineHeight:'41px',
            color: 'rgba(0, 0, 0, .2)',
            zeroLineColor: '#008080',
          },
          ticks: ticksStyle
        }]
      }
    }
  })

  var $visitorsChart = $('#visitors-chart')
  // eslint-disable-next-line no-unused-vars
  var visitorsChart = new Chart($visitorsChart, {
    data: {
      labels: ['Bole', 'Yeka', 'Arada', 'Gulale', 'Kirkos', 'Lemi Kura'],
      datasets: [{
        type: 'line',
        data: [8, 2, 4, 17, 11, 18],
        backgroundColor: 'transparent',
        borderColor: '#FFA500',
        pointBorderColor: '#FFA500',
        pointBackgroundColor: '#228B22',
        fill: false,
        pointHoverBackgroundColor: '#007bff',
        pointHoverBorderColor    : '#007bff'
      }
     ]
    },
    options: {
      maintainAspectRatio: false,
      tooltips: {
        mode: mode,
        intersect: intersect
      },
      hover: {
        mode: mode,
        intersect: intersect
      },
      legend: {
        display: false
      },
      scales: {
        yAxes: [{
          // display: false,
          gridLines: {
            display: true,
            lineWidth: '4px',
            color: 'rgba(0, 0, 0, .2)',
            zeroLineColor: '#008080'
          },
          ticks: $.extend({
            beginAtZero: true,
            suggestedMax: 20
          }, ticksStyle)
        }],
        xAxes: [{
          display: true,
          gridLines: {
            display: false
          },
          ticks: ticksStyle
        }]
      }
    }
  })


    //-------------
    //- PIE CHART -
    //-------------
    
    var donutData        = {
      labels: [
          'AD',
          'LD',
          'DFR',
      ],
      datasets: [
        {
          data: [<?php echo $ADdata;?>,<?php echo $LDdata;?>,<?php echo $DFRdata;?>],
          backgroundColor : ['#00c0ef', '#3c8dbc', '#6A5ACD'],
        }
      ]
    }

    var pieChartCanvas = $('#pieChart').get(0).getContext('2d')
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



    var complainData        = {
      labels: [
          'Remarked Complain',
          'UnRemarked Complain',
      ],
      datasets: [
        {
          data: [500,400],
          backgroundColor : [ '#00a65a', '#f39c12'],
        }
      ]
    }
    var pieChart = $('#complain').get(0).getContext('2d')
    var pieData        = complainData;
    var pieOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }

    
   
    new Chart(pieChart, {
      type: 'pie',
      data: pieData,
      options: pieOptions
    })
})

// lgtm [js/unused-local-variable]
</script>
</body>
</html>

<?php } ?>