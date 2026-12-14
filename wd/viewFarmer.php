<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
/* DFR_PERMISSION_RESOLVED */
// ─── DFR Permission Resolution ───────────────────────────────────────────────
$can_edit   = false;
$can_delete = false;
if (!empty($uid)) {
    $u_res   = mysqli_query($con, "
        SELECT u.userStatus, u.woreda_id, u.workplace, w.woredaname, s.subcityname 
        FROM users u 
        LEFT JOIN woreda w ON w.id = u.woreda_id 
        LEFT JOIN subcity s ON s.id = u.workplace 
        WHERE u.id = '$uid' LIMIT 1
    ");
    $u_row   = $u_res ? mysqli_fetch_assoc($u_res) : [];
    $u_status = $u_row['userStatus'] ?? '';
    
    $user_subcity_id   = 0;
    $user_subcity_name = $u_row['subcityname'] ?? '';
    $user_woreda_id    = (int)($u_row['woreda_id'] ?? 0);
    $user_woredaname   = $u_row['woredaname'] ?? '';

    $wp = trim($u_row['workplace'] ?? '');
    if (!empty($wp)) {
        if (is_numeric($wp)) {
            $user_subcity_id = (int)$wp;
            if (empty($user_subcity_name)) {
                $sc_res = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id = '$user_subcity_id' LIMIT 1");
                if ($sc_res && $sc_row = mysqli_fetch_assoc($sc_res)) $user_subcity_name = $sc_row['subcityname'];
            }
        } else {
            $wp_esc = mysqli_real_escape_string($con, $wp);
            $sc_res = mysqli_query($con, "SELECT id, subcityname FROM subcity WHERE subcityname = '$wp_esc' LIMIT 1");
            if ($sc_res && $sc_row = mysqli_fetch_assoc($sc_res)) {
                $user_subcity_id = (int)$sc_row['id'];
                $user_subcity_name = $sc_row['subcityname'];
            } else {
                $user_subcity_name = $wp;
            }
        }
    }

    // Fallback: If user_subcity_id is still 0, look up from woreda table
    if ($user_subcity_id <= 0 && $user_woreda_id > 0) {
        $wd_sc_q = mysqli_query($con, "SELECT * FROM woreda WHERE id = '$user_woreda_id' LIMIT 1");
        if ($wd_sc_q && $wd_sc_row = mysqli_fetch_assoc($wd_sc_q)) {
            if (empty($user_woredaname)) $user_woredaname = $wd_sc_row['woredaname'] ?? '';
            $sc_id_val = (int)($wd_sc_row['sc_id'] ?? ($wd_sc_row['subcity_id'] ?? 0));
            if ($sc_id_val > 0) {
                $user_subcity_id = $sc_id_val;
                $sc_res = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id = '$user_subcity_id' LIMIT 1");
                if ($sc_res && $sc_row = mysqli_fetch_assoc($sc_res)) $user_subcity_name = $sc_row['subcityname'];
            }
        }
    }

    // Fallback: If user_subcity_id is still 0, check records created by user
    if ($user_subcity_id <= 0 && !empty($uid)) {
        $f_q = mysqli_query($con, "SELECT subcity_id, woreda_id FROM farmersdb WHERE users_id = '$uid' AND subcity_id > 0 LIMIT 1");
        if ($f_q && $f_row = mysqli_fetch_assoc($f_q)) {
            $user_subcity_id = (int)$f_row['subcity_id'];
            if ($user_woreda_id <= 0) $user_woreda_id = (int)$f_row['woreda_id'];
            $sc_res = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id = '$user_subcity_id' LIMIT 1");
            if ($sc_res && $sc_row = mysqli_fetch_assoc($sc_res)) $user_subcity_name = $sc_row['subcityname'];
        }
    }

    if ($user_woreda_id > 0 && empty($user_woredaname)) {
        $wd_q = mysqli_query($con, "SELECT woredaname FROM woreda WHERE id = '$user_woreda_id' LIMIT 1");
        if ($wd_q && $wd_r = mysqli_fetch_assoc($wd_q)) $user_woredaname = $wd_r['woredaname'];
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
// ─────────────────────────────────────────────────────────────────────────────


if (isset($_GET['cid']) && ($_GET['fl'] ?? '') === 'unlive') {
    $userid = (int)$_GET['cid'];
    mysqli_query($con, "UPDATE farmersdb SET farmerStatus='unlive' WHERE id='$userid' AND users_id='$uid'");
}

if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page           = max(1, (int)($_GET['page'] ?? 1));
$search         = trim($_GET['search'] ?? '');
$filter_subcity = trim($_GET['subcity'] ?? '');
$filter_woreda  = trim($_GET['woreda'] ?? '');
$filter_gender  = trim($_GET['gender'] ?? '');
$filter_status  = trim($_GET['farmerStatus'] ?? '');

// Build WHERE clause
$where_parts = ["f.users_id = '$uid'"];

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(f.fullname LIKE '%$search_escaped%' OR f.reg_code_no LIKE '%$search_escaped%' OR f.p_phone_no LIKE '%$search_escaped%' OR f.p_special_place LIKE '%$search_escaped%')";
}

if (!empty($filter_subcity) && $filter_subcity !== 'All') {
    $subcity_esc = mysqli_real_escape_string($con, $filter_subcity);
    $where_parts[] = "f.subcity_id = '$subcity_esc'";
}

if (!empty($filter_woreda) && $filter_woreda !== 'All') {
    $woreda_esc = mysqli_real_escape_string($con, $filter_woreda);
    $where_parts[] = "f.woreda_id = '$woreda_esc'";
}

if (!empty($filter_gender) && $filter_gender !== 'All') {
    $gender_esc = mysqli_real_escape_string($con, $filter_gender);
    $where_parts[] = "f.gender = '$gender_esc'";
}

if (!empty($filter_status) && $filter_status !== 'All') {
    $status_esc = mysqli_real_escape_string($con, $filter_status);
    $where_parts[] = "f.farmerStatus = '$status_esc'";
}

$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT f.id, f.reg_code_no, s.subcityname, w.woredaname, f.fullname, f.gender, f.p_phone_no, f.farmerStatus
        FROM farmersdb f
        LEFT JOIN subcity s ON s.id = f.subcity_id
        LEFT JOIN woreda w ON w.id = f.woreda_id
        $where_sql
        ORDER BY f.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=dfr_farmers_registry_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Code', 'Subcity', 'Woreda', 'Full Name', 'Gender', 'Phone', 'Status']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        fputcsv($out, [
            $n,
            $row['reg_code_no'],
            $row['subcityname'] ?? 'N/A',
            $row['woredaname'] ?? 'N/A',
            $row['fullname'],
            ucfirst($row['gender'] ?? ''),
            $row['p_phone_no'] ?? '',
            ucfirst($row['farmerStatus'] ?? '')
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "SELECT COUNT(*) FROM farmersdb f $where_sql");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Fetch Farmers with Subcity and Woreda ──────────────────────────────────
$farmers = [];
$q = mysqli_query($con, "
    SELECT f.*, s.subcityname, w.woredaname
    FROM farmersdb f
    LEFT JOIN subcity s ON s.id = f.subcity_id
    LEFT JOIN woreda w ON w.id = f.woreda_id
    $where_sql
    ORDER BY f.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $farmers[] = $row;
    }
}

// ─── Stats for Summary Chips ────────────────────────────────────────────────
$stats_q = mysqli_query($con, "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN farmerStatus='live' THEN 1 ELSE 0 END) as live_count,
        SUM(CASE WHEN farmerStatus='unlive' THEN 1 ELSE 0 END) as unlive_count,
        SUM(CASE WHEN gender='male' THEN 1 ELSE 0 END) as males,
        SUM(CASE WHEN gender='female' THEN 1 ELSE 0 END) as females
    FROM farmersdb f
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'live_count' => 0, 'unlive_count' => 0, 'males' => 0, 'females' => 0];

// Subcities list for filter: ONLY his subcity (don't show another subcity)
$subcities = [];
if ($user_subcity_id > 0) {
    $subcities_q = mysqli_query($con, "SELECT id, subcityname FROM subcity WHERE id = '$user_subcity_id'");
    if ($subcities_q && $r = mysqli_fetch_assoc($subcities_q)) {
        $subcities[] = $r;
    }
} elseif ($u_status === 'admin') {
    $subcities_q = mysqli_query($con, "SELECT id, subcityname FROM subcity ORDER BY subcityname");
    while ($r = mysqli_fetch_assoc($subcities_q)) {
        $subcities[] = $r;
    }
}

// Woredas list for filter: ONLY his woreda
$woredas_list = [];
if ($user_woreda_id > 0) {
    $woredas_q = mysqli_query($con, "SELECT id, woredaname FROM woreda WHERE id = '$user_woreda_id'");
    if ($woredas_q && $r = mysqli_fetch_assoc($woredas_q)) {
        $woredas_list[] = $r;
    }
} elseif ($user_subcity_id > 0) {
    $woredas_q = mysqli_query($con, "SELECT id, woredaname FROM woreda WHERE sc_id = '$user_subcity_id' ORDER BY woredaname");
    while ($r = mysqli_fetch_assoc($woredas_q)) {
        $woredas_list[] = $r;
    }
} elseif ($u_status === 'admin') {
    $woredas_q = mysqli_query($con, "SELECT id, woredaname FROM woreda ORDER BY woredaname");
    while ($r = mysqli_fetch_assoc($woredas_q)) {
        $woredas_list[] = $r;
    }
}

/* DFR_DEL_GUARDED */
session_write_close(); session_start();
if (!empty($_GET["dfr_del"]) && !$can_delete) {
    $_SESSION["dfr_flash"] = '<div class="flash-dfr err"><i class="fas fa-ban"></i> Permission denied: You cannot delete records.</div>';
    header('Location: viewFarmer.php'); exit;
}

/* DFR_FARMER_DONE */
session_write_close(); session_start();
if (isset($_GET["dfr_del"]) && !empty($_GET["dfr_del"])) {
    $del_id = intval($_GET["dfr_del"]);
    $fcode_r = mysqli_query($con, "SELECT reg_code_no FROM farmersdb WHERE id='$del_id' AND users_id='$uid' LIMIT 1");
    if ($fcode_r && $frow = mysqli_fetch_assoc($fcode_r)) {
        $fcode = mysqli_real_escape_string($con, $frow["reg_code_no"]);
        mysqli_query($con, "DELETE FROM farmerfamilydb WHERE farmers_id='$fcode'");
    }
    mysqli_query($con, "DELETE FROM farmerlandpossessiondb WHERE farmer_id='$del_id'");
    mysqli_query($con, "DELETE FROM farmer_unclaimed_possession WHERE farmer_id='$del_id'");
    mysqli_query($con, "DELETE FROM associationmember WHERE member_id IN (SELECT reg_code_no FROM farmersdb WHERE id='$del_id')");
    mysqli_query($con, "DELETE FROM farmersdb WHERE id='$del_id' AND users_id='$uid'");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Farmer and all related records deleted.</div>';
    header("Location: viewFarmer.php"); exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Farmer Data (DFR) | FUADIMS</title>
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

    /* Action icon buttons */
    .btn-tbl-action { display:inline-flex; align-items:center; justify-content:center;
                      width:30px; height:30px; border-radius:7px; border:none; cursor:pointer;
                      transition:all .2s; text-decoration:none !important; font-size:12px; }
    .btn-tbl-action.family     { background:#e0f2fe; color:#0284c7; }
    .btn-tbl-action.claim      { background:#dcfce7; color:#15803d; }
    .btn-tbl-action.unclaim    { background:#fef3c7; color:#b45309; }
    .btn-tbl-action.files      { background:#f3e8ff; color:#7e22ce; }
    .btn-tbl-action.print      { background:#f1f5f9; color:#334155; }
    .btn-tbl-action.view       { background:#e0e7ff; color:#4338ca; }
    .btn-tbl-action.transfer   { background:#ecfdf5; color:#059669; }
    .btn-tbl-action:hover { opacity:.85; transform:translateY(-1px); }

    /* Table */
    .table-wrap { overflow-x:auto; }
    table.modern { width:100%; border-collapse:collapse; }
    table.modern thead th {
      background:#f8fafc; color:var(--muted); font-size:11px; font-weight:700;
      text-transform:uppercase; letter-spacing:.5px;
      padding:10px 12px; border-bottom:2px solid var(--border); white-space:nowrap;
    }
    table.modern tbody td { padding:10px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; vertical-align:middle; color:var(--text); }
    table.modern tbody tr:hover { background:#f8fafc; }
    table.modern tbody tr:last-child td { border-bottom:none; }

    /* Badges */
    .badge-pill { display:inline-block; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; }
    .badge-male     { background:#e0f2fe; color:#0369a1; }
    .badge-female   { background:#fce7f3; color:#be185d; }
    .badge-subcity  { background:#ecfdf5; color:#065f46; font-weight:600; }
    .badge-woreda   { background:#f1f5f9; color:#475569; font-weight:600; }
    .badge-live     { background:#dcfce7; color:#15803d; font-weight:700; }
    .badge-unlive   { background:#fee2e2; color:#b91c1c; font-weight:700; }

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
  
    /* ─── DFR Edit Modal ─── */
    .dfr-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(15,23,42,.55);z-index:9998;backdrop-filter:blur(3px);align-items:center;justify-content:center;}
    .dfr-overlay.show{display:flex;}
    .dfr-modal{background:#fff;border-radius:16px;width:94%;max-width:720px;max-height:90vh;overflow-y:auto;box-shadow:0 25px 60px rgba(15,23,42,.25);animation:dfrSlide .25s ease;}
    @keyframes dfrSlide{from{transform:translateY(-30px);opacity:0;}to{transform:translateY(0);opacity:1;}}
    .dfr-mhead{background:linear-gradient(135deg,#0f766e,#008785,#0d9488);padding:20px 24px;border-radius:16px 16px 0 0;display:flex;align-items:center;gap:14px;}
    .dfr-mhead .dfr-icon{width:46px;height:46px;background:rgba(255,255,255,.18);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;}
    .dfr-mhead .dfr-title h5{color:#fff;margin:0;font-size:16px;font-weight:700;}
    .dfr-mhead .dfr-title p{color:rgba(255,255,255,.8);margin:0;font-size:12.5px;}
    .dfr-mclose{margin-left:auto;background:rgba(255,255,255,.18);border:none;border-radius:8px;width:36px;height:36px;color:#fff;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;}
    .dfr-mclose:hover{background:rgba(255,255,255,.35);}
    .dfr-mbody{padding:22px 24px;}
    .dfr-section{background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;margin-bottom:16px;}
    .dfr-section h6{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin:0 0 14px;}
    .dfr-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
    .dfr-row.c1{grid-template-columns:1fr;}
    .dfr-row.c3{grid-template-columns:1fr 1fr 1fr;}
    .dfr-fg{display:flex;flex-direction:column;gap:5px;}
    .dfr-fg label{font-size:12px;font-weight:700;color:#374151;}
    .dfr-fg input,.dfr-fg select,.dfr-fg textarea{border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:13px;color:#0f172a;background:#fff;transition:border-color .2s;outline:none;width:100%;box-sizing:border-box;}
    .dfr-fg input:focus,.dfr-fg select:focus{border-color:#0d9488;box-shadow:0 0 0 3px rgba(13,148,136,.1);}
    .dfr-mfoot{padding:16px 24px;border-top:1px solid #e2e8f0;display:flex;justify-content:flex-end;gap:10px;}
    .btn-dfr-save{background:linear-gradient(135deg,#0f766e,#0d9488);color:#fff;border:none;border-radius:10px;padding:10px 28px;font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:all .2s;}
    .btn-dfr-save:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(13,148,136,.35);}
    .btn-dfr-cancel{background:#f1f5f9;color:#64748b;border:none;border-radius:10px;padding:10px 20px;font-size:13px;font-weight:600;cursor:pointer;}
    .btn-dfr-cancel:hover{background:#e2e8f0;}
    .flash-dfr{padding:10px 18px;border-radius:10px;margin:10px 20px;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:10px;}
    .flash-dfr.ok{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;}
    .flash-dfr.err{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}
    @media(max-width:640px){.dfr-row,.dfr-row.c3{grid-template-columns:1fr;}}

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
              <i class="fas fa-tractor mr-2" style="color:var(--brand);"></i>Farmer Data (DFR Master Registry)
            </h4>
            <small class="text-muted">DFR Management &bull; Beneficiary Farmer Records & Entitlements</small>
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

          <!-- Card Header with Gradient and Live Stats -->
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-seedling mr-2"></i>Registered Farmers</h2>
              <p>Total <?= number_format($total_rows) ?> farmers matching current filter</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-users mr-1"></i><?= number_format((int)$stats['total']) ?> Total</span>
              <span class="stat-chip"><i class="fas fa-check-circle mr-1"></i><?= number_format((int)$stats['live_count']) ?> Live</span>
              <span class="stat-chip"><i class="fas fa-times-circle mr-1"></i><?= number_format((int)$stats['unlive_count']) ?> Unlive</span>
              <span class="stat-chip"><i class="fas fa-male mr-1"></i><?= number_format((int)$stats['males']) ?> Male</span>
              <span class="stat-chip"><i class="fas fa-female mr-1"></i><?= number_format((int)$stats['females']) ?> Female</span>
            </div>
          </div>

          <!-- Toolbar: Search + Multi-Filters -->
          <form method="GET" action="viewFarmer.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search name, code, phone, place…" value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Subcity Filter (Only his subcity) -->
              <?php if (!empty($subcities)): ?>
                <select name="subcity" onchange="document.getElementById('filterForm').submit()">
                  <?php if ($u_status === 'admin' && empty($user_subcity_id)): ?>
                    <option value="All">All Subcities</option>
                  <?php endif; ?>
                  <?php foreach ($subcities as $sb): ?>
                    <option value="<?= $sb['id'] ?>" <?= ($filter_subcity == $sb['id'] || (empty($filter_subcity) && count($subcities) === 1)) ? 'selected' : '' ?>>
                      <?= htmlspecialchars($sb['subcityname']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>

              <!-- Woreda Filter (Only his woreda) -->
              <?php if (!empty($woredas_list)): ?>
                <select name="woreda" onchange="document.getElementById('filterForm').submit()">
                  <?php if ($u_status === 'admin' && empty($user_woreda_id)): ?>
                    <option value="All">All Woredas</option>
                  <?php endif; ?>
                  <?php foreach ($woredas_list as $wd_item): ?>
                    <option value="<?= $wd_item['id'] ?>" <?= ($filter_woreda == $wd_item['id'] || (empty($filter_woreda) && count($woredas_list) === 1)) ? 'selected' : '' ?>>
                      Woreda <?= htmlspecialchars($wd_item['woredaname']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>

              <!-- Gender Filter -->
              <select name="gender" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Genders</option>
                <option value="male" <?= strtolower($filter_gender) === 'male' ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= strtolower($filter_gender) === 'female' ? 'selected' : '' ?>>Female</option>
              </select>

              <!-- Status Filter -->
              <select name="farmerStatus" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Statuses</option>
                <option value="live" <?= $filter_status === 'live' ? 'selected' : '' ?>>Live</option>
                <option value="unlive" <?= $filter_status === 'unlive' ? 'selected' : '' ?>>Unlive</option>
              </select>

              <!-- Per Page -->
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach ([10, 25, 50, 100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page == $pp ? 'selected' : '' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>

              <button type="submit" class="btn-brand">
                <i class="fas fa-search"></i> Search
              </button>

              <?php if (!empty($search) || ($filter_subcity !== '' && $filter_subcity !== 'All') || ($filter_woreda !== '' && $filter_woreda !== 'All') || ($filter_gender !== '' && $filter_gender !== 'All') || ($filter_status !== '' && $filter_status !== 'All')): ?>
                <a href="viewFarmer.php" class="btn-outline-brand">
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
                  <th>Code</th>
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Full Name</th>
                  <th>Gender</th>
                  <th style="text-align:center;">Family</th>
                  <th style="text-align:center;">Possession</th>
                  <th style="text-align:center;">Unclaimed</th>
                  <th style="text-align:center;">Files</th>
                  <th style="text-align:center;">Print</th>
                  <th style="text-align:center;">Status</th>
                  <th style="text-align:center;">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($farmers)): ?>
                  <tr>
                    <td colspan="13">
                      <div class="no-results">
                        <i class="fas fa-search d-block"></i>
                        <p>No farmers found<?= !empty($search) ? ' for "'.htmlspecialchars($search).'"' : '' ?></p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                    $row_num = $offset; 
                    foreach ($farmers as $row): 
                      $row_num++;
                      $gender_val = strtolower($row['gender'] ?? '');
                      $gender_badge = ($gender_val === 'female') ? 'badge-female' : 'badge-male';
                      $status_val = strtolower($row['farmerStatus'] ?? 'live');
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $row_num ?></td>
                      <td>
                        <code style="background:#f1f5f9; padding:2px 6px; border-radius:4px; font-size:11px; color:#475569;">
                          <?= htmlspecialchars($row['reg_code_no'] ?: '-') ?>
                        </code>
                      </td>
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
                        <div style="font-weight:600; font-size:13px; color:#0f172a;">
                          <?= htmlspecialchars($row['fullname']) ?>
                        </div>
                        <?php if (!empty($row['p_phone_no'])): ?>
                          <div style="font-size:11px; color:#94a3b8;">
                            <?= htmlspecialchars($row['p_phone_no']) ?>
                          </div>
                        <?php endif; ?>
</td>
                      <td>
                        <span class="badge-pill <?= $gender_badge ?>">
                          <?= htmlspecialchars(ucfirst($row['gender'] ?? '-')) ?>
                        </span>
                      </td>
                      <td style="text-align:center;">
                        <a href="viewFarmerFamily.php?cid=<?= $row['id'] ?>" class="btn-tbl-action family" title="View Family Data">
                          <i class="fas fa-users"></i>
                        </a>
                      </td>
                      <td style="text-align:center;">
                        <a href="viewFarmerPossession.php?cid=<?= $row['id'] ?>" class="btn-tbl-action claim" title="Claimed Possession">
                          <i class="fas fa-map-marked-alt"></i>
                        </a>
                      </td>
                      <td style="text-align:center;">
                        <a href="viewFarmerunclaimedPossessionSingle.php?cid=<?= $row['id'] ?>" class="btn-tbl-action unclaim" title="Unclaimed Possession">
                          <i class="fas fa-question-circle"></i>
                        </a>
                      </td>
                      <td style="text-align:center;">
                        <a href="regFarmerFiles.php?cid=<?= $row['id'] ?>" target="_blank" class="btn-tbl-action files" title="Farmer Files / QR">
                          <i class="fas fa-qrcode"></i>
                        </a>
                      </td>
                      <td style="text-align:center;">
                        <a href="print-farmerID.php?cid=<?= $row['id'] ?>" target="_blank" class="btn-tbl-action print" title="Print ID Card">
                          <i class="fas fa-print"></i>
                        </a>
                      </td>
                      <td style="text-align:center;">
                        <?php if ($status_val === 'live'): ?>
                          <a href="viewFarmer.php?cid=<?= $row['id'] ?>&fl=unlive" class="badge-pill badge-live" onclick="return confirm('Do you really want to set this farmer as unlive?')" title="Click to set unlive">Live</a>
                        <?php else: ?>
                          <a href="viewFarmerReplaced.php?cid=<?= $row['id'] ?>" target="_blank" class="badge-pill badge-unlive" title="Replaced / Unlive">
                            Unlive
                          </a>
                        <?php endif; ?>
</td>
                      <td style="text-align:center;">
                        <div class="d-flex justify-content-center" style="gap:5px;">
                          <a href="viewDetailsFarmer.php?cid=<?= $row['id'] ?>" class="btn-tbl-action view" title="View Details">
                            <i class="fas fa-eye"></i>
                          </a>
                          <?php if ($can_edit): ?>
                          <a href="EditFarmer.php?cid=<?= $row['id'] ?>" class="btn-tbl-action edit" title="Edit Farmer">
                            <i class="fas fa-edit"></i>
                          </a>
                          <?php endif; ?>
                          <?php if ($can_delete): ?>
                          <a href="viewFarmer.php?dfr_del=<?= $row['id'] ?>" class="btn-tbl-action del" title="Delete Farmer (Cascade)" onclick="return confirm('Delete this farmer AND all related family, possession and association records?')">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                          <?php endif; ?>
                          <?php if (!$can_edit && !$can_delete): ?>
                          <span class="text-muted" style="font-size:11px;">View only</span>
                          <?php endif; ?>
                        </div>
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
              of <strong><?= number_format($total_rows) ?></strong> farmers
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