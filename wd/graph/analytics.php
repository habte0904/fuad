<?php
// ============================================================
// analytics.php — Pre-computed analytics queries for dashboard
// ============================================================

$uid = $_SESSION['id'];

// Get user info
$stUser = mysqli_query($con, "SELECT * FROM users WHERE id='$uid'");
$nsUser = mysqli_fetch_array($stUser);
$woreda_id_a  = $nsUser['woreda_id']  ?? '';
$subcity_id_a = $nsUser['workplace']  ?? '';
$hasFdrModule = ($nsUser['fdrModule'] ?? '') == 'on';
$hasLdModule  = ($nsUser['ldModule']  ?? '') == 'on';

// =========================================================
// DFR ANALYTICS
// =========================================================

// --- Gender breakdown: Farmers ---
$dfr_male   = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmersdb WHERE users_id='$uid' AND gender='male'"))['c'];
$dfr_female = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmersdb WHERE users_id='$uid' AND gender='female'"))['c'];

// --- Farmer work ability ---
$dfr_able   = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmersdb WHERE users_id='$uid' AND able_to_work='able to work'"))['c'];
$dfr_unable = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmersdb WHERE users_id='$uid' AND able_to_work!='able to work'"))['c'];
$dfr_disab  = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmersdb WHERE users_id='$uid' AND disability='Yes'"))['c'];

// --- Farmer income status ---
$dfr_income_yes = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmersdb WHERE users_id='$uid' AND income='ገቢ ያላቸዉ'"))['c'];
$dfr_income_no  = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmersdb WHERE users_id='$uid' AND income='ምንም ገቢ የለላቸዉ'"))['c'];

// --- Farmer education level ---
$edu_labels = []; $edu_vals = [];
$eduQ = mysqli_query($con,"SELECT education_level, COUNT(*) c FROM farmersdb WHERE users_id='$uid' GROUP BY education_level ORDER BY c DESC LIMIT 8");
while($r = mysqli_fetch_assoc($eduQ)){ $edu_labels[] = addslashes($r['education_level'] ?? 'N/A'); $edu_vals[] = (int)$r['c']; }

// --- Farmer work type breakdown ---
$wtype_labels = []; $wtype_vals = [];
$wtQ = mysqli_query($con,"SELECT work_type, COUNT(*) c FROM farmersdb WHERE users_id='$uid' GROUP BY work_type ORDER BY c DESC LIMIT 8");
while($r = mysqli_fetch_assoc($wtQ)){ $wtype_labels[] = addslashes($r['work_type'] ?? 'N/A'); $wtype_vals[] = (int)$r['c']; }

// --- Farmer family gender ---
$ff_male   = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmerfamilydb WHERE users_id='$uid' AND gender='male'"))['c'];
$ff_female = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmerfamilydb WHERE users_id='$uid' AND gender='female'"))['c'];
$ff_able   = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmerfamilydb WHERE users_id='$uid' AND able_to_work='able to work'"))['c'];
$ff_unable = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmerfamilydb WHERE users_id='$uid' AND able_to_work!='able to work'"))['c'];
$ff_disab  = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmerfamilydb WHERE users_id='$uid' AND disabilities='Yes'"))['c'];

// --- Farmer family relationship breakdown ---
$rel_labels = []; $rel_vals = [];
$relQ = mysqli_query($con,"SELECT relationship, COUNT(*) c FROM farmerfamilydb WHERE users_id='$uid' GROUP BY relationship ORDER BY c DESC LIMIT 8");
while($r = mysqli_fetch_assoc($relQ)){ $rel_labels[] = addslashes($r['relationship'] ?? 'N/A'); $rel_vals[] = (int)$r['c']; }

// --- Association members gender ---
$assoc_male   = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM associationmember am JOIN farmersdb f ON f.reg_code_no=am.member_id WHERE am.users_id='$uid' AND am.registered_status='አርሶ አደር' AND f.gender='male'"))['c'];
$assoc_female = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM associationmember am JOIN farmersdb f ON f.reg_code_no=am.member_id WHERE am.users_id='$uid' AND am.registered_status='አርሶ አደር' AND f.gender='female'"))['c'];

// --- Association work types ---
$awtype_labels = []; $awtype_vals = [];
$awtQ = mysqli_query($con,"SELECT work_type, COUNT(*) c FROM farmer_association WHERE user_id='$uid' GROUP BY work_type ORDER BY c DESC");
while($r = mysqli_fetch_assoc($awtQ)){ $awtype_labels[] = addslashes($r['work_type'] ?? 'N/A'); $awtype_vals[] = (int)$r['c']; }

// --- Land summary ---
$claimed_land   = (float)mysqli_fetch_assoc(mysqli_query($con,"SELECT COALESCE(SUM(land_area),0) s FROM farmerlandpossessiondb WHERE users_id='$uid'"))['s'];
$unclaimed_land = (float)mysqli_fetch_assoc(mysqli_query($con,"SELECT COALESCE(SUM(land_area),0) s FROM farmer_unclaimed_possession WHERE users_id='$uid'"))['s'];
$investment_land = (float)mysqli_fetch_assoc(mysqli_query($con,"SELECT COALESCE(SUM(land_area),0) s FROM farmers_engaged_in_investment WHERE users_id='$uid'"))['s'];

// --- Condominium by woreda ---
$condo_count      = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM condominium_lot WHERE users_id='$uid'"))['c'];
$contracted_count = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM yetewawalu WHERE users_id='$uid'"))['c'];
$machinery_count  = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM machinery WHERE users_id='$uid'"))['c'];
$trainees_count   = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM trainees_information WHERE users_id='$uid'"))['c'];
$shop_count       = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM shop_house_info WHERE users_id='$uid'"))['c'];
$invest_count     = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmers_engaged_in_investment WHERE users_id='$uid'"))['c'];
$assoc_support_count = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM association_recieved_support WHERE users_id='$uid'"))['c'];

// --- Direct support budget breakdown ---
$ds_basic = (float)mysqli_fetch_assoc(mysqli_query($con,"SELECT COALESCE(SUM(basic_consumption),0) s FROM direct_support WHERE users_id='$uid'"))['s'];
$ds_accomm = (float)mysqli_fetch_assoc(mysqli_query($con,"SELECT COALESCE(SUM(accommodation),0) s FROM direct_support WHERE users_id='$uid'"))['s'];
$ds_total = $ds_basic + $ds_accomm;

// --- Investment sector breakdown ---
$isec_labels = []; $isec_vals = [];
$isecQ = mysqli_query($con,"SELECT sector_engaged_in, COUNT(*) c FROM farmers_engaged_in_investment WHERE users_id='$uid' GROUP BY sector_engaged_in ORDER BY c DESC");
while($r = mysqli_fetch_assoc($isecQ)){ $isec_labels[] = addslashes($r['sector_engaged_in'] ?? 'N/A'); $isec_vals[] = (int)$r['c']; }

// --- Trainees by gender ---
$train_male   = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM trainees_information t LEFT JOIN farmersdb f ON f.reg_code_no=t.member_id WHERE t.users_id='$uid' AND f.gender='male'"))['c'];
$train_female = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM trainees_information t LEFT JOIN farmersdb f ON f.reg_code_no=t.member_id WHERE t.users_id='$uid' AND f.gender='female'"))['c'];

// =========================================================
// LD ANALYTICS
// =========================================================

// --- Livestock summary (from ldgraphdata) already loaded ---
// --- Additional LD analytics ---

// Vaccination summary
$vacc_count = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_animal_received_vaccine WHERE woreda_id='$woreda_id_a'"))['c'];
$treated_count = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_animal_treated WHERE woreda_id='$woreda_id_a'"))['c'];

// Dog registration / elimination / vaccine
$dog_reg  = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_certificate_dog_registration WHERE woreda_id='$woreda_id_a'"))['c'];
$dog_elim = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_dog_eliminate WHERE woreda_id='$woreda_id_a'"))['c'];
$dog_vacc = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_dog_received_vaccine WHERE woreda_id='$woreda_id_a'"))['c'];

// Insemination
$insem_count = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_insemination WHERE woreda_id='$woreda_id_a'"))['c'];

// Milk production totals
$milk_total = (float)mysqli_fetch_assoc(mysqli_query($con,"SELECT COALESCE(SUM(CAST(milk_production AS DECIMAL(10,2))),0) s FROM l_milk WHERE woreda_id='$woreda_id_a'"))['s'];
$milk_records = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_milk WHERE woreda_id='$woreda_id_a'"))['c'];

// LD Support
$ld_support_count = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_support WHERE woreda_id='$woreda_id_a'"))['c'];

// Resource team
$resource_count = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_resource WHERE woreda_id='$woreda_id_a'"))['c'];

// LD User info gender
$ld_total_users = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_userinformation WHERE woreda_id='$woreda_id_a'"))['c'];
$ld_male_users  = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_userinformation WHERE woreda_id='$woreda_id_a' AND gender='male'"))['c'];
$ld_female_users= (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM l_userinformation WHERE woreda_id='$woreda_id_a' AND gender='female'"))['c'];

// --- DFR Registration trend (last 6 years) ---
$reg_years = []; $reg_farmer_vals = []; $reg_family_vals = [];
$currentY = (int)date('Y');
for($y = $currentY - 5; $y <= $currentY; $y++) {
    $reg_years[] = $y;
    $fn = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmersdb WHERE users_id='$uid' AND (reg_year='$y' OR YEAR(reg_time)='$y')"))['c'];
    $ff = (int)mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM farmerfamilydb WHERE users_id='$uid' AND YEAR(reg_time)='$y'"))['c'];
    $reg_farmer_vals[] = $fn;
    $reg_family_vals[] = $ff;
}

// JSON encode for JS
$edu_labels_json   = json_encode($edu_labels);
$edu_vals_json     = json_encode($edu_vals);
$wtype_labels_json = json_encode($wtype_labels);
$wtype_vals_json   = json_encode($wtype_vals);
$rel_labels_json   = json_encode($rel_labels);
$rel_vals_json     = json_encode($rel_vals);
$awtype_labels_json= json_encode($awtype_labels);
$awtype_vals_json  = json_encode($awtype_vals);
$isec_labels_json  = json_encode($isec_labels);
$isec_vals_json    = json_encode($isec_vals);
$reg_years_json    = json_encode($reg_years);
$reg_fv_json       = json_encode($reg_farmer_vals);
$reg_ffv_json      = json_encode($reg_family_vals);
?>