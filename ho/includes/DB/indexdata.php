<?php 

$ADdata=0;
$ADdatap=0;
$ADdataNotap=0;
$off =0;
$on = 1;


$LDdata=0;
$DFRdata=0;

 $qad=mysqli_query($con,"select * from farmerddl");
  while($row=mysqli_fetch_array($qad))
  {
    $ADdata=$ADdata+1 ;
  }

  $qn=mysqli_query($con,"SELECT * from farmerddl where approval='$on'");
  while($row=mysqli_fetch_array($qn))
  {
    $ADdatap=$ADdatap+1 ;
  }

  $qno=mysqli_query($con,"SELECT * from farmerddl where approval='$off'");
  while($row=mysqli_fetch_array($qno))
  {
    $ADdataNotap=$ADdataNotap+1 ;
  }

?>