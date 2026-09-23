<?php
$diff = "FA";

// Initialize all accumulator variables
$nm = 0;
$totalFarmer = 0;
$Fstatus1 = 0;
$Fstatus2 = 0;
$AbleTw = 0;
$UnableTw = 0;
$Disability = 0;
$totalFemaleFarmer = 0;
$totalMaleFarmer = 0;
$totalFamily = 0;
$totalFemaleFamily = 0;
$totalMaleFamily = 0;
$ffAbleTw = 0;
$ffUnableTw = 0;
$ffDisab = 0;
$ffDisaba = 0;
$Totalassociation = 0;
$Totalassociation_member = 0;
$TotalFemaleMember = 0;
$TotalMaleMember = 0;
$TotalSupport = 0;
$Totalbasic_consumption = 0;
$Totalaccommodation = 0;
$TotalclaimedLand = 0;
$TotalunclaimedLand = 0;
$condominium_lot = 0;
$Tcontracted = 0;
$ba = 0;
$amc = 0;
$farmers="select * from farmersdb where users_id='$uid'";
$farmersfamily="select * from farmerfamilydb where users_id='$uid'";
$association="select * from farmer_association where user_id='$uid' ";
$association_member="select * from associationmember where users_id='$uid' ";
$claimedLand="select * from farmerlandpossessiondb where users_id='$uid'";
$unclaimedLand="select * from farmer_unclaimed_possession where users_id='$uid'";
$direct_support="select * from direct_support where users_id='$uid'";

$condominumLot="select * from condominium_lot where users_id='$uid' ";
$contracted="select * from yetewawalu where users_id='$uid' ";
//$direct_support="select * from direct_support";
//$direct_support="select * from direct_support";



//farmer data
$tFarmer = mysqli_query($con,$farmers);
while($row=mysqli_fetch_array($tFarmer))
{
        $nm=$nm+1 ;
        $totalFarmer =$totalFarmer+1;
        $fstatus = $row['farmerStatus'];
        if ($fstatus=="live") {
            $Fstatus1 = $Fstatus1 +1;
        }
        else {
            $Fstatus2 = $Fstatus2 +1;
        }



        $able_to_work = $row['able_to_work'];
        $disability = $row['disability'];
        if ($able_to_work=="able to work") {
            $AbleTw = $AbleTw + 1;
        }
        if ($able_to_work!="able to work") {
            $UnableTw = $UnableTw +1;
        }
        if ($disability =="Yes") {
            $Disability = $Disability +1;
        }

        $nmg=$row['gender'];
        if ($nmg == "female") {
            $totalFemaleFarmer =  $totalFemaleFarmer +1;
        } if ($nmg == "male"){
            $totalMaleFarmer =  $totalMaleFarmer +1;
        }

}



//farmer family data
$farmersfamily1 = mysqli_query($con,$farmersfamily);
while($row=mysqli_fetch_array($farmersfamily1))
{
    $nmg=$row['gender'];
    $totalFamily =$totalFamily+1;
    if ($nmg == "female") {
        $totalFemaleFamily =  $totalFemaleFamily +1;
    } if ($nmg == "male"){
        $totalMaleFamily =  $totalMaleFamily +1;
    }


    $ffable_to_work = $row['able_to_work'];
    $ffdisabi = $row['disabilities'];
    if ($ffable_to_work=="able to work") {
        $ffAbleTw = $ffAbleTw + 1;
    }
    if ($ffable_to_work!="able to work") {
        $ffUnableTw = $ffUnableTw +1;
    }
    if ($ffdisabi == "Yes") {
        $ffDisab = $ffDisab +1;
    }
    if ($ffdisabi == "No") {
        $ffDisaba = $ffDisaba +1;
    }


}

//Assocation
$association1 = mysqli_query($con,$association);
while($row=mysqli_fetch_array($association1))
{
$nm=$nm+1 ;
$Totalassociation =$Totalassociation+1;
}

//Association member
$association_member1 = mysqli_query($con,$association_member);
while($row=mysqli_fetch_array($association_member1))
{
$nm=$nm+1 ;
$Totalassociation_member =$Totalassociation_member+1;



$status = trim($row['registered_status'] ?? '');
$farmers_id = mysqli_real_escape_string($con, trim($row['member_id'] ?? ''));
$farmersa = null;

if ($status == "አርሶ አደር") {
  $farmersa = mysqli_query($con, "SELECT gender FROM farmersdb WHERE reg_code_no = '$farmers_id' LIMIT 1");
}
elseif($status == "የአርሶ አደር ልጅ" || $status == "የአርሶ አደር ቤተሰብ") {
  $farmersa = mysqli_query($con, "SELECT gender FROM farmerfamilydb WHERE reg_code_no = '$farmers_id' LIMIT 1");
}

if ($farmersa && ($w = mysqli_fetch_array($farmersa))) {
  $gender1 = $w['gender'] ?? '';
  if ($gender1 == "female") {
    $TotalFemaleMember =  $TotalFemaleMember +1;
  } elseif ($gender1 == "male"){
    $TotalMaleMember =  $TotalMaleMember +1;
  }
}

}


//Direct Support
$direct_support1 = mysqli_query($con,$direct_support);
while($row=mysqli_fetch_array($direct_support1))
{
$nm=$nm+1 ;
$TotalSupport =$TotalSupport+1;
}

//Direct Support budget
$bdirect_support1=mysqli_query($con,$direct_support);
while($row=mysqli_fetch_array($bdirect_support1))
{
    $tba = (float)($row['basic_consumption'] ?? 0);
    $Totalbasic_consumption = $Totalbasic_consumption + $tba;

    $tamc = (float)($row['accommodation'] ?? 0);
    $Totalaccommodation = $Totalaccommodation +  $tamc;
    $tot = $row['total_month'];
    $sum = $ba + $amc;
    
}
$total_month_support = $Totalbasic_consumption + $Totalaccommodation;


//claimed land
$claimedLand1 = mysqli_query($con,$claimedLand);
while($row=mysqli_fetch_array($claimedLand1))
{
$Cldata = (float)($row['land_area'] ?? 0);
$TotalclaimedLand =$TotalclaimedLand+$Cldata;
}

//unclaimed land
$unclaimedLand1 = mysqli_query($con,$unclaimedLand);
while($row=mysqli_fetch_array($unclaimedLand1))
{
$Cldata = (float)($row['land_area'] ?? 0);
$TotalunclaimedLand =$TotalunclaimedLand+$Cldata;
}


//condominium lot 
$condominumLot1 = mysqli_query($con,$condominumLot);
while($row=mysqli_fetch_array($condominumLot1))
{
$condominium_lot =$condominium_lot+1;
}


//Yetawawalute lot 
$contracted1 = mysqli_query($con,$contracted);
while($row=mysqli_fetch_array($contracted1))
{
$Tcontracted =$Tcontracted+1;
}
?>