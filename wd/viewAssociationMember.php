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
$filter_status  = trim($_GET['status'] ?? '');

$where_parts = [];
if ($woredas > 0) {
    $where_parts[] = "(t.woreda_id = '$woredas' OR t.users_id = '$uid')";
} else {
    $where_parts[] = "t.users_id = '$uid'";
}
if ($subcity > 0) {
    $where_parts[] = "t.subcity_id = '$subcity'";
}

if (!empty($filter_status) && $filter_status !== 'All') {
    $stat_esc = mysqli_real_escape_string($con, $filter_status);
    $where_parts[] = "t.registered_status = '$stat_esc'";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

function getMemberDetails($con, $row) {
    $farmers_id = $row['member_id'];
    $status     = $row['registered_status'];
    $fullname = ""; $gender = ""; $worktype = ""; $workfield = ""; $subcityname = ""; $woredaname = "";

    if ($status == "አርሶ አደር") {
        $w = mysqli_fetch_assoc(mysqli_query($con, "
            SELECT f.*, s.subcityname, wr.woredaname 
            FROM farmersdb f 
            LEFT JOIN subcity s ON f.subcity_id = s.id 
            LEFT JOIN woreda wr ON f.woreda_id = wr.id 
            WHERE f.reg_code_no = '$farmers_id'
        "));
        if ($w) {
            $fullname = $w['fullname']; $gender = $w['gender']; $worktype = $w['work_type'];
            $workfield = $w['work_field_wants_engage']; $subcityname = $w['subcityname']; $woredaname = $w['woredaname'];
        }
    } elseif ($status == "የአርሶ አደር ቤተሰብ") {
        $w = mysqli_fetch_assoc(mysqli_query($con, "
            SELECT f.*, s.subcityname, wr.woredaname 
            FROM farmerfamilydb f 
            LEFT JOIN subcity s ON f.subcity_id = s.id 
            LEFT JOIN woreda wr ON f.woreda_id = wr.id 
            WHERE f.reg_code_no = '$farmers_id'
        "));
        if ($w) {
            $fullname = $w['fullname']; $gender = $w['gender']; $worktype = $w['work_type'];
            $workfield = $w['work_field_wants_engage']; $subcityname = $w['subcityname']; $woredaname = $w['woredaname'];
        }
    }

    return [
        'fullname' => $fullname ?: $farmers_id,
        'gender' => $gender ?: '-',
        'worktype' => $worktype ?: '-',
        'workfield' => $workfield ?: '-',
        'subcityname' => $subcityname ?: 'N/A',
        'woredaname' => $woredaname ?: 'N/A'
    ];
}

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, fa.association_name, fa.association_year
        FROM associationmember t
        LEFT JOIN farmer_association fa ON t.assoc_id = fa.id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=association_members_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subscriber Status', 'Code', 'Association', 'Year', 'Member Name', 'Gender', 'Work Type', 'Work Field', 'Subcity', 'Woreda', 'Zone', 'Phone']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $m = getMemberDetails($con, $row);
        if (!empty($search)) {
            if (stripos($m['fullname'], $search) === false && stripos($row['association_name'] ?? '', $search) === false && stripos($row['code'] ?? '', $search) === false) {
                continue;
            }
        }
        fputcsv($out, [
            $n,
            $row['registered_status'] ?? '',
            $row['code'] ?? '',
            $row['association_name'] ?? '',
            $row['association_year'] ?? '',
            $m['fullname'],
            $m['gender'],
            $m['worktype'],
            $m['workfield'],
            $m['subcityname'],
            $m['woredaname'],
            $row['zones'] ?? '',
            $row['phone'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM associationmember t
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*, fa.association_name, fa.association_year
    FROM associationmember t
    LEFT JOIN farmer_association fa ON t.assoc_id = fa.id
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");

/* DFR_DEL_GUARDED */
session_write_close(); session_start();
if (!empty($_GET["dfr_del"]) && !$can_delete) {
    $_SESSION["dfr_flash"] = '<div class="flash-dfr err"><i class="fas fa-ban"></i> Permission denied: You cannot delete records.</div>';
    header('Location: viewAssociationMember.php'); exit;
}

/* DFR_ASSOCMEMBER_DONE */
session_write_close(); session_start();
if (isset($_GET["dfr_del"]) && !empty($_GET["dfr_del"])) {
    $del_id = intval($_GET["dfr_del"]);
    mysqli_query($con, "DELETE FROM associationmember WHERE id='$del_id' AND users_id='$uid'");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Member removed.</div>';
    header("Location: viewAssociationMember.php"); exit;
}
if (isset($_POST["dfr_update"]) && $_POST["dfr_update"] === "assocmember") {
    
    if (!$can_edit) {
        $_SESSION['dfr_flash'] = '<div class="flash-dfr err"><i class="fas fa-exclamation-triangle"></i> You do not have permission to edit records.</div>';
        header('Location: ' . basename($_SERVER['PHP_SELF'])); exit;
    }
$eid = intval($_POST["dfr_id"]);
    $rs = mysqli_real_escape_string($con, $_POST["registered_status"] ?? "");
    $zn = mysqli_real_escape_string($con, $_POST["zones"] ?? "");
    $ph = mysqli_real_escape_string($con, $_POST["phone"] ?? "");
    mysqli_query($con, "UPDATE associationmember SET registered_status='$rs',zones='$zn',phone='$ph' WHERE id='$eid' AND users_id='$uid'");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Member updated.</div>';
    header("Location: viewAssociationMember.php"); exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>የማህበር አባላት መረጃ (Association Members) | Modern View</title>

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
            <h1 class="m-0" style="font-weight:800; letter-spacing:-0.02em;">የማህበር አባላት መረጃ (Association Members)</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="#">DFR Management</a></li>
              <li class="breadcrumb-item active">View Assoc. Members</li>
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
              <i class="fas fa-id-card fa-lg"></i>
              <h3>Association Member Records</h3>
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
                       placeholder="ፈልግ (አባል ስም፣ ማህበር፣ ኮድ)..." value="<?= htmlspecialchars($search) ?>">
              </div>

              <?php if (!empty($user_subcity_name) || !empty($user_woreda_name)): ?>
              <div class="d-none d-md-flex align-items-center" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:6px 14px; border-radius:8px; font-size:13px; font-weight:600; gap:6px;">
                <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($user_subcity_name) ?><?= !empty($user_woreda_name) ? " &bull; Woreda " . htmlspecialchars($user_woreda_name) : "" ?>
              </div>
              <?php endif; ?>

              <select name="status" class="form-select-modern" onchange="this.form.submit()">
                <option value="All">ሁሉም አባልነት (Status)</option>
                <option value="አርሶ አደር" <?= $filter_status === 'አርሶ አደር' ? 'selected' : '' ?>>አርሶ አደር</option>
                <option value="የአርሶ አደር ቤተሰብ" <?= $filter_status === 'የአርሶ አደር ቤተሰብ' ? 'selected' : '' ?>>የአርሶ አደር ቤተሰብ</option>
              </select>

              <select name="per_page" class="form-select-modern" onchange="this.form.submit()">
                <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10 / page</option>
                <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25 / page</option>
                <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50 / page</option>
                <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100 / page</option>
              </select>
            </div>

            <?php if (!empty($search) || (!empty($filter_status) && $filter_status !== 'All')): ?>
              <a href="viewAssociationMember.php" class="btn-action" style="background:#f1f5f9; color:#475569;">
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
                  <th>Subscriber status</th>
                  <th>Code</th>
                  <th>Association</th>
                  <th>Year</th>
                  <th>Member Name</th>
                  <th>Gender</th>
                  <th>Work Type</th>
                  <th>Work Field</th>
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Zone</th>
                  <th>Phone</th>
                  <th style="text-align:center;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $num = $offset;
                $has_rows = false;
                while ($row = mysqli_fetch_assoc($query)):
                    $m = getMemberDetails($con, $row);
                    if (!empty($search)) {
                        if (stripos($m['fullname'], $search) === false && stripos($row['association_name'] ?? '', $search) === false && stripos($row['code'] ?? '', $search) === false) {
                            continue;
                        }
                    }
                    $has_rows = true;
                    $num++;
                ?>
                  <tr>
                    <td><?= $num ?></td>
                    <td><span class="badge" style="background:#f1f5f9; color:#0f172a; font-weight:600;"><?= htmlspecialchars($row['registered_status'] ?? '-') ?></span></td>
                    <td><span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;"><?= htmlspecialchars($row['code'] ?? '-') ?></span></td>
                    <td style="font-weight:700; color:#0f172a;"><?= htmlspecialchars($row['association_name'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['association_year'] ?? '-') ?></td>
                    <td style="font-weight:600;"><?= htmlspecialchars($m['fullname']) ?></td>
                    <td><?= htmlspecialchars($m['gender']) ?></td>
                    <td><?= htmlspecialchars($m['worktype']) ?></td>
                    <td><?= htmlspecialchars($m['workfield']) ?></td>
                    <td><span class="badge-subcity"><?= htmlspecialchars($m['subcityname']) ?></span></td>
                    <td><span class="badge-woreda"><?= htmlspecialchars($m['woredaname']) ?></span></td>
                    <td><?= htmlspecialchars($row['zones'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['phone'] ?? '-') ?></td>
                      <td style="text-align:center;white-space:nowrap;">
                        <?php if ($can_edit): ?>
<button type="button" class="btn-tbl-action edit" title="Edit" onclick="dfrOpen(this)"
                          data-id="<?= $row['id'] ?>"
                          data-registered_status="<?= htmlspecialchars($row['registered_status']??'',ENT_QUOTES) ?>"
                          data-zones="<?= htmlspecialchars($row['zones']??'',ENT_QUOTES) ?>"
                          data-phone="<?= htmlspecialchars($row['phone']??'',ENT_QUOTES) ?>">
                          <i class="fas fa-edit"></i></button>
<?php endif; ?>
                        <?php if ($can_delete): ?>
                          <a href="viewAssociationMember.php?dfr_del=<?= $row['id'] ?>" class="btn-tbl-action del" onclick="return confirm('Delete this member?')"><i class="fas fa-trash-alt"></i></a>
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

<!-- DFR AssocMember Modal -->
<div class="dfr-overlay" id="dfrOverlay"><div class="dfr-modal">
  <div class="dfr-mhead"><div class="dfr-icon">👤</div><div class="dfr-title"><h5>Edit Association Member</h5><p>Update member details</p></div><button class="dfr-mclose" onclick="dfrClose()"><i class="fas fa-times"></i></button></div>
  <form method="POST" action="viewAssociationMember.php"><input type="hidden" name="dfr_update" value="assocmember"><input type="hidden" name="dfr_id" id="dfr_id">
  <div class="dfr-mbody"><div class="dfr-section"><h6>👤 Member Details</h6>
    <div class="dfr-row"><div class="dfr-fg"><label>Status</label><input type="text" name="registered_status" id="d_rs"></div><div class="dfr-fg"><label>Zone</label><input type="text" name="zones" id="d_zn"></div></div>
    <div class="dfr-row c1"><div class="dfr-fg"><label>Phone</label><input type="tel" name="phone" id="d_ph"></div></div>
  </div></div>
  <div class="dfr-mfoot"><button type="button" class="btn-dfr-cancel" onclick="dfrClose()">Cancel</button><button type="submit" class="btn-dfr-save"><i class="fas fa-save"></i> Save</button></div>
  </form>
</div></div>
<script>
function dfrOpen(b){var d=b.dataset;document.getElementById("dfr_id").value=d.id;document.getElementById("d_rs").value=d.registered_status||"";document.getElementById("d_zn").value=d.zones||"";document.getElementById("d_ph").value=d.phone||"";document.getElementById("dfrOverlay").classList.add("show");}
function dfrClose(){document.getElementById("dfrOverlay").classList.remove("show");}
document.getElementById("dfrOverlay").addEventListener("click",function(e){if(e.target===this)dfrClose();});
</script>

</body>
</html>