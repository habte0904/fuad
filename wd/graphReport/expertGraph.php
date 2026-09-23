<?php  

$farmers="select * from farmersdb where users_id='$uid'";
$farmersfamily="select * from farmerfamilydb where users_id='$uid'";
//farmer data
$tFarmer = mysqli_query($con,$farmers);
while($row=mysqli_fetch_array($tFarmer))
{
$nm=$nm+1 ;
$totalFarmer =$totalFarmer+1;
}

//farmer family data
$fFarmer = mysqli_query($con,$farmersfamily);
while($row=mysqli_fetch_array($fFarmer))
{
$nm=$nm+1 ;
$totalFamily =$totalFamily+1;
}


?>