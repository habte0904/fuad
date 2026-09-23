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

$page   = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$filter_gender = trim($_GET['gender'] ?? '');

// Build WHERE
$where_parts = ["f.subcity_id = '$subcity_esc'"];
if (!empty($search)) {
    $se = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(f.fullname LIKE '%$se%' OR f.relationship LIKE '%$se%' OR f.residential_address LIKE '%$se%')";
}
if (!empty($filter_gender) && $filter_gender !== 'All') {
    $ge = mysqli_real_escape_string($con, $filter_gender);
    $where_parts[] = "f.gender = '$ge'";
}
$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// ─── CSV Export ─────────────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $eq = mysqli_query($con, "SELECT f.*, s.subcityname, w.woredaname, fd.reg_code_no as farmer_code
        FROM farmerfamilydb f
        LEFT JOIN subcity s ON s.id = f.subcity_id
        LEFT JOIN woreda w ON w.id = f.woreda_id
        LEFT JOIN farmersdb fd ON fd.id = f.farmers_id
        $where_sql ORDER BY f.id DESC");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=family_data_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#','Subcity','Woreda','Farmer Code','Family Name','Relationship','Gender','Age','Education','Address','Able to Work','Disability','Have Work','Work Type','Job Status']);
    $n = 0;
    while ($row = mysqli_fetch_assoc($eq)) {
        $n++;
        $age = $row['birth_date'] ? (date('Y') - date('Y', strtotime($row['birth_date']))) : '';
        fputcsv($out, [$n, $row['subcityname'], $row['woredaname'], $row['farmer_code'], $row['fullname'], $row['relationship'], $row['gender'], $age, $row['education_level'], $row['residential_address'], $row['able_to_work'], $row['disabilities'], $row['have_work'], $row['work_type'], $row['job_current_status']]);
    }
    fclose($out); exit;
}

// ─── Count & Pagination ──────────────────────────────────────────────────────
$count_result = mysqli_query($con, "SELECT COUNT(*) FROM farmerfamilydb f $where_sql");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Stats ───────────────────────────────────────────────────────────────────
$stats_q = mysqli_query($con, "SELECT COUNT(*) as total,
    SUM(CASE WHEN f.gender='male' THEN 1 ELSE 0 END) as males,
    SUM(CASE WHEN f.gender='female' THEN 1 ELSE 0 END) as females
    FROM farmerfamilydb f $where_sql");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total'=>0,'males'=>0,'females'=>0];

// ─── Fetch Data ───────────────────────────────────────────────────────────────
$rows = [];
$q = mysqli_query($con, "SELECT f.*, s.subcityname, w.woredaname, fd.reg_code_no as farmer_code
    FROM farmerfamilydb f
    LEFT JOIN subcity s ON s.id = f.subcity_id
    LEFT JOIN woreda w ON w.id = f.woreda_id
    LEFT JOIN farmersdb fd ON fd.id = f.farmers_id
    $where_sql ORDER BY f.id DESC LIMIT $per_page OFFSET $offset");
if ($q) { while ($r = mysqli_fetch_assoc($q)) $rows[] = $r; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Farmer Family Data (Subcity) | FUADIMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
  <style>
    :root { --brand:#008785; --brand-dark:#006866; --brand-light:#e6f6f5; --text:#0f172a; --muted:#64748b; --border:#e2e8f0; --bg:#f8fafc; }
    body { font-family:'Plus Jakarta Sans',sans-serif !important; background:var(--bg); color:var(--text); }
    .page-card { background:#fff; border-radius:14px; border:1px solid var(--border); box-shadow:0 4px 6px -1px rgba(0,0,0,.05),0 2px 4px -1px rgba(0,0,0,.03); margin-bottom:2rem; overflow:hidden; }
    .page-card .card-header-custom { background:linear-gradient(135deg,#008785 0%,#005a58 100%); padding:1.25rem 1.5rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
    .page-card .card-header-custom h2 { color:#fff; margin:0; font-size:1.25rem; font-weight:700; letter-spacing:-.02em; }
    .page-card .card-header-custom p  { color:#c7eeec; margin:0; font-size:.825rem; }
    .stat-chip { background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.2); backdrop-filter:blur(10px); border-radius:20px; padding:5px 14px; color:#fff; font-size:.825rem; font-weight:600; white-space:nowrap; }
    .toolbar { padding:1rem 1.5rem; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; flex-wrap:wrap; background:#fff; }
    .toolbar input[type=text], .toolbar select { border:1px solid var(--border); border-radius:8px; padding:8px 12px; font-size:13px; background:#fff; color:var(--text); outline:none; transition:all .2s; }
    .toolbar input[type=text]:focus, .toolbar select:focus { border-color:var(--brand); box-shadow:0 0 0 3px rgba(0,135,133,.15); }
    .search-wrap { position:relative; flex:1; min-width:200px; }
    .search-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:14px; }
    .search-wrap input { padding-left:36px; width:100%; }
    .btn-brand { background:var(--brand); color:#fff; border:none; border-radius:8px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:background .2s; display:inline-flex; align-items:center; gap:6px; text-decoration:none !important; }
    .btn-brand:hover { background:var(--brand-dark); color:#fff; }
    .btn-outline-brand { background:#fff; color:var(--brand); border:1.5px solid var(--brand); border-radius:8px; padding:7px 16px; font-size:13px; font-weight:600; cursor:pointer; transition:all .2s; text-decoration:none !important; display:inline-flex; align-items:center; gap:6px; }
    .btn-outline-brand:hover { background:var(--brand-light); color:var(--brand-dark); }
    .btn-export { background:#0284c7; color:#fff; border:none; border-radius:8px; padding:8px 14px; font-size:13px; font-weight:600; text-decoration:none !important; display:inline-flex; align-items:center; gap:6px; transition:all .2s; }
    .btn-export:hover { background:#0369a1; color:#fff; }
    .table-wrap { overflow-x:auto; }
    table.modern { width:100%; border-collapse:collapse; font-size:13px; text-align:left; }
    table.modern thead th { background:#f8fafc; color:#475569; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; padding:12px 14px; border-bottom:2px solid var(--border); white-space:nowrap; }
    table.modern tbody td { padding:10px 14px; font-size:13px; border-bottom:1px solid var(--border); vertical-align:middle; color:var(--text); white-space:nowrap; }
    table.modern tbody tr:hover { background:#f1f5f9; }
    .badge-pill { display:inline-block; padding:4px 10px; border-radius:12px; font-size:11px; font-weight:700; text-transform:uppercase; }
    .badge-male { background:#e0f2fe; color:#0369a1; }
    .badge-female { background:#fce7f3; color:#be185d; }
    .badge-subcity { background:#ecfdf5; color:#065f46; font-weight:600; }
    .badge-woreda { background:#f1f5f9; color:#475569; font-weight:600; border:1px solid #cbd5e1; }
    .badge-yes { background:#dcfce7; color:#15803d; font-weight:700; }
    .badge-no  { background:#fee2e2; color:#b91c1c; font-weight:700; }
    .pagination-wrap { padding:1rem 1.5rem; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; background:#fff; }
    .pagination-info { font-size:13px; color:var(--muted); }
    .pagination-nav { display:flex; gap:4px; align-items:center; flex-wrap:wrap; }
    .pag-btn { display:inline-flex; align-items:center; justify-content:center; min-width:34px; height:34px; padding:0 10px; border-radius:6px; border:1px solid var(--border); background:#fff; font-size:12px; font-weight:600; color:var(--text); text-decoration:none !important; transition:all .2s; }
    .pag-btn:hover:not(.disabled) { border-color:var(--brand); color:var(--brand); background:rgba(0,135,133,.04); }
    .pag-btn.active { background:var(--brand); color:#fff; border-color:var(--brand); }
    .pag-btn.disabled { opacity:.4; pointer-events:none; }
    .no-results { text-align:center; padding:3rem 1rem; color:var(--muted); }
    .no-results i { font-size:48px; margin-bottom:1rem; color:#cbd5e1; }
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
              <i class="fas fa-users mr-2" style="color:var(--brand);"></i>Farmer Family Data (<?= htmlspecialchars($subcity_name) ?> Subcity)
            </h4>
            <small class="text-muted">DFR Management &bull; Farmer Family Registry &bull; <?= htmlspecialchars($subcity_name) ?></small>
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

          <!-- Card Header -->
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-users mr-2"></i>Registered Family Members (<?= htmlspecialchars($subcity_name) ?>)</h2>
              <p>Total <?= number_format($total_rows) ?> family members matching current filter</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-users mr-1"></i><?= number_format((int)$stats['total']) ?> Total</span>
              <span class="stat-chip"><i class="fas fa-male mr-1"></i><?= number_format((int)$stats['males']) ?> Male</span>
              <span class="stat-chip"><i class="fas fa-female mr-1"></i><?= number_format((int)$stats['females']) ?> Female</span>
            </div>
          </div>

          <!-- Toolbar -->
          <form method="GET" action="viewFarmerFamilyAll.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search name, relationship, address…" value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="gender" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Genders</option>
                <option value="male"   <?= strtolower($filter_gender)==='male'   ? 'selected':'' ?>>Male</option>
                <option value="female" <?= strtolower($filter_gender)==='female' ? 'selected':'' ?>>Female</option>
              </select>
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach ([10,25,50,100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page==$pp?'selected':'' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-brand"><i class="fas fa-search"></i> Search</button>
              <?php if (!empty($search) || ($filter_gender!=='' && $filter_gender!=='All')): ?>
                <a href="viewFarmerFamilyAll.php" class="btn-outline-brand"><i class="fas fa-times"></i> Clear</a>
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
                  <th>Farmer Code</th>
                  <th>Family Name</th>
                  <th>Relationship</th>
                  <th>Gender</th>
                  <th>Age</th>
                  <th>Education</th>
                  <th>Address</th>
                  <th>Able to Work</th>
                  <th>Disability</th>
                  <th>Have Work</th>
                  <th>Work Type</th>
                  <th>Job Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($rows)): ?>
                  <tr><td colspan="15">
                    <div class="no-results">
                      <i class="fas fa-search d-block"></i>
                      <p>No family members found<?= !empty($search) ? ' for "'.htmlspecialchars($search).'"' : '' ?></p>
                    </div>
                  </td></tr>
                <?php else: ?>
                  <?php $rn = $offset; foreach ($rows as $row): $rn++;
                    $gender_val = strtolower($row['gender'] ?? '');
                    $age = $row['birth_date'] ? (date('Y') - date('Y', strtotime($row['birth_date']))) : '-';
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                      <td><span class="badge-pill badge-subcity"><?= htmlspecialchars($row['subcityname'] ?? $subcity_name) ?></span></td>
                      <td><span class="badge-pill badge-woreda"><?= htmlspecialchars($row['woredaname'] ? 'Woreda '.$row['woredaname'] : 'N/A') ?></span></td>
                      <td><code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:11px;color:#475569;"><?= htmlspecialchars($row['farmer_code'] ?: '-') ?></code></td>
                      <td><div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($row['fullname']) ?></div></td>
                      <td><?= htmlspecialchars($row['relationship']) ?></td>
                      <td><span class="badge-pill <?= $gender_val==='female'?'badge-female':'badge-male' ?>"><?= ucfirst($gender_val ?: '-') ?></span></td>
                      <td><?= $age ?></td>
                      <td><?= htmlspecialchars($row['education_level'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['residential_address'] ?? '-') ?></td>
                      <td><?php $atw=strtolower($row['able_to_work']??''); ?>
                        <span class="badge-pill <?= $atw==='yes'||$atw==='able'?'badge-yes':'badge-no' ?>"><?= htmlspecialchars($row['able_to_work']??'-') ?></span>
                      </td>
                      <td><?= htmlspecialchars($row['disabilities'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['have_work'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['work_type'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['job_current_status'] ?? '-') ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div class="pagination-wrap">
            <div class="pagination-info">
              Showing <strong><?= $total_rows > 0 ? ($offset+1) : 0 ?>–<?= min($offset+$per_page,$total_rows) ?></strong>
              of <strong><?= number_format($total_rows) ?></strong> family members
            </div>
            <div class="pagination-nav">
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>1])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>"><i class="fas fa-angle-double-left"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>max(1,$page-1)])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>"><i class="fas fa-angle-left"></i></a>
              <?php for ($p=max(1,$page-2); $p<=min($total_pages,$page+2); $p++): ?>
                <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>" class="pag-btn <?= $p==$page?'active':'' ?>"><?= $p ?></a>
              <?php endfor; ?>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>min($total_pages,$page+1)])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>"><i class="fas fa-angle-right"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>$total_pages])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>"><i class="fas fa-angle-double-right"></i></a>
            </div>
          </div>

        </div><!-- /.page-card -->
      </div>
    </div>
  </div>

  <?php include("includes/footer.php"); ?>
</div><!-- ./wrapper -->

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
</body>
</html>