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

// ─── Delete Handler ─────────────────────────────────────────────────────────
if (isset($_GET['del']) && !empty($_GET['del'])) {
    if (!$can_delete) { header("Location: L_viewmanimaltreated.php?del_err=1&dmsg=" . urlencode("Permission denied.")); exit; }
    $del_id = intval($_GET['del']);
    $owner_check = ($u_woreda_id > 0) ? " AND (t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')" : (($u_status === 'admin') ? "" : " AND t.users_id = '$uid'");
    mysqli_query($con, "DELETE t FROM l_animal_treated t JOIN users u ON t.users_id = u.id WHERE t.id = '$del_id' $owner_check");
    if (mysqli_affected_rows($con) > 0) {
        header("Location: L_viewmanimaltreated.php?del_ok=1&dmsg=" . urlencode("Animal treated record deleted."));
    } else { header("Location: L_viewmanimaltreated.php?del_err=1&dmsg=" . urlencode("Delete failed.")); }
    exit;
}
// ─── Modal Edit POST Handler (Animal Treated) ────────────────────────────────
if (isset($_POST['update_animaltreated'])) {
    if (!$can_edit) {
        header("Location: L_viewmanimaltreated.php?del_err=1&dmsg=" . urlencode("Permission denied."));
        exit;
    }
    $rec_id    = intval($_POST['record_id']);
    $orgname   = mysqli_real_escape_string($con, trim($_POST['orgname'] ?? ''));
    $datadate  = mysqli_real_escape_string($con, trim($_POST['datadate'] ?? ''));
    $catt_qty  = intval($_POST['catt_quantity'] ?? 0);
    $catt_case = mysqli_real_escape_string($con, trim($_POST['catt_case_type'] ?? ''));
    $catt_drug = mysqli_real_escape_string($con, trim($_POST['catt_drug_type'] ?? ''));
    $sh_qty    = intval($_POST['sh_quantity'] ?? 0);
    $sh_case   = mysqli_real_escape_string($con, trim($_POST['sh_case_type'] ?? ''));
    $sh_drug   = mysqli_real_escape_string($con, trim($_POST['sh_drug_type'] ?? ''));
    $hen_qty   = intval($_POST['hen_quantity'] ?? 0);
    $hen_case  = mysqli_real_escape_string($con, trim($_POST['hen_case_type'] ?? ''));
    $hen_drug  = mysqli_real_escape_string($con, trim($_POST['hen_drug_type'] ?? ''));

    $owner_check = ($u_woreda_id > 0) ? " AND (woreda_id = '$u_woreda_id')" : (($u_status === 'admin') ? "" : " AND users_id = '$uid'");
    $up_sql = "UPDATE l_animal_treated SET 
        orgname        = '$orgname',
        datadate       = '$datadate',
        catt_quantity  = '$catt_qty',
        catt_case_type = '$catt_case',
        catt_drug_type = '$catt_drug',
        sh_quantity    = '$sh_qty',
        sh_case_type   = '$sh_case',
        sh_drug_type   = '$sh_drug',
        hen_quantity   = '$hen_qty',
        hen_case_type  = '$hen_case',
        hen_drug_type  = '$hen_drug'
        WHERE id = '$rec_id' $owner_check";

    if (mysqli_query($con, $up_sql)) {
        header("Location: L_viewmanimaltreated.php?del_ok=1&dmsg=" . urlencode("Treatment record updated successfully."));
    } else {
        header("Location: L_viewmanimaltreated.php?del_err=1&dmsg=" . urlencode("Update error: " . mysqli_error($con)));
    }
    exit;
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page           = max(1, (int)($_GET['page'] ?? 1));
$search         = trim($_GET['search'] ?? '');
$filter_struct  = trim($_GET['structure'] ?? '');

// Build WHERE clause: ALWAYS enforce woreda filter for woreda users
$where_parts = [];
if ($u_woreda_id > 0) {
    $where_parts[] = "(t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')";
} else {
    $where_parts[] = "t.users_id = '$uid'";
}

if (!empty($filter_struct) && $filter_struct !== 'All') {
    $struct_esc = mysqli_real_escape_string($con, $filter_struct);
    $where_parts[] = "t.structure = '$struct_esc'";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

function getBeneficiaryDetails($con, $row) {
    $farmers_id = $row['member_id'];
    $status     = $row['registered_status'];
    $structure  = $row['structure'];
    $fullname = ""; $gender = ""; $block = ""; $phone = ""; $birthDate = "";

    if ($structure == "በግል") {
        if ($status == "አርሶ አደር") {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $birthDate = $w['birth_date'] ?? ''; $block = $w['c_seferi'] ?? ''; $phone = $w['c_phone_no'] ?? '';
        } elseif ($status == "የአርሶ አደር ቤተሰብ") {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $block = "--"; $birthDate = $w['birth_date'] ?? ''; $phone = "--";
        } else {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_userinformation WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $block = $w['blocks'] ?? ''; $birthDate = $w['birth_date'] ?? ''; $phone = $w['phone'] ?? '';
        }
    } elseif ($structure == "በተቋም") {
        $sw = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_institution WHERE code = '$farmers_id'"));
        $fullname = $sw['institution_name'] ?? ''; $gender = "--"; $birthDate = "--"; $block = $sw['blocks'] ?? ''; $phone = $sw['phones'] ?? '';
    } else {
        $sw = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_association WHERE id = '$farmers_id'"));
        $fullname = $sw['association_name'] ?? ''; $gender = "--"; $birthDate = $sw['association_year'] ?? ''; $block = $sw['work_zone'] ?? ''; $phone = $sw['work_phone'] ?? '';
    }

    $age = "--";
    if ($birthDate && $birthDate != "--" && strtotime($birthDate)) {
        $age = date('Y') - date('Y', strtotime($birthDate));
    }
    return [
        'fullname' => $fullname ?: $farmers_id,
        'gender' => $gender ?: '-',
        'block' => $block ?: '-',
        'phone' => $phone ?: '-',
        'age' => $age
    ];
}

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, u.workplace, w.woredaname, s.subcityname
        FROM l_animal_treated t
        JOIN users u ON t.users_id = u.id
        LEFT JOIN woreda w ON u.woreda_id = w.id
        LEFT JOIN subcity s ON u.workplace = s.id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ld_animals_treated_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Date', 'Beneficiary', 'Woreda', 'Block', 'Gender', 'Age', 'Phone', 'Structure', 'Service Provider', 'Provider Name', 'Cattle Qty', 'Cattle Case', 'Cattle Drug', 'Equine Qty', 'Equine Case', 'Equine Drug', 'Sheep Qty', 'Sheep Case', 'Sheep Drug', 'Goat Qty', 'Goat Case', 'Goat Drug', 'Poultry Qty', 'Poultry Case', 'Poultry Drug', 'Dog Qty', 'Dog Case', 'Dog Drug']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $b = getBeneficiaryDetails($con, $row);
        if (!empty($search)) {
            if (stripos($b['fullname'], $search) === false && stripos($row['woredaname'] ?? '', $search) === false && stripos($row['orgname'] ?? '', $search) === false) {
                continue;
            }
        }
        fputcsv($out, [
            $n,
            $row['subcityname'] ?? 'N/A',
            $row['datadate'] ?? '',
            $b['fullname'],
            $row['woredaname'] ?? 'N/A',
            $b['block'],
            $b['gender'],
            $b['age'],
            $b['phone'],
            $row['structure'] ?? '',
            $row['orgn'] ?? '',
            $row['orgname'] ?? '',
            $row['catt_quantity'] ?? '0',
            $row['catt_case_type'] ?? '',
            $row['catt_drug_type'] ?? '',
            $row['g_catt_quantity'] ?? '0',
            $row['g_catt_case_type'] ?? '',
            $row['g_catt_drug_type'] ?? '',
            $row['sh_quantity'] ?? '0',
            $row['sh_case_type'] ?? '',
            $row['sh_drug_type'] ?? '',
            $row['gt_quantity'] ?? '0',
            $row['gt_case_type'] ?? '',
            $row['gt_drug_type'] ?? '',
            $row['hen_quantity'] ?? '0',
            $row['hen_case_type'] ?? '',
            $row['hen_drug_type'] ?? '',
            $row['dg_quantity'] ?? '0',
            $row['dg_case_type'] ?? '',
            $row['dg_drug_type'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM l_animal_treated t 
    JOIN users u ON t.users_id = u.id 
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*, u.workplace, w.woredaname, s.subcityname 
    FROM l_animal_treated t 
    JOIN users u ON t.users_id = u.id 
    LEFT JOIN woreda w ON u.woreda_id = w.id 
    LEFT JOIN subcity s ON u.workplace = s.id 
    $where_sql 
    ORDER BY t.id DESC 
    LIMIT $per_page OFFSET $offset
");

// Subcity filter removed for woreda-level users
$subcities = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ህክምናው የተሰጣቸው እንስሳት (Head Office) | Modern View</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=fallback" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">

  <style>
    :root {
      --brand: #008785;
      --brand-hover: #006b69;
      --brand-gradient: linear-gradient(135deg, #008785 0%, #005a58 100%);
      --surface: #ffffff;
      --border: #e2e8f0;
      --text: #0f172a;
      --text-muted: #64748b;
      --radius: 12px;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: #f8fafc;
      color: var(--text);
    }

    .card-modern {
      background: var(--surface);
      border-radius: var(--radius);
      border: 1px solid var(--border);
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
      overflow: hidden;
      margin-bottom: 2rem;
    }

    .card-header-modern {
      background: var(--brand-gradient);
      padding: 1.25rem 1.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      color: white;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .header-title-wrapper {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    .header-title-wrapper h3 {
      font-size: 1.25rem;
      font-weight: 700;
      margin: 0;
      letter-spacing: -0.01em;
    }

    .filter-bar {
      padding: 1.25rem 1.5rem;
      background: #ffffff;
      border-bottom: 1px solid var(--border);
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      align-items: center;
      justify-content: space-between;
    }

    .filter-group {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
      align-items: center;
      flex: 1;
    }

    .form-control-modern, .form-select-modern {
      height: 40px;
      padding: 0.375rem 0.875rem;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--text);
      background-color: #f8fafc;
      border: 1px solid var(--border);
      border-radius: 8px;
      outline: none;
      transition: all 0.2s ease;
    }

    .form-control-modern:focus, .form-select-modern:focus {
      background-color: #ffffff;
      border-color: var(--brand);
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
    }

    .table-modern-wrapper {
      position: relative;
      overflow-x: auto;
      min-height: 250px;
    }

    table.modern {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.875rem;
      text-align: left;
    }

    table.modern th {
      background: #f1f5f9;
      color: #334155;
      font-weight: 700;
      padding: 0.85rem 1rem;
      border-bottom: 2px solid var(--border);
      white-space: nowrap;
      text-transform: uppercase;
      font-size: 0.725rem;
      letter-spacing: 0.05em;
    }

    table.modern td {
      padding: 0.85rem 1rem;
      border-bottom: 1px solid var(--border);
      color: #334155;
      font-weight: 500;
      vertical-align: middle;
      white-space: nowrap;
    }

    table.modern tbody tr:hover {
      background-color: #f8fafc;
    }

    .badge-subcity {
      background: #e0f2fe;
      color: #0369a1;
      padding: 0.25rem 0.6rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.75rem;
    }

    .badge-woreda {
      background: #f1f5f9;
      color: #475569;
      padding: 0.25rem 0.6rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.75rem;
    }

    .pagination-bar {
      padding: 1rem 1.5rem;
      background: #ffffff;
      border-top: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .page-link-modern {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 36px;
      height: 36px;
      padding: 0 0.5rem;
      border-radius: 6px;
      border: 1px solid var(--border);
      background: #ffffff;
      color: var(--text);
      font-size: 0.875rem;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.15s;
    }

    .page-link-modern:hover:not(.disabled) {
      background: #f1f5f9;
      border-color: #cbd5e1;
      color: var(--text);
    }

    .page-link-modern.active {
      background: var(--brand);
      border-color: var(--brand);
      color: #ffffff;
    }

    .btn-action {
      height: 38px;
      padding: 0 1rem;
      border-radius: 8px;
      font-weight: 600;
      font-size: 0.875rem;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      transition: all 0.2s ease;
      cursor: pointer;
      border: none;
      text-decoration: none;
    }

    .btn-export {
      background: rgba(255, 255, 255, 0.15);
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.25);
    }

    .btn-export:hover {
      background: rgba(255, 255, 255, 0.25);
      color: #ffffff;
    }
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
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <?php include("includes/header.php")?>
  <?php include("includes/sidebar.php")?>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0" style="font-weight:800; letter-spacing:-0.02em;">ህክምናው የተሰጣቸው እንስሳት (Head Office)</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="#">LD Management</a></li>
              <li class="breadcrumb-item active">ህክምናው የተሰጣቸው እንስሳት</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <div class="card-modern">
          <div class="card-header-modern">
            <div class="header-title-wrapper">
              <i class="fas fa-medkit fa-lg"></i>
              <h3>ህክምናው የተሰጣቸው እንስሳት (Treated Animals)</h3>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge" style="background:rgba(255,255,255,0.2); font-size:0.85rem; padding:0.4rem 0.8rem; border-radius:8px;">
                Total: <?= number_format($total_rows) ?>
              </span>
              <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn-action btn-export">
                <i class="fas fa-file-csv"></i> Export CSV
              </a>
            </div>
          </div>

          <!-- Filter & Search Form -->
          <form method="GET" id="filterForm" class="filter-bar">
            <div class="filter-group">
              <div style="position:relative; min-width:240px; flex:1;">
                <i class="fas fa-search" style="position:absolute; left:12px; top:12px; color:var(--text-muted); font-size:0.875rem;"></i>
                <input type="text" name="search" id="searchInput" class="form-control-modern" style="padding-left:36px; width:100%;" 
                       placeholder="ፈልግ (ስም፣ ወረዳ፣ ተቋም)..." value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Subcity Filter REMOVED for woreda-level users -->
              <!-- Woreda Tag Indicator -->
              <?php if (!empty($u_woredaname)): ?>
                <span class="stat-chip" style="background:#008785; color:#fff; border-radius:8px; padding:6px 12px; font-size:13px; display:inline-flex; align-items:center;" title="Data scoped to this Woreda">
                  <i class="fas fa-map-marker-alt" style="margin-right:5px;"></i>Woreda <?= htmlspecialchars($u_woredaname) ?>
                </span>
              <?php endif; ?>

              <select name="structure" class="form-select-modern" onchange="this.form.submit()">
                <option value="All">ሁሉም አደረጃጀት (Structure)</option>
                <option value="በግል" <?= $filter_struct === 'በግል' ? 'selected' : '' ?>>በግል</option>
                <option value="በማህበር" <?= $filter_struct === 'በማህበር' ? 'selected' : '' ?>>በማህበር</option>
                <option value="በተቋም" <?= $filter_struct === 'በተቋም' ? 'selected' : '' ?>>በተቋም</option>
              </select>

              <select name="per_page" class="form-select-modern" onchange="this.form.submit()">
                <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10 / page</option>
                <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25 / page</option>
                <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50 / page</option>
                <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100 / page</option>
              </select>
            </div>

            <?php if (!empty($search) || (!empty($filter_struct) && $filter_struct !== 'All')): ?>
              <a href="L_viewmanimaltreated.php" class="btn-action" style="background:#f1f5f9; color:#475569;">
                <i class="fas fa-times"></i> አጽዳ
              </a>
            <?php endif; ?>
          </form>

          <!-- Table View -->
          <div class="table-modern-wrapper">
            <table class="modern">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Subcity</th>
                  <th>ቀን</th>
                  <th>ስም ዝርዝር</th>
                  <th>ወረዳ</th>
                  <th>ብሎክ</th>
                  <th>ፆታ</th>
                  <th>ዕድሜ</th>
                  <th>ሰልክ</th>
                  <th>አደረጃጀት</th>
                  <th>አገልግሎት ሰጪ ተቋም</th>
                  <th>ተቋም ስም</th>
                  <th>ዳልጋ ከብት</th>
                  <th>ዳልጋ (ኬዝ)</th>
                  <th>ዳልጋ (መድኃኒት)</th>
                  <th>ጋማ ከብት</th>
                  <th>ጋማ (ኬዝ)</th>
                  <th>ጋማ (መድኃኒት)</th>
                  <th>በግ</th>
                  <th>በግ (ኬዝ)</th>
                  <th>በግ (መድኃኒት)</th>
                  <th>ፍየል</th>
                  <th>ፍየል (ኬዝ)</th>
                  <th>ፍየል (መድኃኒት)</th>
                  <th>ዶሮ</th>
                  <th>ዶሮ (ኬዝ)</th>
                  <th>ዶሮ (መድኃኒት)</th>
                  <th>ውሻ</th>
                  <th>ውሻ (ኬዝ)</th>
                  <th>ውሻ (መድኃኒት)</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $num = $offset;
                $has_rows = false;
                while ($row = mysqli_fetch_assoc($query)):
                    $b = getBeneficiaryDetails($con, $row);
                    if (!empty($search)) {
                        if (stripos($b['fullname'], $search) === false && stripos($row['woredaname'] ?? '', $search) === false && stripos($row['orgname'] ?? '', $search) === false) {
                            continue;
                        }
                    }
                    $has_rows = true;
                    $num++;
                ?>
                  <tr>
                    <td><?= $num ?></td>
                    <td><span class="badge-subcity"><?= htmlspecialchars($row['subcityname'] ?? 'N/A') ?></span></td>
                    <td><?= htmlspecialchars($row['datadate'] ?? '-') ?></td>
                    <td style="font-weight:700; color:#0f172a;"><?= htmlspecialchars($b['fullname']) ?></td>
                    <td><span class="badge-woreda"><?= htmlspecialchars($row['woredaname'] ?? 'N/A') ?></span></td>
                    <td><?= htmlspecialchars($b['block']) ?></td>
                    <td><?= htmlspecialchars($b['gender']) ?></td>
                    <td><?= htmlspecialchars($b['age']) ?></td>
                    <td><?= htmlspecialchars($b['phone']) ?></td>
                    <td><?= htmlspecialchars($row['structure'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['orgn'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['orgname'] ?? '-') ?></td>
                    <td><span class="badge" style="background:#f1f5f9;"><?= htmlspecialchars($row['catt_quantity'] ?? '0') ?></span></td>
                    <td><?= htmlspecialchars($row['catt_case_type'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['catt_drug_type'] ?? '-') ?></td>
                    <td><span class="badge" style="background:#f1f5f9;"><?= htmlspecialchars($row['g_catt_quantity'] ?? '0') ?></span></td>
                    <td><?= htmlspecialchars($row['g_catt_case_type'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['g_catt_drug_type'] ?? '-') ?></td>
                    <td><span class="badge" style="background:#f1f5f9;"><?= htmlspecialchars($row['sh_quantity'] ?? '0') ?></span></td>
                    <td><?= htmlspecialchars($row['sh_case_type'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['sh_drug_type'] ?? '-') ?></td>
                    <td><span class="badge" style="background:#f1f5f9;"><?= htmlspecialchars($row['gt_quantity'] ?? '0') ?></span></td>
                    <td><?= htmlspecialchars($row['gt_case_type'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['gt_drug_type'] ?? '-') ?></td>
                    <td><span class="badge" style="background:#f1f5f9;"><?= htmlspecialchars($row['hen_quantity'] ?? '0') ?></span></td>
                    <td><?= htmlspecialchars($row['hen_case_type'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['hen_drug_type'] ?? '-') ?></td>
                    <td><span class="badge" style="background:#f1f5f9;"><?= htmlspecialchars($row['dg_quantity'] ?? '0') ?></span></td>
                    <td><?= htmlspecialchars($row['dg_case_type'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['dg_drug_type'] ?? '-') ?></td>
                    <td style="text-align:center; white-space:nowrap;">
                      <?php if ($can_edit): ?>
                        <button type="button" class="btn-tbl-action edit" title="Edit"
                          data-id="<?= $row['id'] ?>"
                          data-orgname="<?= htmlspecialchars($row['orgname'] ?? '', ENT_QUOTES) ?>"
                          data-datadate="<?= htmlspecialchars($row['datadate'] ?? '', ENT_QUOTES) ?>"
                          onclick="openEditUpdate_animaltreatedModal(this)">
                          <i class="fas fa-edit"></i>
                        </button>
                      <?php endif; ?>
                      <?php if ($can_delete): ?>
                        <a href="L_viewmanimaltreated.php?del=<?= $row['id'] ?>" class="btn-tbl-action del" title="Delete"
                          onclick="return confirm('Delete this record?')">
                          <i class="fas fa-trash-alt"></i>
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
                <?php if (!$has_rows): ?>
                  <tr>
                    <td colspan="30" style="text-align:center; padding:3rem 1rem; color:var(--text-muted);">
                      <i class="fas fa-inbox fa-3x mb-3" style="opacity:0.3;"></i>
                      <p class="mb-0">ምንም መረጃ አልተገኘም (No records found)</p>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination Bar -->
          <?php if ($total_pages > 1): ?>
            <div class="pagination-bar">
              <div style="font-size:0.875rem; color:var(--text-muted);">
                Showing <b><?= min($total_rows, $offset + 1) ?></b> to <b><?= min($total_rows, $offset + $per_page) ?></b> of <b><?= number_format($total_rows) ?></b> records
              </div>
              <div class="d-flex gap-1">
                <?php
                  $params = $_GET;
                  if ($page > 1):
                    $params['page'] = $page - 1;
                ?>
                  <a href="?<?= http_build_query($params) ?>" class="page-link-modern"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>

                <?php
                  $start = max(1, $page - 2);
                  $end   = min($total_pages, $page + 2);
                  for ($p = $start; $p <= $end; $p++):
                    $params['page'] = $p;
                ?>
                  <a href="?<?= http_build_query($params) ?>" class="page-link-modern <?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>

                <?php
                  if ($page < $total_pages):
                    $params['page'] = $page + 1;
                ?>
                  <a href="?<?= http_build_query($params) ?>" class="page-link-modern"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </section>
  </div>

  <!-- ========================================================================= -->
<!-- Professional Edit Modal for Animal Treated                                -->
<!-- ========================================================================= -->
<div class="modal fade modal-modern" id="editAnimalTreatedModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      
      <div class="modal-header">
        <div class="d-flex align-items-center">
          <div class="modal-header-icon-box">
            <i class="fas fa-stethoscope"></i>
          </div>
          <div>
            <h5 class="modal-title font-weight-bold mb-1" style="font-size:16px; letter-spacing:-0.2px;">
              የታከሙ እንስሳት መረጃ ማስተካከል &bull; Edit Animal Treated
            </h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge-header-info">
                <i class="fas fa-barcode"></i> <span id="at_badge_code">Code: -</span>
              </span>
              <span class="badge-header-info">
                <i class="fas fa-clinic-medical"></i> <span id="at_badge_org">Org: -</span>
              </span>
            </div>
          </div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <form action="L_viewmanimaltreated.php" method="POST">
        <input type="hidden" name="record_id" id="at_record_id">

        <div class="modal-body px-4 py-3" style="max-height: calc(85vh - 140px); overflow-y: auto;">
          
          <div class="modal-section-card">
            <div class="modal-section-title">
              <i class="fas fa-hospital"></i> 1. የተቋሙ ስምና ቀን (Facility & Date)
            </div>
            <div class="row">
              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern">የተቋሙ ስም (Facility Name)</label>
                <input type="text" name="orgname" id="at_orgname" class="form-control-modern" required>
              </div>
              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern"><i class="far fa-calendar-alt"></i> የታከመበት ቀን (Date)</label>
                <input type="date" name="datadate" id="at_datadate" class="form-control-modern">
              </div>
            </div>
          </div>

          <div class="modal-section-card mb-0">
            <div class="modal-section-title">
              <i class="fas fa-notes-medical"></i> 2. የታከሙ እንስሳት፣ በሽታና መድኃኒት (Diagnosis & Drugs)
            </div>
            
            <!-- Cattle -->
            <p class="font-weight-bold text-muted mb-1" style="font-size:12px;">የከብት ህክምና (Cattle)</p>
            <div class="row mb-3">
              <div class="col-md-3 form-group mb-2">
                <input type="number" name="catt_quantity" id="at_catt_qty" class="form-control-modern" placeholder="ብዛት (Qty)" min="0">
              </div>
              <div class="col-md-4 form-group mb-2">
                <input type="text" name="catt_case_type" id="at_catt_case" class="form-control-modern" placeholder="የበሽታ ዓይነት (Case)">
              </div>
              <div class="col-md-5 form-group mb-2">
                <input type="text" name="catt_drug_type" id="at_catt_drug" class="form-control-modern" placeholder="የተሰጠ መድኃኒት (Drug)">
              </div>
            </div>

            <!-- Sheep/Goat -->
            <p class="font-weight-bold text-muted mb-1" style="font-size:12px;">የበግ/ፍየል ህክምና (Sheep/Goat)</p>
            <div class="row mb-3">
              <div class="col-md-3 form-group mb-2">
                <input type="number" name="sh_quantity" id="at_sh_qty" class="form-control-modern" placeholder="ብዛት (Qty)" min="0">
              </div>
              <div class="col-md-4 form-group mb-2">
                <input type="text" name="sh_case_type" id="at_sh_case" class="form-control-modern" placeholder="የበሽታ ዓይነት (Case)">
              </div>
              <div class="col-md-5 form-group mb-2">
                <input type="text" name="sh_drug_type" id="at_sh_drug" class="form-control-modern" placeholder="የተሰጠ መድኃኒት (Drug)">
              </div>
            </div>

            <!-- Poultry -->
            <p class="font-weight-bold text-muted mb-1" style="font-size:12px;">የዶሮ ህክምና (Poultry)</p>
            <div class="row">
              <div class="col-md-3 form-group mb-2">
                <input type="number" name="hen_quantity" id="at_hen_qty" class="form-control-modern" placeholder="ብዛት (Qty)" min="0">
              </div>
              <div class="col-md-4 form-group mb-2">
                <input type="text" name="hen_case_type" id="at_hen_case" class="form-control-modern" placeholder="የበሽታ ዓይነት (Case)">
              </div>
              <div class="col-md-5 form-group mb-2">
                <input type="text" name="hen_drug_type" id="at_hen_drug" class="form-control-modern" placeholder="የተሰጠ መድኃኒት (Drug)">
              </div>
            </div>
          </div>

        </div>

        <div class="modal-footer-modern">
          <button type="button" class="btn-cancel-modern" data-dismiss="modal">
            <i class="fas fa-times mr-1"></i> Cancel / ሰርዝ
          </button>
          <button type="submit" name="update_animaltreated" class="btn-save-modern">
            <i class="fas fa-check-circle mr-1"></i> Save Changes / ለውጦችን መዝግብ
          </button>
        </div>
      </form>

    </div>
  </div>
</div>

<script>
function openEditAnimalTreatedModal(btn) {
  var recId = btn.getAttribute('data-id') || '';
  var code  = btn.getAttribute('data-code') || ('#' + recId);
  var org   = btn.getAttribute('data-orgname') || 'N/A';

  document.getElementById('at_record_id').value = recId;
  document.getElementById('at_badge_code').textContent = 'Code: ' + code;
  document.getElementById('at_badge_org').textContent = org;

  document.getElementById('at_orgname').value = org;
  document.getElementById('at_datadate').value = btn.getAttribute('data-datadate') || '';
  document.getElementById('at_catt_qty').value = btn.getAttribute('data-cattqty') || '0';
  document.getElementById('at_catt_case').value = btn.getAttribute('data-cattcase') || '';
  document.getElementById('at_catt_drug').value = btn.getAttribute('data-cattdrug') || '';
  document.getElementById('at_sh_qty').value = btn.getAttribute('data-shqty') || '0';
  document.getElementById('at_sh_case').value = btn.getAttribute('data-shcase') || '';
  document.getElementById('at_sh_drug').value = btn.getAttribute('data-shdrug') || '';
  document.getElementById('at_hen_qty').value = btn.getAttribute('data-henqty') || '0';
  document.getElementById('at_hen_case').value = btn.getAttribute('data-hencase') || '';
  document.getElementById('at_hen_drug').value = btn.getAttribute('data-hendrug') || '';

  $('#editAnimalTreatedModal').modal('show');
}
</script>

  <!-- Edit Modal -->
<div class="modal fade" id="editupdate_animaltreatedModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content" style="border-radius:12px; overflow:hidden; border:none; box-shadow:0 10px 30px rgba(0,0,0,0.15);">
      <div class="modal-header text-white" style="background:linear-gradient(135deg, #008785 0%, #006664 100%);">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-stethoscope mr-2"></i>Edit Animal Treated / የታከሙ እንስሳ ማስተካከል</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form action="L_viewmanimaltreated.php" method="POST">
        <div class="modal-body px-4 py-3">
          <input type="hidden" name="record_id" id="update_animaltreated_id">
          <div class="form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">Org Name / ተቋም</label><input type="text" name="orgname" id="update_animaltreated_orgname" class="form-control"></div>
          <div class="form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">Date / ቀን</label><input type="text" name="datadate" id="update_animaltreated_datadate" class="form-control"></div>
        </div>
        <div class="modal-footer bg-light px-4 py-3 d-flex justify-content-between">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" name="update_animaltreated" class="btn text-white font-weight-bold" style="background:#008785; padding:8px 24px;"><i class="fas fa-save mr-1"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
function openEditupdate_animaltreatedModal(btn) {
  document.getElementById('update_animaltreated_id').value = btn.getAttribute('data-id');
  document.getElementById('update_animaltreated_orgname').value = btn.getAttribute('data-orgname') || '';
  document.getElementById('update_animaltreated_datadate').value = btn.getAttribute('data-datadate') || '';
  $('#editupdate_animaltreatedModal').modal('show');
}
</script>

  <?php include("includes/footer.php");?>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>

<script>
  let searchTimer;
  document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      document.getElementById('filterForm').submit();
    }, 400);
  });
</script>
</body>
</html>
