<?php

   //  ===  አሳ ዕርባታ ====
   $subname=$con->real_escape_string("አሳ ዕርባታ");
   $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
   $nsq=mysqli_fetch_array($qla);
   $idq= $con->real_escape_string($nsq['id']);
   
    $chk3=mysqli_query($con,"select * from l_fish where types='$idq' and member_id='$familyname' and woreda_id='$woredas'");
    $fishnm3=0;
    while($row=mysqli_fetch_array($chk3))
    {
     $chinput = $row['totalbreeding'];
     $fishnm3 = $fishnm3 + $chinput;
    }

    $chick_fish = $fishnm3;



?>