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

// ─── Sub-sector Lookup (Milk / ወተት) ──────────────────────────────────────────
$subname = "ወተት";
$qla = mysqli_query($con, "SELECT id FROM lsubsubsector WHERE sub_name LIKE '%$subname%' LIMIT 1");
$idq = '';
if ($qla && ($nsq = mysqli_fetch_array($qla))) {
    $idq = $nsq['id'];
}
$type_clause = !empty($idq) ? "AND t.types = '$idq'" : "";

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page             = max(1, (int)($_GET['page'] ?? 1));
$search           = trim($_GET['search'] ?? '');
$filter_woreda    = trim($_GET['woreda'] ?? '');
$filter_structure = trim($_GET['structure'] ?? '');
$filter_breed     = trim($_GET['breedtype'] ?? '');

// Base condition
$where_parts = ["(t.subcity_id = '$subcity_esc' OR u.workplace = '$subcity_esc') $type_clause"];

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(t.code LIKE '%$search_escaped%' 
                      OR t.member_id LIKE '%$search_escaped%' 
                      OR t.breedtype LIKE '%$search_escaped%' 
                      OR t.structure LIKE '%$search_escaped%' 
                      OR t.purpose_breeding LIKE '%$search_escaped%')";
}

if (!empty($filter_woreda) && $filter_woreda !== 'All') {
    $woreda_esc = mysqli_real_escape_string($con, $filter_woreda);
    $where_parts[] = "(t.woreda_id = '$woreda_esc' OR u.woreda_id = '$woreda_esc')";
}

if (!empty($filter_structure) && $filter_structure !== 'All') {
    $struct_esc = mysqli_real_escape_string($con, $filter_structure);
    $where_parts[] = "t.structure = '$struct_esc'";
}

if (!empty($filter_breed) && $filter_breed !== 'All') {
    $breed_esc = mysqli_real_escape_string($con, $filter_breed);
    $where_parts[] = "t.breedtype = '$breed_esc'";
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

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, s.subcityname, COALESCE(w.woredaname, w2.woredaname) as woredaname
        FROM l_milk t
        LEFT JOIN users u ON t.users_id = u.id
        LEFT JOIN subcity s ON (s.id = t.subcity_id OR s.id = u.workplace)
        LEFT JOIN woreda w ON w.id = t.woreda_id
        LEFT JOIN woreda w2 ON w2.id = u.woreda_id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=subcity_milk_info_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Name / Entity', 'Subcity', 'Woreda', 'Block', 'Gender', 'Age', 'Phone', 'Work Type', 'Structure', 'Breed Type', 'Milking Cows', 'Non-Milking Cows', 'Heifers', 'Male Calves', 'Female Calves', 'Milk (Liters)', 'Purpose']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $owner = resolveOwnerDetails($con, $row['structure'], $row['registered_status'], $row['member_id']);
        fputcsv($out, [
            $n,
            $owner['fullname'],
            $row['subcityname'] ?: $subcity_name,
            $row['woredaname'] ? 'Woreda ' . $row['woredaname'] : 'N/A',
            $owner['block'],
            $owner['gender'],
            $owner['age'],
            $owner['phone'],
            $owner['worktype'],
            $row['structure'] ?? '',
            $row['breedtype'] ?? '',
            $row['milking_cows'] ?? 0,
            $row['non_milking_cows'] ?? 0,
            $row['no_heifers'] ?? 0,
            $row['male_calves'] ?? 0,
            $row['female_calves'] ?? 0,
            $row['milk_production'] ?? 0,
            $row['purpose_breeding'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "SELECT COUNT(*) 
                                    FROM l_milk t 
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
    FROM l_milk t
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
        SUM(t.milking_cows) as total_milking,
        SUM(CAST(t.milk_production AS DECIMAL(10,2))) as total_milk
    FROM l_milk t
    LEFT JOIN users u ON t.users_id = u.id
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'total_milking' => 0, 'total_milk' => 0];

// Woredas for current subcity
$woredas_q = mysqli_query($con, "SELECT id, woredaname FROM woreda WHERE sc_id = '$subcity_esc' ORDER BY woredaname");
$woredas = [];
if ($woredas_q) {
    while ($r = mysqli_fetch_assoc($woredas_q)) {
        $woredas[] = $r;
    }
}

// Structures for filter
$structs_q = mysqli_query($con, "SELECT DISTINCT t.structure 
                                 FROM l_milk t 
                                 LEFT JOIN users u ON t.users_id = u.id 
                                 WHERE (t.subcity_id = '$subcity_esc' OR u.workplace = '$subcity_esc') $type_clause 
                                   AND t.structure IS NOT NULL AND t.structure != '' 
                                 ORDER BY t.structure");
$structures = [];
if ($structs_q) {
    while ($s = mysqli_fetch_assoc($structs_q)) {
        $structures[] = $s['structure'];
    }
}

// Breed types for filter
$breeds_q = mysqli_query($con, "SELECT DISTINCT t.breedtype 
                                FROM l_milk t 
                                LEFT JOIN users u ON t.users_id = u.id 
                                WHERE (t.subcity_id = '$subcity_esc' OR u.workplace = '$subcity_esc') $type_clause 
                                  AND t.breedtype IS NOT NULL AND t.breedtype != '' 
                                ORDER BY t.breedtype");
$breed_types = [];
if ($breeds_q) {
    while ($b = mysqli_fetch_assoc($breeds_q)) {
        $breed_types[] = $b['breedtype'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ወተት መረጃ (Subcity) | FUADIMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background: var(--bg); color: var(--text); }

    /* Page card */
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
    table.modern { width:100%; border-collapse:collapse; white-space:nowrap; }
    table.modern thead th {
      background:#f8fafc; color:var(--muted); font-size:11.5px; font-weight:700;
      text-transform:uppercase; letter-spacing:.5px;
      padding:11px 14px; border-bottom:2px solid var(--border); white-space:nowrap;
    }
    table.modern tbody td { padding:10px 14px; font-size:12.5px; border-bottom:1px solid #f1f5f9; vertical-align:middle; color:var(--text); }
    table.modern tbody tr:hover { background:#f8fafc; }
    table.modern tbody tr:last-child td { border-bottom:none; }

    /* Badges */
    .badge-pill { display:inline-block; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; }
    .badge-subcity   { background:#ecfdf5; color:#065f46; font-weight:600; }
    .badge-woreda    { background:#f1f5f9; color:#475569; font-weight:600; }
    .badge-begil     { background:#e6f6f5; color:#008785; font-weight:700; }
    .badge-mahber    { background:#eff6ff; color:#2563eb; font-weight:700; }
    .badge-tekuam    { background:#faf5ff; color:#7c3aed; font-weight:700; }

    /* Numbers highlight */
    .num-box { font-weight:700; color:#0f766e; background:#f0fdfa; padding:2px 7px; border-radius:6px; display:inline-block; }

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
              <i class="fas fa-prescription-bottle mr-2" style="color:var(--brand);"></i>የወተት መረጃ (Milk Production &amp; Dairy)
            </h4>
            <small class="text-muted">LD Management &bull; Dairy Registry &bull; <?= htmlspecialchars($subcity_name) ?></small>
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
              <h2><i class="fas fa-cubes mr-2"></i>Milk &amp; Dairy Records (<?= htmlspecialchars($subcity_name) ?>)</h2>
              <p>Total <?= number_format($total_rows) ?> dairy records matching current criteria</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-list mr-1"></i><?= number_format((int)$stats['total']) ?> Records</span>
              <span class="stat-chip"><i class="fas fa-cow mr-1"></i><?= number_format((int)$stats['total_milking']) ?> Milking Cows</span>
              <span class="stat-chip"><i class="fas fa-tint mr-1"></i><?= number_format((float)$stats['total_milk'], 1) ?> L Milk</span>
            </div>
          </div>

          <!-- Toolbar: Search + Multi-Filters -->
          <form method="GET" action="L_viewmilkinfo.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search code, breed, purpose…" value="<?= htmlspecialchars($search) ?>">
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

              <!-- Breed Type Filter -->
              <?php if (!empty($breed_types)): ?>
                <select name="breedtype" onchange="document.getElementById('filterForm').submit()">
                  <option value="All">All Breed Types</option>
                  <?php foreach ($breed_types as $bt): ?>
                    <option value="<?= htmlspecialchars($bt) ?>" <?= $filter_breed === $bt ? 'selected' : '' ?>>
                      <?= htmlspecialchars($bt) ?>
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

              <?php if (!empty($search) || ($filter_woreda !== '' && $filter_woreda !== 'All') || ($filter_structure !== '' && $filter_structure !== 'All') || ($filter_breed !== '' && $filter_breed !== 'All')): ?>
                <a href="L_viewmilkinfo.php" class="btn-outline-brand">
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
                  <th>ስም ዝርዝር (Name / Entity)</th>
                  <th>ወረዳ</th>
                  <th>ብሎክ</th>
                  <th>ፆታ</th>
                  <th>ዕድሜ</th>
                  <th>ስልክ</th>
                  <th>አደረጃጀት</th>
                  <th>ዝርያ</th>
                  <th style="text-align:center;">የሚታለብ</th>
                  <th style="text-align:center;">የማይታለብ</th>
                  <th style="text-align:center;">ጊደር</th>
                  <th style="text-align:center;">ወንድ ጥጃ</th>
                  <th style="text-align:center;">ሴት ጥጃ</th>
                  <th style="text-align:center;">ወተት (ሊትር)</th>
                  <th>ዓላማ</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($records)): ?>
                  <tr>
                    <td colspan="16">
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
                      $owner = resolveOwnerDetails($con, $row['structure'], $row['registered_status'], $row['member_id']);
                      
                      $struct_class = 'badge-begil';
                      if ($row['structure'] === 'በተቋም') $struct_class = 'badge-tekuam';
                      elseif ($row['structure'] === 'በማህበር') $struct_class = 'badge-mahber';
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $row_num ?></td>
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
                          <?= htmlspecialchars($row['breedtype'] ?: '-') ?>
                        </span>
                      </td>
                      <td style="text-align:center;">
                        <span class="num-box"><?= (int)$row['milking_cows'] ?></span>
                      </td>
                      <td style="text-align:center; color:#64748b;"><?= (int)$row['non_milking_cows'] ?></td>
                      <td style="text-align:center; color:#64748b;"><?= (int)$row['no_heifers'] ?></td>
                      <td style="text-align:center; color:#64748b;"><?= (int)$row['male_calves'] ?></td>
                      <td style="text-align:center; color:#64748b;"><?= (int)$row['female_calves'] ?></td>
                      <td style="text-align:center;">
                        <span style="font-weight:700; color:#0284c7; background:#e0f2fe; padding:2px 8px; border-radius:6px;">
                          <?= htmlspecialchars($row['milk_production'] ?: '0') ?> L
                        </span>
                      </td>
                      <td style="color:#475569;"><?= htmlspecialchars($row['purpose_breeding'] ?: '-') ?></td>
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
