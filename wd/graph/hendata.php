<?php  
$diff="FA";
$wn=0;

$query=mysqli_query($con,"select * from users where id = '$uid'");
while($row=mysqli_fetch_array($query))
{
 $wn = $row['woreda_id'];
}


$hen11="select * from farmersdb where woreda_id='$wn'";

$farmersfamily="select * from farmerfamilydb where users_id='$uid'";
$association="select * from farmer_association where user_id='$uid' ";
$association_member="select * from associationmember where users_id='$uid' ";
$claimedLand="select * from farmerlandpossessiondb where users_id='$uid'";
$unclaimedLand="select * from farmer_unclaimed_possession where users_id='$uid'";
$direct_support="select * from direct_support where users_id='$uid'";

$condominumLot="select * from condominium_lot where users_id='$uid' ";
$contracted="select * from yetewawalu where users_id='$uid' ";




// ====================================
// ========  Hen ====================
// ====================================
    $st = mysqli_query($con,"SELECT * FROM users WHERE id='$uid'");
    $ns=mysqli_fetch_array($st);
    $woredas= $con->real_escape_string($ns['woreda_id']);
    $wname=$con->real_escape_string($ns['woredaname']);


        // =====  እንቁላል ጣይ ዶሮ ====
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
 
        // =====  ጫጩት የእንቁላል ====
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

        // =====  ጫጩት የስጋ ====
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




    // ===  Structure =======
    $st1="በግል";
    $st2="የማህበር";
    $st3="በተቋም";
    $totst1=0;
    $totst2=0;
    $totst3=0;
    $qs0=mysqli_query($con,"select * from l_chickendb where structure='$st1' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($qs0))
    {
    $totst1 = $totst1 + 1;
    }

    $qs1=mysqli_query($con,"select * from l_chickendb where structure='$st2' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($qs1))
    {
    $totst2 = $totst2 + 1;
    }

    $qs2=mysqli_query($con,"select * from l_chickendb where structure='$st3' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($qs2))
    {
    $totst3 = $totst3 + 1;
    }




   // ===  እርባታው የሚከናወንበት ዓላማ =======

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


    // ===  እርባታው የሚካሄደው =======

    $stad1="በወለል";
    $stad2="በኬጅ";
    $stad3="በኪራይ የቦታ  ስፋት በካ.ሜ";
    $totstad1=0;
    $totstad2=0;
    $totstad3=0;
    $qsa0=mysqli_query($con,"select * from l_chickendb where breeding='$stad1' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($qsa0))
    {
    $totstad1 = $totstad1 + 1;
    }

    $qsa1=mysqli_query($con,"select * from l_chickendb where breeding='$stad2' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($qsa1))
    {
    $totstad2 = $totstad2 + 1;

    
    }

    $qsa2=mysqli_query($con,"select * from l_chickendb where breeding='$stad3' and woreda_id='$woredas'  order by id DESC");
    while($row=mysqli_fetch_array($qsa2))
    {
    $totstad3 = $totstad3 + 1;

    
    }







 ?>