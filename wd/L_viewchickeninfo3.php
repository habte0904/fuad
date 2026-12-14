<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';

$st_u = mysqli_query($con, "SELECT woreda_id FROM users WHERE id='$uid' LIMIT 1");
$ns_u = mysqli_fetch_assoc($st_u);
$woredas = $con->real_escape_string($ns_u['woreda_id'] ?? '');

if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}
// ─── Permission & User Woreda Check ──────────────────────────────────────────
$can_edit = false;
$can_delete = false;
$u_status     = '';
$u_woreda_id  = 0;
$u_wp_check   = '';
$u_workplace  = '';
$u_woredaname = '';

if (!empty($uid)) {
    $u_res = mysqli_query($con, "
        SELECT u.userStatus, u.woreda_id, u.wp_check, u.workplace, w.woredaname 
        FROM users u 
        LEFT JOIN woreda w ON w.id = u.woreda_id 
        WHERE u.id = '$uid' LIMIT 1
    ");
    if ($u_res && $u_row = mysqli_fetch_assoc($u_res)) {
        $u_status     = $u_row['userStatus'] ?? '';
        $u_woreda_id  = (int)($u_row['woreda_id'] ?? 0);
        $u_wp_check   = strtolower(trim($u_row['wp_check'] ?? ''));
        $u_workplace  = $u_row['workplace'] ?? '';
        $u_woredaname = $u_row['woredaname'] ?? '';
    }
    if ($u_status === 'admin') {
        $can_edit = true;
        $can_delete = true;
    } else {
        $p_res = mysqli_query($con, "SELECT can_edit, can_delete FROM permissions WHERE users_id = '$uid' LIMIT 1");
        if ($p_res && mysqli_num_rows($p_res) > 0) {
            $p_row = mysqli_fetch_assoc($p_res);
            $can_edit = ($p_row['can_edit'] === 'on');
            $can_delete = ($p_row['can_delete'] === 'on');
        }
    }
}
// ─── Delete Handler ──────────────────────────────────────────────────────────
if (isset($_GET['del']) && !empty($_GET['del'])) {
    if (!$can_delete) {
        header("Location: L_viewchickeninfo3.php?del_err=1&dmsg=" . urlencode("Permission denied: You cannot delete records."));
        exit;
    }
    $del_id = intval($_GET['del']);
    $owner_check = ($u_woreda_id > 0) ? " AND (t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')" : (($u_status === 'admin') ? "" : " AND t.users_id = '$uid'");
    $del_q = mysqli_query($con, "DELETE t FROM l_chickendb t JOIN users u ON t.users_id = u.id WHERE t.id = '$del_id' $owner_check");
    if ($del_q && mysqli_affected_rows($con) > 0) {
        header("Location: L_viewchickeninfo3.php?del_ok=1&dmsg=" . urlencode("Poultry record deleted successfully."));
    } else {
        header("Location: L_viewchickeninfo3.php?del_err=1&dmsg=" . urlencode("Delete failed or record not found."));
    }
    exit;
}
// ─── Modal Edit POST Handler (Comprehensive like L_chickeninfo.php) ──────────
if (isset($_POST['update_chicken'])) {
    if (!$can_edit) {
        header("Location: L_viewchickeninfo3.php?del_err=1&dmsg=" . urlencode("Permission denied: You cannot edit records."));
        exit;
    }
    $rec_id          = intval($_POST['record_id']);
    $chicken_type    = mysqli_real_escape_string($con, trim($_POST['chicken_type'] ?? ''));
    $structure       = mysqli_real_escape_string($con, trim($_POST['structure'] ?? 'በግል'));
    $breeding        = mysqli_real_escape_string($con, trim($_POST['breeding'] ?? 'በወለል'));
    $site_area       = floatval($_POST['site_area'] ?? 0);
    $five            = intval($_POST['five'] ?? 0);
    $ten             = intval($_POST['ten'] ?? 0);
    $fifty           = intval($_POST['fifty'] ?? 0);
    $hundred         = intval($_POST['hundred'] ?? 0);
    $inputs          = intval($_POST['inputs'] ?? 0);
    $type_breed      = mysqli_real_escape_string($con, trim($_POST['type_breed'] ?? ''));
    $chicken_age     = mysqli_real_escape_string($con, trim($_POST['chicken_age'] ?? ''));
    $day_started     = mysqli_real_escape_string($con, trim($_POST['day_started_laying_eggs'] ?? ''));
    $daily_product   = mysqli_real_escape_string($con, trim($_POST['daily_product'] ?? ''));
    $fam_consumption = mysqli_real_escape_string($con, trim($_POST['family_consumption'] ?? 'ለቤተሰብ ፍጆታ'));

    // Dynamic member / association / institution assignment
    $member_clause = "";
    if ($structure === "የማህበር" && !empty($_POST['assoc'])) {
        $assoc_val = mysqli_real_escape_string($con, trim($_POST['assoc']));
        $member_clause = ", member_id='$assoc_val', registered_status='FA'";
    } elseif ($structure === "በተቋም" && !empty($_POST['assoc1'])) {
        $inst_val = mysqli_real_escape_string($con, trim($_POST['assoc1']));
        $member_clause = ", member_id='$inst_val', registered_status='INS'";
    }

    $owner_check = ($u_woreda_id > 0) ? " AND (woreda_id = '$u_woreda_id')" : (($u_status === 'admin') ? "" : " AND users_id = '$uid'");
    $up_sql = "UPDATE l_chickendb SET 
        chicken_type            = '$chicken_type',
        structure               = '$structure',
        breeding                = '$breeding',
        site_area               = '$site_area',
        five                    = '$five',
        ten                     = '$ten',
        fifty                   = '$fifty',
        hundred                 = '$hundred',
        inputs                  = '$inputs',
        type_breed              = '$type_breed',
        chicken_age             = '$chicken_age',
        day_started_laying_eggs = '$day_started',
        daily_product           = '$daily_product',
        family_consumption      = '$fam_consumption'
        $member_clause
        WHERE id = '$rec_id' $owner_check";

    if (mysqli_query($con, $up_sql)) {
        header("Location: L_viewchickeninfo3.php?del_ok=1&dmsg=" . urlencode("Poultry record updated successfully."));
    } else {
        header("Location: L_viewchickeninfo3.php?del_err=1&dmsg=" . urlencode("Update error: " . mysqli_error($con)));
    }
    exit;
}

$subname = "ጫጩት የስጋ";
$qla = mysqli_query($con, "SELECT * FROM lsubsubsector WHERE sub_name LIKE '%$subname%'");
$nsq = mysqli_fetch_array($qla);
$idq = $nsq['id'] ?? '';

// ─── Modal Dropdown Lookups ──────────────────────────────────────────────────
$modal_chicken_types = [];
$mq = mysqli_query($con, "SELECT s.id, s.sub_name FROM lsubsubsector s JOIN sub_sector sec ON s.subsector_id = sec.id WHERE sec.sector_name LIKE '%chicken%' OR sec.sector_name LIKE '%ዶሮ%' ORDER BY s.id ASC");
if ($mq) { while ($mr = mysqli_fetch_assoc($mq)) $modal_chicken_types[] = $mr; }

$modal_associations = [];
$aq = mysqli_query($con, "SELECT id, code, association_name FROM l_association ORDER BY association_name ASC");
if ($aq) { while ($ar = mysqli_fetch_assoc($aq)) $modal_associations[] = $ar; }

$modal_institutions = [];
$iq = mysqli_query($con, "SELECT id, code, institution_name, institution_type FROM l_institution ORDER BY institution_name ASC");
if ($iq) { while ($ir = mysqli_fetch_assoc($iq)) $modal_institutions[] = $ir; }


// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page           = max(1, (int)($_GET['page'] ?? 1));
$search         = trim($_GET['search'] ?? '');
$filter_struct  = trim($_GET['structure'] ?? '');
$filter_breed   = trim($_GET['breed'] ?? '');

// Build WHERE clause: ALWAYS enforce woreda filter for woreda users
$where_parts = ["t.chicken_type = '$idq'"];
if ($u_woreda_id > 0) {
    // User belongs to a specific woreda: view ONLY their woreda's data
    $where_parts[] = "(t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')";
} else {
    $where_parts[] = "t.users_id = '$uid'";
}

if (!empty($filter_struct) && $filter_struct !== 'All') {
    $struct_esc = mysqli_real_escape_string($con, $filter_struct);
    $where_parts[] = "t.structure = '$struct_esc'";
}

if (!empty($filter_breed) && $filter_breed !== 'All') {
    $breed_esc = mysqli_real_escape_string($con, $filter_breed);
    $where_parts[] = "t.type_breed = '$breed_esc'";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

function getBeneficiaryDetails($con, $row) {
    $farmers_id = $row['member_id'];
    $status     = $row['registered_status'];
    $structure  = $row['structure'];
    $fullname = ""; $gender = ""; $worktype = ""; $block = ""; $phone = ""; $birthDate = "";

    if ($structure == "በግል") {
        if ($status == "አርሶ አደር") {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $worktype = $w['work_type'] ?? ''; $birthDate = $w['birth_date'] ?? ''; $block = $w['c_seferi'] ?? ''; $phone = $w['c_phone_no'] ?? '';
        } elseif ($status == "የአርሶ አደር ቤተሰብ") {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $worktype = $w['work_type'] ?? ''; $block = "--"; $birthDate = $w['birth_date'] ?? ''; $phone = "--";
        } else {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_userinformation WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $worktype = $w['work_type'] ?? ''; $block = $w['blocks'] ?? ''; $birthDate = $w['birth_date'] ?? ''; $phone = $w['phone'] ?? '';
        }
    } elseif ($structure == "በተቋም") {
        $sw = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_institution WHERE code = '$farmers_id'"));
        $fullname = $sw['institution_name'] ?? ''; $gender = "--"; $worktype = $sw['work_type'] ?? ''; $birthDate = "--"; $block = $sw['blocks'] ?? ''; $phone = $sw['phones'] ?? '';
    } else {
        $sw = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_association WHERE id = '$farmers_id'"));
        $fullname = $sw['association_name'] ?? ''; $gender = "--"; $worktype = $sw['work_type'] ?? ''; $birthDate = $sw['association_year'] ?? ''; $block = $sw['work_zone'] ?? ''; $phone = $sw['work_phone'] ?? '';
    }

    $age = "--";
    if ($birthDate && $birthDate != "--" && strtotime($birthDate)) {
        $age = date('Y') - date('Y', strtotime($birthDate));
    }
    return [
        'fullname' => $fullname ?: $farmers_id,
        'gender' => $gender ?: '-',
        'worktype' => $worktype ?: '-',
        'block' => $block ?: '-',
        'phone' => $phone ?: '-',
        'age' => $age
    ];
}

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, u.workplace, w.woredaname, s.subcityname
        FROM l_chickendb t
        JOIN users u ON t.users_id = u.id
        LEFT JOIN woreda w ON u.woreda_id = w.id
        LEFT JOIN subcity s ON u.workplace = s.id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ld_poultry_chicken_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Woreda', 'Beneficiary', 'Block', 'Gender', 'Age', 'Phone', 'Work Type', 'Structure', 'Breed Type', 'Chicken Age', 'Started Laying Date', 'Daily Production', 'Purpose']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $b = getBeneficiaryDetails($con, $row);
        if (!empty($search)) {
            if (stripos($b['fullname'], $search) === false && stripos($row['type_breed'] ?? '', $search) === false) {
                continue;
            }
        }
        fputcsv($out, [
            $n,
            $row['subcityname'] ?? 'N/A',
            $row['woredaname'] ?? 'N/A',
            $b['fullname'],
            $b['block'],
            $b['gender'],
            $b['age'],
            $b['phone'],
            $b['worktype'],
            $row['structure'] ?? '',
            $row['type_breed'] ?? '',
            $row['chicken_age'] ?? '',
            $row['day_started_laying_eggs'] ?? '',
            $row['daily_product'] ?? '0',
            $row['family_consumption'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM l_chickendb t 
    JOIN users u ON t.users_id = u.id 
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Fetch Chicken Records ──────────────────────────────────────────────────
$records = [];
$q = mysqli_query($con, "
    SELECT t.*, u.workplace, w.woredaname, s.subcityname
    FROM l_chickendb t
    JOIN users u ON t.users_id = u.id
    LEFT JOIN woreda w ON u.woreda_id = w.id
    LEFT JOIN subcity s ON u.workplace = s.id
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $b = getBeneficiaryDetails($con, $row);
        $records[] = array_merge($row, $b);
    }
}

// ─── Stats for Summary Chips ────────────────────────────────────────────────
$stats_q = mysqli_query($con, "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN daily_product > 0 THEN daily_product ELSE 0 END) as total_eggs
    FROM l_chickendb t
    JOIN users u ON t.users_id = u.id
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'total_eggs' => 0];

// Breeds list for filter (within current woreda)
$filter_base = ($u_woreda_id > 0) ? "WHERE (t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')" : "WHERE t.users_id = '$uid'";
$breeds_q = mysqli_query($con, "
    SELECT DISTINCT t.type_breed 
    FROM l_chickendb t 
    JOIN users u ON t.users_id = u.id 
    $filter_base AND t.chicken_type = '$idq' AND t.type_breed IS NOT NULL AND t.type_breed != '' 
    ORDER BY t.type_breed
");
$chicken_breeds = [];
while ($br = mysqli_fetch_assoc($breeds_q)) {
    $chicken_breeds[] = $br['type_breed'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>የዶሮ መረጃ (Poultry) | FUADIMS</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root {
      --brand: #008785;
      --brand-dark: #006866;
      --brand-light: #e6f6f5;
      --text: #0f172a;
      --muted: #64748b;
      --border: #e2e8f0;
      --bg: #f1f5f9;
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background: var(--bg); }

    .page-card { background:#fff; border-radius:14px; border:1px solid var(--border);
                 box-shadow:0 2px 8px rgba(15,23,42,.05); margin-bottom:20px; overflow:hidden; }
    .page-card .card-header-custom {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    }
    .page-card .card-header-custom h2 { color:#fff; margin:0; font-size:18px; font-weight:700; }
    .page-card .card-header-custom p  { color:#c7eeec; margin:0; font-size:13px; }

    .stat-chip { background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.2);
                 border-radius:9999px; padding:4px 14px; color:#fff;
                 font-size:12.5px; font-weight:600; white-space:nowrap; }

    .toolbar { padding:16px 20px; border-bottom:1px solid var(--border);
               display:flex; align-items:center; gap:10px; flex-wrap:wrap; background:#fafcfd; }
    .toolbar input[type=text], .toolbar select {
      border:1px solid var(--border); border-radius:8px; padding:7px 12px;
      font-size:13px; background:#fff; color:var(--text); outline:none;
      transition:border-color .2s;
    }
    .toolbar input[type=text]:focus, .toolbar select:focus { border-color:var(--brand); }
    .search-wrap { position:relative; flex:1; min-width:180px; max-width:280px; }
    .search-wrap i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); }
    .search-wrap input { padding-left:32px; width:100%; }

    .btn-brand { background:var(--brand); color:#fff; border:none; border-radius:8px;
                 padding:7px 18px; font-size:13px; font-weight:600; cursor:pointer;
                 transition:background .2s; display:inline-flex; align-items:center; gap:6px; text-decoration:none !important; }
    .btn-brand:hover { background:var(--brand-dark); color:#fff; }
    .btn-outline-brand { background:#fff; color:var(--brand); border:1.5px solid var(--brand);
                         border-radius:8px; padding:6px 16px; font-size:13px; font-weight:600;
                         cursor:pointer; transition:all .2s; text-decoration:none !important; display:inline-flex; align-items:center; gap:6px; }
    .btn-outline-brand:hover { background:var(--brand-light); }
    .btn-export { background:#fff; color:#0f766e; border:1.5px solid #0f766e; border-radius:8px; padding:6px 14px; font-size:13px; font-weight:600; text-decoration:none !important; display:inline-flex; align-items:center; gap:6px; transition:all .2s; }
    .btn-export:hover { background:#0f766e; color:#fff; }

    .table-wrap { overflow-x:auto; }
    table.modern { width:100%; border-collapse:collapse; }
    table.modern thead th {
      background:#f8fafc; color:var(--muted); font-size:11px; font-weight:700;
      text-transform:uppercase; letter-spacing:.5px;
      padding:10px 12px; border-bottom:2px solid var(--border); white-space:nowrap;
    }
    table.modern tbody td { padding:10px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; vertical-align:middle; color:var(--text); white-space:nowrap; }
    table.modern tbody tr:hover { background:#f8fafc; }
    table.modern tbody tr:last-child td { border-bottom:none; }

    .badge-pill { display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; }
    .badge-subcity  { background:#ecfdf5; color:#065f46; font-weight:600; }
    .badge-woreda   { background:#f1f5f9; color:#475569; font-weight:600; }

    .pagination-wrap { padding:14px 20px; border-top:1px solid var(--border);
                       display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .pagination-info { font-size:13px; color:var(--muted); }
    .pagination-nav { display:flex; gap:4px; align-items:center; flex-wrap:wrap; }
    .pag-btn { display:inline-flex; align-items:center; justify-content:center;
               min-width:34px; height:34px; padding:0 10px;
               border-radius:8px; border:1px solid var(--border); background:#fff;
               font-size:13px; font-weight:600; color:var(--text); text-decoration:none !important;
               transition:all .2s; }
    .pag-btn:hover { border-color:var(--brand); color:var(--brand); }
    .pag-btn.active { background:var(--brand); color:#fff; border-color:var(--brand); }
    .pag-btn.disabled { opacity:.4; pointer-events:none; }

    .no-results { text-align:center; padding:48px 20px; color:var(--muted); }
    .no-results i { font-size:36px; margin-bottom:12px; color:#cbd5e1; }
    .no-results p { font-size:14px; margin:0; }
          .btn-tbl-action { display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; border-radius:7px; border:1px solid transparent; font-size:12.5px; text-decoration:none !important; transition:all .2s; cursor:pointer; }
    .btn-tbl-action.edit { background:#eff6ff; color:#2563eb; border-color:#bfdbfe; }
    .btn-tbl-action.edit:hover { background:#2563eb; color:#fff; }
    .btn-tbl-action.del { background:#fef2f2; color:#dc2626; border-color:#fecaca; }
    .btn-tbl-action.del:hover { background:#dc2626; color:#fff; }
    .flash-alert { padding:12px 18px; border-radius:10px; font-weight:500; font-size:13.5px; display:flex; align-items:center; gap:10px; margin-bottom:15px; }
    .flash-alert.success { background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; }
    .flash-alert.error { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; }
      /* Professional Modal Styles */
    .modal-modern .modal-content {
      border: none;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
      background: #ffffff;
    }
    .modal-modern .modal-header {
      background: linear-gradient(135deg, #0f766e 0%, #008785 50%, #0d9488 100%);
      color: #ffffff;
      padding: 1.15rem 1.6rem;
      border-bottom: none;
      position: relative;
    }
    .modal-modern .modal-header .close {
      color: #ffffff;
      opacity: 0.85;
      text-shadow: none;
      font-weight: 300;
      font-size: 1.6rem;
      transition: all 0.2s ease;
      outline: none;
      margin: -0.5rem -0.5rem -0.5rem auto;
      padding: 0.5rem;
    }
    .modal-modern .modal-header .close:hover {
      opacity: 1;
      transform: scale(1.1);
    }
    .modal-header-icon-box {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      background: rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(8px);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      color: #ffffff;
      margin-right: 14px;
      flex-shrink: 0;
    }
    .modal-section-card {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 16px;
      margin-bottom: 14px;
      transition: all 0.2s ease;
    }
    .modal-section-card:hover {
      border-color: #cbd5e1;
      box-shadow: 0 2px 8px rgba(0,0,0,0.03);
    }
    .modal-section-title {
      font-size: 12.5px;
      font-weight: 700;
      color: #0f766e;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 7px;
    }
    .form-label-modern {
      font-size: 12.5px;
      font-weight: 600;
      color: #334155;
      margin-bottom: 4px;
      display: block;
    }
    .form-label-modern i {
      color: #0d9488;
      margin-right: 3px;
    }
    .form-control-modern {
      border-radius: 8px;
      border: 1.5px solid #e2e8f0;
      font-size: 13.5px;
      height: 38px;
      padding: 6px 12px;
      color: #0f172a;
      background-color: #ffffff;
      transition: all 0.2s ease;
      width: 100%;
    }
    .form-control-modern:focus {
      border-color: #008785;
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
      background-color: #ffffff;
      outline: none;
    }
    .modal-footer-modern {
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
      padding: 12px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .btn-save-modern {
      background: linear-gradient(135deg, #008785 0%, #0d9488 100%);
      color: #ffffff;
      font-weight: 600;
      font-size: 13.5px;
      padding: 8px 22px;
      border-radius: 9px;
      border: none;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      box-shadow: 0 4px 12px rgba(0, 135, 133, 0.25);
      transition: all 0.2s ease;
      cursor: pointer;
    }
    .btn-save-modern:hover {
      background: linear-gradient(135deg, #00706e 0%, #0b8277 100%);
      color: #ffffff;
      transform: translateY(-1px);
      box-shadow: 0 6px 16px rgba(0, 135, 133, 0.35);
    }
    .btn-cancel-modern {
      background: #ffffff;
      color: #64748b;
      font-weight: 600;
      font-size: 13px;
      padding: 8px 18px;
      border-radius: 9px;
      border: 1.5px solid #cbd5e1;
      transition: all 0.2s ease;
      cursor: pointer;
    }
    .btn-cancel-modern:hover {
      background: #f1f5f9;
      color: #334155;
      border-color: #94a3b8;
    }
    .badge-header-info {
      background: rgba(255, 255, 255, 0.22);
      color: #ffffff;
      font-size: 11.5px;
      font-weight: 600;
      padding: 3px 9px;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <div class="content-header pb-0">
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-egg mr-2" style="color:var(--brand);"></i>የዶሮ መረጃ &bull; Poultry Management
            </h4>
            <small class="text-muted">LD Management &bull; Poultry Stock, Egg Laying & Production Data</small>
          </div>
          <a href="?<?= http_build_query(array_merge($_GET, ['export'=>'csv'])) ?>" class="btn-export">
            <i class="fas fa-file-csv"></i> Export CSV
          </a>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
        <div class="page-card">

          <div class="card-header-custom">
            <div>
              <h2>ጫጩት የስጋ መረጃ</h2>
              <p>Total <?= number_format($total_rows) ?> records matching current filter</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-list mr-1"></i><?= number_format((int)$stats['total']) ?> Total Records</span>
              <span class="stat-chip"><i class="fas fa-egg mr-1"></i><?= number_format((int)$stats['total_eggs']) ?> Daily Egg Production</span>
            </div>
          </div>

          <!-- Toolbar: Search + Multi-Filters -->
          <form method="GET" action="L_viewchickeninfo3.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search beneficiary, breed…" value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Subcity Filter REMOVED for woreda-level users -->
              <!-- Woreda Tag Indicator -->
              <?php if (!empty($u_woredaname)): ?>
                <span class="stat-chip" style="background:#008785; color:#fff; border-radius:8px; padding:6px 12px; font-size:13px;" title="Data scoped to this Woreda">
                  <i class="fas fa-map-marker-alt mr-1"></i>Woreda <?= htmlspecialchars($u_woredaname) ?>
                </span>
              <?php endif; ?>

              <!-- Structure Filter -->
              <select name="structure" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Structures</option>
                <option value="በግል" <?= $filter_struct === 'በግል' ? 'selected' : '' ?>>በግል</option>
                <option value="በማህበር" <?= $filter_struct === 'በማህበር' ? 'selected' : '' ?>>በማህበር</option>
                <option value="በተቋም" <?= $filter_struct === 'በተቋም' ? 'selected' : '' ?>>በተቋም</option>
              </select>

              <!-- Breed Filter -->
              <?php if (!empty($chicken_breeds)): ?>
                <select name="breed" onchange="document.getElementById('filterForm').submit()">
                  <option value="All">All Breeds</option>
                  <?php foreach ($chicken_breeds as $br): ?>
                    <option value="<?= htmlspecialchars($br) ?>" <?= $filter_breed === $br ? 'selected' : '' ?>>
                      <?= htmlspecialchars($br) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>

              <!-- Per Page -->
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach ([10, 25, 50, 100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page == $pp ? 'selected' : '' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>

              <button type="submit" class="btn-brand">
                <i class="fas fa-search"></i> Search
              </button>

              <?php if (!empty($search) || ($filter_struct !== '' && $filter_struct !== 'All') || ($filter_breed !== '' && $filter_breed !== 'All')): ?>
                <a href="L_viewchickeninfo3.php" class="btn-outline-brand">
                  <i class="fas fa-times"></i> Clear
                </a>
              <?php endif; ?>

              <input type="hidden" name="page" value="1">
            </div>
          </form>

          <!-- Table -->
          <div class="table-wrap">
            <table class="modern">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Subcity</th>
                  <th>ወረዳ</th>
                  <th>ስም ዝርዝር</th>
                  <th>ብሎክ</th>
                  <th>ፆታ</th>
                  <th>ዕድሜ</th>
                  <th>ስልክ</th>
                  <th>የስራው ዘርፍ</th>
                  <th>አደረጃጀት</th>
                  <th>ዝርያ</th>
                  <th>የዶሮ ዕድሜ</th>
                  <th>መጣል የጀመሩበት</th>
                  <th>በቀን ምርት</th>
                  <th>ዓላማ</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($records)): ?>
                  <tr>
                    <td colspan="15">
                      <div class="no-results">
                        <i class="fas fa-search d-block"></i>
                        <p>No records found<?= !empty($search) ? ' for "'.htmlspecialchars($search).'"' : '' ?></p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                    $row_num = $offset; 
                    foreach ($records as $row): 
                      $row_num++;
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $row_num ?></td>
                      <td><span class="badge-pill badge-subcity"><?= htmlspecialchars($row['subcityname'] ?: 'N/A') ?></span></td>
                      <td><span class="badge-pill badge-woreda"><?= htmlspecialchars($row['woredaname'] ?: 'N/A') ?></span></td>
                      <td><div style="font-weight:600; color:#0f172a;"><?= htmlspecialchars($row['fullname']) ?></div></td>
                      <td><?= htmlspecialchars($row['block']) ?></td>
                      <td><?= htmlspecialchars($row['gender']) ?></td>
                      <td><?= htmlspecialchars($row['age']) ?></td>
                      <td><?= htmlspecialchars($row['phone']) ?></td>
                      <td><?= htmlspecialchars($row['worktype']) ?></td>
                      <td><span style="font-weight:600; color:#0f766e;"><?= htmlspecialchars($row['structure'] ?: '-') ?></span></td>
                      <td><?= htmlspecialchars($row['type_breed'] ?: '-') ?></td>
                      <td><?= htmlspecialchars($row['chicken_age'] ?: '-') ?></td>
                      <td><?= htmlspecialchars($row['day_started_laying_eggs'] ?: '-') ?></td>
                      <td style="font-weight:700; color:#059669;"><?= htmlspecialchars($row['daily_product'] ?: '0') ?></td>
                      <td><?= htmlspecialchars($row['family_consumption'] ?: '-') ?></td>
                      <td style="text-align:center; white-space:nowrap;">
                                                <?php if ($can_edit): ?>
                          <button type="button" class="btn-tbl-action edit" title="Edit Poultry Record"
                            data-id="<?= $row['id'] ?>"
                            data-code="<?= htmlspecialchars($row['code'] ?? '', ENT_QUOTES) ?>"
                            data-chickentype="<?= htmlspecialchars($row['chicken_type'] ?? '', ENT_QUOTES) ?>"
                            data-structure="<?= htmlspecialchars($row['structure'] ?? 'በግል', ENT_QUOTES) ?>"
                            data-memberid="<?= htmlspecialchars($row['member_id'] ?? '', ENT_QUOTES) ?>"
                            data-membername="<?= htmlspecialchars($row['fullname'] ?? '', ENT_QUOTES) ?>"
                            data-regstatus="<?= htmlspecialchars($row['registered_status'] ?? '', ENT_QUOTES) ?>"
                            data-breeding="<?= htmlspecialchars($row['breeding'] ?? 'በወለል', ENT_QUOTES) ?>"
                            data-sitearea="<?= htmlspecialchars($row['site_area'] ?? '', ENT_QUOTES) ?>"
                            data-five="<?= htmlspecialchars($row['five'] ?? '0', ENT_QUOTES) ?>"
                            data-ten="<?= htmlspecialchars($row['ten'] ?? '0', ENT_QUOTES) ?>"
                            data-fifty="<?= htmlspecialchars($row['fifty'] ?? '0', ENT_QUOTES) ?>"
                            data-hundred="<?= htmlspecialchars($row['hundred'] ?? '0', ENT_QUOTES) ?>"
                            data-inputs="<?= htmlspecialchars($row['inputs'] ?? '0', ENT_QUOTES) ?>"
                            data-breed="<?= htmlspecialchars($row['type_breed'] ?? '', ENT_QUOTES) ?>"
                            data-age="<?= htmlspecialchars($row['chicken_age'] ?? '', ENT_QUOTES) ?>"
                            data-started="<?= htmlspecialchars($row['day_started_laying_eggs'] ?? '', ENT_QUOTES) ?>"
                            data-daily="<?= htmlspecialchars($row['daily_product'] ?? '', ENT_QUOTES) ?>"
                            data-consumption="<?= htmlspecialchars($row['family_consumption'] ?? 'ለቤተሰብ ፍጆታ', ENT_QUOTES) ?>"
                            onclick="openEditChickenModal(this)">
                            <i class="fas fa-edit"></i>
                          </button>
                        <?php endif; ?>
                        <?php if ($can_delete): ?>
                          <a href="L_viewchickeninfo3.php?del=<?= $row['id'] ?>" class="btn-tbl-action del" title="Delete Record"
                            onclick="return confirm('Delete this poultry record?')">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        <?php endif; ?>
                        <?php if (!$can_edit && !$can_delete): ?><span class="text-muted">—</span><?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination Footer -->
          <div class="pagination-wrap">
            <div class="pagination-info">
              Showing <strong><?= $total_rows > 0 ? ($offset + 1) : 0 ?>–<?= min($offset + $per_page, $total_rows) ?></strong>
              of <strong><?= number_format($total_rows) ?></strong> records
            </div>

            <div class="pagination-nav">
              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>1])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>" title="First Page"><i class="fas fa-angle-double-left"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>max(1,$page-1)])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>" title="Previous Page"><i class="fas fa-angle-left"></i></a>

              <?php
                $start_page = max(1, $page - 2);
                $end_page   = min($total_pages, $page + 2);
                for ($p = $start_page; $p <= $end_page; $p++):
              ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$p])) ?>" class="pag-btn <?= $p==$page?'active':'' ?>"><?= $p ?></a>
              <?php endfor; ?>

              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>min($total_pages,$page+1)])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>" title="Next Page"><i class="fas fa-angle-right"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$total_pages])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>" title="Last Page"><i class="fas fa-angle-double-right"></i></a>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- ========================================================================= -->
<!-- Professional Edit Modal for Chicken Info (matches L_chickeninfo.php)     -->
<!-- ========================================================================= -->
<div class="modal fade modal-modern" id="editChickenModal" tabindex="-1" role="dialog" aria-labelledby="editChickenModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      
      <!-- Modal Header -->
      <div class="modal-header">
        <div class="d-flex align-items-center">
          <div class="modal-header-icon-box">
            <i class="fas fa-feather-alt"></i>
          </div>
          <div>
            <h5 class="modal-title font-weight-bold mb-1" id="editChickenModalLabel" style="font-size:16px; letter-spacing:-0.2px;">
              የዶሮ እርባታ መረጃ ማስተካከል &bull; Edit Poultry Record
            </h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge-header-info">
                <i class="fas fa-fingerprint"></i> <span id="chk_badge_code">Code: -</span>
              </span>
              <span class="badge-header-info">
                <i class="fas fa-user-circle"></i> <span id="chk_badge_beneficiary">Beneficiary: -</span>
              </span>
            </div>
          </div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <!-- Modal Form -->
      <form action="L_viewchickeninfo3.php" method="POST" id="editChickenForm">
        <input type="hidden" name="record_id" id="chk_record_id">

        <div class="modal-body px-4 py-3" style="max-height: calc(85vh - 140px); overflow-y: auto;">
          
          <!-- SECTION 1: General Category & Organization -->
          <div class="modal-section-card">
            <div class="modal-section-title">
              <i class="fas fa-sitemap"></i> 1. አጠቃላይ መረጃና አደረጃጀት (Category & Structure)
            </div>
            
            <div class="row">
              <!-- Chicken Type / Subcategory -->
              <div class="col-md-6 form-group mb-3">
                <label class="form-label-modern"><i class="fas fa-egg"></i> የዶሮ መረጃ (Sub-Category)</label>
                <select name="chicken_type" id="chk_chicken_type" class="form-control-modern" required>
                  <option value="">-- Choose Sub-Category --</option>
                  <?php foreach ($modal_chicken_types as $ct): ?>
                    <option value="<?= htmlspecialchars($ct['id']) ?>"><?= htmlspecialchars($ct['sub_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Structure -->
              <div class="col-md-6 form-group mb-3">
                <label class="form-label-modern"><i class="fas fa-network-wired"></i> አደረጃጀት (Structure)</label>
                <select name="structure" id="chk_structure" class="form-control-modern" onchange="toggleStructureFields(this.value)">
                  <option value="በግል">በግል (Individual)</option>
                  <option value="የማህበር">የማህበር (Association)</option>
                  <option value="በተቋም">በተቋም (Institution)</option>
                </select>
              </div>
            </div>

            <!-- Conditional: Association selector -->
            <div class="row" id="wrap_assoc" style="display:none;">
              <div class="col-md-12 form-group mb-2">
                <label class="form-label-modern"><i class="fas fa-users"></i> የማህበር ዝርዝር (Select Association)</label>
                <select name="assoc" id="chk_assoc" class="form-control-modern">
                  <option value="">-- Choose Association --</option>
                  <?php foreach ($modal_associations as $ass): ?>
                    <option value="<?= htmlspecialchars($ass['id']) ?>">
                      <?= htmlspecialchars($ass['code'] . ": " . $ass['association_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <!-- Conditional: Institution selector -->
            <div class="row" id="wrap_inst" style="display:none;">
              <div class="col-md-12 form-group mb-2">
                <label class="form-label-modern"><i class="fas fa-building"></i> የተቋም ሥም (Select Institution)</label>
                <select name="assoc1" id="chk_inst" class="form-control-modern">
                  <option value="">-- Choose Institution --</option>
                  <?php foreach ($modal_institutions as $ins): ?>
                    <option value="<?= htmlspecialchars($ins['code']) ?>">
                      <?= htmlspecialchars($ins['institution_type'] . ": " . $ins['institution_name'] . " (" . $ins['code'] . ")") ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <!-- Beneficiary display notice -->
            <div id="wrap_individual_info" class="p-2 rounded mt-1" style="background:#f1f5f9; font-size:12px; color:#475569;">
              <i class="fas fa-info-circle text-info mr-1"></i>
              ተመዝጋቢ (Current Beneficiary): <strong id="chk_beneficiary_name_detail">-</strong>
              (<span id="chk_regstatus_detail">-</span>)
            </div>
          </div>

          <!-- SECTION 2: Housing & Breeding System -->
          <div class="modal-section-card">
            <div class="modal-section-title">
              <i class="fas fa-warehouse"></i> 2. የእርባታ ዘዴና ቦታ (Breeding System & Housing)
            </div>

            <div class="row">
              <!-- Breeding Method -->
              <div class="col-md-6 form-group mb-3">
                <label class="form-label-modern"><i class="fas fa-layer-group"></i> እርባታው የሚካሄደው (Breeding Method)</label>
                <select name="breeding" id="chk_breeding" class="form-control-modern" onchange="toggleBreedingMethod(this.value)">
                  <option value="በወለል">በወለል (Floor System)</option>
                  <option value="በኬጅ">በኬጅ (Cage System)</option>
                </select>
              </div>

              <!-- Inputs Count -->
              <div class="col-md-6 form-group mb-3">
                <label class="form-label-modern"><i class="fas fa-boxes"></i> የግብዓት ብዛት (Inputs Count)</label>
                <input type="number" name="inputs" id="chk_inputs" class="form-control-modern" placeholder="0" min="0">
              </div>
            </div>

            <!-- Floor Area Field (when በወለል) -->
            <div class="row" id="wrap_floor_area">
              <div class="col-md-12 form-group mb-2">
                <label class="form-label-modern"><i class="fas fa-vector-square"></i> የቦታው ስፋት በካሬ (Site Area in m²)</label>
                <input type="number" step="0.01" name="site_area" id="chk_site_area" class="form-control-modern" placeholder="e.g. 50">
              </div>
            </div>

            <!-- Cage Breakdown Fields (when በኬጅ) -->
            <div id="wrap_cages" style="display:none;">
              <div class="row">
                <div class="col-md-3 col-6 form-group mb-2">
                  <label class="form-label-modern" style="font-size:12px;">በባለ አምስት (5-bird)</label>
                  <input type="number" name="five" id="chk_five" class="form-control-modern" placeholder="0" min="0">
                </div>
                <div class="col-md-3 col-6 form-group mb-2">
                  <label class="form-label-modern" style="font-size:12px;">በባለ አስር (10-bird)</label>
                  <input type="number" name="ten" id="chk_ten" class="form-control-modern" placeholder="0" min="0">
                </div>
                <div class="col-md-3 col-6 form-group mb-2">
                  <label class="form-label-modern" style="font-size:12px;">በባለ ሃምሳ (50-bird)</label>
                  <input type="number" name="fifty" id="chk_fifty" class="form-control-modern" placeholder="0" min="0">
                </div>
                <div class="col-md-3 col-6 form-group mb-2">
                  <label class="form-label-modern" style="font-size:12px;">በባለ መቶ (100-bird)</label>
                  <input type="number" name="hundred" id="chk_hundred" class="form-control-modern" placeholder="0" min="0">
                </div>
              </div>
            </div>
          </div>

          <!-- SECTION 3: Breed & Production Details -->
          <div class="modal-section-card mb-0">
            <div class="modal-section-title">
              <i class="fas fa-chart-line"></i> 3. የዝርያ ዝርዝርና ምርት (Breed & Production Details)
            </div>

            <div class="row">
              <!-- Breed Type -->
              <div class="col-md-4 form-group mb-3">
                <label class="form-label-modern"><i class="fas fa-dna"></i> የዝርያ አይነት (Breed Type)</label>
                <input type="text" name="type_breed" id="chk_breed" class="form-control-modern" placeholder="e.g. ቦቫንስ, ሳሶ, ኮክሊክ">
              </div>

              <!-- Chicken Age -->
              <div class="col-md-4 form-group mb-3">
                <label class="form-label-modern"><i class="fas fa-clock"></i> የዶሮዎች ዕድሜ (Chicken Age)</label>
                <input type="text" name="chicken_age" id="chk_age" class="form-control-modern" placeholder="e.g. 5 ወር ወይም 18 ሳምንት">
              </div>

              <!-- Date Started Laying Eggs -->
              <div class="col-md-4 form-group mb-3">
                <label class="form-label-modern"><i class="far fa-calendar-alt"></i> መጣል የጀመሩበት ቀን</label>
                <input type="date" name="day_started_laying_eggs" id="chk_started" class="form-control-modern">
              </div>
            </div>

            <div class="row">
              <!-- Daily Production -->
              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern"><i class="fas fa-cubes"></i> በቀን የሚገኝ ምርት (Daily Product)</label>
                <input type="text" name="daily_product" id="chk_daily" class="form-control-modern" placeholder="e.g. 85 እንቁላል">
              </div>

              <!-- Purpose / Consumption -->
              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern"><i class="fas fa-bullseye"></i> እርባታው የሚከናወንበት ዓላማ (Purpose)</label>
                <select name="family_consumption" id="chk_consumption" class="form-control-modern">
                  <option value="ለቤተሰብ ፍጆታ">ለቤተሰብ ፍጆታ (Family Consumption)</option>
                  <option value="ለሥራ እድል">ለሥራ እድል (Job Opportunity)</option>
                  <option value="በቄብ ደረጃ ለመሸጥ">በቄብ ደረጃ ለመሸጥ (Sell as Pullet)</option>
                  <option value="እስከ እንቁላል ጣይ ማሳደግ">እስከ እንቁላል ጣይ ማሳደግ (Grow to Layer)</option>
                </select>
              </div>
            </div>
          </div>

        </div>

        <!-- Modal Footer -->
        <div class="modal-footer-modern">
          <button type="button" class="btn-cancel-modern" data-dismiss="modal">
            <i class="fas fa-times mr-1"></i> Cancel / ሰርዝ
          </button>
          <button type="submit" name="update_chicken" class="btn-save-modern">
            <i class="fas fa-check-circle mr-1"></i> Save Changes / ለውጦችን መዝግብ
          </button>
        </div>
      </form>

    </div>
  </div>
</div>

<script>
// Dynamic toggle for Structure
function toggleStructureFields(structVal) {
  var wrapAssoc = document.getElementById('wrap_assoc');
  var wrapInst  = document.getElementById('wrap_inst');
  var wrapIndiv = document.getElementById('wrap_individual_info');

  if (structVal === 'የማህበር') {
    if (wrapAssoc) wrapAssoc.style.display = 'flex';
    if (wrapInst) wrapInst.style.display = 'none';
    if (wrapIndiv) wrapIndiv.style.display = 'none';
  } else if (structVal === 'በተቋም') {
    if (wrapAssoc) wrapAssoc.style.display = 'none';
    if (wrapInst) wrapInst.style.display = 'flex';
    if (wrapIndiv) wrapIndiv.style.display = 'none';
  } else {
    if (wrapAssoc) wrapAssoc.style.display = 'none';
    if (wrapInst) wrapInst.style.display = 'none';
    if (wrapIndiv) wrapIndiv.style.display = 'block';
  }
}

// Dynamic toggle for Breeding Method (Floor vs Cage)
function toggleBreedingMethod(breedVal) {
  var wrapFloor = document.getElementById('wrap_floor_area');
  var wrapCages = document.getElementById('wrap_cages');
  var siteAreaInput = document.getElementById('chk_site_area');

  if (breedVal === 'በኬጅ') {
    if (wrapCages) wrapCages.style.display = 'block';
    if (wrapFloor) wrapFloor.style.display = 'none';
    if (siteAreaInput) siteAreaInput.disabled = true;
  } else {
    if (wrapCages) wrapCages.style.display = 'none';
    if (wrapFloor) wrapFloor.style.display = 'flex';
    if (siteAreaInput) siteAreaInput.disabled = false;
  }
}

// Open and populate the Professional Edit Modal
function openEditChickenModal(btn) {
  var recId       = btn.getAttribute('data-id') || '';
  var code        = btn.getAttribute('data-code') || ('#' + recId);
  var memberName  = btn.getAttribute('data-membername') || 'N/A';
  var memberId    = btn.getAttribute('data-memberid') || '';
  var regStatus   = btn.getAttribute('data-regstatus') || 'LS';
  var chickenType = btn.getAttribute('data-chickentype') || '';
  var structure   = btn.getAttribute('data-structure') || 'በግል';
  var breeding    = btn.getAttribute('data-breeding') || 'በወለል';
  var siteArea    = btn.getAttribute('data-sitearea') || '';
  var five        = btn.getAttribute('data-five') || '0';
  var ten         = btn.getAttribute('data-ten') || '0';
  var fifty       = btn.getAttribute('data-fifty') || '0';
  var hundred     = btn.getAttribute('data-hundred') || '0';
  var inputs      = btn.getAttribute('data-inputs') || '0';
  var breed       = btn.getAttribute('data-breed') || '';
  var age         = btn.getAttribute('data-age') || '';
  var started     = btn.getAttribute('data-started') || '';
  var daily       = btn.getAttribute('data-daily') || '';
  var consumption = btn.getAttribute('data-consumption') || 'ለቤተሰብ ፍጆታ';

  // Set Badges
  document.getElementById('chk_badge_code').textContent = 'Code: ' + code;
  document.getElementById('chk_badge_beneficiary').textContent = memberName;
  document.getElementById('chk_beneficiary_name_detail').textContent = memberName;
  document.getElementById('chk_regstatus_detail').textContent = 'Status: ' + regStatus + ' | Member ID: ' + memberId;

  // Set Inputs
  document.getElementById('chk_record_id').value = recId;
  document.getElementById('chk_site_area').value = siteArea;
  document.getElementById('chk_five').value = five;
  document.getElementById('chk_ten').value = ten;
  document.getElementById('chk_fifty').value = fifty;
  document.getElementById('chk_hundred').value = hundred;
  document.getElementById('chk_inputs').value = inputs;
  document.getElementById('chk_breed').value = breed;
  document.getElementById('chk_age').value = age;
  document.getElementById('chk_started').value = started;
  document.getElementById('chk_daily').value = daily;

  // Set Chicken Type Select
  var ctSel = document.getElementById('chk_chicken_type');
  if (ctSel) {
    for (var i = 0; i < ctSel.options.length; i++) {
      if (ctSel.options[i].value === chickenType) { ctSel.selectedIndex = i; break; }
    }
  }

  // Set Structure Select
  var stSel = document.getElementById('chk_structure');
  if (stSel) {
    for (var i = 0; i < stSel.options.length; i++) {
      if (stSel.options[i].value === structure) { stSel.selectedIndex = i; break; }
    }
  }
  toggleStructureFields(structure);

  // Set Assoc or Inst if matching
  if (structure === 'የማህበር') {
    var aSel = document.getElementById('chk_assoc');
    if (aSel) {
      for (var i = 0; i < aSel.options.length; i++) {
        if (aSel.options[i].value === memberId) { aSel.selectedIndex = i; break; }
      }
    }
  } else if (structure === 'በተቋም') {
    var iSel = document.getElementById('chk_inst');
    if (iSel) {
      for (var i = 0; i < iSel.options.length; i++) {
        if (iSel.options[i].value === memberId) { iSel.selectedIndex = i; break; }
      }
    }
  }

  // Set Breeding Select
  var brSel = document.getElementById('chk_breeding');
  if (brSel) {
    for (var i = 0; i < brSel.options.length; i++) {
      if (brSel.options[i].value === breeding) { brSel.selectedIndex = i; break; }
    }
  }
  toggleBreedingMethod(breeding);

  // Set Consumption Select
  var cnSel = document.getElementById('chk_consumption');
  if (cnSel) {
    for (var i = 0; i < cnSel.options.length; i++) {
      if (cnSel.options[i].value === consumption) { cnSel.selectedIndex = i; break; }
    }
  }

  // Show Modal
  $('#editChickenModal').modal('show');
}
</script>

  <?php include("includes/footer.php"); ?>
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script>
var searchTimer;
document.getElementById('searchInput').addEventListener('input', function () {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(function () {
    document.querySelector('input[name="page"]').value = 1;
    document.getElementById('filterForm').submit();
  }, 400);
});
</script>
</body>
</html>
