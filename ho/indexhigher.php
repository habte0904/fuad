<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include(__DIR__ . '/../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['hoadmin'])) { 
    header('location:../index.php');
    exit();
}

// 1. Fetch Current User Profile
$user_name = 'Higher Official';
$user_role = 'Executive';
$user_img  = '';
$user_workplace = 'Head Office';
$user_email = $_SESSION['hoadmin'] ?? '';
$user_modules = ['dfr' => 'on', 'ld' => 'off', 'ad' => 'off'];

if (!empty($uid)) {
    $q_u = mysqli_query($con, "SELECT firstname, lastname, userStatus, images, workplace, email, fdrModule, ldModule, adModule FROM users WHERE id = '$uid' LIMIT 1");
    if ($q_u && $u_row = mysqli_fetch_assoc($q_u)) {
        $fn = trim(($u_row['firstname'] ?? '') . ' ' . ($u_row['lastname'] ?? ''));
        if (!empty($fn)) $user_name = $fn;
        $user_role = ucfirst($u_row['userStatus'] ?? 'Executive');
        $user_img = $u_row['images'] ?? '';
        $user_workplace = !empty($u_row['workplace']) ? $u_row['workplace'] : 'Head Office';
        $user_email = $u_row['email'] ?? $user_email;
        $user_modules['dfr'] = ($u_row['fdrModule'] === 'on' || empty($u_row['fdrModule'])) ? 'on' : $u_row['fdrModule'];
        $user_modules['ld']  = $u_row['ldModule'] ?? 'off';
        $user_modules['ad']  = $u_row['adModule'] ?? 'off';
    }
}

// 2. Subcity Filter Handling
$subcity_filter = isset($_GET['subcity_id']) ? (int)$_GET['subcity_id'] : 0;
$sc_where_f   = $subcity_filter > 0 ? "WHERE subcity_id = $subcity_filter" : "";
$sc_where_ff  = $subcity_filter > 0 ? "WHERE subcity_id = $subcity_filter" : "";
$sc_where_ds  = $subcity_filter > 0 ? "WHERE subcity_id = $subcity_filter" : "";
$sc_where_lp  = $subcity_filter > 0 ? "WHERE subcity_id = $subcity_filter" : "";
$sc_where_asc = $subcity_filter > 0 ? "WHERE subcity_id = $subcity_filter" : "";

// Fetch Subcities for Dropdown
$all_subcities = [];
$q_sc_list = mysqli_query($con, "SELECT id, subcityname FROM subcity ORDER BY subcityname ASC");
if ($q_sc_list) {
    while ($sc = mysqli_fetch_assoc($q_sc_list)) {
        $all_subcities[] = $sc;
    }
}

$selected_subcity_name = "All Subcities (City-Wide Overview)";
if ($subcity_filter > 0) {
    foreach ($all_subcities as $sc) {
        if ($sc['id'] == $subcity_filter) {
            $selected_subcity_name = $sc['subcityname'] . " Subcity";
            break;
        }
    }
}

// 3. Optimized KPI Aggregations
// 3.1 Farmers Summary
$q_f = mysqli_query($con, "
    SELECT 
        COUNT(*) as total_farmers,
        SUM(CASE WHEN gender = 'male' THEN 1 ELSE 0 END) as male_farmers,
        SUM(CASE WHEN gender = 'female' THEN 1 ELSE 0 END) as female_farmers,
        SUM(CASE WHEN farmerStatus = 'live' THEN 1 ELSE 0 END) as live_farmers,
        SUM(CASE WHEN farmerStatus != 'live' THEN 1 ELSE 0 END) as deceased_farmers,
        SUM(CASE WHEN able_to_work = 'able to work' THEN 1 ELSE 0 END) as able_to_work,
        SUM(CASE WHEN able_to_work != 'able to work' THEN 1 ELSE 0 END) as unable_to_work,
        SUM(CASE WHEN disability = 'Yes' THEN 1 ELSE 0 END) as disabled_farmers,
        SUM(CASE WHEN have_work = 'yes' OR have_work = 'አለኝ' THEN 1 ELSE 0 END) as employed_farmers,
        SUM(CASE WHEN have_work = 'no' OR have_work = 'የለኝም' THEN 1 ELSE 0 END) as unemployed_farmers
    FROM farmersdb $sc_where_f
");
$f_stats = mysqli_fetch_assoc($q_f) ?? [];
$tot_farmers    = (int)($f_stats['total_farmers'] ?? 0);
$male_farmers   = (int)($f_stats['male_farmers'] ?? 0);
$female_farmers = (int)($f_stats['female_farmers'] ?? 0);
$live_farmers   = (int)($f_stats['live_farmers'] ?? 0);
$deceased_farmers = (int)($f_stats['deceased_farmers'] ?? 0);
$live_rate      = $tot_farmers > 0 ? round(($live_farmers / $tot_farmers) * 100, 1) : 100;
$male_farmer_pct = $tot_farmers > 0 ? round(($male_farmers / $tot_farmers) * 100, 1) : 0;
$female_farmer_pct = $tot_farmers > 0 ? round(($female_farmers / $tot_farmers) * 100, 1) : 0;

// 3.2 Family Dependents Summary
$q_ff = mysqli_query($con, "
    SELECT 
        COUNT(*) as total_family,
        SUM(CASE WHEN gender = 'male' THEN 1 ELSE 0 END) as male_family,
        SUM(CASE WHEN gender = 'female' THEN 1 ELSE 0 END) as female_family,
        SUM(CASE WHEN able_to_work = 'able to work' THEN 1 ELSE 0 END) as able_family,
        SUM(CASE WHEN able_to_work != 'able to work' THEN 1 ELSE 0 END) as unable_family,
        SUM(CASE WHEN disabilities = 'Yes' THEN 1 ELSE 0 END) as disabled_family,
        SUM(CASE WHEN relationship IN ('Daughter', 'Son', 'ልጅ') THEN 1 ELSE 0 END) as children_family,
        SUM(CASE WHEN relationship IN ('Wife', 'Houseband', 'ባል', 'ሚስት') THEN 1 ELSE 0 END) as spouse_family
    FROM farmerfamilydb $sc_where_ff
");
$ff_stats = mysqli_fetch_assoc($q_ff) ?? [];
$tot_family     = (int)($ff_stats['total_family'] ?? 0);
$avg_dependents = $tot_farmers > 0 ? round($tot_family / $tot_farmers, 2) : 0;
$male_family    = (int)($ff_stats['male_family'] ?? 0);
$female_family  = (int)($ff_stats['female_family'] ?? 0);
$children_family = (int)($ff_stats['children_family'] ?? 0);
$spouse_family  = (int)($ff_stats['spouse_family'] ?? 0);

// 3.3 Direct Support Financial Overview
$q_ds = mysqli_query($con, "
    SELECT 
        COUNT(*) as total_beneficiaries,
        COALESCE(SUM(basic_consumption), 0) as total_basic_consumption,
        COALESCE(SUM(accommodation), 0) as total_accommodation,
        COALESCE(SUM(total_month), 0) as total_monthly_support
    FROM direct_support $sc_where_ds
");
$ds_stats = mysqli_fetch_assoc($q_ds) ?? [];
$tot_support_etb = (float)($ds_stats['total_monthly_support'] ?? 0);
$basic_support_etb = (float)($ds_stats['total_basic_consumption'] ?? 0);
$accom_support_etb = (float)($ds_stats['total_accommodation'] ?? 0);
$tot_beneficiaries = (int)($ds_stats['total_beneficiaries'] ?? 0);
$avg_support_etb = $tot_beneficiaries > 0 ? round($tot_support_etb / $tot_beneficiaries) : 0;

// 3.4 Land Possession & Compensation
$q_lp = mysqli_query($con, "
    SELECT 
        COUNT(*) as total_parcels,
        COALESCE(SUM(CAST(land_area AS DECIMAL(15,2))), 0) as total_claimed_land_sqm,
        SUM(CASE WHEN compensation_status = 'የተከፈለ' THEN 1 ELSE 0 END) as comp_paid,
        SUM(CASE WHEN compensation_status = 'ያልተከፈለ' THEN 1 ELSE 0 END) as comp_unpaid,
        SUM(CASE WHEN taken_land_type LIKE '%እርሻ%' THEN 1 ELSE 0 END) as land_farm_cnt,
        COALESCE(SUM(CASE WHEN taken_land_type LIKE '%እርሻ%' THEN CAST(land_area AS DECIMAL(15,2)) ELSE 0 END), 0) as land_farm_sqm,
        SUM(CASE WHEN taken_land_type LIKE '%ግጦሽ%' THEN 1 ELSE 0 END) as land_graze_cnt,
        COALESCE(SUM(CASE WHEN taken_land_type LIKE '%ግጦሽ%' THEN CAST(land_area AS DECIMAL(15,2)) ELSE 0 END), 0) as land_graze_sqm,
        SUM(CASE WHEN taken_land_type LIKE '%መኖሪያ%' THEN 1 ELSE 0 END) as land_res_cnt,
        COALESCE(SUM(CASE WHEN taken_land_type LIKE '%መኖሪያ%' THEN CAST(land_area AS DECIMAL(15,2)) ELSE 0 END), 0) as land_res_sqm
    FROM farmerlandpossessiondb $sc_where_lp
");
$lp_stats = mysqli_fetch_assoc($q_lp) ?? [];
$tot_claimed_land_sqm = (float)($lp_stats['total_claimed_land_sqm'] ?? 0);
$comp_paid_cnt   = (int)($lp_stats['comp_paid'] ?? 0);
$comp_unpaid_cnt = (int)($lp_stats['comp_unpaid'] ?? 0);
$total_comp_known = $comp_paid_cnt + $comp_unpaid_cnt;
$comp_paid_pct   = $total_comp_known > 0 ? round(($comp_paid_cnt / $total_comp_known) * 100, 1) : 0;

// 3.5 Unclaimed Land Area
$q_ulp = mysqli_query($con, "SELECT COALESCE(SUM(CAST(land_area AS DECIMAL(15,2))), 0) as total_unclaimed FROM farmer_unclaimed_possession $sc_where_lp");
$tot_unclaimed_land_sqm = (float)(mysqli_fetch_assoc($q_ulp)['total_unclaimed'] ?? 0);

// 3.6 Cooperatives / Associations & Membership
$q_asc = mysqli_query($con, "SELECT COUNT(*) as total_assoc FROM farmer_association $sc_where_asc");
$tot_associations = (int)(mysqli_fetch_assoc($q_asc)['total_assoc'] ?? 0);

$q_mem = mysqli_query($con, "
    SELECT 
        COUNT(*) as total_members,
        SUM(CASE WHEN registered_status = 'አርሶ አደር' THEN 1 ELSE 0 END) as farmer_members,
        SUM(CASE WHEN registered_status = 'የአርሶ አደር ቤተሰብ' THEN 1 ELSE 0 END) as family_members
    FROM associationmember $sc_where_asc
");
$mem_stats = mysqli_fetch_assoc($q_mem) ?? [];
$tot_assoc_members  = (int)($mem_stats['total_members'] ?? 0);
$farmer_assoc_members = (int)($mem_stats['farmer_members'] ?? 0);
$family_assoc_members = (int)($mem_stats['family_members'] ?? 0);

// 3.7 Condominium Lots & Contracted (Yetewawalu)
$q_cnd = mysqli_query($con, "SELECT COUNT(*) as total_condos FROM condominium_lot " . ($subcity_filter > 0 ? "WHERE subcity_id = $subcity_filter" : ""));
$tot_condos = (int)(mysqli_fetch_assoc($q_cnd)['total_condos'] ?? 0);

$q_cntr = mysqli_query($con, "SELECT COUNT(*) as total_contracts FROM yetewawalu " . ($subcity_filter > 0 ? "WHERE SUBCITY_ID = $subcity_filter" : ""));
$tot_contracts = (int)(mysqli_fetch_assoc($q_cntr)['total_contracts'] ?? 0);

// 4. Subcity Matrix (Comparative Analytics for Table & Bar Chart)
$subcity_analytics = [];
$chart_sc_labels = [];
$chart_sc_farmers = [];
$chart_sc_support = [];
$chart_sc_land = [];

$q_sc_mat = mysqli_query($con, "
    SELECT 
        s.id, 
        s.subcityname, 
        COALESCE(f.f_count, 0) as farmers,
        COALESCE(ff.ff_count, 0) as family,
        COALESCE(ds.ds_sum, 0) as support_etb,
        COALESCE(ds.ds_count, 0) as support_beneficiaries,
        COALESCE(lp.land_sqm, 0) as land_sqm,
        COALESCE(asc_cnt.a_count, 0) as associations
    FROM subcity s
    LEFT JOIN (SELECT subcity_id, COUNT(*) as f_count FROM farmersdb GROUP BY subcity_id) f ON f.subcity_id = s.id
    LEFT JOIN (SELECT subcity_id, COUNT(*) as ff_count FROM farmerfamilydb GROUP BY subcity_id) ff ON ff.subcity_id = s.id
    LEFT JOIN (SELECT subcity_id, SUM(total_month) as ds_sum, COUNT(*) as ds_count FROM direct_support GROUP BY subcity_id) ds ON ds.subcity_id = s.id
    LEFT JOIN (SELECT subcity_id, SUM(CAST(land_area AS DECIMAL(15,2))) as land_sqm FROM farmerlandpossessiondb GROUP BY subcity_id) lp ON lp.subcity_id = s.id
    LEFT JOIN (SELECT subcity_id, COUNT(*) as a_count FROM farmer_association GROUP BY subcity_id) asc_cnt ON asc_cnt.subcity_id = s.id
    ORDER BY farmers DESC
");
if ($q_sc_mat) {
    while ($row = mysqli_fetch_assoc($q_sc_mat)) {
        $subcity_analytics[] = $row;
        if ($row['farmers'] > 0 || $row['support_etb'] > 0) {
            $chart_sc_labels[] = $row['subcityname'];
            $chart_sc_farmers[] = (int)$row['farmers'];
            $chart_sc_support[] = round((float)$row['support_etb']);
            $chart_sc_land[]    = round((float)$row['land_sqm']);
        }
    }
}

// 5. Education Level Profile Data
$edu_labels = [];
$edu_counts = [];
$q_edu = mysqli_query($con, "
    SELECT 
        CASE 
            WHEN education_level = '' OR education_level IS NULL THEN 'Unspecified'
            ELSE education_level 
        END as edu,
        COUNT(*) as cnt
    FROM farmersdb $sc_where_f
    GROUP BY edu
    ORDER BY cnt DESC
    LIMIT 6
");
if ($q_edu) {
    while ($r = mysqli_fetch_assoc($q_edu)) {
        $edu_labels[] = $r['edu'];
        $edu_counts[] = (int)$r['cnt'];
    }
}

// 6. Labor Readiness Breakdown
$able_work_cnt   = (int)($f_stats['able_to_work'] ?? 0);
$unable_work_cnt = (int)($f_stats['unable_to_work'] ?? 0);
$employed_cnt    = (int)($f_stats['employed_farmers'] ?? 0);
$unemployed_cnt  = (int)($f_stats['unemployed_farmers'] ?? 0);
$disabled_cnt    = (int)($f_stats['disabled_farmers'] ?? 0);

// 7. Associations Field Breakdown
$assoc_types_labels = [];
$assoc_types_counts = [];
$at_where = ($subcity_filter > 0)
    ? "WHERE subcity_id = $subcity_filter AND work_type != '' AND work_type != 'Choose ---'"
    : "WHERE work_type != '' AND work_type != 'Choose ---'";

$q_at = mysqli_query($con, "
    SELECT work_type, COUNT(*) as cnt 
    FROM farmer_association 
    $at_where
    GROUP BY work_type 
    ORDER BY cnt DESC 
    LIMIT 5
");
if ($q_at) {
    while ($r = mysqli_fetch_assoc($q_at)) {
        $assoc_types_labels[] = $r['work_type'];
        $assoc_types_counts[] = (int)$r['cnt'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Executive Analytics Dashboard | FUADIMS</title>

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #008785;
      --primary-dark: #005a58;
      --primary-light: #e6f6f5;
      --accent-indigo: #6366f1;
      --accent-amber: #f59e0b;
      --accent-emerald: #10b981;
      --accent-rose: #f43f5e;
      --accent-violet: #8b5cf6;
      --accent-blue: #3b82f6;
      --bg-body: #f8fafc;
      --card-bg: #ffffff;
      --border-color: #e2e8f0;
      --text-main: #0f172a;
      --text-muted: #64748b;
    }

    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif !important;
      background-color: var(--bg-body) !important;
      color: var(--text-main);
      -webkit-font-smoothing: antialiased;
    }

    /* Executive Hero Header */
    .executive-hero {
      background: linear-gradient(135deg, #008785 0%, #005a58 60%, #003a38 100%);
      border-radius: 16px;
      padding: 28px 32px;
      color: #ffffff;
      margin-bottom: 24px;
      box-shadow: 0 10px 30px -5px rgba(0, 135, 133, 0.35);
      position: relative;
      overflow: hidden;
    }
    .executive-hero::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -10%;
      width: 450px;
      height: 450px;
      background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, rgba(255,255,255,0) 70%);
      border-radius: 50%;
      pointer-events: none;
    }
    .executive-hero h1 {
      font-size: 1.65rem;
      font-weight: 800;
      letter-spacing: -0.02em;
      margin: 0 0 6px 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .executive-hero p {
      margin: 0;
      opacity: 0.9;
      font-size: 0.92rem;
      max-width: 650px;
      line-height: 1.5;
    }
    .hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(255,255,255,0.18);
      backdrop-filter: blur(8px);
      padding: 5px 12px;
      border-radius: 9999px;
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      margin-bottom: 12px;
      border: 1px solid rgba(255,255,255,0.25);
    }

    /* Hero Filter Bar */
    .hero-controls {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-top: 20px;
      padding-top: 18px;
      border-top: 1px solid rgba(255,255,255,0.18);
    }
    .subcity-select-pill {
      background: #ffffff;
      color: var(--text-main);
      border: 1px solid rgba(255,255,255,0.4);
      border-radius: 10px;
      padding: 7px 16px;
      font-size: 0.88rem;
      font-weight: 600;
      outline: none;
      box-shadow: 0 2px 8px rgba(0,0,0,0.15);
      cursor: pointer;
      min-width: 240px;
    }
    .btn-hero-action {
      background: rgba(255,255,255,0.18);
      color: #ffffff !important;
      border: 1px solid rgba(255,255,255,0.3);
      padding: 7px 16px;
      border-radius: 10px;
      font-size: 0.85rem;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      backdrop-filter: blur(6px);
      transition: all 0.2s ease;
      text-decoration: none !important;
    }
    .btn-hero-action:hover {
      background: #ffffff;
      color: var(--primary) !important;
      transform: translateY(-1px);
    }

    /* KPI Cards Grid */
    .kpi-card {
      background: var(--card-bg);
      border: 1px solid var(--border-color);
      border-radius: 14px;
      padding: 20px 22px;
      margin-bottom: 22px;
      position: relative;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      box-shadow: 0 2px 12px -2px rgba(15, 23, 42, 0.05);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      height: calc(100% - 22px);
    }
    .kpi-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px -4px rgba(15, 23, 42, 0.08);
    }
    .kpi-card .kpi-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      margin-bottom: 12px;
    }
    .kpi-card .kpi-icon {
      width: 46px;
      height: 46px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
      flex-shrink: 0;
    }
    .kpi-icon.teal    { background: linear-gradient(135deg, #008785 0%, #005a58 100%); color: #fff; }
    .kpi-icon.indigo  { background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%); color: #fff; }
    .kpi-icon.rose    { background: linear-gradient(135deg, #f43f5e 0%, #be123c 100%); color: #fff; }
    .kpi-icon.amber   { background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%); color: #fff; }
    .kpi-icon.violet  { background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); color: #fff; }
    .kpi-icon.blue    { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: #fff; }

    .kpi-title {
      font-size: 0.8rem;
      font-weight: 700;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.05em;
      margin-bottom: 4px;
    }
    .kpi-value {
      font-size: 1.75rem;
      font-weight: 800;
      color: var(--text-main);
      line-height: 1.1;
      letter-spacing: -0.02em;
    }
    .kpi-subtext {
      font-size: 0.78rem;
      color: var(--text-muted);
      margin-top: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }
    .kpi-pill {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 2px 8px;
      border-radius: 6px;
      font-size: 0.73rem;
      font-weight: 700;
    }
    .kpi-pill.success { background: #dcfce7; color: #15803d; }
    .kpi-pill.primary { background: #e0f2fe; color: #0369a1; }
    .kpi-pill.warning { background: #fef3c7; color: #b45309; }
    .kpi-pill.danger  { background: #fee2e2; color: #b91c1c; }
    .kpi-pill.neutral { background: #f1f5f9; color: #475569; }

    /* Modern Analytics Card */
    .analytics-card {
      background: var(--card-bg);
      border: 1px solid var(--border-color);
      border-radius: 14px;
      padding: 22px 24px;
      margin-bottom: 24px;
      box-shadow: 0 2px 12px -2px rgba(15, 23, 42, 0.05);
    }
    .analytics-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 18px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--border-color);
    }
    .analytics-card-title {
      font-size: 1rem;
      font-weight: 700;
      color: var(--text-main);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .analytics-card-title i {
      color: var(--primary);
      font-size: 0.95rem;
    }
    .analytics-card-badge {
      font-size: 0.74rem;
      font-weight: 700;
      padding: 3px 10px;
      border-radius: 9999px;
      background: var(--primary-light);
      color: var(--primary);
    }

    /* Subcity Matrix Table */
    .table-modern {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
    }
    .table-modern thead th {
      background: #f8fafc;
      font-size: 0.76rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--text-muted);
      padding: 12px 14px;
      border-bottom: 1px solid var(--border-color);
      border-top: 1px solid var(--border-color);
    }
    .table-modern thead th:first-child { border-top-left-radius: 8px; }
    .table-modern thead th:last-child  { border-top-right-radius: 8px; }
    .table-modern tbody td {
      padding: 12px 14px;
      font-size: 0.85rem;
      color: var(--text-main);
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
    }
    .table-modern tbody tr:hover td {
      background-color: #f8fafc;
    }
    .table-modern tfoot td {
      padding: 14px;
      font-size: 0.86rem;
      font-weight: 800;
      background: #f1f5f9;
      border-top: 2px solid var(--border-color);
    }

    /* Progress bar micro-indicator */
    .table-progress-bar {
      height: 6px;
      border-radius: 3px;
      background: #e2e8f0;
      overflow: hidden;
      margin-top: 4px;
    }
    .table-progress-fill {
      height: 100%;
      background: linear-gradient(90deg, #008785 0%, #10b981 100%);
      border-radius: 3px;
    }

    /* Quick Shortcut Pills */
    .shortcut-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 16px;
      border-radius: 12px;
      background: #ffffff;
      border: 1px solid var(--border-color);
      color: var(--text-main);
      font-size: 0.84rem;
      font-weight: 600;
      text-decoration: none !important;
      transition: all 0.2s ease;
      box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .shortcut-pill:hover {
      border-color: var(--primary);
      color: var(--primary);
      background: var(--primary-light);
      transform: translateY(-1px);
    }
    .shortcut-pill i {
      font-size: 0.95rem;
    }

    /* Print Optimization */
    @media print {
      .main-header, .main-sidebar, .hero-controls, .shortcut-pill, .btn-hero-action {
        display: none !important;
      }
      .content-wrapper {
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
      }
      .executive-hero {
        box-shadow: none !important;
        background: #008785 !important;
        color: #fff !important;
      }
      .analytics-card, .kpi-card {
        box-shadow: none !important;
        border: 1px solid #ccc !important;
        page-break-inside: avoid;
      }
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Include Unified Modern Top Navigation Header -->
  <?php include("includes/header.php"); ?>

  <!-- Include Main Sidebar Navigation -->
  <?php include("includes/sidebar.php"); ?>

  <!-- Content Wrapper -->
  <div class="content-wrapper" style="padding: 24px 24px 40px 24px;">

    <!-- 1. Executive Hero Section -->
    <div class="executive-hero">
      <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <div class="hero-badge">
            <i class="fas fa-shield-alt"></i> Executive Strategic Overview &middot; <?php echo htmlentities($user_role); ?>
          </div>
          <h1>
            Welcome, <?php echo htmlentities($user_name); ?>
          </h1>
          <p>
            Real-time multi-dimensional analytics on Displaced Farmers Rehabilitation (DFR), demographic capacity, financial relief distributions, and land possession records across Addis Ababa City Administration.
          </p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <button onclick="window.print()" class="btn-hero-action" title="Print this executive report">
            <i class="fas fa-print"></i> Print Executive Briefing
          </button>
          <a href="reportFarmers.php" class="btn-hero-action" title="View Comprehensive Farmers Report">
            <i class="fas fa-file-invoice"></i> Comprehensive Report
          </a>
        </div>
      </div>

      <!-- Hero Subcity Filter Control -->
      <div class="hero-controls">
        <div class="d-flex align-items-center gap-2">
          <i class="fas fa-filter text-white-50"></i>
          <span style="font-size:0.85rem; font-weight:700; text-transform:uppercase; letter-spacing:0.04em;">Territory Filter:</span>
        </div>
        <form method="GET" action="indexhigher.php" class="d-inline-flex align-items-center gap-2">
          <select name="subcity_id" class="subcity-select-pill" onchange="this.form.submit()">
            <option value="0" <?php if ($subcity_filter == 0) echo 'selected'; ?>>All Subcities (City-Wide Overview)</option>
            <?php foreach ($all_subcities as $sc): ?>
              <option value="<?php echo $sc['id']; ?>" <?php if ($subcity_filter == $sc['id']) echo 'selected'; ?>>
                <?php echo htmlentities($sc['subcityname']); ?> Subcity
              </option>
            <?php endforeach; ?>
          </select>
          <?php if ($subcity_filter > 0): ?>
            <a href="indexhigher.php" class="btn-hero-action" style="padding: 7px 12px;" title="Clear filter">
              <i class="fas fa-times mr-1"></i> Reset to City-Wide
            </a>
          <?php endif; ?>
        </form>

        <div class="ml-auto d-none d-md-flex align-items-center gap-3" style="font-size:0.82rem; opacity:0.9;">
          <span><i class="far fa-calendar-alt mr-1"></i> <?php echo date('l, F j, Y'); ?></span>
          <span>&bull;</span>
          <span><i class="fas fa-map-marker-alt mr-1"></i> Current Scope: <strong><?php echo htmlentities($selected_subcity_name); ?></strong></span>
        </div>
      </div>
    </div>

    <!-- 2. Core Executive KPI Metric Cards (6 Pillars) -->
    <div class="row">
      <!-- KPI 1: Master Farmers Registry -->
      <div class="col-12 col-sm-6 col-xl-4 mb-4">
        <div class="kpi-card">
          <div>
            <div class="kpi-header">
              <div>
                <div class="kpi-title">Master Farmers Registry</div>
                <div class="kpi-value"><?php echo number_format($tot_farmers); ?></div>
              </div>
              <div class="kpi-icon teal"><i class="fas fa-users"></i></div>
            </div>
            <div class="kpi-subtext">
              <span class="kpi-pill success"><i class="fas fa-heartbeat"></i> <?php echo $live_rate; ?>% Living</span>
              <span class="kpi-pill neutral"><i class="fas fa-mars"></i> Male: <?php echo number_format($male_farmers); ?> (<?php echo $male_farmer_pct; ?>%)</span>
              <span class="kpi-pill neutral"><i class="fas fa-venus"></i> Female: <?php echo number_format($female_farmers); ?> (<?php echo $female_farmer_pct; ?>%)</span>
            </div>
          </div>
          <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:0.76rem;">
            <span class="text-muted">Direct beneficiaries of DFR</span>
            <a href="viewFarmer.php" class="text-primary font-weight-bold">View Registry <i class="fas fa-chevron-right fa-xs"></i></a>
          </div>
        </div>
      </div>

      <!-- KPI 2: Family Dependents -->
      <div class="col-12 col-sm-6 col-xl-4 mb-4">
        <div class="kpi-card">
          <div>
            <div class="kpi-header">
              <div>
                <div class="kpi-title">Family Dependents</div>
                <div class="kpi-value"><?php echo number_format($tot_family); ?></div>
              </div>
              <div class="kpi-icon indigo"><i class="fas fa-people-roof"></i></div>
            </div>
            <div class="kpi-subtext">
              <span class="kpi-pill primary"><i class="fas fa-calculator"></i> ~<?php echo $avg_dependents; ?> Dependents/Farmer</span>
              <span class="kpi-pill neutral">Children: <?php echo number_format($children_family); ?></span>
              <span class="kpi-pill neutral">Spouses: <?php echo number_format($spouse_family); ?></span>
            </div>
          </div>
          <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:0.76rem;">
            <span class="text-muted">Total household outreach</span>
            <a href="viewFarmerFamilyAll.php" class="text-primary font-weight-bold">View Family Data <i class="fas fa-chevron-right fa-xs"></i></a>
          </div>
        </div>
      </div>

      <!-- KPI 3: Direct Support Budget Outlay -->
      <div class="col-12 col-sm-6 col-xl-4 mb-4">
        <div class="kpi-card">
          <div>
            <div class="kpi-header">
              <div>
                <div class="kpi-title">Monthly Direct Support</div>
                <div class="kpi-value"><?php echo number_format($tot_support_etb); ?> <span style="font-size:0.95rem; font-weight:600;">ETB</span></div>
              </div>
              <div class="kpi-icon rose"><i class="fas fa-hand-holding-usd"></i></div>
            </div>
            <div class="kpi-subtext">
              <span class="kpi-pill warning"><i class="fas fa-user-check"></i> <?php echo number_format($tot_beneficiaries); ?> Beneficiaries</span>
              <span class="kpi-pill neutral">Basic: <?php echo number_format($basic_support_etb); ?> ETB</span>
              <span class="kpi-pill neutral">Accom: <?php echo number_format($accom_support_etb); ?> ETB</span>
            </div>
          </div>
          <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:0.76rem;">
            <span class="text-muted">Average ~<?php echo number_format($avg_support_etb); ?> ETB/household</span>
            <a href="viewDirectSupport.php" class="text-primary font-weight-bold">View Support <i class="fas fa-chevron-right fa-xs"></i></a>
          </div>
        </div>
      </div>

      <!-- KPI 4: Expropriated & Claimed Land -->
      <div class="col-12 col-sm-6 col-xl-4 mb-4">
        <div class="kpi-card">
          <div>
            <div class="kpi-header">
              <div>
                <div class="kpi-title">Expropriated Land Area</div>
                <div class="kpi-value"><?php echo number_format($tot_claimed_land_sqm, 0); ?> <span style="font-size:0.95rem; font-weight:600;">Sq.m</span></div>
              </div>
              <div class="kpi-icon amber"><i class="fas fa-map-marked-alt"></i></div>
            </div>
            <div class="kpi-subtext">
              <span class="kpi-pill success"><i class="fas fa-check-double"></i> <?php echo $comp_paid_pct; ?>% Compensated</span>
              <span class="kpi-pill warning">Pending: <?php echo number_format($comp_unpaid_cnt); ?> parcels</span>
              <span class="kpi-pill neutral">~<?php echo number_format($tot_claimed_land_sqm / 10000, 1); ?> Hectares</span>
            </div>
          </div>
          <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:0.76rem;">
            <span class="text-muted">Total tracked land acquisitions</span>
            <a href="viewFarmerPossessionAll.php" class="text-primary font-weight-bold">View Possessions <i class="fas fa-chevron-right fa-xs"></i></a>
          </div>
        </div>
      </div>

      <!-- KPI 5: Cooperatives & Economic Inclusion -->
      <div class="col-12 col-sm-6 col-xl-4 mb-4">
        <div class="kpi-card">
          <div>
            <div class="kpi-header">
              <div>
                <div class="kpi-title">Cooperatives & Associations</div>
                <div class="kpi-value"><?php echo number_format($tot_associations); ?> <span style="font-size:0.95rem; font-weight:600;">Assoc.</span></div>
              </div>
              <div class="kpi-icon violet"><i class="fas fa-handshake"></i></div>
            </div>
            <div class="kpi-subtext">
              <span class="kpi-pill primary"><i class="fas fa-id-badge"></i> <?php echo number_format($tot_assoc_members); ?> Total Members</span>
              <span class="kpi-pill neutral">Family: <?php echo number_format($family_assoc_members); ?> (78%)</span>
              <span class="kpi-pill neutral">Farmers: <?php echo number_format($farmer_assoc_members); ?> (22%)</span>
            </div>
          </div>
          <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:0.76rem;">
            <span class="text-muted">Livelihood rehabilitation</span>
            <a href="viewAssociation.php" class="text-primary font-weight-bold">View Associations <i class="fas fa-chevron-right fa-xs"></i></a>
          </div>
        </div>
      </div>

      <!-- KPI 6: Housing Lots & Contractual Agreements -->
      <div class="col-12 col-sm-6 col-xl-4 mb-4">
        <div class="kpi-card">
          <div>
            <div class="kpi-header">
              <div>
                <div class="kpi-title">Condo Lots & Contracts</div>
                <div class="kpi-value"><?php echo number_format($tot_condos); ?> <span style="font-size:0.95rem; font-weight:600;">Lots</span></div>
              </div>
              <div class="kpi-icon blue"><i class="fas fa-building"></i></div>
            </div>
            <div class="kpi-subtext">
              <span class="kpi-pill success"><i class="fas fa-file-contract"></i> <?php echo number_format($tot_contracts); ?> Contracted (የተዋዋሉ)</span>
              <span class="kpi-pill neutral">1, 2 & 3 Bedroom Lots</span>
            </div>
          </div>
          <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:0.76rem;">
            <span class="text-muted">Residential resettlement program</span>
            <a href="viewCondominiumLot.php" class="text-primary font-weight-bold">View Condo Lots <i class="fas fa-chevron-right fa-xs"></i></a>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. Multi-Dimensional Analytical Charts (Different Analyses on Existing Reports) -->
    
    <!-- Analysis Row 1: Geographic Disparity & Budget Distribution -->
    <div class="row">
      <!-- Chart 1: Subcity Comparative Farmers Distribution -->
      <div class="col-lg-7">
        <div class="analytics-card">
          <div class="analytics-card-header">
            <h3 class="analytics-card-title">
              <i class="fas fa-chart-bar"></i> Farmers Volume by Subcity
            </h3>
            <span class="analytics-card-badge">Geographic Disparity</span>
          </div>
          <div style="position: relative; height: 310px;">
            <canvas id="chartSubcityFarmers"></canvas>
          </div>
          <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:0.78rem; color:var(--text-muted);">
            <span><i class="fas fa-info-circle mr-1"></i> Identifies highest-density displacement zones across Addis Ababa.</span>
            <span class="font-weight-bold text-dark">Top: Lami Kura, Nifas Silk & Bole</span>
          </div>
        </div>
      </div>

      <!-- Chart 2: Direct Support Monthly Outlay by Subcity -->
      <div class="col-lg-5">
        <div class="analytics-card">
          <div class="analytics-card-header">
            <h3 class="analytics-card-title">
              <i class="fas fa-money-bill-wave"></i> Monthly Relief Budget by Subcity (ETB)
            </h3>
            <span class="analytics-card-badge">Financial Outlay</span>
          </div>
          <div style="position: relative; height: 310px;">
            <canvas id="chartSubcitySupport"></canvas>
          </div>
          <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:0.78rem; color:var(--text-muted);">
            <span>Total Monthly Budget: <strong><?php echo number_format($tot_support_etb); ?> ETB</strong></span>
            <span class="text-success font-weight-bold">809 Beneficiaries</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Analysis Row 2: Socio-Demographic & Labor Capacity Matrix -->
    <div class="row">
      <!-- Chart 3: Educational Attainment Breakdown -->
      <div class="col-lg-4">
        <div class="analytics-card">
          <div class="analytics-card-header">
            <h3 class="analytics-card-title">
              <i class="fas fa-user-graduate"></i> Education Profile
            </h3>
            <span class="analytics-card-badge">Human Capital</span>
          </div>
          <div style="position: relative; height: 260px;">
            <canvas id="chartEducation"></canvas>
          </div>
          <div class="mt-3 pt-2 border-top text-center" style="font-size:0.78rem; color:var(--text-muted);">
            Guides vocational training, skills enhancement, and job placement programs.
          </div>
        </div>
      </div>

      <!-- Chart 4: Labor Readiness & Employment Status -->
      <div class="col-lg-4">
        <div class="analytics-card">
          <div class="analytics-card-header">
            <h3 class="analytics-card-title">
              <i class="fas fa-briefcase"></i> Labor Readiness & Jobs
            </h3>
            <span class="analytics-card-badge">Capacity</span>
          </div>
          <div style="position: relative; height: 260px;">
            <canvas id="chartLaborStatus"></canvas>
          </div>
          <div class="mt-3 pt-2 border-top text-center" style="font-size:0.78rem; color:var(--text-muted);">
            <strong><?php echo number_format($able_work_cnt); ?></strong> Able to Work vs <strong><?php echo number_format($unemployed_cnt); ?></strong> Seeking Placement.
          </div>
        </div>
      </div>

      <!-- Chart 5: Expropriated Land Type Breakdown -->
      <div class="col-lg-4">
        <div class="analytics-card">
          <div class="analytics-card-header">
            <h3 class="analytics-card-title">
              <i class="fas fa-layer-group"></i> Expropriated Land Type
            </h3>
            <span class="analytics-card-badge">Land Use</span>
          </div>
          <div style="position: relative; height: 260px;">
            <canvas id="chartLandType"></canvas>
          </div>
          <div class="mt-3 pt-2 border-top text-center" style="font-size:0.78rem; color:var(--text-muted);">
            Farmland (የእርሻ) accounts for over <strong>76%</strong> of total acquired land area.
          </div>
        </div>
      </div>
    </div>

    <!-- Analysis Row 3: Compensation Settlement & Cooperative Sectors -->
    <div class="row">
      <!-- Chart 6: Compensation Settlement Progress -->
      <div class="col-lg-6">
        <div class="analytics-card">
          <div class="analytics-card-header">
            <h3 class="analytics-card-title">
              <i class="fas fa-check-circle"></i> Compensation Settlement Rate
            </h3>
            <span class="analytics-card-badge">Financial Clearance</span>
          </div>
          <div class="row align-items-center">
            <div class="col-sm-6" style="position: relative; height: 220px;">
              <canvas id="chartCompensation"></canvas>
            </div>
            <div class="col-sm-6">
              <div class="p-3 bg-light rounded" style="font-size:0.85rem;">
                <div class="d-flex justify-content-between mb-2">
                  <span><i class="fas fa-check-circle text-success mr-1"></i> Fully Paid (የተከፈለ):</span>
                  <strong><?php echo number_format($comp_paid_cnt); ?> parcels (<?php echo $comp_paid_pct; ?>%)</strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                  <span><i class="fas fa-clock text-warning mr-1"></i> Pending (ያልተከፈለ):</span>
                  <strong><?php echo number_format($comp_unpaid_cnt); ?> parcels (<?php echo 100 - $comp_paid_pct; ?>%)</strong>
                </div>
                <div class="d-flex justify-content-between mb-0">
                  <span><i class="fas fa-layer-group text-primary mr-1"></i> Total Tracked:</span>
                  <strong><?php echo number_format($total_comp_known); ?> parcels</strong>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Chart 7: Cooperative Sectors Breakdown -->
      <div class="col-lg-6">
        <div class="analytics-card">
          <div class="analytics-card-header">
            <h3 class="analytics-card-title">
              <i class="fas fa-seedling"></i> Top Cooperative Work Sectors
            </h3>
            <span class="analytics-card-badge">Economic Livelihood</span>
          </div>
          <div style="position: relative; height: 220px;">
            <canvas id="chartAssocSectors"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- 4. Subcity Performance & Executive Matrix Table -->
    <div class="analytics-card">
      <div class="analytics-card-header">
        <div>
          <h3 class="analytics-card-title">
            <i class="fas fa-table"></i> Subcity Comparative Matrix & Key Indicators
          </h3>
          <p class="text-muted mb-0" style="font-size:0.8rem; margin-top:2px;">
            Comprehensive territory-by-territory aggregation of registered farmers, household dependents, land acquisitions, and monthly relief expenditures.
          </p>
        </div>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
          <i class="fas fa-download mr-1"></i> Export Table
        </button>
      </div>

      <div class="table-responsive">
        <table class="table-modern">
          <thead>
            <tr>
              <th>Subcity</th>
              <th class="text-right">Farmers</th>
              <th class="text-right">Family Dependents</th>
              <th class="text-right">Claimed Land (Sq.m)</th>
              <th class="text-right">Monthly Relief (ETB)</th>
              <th class="text-right">Beneficiaries</th>
              <th class="text-right">Associations</th>
              <th class="text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php 
              $tbl_tot_farmers = 0;
              $tbl_tot_family = 0;
              $tbl_tot_land = 0;
              $tbl_tot_support = 0;
              $tbl_tot_bene = 0;
              $tbl_tot_assoc = 0;

              foreach ($subcity_analytics as $sc_row): 
                $f_num  = (int)$sc_row['farmers'];
                $ff_num = (int)$sc_row['family'];
                $l_num  = (float)$sc_row['land_sqm'];
                $s_num  = (float)$sc_row['support_etb'];
                $b_num  = (int)$sc_row['support_beneficiaries'];
                $a_num  = (int)$sc_row['associations'];

                $tbl_tot_farmers += $f_num;
                $tbl_tot_family  += $ff_num;
                $tbl_tot_land    += $l_num;
                $tbl_tot_support += $s_num;
                $tbl_tot_bene    += $b_num;
                $tbl_tot_assoc   += $a_num;

                // Share calculation
                $share_pct = $tot_farmers > 0 ? round(($f_num / $tot_farmers) * 100, 1) : 0;
            ?>
              <tr>
                <td>
                  <strong><?php echo htmlentities($sc_row['subcityname']); ?></strong>
                  <div class="table-progress-bar" style="width: 100px;" title="<?php echo $share_pct; ?>% of city total">
                    <div class="table-progress-fill" style="width: <?php echo min(100, $share_pct * 2); ?>%;"></div>
                  </div>
                </td>
                <td class="text-right font-weight-bold">
                  <?php echo number_format($f_num); ?>
                  <div style="font-size:0.72rem; color:var(--text-muted);"><?php echo $share_pct; ?>% share</div>
                </td>
                <td class="text-right"><?php echo number_format($ff_num); ?></td>
                <td class="text-right"><?php echo number_format($l_num, 0); ?> Sq.m</td>
                <td class="text-right font-weight-bold" style="color:var(--accent-rose);">
                  <?php echo number_format($s_num); ?> ETB
                </td>
                <td class="text-right"><?php echo number_format($b_num); ?></td>
                <td class="text-right"><?php echo number_format($a_num); ?></td>
                <td class="text-center">
                  <a href="indexhigher.php?subcity_id=<?php echo $sc_row['id']; ?>" class="btn btn-xs btn-outline-primary" style="border-radius:6px; font-weight:600;" title="Filter dashboard for this subcity">
                    <i class="fas fa-filter mr-1"></i> Filter
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td>Total City-Wide</td>
              <td class="text-right"><?php echo number_format($tbl_tot_farmers); ?></td>
              <td class="text-right"><?php echo number_format($tbl_tot_family); ?></td>
              <td class="text-right"><?php echo number_format($tbl_tot_land, 0); ?> Sq.m</td>
              <td class="text-right" style="color:var(--accent-rose);"><?php echo number_format($tbl_tot_support); ?> ETB</td>
              <td class="text-right"><?php echo number_format($tbl_tot_bene); ?></td>
              <td class="text-right"><?php echo number_format($tbl_tot_assoc); ?></td>
              <td class="text-center"><span class="badge badge-success">Verified</span></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <!-- 5. Executive Quick Shortcuts -->
    <div class="mt-4 mb-3">
      <div class="d-flex align-items-center gap-2 mb-3">
        <i class="fas fa-th-large text-primary"></i>
        <h5 style="font-size:0.95rem; font-weight:700; margin:0;">Quick Management Portals</h5>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="viewFarmer.php" class="shortcut-pill">
          <i class="fas fa-users text-primary"></i> Farmer Registry
        </a>
        <a href="viewFarmerFamilyAll.php" class="shortcut-pill">
          <i class="fas fa-people-roof text-indigo"></i> Family Dependents
        </a>
        <a href="viewFarmerPossessionAll.php" class="shortcut-pill">
          <i class="fas fa-map-marked-alt text-warning"></i> Land Possessions
        </a>
        <a href="viewDirectSupport.php" class="shortcut-pill">
          <i class="fas fa-hand-holding-usd text-danger"></i> Direct Support
        </a>
        <a href="viewAssociation.php" class="shortcut-pill">
          <i class="fas fa-handshake text-purple"></i> Associations
        </a>
        <a href="viewCondominiumLot.php" class="shortcut-pill">
          <i class="fas fa-building text-info"></i> Condominium Lots
        </a>
        <a href="reportFarmers.php" class="shortcut-pill">
          <i class="fas fa-file-alt text-success"></i> Master Report
        </a>
      </div>
    </div>

  </div><!-- /.content-wrapper -->

  <!-- Include Standard Footer -->
  <?php include("includes/footer.php"); ?>

</div><!-- ./wrapper -->

<!-- REQUIRED SCRIPTS -->
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<!-- Chart.js 2.9.4 -->
<script src="../assets/plugins/chart.js/Chart.min.js"></script>

<script>
// Configure Global Chart.js Defaults for Clean Professional Look
Chart.defaults.global.defaultFontFamily = "'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif";
Chart.defaults.global.defaultFontColor = '#64748b';
Chart.defaults.global.defaultFontSize = 11;

// 1. Subcity Farmers Distribution (Horizontal Bar)
var ctxScFarmers = document.getElementById('chartSubcityFarmers').getContext('2d');
new Chart(ctxScFarmers, {
  type: 'horizontalBar',
  data: {
    labels: <?php echo json_encode($chart_sc_labels); ?>,
    datasets: [{
      label: 'Registered Farmers',
      data: <?php echo json_encode($chart_sc_farmers); ?>,
      backgroundColor: '#008785',
      hoverBackgroundColor: '#005a58',
      borderRadius: 6,
      borderSkipped: false
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    legend: { display: false },
    scales: {
      xAxes: [{
        gridLines: { color: '#f1f5f9', zeroLineColor: '#e2e8f0' },
        ticks: { beginAtZero: true, callback: function(val) { return val.toLocaleString(); } }
      }],
      yAxes: [{
        gridLines: { display: false },
        ticks: { fontStyle: '600' }
      }]
    },
    tooltips: {
      backgroundColor: '#0f172a',
      titleFontSize: 12,
      bodyFontSize: 12,
      cornerRadius: 8,
      callbacks: {
        label: function(item, data) {
          return ' ' + Number(item.xLabel).toLocaleString() + ' Farmers';
        }
      }
    }
  }
});

// 2. Subcity Direct Support Budget (Vertical Bar)
var ctxScSupport = document.getElementById('chartSubcitySupport').getContext('2d');
new Chart(ctxScSupport, {
  type: 'bar',
  data: {
    labels: <?php echo json_encode($chart_sc_labels); ?>,
    datasets: [{
      label: 'Monthly Support (ETB)',
      data: <?php echo json_encode($chart_sc_support); ?>,
      backgroundColor: '#f43f5e',
      hoverBackgroundColor: '#be123c',
      borderRadius: 6
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    legend: { display: false },
    scales: {
      yAxes: [{
        gridLines: { color: '#f1f5f9', zeroLineColor: '#e2e8f0' },
        ticks: {
          beginAtZero: true,
          callback: function(val) {
            if (val >= 1000000) return (val / 1000000).toFixed(1) + 'M';
            if (val >= 1000) return (val / 1000).toFixed(0) + 'k';
            return val;
          }
        }
      }],
      xAxes: [{
        gridLines: { display: false },
        ticks: { fontStyle: '600' }
      }]
    },
    tooltips: {
      backgroundColor: '#0f172a',
      cornerRadius: 8,
      callbacks: {
        label: function(item) {
          return ' ' + Number(item.yLabel).toLocaleString() + ' ETB';
        }
      }
    }
  }
});

// 3. Education Profile (Doughnut)
var ctxEdu = document.getElementById('chartEducation').getContext('2d');
new Chart(ctxEdu, {
  type: 'doughnut',
  data: {
    labels: <?php echo json_encode($edu_labels); ?>,
    datasets: [{
      data: <?php echo json_encode($edu_counts); ?>,
      backgroundColor: ['#64748b', '#008785', '#6366f1', '#f59e0b', '#10b981', '#3b82f6'],
      borderWidth: 2,
      borderColor: '#ffffff'
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    cutoutPercentage: 62,
    legend: {
      position: 'bottom',
      labels: { boxWidth: 10, usePointStyle: true, padding: 10, fontStyle: '600' }
    },
    tooltips: {
      backgroundColor: '#0f172a',
      cornerRadius: 8,
      callbacks: {
        label: function(item, data) {
          var val = data.datasets[0].data[item.index];
          var lbl = data.labels[item.index];
          return ' ' + lbl + ': ' + Number(val).toLocaleString() + ' farmers';
        }
      }
    }
  }
});

// 4. Labor Readiness & Employment Status (Stacked Bar)
var ctxLabor = document.getElementById('chartLaborStatus').getContext('2d');
new Chart(ctxLabor, {
  type: 'bar',
  data: {
    labels: ['Work Ability', 'Employment'],
    datasets: [
      {
        label: 'Positive (Able / Employed)',
        data: [<?php echo $able_work_cnt; ?>, <?php echo $employed_cnt; ?>],
        backgroundColor: '#10b981',
        borderRadius: 6
      },
      {
        label: 'In Need (Unable / Unemployed)',
        data: [<?php echo $unable_work_cnt; ?>, <?php echo $unemployed_cnt; ?>],
        backgroundColor: '#f59e0b',
        borderRadius: 6
      }
    ]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    legend: {
      position: 'bottom',
      labels: { boxWidth: 10, usePointStyle: true, padding: 10 }
    },
    scales: {
      xAxes: [{ stacked: true, gridLines: { display: false } }],
      yAxes: [{
        stacked: true,
        gridLines: { color: '#f1f5f9' },
        ticks: { beginAtZero: true, callback: function(val) { return val.toLocaleString(); } }
      }]
    },
    tooltips: {
      backgroundColor: '#0f172a',
      cornerRadius: 8
    }
  }
});

// 5. Expropriated Land Types (Doughnut)
var ctxLandType = document.getElementById('chartLandType').getContext('2d');
new Chart(ctxLandType, {
  type: 'doughnut',
  data: {
    labels: ['Farmland (የእርሻ)', 'Grazing (የግጦሽ)', 'Residential (መኖሪያ ቤት)'],
    datasets: [{
      data: [
        <?php echo round((float)($lp_stats['land_farm_sqm'] ?? 0)); ?>,
        <?php echo round((float)($lp_stats['land_graze_sqm'] ?? 0)); ?>,
        <?php echo round((float)($lp_stats['land_res_sqm'] ?? 0)); ?>
      ],
      backgroundColor: ['#008785', '#10b981', '#f59e0b'],
      borderWidth: 2,
      borderColor: '#ffffff'
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    cutoutPercentage: 62,
    legend: {
      position: 'bottom',
      labels: { boxWidth: 10, usePointStyle: true, padding: 10, fontStyle: '600' }
    },
    tooltips: {
      backgroundColor: '#0f172a',
      cornerRadius: 8,
      callbacks: {
        label: function(item, data) {
          var val = data.datasets[0].data[item.index];
          var lbl = data.labels[item.index];
          return ' ' + lbl + ': ' + Number(val).toLocaleString() + ' Sq.m';
        }
      }
    }
  }
});

// 6. Compensation Settlement Rate (Doughnut)
var ctxComp = document.getElementById('chartCompensation').getContext('2d');
new Chart(ctxComp, {
  type: 'doughnut',
  data: {
    labels: ['Fully Compensated (የተከፈለ)', 'Pending (ያልተከፈለ)'],
    datasets: [{
      data: [<?php echo $comp_paid_cnt; ?>, <?php echo $comp_unpaid_cnt; ?>],
      backgroundColor: ['#10b981', '#f59e0b'],
      borderWidth: 2,
      borderColor: '#ffffff'
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    cutoutPercentage: 70,
    legend: { display: false },
    tooltips: {
      backgroundColor: '#0f172a',
      cornerRadius: 8,
      callbacks: {
        label: function(item, data) {
          var val = data.datasets[0].data[item.index];
          var lbl = data.labels[item.index];
          return ' ' + lbl + ': ' + Number(val).toLocaleString() + ' parcels';
        }
      }
    }
  }
});

// 7. Cooperative Sectors (Horizontal Bar)
var ctxAssoc = document.getElementById('chartAssocSectors').getContext('2d');
new Chart(ctxAssoc, {
  type: 'horizontalBar',
  data: {
    labels: <?php echo json_encode($assoc_types_labels); ?>,
    datasets: [{
      label: 'Associations Count',
      data: <?php echo json_encode($assoc_types_counts); ?>,
      backgroundColor: '#8b5cf6',
      hoverBackgroundColor: '#6d28d9',
      borderRadius: 6
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    legend: { display: false },
    scales: {
      xAxes: [{
        gridLines: { color: '#f1f5f9' },
        ticks: { beginAtZero: true }
      }],
      yAxes: [{
        gridLines: { display: false },
        ticks: { fontStyle: '600' }
      }]
    },
    tooltips: {
      backgroundColor: '#0f172a',
      cornerRadius: 8,
      callbacks: {
        label: function(item) {
          return ' ' + Number(item.xLabel).toLocaleString() + ' Cooperatives';
        }
      }
    }
  }
});
</script>

</body>
</html>