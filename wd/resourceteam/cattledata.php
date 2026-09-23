<?php

   //  ===  ወተት ====
   $subname=$con->real_escape_string("ወተት");
   $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
   $nsq=mysqli_fetch_array($qla);
   $idq= $con->real_escape_string($nsq['id']);
   
   $chk3=mysqli_query($con,"select * from l_milk where types='$idq' and member_id='$familyname' and woreda_id='$woredas'");
    $milknm3=0;
    $milktype;
    while($row=mysqli_fetch_array($chk3))
    {
     $chinput = $row['no_heifers'];
     $milknm3 = $milknm3 + $chinput;
     $milktype = $row['breedtype'];
    }

    $milk_quantity = $milknm3;
    $milk_type = $milktype1;


     //  ===   ዳልጋ ====
   $subname=$con->real_escape_string("ዳልጋ");
   $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
   $nsq=mysqli_fetch_array($qla);
   $idq= $con->real_escape_string($nsq['id']);
   
    $milk3=mysqli_query($con,"select * from l_milk where types='$idq' and member_id='$familyname' and woreda_id='$woredas'");
    $milknm4=0;
    $milktype1;
    while($row=mysqli_fetch_array($milk3))
    {
     $chinput = $row['totalbreeding'];
     $milknm4 = $milknm4 + $chinput;
    }
    
    $cattle_fattening = $milknm4;
?>