<?php  
$diff="FA";
$wn=0;

$query=mysqli_query($con,"select * from users where id = '$uid'");
while($row=mysqli_fetch_array($query))
{
 $wn = $row['woreda_id'];
}



// ====================================
// ========     Cattle       ==========
// ====================================
    $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
    $ns=mysqli_fetch_array($st);
    $woredas= $con->real_escape_string($ns['woreda_id']);
    $wname=$con->real_escape_string($ns['woredaname']);

   


    $sheep1=0;
    $sheepbreed=0;
    $sheepmeat=0;

    $subname1=$con->real_escape_string("በግ");
    $qla1 = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname1%'");
    $nsq1=mysqli_fetch_array($qla1);
    $idq1= $con->real_escape_string($nsq1['id']);
    
    $query1=mysqli_query($con,"select * from l_sheep where types ='$idq1' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query1))
    {
        $sheep1 = $sheep1 + 1;
        $sheepbreed = $sheepbreed + $row['totalbreeding'];
        $sheepmeat = $sheepmeat + $row['meat_production'];

    }

    $goat1=0;
    $goatbreed=0;
    $goatmeat=0;

    $subname2=$con->real_escape_string("ፍየል");
    $qla2 = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname2%'");
    $nsq2=mysqli_fetch_array($qla2);
    $idq2= $con->real_escape_string($nsq2['id']);
    $query2=mysqli_query($con,"select * from l_sheep where types ='$idq2' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query2))
    {
        $goat1 = $goat1 + 1;
        $goatbreed = $goatbreed + $row['totalbreeding'];
        $goatmeat = $goatmeat + $row['meat_production'];

    }
    

    $both1=0;
    $totalbreed=0;
    $bothmeat=0;

    $subname=$con->real_escape_string("both");
    $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
    $nsq=mysqli_fetch_array($qla);
    $idq= $con->real_escape_string($nsq['id']);
    
    
    $query=mysqli_query($con,"select * from l_sheep where types ='$idq' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query))
    {
        $both1 = $both1 + 1;
        $totalbreed = $totalbreed + $row['totalbreeding'];
        $bothmeat = $bothmeat + $row['meat_production'];

    }


    

    $totct = $sheepbreed + $totalbreed + $goatbreed;
    $totmeat = $sheepmeat + $goatmeat + $bothmeat;

    



 // ===  Structure =======
 $st1="በግል";
 $st2="የማህበር";
 $st3="በተቋም";
 $totst1=0;
 $totst2=0;
 $totst3=0;
 $qs0=mysqli_query($con,"select * from l_sheep where structure='$st1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs0))
 {
 $totst1 = $totst1 + 1;
 }

 $qs1=mysqli_query($con,"select * from l_sheep where structure='$st2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs1))
 {
 $totst2 = $totst2 + 1;
 }

 $qs2=mysqli_query($con,"select * from l_sheep where structure='$st3' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs2))
 {
 $totst3 = $totst3 + 1;
 }




// ===    =======

 $nsta1="ለቤተሰብ ፍጆታ";
 $nsta2="ለሥራ እድል";
 $ntotsta1=0;
 $ntotsta2=0;
 $ntotsta3=0;
 $qsa0=mysqli_query($con,"select * from l_sheep where purpose_breeding='$nsta1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa0))
 {
 $ntotsta1 = $ntotsta1 + 1;
 }

 $qsa1=mysqli_query($con,"select * from l_sheep where purpose_breeding='$nsta2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa1))
 {
 $ntotsta2 = $ntotsta2 + 1;
 }

 


//  === እርባታው የሚከናወነው =======


 $stad1="በራስ ይዞታ/ስፋት";
 $stad2="በመንግስት ሼድ/ብዛት";
 $totstad1=0;
 $totstad2=0;
 $qsa0=mysqli_query($con,"select * from l_sheep where breeding='$stad1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa0))
 {
 $totstad1 = $totstad1 + 1;
 }

 $qsa1=mysqli_query($con,"select * from l_sheep where breeding='$stad2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa1))
 {
 $totstad2 = $totstad2 + 1;
 }

    
?>