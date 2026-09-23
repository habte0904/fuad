<?php session_start();
error_reporting(0);
include('includes/config.php');
$userid=$_SESSION['id'];
$worksplace=0;
$colles=0;
	  
$querysv=mysqli_query($con,"select * from user_profile where email='".$_SESSION['ilogin']."'");
    while($row=mysqli_fetch_array($querysv)) 
    {
        $colles =$row['work_place'];
    }
if(strlen($_SESSION['scadmin'])==0)
  { 
    header('location:../../../index.php');
}
else{ 

  /* ================= New registered Trainees ====================== */
      $query=mysqli_query($con,"select * from new_registered_trianees where collage_id='$colles'");
      $no=0;
      $totalRegularMale=0;
      $totalRegularFemale=0;
      $totalExtensionMale=0;
      $totalExtensionFemale=0;
      $TotalPerCollege=0;


      $totalregular=0;
      $totalaExtension=0;
      $TotalPerCollege=0;
    while($row=mysqli_fetch_array($query))
    {
      $no=$no +1 ;
      $totalRegularMale =  $totalRegularMale+$row['regular_male'];
      $totalRegularFemale = $totalRegularFemale + $row['regular_female'];
      $totalregular =  $totalRegularMale+ $totalRegularFemale;

      $totalExtensionMale = $totalExtensionMale + $row['extension_male'];
      $totalExtensionFemale =  $totalExtensionFemale + $row['extension_female'];
      $totalaExtension = $totalExtensionMale+ $totalExtensionFemale;

      $TotalPerCollege = $totalregular+ $totalaExtension;
    }


     /* ================ Enterprise information data ===================== */
     $queryss=mysqli_query($con,"select * from enterprises_list where collage_id ='$colles'");
     $enterpriseno=0;
    
   while($row=mysqli_fetch_array($queryss))
   {
     $enterpriseno=$enterpriseno +1 ;
   }
    /* ================ Trainers information data ===================== */
    $querytrainer =mysqli_query($con,"select * from trainer_information where collage_id='$colles'");
    $tno=0;
    $totalMale=0;
    $totalFemale=0;
    while($row=mysqli_fetch_array($querytrainer))
    {
      $tno=$tno +1;

      if($row['gender']=='Male'){
        $totalMale =  $totalMale+1;
      }else{
        $totalFemale =  $totalFemale + 1;
      }
   
      
     
    }
    
    ?>       
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="">
    <meta name="author" content="Dashboard">
    <meta name="keyword" content="Dashboard, Bootstrap, Admin, Template, Theme, Responsive, Fluid, Retina">

    <title>TVET | Trainees Dashboard</title>

    <!-- Bootstrap core CSS -->
    <link href="assets/css/bootstrap.css" rel="stylesheet">
    <!--external css-->
    <link href="assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
    <link rel="stylesheet" type="text/css" href="assets/css/zabuto_calendar.css">
    <link rel="stylesheet" type="text/css" href="assets/js/gritter/css/jquery.gritter.css" />
    <link rel="stylesheet" type="text/css" href="assets/lineicons/style.css">    
    
    <!-- Custom styles for this template -->
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="assets/css/style-responsive.css" rel="stylesheet">

    <script src="assets/js/chart-master/Chart.js"></script>
    
   
		<style type="text/css">
.highcharts-figure, .highcharts-data-table table {
    min-width: 300px; 
    max-width: 800px;
}


.highcharts-data-table table {
	font-family: Verdana, sans-serif;
	border-collapse: collapse;
	border: 1px solid #EBEBEB;
	margin: 10px auto;
	text-align: center;
	width: 100%;
	max-width: 500px;
}
.highcharts-data-table caption {
    padding: 1em 0;
    font-size: 1.2em;
    color: #555;
}
.highcharts-data-table th {
	font-weight: 600;
    padding: 0.5em;
}
.highcharts-data-table td, .highcharts-data-table th, .highcharts-data-table caption {
    padding: 0.5em;
}
.highcharts-data-table thead tr, .highcharts-data-table tr:nth-child(even) {
    background: #f8f8f8;
}
.highcharts-data-table tr:hover {
    background: #f1f7ff;
}
			


#containerdep {
    height: 500px;
}

.highcharts-data-table table {
    font-family: Verdana, sans-serif;
    border-collapse: collapse;
    border: 1px solid #EBEBEB;
    margin: 10px auto;
    text-align: center;
    width: 100%;
    max-width: 500px;
}
.highcharts-data-table caption {
    padding: 1em 0;
    font-size: 1.2em;
    color: #555;
}
.highcharts-data-table th {
    font-weight: 600;
    padding: 0.5em;
}
.highcharts-data-table td, .highcharts-data-table th, .highcharts-data-table caption {
    padding: 0.5em;
}
.highcharts-data-table thead tr, .highcharts-data-table tr:nth-child(even) {
    background: #f8f8f8;
}
.highcharts-data-table tr:hover {
    background: #f1f7ff;
}

#csv {
    display: none;
}

		</style>
 
  </head>

  <body>
<script src="../../Highcharts/code/highcharts.js"></script>
<script src="../../Highcharts/code/modules/data.js"></script>
<script src="../../Highcharts/code/modules/drilldown.js"></script>
<script src="../../Highcharts/code/modules/exporting.js"></script>
<script src="../../Highcharts/code/modules/export-data.js"></script>
<script src="../../Highcharts/code/modules/accessibility.js"></script>
<script src="../../Highcharts/code/modules/sankey.js"></script>
<script src="../../Highcharts/code/modules/dependency-wheel.js"></script>
	  
<script src="../../Highcharts/code/modules/networkgraph.js"></script>



  <section id="container" >
<?php include("includes/Commonheader.php");?>
<?php include("includes/commonSidebar.php");?>
      <section id="main-content">
          <section class="wrapper">
			  
			  <div class="row mt">
			 <div class="col-sm-3">
				   <card>
					   <div class="form-panel" id="simpletab" style="background:#00ace6; color:white;">
						   <p>Trainees</p>
						   <h2><?php echo htmlentities($TotalPerCollege);?></h2>
					   </div>
				 </card>
			</div>
			
			 <div class="col-sm-3">
				   <card>
					    <div class="form-panel" id="simpletab" style="background:#00e600;color:white;">
						   <p>Trainers</p>
							<h2> <?php echo htmlentities($tno);?></h2>
					   </div>
				 </card>
			</div>
			<div class="col-sm-3">
				   <card>
					    <div class="form-panel" id="simpletab" style="background: #e67300;color:white;">
						   <p>Enterprise</p>
							<h2> <?php echo htmlentities($enterpriseno);?></h2>
					   </div>
				 </card>
			</div>
			 <div class="col-sm-3">
				   <card>
					    <div class="form-panel" id="simpletab" style="background:#ff0055;color:white;">
						   <p>Others</p>
							<h2 > 0</h2>
					   </div>
				 </card>
			</div>
			
		</div>
			  
          <div class="row mt">
                   <div class="col-sm-8">
						<div class="form-panel" >                 
							<figure class="highcharts-figure ">
							<div id="containers"></div>
							</figure>
						</div>
					  
			  		</div>
			  		<div class="col-sm-4">
						<div class="form-panel" >             
							  <card>
                                
                                    <script type="text/javascript">
                                    function timedMsg()
                                      {
                                        var t=setInterval("change_time();",1000);
                                      }
                                    function change_time()
                                    {
                                      var d = new Date();
                                      var curr_hour = d.getHours();
                                      var curr_min = d.getMinutes();
                                      var curr_sec = d.getSeconds();
                                      if(curr_hour > 12)
                                        curr_hour = curr_hour - 12;
                                      document.getElementById('Hour').innerHTML =curr_hour+':';
                                        document.getElementById('Minut').innerHTML=curr_min+':';
                                        document.getElementById('Second').innerHTML=curr_sec;
                                    }
                                    timedMsg();   
                                    </script>
                                    <table>
                                      <tr>
                                      <td >Current time is :</td>

                                      <td id="Hour" style="color:black;font-size:X-large;"></td>
                                      <td id="Minut" style="color:black;font-size:x-large;"></td>
                                      <td id="Second" style="color:black;font-size:x-large;"></td>
                                      <tr>
                                    </table>
                                          <?php
                                          echo "Today is " . date("l");
                                          ?>
                                          
                                    <script LANGUAGE="JavaScript">
                                    monthnames = new Array("January","Februrary","March","April","May","June","July","August","September","October","November","Decemeber");
                                    var linkcount=0;
                                    function addlink(month, day, href) {
                                    var entry = new Array(3);
                                    entry[0] = month;
                                    entry[1] = day;
                                    entry[2] = href;
                                    this[linkcount++] = entry;
                                    }
                                    Array.prototype.addlink = addlink;
                                    linkdays = new Array();
                                    monthdays = new Array(12);
                                    monthdays[0]=31;
                                    monthdays[1]=28;
                                    monthdays[2]=31;
                                    monthdays[3]=30;
                                    monthdays[4]=31;
                                    monthdays[5]=30;
                                    monthdays[6]=31;
                                    monthdays[7]=31;
                                    monthdays[8]=30;
                                    monthdays[9]=31;
                                    monthdays[10]=30;
                                    monthdays[11]=31;
                                    todayDate=new Date();
                                    thisday=todayDate.getDay();
                                    thismonth=todayDate.getMonth();
                                    thisdate=todayDate.getDate();
                                    thisyear=todayDate.getYear();
                                    thisyear = thisyear % 100;
                                    thisyear = ((thisyear < 50) ? (2000 + thisyear) : (1900 + thisyear));
                                    if (((thisyear % 4 == 0) 
                                    && !(thisyear % 100 == 0))
                                    ||(thisyear % 400 == 0)) monthdays[1]++;
                                    startspaces=thisdate;
                                    while (startspaces > 7) startspaces-=7;
                                    startspaces = thisday - startspaces + 1;
                                    if (startspaces < 0) startspaces+=7;
                                    document.write("<table border=0 bgcolor=white width=297 height=260");
                                    document.write("bordercolor=black><font color=black>");
                                    document.write("<tr><td colspan=7><center><strong>" 
                                    + monthnames[thismonth] + " " + thisyear 
                                    + "</strong></center></font></td></tr>");
                                    document.write("<tr>");
                                    document.write("<td align=center>Su</td>");
                                    document.write("<td align=center>M</td>");
                                    document.write("<td align=center>Tu</td>");
                                    document.write("<td align=center>W</td>");
                                    document.write("<td align=center>Th</td>");
                                    document.write("<td align=center>F</td>");
                                    document.write("<td align=center>Sa</td>"); 
                                    document.write("</tr>");
                                    document.write("<tr>");
                                    for (s=0;s<startspaces;s++) {
                                    document.write("<td> </td>");
                                    }
                                    count=1;
                                    while (count <= monthdays[thismonth]) {
                                    for (b = startspaces;b<7;b++) {
                                    linktrue=false;
                                    document.write("<td>");
                                    for (c=0;c<linkdays.length;c++) {
                                    if (linkdays[c] != null) {
                                    if ((linkdays[c][0]==thismonth + 1) && (linkdays[c][1]==count)) {
                                    document.write("<a href=\"" + linkdays[c][2] + "\">");
                                    linktrue=true;
                                          }
                                      }
                                    }
                                    if (count==thisdate) {
                                    document.write("<font color='red'><strong>");
                                    }
                                    if (count <= monthdays[thismonth]) {
                                    document.write(count);
                                    }
                                    else {
                                    document.write(" ");
                                    }
                                    if (count==thisdate) {
                                    document.write("</strong></font>");
                                    }
                                    if (linktrue)
                                    document.write("</a>");
                                    document.write("</td>");
                                    count++;
                                    }
                                    document.write("</tr>");
                                    document.write("<tr>");
                                    startspaces=0;
                                    }
                                    document.write("</table></p>");
                                    </script>
                                    <SCRIPT LANGUAGE="JavaScript">
                                    var timee;

                                    function stopClock(){
                                    clearTimeout(timee);
                                    }


                                    function yourClock(){
                                    var nd = new Date();
                                    var h, m, s;
                                    var time=" ";
                                    h = nd.getHours();
                                    m = nd.getMinutes();
                                    s = nd.getSeconds();
                                    if (s <=9) s="0" + s;
                                    if (m <=9) m="0" + m;
                                    if (h <=9) h="0" + h;
                                    time+=h+":"+m+":"+s;
                                    document.the_clock.the_time.value=time;
                                    timee=setTimeout("yourClock()",1000);
                                    }


                                    </script>
                              </card>          
						  </div>
						 <div class="form-panel" >  
							 <figure class="highcharts-figure">
								<div id="containerdep"></div>
							</figure>
						 </div>
			 		 </div>
					
           </div>
          


			  




<script type="text/javascript">
// Create the chart
Highcharts.chart('containers', {
    chart: {
        type: 'column'
    },
    title: {
        text: 'Report of Trainees per Year '
    },
    accessibility: {
        announceNewData: {
            enabled: true
        }
    },
    xAxis: {
        type: 'category'
    },
    yAxis: {
        title: {
            text: 'Number of Trainees'
        }

    },
    legend: {
        enabled: false
    },
    plotOptions: {
        series: {
            borderWidth: 0,
            dataLabels: {
                enabled: true,
                format: '{point.y:.1f}%'
            }
        }
    },

    tooltip: {
        headerFormat: '<span style="font-size:11px">{series.name}</span><br>',
        pointFormat: '<span style="color:{point.color}">{point.name}</span>: <b>{point.y:.2f}%</b> of total<br/>'
    },

    series: [
        {
            name: "Trainees Data",
            colorByPoint: true,
            data: [
                {
                    name: "Total Trainees",
                    y: <?php echo   $TotalPerCollege?>,
                    drilldown: " Trainees"
                },
                {
                    name: "Regular Trainees",
                    y:  <?php echo   $totalregular?>,
                    drilldown: "Regular Trainees"
                },
                {
                    name: "Extension Trainees",
                    y:  <?php echo   $totalaExtension?>,
                    drilldown: "Extension Trainees"
                }
            ]
        }
    ],
    drilldown: {
        
    }
});
		</script>
			  
<!--  ============================================= -->
			  	<script type="text/javascript">
Highcharts.chart('containerdep', {

    title: {
        text: 'To Show Dependency'
    },

    accessibility: {
        point: {
            valueDescriptionFormat: '{index}. From {point.from} to {point.to}: {point.weight}.'
        }
    },

    series: [{
        keys: ['from', 'to', 'weight'],
        data: [
              ['New trainees', 'Transferred Dropout', 5],
			['New trainees', 'Completed Dropout', 1],
			['New trainees', 'New Physical Disability', 1],
			['New trainees', 'Senior Physical Disability', 1],
			['Senior trainees', 'Transferred Dropout', 1],
			['Senior trainees', 'Completed Dropout', 5],
			['Senior trainees', 'Senior Physical Disability', 1],
			['Transferred trainees', 'Transferred Dropout', 1],
			['Transferred trainees', 'Completed Dropout', 1],
			['Transferred trainees', 'New Physical Disability', 5],
			['Transferred trainees', 'Senior Physical Disability', 1],
			['Completed trainees', 'Transferred Dropout', 1],
			['Completed trainees', 'Completed Dropout', 1],
			['Completed trainees', 'New Physical Disability', 1],
			['Completed trainees', 'Senior Physical Disability', 5],
			['Transferred Dropout', 'Angola', 2],
			['Transferred Dropout', 'Senegal', 1],
			['Transferred Dropout', 'Morocco', 1],
			['New Physical Disability', 'Senior Physical Disability', 1],
			['Senior Physical Disability', 'New Physical Disability', 1],
		
        ],
        type: 'dependencywheel',
        name: 'Dependency wheel series',
        dataLabels: {
            color: '#333',
            textPath: {
                enabled: true,
                attributes: {
                    dy: 5
                }
            },
            distance: 10
        },
        size: '95%'
    }]

});

		</script>
			  
			  
	
			  <!-- =================-->
	<script type="text/javascript">
// Add the nodes option through an event call. We want to start with the parent
// item and apply separate colors to each child element, then the same color to
// grandchildren.
Highcharts.addEvent(
    Highcharts.Series,
    'afterSetOptions',
    function (e) {
        var colors = Highcharts.getOptions().colors,
            i = 0,
            nodes = {};

        if (
            this instanceof Highcharts.seriesTypes.networkgraph &&
            e.options.id === 'lang-tree'
        ) {
            e.options.data.forEach(function (link) {

                if (link[0] === 'TVET') {
                    nodes['TVET'] = {
                        id: 'TVET',
                        marker: {
                            radius: 20
                        }
                    };
                    nodes[link[1]] = {
                        id: link[1],
                        marker: {
                            radius: 10
                        },
                        color: colors[i++]
                    };
                } else if (nodes[link[0]] && nodes[link[0]].color) {
                    nodes[link[1]] = {
                        id: link[1],
                        color: nodes[link[0]].color
                    };
                }
            });

            e.options.nodes = Object.keys(nodes).map(function (id) {
                return nodes[id];
            });
        }
    }
);

Highcharts.chart('containernetwork', {
    chart: {
        type: 'networkgraph',
        height: '100%'
    },
    title: {
        text: 'The TVET Departement Chain Tree'
    },
   
    plotOptions: {
        networkgraph: {
            keys: ['from', 'to'],
            layoutAlgorithm: {
                enableSimulation: true,
                friction: -0.9
            }
        }
    },
    series: [{
        dataLabels: {
            enabled: true,
            linkFormat: ''
        },
        id: 'lang-tree',
        data: [
            ['TVET', 'Trainees'],
            ['TVET', 'Trainers'],
            ['TVET', 'Industry Extension'],
            ['TVET', 'ICT'],
            ['TVET', 'Communication'],
            ['TVET', 'Human Resource'],
            /* ======================== */
            ['Trainees', 'New Trainees'],
            ['Trainees', 'Senior Trainees'],
            ['Trainees', 'New Physical Disable'],
            ['Trainees', 'Senior Physical Disable'],

            ['New Trainees', 'Register New Trainees'],
            ['New Trainees', 'Edit New Trainees'],
            ['New Trainees', 'View New Trainees'],
            ['New Trainees', 'Delete New Trainees'],

            ['Senior Trainees', 'Register Senior Trainees'],
            ['Senior Trainees', 'Edit Senior Trainees'],
            ['Senior Trainees', 'View Senior Trainees'],
            ['Senior Trainees', 'Delete Senior Trainees'],

            /* ========================= */
            ['Trainers', 'Trainers Infromation'],
            ['Trainers', 'Status Scholarship'],

            ['Trainers Infromation', 'Register Trainers Infromation'],
            ['Trainers Infromation', 'Edit Trainers Infromation'],
            ['Trainers Infromation', 'View Trainers Infromation'],
            ['Trainers Infromation', 'Delete Trainers Infromation'],

            ['Status Scholarship', 'Register Status Scholarship'],
            ['Status Scholarship', 'Edit Status Scholarship'],
            ['Status Scholarship', 'View Status Scholarship'],
            ['Status Scholarship', 'Delete Status Scholarship'],

             /* ======================== */
            ['Industry Extension', 'Enterprise'],
            ['Industry Extension', 'Profession'],

            ['Enterprise', 'Construction Enterprise'],
            ['Enterprise', 'Manufacture Enterprise'],
            ['Enterprise', 'Trade Enterprise'],
            ['Enterprise', 'Service Enterprise'],

            ['Profession', 'Register Profession'],
            ['Profession', 'Edit Profession'],
            ['Profession', 'View Profession'],
            ['Profession', 'Delete Profession'],


             /* ======================== */
            ['ICT', 'Network Adminstrator'],
            ['ICT', 'Maintains'],
            ['ICT', 'Software Developer'],
            ['ICT', 'Database Adminstrator'],

            ['Network Adminstrator', 'Network Maintains'],
            ['Network Adminstrator', 'Network Installation'],
            ['Network Adminstrator', 'Write Network Document'],
            ['Network Adminstrator', 'Network Configuration'],
            ['Network Adminstrator', 'Troubleshoot '],

            ['Maintains', 'Computer Maintains'],
            ['Maintains', 'Hardware Maintains'],
            ['Maintains', 'Software Maintains'],
            ['Maintains', 'Troubleshoot problem'],

            ['Software Developer', 'Develop website'],
            ['Software Developer', 'Arrange Document'],
            ['Software Developer', 'Code Frontend'],
            ['Software Developer', 'Solve problem'],

            ['Database Adminstrator', 'Arrange File'],
            ['Database Adminstrator', 'Create Database'],
            ['Database Adminstrator', 'Control Backup'],
            ['Database Adminstrator', 'Update Database'],

             /* ======================== */
            ['Communication', 'File'],
            ['Communication', 'Comment'],
            ['Communication', 'Like'],
            ['Communication', 'New members'],
           
            ['File', 'Write File'],
            ['File', 'Edit File'],
            ['File', 'Upload/post File'],
            ['File', 'Delete File'],

            ['Comment', 'Write Comment'],
            ['Comment', 'Approve Comment '],
            ['Comment', 'Delete Comment'],
            ['Comment', 'Edite Comment'],

            ['Like', 'Like or reply comments'],
            ['Like', 'Approve Like For Clients '],
            ['Like', 'Remove Option to Like'],
            ['Like', 'See Reports of Like'],

            ['New members', 'Approve New members'],
            ['New members', 'Disapprove New members'],
            ['New members', 'Give permission to post'],
            ['New members', 'Comment and see new posts'],

            
        ]
    }]
});

		</script>
 
 
     
      </section>
<?php include("includes/");?>
  </section>
  </section>
    <!-- js placed at the end of the document so the pages load faster -->
    <script src="assets/js/jquery.js"></script>
    <script src="assets/js/jquery-1.8.3.min.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script class="include" type="text/javascript" src="assets/js/jquery.dcjqaccordion.2.7.js"></script>
    <script src="assets/js/jquery.scrollTo.min.js"></script>
    <script src="assets/js/jquery.nicescroll.js" type="text/javascript"></script>
    <script src="assets/js/jquery.sparkline.js"></script>


    <!--common script for all pages-->
    <script src="assets/js/common-scripts.js"></script>
    
    <script type="text/javascript" src="assets/js/gritter/js/jquery.gritter.js"></script>
    <script type="text/javascript" src="assets/js/gritter-conf.js"></script>

    <!--script for this page-->
    <script src="assets/js/sparkline-chart.js"></script>    
	<script src="assets/js/zabuto_calendar.js"></script>	
  </body>
</html>
<?php } ?>
