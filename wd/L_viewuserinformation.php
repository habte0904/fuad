<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}

// ─── Resolve the current user's status, woreda & LD permissions ──────────────
$u_status     = '';
$u_woreda_id  = 0;
$u_wp_check   = '';
$u_workplace  = '';
$u_woredaname = '';
$perm_ld      = [];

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
    $p_res = mysqli_query($con, "SELECT * FROM permissions WHERE users_id = '$uid' LIMIT 1");
    if ($p_res && mysqli_num_rows($p_res) > 0) {
        $perm_ld = mysqli_fetch_assoc($p_res);
    }
}
// Admins always have edit & delete; others need explicit permission
$can_edit   = ($u_status === 'admin' || ($perm_ld['can_edit']   ?? '') === 'on');
$can_delete = ($u_status === 'admin' || ($perm_ld['can_delete'] ?? '') === 'on');

// ─── Modal Edit POST Handler (User Information) ──────────────────────────────
if (isset($_POST['update_userinfo'])) {
    if (!$can_edit) {
        header("Location: L_viewuserinformation.php?del_err=1&dmsg=" . urlencode("Permission denied."));
        exit;
    }
    $rec_id     = intval($_POST['record_id']);
    $fullname   = mysqli_real_escape_string($con, trim($_POST['fullname'] ?? ''));
    $gender     = mysqli_real_escape_string($con, trim($_POST['gender'] ?? ''));
    $birth_date = mysqli_real_escape_string($con, trim($_POST['birth_date'] ?? ''));
    $blocks     = mysqli_real_escape_string($con, trim($_POST['blocks'] ?? ''));
    $work_type  = mysqli_real_escape_string($con, trim($_POST['work_type'] ?? ''));
    $phone      = mysqli_real_escape_string($con, trim($_POST['phone'] ?? ''));
    $reg_year   = mysqli_real_escape_string($con, trim($_POST['reg_year'] ?? ''));

    $owner_check = ($u_status === 'admin') ? "" : " AND users_id = '$uid'";
    $up_sql = "UPDATE l_userinformation SET 
        fullname   = '$fullname',
        gender     = '$gender',
        birth_date = '$birth_date',
        blocks     = '$blocks',
        work_type  = '$work_type',
        phone      = '$phone',
        reg_year   = '$reg_year'
        WHERE id = '$rec_id' $owner_check";

    if (mysqli_query($con, $up_sql)) {
        header("Location: L_viewuserinformation.php?del_ok=1&dmsg=" . urlencode("Farmer/User record updated successfully."));
    } else {
        header("Location: L_viewuserinformation.php?del_err=1&dmsg=" . urlencode("Update error: " . mysqli_error($con)));
    }
    exit;
}

// ─── Handle Delete ────────────────────────────────────────────────────────────
$delete_msg = '';
if (isset($_GET['del']) && !empty($_GET['del'])) {
    if (!$can_delete) {
        $delete_msg = 'error:You do not have permission to delete records.';
    } else {
        $del_id = (int)$_GET['del'];
        $del_q  = mysqli_query($con, "DELETE FROM l_userinformation WHERE id = '$del_id' AND users_id = '$uid'");
        if ($del_q && mysqli_affected_rows($con) > 0) {
            $delete_msg = 'success:Record deleted successfully.';
        } else {
            $delete_msg = 'error:Record could not be deleted.';
        }
    }
    // Redirect to avoid re-deletion on refresh
    $qs = $_GET;
    unset($qs['del']);
    $type = strpos($delete_msg, 'success') === 0 ? 'del_ok' : 'del_err';
    $msg  = urlencode(substr($delete_msg, strpos($delete_msg, ':') + 1));
    header("Location: L_viewuserinformation.php?" . http_build_query($qs) . "&$type=1&dmsg=$msg");
    exit;
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page           = max(1, (int)($_GET['page'] ?? 1));
$search         = trim($_GET['search'] ?? '');
$filter_gender  = trim($_GET['gender'] ?? '');
$filter_work    = trim($_GET['work_type'] ?? '');
$filter_year    = trim($_GET['reg_year'] ?? '');
$filter_block   = trim($_GET['block'] ?? '');

// Build WHERE clause: ALWAYS enforce woreda filter for woreda users
$where_parts = [];
if ($u_woreda_id > 0) {
    // User belongs to a specific woreda: view ONLY their woreda's data
    $where_parts[] = "(t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')";
} else {
    // Fallback if not configured with woreda_id
    $where_parts[] = "t.users_id = '$uid'";
}

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(t.fullname LIKE '%$search_escaped%' OR t.reg_code_no LIKE '%$search_escaped%' OR t.phone LIKE '%$search_escaped%' OR t.blocks LIKE '%$search_escaped%' OR t.work_type LIKE '%$search_escaped%')";
}

if (!empty($filter_gender) && $filter_gender !== 'All') {
    $gender_esc = mysqli_real_escape_string($con, $filter_gender);
    $where_parts[] = "t.gender = '$gender_esc'";
}

if (!empty($filter_work) && $filter_work !== 'All') {
    $work_esc = mysqli_real_escape_string($con, $filter_work);
    $where_parts[] = "t.work_type = '$work_esc'";
}

if (!empty($filter_year) && $filter_year !== 'All') {
    $year_esc = mysqli_real_escape_string($con, $filter_year);
    $where_parts[] = "t.reg_year = '$year_esc'";
}

if (!empty($filter_block) && $filter_block !== 'All') {
    $block_esc = mysqli_real_escape_string($con, $filter_block);
    $where_parts[] = "t.blocks = '$block_esc'";
}

$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.id, s.subcityname, COALESCE(w.woredaname, w2.woredaname) as woredaname, t.reg_code_no, t.fullname, t.blocks, t.gender, t.birth_date, t.phone, t.work_type, t.reg_year
        FROM l_userinformation t
        LEFT JOIN users u ON u.id = t.users_id
        LEFT JOIN subcity s ON s.id = t.subcity_id
        LEFT JOIN woreda w ON w.id = t.woreda_id
        LEFT JOIN woreda w2 ON w2.id = u.woreda_id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ld_user_information_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Woreda', 'Reg Code', 'Full Name', 'Block', 'Gender', 'Age', 'Phone', 'Work Type', 'Registered Year']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $age = '-';
        if (!empty($row['birth_date']) && strtotime($row['birth_date'])) {
            $age = date('Y') - date('Y', strtotime($row['birth_date']));
        }
        fputcsv($out, [
            $n,
            $row['subcityname'] ?? 'N/A',
            $row['woredaname'] ?? 'N/A',
            $row['reg_code_no'],
            $row['fullname'],
            $row['blocks'] ?? '',
            ucfirst($row['gender'] ?? ''),
            $age,
            $row['phone'] ?? '',
            $row['work_type'] ?? '',
            $row['reg_year'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM l_userinformation t 
    LEFT JOIN users u ON u.id = t.users_id 
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Fetch Records with Subcity and Woreda ──────────────────────────────────
$records = [];
$q = mysqli_query($con, "
    SELECT t.*, s.subcityname, COALESCE(w.woredaname, w2.woredaname) as woredaname
    FROM l_userinformation t
    LEFT JOIN users u ON u.id = t.users_id
    LEFT JOIN subcity s ON s.id = t.subcity_id
    LEFT JOIN woreda w ON w.id = t.woreda_id
    LEFT JOIN woreda w2 ON w2.id = u.woreda_id
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $records[] = $row;
    }
}

// ─── Stats for Summary Chips ────────────────────────────────────────────────
$stats_q = mysqli_query($con, "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN t.gender='male' OR t.gender='Male' THEN 1 ELSE 0 END) as males,
        SUM(CASE WHEN t.gender='female' OR t.gender='Female' THEN 1 ELSE 0 END) as females
    FROM l_userinformation t
    LEFT JOIN users u ON u.id = t.users_id
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'males' => 0, 'females' => 0];

// Woreda base condition for dropdown filter items
$filter_base = ($u_woreda_id > 0) ? "WHERE (t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')" : "WHERE t.users_id = '$uid'";

// Work types for filter (within current woreda)
$works_q = mysqli_query($con, "
    SELECT DISTINCT t.work_type 
    FROM l_userinformation t 
    LEFT JOIN users u ON u.id = t.users_id 
    $filter_base AND t.work_type IS NOT NULL AND t.work_type != '' 
    ORDER BY t.work_type LIMIT 50
");
$work_types = [];
while ($w = mysqli_fetch_assoc($works_q)) {
    $work_types[] = $w['work_type'];
}

// Reg years for filter (within current woreda)
$years_q = mysqli_query($con, "
    SELECT DISTINCT t.reg_year 
    FROM l_userinformation t 
    LEFT JOIN users u ON u.id = t.users_id 
    $filter_base AND t.reg_year IS NOT NULL AND t.reg_year != '' 
    ORDER BY t.reg_year DESC LIMIT 30
");
$reg_years = [];
while ($yr = mysqli_fetch_assoc($years_q)) {
    $reg_years[] = $yr['reg_year'];
}

// Blocks for filter (within current woreda)
$blocks_q = mysqli_query($con, "
    SELECT DISTINCT t.blocks 
    FROM l_userinformation t 
    LEFT JOIN users u ON u.id = t.users_id 
    $filter_base AND t.blocks IS NOT NULL AND t.blocks != '' 
    ORDER BY t.blocks ASC LIMIT 50
");
$blocks_list = [];
while ($bl = mysqli_fetch_assoc($blocks_q)) {
    $blocks_list[] = $bl['blocks'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>User Information Data (LD) | FUADIMS</title>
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

    .btn-tbl-action { width:30px; height:30px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; text-decoration:none !important; transition:all .2s; font-size:12px; border:none; cursor:pointer; }
    .btn-tbl-action.edit { background: #e0f2fe; color: #0284c7; }
    .btn-tbl-action.edit:hover { background: #0284c7; color: #fff; }
    .btn-tbl-action.del { background: #fee2e2; color: #dc2626; margin-left:4px; }
    .btn-tbl-action.del:hover { background: #dc2626; color: #fff; }

    /* Flash notification */
    .flash-alert { padding:11px 18px; border-radius:10px; font-size:13px; font-weight:600;
                   margin-bottom:0; display:flex; align-items:center; gap:8px; }
    .flash-alert.success { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
    .flash-alert.error   { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }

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

    /* Badges */
    .badge-pill { display:inline-block; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; }
    .badge-male     { background:#e0f2fe; color:#0369a1; }
    .badge-female   { background:#fce7f3; color:#be185d; }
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
              <i class="fas fa-id-card mr-2" style="color:var(--brand);"></i>የተጠቃሚው መረጃ (User Information)
            </h4>
            <small class="text-muted">LD Management &bull; Comprehensive Beneficiary Registry</small>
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
          <div class="flash-alert <?= !empty($_GET['del_ok']) ? 'success' : 'error' ?> mb-3">
            <i class="fas <?= !empty($_GET['del_ok']) ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
            <?= htmlspecialchars($_GET['dmsg'] ?? (!empty($_GET['del_ok']) ? 'Record deleted.' : 'Delete failed.')) ?>
          </div>
        <?php endif; ?>

        <div class="page-card">

          <!-- Card Header with Gradient and Live Stats -->
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-users-cog mr-2"></i>Beneficiary Records</h2>
              <p>Total <?= number_format($total_rows) ?> users matching current criteria</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-users mr-1"></i><?= number_format((int)$stats['total']) ?> Total</span>
              <span class="stat-chip"><i class="fas fa-male mr-1"></i><?= number_format((int)$stats['males']) ?> Male</span>
              <span class="stat-chip"><i class="fas fa-female mr-1"></i><?= number_format((int)$stats['females']) ?> Female</span>
            </div>
          </div>

          <!-- Toolbar: Search + Multi-Filters -->
          <form method="GET" action="L_viewuserinformation.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search name, code, phone, block…" value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Woreda Tag Indicator -->
              <?php if (!empty($u_woredaname)): ?>
                <span class="stat-chip" style="background:#008785; color:#fff; border-radius:8px; padding:6px 12px; font-size:13px;" title="Data scoped to this Woreda">
                  <i class="fas fa-map-marker-alt mr-1"></i>Woreda <?= htmlspecialchars($u_woredaname) ?>
                </span>
              <?php endif; ?>

              <!-- Gender Filter -->
              <select name="gender" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Genders</option>
                <option value="male" <?= strtolower($filter_gender) === 'male' ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= strtolower($filter_gender) === 'female' ? 'selected' : '' ?>>Female</option>
              </select>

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

              <!-- Block Filter -->
              <?php if (!empty($blocks_list)): ?>
                <select name="block" onchange="document.getElementById('filterForm').submit()">
                  <option value="All">All Blocks</option>
                  <?php foreach ($blocks_list as $blk): ?>
                    <option value="<?= htmlspecialchars($blk) ?>" <?= $filter_block === $blk ? 'selected' : '' ?>>
                      Block <?= htmlspecialchars($blk) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>

              <!-- Registered Year Filter -->
              <?php if (!empty($reg_years)): ?>
                <select name="reg_year" onchange="document.getElementById('filterForm').submit()">
                  <option value="All">All Reg Years</option>
                  <?php foreach ($reg_years as $yr): ?>
                    <option value="<?= htmlspecialchars($yr) ?>" <?= $filter_year === $yr ? 'selected' : '' ?>>
                      <?= htmlspecialchars($yr) ?>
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

              <?php if (!empty($search) || ($filter_gender !== '' && $filter_gender !== 'All') || ($filter_work !== '' && $filter_work !== 'All') || ($filter_year !== '' && $filter_year !== 'All') || ($filter_block !== '' && $filter_block !== 'All')): ?>
                <a href="L_viewuserinformation.php" class="btn-outline-brand">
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
                  <th>Reg Code</th>
                  <th>Full Name</th>
                  <th>Block</th>
                  <th>Gender</th>
                  <th>Age</th>
                  <th>Phone</th>
                  <th>Work Type</th>
                  <th>Reg Year</th>
                  <?php if ($can_edit || $can_delete): ?>
                    <th style="text-align:center;">Action</th>
                  <?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($records)): ?>
                  <tr>
                    <td colspan="<?= ($can_edit || $can_delete) ? 12 : 11 ?>">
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
                      $age = '-';
                      if (!empty($row['birth_date']) && strtotime($row['birth_date'])) {
                          $age = date('Y') - date('Y', strtotime($row['birth_date']));
                      }
                      $gender_val = strtolower($row['gender'] ?? '');
                      $gender_badge = ($gender_val === 'female') ? 'badge-female' : 'badge-male';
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
                          <?= htmlspecialchars($row['reg_code_no'] ?: '-') ?>
                        </code>
                      </td>
                      <td>
                        <div style="font-weight:600; font-size:13.5px; color:#0f172a;">
                          <?= htmlspecialchars($row['fullname']) ?>
                        </div>
                      </td>
                      <td style="color:#64748b; font-size:12.5px;">
                        <?= htmlspecialchars($row['blocks'] ?: '-') ?>
                      </td>
                      <td>
                        <span class="badge-pill <?= $gender_badge ?>">
                          <?= htmlspecialchars(ucfirst($row['gender'] ?? '-')) ?>
                        </span>
                      </td>
                      <td style="font-weight:600;"><?= $age ?></td>
                      <td style="font-size:12.5px; color:#475569;">
                        <?= htmlspecialchars($row['phone'] ?: '-') ?>
                      </td>
                      <td>
                        <span style="font-weight:500; color:#334155;">
                          <?= htmlspecialchars($row['work_type'] ?: '-') ?>
                        </span>
                      </td>
                      <td>
                        <?php if (!empty($row['reg_year'])): ?>
                          <span class="badge" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; font-size:12px; font-weight:600; padding:4px 8px; border-radius:6px;">
                            <i class="far fa-calendar-alt mr-1"></i><?= htmlspecialchars($row['reg_year']) ?>
                          </span>
                        <?php else: ?>
                          <span class="text-muted" style="font-size:12px;">-</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align:center; white-space:nowrap;">
                        <?php if ($can_edit): ?>
                          <button type="button" class="btn-tbl-action edit" title="Edit Farmer Record"
  data-id="<?= $row['id'] ?>"
  data-code="<?= htmlspecialchars($row['reg_code_no'] ?? '', ENT_QUOTES) ?>"
  data-fullname="<?= htmlspecialchars($row['fullname'] ?? '', ENT_QUOTES) ?>"
  data-gender="<?= htmlspecialchars($row['gender'] ?? '', ENT_QUOTES) ?>"
  data-birthdate="<?= htmlspecialchars($row['birth_date'] ?? '', ENT_QUOTES) ?>"
  data-blocks="<?= htmlspecialchars($row['blocks'] ?? '', ENT_QUOTES) ?>"
  data-worktype="<?= htmlspecialchars($row['work_type'] ?? '', ENT_QUOTES) ?>"
  data-phone="<?= htmlspecialchars($row['phone'] ?? '', ENT_QUOTES) ?>"
  data-regyear="<?= htmlspecialchars($row['reg_year'] ?? '', ENT_QUOTES) ?>"
  onclick="openEditUserModal(this)">
                            <i class="fas fa-edit"></i>
                          </button>
                        <?php endif; ?>
                        <?php if ($can_delete): ?>
                          <a href="L_viewuserinformation.php?<?= http_build_query(array_merge(array_diff_key($_GET, ['del'=>1,'del_ok'=>1,'del_err'=>1,'dmsg'=>1]), [])) ?>&del=<?= $row['id'] ?>"
                             class="btn-tbl-action del" title="Delete Record"
                             onclick="return confirm('Are you sure you want to delete this record for: <?= addslashes(htmlspecialchars($row['fullname'])) ?>?')">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        <?php endif; ?>
                        <?php if (!$can_edit && !$can_delete): ?>
                          <span style="color:#cbd5e1; font-size:11px;">—</span>
                        <?php endif; ?>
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

  <!-- ========================================================================= -->
<!-- Professional Edit Modal for User Information                              -->
<!-- ========================================================================= -->
<div class="modal fade modal-modern" id="editUserModal" tabindex="-1" role="dialog" aria-labelledby="editUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      
      <!-- Modal Header -->
      <div class="modal-header">
        <div class="d-flex align-items-center">
          <div class="modal-header-icon-box">
            <i class="fas fa-user-edit"></i>
          </div>
          <div>
            <h5 class="modal-title font-weight-bold mb-1" id="editUserModalLabel" style="font-size:16px; letter-spacing:-0.2px;">
              የተጠቃሚ መረጃ ማስተካከል &bull; Edit Farmer / Beneficiary Record
            </h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge-header-info">
                <i class="fas fa-barcode"></i> <span id="user_badge_code">Code: -</span>
              </span>
              <span class="badge-header-info">
                <i class="fas fa-user"></i> <span id="user_badge_name">Name: -</span>
              </span>
            </div>
          </div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <!-- Modal Form -->
      <form action="L_viewuserinformation.php" method="POST" id="editUserForm">
        <input type="hidden" name="record_id" id="user_record_id">

        <div class="modal-body px-4 py-3" style="max-height: calc(85vh - 140px); overflow-y: auto;">
          
          <!-- SECTION 1: Personal Data -->
          <div class="modal-section-card">
            <div class="modal-section-title">
              <i class="fas fa-id-card"></i> 1. የግል መረጃ (Personal Data)
            </div>
            
            <div class="row">
              <div class="col-md-6 form-group mb-3">
                <label class="form-label-modern"><i class="fas fa-user"></i> ሙሉ ስም (Full Name)</label>
                <input type="text" name="fullname" id="user_fullname" class="form-control-modern" required>
              </div>

              <div class="col-md-3 form-group mb-3">
                <label class="form-label-modern"><i class="fas fa-venus-mars"></i> ፆታ (Gender)</label>
                <select name="gender" id="user_gender" class="form-control-modern" required>
                  <option value="male">Male (ወንድ)</option>
                  <option value="female">Female (ሴት)</option>
                </select>
              </div>

              <div class="col-md-3 form-group mb-3">
                <label class="form-label-modern"><i class="far fa-calendar-alt"></i> የልደት ቀን (Birth Date)</label>
                <input type="date" name="birth_date" id="user_birthdate" class="form-control-modern">
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern"><i class="fas fa-phone"></i> ስልክ ቁጥር (Phone)</label>
                <input type="text" name="phone" id="user_phone" class="form-control-modern" placeholder="09...">
              </div>
              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern"><i class="fas fa-th-large"></i> ብሎክ (Block / Seferi)</label>
                <input type="text" name="blocks" id="user_blocks" class="form-control-modern" placeholder="Block / Seferi">
              </div>
            </div>
          </div>

          <!-- SECTION 2: Work & Registration -->
          <div class="modal-section-card mb-0">
            <div class="modal-section-title">
              <i class="fas fa-briefcase"></i> 2. የስራ ዘርፍና የምዝገባ ዓ/ም (Work & Registration Year)
            </div>

            <div class="row">
              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern"><i class="fas fa-tasks"></i> የስራ ዘርፍ (Work Type)</label>
                <select name="work_type" id="user_worktype" class="form-control-modern">
                  <option value="ከተማ ግብርና">ከተማ ግብርና</option>
                  <option value="ንግድ">ንግድ</option>
                  <option value="ማንፋክቸሪንግ">ማንፋክቸሪንግ</option>
                  <option value="ኮንስትራክሽን">ኮንስትራክሽን</option>
                  <option value="በአገልግሎት">በአገልግሎት</option>
                  <option value="ማእድን ማውጣት">ማእድን ማውጣት</option>
                </select>
              </div>

              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern"><i class="far fa-calendar-check"></i> የተመዘገበበት ዓ/ም (Reg Year)</label>
                <input type="date" name="reg_year" id="user_regyear" class="form-control-modern">
              </div>
            </div>
          </div>

        </div>

        <!-- Modal Footer -->
        <div class="modal-footer-modern">
          <button type="button" class="btn-cancel-modern" data-dismiss="modal">
            <i class="fas fa-times mr-1"></i> Cancel / ሰርዝ
          </button>
          <button type="submit" name="update_userinfo" class="btn-save-modern">
            <i class="fas fa-check-circle mr-1"></i> Save Changes / ለውጦችን መዝግብ
          </button>
        </div>
      </form>

    </div>
  </div>
</div>

<script>
function openEditUserModal(btn) {
  var recId    = btn.getAttribute('data-id') || '';
  var code     = btn.getAttribute('data-code') || ('#' + recId);
  var fullname = btn.getAttribute('data-fullname') || 'N/A';

  document.getElementById('user_record_id').value = recId;
  document.getElementById('user_badge_code').textContent = 'Code: ' + code;
  document.getElementById('user_badge_name').textContent = fullname;

  document.getElementById('user_fullname').value = fullname;
  document.getElementById('user_birthdate').value = btn.getAttribute('data-birthdate') || '';
  document.getElementById('user_blocks').value = btn.getAttribute('data-blocks') || '';
  document.getElementById('user_phone').value = btn.getAttribute('data-phone') || '';
  document.getElementById('user_regyear').value = btn.getAttribute('data-regyear') || '';

  var gSel = document.getElementById('user_gender');
  var gVal = (btn.getAttribute('data-gender') || 'male').toLowerCase();
  for (var i=0; i<gSel.options.length; i++) {
    if (gSel.options[i].value === gVal) { gSel.selectedIndex = i; break; }
  }

  var wSel = document.getElementById('user_worktype');
  var wVal = btn.getAttribute('data-worktype') || 'ከተማ ግብርና';
  for (var i=0; i<wSel.options.length; i++) {
    if (wSel.options[i].value === wVal) { wSel.selectedIndex = i; break; }
  }

  $('#editUserModal').modal('show');
}
</script>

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
