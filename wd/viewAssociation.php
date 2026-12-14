<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
/* DFR_PERMISSION_RESOLVED *//* DFR_BUTTONS_GUARDED */
// ─── DFR Permission Resolution ───────────────────────────────────────────────
$can_edit   = false;
$can_delete = false;
$woredas    = 0;
$subcity    = 0;
$user_subcity_name = '';
$user_woreda_name  = '';

if (!empty($uid)) {
    $u_res   = mysqli_query($con, "SELECT userStatus, woreda_id, workplace FROM users WHERE id = '$uid' LIMIT 1");
    $u_row   = mysqli_fetch_assoc($u_res);
    $u_status = $u_row['userStatus'] ?? '';
    $woredas  = (int)($u_row['woreda_id'] ?? 0);
    $subcity  = (int)($u_row['workplace'] ?? 0);

    if ($subcity > 0) {
        $sc_res = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id = '$subcity' LIMIT 1");
        if ($sc_res) $user_subcity_name = mysqli_fetch_assoc($sc_res)['subcityname'] ?? '';
    }
    if ($woredas > 0) {
        $wd_res = mysqli_query($con, "SELECT woredaname FROM woreda WHERE id = '$woredas' LIMIT 1");
        if ($wd_res) $user_woreda_name = mysqli_fetch_assoc($wd_res)['woredaname'] ?? '';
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

if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page           = max(1, (int)($_GET['page'] ?? 1));
$search         = trim($_GET['search'] ?? '');
$farmerID       = trim($_GET['cid'] ?? '');

$where_parts = [];
if ($woredas > 0) {
    $where_parts[] = "(t.woreda_id = '$woredas' OR t.user_id = '$uid')";
} else {
    $where_parts[] = "t.user_id = '$uid'";
}
if ($subcity > 0) {
    $where_parts[] = "t.subcity_id = '$subcity'";
}

if (!empty($search)) {
    $search_esc = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(t.association_name LIKE '%$search_esc%' OR t.code LIKE '%$search_esc%' OR t.work_woreda LIKE '%$search_esc%' OR t.work_type LIKE '%$search_esc%')";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*
        FROM farmer_association t
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=farmer_association_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Code', 'Association Name', 'Organized Year', 'Finance', 'Work Type', 'Work Field', 'Subcity', 'Woreda', 'Zone', 'Phone']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        fputcsv($out, [
            $n,
            $row['code'] ?? '',
            $row['association_name'] ?? '',
            $row['association_year'] ?? '',
            $row['finance'] ?? '',
            $row['work_type'] ?? '',
            $row['work_field'] ?? '',
            $row['work_subcity'] ?? '',
            $row['work_woreda'] ?? '',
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
    FROM farmer_association t
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*
    FROM farmer_association t
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");

// Distinct subcities in farmer_association
$subcities = [];

/* DFR_DEL_GUARDED */
session_write_close(); session_start();
if (!empty($_GET["dfr_del"]) && !$can_delete) {
    $_SESSION["dfr_flash"] = '<div class="flash-dfr err"><i class="fas fa-ban"></i> Permission denied: You cannot delete records.</div>';
    header('Location: viewAssociation.php'); exit;
}

/* DFR_ASSOC_DONE */
session_write_close(); session_start();
if (isset($_GET["dfr_del"]) && !empty($_GET["dfr_del"])) {
    $del_id = intval($_GET["dfr_del"]);
    mysqli_query($con, "DELETE FROM associationmember WHERE assoc_id='$del_id'");
    mysqli_query($con, "DELETE FROM trainees_information WHERE assoc_id='$del_id'");
    mysqli_query($con, "DELETE FROM shop_house_info WHERE assoc_id='$del_id'");
    mysqli_query($con, "DELETE FROM machinery WHERE assoc_id='$del_id'");
    mysqli_query($con, "DELETE FROM association_recieved_support WHERE assoc_id='$del_id'");
    mysqli_query($con, "DELETE FROM farmer_association WHERE id='$del_id'");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Association and all related records deleted.</div>';
    header("Location: viewAssociation.php"); exit;
}
if (isset($_POST["dfr_update"]) && $_POST["dfr_update"] === "association") {
    
    if (!$can_edit) {
        $_SESSION['dfr_flash'] = '<div class="flash-dfr err"><i class="fas fa-exclamation-triangle"></i> You do not have permission to edit records.</div>';
        header('Location: ' . basename($_SERVER['PHP_SELF'])); exit;
    }
$eid = intval($_POST["dfr_id"]);
    $an = mysqli_real_escape_string($con, $_POST["association_name"] ?? "");
    $ay = mysqli_real_escape_string($con, $_POST["association_year"] ?? "");
    $fi = mysqli_real_escape_string($con, $_POST["finance"] ?? "");
    $wt = mysqli_real_escape_string($con, $_POST["work_type"] ?? "");
    $wf = mysqli_real_escape_string($con, $_POST["work_field"] ?? "");
    $ws = mysqli_real_escape_string($con, $_POST["work_subcity"] ?? "");
    $ww = mysqli_real_escape_string($con, $_POST["work_woreda"] ?? "");
    $wz = mysqli_real_escape_string($con, $_POST["work_zone"] ?? "");
    $wp = mysqli_real_escape_string($con, $_POST["work_phone"] ?? "");
    mysqli_query($con, "UPDATE farmer_association SET association_name='$an',association_year='$ay',finance='$fi',work_type='$wt',work_field='$wf',work_subcity='$ws',work_woreda='$ww',work_zone='$wz',work_phone='$wp' WHERE id='$eid'");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Association updated.</div>';
    header("Location: viewAssociation.php"); exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ማህበር መረጃ (Association Data) | Modern View</title>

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

    .btn-tbl {
      padding: 0.25rem 0.65rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.775rem;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      border: none;
      cursor: pointer;
    }
  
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
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <?php include("includes/header.php")?>
  <?php include("includes/sidebar.php")?>

  <div class="content-wrapper">
    <?php if (!empty($_SESSION["dfr_flash"])) { echo $_SESSION["dfr_flash"]; unset($_SESSION["dfr_flash"]); } ?>
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0" style="font-weight:800; letter-spacing:-0.02em;">ማህበር መረጃ (Farmer Associations)</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="#">DFR Management</a></li>
              <li class="breadcrumb-item active">View Associations</li>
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
              <i class="fas fa-users-cog fa-lg"></i>
              <h3>Farmer Association Records</h3>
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
                       placeholder="ፈልግ (ማህበር ስም፣ ኮድ፣ ወረዳ)..." value="<?= htmlspecialchars($search) ?>">
              </div>

              <?php if (!empty($user_subcity_name) || !empty($user_woreda_name)): ?>
              <div class="d-none d-md-flex align-items-center" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:6px 14px; border-radius:8px; font-size:13px; font-weight:600; gap:6px;">
                <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($user_subcity_name) ?><?= !empty($user_woreda_name) ? " &bull; Woreda " . htmlspecialchars($user_woreda_name) : "" ?>
              </div>
              <?php endif; ?>

              <select name="per_page" class="form-select-modern" onchange="this.form.submit()">
                <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10 / page</option>
                <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25 / page</option>
                <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50 / page</option>
                <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100 / page</option>
              </select>
            </div>

            <?php if (!empty($search)): ?>
              <a href="viewAssociation.php" class="btn-action" style="background:#f1f5f9; color:#475569;">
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
                  <th>Code</th>
                  <th>Association Name</th>
                  <th>Organized Year</th>
                  <th>Finance</th>
                  <th>Work type</th>
                  <th>Work field</th>
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Zone</th>
                    
                  <th>Phone</th>
                  <th>Remark File</th>
                  <th>Members</th>
                  <th style="text-align:center;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $num = $offset;
                $has_rows = false;
                while ($row = mysqli_fetch_assoc($query)):
                    $has_rows = true;
                    $num++;
                ?>
                  <tr>
                    <td><?= $num ?></td>
                    <td><span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;"><?= htmlspecialchars($row['code'] ?? '-') ?></span></td>
                    <td style="font-weight:700; color:#0f172a;"><?= htmlspecialchars($row['association_name'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['association_year'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['finance'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['work_type'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['work_field'] ?? '-') ?></td>
                    <td><span class="badge-subcity"><?= htmlspecialchars($row['work_subcity'] ?? 'N/A') ?></span></td>
                    <td><span class="badge-woreda"><?= htmlspecialchars($row['work_woreda'] ?? 'N/A') ?></span></td>
                    <td><?= htmlspecialchars($row['work_zone'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['work_phone'] ?? '-') ?></td>
                    <td>
                      <a href="regAssociationFile.php?cid=<?= urlencode($row['id']) ?>" class="btn-tbl" style="background:#e0f2fe; color:#0369a1;">
                        <i class="fas fa-folder-open"></i> File
                      </a>
                    </td>
                    <td>
                      <a href="ViewSingleAssociationMember.php?cid=<?= urlencode($row['id']) ?>" class="btn-tbl" style="background:#dcfce7; color:#15803d;">
                        <i class="fas fa-users"></i> Members
                      </a>
                    </td>
                      <td style="text-align:center;white-space:nowrap;">
                        <?php if ($can_edit): ?>
<button type="button" class="btn-tbl-action edit" title="Edit" onclick="dfrOpen(this)"
                          data-id="<?= $row['id'] ?>"
                          data-association_name="<?= htmlspecialchars($row['association_name']??'',ENT_QUOTES) ?>"
                          data-association_year="<?= htmlspecialchars($row['association_year']??'',ENT_QUOTES) ?>"
                          data-finance="<?= htmlspecialchars($row['finance']??'',ENT_QUOTES) ?>"
                          data-work_type="<?= htmlspecialchars($row['work_type']??'',ENT_QUOTES) ?>"
                          data-work_field="<?= htmlspecialchars($row['work_field']??'',ENT_QUOTES) ?>"
                          data-work_subcity="<?= htmlspecialchars($row['work_subcity']??'',ENT_QUOTES) ?>"
                          data-work_woreda="<?= htmlspecialchars($row['work_woreda']??'',ENT_QUOTES) ?>"
                          data-work_zone="<?= htmlspecialchars($row['work_zone']??'',ENT_QUOTES) ?>"
                          data-work_phone="<?= htmlspecialchars($row['work_phone']??'',ENT_QUOTES) ?>">
                          <i class="fas fa-edit"></i></button>
<?php endif; ?>
                        <?php if ($can_delete): ?>
                          <a href="viewAssociation.php?dfr_del=<?= $row['id'] ?>" class="btn-tbl-action del" title="Delete (Cascade)" onclick="return confirm('Delete this association and ALL related members, trainees, finance, shop/house, machinery records?')"><i class="fas fa-trash-alt"></i></a>
                          <?php endif; ?>
<?php if (!$can_edit && !$can_delete): ?><span class="text-muted" style="font-size:11px;">View only</span><?php endif; ?>
</td>
                  </tr>
                <?php endwhile; ?>
                <?php if (!$has_rows): ?>
                  <tr>
                    <td colspan="13" style="text-align:center; padding:3rem 1rem; color:var(--text-muted);">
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

<!-- DFR Association Modal -->
<div class="dfr-overlay" id="dfrOverlay">
<div class="dfr-modal">
  <div class="dfr-mhead">
    <div class="dfr-icon">👥</div>
    <div class="dfr-title"><h5>Edit Association</h5><p>Update association / cooperative details</p></div>
    <button class="dfr-mclose" onclick="dfrClose()"><i class="fas fa-times"></i></button>
  </div>
  <form method="POST" action="viewAssociation.php">
  <input type="hidden" name="dfr_update" value="association">
  <input type="hidden" name="dfr_id" id="dfr_id">
  <div class="dfr-mbody">
    <div class="dfr-section"><h6>🏢 Association Details</h6>
      <div class="dfr-row c1"><div class="dfr-fg"><label>Association Name</label><input type="text" name="association_name" id="d_an" required></div></div>
      <div class="dfr-row">
        <div class="dfr-fg"><label>Organized Year</label><input type="text" name="association_year" id="d_ay"></div>
        <div class="dfr-fg"><label>Finance / Capital</label><input type="text" name="finance" id="d_fi"></div>
      </div>
      <div class="dfr-row">
        <div class="dfr-fg"><label>Work Type</label><input type="text" name="work_type" id="d_wt"></div>
        <div class="dfr-fg"><label>Work Field / Sector</label><input type="text" name="work_field" id="d_wf"></div>
      </div>
    </div>
    <div class="dfr-section"><h6>📍 Location &amp; Contact</h6>
      <div class="dfr-row c3">
        <div class="dfr-fg"><label>Subcity</label><input type="text" name="work_subcity" id="d_ws"></div>
        <div class="dfr-fg"><label>Woreda</label><input type="text" name="work_woreda" id="d_ww"></div>
        <div class="dfr-fg"><label>Zone</label><input type="text" name="work_zone" id="d_wz"></div>
      </div>
      <div class="dfr-row c1"><div class="dfr-fg"><label>Phone</label><input type="tel" name="work_phone" id="d_wp"></div></div>
    </div>
  </div>
  <div class="dfr-mfoot">
    <button type="button" class="btn-dfr-cancel" onclick="dfrClose()"><i class="fas fa-times"></i> Cancel</button>
    <button type="submit" class="btn-dfr-save"><i class="fas fa-save"></i> Save Changes</button>
  </div>
  </form>
</div></div>
<script>
function dfrOpen(b){var d=b.dataset;document.getElementById("dfr_id").value=d.id;document.getElementById("d_an").value=d.association_name||"";document.getElementById("d_ay").value=d.association_year||"";document.getElementById("d_fi").value=d.finance||"";document.getElementById("d_wt").value=d.work_type||"";document.getElementById("d_wf").value=d.work_field||"";document.getElementById("d_ws").value=d.work_subcity||"";document.getElementById("d_ww").value=d.work_woreda||"";document.getElementById("d_wz").value=d.work_zone||"";document.getElementById("d_wp").value=d.work_phone||"";document.getElementById("dfrOverlay").classList.add("show");}
function dfrClose(){document.getElementById("dfrOverlay").classList.remove("show");}
document.getElementById("dfrOverlay").addEventListener("click",function(e){if(e.target===this)dfrClose();});
</script>

</body>
</html>