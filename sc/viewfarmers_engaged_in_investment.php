<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['scadmin']) || empty($uid)) { header('location:../index.php'); exit; }

// Get user's subcity
$subcity_id = ''; $subcity_name = 'Subcity';
$uq = mysqli_query($con, "SELECT u.workplace, s.subcityname FROM users u LEFT JOIN subcity s ON s.id = u.workplace WHERE u.id = '$uid' LIMIT 1");
if ($uq && ($ud = mysqli_fetch_assoc($uq))) {
    $subcity_id   = $ud['workplace']    ?? '';
    $subcity_name = $ud['subcityname']  ?? 'Subcity';
}
$subcity_esc = mysqli_real_escape_string($con, $subcity_id);

// Pagination & search
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;
$page   = max(1, (int)($_GET['page']   ?? 1));
$search = trim($_GET['search'] ?? '');

// Build WHERE
$wp = ["f.subcity_id = '$subcity_esc'"];
if (!empty($search)) {
    $se = mysqli_real_escape_string($con, $search);
    $wp[] = "(fd.fullname LIKE '%$se%' OR ff.fullname LIKE '%$se%' OR f.sector_engaged_in LIKE '%$se%' OR f.phone LIKE '%$se%')";
}
$where_sql = 'WHERE ' . implode(' AND ', $wp);

// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $eq = mysqli_query($con, "SELECT f.*, fd.fullname AS fd_name, fd.gender AS fd_gender, ff.fullname AS ff_name, ff.gender AS ff_gender, s.subcityname, w.woredaname
        FROM farmers_engaged_in_investment f
        LEFT JOIN farmersdb fd ON f.registered_status = 'አርሶ አደር' AND fd.id = f.family_id
        LEFT JOIN farmerfamilydb ff ON f.registered_status != 'አርሶ አደር' AND ff.id = f.family_id
        LEFT JOIN subcity s ON s.id = f.subcity_id
        LEFT JOIN woreda w ON w.id = f.woreda_id
        $where_sql ORDER BY f.id DESC");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=farmers_investment_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, ['#', 'ስም', 'ሁኔታ', 'ፆታ', 'ክ/ከተማ', 'ወረዳ', 'ዘርፍ', 'ዓ.ም', 'መሬት', 'ካርታ', 'ካፒታል', 'ስልክ', 'ሁኔታ']);
    $n = 0;
    while ($row = mysqli_fetch_assoc($eq)) {
        $n++;
        $name   = $row['registered_status'] === 'አርሶ አደር' ? $row['fd_name']   : $row['ff_name'];
        $gender = $row['registered_status'] === 'አርሶ አደር' ? $row['fd_gender'] : $row['ff_gender'];
        fputcsv($out, [
            $n, $name, $row['registered_status'], $gender, $row['subcityname'], $row['woredaname'],
            $row['sector_engaged_in'], $row['year_started_work'], $row['land_area'],
            $row['with_map'], $row['registered_capital'], $row['phone'], $row['investment_status']
        ]);
    }
    fclose($out);
    exit;
}

// Count
$cr = mysqli_query($con, "SELECT COUNT(*) FROM farmers_engaged_in_investment f
    LEFT JOIN farmersdb fd ON f.registered_status = 'አርሶ አደር' AND fd.id = f.family_id
    LEFT JOIN farmerfamilydb ff ON f.registered_status != 'አርሶ አደር' AND ff.id = f.family_id
    $where_sql");
$total_rows  = (int)mysqli_fetch_row($cr)[0];
$total_pages = max(1, ceil($total_rows / $per_page));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * $per_page;

// Sector summary
$sector_map = [];
$sq = mysqli_query($con, "SELECT sector_engaged_in, COUNT(*) as cnt FROM farmers_engaged_in_investment WHERE subcity_id = '$subcity_esc' GROUP BY sector_engaged_in ORDER BY cnt DESC LIMIT 5");
if ($sq) { while ($sr = mysqli_fetch_assoc($sq)) $sector_map[$sr['sector_engaged_in']] = (int)$sr['cnt']; }

// Fetch rows
$rows = [];
$q = mysqli_query($con, "SELECT f.*, fd.fullname AS fd_name, fd.gender AS fd_gender, ff.fullname AS ff_name, ff.gender AS ff_gender, s.subcityname, w.woredaname
    FROM farmers_engaged_in_investment f
    LEFT JOIN farmersdb fd ON f.registered_status = 'አርሶ አደር' AND fd.id = f.family_id
    LEFT JOIN farmerfamilydb ff ON f.registered_status != 'አርሶ አደር' AND ff.id = f.family_id
    LEFT JOIN subcity s ON s.id = f.subcity_id
    LEFT JOIN woreda w ON w.id = f.woreda_id
    $where_sql ORDER BY f.id DESC LIMIT $per_page OFFSET $offset");
if ($q) { while ($r = mysqli_fetch_assoc($q)) $rows[] = $r; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Farmers Engaged in Investment | FUADIMS</title>
  <meta name="description" content="Farmers engaged in investment registry for <?= htmlspecialchars($subcity_name) ?> subcity - FUADIMS">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
  <style>
    :root{--brand:#008785;--brand-dark:#006866;--brand-light:#e6f6f5;--text:#0f172a;--muted:#64748b;--border:#e2e8f0;--bg:#f8fafc;}
    body{font-family:'Plus Jakarta Sans',sans-serif !important;background:var(--bg);color:var(--text);}
    .page-card{background:#fff;border-radius:14px;border:1px solid var(--border);box-shadow:0 4px 6px -1px rgba(0,0,0,.05);margin-bottom:2rem;overflow:hidden;}
    .card-header-custom{background:linear-gradient(135deg,#008785 0%,#005a58 100%);padding:1.25rem 1.5rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;}
    .card-header-custom h2{color:#fff;margin:0;font-size:1.25rem;font-weight:700;}
    .card-header-custom p{color:#c7eeec;margin:0;font-size:.825rem;}
    .stat-chip{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:20px;padding:5px 14px;color:#fff;font-size:.825rem;font-weight:600;white-space:nowrap;}
    .toolbar{padding:1rem 1.5rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#fff;}
    .toolbar input[type=text],.toolbar select{border:1px solid var(--border);border-radius:8px;padding:8px 12px;font-size:13px;background:#fff;color:var(--text);outline:none;transition:all .2s;}
    .toolbar input[type=text]:focus,.toolbar select:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(0,135,133,.15);}
    .search-wrap{position:relative;flex:1;min-width:200px;}
    .search-wrap i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:14px;}
    .search-wrap input{padding-left:36px;width:100%;}
    .btn-brand{background:var(--brand);color:#fff;border:none;border-radius:8px;padding:8px 18px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none !important;transition:background .2s;}
    .btn-brand:hover{background:var(--brand-dark);color:#fff;}
    .btn-outline-brand{background:#fff;color:var(--brand);border:1.5px solid var(--brand);border-radius:8px;padding:7px 16px;font-size:13px;font-weight:600;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;}
    .btn-outline-brand:hover{background:var(--brand-light);color:var(--brand-dark);}
    .btn-export{background:#0284c7;color:#fff;border:none;border-radius:8px;padding:8px 14px;font-size:13px;font-weight:600;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;transition:all .2s;}
    .btn-export:hover{background:#0369a1;color:#fff;}
    .btn-tbl-action{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;border:none;cursor:pointer;transition:all .2s;text-decoration:none !important;font-size:13px;}
    .btn-tbl-action.files{background:#f3e8ff;color:#7e22ce;}
    .btn-tbl-action:hover{opacity:.85;transform:translateY(-1px);}
    .table-wrap{overflow-x:auto;}
    table.modern{width:100%;border-collapse:collapse;font-size:13px;text-align:left;}
    table.modern thead th{background:#f8fafc;color:#475569;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;padding:12px 14px;border-bottom:2px solid var(--border);white-space:nowrap;}
    table.modern tbody td{padding:10px 14px;border-bottom:1px solid var(--border);vertical-align:middle;color:var(--text);white-space:nowrap;}
    table.modern tbody tr:hover{background:#f0fdfa;}
    .badge-pill{display:inline-block;padding:4px 10px;border-radius:12px;font-size:11px;font-weight:700;}
    .badge-male{background:#e0f2fe;color:#0369a1;}
    .badge-female{background:#fce7f3;color:#be185d;}
    .badge-status{background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;}
    .badge-active{background:#dcfce7;color:#15803d;}
    .badge-inactive{background:#fee2e2;color:#b91c1c;}
    .pagination-wrap{padding:1rem 1.5rem;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;background:#fff;}
    .pagination-info{font-size:13px;color:var(--muted);}
    .pagination-nav{display:flex;gap:4px;align-items:center;}
    .pag-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border-radius:6px;border:1px solid var(--border);background:#fff;font-size:12px;font-weight:600;color:var(--text);text-decoration:none !important;transition:all .2s;}
    .pag-btn:hover:not(.disabled){border-color:var(--brand);color:var(--brand);}
    .pag-btn.active{background:var(--brand);color:#fff;border-color:var(--brand);}
    .pag-btn.disabled{opacity:.4;pointer-events:none;}
    .no-results{text-align:center;padding:3rem 1rem;color:var(--muted);}
    .no-results i{font-size:48px;margin-bottom:1rem;color:#cbd5e1;}
    .sector-chips{display:flex;gap:8px;flex-wrap:wrap;padding:.75rem 1.5rem;background:#f8fafc;border-bottom:1px solid var(--border);font-size:12px;align-items:center;}
    .sector-chip{background:var(--brand-light);color:var(--brand-dark);padding:3px 10px;border-radius:12px;font-weight:600;font-size:11px;}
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
              <i class="fas fa-seedling mr-2" style="color:#008785;"></i>Farmers Engaged in Investment
              <span style="color:var(--muted);font-weight:500;font-size:.95rem;">(<?= htmlspecialchars($subcity_name) ?> Subcity)</span>
            </h4>
            <small class="text-muted">FUADIMS &bull; Investment Registry &bull; <?= htmlspecialchars($subcity_name) ?></small>
          </div>
          <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn-export" id="exportCsvBtn">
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
              <h2><i class="fas fa-seedling mr-2"></i>Investment Registry (<?= htmlspecialchars($subcity_name) ?>)</h2>
              <p>Total <?= number_format($total_rows) ?> records matching current filter</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-users mr-1"></i><?= number_format($total_rows) ?> Farmers</span>
              <?php if (!empty($sector_map)):
                $top = array_key_first($sector_map); ?>
                <span class="stat-chip"><i class="fas fa-briefcase mr-1"></i><?= htmlspecialchars($top) ?>: <?= $sector_map[$top] ?></span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Top Sectors -->
          <?php if (!empty($sector_map)): ?>
          <div class="sector-chips">
            <span style="color:var(--muted);font-weight:600;font-size:11px;">TOP SECTORS:</span>
            <?php foreach ($sector_map as $sn => $sc): ?>
              <span class="sector-chip"><?= htmlspecialchars($sn) ?> (<?= $sc ?>)</span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <!-- Search toolbar -->
          <form method="GET" action="viewfarmers_engaged_in_investment.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search name, sector, phone…" value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach ([10, 25, 50, 100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page == $pp ? 'selected' : '' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-brand"><i class="fas fa-search"></i> Search</button>
              <?php if (!empty($search)): ?>
                <a href="viewfarmers_engaged_in_investment.php" class="btn-outline-brand"><i class="fas fa-times"></i> Clear</a>
              <?php endif; ?>
              <input type="hidden" name="page" value="1">
            </div>
          </form>

          <!-- Table -->
          <div class="table-wrap">
            <table class="modern" id="investmentTable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>ስም ዝርዝር</th>
                  <th>ሁኔታ</th>
                  <th>ፆታ</th>
                  <th>ክ/ከተማ</th>
                  <th>ወረዳ</th>
                  <th>የተሰማሩበት ዘርፍ</th>
                  <th>ወደ ስራ የገቡበት ዓ.ም</th>
                  <th>የመሬት ስፋት</th>
                  <th>የመሬት ካርታ</th>
                  <th>ያስመዘገቡት ካፒታል</th>
                  <th>ስልክ</th>
                  <th>የኢንቨስትመንት ሁኔታ</th>
                  <th style="text-align:center;">ምርመራ</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($rows)): ?>
                  <tr><td colspan="14">
                    <div class="no-results">
                      <i class="fas fa-seedling d-block"></i>
                      <p>No investment records found<?= !empty($search) ? ' for "<strong>' . htmlspecialchars($search) . '</strong>"' : '' ?></p>
                      <?php if (!empty($search)): ?>
                        <a href="viewfarmers_engaged_in_investment.php" class="btn-outline-brand"><i class="fas fa-times mr-1"></i>Clear Filter</a>
                      <?php endif; ?>
                    </div>
                  </td></tr>
                <?php else:
                  $rn = $offset;
                  foreach ($rows as $row):
                    $rn++;
                    $status = $row['registered_status'] ?? '';
                    if ($status === 'አርሶ አደር') {
                        $fname  = $row['fd_name']   ?? '-';
                        $gender = $row['fd_gender'] ?? '';
                    } else {
                        $fname  = $row['ff_name']   ?? '-';
                        $gender = $row['ff_gender'] ?? '';
                    }
                    $gender_lc    = strtolower($gender);
                    $inv_status   = $row['investment_status'] ?? '';
                    $inv_status_lc = strtolower($inv_status);
                    $subcity_name_row = $row['subcityname'] ?? '-';
                    $woreda_name_row  = $row['woredaname']  ?? '-';
                ?>
                  <tr>
                    <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                    <td><div style="font-weight:600;"><?= htmlspecialchars($fname) ?></div></td>
                    <td><span class="badge-pill badge-status"><?= htmlspecialchars($status) ?></span></td>
                    <td><span class="badge-pill <?= $gender_lc === 'female' ? 'badge-female' : 'badge-male' ?>"><?= ucfirst($gender_lc ?: '-') ?></span></td>
                    <td><?= htmlspecialchars($subcity_name_row) ?></td>
                    <td><?= htmlspecialchars($woreda_name_row) ?></td>
                    <td>
                      <span style="background:var(--brand-light);padding:2px 8px;border-radius:6px;font-size:11px;color:var(--brand-dark);font-weight:600;">
                        <?= htmlspecialchars($row['sector_engaged_in'] ?? '-') ?>
                      </span>
                    </td>
                    <td><?= htmlspecialchars($row['year_started_work'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['land_area'] ?? '-') ?></td>
                    <td>
                      <?php if (!empty($row['with_map'])): ?>
                        <span class="badge-pill badge-active"><i class="fas fa-check-circle mr-1"></i><?= htmlspecialchars($row['with_map']) ?></span>
                      <?php else: ?>
                        <span style="color:var(--muted);">-</span>
                      <?php endif; ?>
                    </td>
                    <td><strong><?= htmlspecialchars($row['registered_capital'] ?? '-') ?></strong></td>
                    <td><?= htmlspecialchars($row['phone'] ?? '-') ?></td>
                    <td>
                      <?php
                        $ibadge = 'badge-status';
                        if (stripos($inv_status_lc, 'active') !== false || stripos($inv_status_lc, 'ንቁ') !== false) $ibadge = 'badge-active';
                        elseif (stripos($inv_status_lc, 'inactive') !== false || stripos($inv_status_lc, 'ንቁ ያልሆ') !== false) $ibadge = 'badge-inactive';
                      ?>
                      <span class="badge-pill <?= $ibadge ?>"><?= htmlspecialchars($inv_status ?: '-') ?></span>
                    </td>
                    <td style="text-align:center;">
                      <a href="regFarmerInvestmentFile.php?cid=<?= (int)$row['id'] ?>" class="btn-tbl-action files" title="View Files">
                        <i class="fas fa-folder"></i>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div class="pagination-wrap">
            <div class="pagination-info">
              Showing <strong><?= $total_rows > 0 ? ($offset + 1) : 0 ?>–<?= min($offset + $per_page, $total_rows) ?></strong>
              of <strong><?= number_format($total_rows) ?></strong> records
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
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script src="../assets/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
<script>
$(function(){
  // Allow Enter key in search box
  $('#searchInput').on('keydown', function(e){
    if(e.key === 'Enter'){ $('#filterForm').submit(); }
  });
});
</script>
</body>
</html>