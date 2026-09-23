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

   


   

   
    

    $both1=0;
    $totalbreed=0;
    $bothmeat=0;
    $query=mysqli_query($con,"select * from l_fish where woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query))
    {
        $both1 = $both1 + 1;
        $totalbreed = $totalbreed + $row['totalbreeding'];
        $bothmeat = $bothmeat + $row['meat_production'];

    }


    

    $totct = $totalbreed ;
    $totmeat = $bothmeat;

    



 // ===  Structure =======
 $st1="በግል";
 $st2="የማህበር";
 $st3="በተቋም";
 $totst1=0;
 $totst2=0;
 $totst3=0;
 $qs0=mysqli_query($con,"select * from l_fish where structure='$st1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs0))
 {
 $totst1 = $totst1 + 1;
 }

 $qs1=mysqli_query($con,"select * from l_fish where structure='$st2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs1))
 {
 $totst2 = $totst2 + 1;
 }

 $qs2=mysqli_query($con,"select * from l_fish where structure='$st3' and woreda_id='$woredas'  order by id DESC");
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
 $qsa0=mysqli_query($con,"select * from l_fish where purpose_breeding='$nsta1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa0))
 {
 $ntotsta1 = $ntotsta1 + 1;
 }

 $qsa1=mysqli_query($con,"select * from l_fish where purpose_breeding='$nsta2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa1))
 {
 $ntotsta2 = $ntotsta2 + 1;
 }

 


//  === እርባታው የሚከናወነው =======


 $stad1="በራስ ይዞታ/ስፋት";
 $stad2="በመንግስት ሼድ/ብዛት";
 $totstad1=0;
 $totstad2=0;
 $qsa0=mysqli_query($con,"select * from l_fish where breeding='$stad1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa0))
 {
 $totstad1 = $totstad1 + 1;
 }

 $qsa1=mysqli_query($con,"select * from l_fish where breeding='$stad2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa1))
 {
 $totstad2 = $totstad2 + 1;
 }

    
?>