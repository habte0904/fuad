<?php

   //  ===  በግና ፍየል ====
   $subname=$con->real_escape_string("በግና ፍየል");
   $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
   $nsq=mysqli_fetch_array($qla);
   $idq= $con->real_escape_string($nsq['id']);
   
   $chk3=mysqli_query($con,"select * from l_sheep where types='$idq' and member_id='$familyname' and woreda_id='$woredas'");
    $sheepnm3=0;
    while($row=mysqli_fetch_array($chk3))
    {
     $chinput = $row['totalbreeding'];
     $sheepnm3 = $sheepnm3 + $chinput;
    }

    $sheep_fattening = $milknm3;



?>