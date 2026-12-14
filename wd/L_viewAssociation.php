<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}

// ─── Permission Check ────────────────────────────────────────────────────────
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
        header("Location: L_viewAssociation.php?del_err=1&dmsg=" . urlencode("Permission denied: You cannot delete records."));
        exit;
    }
    $del_id = intval($_GET['del']);
    $owner_check = ($u_woreda_id > 0) ? " AND (woreda_id = '$u_woreda_id' OR user_id = '$uid')" : (($u_status === 'admin') ? "" : " AND user_id = '$uid'");
    $del_q = mysqli_query($con, "DELETE FROM l_association WHERE id = '$del_id' $owner_check");
    if ($del_q && mysqli_affected_rows($con) > 0) {
        header("Location: L_viewAssociation.php?del_ok=1&dmsg=" . urlencode("Association record deleted successfully."));
    } else {
        header("Location: L_viewAssociation.php?del_err=1&dmsg=" . urlencode("Delete failed or record not found."));
    }
    exit;
}

// ─── Modal Edit POST Handler (Association) ───────────────────────────────────
if (isset($_POST['update_assoc'])) {
    if (!$can_edit) {
        header("Location: L_viewAssociation.php?del_err=1&dmsg=" . urlencode("Permission denied."));
        exit;
    }
    $rec_id   = intval($_POST['record_id']);
    $name     = mysqli_real_escape_string($con, trim($_POST['association_name'] ?? ''));
    $type     = mysqli_real_escape_string($con, trim($_POST['association_type'] ?? ''));
    $mem_m    = intval($_POST['association_member_m'] ?? 0);
    $mem_f    = intval($_POST['association_member_f'] ?? 0);
    $capital  = floatval($_POST['association_capital'] ?? 0);
    $zone     = mysqli_real_escape_string($con, trim($_POST['work_zone'] ?? ''));
    $phone    = mysqli_real_escape_string($con, trim($_POST['work_phone'] ?? ''));
    $year     = mysqli_real_escape_string($con, trim($_POST['association_year'] ?? ''));
    $worktype = mysqli_real_escape_string($con, trim($_POST['work_type'] ?? ''));

    $owner_check = ($u_woreda_id > 0) ? " AND (woreda_id = '$u_woreda_id' OR user_id = '$uid')" : (($u_status === 'admin') ? "" : " AND user_id = '$uid'");
    $up_sql = "UPDATE l_association SET 
        association_name     = '$name',
        association_type     = '$type',
        association_member_m = '$mem_m',
        association_member_f = '$mem_f',
        association_capital  = '$capital',
        work_zone            = '$zone',
        work_phone           = '$phone',
        association_year     = '$year',
        work_type            = '$worktype'
        WHERE id = '$rec_id' $owner_check";

    if (mysqli_query($con, $up_sql)) {
        header("Location: L_viewAssociation.php?del_ok=1&dmsg=" . urlencode("Association updated successfully."));
    } else {
        header("Location: L_viewAssociation.php?del_err=1&dmsg=" . urlencode("Update error: " . mysqli_error($con)));
    }
    exit;
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page           = max(1, (int)($_GET['page'] ?? 1));
$search         = trim($_GET['search'] ?? '');
$filter_work    = trim($_GET['work_type'] ?? '');
$filter_year    = trim($_GET['year'] ?? '');
$filter_zone    = trim($_GET['zone'] ?? '');

// Build WHERE clause: ALWAYS enforce woreda filter for woreda users
$where_parts = [];
if ($u_woreda_id > 0) {
    // User belongs to a specific woreda: view ONLY their woreda's data
    $where_parts[] = "(t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')";
} else {
    $where_parts[] = "t.user_id = '$uid'";
}

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(t.association_name LIKE '%$search_escaped%' OR t.code LIKE '%$search_escaped%' OR t.work_phone LIKE '%$search_escaped%' OR t.work_zone LIKE '%$search_escaped%' OR t.work_type LIKE '%$search_escaped%')";
}

if (!empty($filter_work) && $filter_work !== 'All') {
    $work_esc = mysqli_real_escape_string($con, $filter_work);
    $where_parts[] = "t.work_type = '$work_esc'";
}

if (!empty($filter_year) && $filter_year !== 'All') {
    $year_esc = mysqli_real_escape_string($con, $filter_year);
    $where_parts[] = "t.association_year = '$year_esc'";
}

if (!empty($filter_zone) && $filter_zone !== 'All') {
    $zone_esc = mysqli_real_escape_string($con, $filter_zone);
    $where_parts[] = "t.work_zone = '$zone_esc'";
}

$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.id, s.subcityname, COALESCE(w.woredaname, w2.woredaname) as woredaname, t.code, t.association_name, t.association_year, t.work_type, t.work_field, t.work_zone, t.work_phone
        FROM l_association t
        LEFT JOIN users u ON u.id = t.user_id
        LEFT JOIN subcity s ON s.id = t.subcity_id
        LEFT JOIN woreda w ON w.id = t.woreda_id
        LEFT JOIN woreda w2 ON w2.id = u.woreda_id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ld_association_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Woreda', 'Code', 'Association Name', 'Year', 'Work Type', 'Work Field', 'Zone', 'Phone']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        fputcsv($out, [
            $n,
            $row['subcityname'] ?? 'N/A',
            $row['woredaname'] ?? 'N/A',
            $row['code'],
            $row['association_name'],
            $row['association_year'] ?? '',
            $row['work_type'] ?? '',
            $row['work_field'] ?? '',
            $row['work_zone'] ?? '',
            $row['work_phone'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM l_association t 
    LEFT JOIN users u ON u.id = t.user_id 
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Fetch Associations with Subcity and Woreda ─────────────────────────────
$associations = [];
$q = mysqli_query($con, "
    SELECT t.*, s.subcityname, COALESCE(w.woredaname, w2.woredaname) as woredaname
    FROM l_association t
    LEFT JOIN users u ON u.id = t.user_id
    LEFT JOIN subcity s ON s.id = t.subcity_id
    LEFT JOIN woreda w ON w.id = t.woreda_id
    LEFT JOIN woreda w2 ON w2.id = u.woreda_id
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $associations[] = $row;
    }
}

// ─── Stats for Summary Chips ────────────────────────────────────────────────
$stats_q = mysqli_query($con, "
    SELECT 
        COUNT(*) as total,
        COUNT(DISTINCT t.work_zone) as total_zones,
        COUNT(DISTINCT t.work_type) as total_types
    FROM l_association t
    LEFT JOIN users u ON u.id = t.user_id
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'total_zones' => 0, 'total_types' => 0];

// Woreda scope base condition for filter options
$filter_base = ($u_woreda_id > 0) ? "WHERE (t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')" : "WHERE t.user_id = '$uid'";

// Work types for filter (within current woreda)
$works_q = mysqli_query($con, "
    SELECT DISTINCT t.work_type 
    FROM l_association t 
    LEFT JOIN users u ON u.id = t.user_id 
    $filter_base AND t.work_type IS NOT NULL AND t.work_type != '' 
    ORDER BY t.work_type
");
$work_types = [];
while ($w = mysqli_fetch_assoc($works_q)) {
    $work_types[] = $w['work_type'];
}

// Years for filter (within current woreda)
$years_q = mysqli_query($con, "
    SELECT DISTINCT t.association_year 
    FROM l_association t 
    LEFT JOIN users u ON u.id = t.user_id 
    $filter_base AND t.association_year IS NOT NULL AND t.association_year != '' 
    ORDER BY t.association_year DESC
");
$assoc_years = [];
while ($y = mysqli_fetch_assoc($years_q)) {
    $assoc_years[] = $y['association_year'];
}

// Zones for filter (within current woreda)
$zones_q = mysqli_query($con, "
    SELECT DISTINCT t.work_zone 
    FROM l_association t 
    LEFT JOIN users u ON u.id = t.user_id 
    $filter_base AND t.work_zone IS NOT NULL AND t.work_zone != '' 
    ORDER BY t.work_zone
");
$work_zones = [];
while ($zn = mysqli_fetch_assoc($zones_q)) {
    $work_zones[] = $zn['work_zone'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Association Information (LD) | FUADIMS</title>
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

    /* Page card */
    .page-card { background:#fff; border-radius:14px; border:1px solid var(--border);
                 box-shadow:0 2px 8px rgba(15,23,42,.05); margin-bottom:20px; overflow:hidden; }
    .page-card .card-header-custom {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    }
    .page-card .card-header-custom h2 { color:#fff; margin:0; font-size:18px; font-weight:700; }
    .page-card .card-header-custom p  { color:#c7eeec; margin:0; font-size:13px; }

    .btn-tbl-action { width:30px; height:30px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; text-decoration:none !important; transition:all .2s; font-size:12px; border:none; }
    .btn-tbl-action.member { background: #dcfce7; color: #16a34a; }
    .btn-tbl-action.member:hover { background: #16a34a; color: #fff; }
    /* Stat chips */
    .stat-chip { background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.2);
                 border-radius:9999px; padding:4px 14px; color:#fff;
                 font-size:12.5px; font-weight:600; white-space:nowrap; }

    /* Toolbar */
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

    /* Table */
    .table-wrap { overflow-x:auto; }
    table.modern { width:100%; border-collapse:collapse; }
    table.modern thead th {
      background:#f8fafc; color:var(--muted); font-size:11.5px; font-weight:700;
      text-transform:uppercase; letter-spacing:.5px;
      padding:11px 14px; border-bottom:2px solid var(--border); white-space:nowrap;
    }
    table.modern tbody td { padding:11px 14px; font-size:13px; border-bottom:1px solid #f1f5f9; vertical-align:middle; color:var(--text); }
    table.modern tbody tr:hover { background:#f8fafc; }
    table.modern tbody tr:last-child td { border-bottom:none; }

        .btn-tbl-action { display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; border-radius:7px; border:1px solid transparent; font-size:12.5px; text-decoration:none !important; transition:all .2s; cursor:pointer; }
    .btn-tbl-action.member { background:#f0fdf4; color:#16a34a; border-color:#bbf7d0; }
    .btn-tbl-action.member:hover { background:#16a34a; color:#fff; }
    .btn-tbl-action.edit { background:#eff6ff; color:#2563eb; border-color:#bfdbfe; }
    .btn-tbl-action.edit:hover { background:#2563eb; color:#fff; }
    .btn-tbl-action.del { background:#fef2f2; color:#dc2626; border-color:#fecaca; }
    .btn-tbl-action.del:hover { background:#dc2626; color:#fff; }
    .flash-alert { padding:12px 18px; border-radius:10px; font-weight:500; font-size:13.5px; display:flex; align-items:center; gap:10px; margin-bottom:15px; }
    .flash-alert.success { background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; }
    .flash-alert.error { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; }

    /* Badges */
    .badge-pill { display:inline-block; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; }
    .badge-subcity  { background:#ecfdf5; color:#065f46; font-weight:600; }
    .badge-woreda   { background:#f1f5f9; color:#475569; font-weight:600; }

    /* Pagination */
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

    /* Empty state */
    .no-results { text-align:center; padding:48px 20px; color:var(--muted); }
    .no-results i { font-size:36px; margin-bottom:12px; color:#cbd5e1; }
    .no-results p { font-size:14px; margin:0; }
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
              <i class="fas fa-handshake mr-2" style="color:var(--brand);"></i>ማህበር መረጃ (Associations)
            </h4>
            <small class="text-muted">LD Management &bull; Livestock Associations Directory</small>
          </div>
          <a href="?<?= http_build_query(array_merge($_GET, ['export'=>'csv'])) ?>" class="btn-export">
            <i class="fas fa-file-csv"></i> Export CSV
          </a>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
                <?php if (!empty($_GET['del_ok']) || !empty($_GET['del_err'])): ?>
          <div class="flash-alert <?= !empty($_GET['del_ok']) ? 'success' : 'error' ?>">
            <i class="fas <?= !empty($_GET['del_ok']) ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
            <?= htmlspecialchars($_GET['dmsg'] ?? (!empty($_GET['del_ok']) ? 'Action completed.' : 'Action failed.')) ?>
          </div>
        <?php endif; ?>
        <div class="page-card">

          <!-- Card Header with Gradient and Live Stats -->
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-sitemap mr-2"></i>Livestock Associations</h2>
              <p>Total <?= number_format($total_rows) ?> associations matching current criteria</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-building mr-1"></i><?= number_format((int)$stats['total']) ?> Total</span>
              <span class="stat-chip"><i class="fas fa-map-marker-alt mr-1"></i><?= number_format((int)($stats['total_zones'] ?? 0)) ?> Zones</span>
              <span class="stat-chip"><i class="fas fa-tags mr-1"></i><?= number_format((int)($stats['total_types'] ?? 0)) ?> Work Types</span>
            </div>
          </div>

          <!-- Toolbar: Search + Multi-Filters -->
          <form method="GET" action="L_viewAssociation.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search name, code, phone, zone…" value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Woreda Tag Indicator -->
              <?php if (!empty($u_woredaname)): ?>
                <span class="stat-chip" style="background:#008785; color:#fff; border-radius:8px; padding:6px 12px; font-size:13px;" title="Data scoped to this Woreda">
                  <i class="fas fa-map-marker-alt mr-1"></i>Woreda <?= htmlspecialchars($u_woredaname) ?>
                </span>
              <?php endif; ?>

              <!-- Work Type Filter -->
              <?php if (!empty($work_types)): ?>
                <select name="work_type" onchange="document.getElementById('filterForm').submit()">
                  <option value="All">All Work Types</option>
                  <?php foreach ($work_types as $wt): ?>
                    <option value="<?= htmlspecialchars($wt) ?>" <?= $filter_work === $wt ? 'selected' : '' ?>>
                      <?= htmlspecialchars($wt) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>

              <!-- Association Year Filter -->
              <?php if (!empty($assoc_years)): ?>
                <select name="year" onchange="document.getElementById('filterForm').submit()">
                  <option value="All">All Years</option>
                  <?php foreach ($assoc_years as $yr): ?>
                    <option value="<?= htmlspecialchars($yr) ?>" <?= $filter_year === $yr ? 'selected' : '' ?>>
                      <?= htmlspecialchars($yr) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>

              <!-- Work Zone Filter -->
              <?php if (!empty($work_zones)): ?>
                <select name="zone" onchange="document.getElementById('filterForm').submit()">
                  <option value="All">All Zones</option>
                  <?php foreach ($work_zones as $zn): ?>
                    <option value="<?= htmlspecialchars($zn) ?>" <?= $filter_zone === $zn ? 'selected' : '' ?>>
                      Zone <?= htmlspecialchars($zn) ?>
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

              <?php if (!empty($search) || ($filter_work !== '' && $filter_work !== 'All') || ($filter_year !== '' && $filter_year !== 'All') || ($filter_zone !== '' && $filter_zone !== 'All')): ?>
                <a href="L_viewAssociation.php" class="btn-outline-brand">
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
                  <th>Woreda</th>
                  <th>Code</th>
                  <th>Association Name</th>
                  <th>Organized Year</th>
                  <th>Work Type</th>
                  <th>Work Field</th>
                  <th>Zone</th>
                  <th>Phone</th>
                    <th style="text-align:center;">Members</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($associations)): ?>
                  <tr>
                    <td colspan="10">
                      <div class="no-results">
                        <i class="fas fa-search d-block"></i>
                        <p>No associations found<?= !empty($search) ? ' for "'.htmlspecialchars($search).'"' : '' ?></p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                    $row_num = $offset; 
                    foreach ($associations as $row): 
                      $row_num++;
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $row_num ?></td>
                      <td>
                        <span class="badge-pill badge-subcity">
                          <?= htmlspecialchars($row['subcityname'] ?: 'N/A') ?>
                        </span>
                      </td>
                      <td>
                        <span class="badge-pill badge-woreda">
                          <?= htmlspecialchars($row['woredaname'] ?: 'N/A') ?>
                        </span>
                      </td>
                      <td>
                        <code style="background:#f1f5f9; padding:2px 6px; border-radius:4px; font-size:11.5px; color:#475569;">
                          <?= htmlspecialchars($row['code'] ?: '-') ?>
                        </code>
                      </td>
                      <td>
                        <div style="font-weight:600; font-size:13.5px; color:#0f172a;">
                          <?= htmlspecialchars($row['association_name']) ?>
                        </div>
                      </td>
                      <td style="color:#64748b; font-size:12.5px;">
                        <?= htmlspecialchars($row['association_year'] ?: '-') ?>
                      </td>
                      <td>
                        <span style="font-weight:500; color:#334155;">
                          <?= htmlspecialchars($row['work_type'] ?: '-') ?>
                        </span>
                      </td>
                      <td style="font-size:12.5px; color:#64748b;">
                        <?= htmlspecialchars($row['work_field'] ?: '-') ?>
                      </td>
                      <td style="font-size:12.5px; color:#64748b;">
                        <?= htmlspecialchars($row['work_zone'] ?: '-') ?>
                      </td>
                      <td style="font-size:12.5px; color:#475569;">
                        <?= htmlspecialchars($row['work_phone'] ?: '-') ?>
                      </td>
                      <td style="text-align:center;">
                        <a href="L_viewSingleAssociationMember.php?cid=<?= $row['id'] ?>" class="btn-tbl-action member" title="View Members">
                          <i class="fas fa-users"></i>
                        </a>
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
              of <strong><?= number_format($total_rows) ?></strong> associations
            </div>

            <div class="pagination-nav">
              <!-- First & Prev -->
              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>1])) ?>"
                 class="pag-btn <?= $page<=1?'disabled':'' ?>" title="First Page">
                <i class="fas fa-angle-double-left"></i>
              </a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>max(1,$page-1)])) ?>"
                 class="pag-btn <?= $page<=1?'disabled':'' ?>" title="Previous Page">
                <i class="fas fa-angle-left"></i>
              </a>

              <!-- Page numbers (window of 5 pages) -->
              <?php
                $start_page = max(1, $page - 2);
                $end_page   = min($total_pages, $page + 2);
                for ($p = $start_page; $p <= $end_page; $p++):
              ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$p])) ?>"
                   class="pag-btn <?= $p==$page?'active':'' ?>">
                  <?= $p ?>
                </a>
              <?php endfor; ?>

              <!-- Next & Last -->
              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>min($total_pages,$page+1)])) ?>"
                 class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>" title="Next Page">
                <i class="fas fa-angle-right"></i>
              </a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$total_pages])) ?>"
                 class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>" title="Last Page">
                <i class="fas fa-angle-double-right"></i>
              </a>
            </div>
          </div>

        </div><!-- /.page-card -->
      </div>
    </div>
  </div>

  <?php include("includes/footer.php"); ?>
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script>
// Live search with debounce — auto submits form after 400ms without typing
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
