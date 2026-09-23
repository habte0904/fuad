<?php  
// Optimized database aggregation queries for fast dashboard loading

// 1. Farmers summary data
$qFarmer = mysqli_query($con, "SELECT 
    COUNT(*) as totalFarmer,
    SUM(CASE WHEN farmerStatus = 'live' THEN 1 ELSE 0 END) as Fstatus1,
    SUM(CASE WHEN farmerStatus != 'live' THEN 1 ELSE 0 END) as Fstatus2,
    SUM(CASE WHEN able_to_work = 'able to work' THEN 1 ELSE 0 END) as AbleTw,
    SUM(CASE WHEN able_to_work != 'able to work' THEN 1 ELSE 0 END) as UnableTw,
    SUM(CASE WHEN disability = 'Yes' THEN 1 ELSE 0 END) as Disability,
    SUM(CASE WHEN gender = 'female' THEN 1 ELSE 0 END) as totalFemaleFarmer,
    SUM(CASE WHEN gender = 'male' THEN 1 ELSE 0 END) as totalMaleFarmer
FROM farmersdb");

if ($qFarmer && $row = mysqli_fetch_assoc($qFarmer)) {
    $totalFarmer = (int)($row['totalFarmer'] ?? 0);
    $Fstatus1 = (int)($row['Fstatus1'] ?? 0);
    $Fstatus2 = (int)($row['Fstatus2'] ?? 0);
    $AbleTw = (int)($row['AbleTw'] ?? 0);
    $UnableTw = (int)($row['UnableTw'] ?? 0);
    $Disability = (int)($row['Disability'] ?? 0);
    $totalFemaleFarmer = (int)($row['totalFemaleFarmer'] ?? 0);
    $totalMaleFarmer = (int)($row['totalMaleFarmer'] ?? 0);
}

// 2. Farmer family summary data
$qFamily = mysqli_query($con, "SELECT 
    COUNT(*) as totalFamily,
    SUM(CASE WHEN gender = 'female' THEN 1 ELSE 0 END) as totalFemaleFamily,
    SUM(CASE WHEN gender = 'male' THEN 1 ELSE 0 END) as totalMaleFamily,
    SUM(CASE WHEN able_to_work = 'able to work' THEN 1 ELSE 0 END) as ffAbleTw,
    SUM(CASE WHEN able_to_work != 'able to work' THEN 1 ELSE 0 END) as ffUnableTw,
    SUM(CASE WHEN disabilities = 'Yes' THEN 1 ELSE 0 END) as ffDisab,
    SUM(CASE WHEN disabilities = 'No' THEN 1 ELSE 0 END) as ffDisaba
FROM farmerfamilydb");

if ($qFamily && $row = mysqli_fetch_assoc($qFamily)) {
    $totalFamily = (int)($row['totalFamily'] ?? 0);
    $totalFemaleFamily = (int)($row['totalFemaleFamily'] ?? 0);
    $totalMaleFamily = (int)($row['totalMaleFamily'] ?? 0);
    $ffAbleTw = (int)($row['ffAbleTw'] ?? 0);
    $ffUnableTw = (int)($row['ffUnableTw'] ?? 0);
    $ffDisab = (int)($row['ffDisab'] ?? 0);
    $ffDisaba = (int)($row['ffDisaba'] ?? 0);
}

// 3. Associations count
$qAssoc = mysqli_query($con, "SELECT COUNT(*) as Totalassociation FROM farmer_association");
if ($qAssoc && $row = mysqli_fetch_assoc($qAssoc)) {
    $Totalassociation = (int)($row['Totalassociation'] ?? 0);
}

// 4. Association members count and gender breakdown
$qMembers = mysqli_query($con, "SELECT 
    COUNT(*) as Totalassociation_member,
    SUM(CASE WHEN f.gender = 'female' OR ff.gender = 'female' THEN 1 ELSE 0 END) as TotalFemaleMember,
    SUM(CASE WHEN f.gender = 'male' OR ff.gender = 'male' THEN 1 ELSE 0 END) as TotalMaleMember
FROM associationmember am
LEFT JOIN farmersdb f ON am.registered_status = 'አርሶ አደር' AND am.member_id = f.reg_code_no
LEFT JOIN farmerfamilydb ff ON am.registered_status = 'የአርሶ አደር ቤተሰብ' AND am.member_id = ff.reg_code_no");

if ($qMembers && $row = mysqli_fetch_assoc($qMembers)) {
    $Totalassociation_member = (int)($row['Totalassociation_member'] ?? 0);
    $TotalFemaleMember = (int)($row['TotalFemaleMember'] ?? 0);
    $TotalMaleMember = (int)($row['TotalMaleMember'] ?? 0);
}

// 5. Direct Support & Budget
$qSupport = mysqli_query($con, "SELECT 
    COUNT(*) as TotalSupport,
    COALESCE(SUM(basic_consumption), 0) as Totalbasic_consumption,
    COALESCE(SUM(accommodation), 0) as Totalaccommodation
FROM direct_support");

if ($qSupport && $row = mysqli_fetch_assoc($qSupport)) {
    $TotalSupport = (int)($row['TotalSupport'] ?? 0);
    $Totalbasic_consumption = (float)($row['Totalbasic_consumption'] ?? 0);
    $Totalaccommodation = (float)($row['Totalaccommodation'] ?? 0);
}
$total_month_support = $Totalbasic_consumption + $Totalaccommodation;

// 6. Claimed Land Area
$qClaimed = mysqli_query($con, "SELECT COALESCE(SUM(land_area), 0) as TotalclaimedLand FROM farmerlandpossessiondb");
if ($qClaimed && $row = mysqli_fetch_assoc($qClaimed)) {
    $TotalclaimedLand = (float)($row['TotalclaimedLand'] ?? 0);
}

// 7. Unclaimed Land Area
$qUnclaimed = mysqli_query($con, "SELECT COALESCE(SUM(land_area), 0) as TotalunclaimedLand FROM farmer_unclaimed_possession");
if ($qUnclaimed && $row = mysqli_fetch_assoc($qUnclaimed)) {
    $TotalunclaimedLand = (float)($row['TotalunclaimedLand'] ?? 0);
}

// 8. Condominium Lot Count
$qCondo = mysqli_query($con, "SELECT COUNT(*) as condominium_lot FROM condominium_lot");
if ($qCondo && $row = mysqli_fetch_assoc($qCondo)) {
    $condominium_lot = (int)($row['condominium_lot'] ?? 0);
}

// 9. Contracted (Yetawawalu) Count
$qContracted = mysqli_query($con, "SELECT COUNT(*) as Tcontracted FROM yetewawalu");
if ($qContracted && $row = mysqli_fetch_assoc($qContracted)) {
    $Tcontracted = (int)($row['Tcontracted'] ?? 0);
}
?>