<?php

   //  ===  ንብ ====
   $subname=$con->real_escape_string("ንብ");
   $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
   $nsq=mysqli_fetch_array($qla);
   $idq= $con->real_escape_string($nsq['id']);
   
   $chk3=mysqli_query($con,"select * from l_been where types='$idq' and member_id='$familyname' and woreda_id='$woredas'");
    $sheepnm3=0;
    $rwbeen=mysqli_fetch_array($chk3);
    
     $hv1 = $rwbeen['m_have_been'];
     $hv2 = $rwbeen['tran_have_been'];
     $hv3 = $rwbeen['trad_have_been'];
     $bee_colony = $hv1 + $hv2 + $hv3;
?>