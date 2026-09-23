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

    $cattle1=0;
    $totalbreed=0;
    $cattlemeat=0;

    $subname=$con->real_escape_string("ዳልጋ");
    $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
    $nsq=mysqli_fetch_array($qla);
    $idq= $con->real_escape_string($nsq['id']);
    
    $query=mysqli_query($con,"select * from l_milk where types ='$idq' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query))
    {
        $cattle1 = $cattle1 + 1;
        $totalbreed = $totalbreed + $row['totalbreeding'];
        $cattlemeat = $cattlemeat + $row['meat_production'];

    }


    $cattle2 = 0;
    $mcows2 = 0;
    $nmcows = 0;
    $noheifers = 0;
    $malecalves = 0;
    $femalecalves = 0;
    $totmilk =0;

    $subname2=$con->real_escape_string("ወተት");
    $qla2 = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname2%'");
    $nsq2=mysqli_fetch_array($qla2);
    $idq2= $con->real_escape_string($nsq2['id']);
    $query2=mysqli_query($con,"select * from l_milk where types='$idq2' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query2))
    {
        $cattle2 = $cattle2 + 1;
        $mcows2 = $mcows2 + $row['milking_cows'];
        $nmcows = $nmcows + $row['non_milking_cows'];

        $noheifers = $noheifers + $row['no_heifers'];
        $malecalves = $malecalves + $row['male_calves'];
        $femalecalves = $femalecalves + $row['female_calves'];
        $totmilk = $totmilk + $row['milk_production'];


    }

    $totct = $cattle2 + $cattle1;

    



 // ===  Structure =======
 $st1="በግል";
 $st2="የማህበር";
 $st3="በተቋም";
 $totst1=0;
 $totst2=0;
 $totst3=0;
 $qs0=mysqli_query($con,"select * from l_milk where structure='$st1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs0))
 {
 $totst1 = $totst1 + 1;
 }

 $qs1=mysqli_query($con,"select * from l_milk where structure='$st2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs1))
 {
 $totst2 = $totst2 + 1;
 }

 $qs2=mysqli_query($con,"select * from l_milk where structure='$st3' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs2))
 {
 $totst3 = $totst3 + 1;
 }




// ===    =======

 $nsta1="ለቤተሰብ ፍጆታ";
 $nsta2="ለሥራ እድል";
 $nsta2="ለሥራ እድል በቋሚነት";
 $ntotsta1=0;
 $ntotsta2=0;
 $ntotsta3=0;
 $qsa0=mysqli_query($con,"select * from l_milk where purpose_breeding='$nsta1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa0))
 {
 $ntotsta1 = $ntotsta1 + 1;
 }

 $qsa1=mysqli_query($con,"select * from l_milk where purpose_breeding='$nsta2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa1))
 {
 $ntotsta2 = $ntotsta2 + 1;
 }

 $qsa3=mysqli_query($con,"select * from l_milk where purpose_breeding = '$nsta3' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa3))
 {
 $ntotsta3 = $ntotsta3 + 1;
 }


//  === እርባታው የሚከናወነው =======


 $stad1="በራስ ይዞታ/ስፋት";
 $stad2="በመንግስት ሼድ/ብዛት";
 $stad3="በኪራይ የቦታ  ስፋት በካ.ሜ";
 $totstad1=0;
 $totstad2=0;
 $totstad3=0;
 $qsa0=mysqli_query($con,"select * from l_milk where breeding='$stad1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa0))
 {
 $totstad1 = $totstad1 + 1;
 }

 $qsa1=mysqli_query($con,"select * from l_milk where breeding='$stad2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa1))
 {
 $totstad2 = $totstad2 + 1;
 }

 $qsa2=mysqli_query($con,"select * from l_milk where breeding='$stad3' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa2))
 {
 $totstad3 = $totstad3 + 1;
 }

    
?>