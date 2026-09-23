<?php  
$nm = isset($nm) ? $nm : 0;
$ffDisaba = isset($ffDisaba) ? $ffDisaba : 0;

$subcity = '';
if (!empty($uid)) {
    $st = mysqli_query($con, "SELECT workplace FROM users WHERE id='$uid' LIMIT 1");
    if ($st && ($ns = mysqli_fetch_array($st))) {
        $subcity = $ns['workplace'] ?? '';
    }
}
$subcity_esc = mysqli_real_escape_string($con, $subcity);

$farmers = "SELECT * FROM farmersdb WHERE subcity_id='$subcity_esc'";
$farmersfamily = "SELECT * FROM farmerfamilydb WHERE subcity_id='$subcity_esc'";
$association = "SELECT * FROM farmer_association WHERE subcity_id='$subcity_esc'";
$association_member = "SELECT * FROM associationmember WHERE subcity_id='$subcity_esc'";
$claimedLand = "SELECT * FROM farmerlandpossessiondb WHERE subcity_id='$subcity_esc'";
$unclaimedLand = "SELECT * FROM farmer_unclaimed_possession WHERE subcity_id='$subcity_esc'";
$direct_support = "SELECT * FROM direct_support WHERE subcity_id='$subcity_esc'";
$condominumLot = "SELECT * FROM condominium_lot WHERE subcity_id='$subcity_esc'";
$contracted = "SELECT * FROM yetewawalu WHERE subcity_id='$subcity_esc'";

//farmer data
$tFarmer = mysqli_query($con, $farmers);
if ($tFarmer) {
    while ($row = mysqli_fetch_array($tFarmer)) {
        $nm = $nm + 1;
        $totalFarmer = $totalFarmer + 1;
        $fstatus = $row['farmerStatus'] ?? '';
        if ($fstatus == "live") {
            $Fstatus1 = $Fstatus1 + 1;
        } else {
            $Fstatus2 = $Fstatus2 + 1;
        }

        $able_to_work = $row['able_to_work'] ?? '';
        $disability = $row['disability'] ?? '';
        if ($able_to_work == "able to work") {
            $AbleTw = $AbleTw + 1;
        } else {
            $UnableTw = $UnableTw + 1;
        }
        if ($disability == "Yes") {
            $Disability = $Disability + 1;
        }

        $nmg = $row['gender'] ?? '';
        if ($nmg == "female") {
            $totalFemaleFarmer = $totalFemaleFarmer + 1;
        } elseif ($nmg == "male") {
            $totalMaleFarmer = $totalMaleFarmer + 1;
        }
    }
}

//farmer family data
$farmersfamily1 = mysqli_query($con, $farmersfamily);
if ($farmersfamily1) {
    while ($row = mysqli_fetch_array($farmersfamily1)) {
        $totalFamily = $totalFamily + 1;
        $nmg = $row['gender'] ?? '';
        if ($nmg == "female") {
            $totalFemaleFamily = $totalFemaleFamily + 1;
        } elseif ($nmg == "male") {
            $totalMaleFamily = $totalMaleFamily + 1;
        }

        $ffable_to_work = $row['able_to_work'] ?? '';
        $ffdisabi = $row['disabilities'] ?? '';
        if ($ffable_to_work == "able to work") {
            $ffAbleTw = $ffAbleTw + 1;
        } else {
            $ffUnableTw = $ffUnableTw + 1;
        }
        if ($ffdisabi == "Yes") {
            $ffDisab = $ffDisab + 1;
        }
        if ($ffdisabi == "No") {
            $ffDisaba = $ffDisaba + 1;
        }
    }
}

//Association
$association1 = mysqli_query($con, $association);
if ($association1) {
    while ($row = mysqli_fetch_array($association1)) {
        $nm = $nm + 1;
        $Totalassociation = $Totalassociation + 1;
    }
}

//Association member
$association_member1 = mysqli_query($con, $association_member);
if ($association_member1) {
    while ($row = mysqli_fetch_array($association_member1)) {
        $nm = $nm + 1;
        $Totalassociation_member = $Totalassociation_member + 1;

        $status = trim($row['registered_status'] ?? '');
        $farmers_id = mysqli_real_escape_string($con, trim($row['member_id'] ?? ''));
        $farmersa = null;

        if ($status == "አርሶ አደር") {
            $farmersa = mysqli_query($con, "SELECT gender FROM farmersdb WHERE reg_code_no = '$farmers_id' LIMIT 1");
        } elseif ($status == "የአርሶ አደር ልጅ" || $status == "የአርሶ አደር ቤተሰብ") {
            $farmersa = mysqli_query($con, "SELECT gender FROM farmerfamilydb WHERE reg_code_no = '$farmers_id' LIMIT 1");
        }

        if ($farmersa && ($w = mysqli_fetch_array($farmersa))) {
            $gender1 = $w['gender'] ?? '';
            if ($gender1 == "female") {
                $TotalFemaleMember = $TotalFemaleMember + 1;
            } elseif ($gender1 == "male") {
                $TotalMaleMember = $TotalMaleMember + 1;
            }
        }
    }
}

//Direct Support
$direct_support1 = mysqli_query($con, $direct_support);
if ($direct_support1) {
    while ($row = mysqli_fetch_array($direct_support1)) {
        $nm = $nm + 1;
        $TotalSupport = $TotalSupport + 1;
    }
}

//Direct Support budget
$bdirect_support1 = mysqli_query($con, $direct_support);
if ($bdirect_support1) {
    while ($row = mysqli_fetch_array($bdirect_support1)) {
        $tba = (float)($row['basic_consumption'] ?? 0);
        $Totalbasic_consumption = $Totalbasic_consumption + $tba;

        $tamc = (float)($row['accommodation'] ?? 0);
        $Totalaccommodation = $Totalaccommodation + $tamc;
    }
}
$total_month_support = $Totalbasic_consumption + $Totalaccommodation;

//claimed land
$claimedLand1 = mysqli_query($con, $claimedLand);
if ($claimedLand1) {
    while ($row = mysqli_fetch_array($claimedLand1)) {
        $Cldata = (float)($row['land_area'] ?? 0);
        $TotalclaimedLand = $TotalclaimedLand + $Cldata;
    }
}

//unclaimed land
$unclaimedLand1 = mysqli_query($con, $unclaimedLand);
if ($unclaimedLand1) {
    while ($row = mysqli_fetch_array($unclaimedLand1)) {
        $Cldata = (float)($row['land_area'] ?? 0);
        $TotalunclaimedLand = $TotalunclaimedLand + $Cldata;
    }
}

//condominium lot 
$condominumLot1 = mysqli_query($con, $condominumLot);
if ($condominumLot1) {
    while ($row = mysqli_fetch_array($condominumLot1)) {
        $condominium_lot = $condominium_lot + 1;
    }
}

//Yetawawalute lot 
$contracted1 = mysqli_query($con, $contracted);
if ($contracted1) {
    while ($row = mysqli_fetch_array($contracted1)) {
        $Tcontracted = $Tcontracted + 1;
    }
}
?>