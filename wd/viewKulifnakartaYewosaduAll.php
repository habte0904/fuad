<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}

// ─── DFR Permission Resolution ───────────────────────────────────────────────
$can_edit   = false;
$can_delete = false;
$woredas    = 0;
$u_status   = '';

if (!empty($uid)) {
    $u_res = mysqli_query($con, "SELECT userStatus, woreda_id, workplace FROM users WHERE id = '$uid' LIMIT 1");
    if ($u_res && mysqli_num_rows($u_res) > 0) {
        $u_row    = mysqli_fetch_assoc($u_res);
        $u_status = $u_row['userStatus'] ?? '';
        $woredas  = (int)($u_row['woreda_id'] ?? 0);
    }
    if ($u_status === 'admin') {
        $can_edit   = true;
        $can_delete = true;
    } else {
        $p_res = mysqli_query($con, "SELECT can_edit, can_delete FROM permissions1 WHERE users_id = '$uid' LIMIT 1");
        if ($p_res && mysqli_num_rows($p_res) > 0) {
            $p_row      = mysqli_fetch_assoc($p_res);
            $can_edit   = ($p_row['can_edit']   === 'on');
            $can_delete = ($p_row['can_delete']  === 'on');
        }
    }
}

// ─── Delete Guard & Action ──────────────────────────────────────────────────
if (!empty($_GET["dfr_del"])) {
    if (!$can_delete) {
        $_SESSION["dfr_flash"] = '<div class="flash-dfr err"><i class="fas fa-ban"></i> Permission denied: You cannot delete records.</div>';
        header('Location: viewKulifnakartaYewosaduAll.php');
        exit;
    }
    $del_id = intval($_GET["dfr_del"]);
    $w_cond = ($woredas > 0) ? "(users_id='$uid' OR woreda_id='$woredas')" : "users_id='$uid'";
    @mysqli_query($con, "DELETE FROM kulifina_karita_yewesedu WHERE id='$del_id' AND $w_cond");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Record deleted successfully.</div>';
    header("Location: viewKulifnakartaYewosaduAll.php");
    exit;
}

// ─── Update Guard & Action ──────────────────────────────────────────────────
if (isset($_POST["dfr_update"]) && $_POST["dfr_update"] === "kulifna") {
    if (!$can_edit) {
        $_SESSION['dfr_flash'] = '<div class="flash-dfr err"><i class="fas fa-exclamation-triangle"></i> You do not have permission to edit records.</div>';
        header('Location: viewKulifnakartaYewosaduAll.php');
        exit;
    }
    $eid = intval($_POST["dfr_id"]);
    $rs  = mysqli_real_escape_string($con, trim($_POST["registered_status"] ?? ""));
    $fid = mysqli_real_escape_string($con, trim($_POST["family_member_id"] ?? ""));
    $w_cond = ($woredas > 0) ? "(users_id='$uid' OR woreda_id='$woredas')" : "users_id='$uid'";
    @mysqli_query($con, "UPDATE kulifina_karita_yewesedu SET registered_status='$rs', family_member_id='$fid' WHERE id='$eid' AND $w_cond");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Record updated successfully.</div>';
    header("Location: viewKulifnakartaYewosaduAll.php");
    exit;
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = in_array((int)($_GET['per_page'] ?? 25), [10, 25, 50, 100]) ? (int)($_GET['per_page'] ?? 25) : 25;
$page     = max(1, (int)($_GET['page'] ?? 1));
$search   = trim($_GET['search'] ?? '');
$status   = trim($_GET['status'] ?? '');

$where_parts = [];
if ($woredas > 0) {
    $where_parts[] = "(t.woreda_id = '$woredas' OR t.users_id = '$uid')";
} else {
    $where_parts[] = "t.users_id = '$uid'";
}

if (!empty($status) && $status !== 'All') {
    $st_esc = mysqli_real_escape_string($con, $status);
    $where_parts[] = "t.registered_status = '$st_esc'";
}

if (!empty($search)) {
    $se = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(t.family_member_id LIKE '%$se%' OR cl.SEQUENCE_NUMBER LIKE '%$se%' OR cl.HOUSE_NUMBER LIKE '%$se%' OR cl.BUILDING_NAME LIKE '%$se%' OR cl.SITE_NAME LIKE '%$se%' OR s.subcityname LIKE '%$se%' OR w.woredaname LIKE '%$se%')";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// Helper: fetch member details per row (mirrors ho/ reference)
function getKKMemberDetails($con, $row) {
    $fid    = $row['family_member_id'];
    $status = $row['registered_status'];
    $fullname = ''; $gender = ''; $reg_code_no = ''; $relationship = '';
    if ($status === 'አርሶ አደር') {
        $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT fullname, gender, reg_code_no FROM farmersdb WHERE reg_code_no = '$fid'"));
        if ($w) { $fullname = $w['fullname']; $gender = $w['gender']; $reg_code_no = $w['reg_code_no']; $relationship = 'Household'; }
    } elseif ($status === 'የአርሶ አደር ቤተሰብ') {
        $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT fullname, gender, reg_code_no, relationship FROM farmerfamilydb WHERE reg_code_no = '$fid'"));
        if ($w) { $fullname = $w['fullname']; $gender = $w['gender']; $reg_code_no = $w['reg_code_no']; $relationship = $w['relationship']; }
    }
    return [
        'fullname'     => $fullname     ?: $fid,
        'gender'       => $gender       ?: '-',
        'reg_code_no'  => $reg_code_no  ?: $fid,
        'relationship' => $relationship ?: '-',
    ];
}

// Base FROM and JOINs (farmer details fetched per-row via helper)
// note: kulifina_karita_yewesedu uses SUBCITY (not SUBCITY_ID) for subcity join
$joins_sql = "
    FROM kulifina_karita_yewesedu t
    LEFT JOIN subcity s ON TRIM(t.SUBCITY) = s.id
    LEFT JOIN woreda w ON t.woreda_id = w.id
    LEFT JOIN condominium_lot cl ON cl.FARMER_ID = t.family_member_id
";

// ─── CSV Export ─────────────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, s.subcityname, w.woredaname,
               cl.SEQUENCE_NUMBER, cl.SPECIAL_TREATMENT, cl.HOUSE_TYPE, cl.HOUSE_NUMBER, cl.FLOOR_NUMBER, cl.BUILDING_NAME, cl.SITE_NAME
        $joins_sql
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=kulifna_karta_woreda_'.date('Y-m-d_His').'.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Woreda', 'Sequence Number', 'Farmer Code', 'Family Full Name', 'Gender', 'Relationship Type', 'Special Treatment', 'House Type', 'House Number', 'Floor Number', 'Building Name', 'Site Name', 'Registered Status']);

    $n = 0;
    while ($r = mysqli_fetch_assoc($export_query)) {
        $n++;
        $m = getKKMemberDetails($con, $r);
        fputcsv($out, [
            $n,
            $r['subcityname'] ?? 'N/A',
            $r['woredaname'] ?? 'N/A',
            $r['SEQUENCE_NUMBER'] ?? '',
            $m['reg_code_no'],
            $m['fullname'],
            $m['gender'],
            $m['relationship'],
            $r['SPECIAL_TREATMENT'] ?? '',
            $r['HOUSE_TYPE'] ?? '',
            $r['HOUSE_NUMBER'] ?? '',
            $r['FLOOR_NUMBER'] ?? '',
            $r['BUILDING_NAME'] ?? '',
            $r['SITE_NAME'] ?? '',
            $r['registered_status'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "SELECT COUNT(*) $joins_sql $where_sql");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

$records = [];
$q = mysqli_query($con, "
    SELECT t.*, s.subcityname, w.woredaname,
           cl.SEQUENCE_NUMBER, cl.SPECIAL_TREATMENT, cl.HOUSE_TYPE, cl.HOUSE_NUMBER, cl.FLOOR_NUMBER, cl.BUILDING_NAME, cl.SITE_NAME
    $joins_sql
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $records[] = $r;
    }
}

$page_title    = 'ቁልፍና ካርታ የወሰዱ Data (Key & Map Handover)';
$page_subtitle = 'Woreda Level &bull; Key & Map Handover Registry';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($page_title) ?> | FUADIMS</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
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
    .page-card { background: #fff; border-radius: 14px; border: 1px solid var(--border); box-shadow: 0 2px 8px rgba(15,23,42,.05); margin-bottom: 20px; overflow: hidden; }
    .card-header-custom { background: linear-gradient(135deg, #008785 0%, #005a58 100%); padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
    .card-header-custom h2 { color: #fff; margin: 0; font-size: 18px; font-weight: 700; }
    .card-header-custom p { color: #c7eeec; margin: 0; font-size: 13px; }
    .stat-chip { background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.2); border-radius: 9999px; padding: 4px 14px; color: #fff; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    
    .toolbar { padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 10px; flex-wrap: wrap; background: #fafcfd; }
    .toolbar input[type=text], .toolbar select { border: 1px solid var(--border); border-radius: 8px; padding: 7px 12px; font-size: 13px; background: #fff; color: var(--text); outline: none; transition: border-color .2s; }
    .toolbar input[type=text]:focus, .toolbar select:focus { border-color: var(--brand); }
    .search-wrap { position: relative; flex: 1; min-width: 200px; max-width: 320px; }
    .search-wrap i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--muted); }
    .search-wrap input { padding-left: 32px; width: 100%; }

    .btn-brand { background: var(--brand); color: #fff; border: none; border-radius: 8px; padding: 7px 18px; font-size: 13px; font-weight: 600; cursor: pointer; transition: background .2s; display: inline-flex; align-items: center; gap: 6px; text-decoration: none !important; }
    .btn-brand:hover { background: var(--brand-dark); color: #fff; }
    .btn-outline-brand { background: #fff; color: var(--brand); border: 1.5px solid var(--brand); border-radius: 8px; padding: 6px 16px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .2s; text-decoration: none !important; display: inline-flex; align-items: center; gap: 6px; }
    .btn-outline-brand:hover { background: var(--brand-light); }
    .btn-export { background: #fff; color: #0f766e; border: 1.5px solid #0f766e; border-radius: 8px; padding: 6px 14px; font-size: 13px; font-weight: 600; text-decoration: none !important; display: inline-flex; align-items: center; gap: 6px; transition: all .2s; }
    .btn-export:hover { background: #0f766e; color: #fff; }

    .table-wrap { overflow-x: auto; }
    table.modern { width: 100%; border-collapse: collapse; }
    table.modern thead th { background: #f8fafc; color: var(--muted); font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; padding: 11px 12px; border-bottom: 2px solid var(--border); white-space: nowrap; }
    table.modern tbody td { padding: 10px 12px; font-size: 13px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: var(--text); white-space: nowrap; }
    table.modern tbody tr:hover { background: #f8fafc; }
    table.modern tbody tr:last-child td { border-bottom: none; }

    .badge-pill { display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 11px; font-weight: 700; }
    .badge-cyan { background: #e0f2fe; color: #0369a1; }
    .badge-status { background: #fef9c3; color: #854d0e; }
    .badge-info { background: #ecfdf5; color: #065f46; }

    .pagination-wrap { padding: 14px 20px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
    .pagination-info { font-size: 13px; color: var(--muted); }
    .pagination-nav { display: flex; gap: 4px; align-items: center; flex-wrap: wrap; }
    .pag-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 10px; border-radius: 8px; border: 1px solid var(--border); background: #fff; font-size: 13px; font-weight: 600; color: var(--text); text-decoration: none !important; transition: all .2s; }
    .pag-btn:hover { border-color: var(--brand); color: var(--brand); }
    .pag-btn.active { background: var(--brand); color: #fff; border-color: var(--brand); }
    .pag-btn.disabled { opacity: .4; pointer-events: none; }

    .btn-tbl-action { width: 30px; height: 30px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none !important; transition: all .2s; font-size: 12px; border: none; margin: 0 2px; }
    .btn-tbl-action.edit { background: #e0f2fe; color: #0284c7; } .btn-tbl-action.edit:hover { background: #0284c7; color: #fff; }
    .btn-tbl-action.del { background: #fee2e2; color: #dc2626; } .btn-tbl-action.del:hover { background: #dc2626; color: #fff; }
    .btn-tbl-action.info { background: #d1fae5; color: #065f46; } .btn-tbl-action.info:hover { background: #065f46; color: #fff; }

    .flash-dfr { padding: 10px 18px; border-radius: 10px; margin: 10px 20px; font-size: 13.5px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
    .flash-dfr.ok { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    .flash-dfr.err { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

    /* Modal */
    .dfr-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15,23,42,.55); z-index: 9998; backdrop-filter: blur(3px); align-items: center; justify-content: center; }
    .dfr-overlay.show { display: flex; }
    .dfr-modal { background: #fff; border-radius: 16px; width: 94%; max-width: 600px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 60px rgba(15,23,42,.25); }
    .dfr-mhead { background: linear-gradient(135deg, #0f766e, #008785, #0d9488); padding: 20px 24px; border-radius: 16px 16px 0 0; display: flex; align-items: center; gap: 14px; }
    .dfr-mhead .dfr-icon { width: 44px; height: 44px; background: rgba(255,255,255,.18); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #fff; }
    .dfr-mhead .dfr-title h5 { color: #fff; margin: 0; font-size: 16px; font-weight: 700; }
    .dfr-mhead .dfr-title p { color: rgba(255,255,255,.8); margin: 0; font-size: 12.5px; }
    .dfr-mclose { margin-left: auto; background: rgba(255,255,255,.18); border: none; border-radius: 8px; width: 34px; height: 34px; color: #fff; font-size: 16px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
    .dfr-mclose:hover { background: rgba(255,255,255,.35); }
    .dfr-mbody { padding: 22px 24px; }
    .dfr-section { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 18px; }
    .dfr-fg { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
    .dfr-fg:last-child { margin-bottom: 0; }
    .dfr-fg label { font-size: 12px; font-weight: 700; color: #374151; }
    .dfr-fg input, .dfr-fg select { border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 8px 12px; font-size: 13px; color: #0f172a; background: #fff; outline: none; width: 100%; box-sizing: border-box; }
    .dfr-fg input:focus, .dfr-fg select:focus { border-color: #0d9488; }
    .dfr-mfoot { padding: 16px 24px; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px; }
    .btn-dfr-save { background: linear-gradient(135deg, #0f766e, #0d9488); color: #fff; border: none; border-radius: 10px; padding: 9px 24px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
    .btn-dfr-cancel { background: #f1f5f9; color: #64748b; border: none; border-radius: 10px; padding: 9px 18px; font-size: 13px; font-weight: 600; cursor: pointer; }
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <div class="content-header pb-0">
      <?php if (!empty($_SESSION["dfr_flash"])) { echo $_SESSION["dfr_flash"]; unset($_SESSION["dfr_flash"]); } ?>
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-key mr-2" style="color:var(--brand);"></i><?= htmlspecialchars($page_title) ?>
            </h4>
            <small class="text-muted"><?= $page_subtitle ?></small>
          </div>
          <div class="d-flex align-items-center gap-2">
            <a href="amhviewKulifnakartaYewosaduAll.php" class="btn-outline-brand mr-2">
              <i class="fas fa-language"></i> አማርኛ (Amharic)
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn-export">
              <i class="fas fa-file-csv"></i> Export CSV
            </a>
          </div>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
        <div class="page-card">
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-key mr-2"></i><?= htmlspecialchars($page_title) ?></h2>
              <p>Total <?= number_format($total_rows) ?> records found matching current criteria</p>
            </div>
            <span class="stat-chip"><i class="fas fa-list mr-1"></i><?= number_format($total_rows) ?> Total</span>
          </div>

          <form method="GET" action="viewKulifnakartaYewosaduAll.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search code, name, seq, site..." value="<?= htmlspecialchars($search) ?>">
              </div>

              <select name="status" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Statuses</option>
                <option value="አርሶ አደር" <?= $status === 'አርሶ አደር' ? 'selected' : '' ?>>አርሶ አደር</option>
                <option value="የአርሶ አደር ቤተሰብ" <?= $status === 'የአርሶ አደር ቤተሰብ' ? 'selected' : '' ?>>የአርሶ አደር ቤተሰብ</option>
              </select>

              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach ([10, 25, 50, 100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page == $pp ? 'selected' : '' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>

              <button type="submit" class="btn-brand"><i class="fas fa-search"></i> Search</button>
              <?php if (!empty($search) || (!empty($status) && $status !== 'All')): ?>
                <a href="viewKulifnakartaYewosaduAll.php" class="btn-outline-brand"><i class="fas fa-times"></i> Clear</a>
              <?php endif; ?>
              <input type="hidden" name="page" value="1">
            </div>
          </form>

          <div class="table-wrap">
            <table class="modern">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Seq No</th>
                  <th>Farmer Code</th>
                  <th>Beneficiary Name</th>
                  <th>Gender</th>
                  <th>Relationship</th>
                  <th>Special Treatment</th>
                  <th>House Type</th>
                  <th>House No</th>
                  <th>Floor No</th>
                  <th>Building</th>
                  <th>Site Name</th>
                  <th style="text-align:center;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($records)): ?>
                  <tr>
                    <td colspan="15" style="text-align:center; padding:48px 20px; color:var(--muted);">
                      <i class="fas fa-inbox fa-3x mb-2 d-block" style="color:#cbd5e1;"></i>
                      <p>No key & map handover records found<?= !empty($search) ? ' for &ldquo;' . htmlspecialchars($search) . '&rdquo;' : '' ?></p>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php $rn = $offset; foreach ($records as $row): $rn++;
                      $m = getKKMemberDetails($con, $row);
                      $gb = strtolower($m['gender']) === 'female' ? 'badge-female' : 'badge-male';
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                      <td><?= htmlspecialchars($row['subcityname'] ?? 'N/A') ?></td>
                      <td><?= htmlspecialchars($row['woredaname'] ?? 'N/A') ?></td>
                      <td><span class="badge-pill badge-cyan"><?= htmlspecialchars($row['SEQUENCE_NUMBER'] ?? '-') ?></span></td>
                      <td><code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:11.5px;"><?= htmlspecialchars($m['reg_code_no']) ?></code></td>
                      <td><strong><?= htmlspecialchars($m['fullname']) ?></strong></td>
                      <td><span class="badge-pill <?= $gb ?>"><?= htmlspecialchars(ucfirst($m['gender'])) ?></span></td>
                      <td><span class="badge-pill badge-status"><?= htmlspecialchars($m['relationship']) ?></span></td>
                      <td><?= htmlspecialchars($row['SPECIAL_TREATMENT'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['HOUSE_TYPE'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['HOUSE_NUMBER'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['FLOOR_NUMBER'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['BUILDING_NAME'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['SITE_NAME'] ?? '-') ?></td>
                      <td style="text-align:center;white-space:nowrap;">
                        <a href="regKulifnaKartaYewosaduFile.php?cid=<?= $row['id'] ?>" class="btn-tbl-action info" title="View / Upload File">
                          <i class="fas fa-file-alt"></i>
                        </a>
                        <?php if ($can_edit): ?>
                          <button type="button" class="btn-tbl-action edit" title="Edit" onclick="dfrOpen(this)"
                                  data-id="<?= $row['id'] ?>"
                                  data-registered_status="<?= htmlspecialchars($row['registered_status'] ?? '', ENT_QUOTES) ?>"
                                  data-family_member_id="<?= htmlspecialchars($row['family_member_id'] ?? '', ENT_QUOTES) ?>">
                            <i class="fas fa-edit"></i>
                          </button>
                        <?php endif; ?>
                        <?php if ($can_delete): ?>
                          <a href="viewKulifnakartaYewosaduAll.php?dfr_del=<?= $row['id'] ?>" class="btn-tbl-action del" title="Delete" onclick="return confirm('Are you sure you want to delete this record?')">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="pagination-wrap">
            <div class="pagination-info">
              Showing <strong><?= $total_rows > 0 ? ($offset + 1) : 0 ?>&#8211;<?= min($offset + $per_page, $total_rows) ?></strong> of <strong><?= number_format($total_rows) ?></strong> records
            </div>
            <div class="pagination-nav">
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="pag-btn <?= $page <= 1 ? 'disabled' : '' ?>"><i class="fas fa-angle-double-left"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page - 1)])) ?>" class="pag-btn <?= $page <= 1 ? 'disabled' : '' ?>"><i class="fas fa-angle-left"></i></a>
              <?php for ($p = max(1, $page - 2); $p <= min($total_pages, $page + 2); $p++): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>" class="pag-btn <?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
              <?php endfor; ?>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => min($total_pages, $page + 1)])) ?>" class="pag-btn <?= $page >= $total_pages ? 'disabled' : '' ?>"><i class="fas fa-angle-right"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="pag-btn <?= $page >= $total_pages ? 'disabled' : '' ?>"><i class="fas fa-angle-double-right"></i></a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php include("includes/footer.php"); ?>
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<!-- DFR Kulifna Modal -->
<div class="dfr-overlay" id="dfrOverlay">
  <div class="dfr-modal">
    <div class="dfr-mhead">
      <div class="dfr-icon"><i class="fas fa-key"></i></div>
      <div class="dfr-title">
        <h5>Edit Key & Map Handover</h5>
        <p>Update beneficiary and status</p>
      </div>
      <button class="dfr-mclose" onclick="dfrClose()"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" action="viewKulifnakartaYewosaduAll.php">
      <input type="hidden" name="dfr_update" value="kulifna">
      <input type="hidden" name="dfr_id" id="dfr_id">
      <div class="dfr-mbody">
        <div class="dfr-section">
          <div class="dfr-fg">
            <label>Registered Status</label>
            <select name="registered_status" id="d_rs" class="form-control" required>
              <option value="አርሶ አደር">አርሶ አደር</option>
              <option value="የአርሶ አደር ቤተሰብ">የአርሶ አደር ቤተሰብ</option>
            </select>
          </div>
          <div class="dfr-fg">
            <label>Family Member / Beneficiary Code</label>
            <input type="text" name="family_member_id" id="d_fid" class="form-control" required>
          </div>
        </div>
      </div>
      <div class="dfr-mfoot">
        <button type="button" class="btn-dfr-cancel" onclick="dfrClose()">Cancel</button>
        <button type="submit" class="btn-dfr-save"><i class="fas fa-save"></i> Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script>
var searchTimer;
document.getElementById('searchInput').addEventListener('input', function(){
  clearTimeout(searchTimer);
  searchTimer = setTimeout(function(){
    document.querySelector('input[name="page"]').value = 1;
    document.getElementById('filterForm').submit();
  }, 400);
});

function dfrOpen(b) {
  var d = b.dataset;
  document.getElementById("dfr_id").value = d.id;
  document.getElementById("d_rs").value = d.registered_status || "አርሶ አደር";
  document.getElementById("d_fid").value = d.family_member_id || "";
  document.getElementById("dfrOverlay").classList.add("show");
}

function dfrClose() {
  document.getElementById("dfrOverlay").classList.remove("show");
}

document.getElementById("dfrOverlay").addEventListener("click", function(e){
  if (e.target === this) dfrClose();
});
</script>
</body>
</html>
