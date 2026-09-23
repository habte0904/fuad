<?php  
$diff = "FA";
$wn = 0;

// Initialize accumulator variables
$hen1 = 0; $totalhens = 0;
$hen2 = 0; $totalhens2 = 0;
$hen3 = 0; $totalhens1 = 0;
$both1 = 0;

$query=mysqli_query($con,"select * from users where id = '$uid'");
while($row=mysqli_fetch_array($query))
{
 $wn = $row['woreda_id'];
}



// ====================================
// ========  Hen ====================
// ====================================
    $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
    $ns=mysqli_fetch_array($st);
    $woredas= $con->real_escape_string($ns['woreda_id'] ?? '');
    $wname=$con->real_escape_string($ns['woredaname'] ?? '');


    $subname=$con->real_escape_string("እንቁላል ጣይ ዶሮ");
    $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
    $nsq=mysqli_fetch_array($qla);
    $idq= $con->real_escape_string($nsq['id'] ?? '');




    $query=mysqli_query($con,"select * from l_chickendb where chicken_type='$idq' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query))
    {
    $hen1=$hen1+1;
    $totalhens = $totalhens + (float)($row['inputs'] ?? 0);

    }


    $subname2=$con->real_escape_string("ጫጩት የእንቁላል");
    $qla2 = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname2%'");
    $nsq2=mysqli_fetch_array($qla2);
    $idq2= $con->real_escape_string($nsq2['id'] ?? '');
    $query2=mysqli_query($con,"select * from l_chickendb where chicken_type='$idq2' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query2))
    {
    $hen2=$hen2+1;
    $totalhens2 = $totalhens2 + (float)($row['inputs'] ?? 0);

    }


    $subname1=$con->real_escape_string("ጫጩት የስጋ");
    $qla1 = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname1%'");
    $nsq1=mysqli_fetch_array($qla1);
    $idq1= $con->real_escape_string($nsq1['id'] ?? '');
    $query1=mysqli_query($con,"select * from l_chickendb where chicken_type='$idq1' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query1))
    {
    $hen3=$hen3+1;
    $totalhens1 = $totalhens1 + (float)($row['inputs'] ?? 0);

    }




// ====================================
// ========     Cattle       ==========
// ====================================
$st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
$ns=mysqli_fetch_array($st);
$woredas= $con->real_escape_string($ns['woreda_id'] ?? '');
$wname=$con->real_escape_string($ns['woredaname'] ?? '');

$cattle1=0;
$totalbreed=0;
$cattlemeat=0;

$subname=$con->real_escape_string("ዳልጋ");
$qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
$nsq=mysqli_fetch_array($qla);
$idq= $con->real_escape_string($nsq['id'] ?? '');

$query=mysqli_query($con,"select * from l_milk where types ='$idq' and woreda_id='$woredas'  order by id DESC");
while($row=mysqli_fetch_array($query))
{
    $cattle1 = $cattle1 + 1;
    $totalbreed = $totalbreed + (float)($row['totalbreeding'] ?? 0);
    $cattlemeat = $cattlemeat + (float)($row['meat_production'] ?? 0);

}


$cattle2 = 0;
$mcows2 = 0;
$nmcows = 0;
$noheifers = 0;
$malecalves = 0;
$femalecalves = 0;

$subname2=$con->real_escape_string("ወተት");
$qla2 = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname2%'");
$nsq2=mysqli_fetch_array($qla2);
$idq2= $con->real_escape_string($nsq2['id'] ?? '');
$query2=mysqli_query($con,"select * from l_milk where types='$idq2' and woreda_id='$woredas'  order by id DESC");
while($row=mysqli_fetch_array($query2))
{
    $cattle2 = $cattle2 + 1;
    $mcows2 = $mcows2 + (float)($row['milking_cows'] ?? 0);
    $nmcows = $nmcows + (float)($row['non_milking_cows'] ?? 0);

    $noheifers = $noheifers + (float)($row['no_heifers'] ?? 0);
    $malecalves = $malecalves + (float)($row['male_calves'] ?? 0);
    $femalecalves = $femalecalves + (float)($row['female_calves'] ?? 0);

}

$totctd = $cattle2 + $cattle1;


// =======================================
// ============== Sheep ==========
// =====================================

    $totalsheep=0;
    $query=mysqli_query($con,"select * from l_sheep where woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query))
    {
        $totalsheep = $totalsheep + (float)($row['totalbreeding'] ?? 0);

    }


// =======================================
// ============== Pig ==========
// =====================================

   
    $totalpig=0;
    $query=mysqli_query($con,"select * from l_pig where woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query))
    {
        $both1 = $both1 + 1;
        $totalpig = $totalpig + (float)($row['totalbreeding'] ?? 0);

    }



// =======================================
// ============== Fish ==========
// =====================================

   
    $totalfish=0;
    $query=mysqli_query($con,"select * from l_fish where woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query))
    {
        $totalfish = $totalfish + (float)($row['totalbreeding'] ?? 0);

    }


// =======================================
// ============== Food processing ==========
// =====================================

    $b1=0;
    $totalfa=0;
    $bothmeat=0;
    $query=mysqli_query($con,"select * from l_feedprocessing  where woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query))
    {
        $b1 = $b1 + 1;
        $totalfa = $totalfa + (float)($row['production'] ?? 0);

    }




// =======================================
// ============== Beens ==========
// =====================================


$subname=$con->real_escape_string("ንብ");
$qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
$nsq=mysqli_fetch_array($qla);
$idq= $con->real_escape_string($nsq['id'] ?? '');




$query=mysqli_query($con,"select * from l_been where types='$idq' and woreda_id='$woredas'  order by id DESC");
$nm=0;
$sumh1=0;
$sumh2=0;
$sumh3=0;
$sumh4=0;
$totalbeen=0;
while($row=mysqli_fetch_array($query))
{


$ha = (float)($row['m_have_been'] ?? 0);
$nh = (float)($row['m_have_not_been'] ?? 0);
$sumh1 =$sumh1 + $ha + $nh;

$ha1 = (float)($row['tran_have_been'] ?? 0);
$nh1 = (float)($row['tran_have_not_been'] ?? 0);
$sumh2 = $sumh2+ $ha1 + $nh1;

$ha2 = (float)($row['trad_have_been'] ?? 0);
$nh2 = (float)($row['trad_have_not_been'] ?? 0);
$sumh3 =$sumh3 + $ha2 + $nh2;


}
$totalbeen=$sumh1 + $sumh2 + $sumh3;



// =======================================
// ========== User information  ==========
// =======================================
    $usq=0;
    $fusq=0;
    $musq=0;
    $userq=mysqli_query($con,"select * from l_userinformation where woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($userq))
    {
    $usq=$usq+1;
      $mf = $row['gender'];
            if ($mf == "male") {
                $musq=$musq+1;
            } 
            if($mf == "female"){
                $fusq=$fusq+1;
            }
    
    }


// =======================================
// ========== Association  ==========
// =======================================
$asusq=0;
$auserq=mysqli_query($con,"select * from l_association where woreda_id='$woredas'  order by id DESC");
while($row=mysqli_fetch_array($auserq))
{
$asusq=$asusq+1;


}

// =======================================
// ========== Institution  ==========
// =======================================
$inusq=0;
$iuserq=mysqli_query($con,"select * from l_institution where woreda_id='$woredas'  order by id DESC");
while($row=mysqli_fetch_array($iuserq))
{
$inusq=$inusq+1;
 

}

    
?>