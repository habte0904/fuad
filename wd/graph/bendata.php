<?php  
$diff="FA";
$wn=0;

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
    $woredas= $con->real_escape_string($ns['woreda_id']);
    $wname=$con->real_escape_string($ns['woredaname']);


    $subname=$con->real_escape_string("እንቁላል ጣይ ዶሮ");
    $qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
    $nsq=mysqli_fetch_array($qla);
    $idq= $con->real_escape_string($nsq['id']);




    $query=mysqli_query($con,"select * from l_chickendb where chicken_type='$idq' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query))
    {
    $hen1=$hen1+1;
    $totalhens = $totalhens + $row['inputs'];

    }


    $subname2=$con->real_escape_string("ጫጩት የእንቁላል");
    $qla2 = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname2%'");
    $nsq2=mysqli_fetch_array($qla2);
    $idq2= $con->real_escape_string($nsq2['id']);
    $query2=mysqli_query($con,"select * from l_chickendb where chicken_type='$idq2' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query2))
    {
    $hen2=$hen2+1;
    $totalhens2 = $totalhens2 + $row['inputs'];

    }


    $subname1=$con->real_escape_string("ጫጩት የስጋ");
    $qla1 = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname1%'");
    $nsq1=mysqli_fetch_array($qla1);
    $idq1= $con->real_escape_string($nsq1['id']);
    $query1=mysqli_query($con,"select * from l_chickendb where chicken_type='$idq1' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($query1))
    {
    $hen3=$hen3+1;
    $totalhens1 = $totalhens1 + $row['inputs'];

    }



// =======================================
// ============== Beens ==========
// =====================================


$subname=$con->real_escape_string("ንብ");
$qla = mysqli_query($con,"SELECT * FROM lsubsubsector where sub_name LIKE '%$subname%'");
$nsq=mysqli_fetch_array($qla);
$idq= $con->real_escape_string($nsq['id']);




$query=mysqli_query($con,"select * from l_been where types='$idq' and woreda_id='$woredas'  order by id DESC");
$nm=0;
$sumh1=0;
$sumh2=0;
$sumh3=0;
$sumh4=0;

$shb1=0;
$shb2=0;
$mhbeen1=0;
$mhbeen2=0;
$p1=0;

$trnhbeen1=0;
$trnhbeen2=0;
$p2=0;

$trdhbeen1=0;
$trdhbeen2=0;
$p3=0;

$tothbeen=0;
$tothnbeen=0;
$p4=0;
$dp=0;
while($row=mysqli_fetch_array($query))
{


$ha = $row['m_have_been'];
$nh = $row['m_have_not_been'];
$sumh1 =$sumh1 + $ha + $nh;

$mhbeen1 = $mhbeen1 + $ha;
$mhbeen2 = $mhbeen2 + $nh;
$p1 = $p1 + $row['m_product'];



$ha1 = $row['tran_have_been'];
$nh1 = $row['tran_have_not_been'];
$sumh2 = $sumh2+ $ha1 + $nh1;

$trnhbeen1= $trnhbeen1 + $ha1;
$trnhbeen2= $trnhbeen2 + $nh1;
$p2 = $p2 + $row['tran_product'];



$ha2 = $row['trad_have_been'];
$nh2 = $row['trad_have_not_been'];
$sumh3 =$sumh3 + $ha2 + $nh2;

$trdhbeen1= $trdhbeen1 + $ha2;
$trdhbeen2= $trdhbeen2 + $nh2;
$p3 = $p3 + $row['trad_product'];
$dp = $p1 + $p2 + $p3;

// add have been and have no been 
$shb1 =$shb1 + $ha +$ha1 + $ha2;
$shb2 = $shb2 + $nh + $nh1 + $nh2;

}
$tothbeen = $mhbeen1 + $trnhbeen1 + $trdhbeen1;
$tothnbeen = $mhbeen2 + $trnhbeen2 + $trdhbeen2;
$totalbeen=$sumh1 + $sumh2 + $sumh3;
$p4 = $p4 + $dp;









 // ===  Structure =======
 $st1="በግል";
 $st2="የማህበር";
 $st3="በተቋም";
 $totst1=0;
 $totst2=0;
 $totst3=0;
 $qs0=mysqli_query($con,"select * from l_been where structure='$st1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs0))
 {
 $totst1 = $totst1 + 1;
 }

 $qs1=mysqli_query($con,"select * from l_been where structure='$st2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs1))
 {
 $totst2 = $totst2 + 1;
 }

 $qs2=mysqli_query($con,"select * from l_been where structure='$st3' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qs2))
 {
 $totst3 = $totst3 + 1;
 }




// ===    =======

 $sta1="ለቤተሰብ ፍጆታ";
 $sta2="ለሥራ እድል";
 $totsta1=0;
 $totsta2=0;
 $totsta3=0;
 $qsa0=mysqli_query($con,"select * from l_chickendb where family_consumption='$sta1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa0))
 {
 $totsta1 = $totsta1 + 1;
 }

 $qsa1=mysqli_query($con,"select * from l_chickendb where family_consumption='$sta2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa1))
 {
 $totsta2 = $totsta2 + 1;
 }

 $qsa3=mysqli_query($con,"select * from l_chickendb where family_consumption != '$sta2' and family_consumption != '$sta2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa3))
 {
 $totsta3 = $totsta3 + 1;
 }


 // === እርባታው የሚከናወነው =======


 $stad1="በራስ ይዞታ/ስፋት";
 $stad2="በመንግስት ሼድ/ብዛት";
 $totstad1=0;
 $totstad2=0;
 $qsa0=mysqli_query($con,"select * from l_been where breeding='$stad1' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa0))
 {
 $totstad1 = $totstad1 + 1;
 }

 $qsa1=mysqli_query($con,"select * from l_been where breeding='$stad2' and woreda_id='$woredas'  order by id DESC");
 while($row=mysqli_fetch_array($qsa1))
 {
 $totstad2 = $totstad2 + 1;
 }

    
?>