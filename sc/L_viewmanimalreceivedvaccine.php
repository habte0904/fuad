<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['scadmin']) || empty($uid)) {
    header('location:../index.php');
    exit;
}

// ─── Resolve Current Subcity ────────────────────────────────────────────────
$subcity_id   = '';
$subcity_name = 'Subcity';
$uquery = mysqli_query($con, "SELECT u.workplace, s.subcityname 
                              FROM users u 
                              LEFT JOIN subcity s ON s.id = u.workplace 
                              WHERE u.id = '$uid' LIMIT 1");
if ($uquery && ($udata = mysqli_fetch_assoc($uquery))) {
    $subcity_id   = $udata['workplace'] ?? '';
    $subcity_name = $udata['subcityname'] ?? 'Subcity';
}
$subcity_esc = mysqli_real_escape_string($con, $subcity_id);

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page             = max(1, (int)($_GET['page'] ?? 1));
$search           = trim($_GET['search'] ?? '');
$filter_woreda    = trim($_GET['woreda'] ?? '');
$filter_structure = trim($_GET['structure'] ?? '');

$where_parts = ["(t.subcity_id = '$subcity_esc' OR u.workplace = '$subcity_esc')"];

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(t.code LIKE '%$search_escaped%' 
                      OR t.member_id LIKE '%$search_escaped%' 
                      OR t.structure LIKE '%$search_escaped%' 
                      OR t.orgname LIKE '%$search_escaped%' 
                      OR t.orgn LIKE '%$search_escaped%')";
}

if (!empty($filter_woreda) && $filter_woreda !== 'All') {
    $woreda_esc = mysqli_real_escape_string($con, $filter_woreda);
    $where_parts[] = "(t.woreda_id = '$woreda_esc' OR u.woreda_id = '$woreda_esc')";
}

if (!empty($filter_structure) && $filter_structure !== 'All') {
    $struct_esc = mysqli_real_escape_string($con, $filter_structure);
    $where_parts[] = "t.structure = '$struct_esc'";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// ─── Helper function to resolve owner details ────────────────────────────────
if (!function_exists('resolveOwnerDetails')) {
function resolveOwnerDetails($con, $structure, $status, $farmers_id) {
    $fullname = "-"; $gender = "-"; $worktype = "-"; $block = "-"; $phone = "-"; $age = "-";
    $fid_esc  = mysqli_real_escape_string($con, trim($farmers_id));

    if ($structure === "በግል") {
        if ($status === "አርሶ አደር") {
            $q = mysqli_query($con, "SELECT fullname, gender, work_type, birth_date, c_seferi, c_phone_no FROM farmersdb WHERE reg_code_no = '$fid_esc' LIMIT 1");
            if ($q && ($w = mysqli_fetch_assoc($q))) {
                $fullname = $w['fullname'] ?? '-';
                $gender   = $w['gender'] ?? '-';
                $worktype = $w['work_type'] ?? '-';
                $block    = $w['c_seferi'] ?? '-';
                $phone    = $w['c_phone_no'] ?? '-';
                if (!empty($w['birth_date']) && strtotime($w['birth_date'])) {
                    $age = date('Y') - date('Y', strtotime($w['birth_date']));
                }
            }
        } elseif ($status === "የአርሶ አደር ቤተሰብ" || $status === "የአርሶ አደር ልጅ") {
            $q = mysqli_query($con, "SELECT fullname, gender, work_type, birth_date FROM farmerfamilydb WHERE reg_code_no = '$fid_esc' LIMIT 1");
            if ($q && ($w = mysqli_fetch_assoc($q))) {
                $fullname = $w['fullname'] ?? '-';
                $gender   = $w['gender'] ?? '-';
                $worktype = $w['work_type'] ?? '-';
                if (!empty($w['birth_date']) && strtotime($w['birth_date'])) {
                    $age = date('Y') - date('Y', strtotime($w['birth_date']));
                }
            }
        } else {
            $q = mysqli_query($con, "SELECT fullname, gender, work_type, birth_date, blocks, phone FROM l_userinformation WHERE reg_code_no = '$fid_esc' LIMIT 1");
            if ($q && ($w = mysqli_fetch_assoc($q))) {
                $fullname = $w['fullname'] ?? '-';
                $gender   = $w['gender'] ?? '-';
                $worktype = $w['work_type'] ?? '-';
                $block    = $w['blocks'] ?? '-';
                $phone    = $w['phone'] ?? '-';
                if (!empty($w['birth_date']) && strtotime($w['birth_date'])) {
                    $age = date('Y') - date('Y', strtotime($w['birth_date']));
                }
            }
        }
    } elseif ($structure === "በተቋም") {
        $q = mysqli_query($con, "SELECT institution_name, work_type, blocks, phones FROM l_institution WHERE code = '$fid_esc' LIMIT 1");
        if ($q && ($sw = mysqli_fetch_assoc($q))) {
            $fullname = $sw['institution_name'] ?? '-';
            $worktype = $sw['work_type'] ?? '-';
            $block    = $sw['blocks'] ?? '-';
            $phone    = $sw['phones'] ?? '-';
        }
    } else {
        $q = mysqli_query($con, "SELECT association_name, work_type, association_year, work_zone, work_phone FROM l_association WHERE id = '$fid_esc' OR code = '$fid_esc' LIMIT 1");
        if ($q && ($sw = mysqli_fetch_assoc($q))) {
            $fullname = $sw['association_name'] ?? '-';
            $worktype = $sw['work_type'] ?? '-';
            $age      = $sw['association_year'] ?? '-';
            $block    = $sw['work_zone'] ?? '-';
            $phone    = $sw['work_phone'] ?? '-';
        }
    }

    return compact('fullname', 'gender', 'worktype', 'block', 'phone', 'age');
}
}

// ─── CSV Export ─────────────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, s.subcityname, COALESCE(w.woredaname, w2.woredaname) as woredaname
        FROM l_animal_received_vaccine t
        LEFT JOIN users u ON t.users_id = u.id
        LEFT JOIN subcity s ON (s.id = t.subcity_id OR s.id = u.workplace)
        LEFT JOIN woreda w ON w.id = t.woreda_id
        LEFT JOIN woreda w2 ON w2.id = u.woreda_id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=subcity_animals_vaccinated_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Date', 'Name / Entity', 'Subcity', 'Woreda', 'Block', 'Gender', 'Age', 'Phone', 'Structure', 'Provider Type', 'Provider Name', 'Cattle Qty', 'Cattle Case', 'Cattle Drug', 'Equine Qty', 'Equine Case', 'Equine Drug', 'Sheep Qty', 'Sheep Case', 'Sheep Drug', 'Goat Qty', 'Goat Case', 'Goat Drug', 'Poultry Qty', 'Poultry Case', 'Poultry Drug', 'Dog Qty', 'Dog Case', 'Dog Drug', 'Revenue (ETB)']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $owner = resolveOwnerDetails($con, $row['structure'], $row['registered_status'], $row['member_id']);
        fputcsv($out, [
            $n,
            $row['dat'] ?? '',
            $owner['fullname'],
            $row['subcityname'] ?: $subcity_name,
            $row['woredaname'] ? 'Woreda ' . $row['woredaname'] : 'N/A',
            $owner['block'],
            $owner['gender'],
            $owner['age'],
            $owner['phone'],
            $row['structure'] ?? '',
            $row['orgn'] ?? '',
            $row['orgname'] ?? '',
            $row['catt_quantity'] ?? 0,
            $row['catt_case_type'] ?? '',
            $row['catt_drug_type'] ?? '',
            $row['dg1'] ?? 0,
            $row['dg2'] ?? '',
            $row['dg3'] ?? '',
            $row['sh_quantity'] ?? 0,
            $row['sh_case_type'] ?? '',
            $row['sh_drug_type'] ?? '',
            $row['gt_quantity'] ?? 0,
            $row['gt_case_type'] ?? '',
            $row['gt_drug_type'] ?? '',
            $row['hen_quantity'] ?? 0,
            $row['hen_case_type'] ?? '',
            $row['hen_drug_type'] ?? '',
            $row['dc1'] ?? 0,
            $row['dc2'] ?? '',
            $row['dc3'] ?? '',
            $row['gb'] ?? '0'
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "SELECT COUNT(*) 
                                    FROM l_animal_received_vaccine t 
                                    LEFT JOIN users u ON t.users_id = u.id 
                                    $where_sql");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Fetch Records ──────────────────────────────────────────────────────────
$records = [];
$q = mysqli_query($con, "
    SELECT t.*, s.subcityname, COALESCE(w.woredaname, w2.woredaname) as woredaname
    FROM l_animal_received_vaccine t
    LEFT JOIN users u ON t.users_id = u.id
    LEFT JOIN subcity s ON (s.id = t.subcity_id OR s.id = u.workplace)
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
        SUM(t.catt_quantity) as total_catt,
        SUM(CAST(t.gb AS DECIMAL(10,2))) as total_revenue
    FROM l_animal_received_vaccine t
    LEFT JOIN users u ON t.users_id = u.id
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'total_catt' => 0, 'total_revenue' => 0];

// Woredas for current subcity
$woredas_q = mysqli_query($con, "SELECT id, woredaname FROM woreda WHERE sc_id = '$subcity_esc' ORDER BY woredaname");
$woredas = [];
if ($woredas_q) {
    while ($r = mysqli_fetch_assoc($woredas_q)) {
        $woredas[] = $r;
    }
}

// Structures
$structs_q = mysqli_query($con, "SELECT DISTINCT t.structure 
                                 FROM l_animal_received_vaccine t 
                                 LEFT JOIN users u ON t.users_id = u.id 
                                 WHERE (t.subcity_id = '$subcity_esc' OR u.workplace = '$subcity_esc') 
                                   AND t.structure IS NOT NULL AND t.structure != '' 
                                 ORDER BY t.structure");
$structures = [];
if ($structs_q) {
    while ($s = mysqli_fetch_assoc($structs_q)) {
        $structures[] = $s['structure'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>የክትባት አገልግሎት ያገኙ እንስሳት (Subcity) | FUADIMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif !important;
      background: #f8fafc;
      color: var(--text);
    }

    .card-header-custom {
      background: var(--brand-gradient);
      color: #fff;
      padding: 1.25rem 1.5rem;
      border-radius: 12px 12px 0 0;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
    }

    .card-header-custom h2 {
      font-size: 1.25rem;
      font-weight: 700;
      margin: 0;
      letter-spacing: -0.02em;
    }

    .card-header-custom p {
      margin: 0;
      font-size: 0.825rem;
      opacity: 0.85;
    }

    .stat-chip {
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(10px);
      padding: 6px 14px;
      border-radius: 20px;
      font-size: 0.825rem;
      font-weight: 600;
      color: #fff;
      border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .page-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 12px;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
      margin-bottom: 2rem;
      overflow: hidden;
    }

    .toolbar {
      padding: 1rem 1.5rem;
      background: #ffffff;
      border-bottom: 1px solid var(--border);
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: center;
    }

    .search-wrap {
      position: relative;
      flex: 1 1 240px;
    }

    .search-wrap i {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-muted);
      font-size: 14px;
    }

    .search-wrap input {
      width: 100%;
      padding: 8px 12px 8px 36px;
      border: 1px solid var(--border);
      border-radius: 8px;
      font-size: 13px;
      outline: none;
      transition: all 0.2s;
    }

    .search-wrap input:focus {
      border-color: var(--brand);
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
    }

    .toolbar select {
      padding: 8px 12px;
      border: 1px solid var(--border);
      border-radius: 8px;
      font-size: 13px;
      outline: none;
      background: #ffffff;
      cursor: pointer;
    }

    .toolbar select:focus {
      border-color: var(--brand);
    }

    .btn-brand {
      background: var(--brand);
      color: #ffffff;
      border: none;
      padding: 8px 16px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.2s;
      text-decoration: none;
    }

    .btn-brand:hover {
      background: var(--brand-hover);
      color: #fff;
    }

    .btn-outline-brand {
      background: transparent;
      color: var(--brand);
      border: 1px solid var(--brand);
      padding: 8px 14px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      text-decoration: none;
      transition: all 0.2s;
    }

    .btn-outline-brand:hover {
      background: rgba(0, 135, 133, 0.08);
      color: var(--brand-hover);
    }

    .btn-export {
      background: #0284c7;
      color: #fff;
      border: none;
      padding: 8px 14px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      text-decoration: none;
      transition: all 0.2s;
    }

    .btn-export:hover {
      background: #0369a1;
      color: #fff;
    }

    .table-wrap {
      overflow-x: auto;
    }

    table.modern {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px;
      text-align: left;
    }

    table.modern thead th {
      background: #f8fafc;
      color: #475569;
      font-weight: 700;
      text-transform: uppercase;
      font-size: 11px;
      letter-spacing: 0.05em;
      padding: 12px 14px;
      border-bottom: 2px solid var(--border);
      white-space: nowrap;
    }

    table.modern tbody td {
      padding: 12px 14px;
      border-bottom: 1px solid var(--border);
      vertical-align: middle;
      white-space: nowrap;
    }

    table.modern tbody tr:hover {
      background: #f1f5f9;
    }

    .badge-pill {
      display: inline-block;
      padding: 3px 10px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
    }

    .badge-woreda {
      background: #f1f5f9;
      color: #334155;
      border: 1px solid #cbd5e1;
    }

    .badge-begil {
      background: #dcfce7;
      color: #166534;
    }

    .badge-tekuam {
      background: #dbeafe;
      color: #1e40af;
    }

    .badge-mahber {
      background: #fef3c7;
      color: #92400e;
    }

    .num-box {
      font-weight: 700;
      color: #0f766e;
      background: #ccfbf1;
      padding: 2px 8px;
      border-radius: 6px;
      display: inline-block;
    }

    .pagination-wrap {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1rem 1.5rem;
      background: #ffffff;
      border-top: 1px solid var(--border);
      flex-wrap: wrap;
      gap: 12px;
    }

    .pagination-info {
      font-size: 13px;
      color: var(--text-muted);
    }

    .pagination-nav {
      display: flex;
      gap: 4px;
    }

    .pag-btn {
      padding: 6px 12px;
      border: 1px solid var(--border);
      border-radius: 6px;
      background: #ffffff;
      color: var(--text);
      font-size: 12px;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.2s;
    }

    .pag-btn:hover:not(.disabled) {
      border-color: var(--brand);
      color: var(--brand);
      background: rgba(0, 135, 133, 0.04);
    }

    .pag-btn.active {
      background: var(--brand);
      border-color: var(--brand);
      color: #ffffff;
    }

    .pag-btn.disabled {
      opacity: 0.4;
      pointer-events: none;
      cursor: not-allowed;
    }

    .no-results {
      text-align: center;
      padding: 3rem 1rem;
      color: var(--text-muted);
    }

    .no-results i {
      font-size: 48px;
      color: #cbd5e1;
      margin-bottom: 1rem;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <div class="content-header pb-0">
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-syringe mr-2" style="color:var(--brand);"></i>የክትባት አገልግሎት ያገኙ እንስሳት (Animals Received Vaccine)
            </h4>
            <small class="text-muted">LD Veterinary Services &bull; Animal Vaccination Registry &bull; <?= htmlspecialchars($subcity_name) ?></small>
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
              <h2><i class="fas fa-shield-virus mr-2"></i>Vaccination Records (<?= htmlspecialchars($subcity_name) ?>)</h2>
              <p>Total <?= number_format($total_rows) ?> vaccination records matching current criteria</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-list mr-1"></i><?= number_format((int)$stats['total']) ?> Records</span>
              <span class="stat-chip"><i class="fas fa-horse-head mr-1"></i><?= number_format((int)$stats['total_catt']) ?> Cattle Vaccinated</span>
              <span class="stat-chip"><i class="fas fa-coins mr-1"></i><?= number_format((float)$stats['total_revenue'], 2) ?> ETB Revenue</span>
            </div>
          </div>

          <!-- Toolbar: Search + Multi-Filters -->
          <form method="GET" action="L_viewmanimalreceivedvaccine.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search code, provider, case type…" value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Woreda Filter -->
              <select name="woreda" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Woredas</option>
                <?php foreach ($woredas as $wd): ?>
                  <option value="<?= $wd['id'] ?>" <?= $filter_woreda == $wd['id'] ? 'selected' : '' ?>>
                    Woreda <?= htmlspecialchars($wd['woredaname']) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <!-- Structure Filter -->
              <?php if (!empty($structures)): ?>
                <select name="structure" onchange="document.getElementById('filterForm').submit()">
                  <option value="All">All Structures</option>
                  <?php foreach ($structures as $st): ?>
                    <option value="<?= htmlspecialchars($st) ?>" <?= $filter_structure === $st ? 'selected' : '' ?>>
                      <?= htmlspecialchars($st) ?>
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

              <?php if (!empty($search) || ($filter_woreda !== '' && $filter_woreda !== 'All') || ($filter_structure !== '' && $filter_structure !== 'All')): ?>
                <a href="L_viewmanimalreceivedvaccine.php" class="btn-outline-brand">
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
                  <th>ቀን</th>
                  <th>የባለቤቱ ስም (Owner / Entity)</th>
                  <th>ወረዳ</th>
                  <th>ብሎክ</th>
                  <th>ፆታ</th>
                  <th>ዕድሜ</th>
                  <th>ስልክ</th>
                  <th>አደረጃጀት</th>
                  <th>አገልግሎት ሰጪ</th>
                  <th style="text-align:center;">ዳልጋ ከብት</th>
                  <th style="text-align:center;">ጋማ ከብት</th>
                  <th style="text-align:center;">በግ</th>
                  <th style="text-align:center;">ፍየል</th>
                  <th style="text-align:center;">ዶሮ</th>
                  <th style="text-align:center;">ውሻ</th>
                  <th style="text-align:center;">ገቢ (ብር)</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($records)): ?>
                  <tr>
                    <td colspan="17">
                      <div class="no-results">
                        <i class="fas fa-search d-block"></i>
                        <p>No vaccination records found<?= !empty($search) ? ' for "'.htmlspecialchars($search).'"' : '' ?></p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                    $row_num = $offset; 
                    foreach ($records as $row): 
                      $row_num++;
                      $owner = resolveOwnerDetails($con, $row['structure'], $row['registered_status'], $row['member_id']);
                      
                      $struct_class = 'badge-begil';
                      if ($row['structure'] === 'በተቋም') $struct_class = 'badge-tekuam';
                      elseif ($row['structure'] === 'በማህበር') $struct_class = 'badge-mahber';
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $row_num ?></td>
                      <td style="color:#64748b; font-size:12px;"><?= htmlspecialchars($row['dat'] ?: '-') ?></td>
                      <td>
                        <div style="font-weight:700; font-size:13px; color:#0f172a;">
                          <?= htmlspecialchars($owner['fullname']) ?>
                        </div>
                        <?php if (!empty($row['code'])): ?>
                          <small class="text-muted"><?= htmlspecialchars($row['code']) ?></small>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="badge-pill badge-woreda">
                          <?= htmlspecialchars($row['woredaname'] ? 'Woreda '.$row['woredaname'] : 'N/A') ?>
                        </span>
                      </td>
                      <td style="color:#64748b;"><?= htmlspecialchars($owner['block']) ?></td>
                      <td><?= htmlspecialchars($owner['gender']) ?></td>
                      <td><?= htmlspecialchars($owner['age']) ?></td>
                      <td style="color:#475569;"><?= htmlspecialchars($owner['phone']) ?></td>
                      <td>
                        <span class="badge-pill <?= $struct_class ?>">
                          <?= htmlspecialchars($row['structure'] ?: '-') ?>
                        </span>
                      </td>
                      <td>
                        <span style="font-weight:600; color:#334155;">
                          <?= htmlspecialchars($row['orgn'] ?: '-') ?>
                        </span>
                        <?php if (!empty($row['orgname'])): ?>
                          <br><small class="text-muted"><?= htmlspecialchars($row['orgname']) ?></small>
                        <?php endif; ?>
                      </td>
                      <td style="text-align:center;">
                        <?php if ((int)$row['catt_quantity'] > 0): ?>
                          <span class="num-box"><?= (int)$row['catt_quantity'] ?></span>
                          <?php if (!empty($row['catt_case_type'])): ?>
                            <br><small class="text-muted"><?= htmlspecialchars($row['catt_case_type']) ?></small>
                          <?php endif; ?>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align:center;">
                        <?php if (!empty($row['dg1']) && (int)$row['dg1'] > 0): ?>
                          <span class="num-box"><?= (int)$row['dg1'] ?></span>
                          <?php if (!empty($row['dg2'])): ?>
                            <br><small class="text-muted"><?= htmlspecialchars($row['dg2']) ?></small>
                          <?php endif; ?>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align:center;">
                        <?php if ((int)$row['sh_quantity'] > 0): ?>
                          <span class="num-box"><?= (int)$row['sh_quantity'] ?></span>
                          <?php if (!empty($row['sh_case_type'])): ?>
                            <br><small class="text-muted"><?= htmlspecialchars($row['sh_case_type']) ?></small>
                          <?php endif; ?>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align:center;">
                        <?php if ((int)$row['gt_quantity'] > 0): ?>
                          <span class="num-box"><?= (int)$row['gt_quantity'] ?></span>
                          <?php if (!empty($row['gt_case_type'])): ?>
                            <br><small class="text-muted"><?= htmlspecialchars($row['gt_case_type']) ?></small>
                          <?php endif; ?>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align:center;">
                        <?php if ((int)$row['hen_quantity'] > 0): ?>
                          <span class="num-box"><?= (int)$row['hen_quantity'] ?></span>
                          <?php if (!empty($row['hen_case_type'])): ?>
                            <br><small class="text-muted"><?= htmlspecialchars($row['hen_case_type']) ?></small>
                          <?php endif; ?>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align:center;">
                        <?php if (!empty($row['dc1']) && (int)$row['dc1'] > 0): ?>
                          <span class="num-box"><?= (int)$row['dc1'] ?></span>
                          <?php if (!empty($row['dc2'])): ?>
                            <br><small class="text-muted"><?= htmlspecialchars($row['dc2']) ?></small>
                          <?php endif; ?>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align:center; font-weight:700; color:#0f766e;">
                        <?= htmlspecialchars($row['gb'] ?: '0') ?>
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
              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>1])) ?>"
                 class="pag-btn <?= $page<=1?'disabled':'' ?>" title="First Page">
                <i class="fas fa-angle-double-left"></i>
              </a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page'=>max(1,$page-1)])) ?>"
                 class="pag-btn <?= $page<=1?'disabled':'' ?>" title="Previous Page">
                <i class="fas fa-angle-left"></i>
              </a>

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

      </div><!-- /.container-fluid -->
    </div><!-- /.content -->
  </div><!-- /.content-wrapper -->

  <?php include("includes/footer.php"); ?>
</div><!-- ./wrapper -->

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
</body>
</html>
