<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid=$_SESSION['id'];
include('graph/variables.php');
if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
}
else{
 
?>
<?php //include("graph/graphdata.php")?>
<?php //include("graph/ldgraphdata.php")?>
<?php include("graph/bendata.php")?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard </title>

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
  <?php include("includes/header.php")?>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php")?>


 
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">የንብ ቀፎ ሪፖርት</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="indexhigher.php">Home</a></li>
              <li class="breadcrumb-item active">Report </li>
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
     
      
      
    <?php if ($row['ldModule'] == 'on') 
        { $checked = 'checked';?>
          <div class="row">
              <div class="col-md-12">
                  <h1 class="page-head-line">  </h1>
              </div>
          </div>
          <div class="row">

          <?php  
        $qp=mysqli_query($con,"select * from permissions where users_id = '$uid'");
          while($rowp=mysqli_fetch_array($qp))
          {
            ?> 
              <?php
              if ($rowp['beens'] == 'on') {?>
                <!-- Column 1 - -->
                <div class="col-12 col-sm-6 col-md-3">
                        <div class="info-box mb-3">
                          <span class="info-box-icon  elevation-1"><i class="fas fa-tachometer-alt"></i></span>

                          <div class="info-box-content">
                            <span class="info-box-text">የንብ ቀፎ ብዛት </span>
                            <span class="info-box-number"> <?php echo $totalbeen;?></span>

                          </div>
                        </div>
                  </div>
                  <!-- Column 1 - -->
                  <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_viewbeeninfo.php">
                        <div class="info-box mb-3">
                          <span class="info-box-icon  elevation-1"><i class="fas fa-tachometer-alt"></i></span>

                          <div class="info-box-content">
                            <span class="info-box-text">የዘመናዊ ቀፎ ብዛት </span>
                            <span class="info-box-number"> <?php echo $sumh1;?></span>

                          </div>
                        </div>
                        </a>
                      </div>

                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_viewbeeninfo.php">
                        <div class="info-box mb-3">
                          <span class="info-box-icon  elevation-1"><i class="fas fa-tachometer-alt"></i></span>

                          <div class="info-box-content">
                            <span class="info-box-text">የሽግግር ቀፎ ብዛት </span>
                            <span class="info-box-number"> <?php echo $sumh2;?></span>

                          </div>
                        </div>
                        </a>
                      </div>

                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_viewbeeninfo.php">
                        <div class="info-box mb-3">
                          <span class="info-box-icon  elevation-1"><i class="fas fa-tachometer-alt"></i></span>

                          <div class="info-box-content">
                            <span class="info-box-text">የባህላዊ ቀፎ ብዛት </span>
                            <span class="info-box-number"> <?php echo $sumh3;?></span>

                          </div>
                        </div>
                        </a>
                      </div>
   
                      
                    <?php }?>

            <?php } ?>
          </div>
      <?php } ?>


          <!-- =========== LD Graph =============== -->
        <?php if ($row['ldModule'] == 'on') 
        { $checked = 'checked';?>

          <!-- <div class="row">
              <div class="col-md-12">
                  <h1 class="page-head-line">Total Graphs </h1>
              </div>
          </div> -->
         <div class="row">
          <div class="col-lg-6">
            <div class="card">
              <div class="card-header border-0">
                <div class="d-flex justify-content-between">
                  <h3 class="card-title">LD Data </h3>
                  <a href="javascript:void(0);">LD Report</a>
                </div>
              </div>
              <div class="card-body">

                <div class="position-relative mb-4">
                  <!-- <canvas id="visitors-chart" height="200"></canvas> -->
                  <canvas id="lmyChart" height="200"></canvas>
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
                  <h3 class="card-title">LD Data </h3>
                  <a href="javascript:void(0);">LD Report</a>
                </div>
              </div>
              <div class="card-body">

                <div class="position-relative mb-4">
                  <!-- <canvas id="visitors-chart" height="200"></canvas> -->
                  <canvas id="ldmyChart" height="200"></canvas>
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
                <h3 class="card-title">የዘመናዊ ቀፎ</h3>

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
          </div>

          <div class="col-lg-6">
          <div class="card ">
              <div class="card-header">
                <h3 class="card-title">የሽግግር ቀፎ</h3>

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
                <canvas id="donutChart1" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
              </div>
              <!-- /.card-body -->
            </div>
          </div>

          <div class="col-lg-6">
          <div class="card ">
              <div class="card-header">
                <h3 class="card-title">የባህላዊ ቀፎ</h3>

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
                <canvas id="donutChart2" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
              </div>
              <!-- /.card-body -->
            </div>
          </div>


          <!-- /.col-md-6 -->
          <div class="col-lg-6">
          <div class="card ">
              <div class="card-header">
                <h3 class="card-title">እርባታው የሚከናወነው</h3>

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
                <canvas id="lchart3" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->
          </div>
          <!-- /.col-md-6 -->
        </div>
        <!-- /.row -->

        <div class="row">
        <div class="col-lg-6">
            <div class="card">
              <div class="card-header border-0">
                <div class="d-flex justify-content-between">
                  <h3 class="card-title">የተገኘ ምርት በኪ/ግ</h3>
                  <a href="javascript:void(0);">LD Report</a>
                </div>
              </div>
              <div class="card-body">

                <div class="position-relative mb-4">
                  <!-- <canvas id="visitors-chart" height="200"></canvas> -->
                  <canvas id="ldmyChart1" height="200"></canvas>
                </div>

                
              </div>
            </div>
            <!-- /.card -->

            <!-- /.card -->
          </div>

        </div>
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
    //- DONUT CHART - ዘመናዊ 
    //-------------
    var donutChartCanvas = $('#donutChart').get(0).getContext('2d')
    var donutData        = {
      labels: [
          'ዘመናዊ ንብ ያለው = <?php echo $mhbeen1;?>',
          'ዘመናዊ ንብ የሌለው = <?php echo $mhbeen2;?>',
         
      ],
      datasets: [ 
        {
          data: [<?php echo $mhbeen1;?>,<?php echo $mhbeen2;?>],
          backgroundColor : ['#f39c12','#3c8dbc', '#00c0ef', '#d2d6de'],
        }
      ]
    }
    var donutOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    new Chart(donutChartCanvas, {
      type: 'doughnut',
      data: donutData,
      options: donutOptions
    })




    //-------------
    //- DONUT CHART - የሽግግር 
    //-------------
    var donutChartCanvas1 = $('#donutChart1').get(0).getContext('2d')
    var donutData1        = {
      labels: [
          'የሽግግር ንብ ያለው = <?php echo $trnhbeen1;?>',
          'የሽግግር ንብ የሌለው = <?php echo $trnhbeen2;?>',
         
      ],
      datasets: [ 
        {
          data: [<?php echo $trnhbeen1;?>,<?php echo $trnhbeen2;?>],
          backgroundColor : ['#00c0ef','brown', '#00c0ef', '#d2d6de'],
        }
      ]
    }
    var donutOptions1     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    new Chart(donutChartCanvas1, {
      type: 'pie',
      data: donutData1,
      options: donutOptions1
    })



    //-------------
    //- DONUT CHART - የባህላዊ 
    //-------------
    var donutChartCanvas2 = $('#donutChart2').get(0).getContext('2d')
    var donutData2        = {
      labels: [
          'የባህላዊ ንብ ያለው = <?php echo $trdhbeen1;?>',
          'የባህላዊ ንብ የሌለው = <?php echo $trdhbeen2;?>',
         
      ],
      datasets: [ 
        {
          data: [<?php echo $trdhbeen1;?>,<?php echo $trdhbeen2;?>],
          backgroundColor : ['#d2d6de','#00c0ef', '#00c0ef', '#d2d6de'],
        }
      ]
    }
    var donutOptions2     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(donutChartCanvas2, {
      type: 'doughnut',
      data: donutData2,
      options: donutOptions2
    })


    

    //-------------
    //- PIE CHART -
    //-------------
    // Get context with jQuery - using jQuery's .get() method.
    var pieChartCanvas = $('#lchart3').get(0).getContext('2d')
    var pieDatas        = {
      labels: [
          'በራስ ይዞታ/ስፋት = <?php echo $totstad1;?>',
          'በመንግስት ሼድ/ብዛት = <?php echo $totstad2;?>'
      ],
      datasets: [ 
        {
          data: [<?php echo $totstad1;?>,<?php echo $totstad2;?>],
          backgroundColor : ['green', 'red',],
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





<!-- ==================================== -->
 <!-- === LD Report ===================== -->
  <!--  -->
<script>
var xValues = ["ንብ ያለው ብዛት = <?php echo $tothbeen;?>", "ንብ የሌለው ብዛት = <?php echo $tothnbeen;?>"];
var yValues = [<?php echo $tothbeen;?>, <?php echo $tothnbeen;?>, 0];
var barColors = ["green","blue"];

new Chart("lmyChart", {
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
      text: ""
    }
  }
});
</script>

<script>
var xValues = ["ከዘመናዊ  = <?php echo $p1;?>", "ከሽግግር = <?php echo $p2;?>","ከባህላዊ = <?php echo $p3;?>","ጠቅላላ የተገኘ = <?php echo $p4;?>"];
var yValues = [<?php echo $p1;?>, <?php echo $p2;?>,  <?php echo $p3;?>,  <?php echo $p4;?>, 0];
var barColors = ["orange","brown","blue","green"];

new Chart("ldmyChart1", {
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
      text: ""
    }
  }
});
</script>


<script>
var xValues = ["በማህበር = <?php echo $totst2;?>", "በተቋም = <?php echo $totst3;?>","በግል = <?php echo $totst1; ?>"];
var yValues = [<?php echo $totst2;?>, <?php echo $totst3;?>, <?php echo $totst1; ?>, 0];
var barColors = ["Orange","red", "brown","blue","orange"];

new Chart("ldmyChart", {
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
      text: "አደረጃጀት"
    }
  }
});
</script>

</body>
</html>

<?php } ?>