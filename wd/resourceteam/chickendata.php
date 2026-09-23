<?php 

    //  ===  እንቁላል ጣይ ዶሮ ====
    $subname=$con->real_escape_string("እንቁላል ጣይ ዶሮ");
    $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
    $nsq=mysqli_fetch_array($qla);
    $idq= $con->real_escape_string($nsq['id']);
    
    $chk1=mysqli_query($con,"select * from l_chickendb where chicken_type='$idq' and member_id='$familyname' and woreda_id='$woredas'");
     $chknm1=0;
     $type1;
     while($row=mysqli_fetch_array($chk1))
     {
       $chinput = $row['inputs'];
     $chknm1 = $chknm1 + $chinput;
     $type1 = $row['type_breed'];
     }

     $qeb_quantity =$chknm1;
     $qeb_type=$type1;
     


       //  ===  ጫጩት የእንቁላል ====
    $subname=$con->real_escape_string("ጫጩት የእንቁላል");
    $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
    $nsq=mysqli_fetch_array($qla);
    $idq= $con->real_escape_string($nsq['id']);
    
    $chk2=mysqli_query($con,"select * from l_chickendb where chicken_type='$idq' and member_id='$familyname' and woreda_id='$woredas'");
     $chknm2=0;
     $type2;
     while($row=mysqli_fetch_array($chk2))
     {
       $chinput = $row['inputs'];
      $chknm2 = $chknm2 + $chinput;
      $type2 = $row['type_breed'];
     }

     
    $eggdrop_quantity= $chknm2;
    $eggdrop_type= $type2;



        //  ===  ጫጩት የስጋ ====
    $subname=$con->real_escape_string("ጫጩት የስጋ");
    $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
    $nsq=mysqli_fetch_array($qla);
    $idq= $con->real_escape_string($nsq['id']);
    
    $chk3=mysqli_query($con,"select * from l_chickendb where chicken_type='$idq' and member_id='$familyname' and woreda_id='$woredas'");
     $chknm3=0;
     $type3;
     while($row=mysqli_fetch_array($chk3))
     {
       $chinput = $row['inputs'];
      $chknm3 = $chknm3 + $chinput;
      $type3 = $row['type_breed'];
     }
     $meatch_quantity = $chknm3;
     $meatch_type = $type3;




?>