<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page            = max(1, (int)($_GET['page'] ?? 1));
$search          = trim($_GET['search'] ?? '');
$filter_subcity  = trim($_GET['subcity'] ?? '');
$filter_gender   = trim($_GET['gender'] ?? '');
$filter_able     = trim($_GET['able_to_work'] ?? '');
$filter_disab    = trim($_GET['disability'] ?? '');
$filter_year     = trim($_GET['reg_year'] ?? '');

// Build WHERE clause
$where_parts = [];

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(f.fullname LIKE '%$search_escaped%' OR f.reg_code_no LIKE '%$search_escaped%' OR f.p_phone_no LIKE '%$search_escaped%' OR f.p_special_place LIKE '%$search_escaped%')";
}

if (!empty($filter_subcity) && $filter_subcity !== 'All') {
    $subcity_esc = mysqli_real_escape_string($con, $filter_subcity);
    $where_parts[] = "f.subcity_id = '$subcity_esc'";
}

if (!empty($filter_gender) && $filter_gender !== 'All') {
    $gender_esc = mysqli_real_escape_string($con, $filter_gender);
    $where_parts[] = "f.gender = '$gender_esc'";
}

if (!empty($filter_able) && $filter_able !== 'All') {
    $able_esc = mysqli_real_escape_string($con, $filter_able);
    $where_parts[] = "f.able_to_work = '$able_esc'";
}

if (!empty($filter_disab) && $filter_disab !== 'All') {
    $disab_esc = mysqli_real_escape_string($con, $filter_disab);
    $where_parts[] = "f.disability = '$disab_esc'";
}

if (!empty($filter_year) && $filter_year !== 'All') {
    $year_esc = mysqli_real_escape_string($con, $filter_year);
    $where_parts[] = "f.reg_year = '$year_esc'";
}

$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT f.id, s.subcityname, f.reg_code_no, f.fullname, f.gender, f.birth_date, f.education_level, f.able_to_work, f.disability, f.reg_year, f.p_phone_no
        FROM farmersdb f
        LEFT JOIN subcity s ON s.id = f.subcity_id
        $where_sql
        ORDER BY f.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=farmers_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM for Excel
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Reg Code', 'Full Name', 'Phone', 'Gender', 'Age', 'Education Level', 'Ability To Work', 'Disability', 'Registration Year']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $age = '-';
        if (!empty($row['birth_date']) && strtotime($row['birth_date'])) {
            $age = date('Y') - date('Y', strtotime($row['birth_date']));
        }
        $disab = ($row['disability'] === 'Yes') ? 'Disability' : 'Non disability';
        fputcsv($out, [
            $n,
            $row['subcityname'] ?? 'N/A',
            $row['reg_code_no'],
            $row['fullname'],
            $row['p_phone_no'] ?? '',
            ucfirst($row['gender'] ?? ''),
            $age,
            $row['education_level'],
            ucfirst($row['able_to_work'] ?? ''),
            $disab,
            $row['reg_year'] ?? ''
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

// ─── Fetch Farmers with Subcity ─────────────────────────────────────────────
$farmers = [];
$q = mysqli_query($con, "
    SELECT f.*, s.subcityname
    FROM farmersdb f
    LEFT JOIN subcity s ON s.id = f.subcity_id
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
        SUM(CASE WHEN gender='male' THEN 1 ELSE 0 END) as males,
        SUM(CASE WHEN gender='female' THEN 1 ELSE 0 END) as females,
        SUM(CASE WHEN able_to_work='able to work' THEN 1 ELSE 0 END) as able_count,
        SUM(CASE WHEN disability='Yes' THEN 1 ELSE 0 END) as disabled_count
    FROM farmersdb f
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: [
    'total' => 0, 'males' => 0, 'females' => 0, 'able_count' => 0, 'disabled_count' => 0
];

// Subcities list for filter
$subcities_q = mysqli_query($con, "SELECT id, subcityname FROM subcity ORDER BY subcityname");
$subcities = [];
while ($r = mysqli_fetch_assoc($subcities_q)) {
    $subcities[] = $r;
}

// Distinct Years for filter
$years_q = mysqli_query($con, "SELECT DISTINCT reg_year FROM farmersdb WHERE reg_year IS NOT NULL AND reg_year != '' ORDER BY reg_year DESC");
$reg_years = [];
while ($yr = mysqli_fetch_assoc($years_q)) {
    $reg_years[] = $yr['reg_year'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Farmers Directory & Report | FUADIMS</title>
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
    .badge-able     { background:#dcfce7; color:#15803d; }
    .badge-unable   { background:#fef3c7; color:#b45309; }
    .badge-disab    { background:#fee2e2; color:#b91c1c; }
    .badge-nodisab  { background:#f1f5f9; color:#475569; }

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
              <i class="fas fa-tractor mr-2" style="color:var(--brand);"></i>Farmers Directory & Report
            </h4>
            <small class="text-muted">Browse, filter, and export farmer records</small>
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
              <h2><i class="fas fa-seedling mr-2"></i>Farmers Registry</h2>
              <p>Total <?= number_format($total_rows) ?> farmers matching current filter</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-users mr-1"></i><?= number_format((int)$stats['total']) ?> Total</span>
              <span class="stat-chip"><i class="fas fa-male mr-1"></i><?= number_format((int)$stats['males']) ?> Male</span>
              <span class="stat-chip"><i class="fas fa-female mr-1"></i><?= number_format((int)$stats['females']) ?> Female</span>
              <span class="stat-chip"><i class="fas fa-briefcase mr-1"></i><?= number_format((int)$stats['able_count']) ?> Able</span>
              <span class="stat-chip"><i class="fas fa-wheelchair mr-1"></i><?= number_format((int)$stats['disabled_count']) ?> Disability</span>
            </div>
          </div>

          <!-- Toolbar: Search + Multi-Filters -->
          <form method="GET" action="reportFarmers.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search name, code, phone…" value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Subcity Filter -->
              <select name="subcity" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Subcities</option>
                <?php foreach ($subcities as $sb): ?>
                  <option value="<?= $sb['id'] ?>" <?= $filter_subcity == $sb['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sb['subcityname']) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <!-- Gender Filter -->
              <select name="gender" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Genders</option>
                <option value="male" <?= $filter_gender === 'male' ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= $filter_gender === 'female' ? 'selected' : '' ?>>Female</option>
              </select>

              <!-- Ability to Work Filter -->
              <select name="able_to_work" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Ability</option>
                <option value="able to work" <?= $filter_able === 'able to work' ? 'selected' : '' ?>>Able to work</option>
                <option value="unable to work" <?= $filter_able === 'unable to work' ? 'selected' : '' ?>>Unable to work</option>
              </select>

              <!-- Disability Filter -->
              <select name="disability" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Disability</option>
                <option value="Yes" <?= $filter_disab === 'Yes' ? 'selected' : '' ?>>Disability</option>
                <option value="No" <?= $filter_disab === 'No' ? 'selected' : '' ?>>Non-disability</option>
              </select>

              <!-- Reg Year Filter -->
              <select name="reg_year" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Reg Years</option>
                <?php foreach ($reg_years as $yr): ?>
                  <option value="<?= htmlspecialchars($yr) ?>" <?= $filter_year === $yr ? 'selected' : '' ?>>
                    <?= htmlspecialchars($yr) ?>
                  </option>
                <?php endforeach; ?>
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

              <?php if (!empty($search) || ($filter_subcity !== '' && $filter_subcity !== 'All') || ($filter_gender !== '' && $filter_gender !== 'All') || ($filter_able !== '' && $filter_able !== 'All') || ($filter_disab !== '' && $filter_disab !== 'All') || ($filter_year !== '' && $filter_year !== 'All')): ?>
                <a href="reportFarmers.php" class="btn-outline-brand">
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
                  <th>Reg Code</th>
                  <th>Full Name</th>
                  <th>Gender</th>
                  <th>Age</th>
                  <th>Education</th>
                  <th>Ability to Work</th>
                  <th>Disability</th>
                  <th>Reg Year</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($farmers)): ?>
                  <tr>
                    <td colspan="10">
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
                      $age = '-';
                      if (!empty($row['birth_date']) && strtotime($row['birth_date'])) {
                          $age = date('Y') - date('Y', strtotime($row['birth_date']));
                      }
                      $gender_val = strtolower($row['gender'] ?? '');
                      $gender_badge = ($gender_val === 'female') ? 'badge-female' : 'badge-male';
                      $able_val = strtolower($row['able_to_work'] ?? '');
                      $able_badge = ($able_val === 'able to work') ? 'badge-able' : 'badge-unable';
                      $disab_val = $row['disability'] ?? 'No';
                      $is_disab = ($disab_val === 'Yes');
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $row_num ?></td>
                      <td>
                        <span style="font-weight:600; color:#0f766e;">
                          <?= htmlspecialchars($row['subcityname'] ?: 'N/A') ?>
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
                        <?php if (!empty($row['p_phone_no'])): ?>
                          <div style="font-size:11.5px; color:#94a3b8;">
                            <i class="fas fa-phone mr-1"></i><?= htmlspecialchars($row['p_phone_no']) ?>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="badge-pill <?= $gender_badge ?>">
                          <?= htmlspecialchars(ucfirst($row['gender'] ?? '-')) ?>
                        </span>
                      </td>
                      <td style="font-weight:600;"><?= $age ?></td>
                      <td style="font-size:12.5px; color:#475569;">
                        <?= htmlspecialchars($row['education_level'] ?: '-') ?>
                      </td>
                      <td>
                        <span class="badge-pill <?= $able_badge ?>">
                          <?= htmlspecialchars(ucfirst($row['able_to_work'] ?: '-')) ?>
                        </span>
                      </td>
                      <td>
                        <span class="badge-pill <?= $is_disab ? 'badge-disab' : 'badge-nodisab' ?>">
                          <?= $is_disab ? 'Disability' : 'Non disability' ?>
                        </span>
                      </td>
                      <td>
                        <span style="font-weight:600; color:#334155;">
                          <?= htmlspecialchars($row['reg_year'] ?: '-') ?>
                        </span>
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