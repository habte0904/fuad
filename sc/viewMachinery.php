<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

if (strlen($_SESSION['scadmin']) == 0) {
    header('location:../index.php');
    exit;
}

$uid = $_SESSION['id'];

// Get user's assigned subcity
$st = mysqli_query($con, "SELECT workplace FROM users WHERE id='$uid'");
$ns = mysqli_fetch_array($st);
$subcity = $ns['workplace'];
$subcity_esc = mysqli_real_escape_string($con, $subcity);

// Subcity display name
$subcity_name = 'Subcity';
$sc_q = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id = '$subcity_esc'");
if ($sc_q && $sc_r = mysqli_fetch_assoc($sc_q)) {
    $subcity_name = $sc_r['subcityname'];
}

// ─── Filters & Search ──────────────────────────────────────────────────────────
$search   = trim($_GET['search'] ?? '');
$per_page = (int)($_GET['per_page'] ?? 25);
if (!in_array($per_page, [10, 25, 50, 100])) {
    $per_page = 25;
}
$page = max(1, (int)($_GET['page'] ?? 1));

$where_parts = ["m.subcity_id = '$subcity_esc'"];

if ($search !== '') {
    $s_esc = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(
        m.code LIKE '%$s_esc%' 
        OR fa.association_name LIKE '%$s_esc%' 
        OR fa.work_type LIKE '%$s_esc%' 
        OR fa.work_field LIKE '%$s_esc%' 
        OR m.machine_type LIKE '%$s_esc%' 
        OR m.direct_support LIKE '%$s_esc%'
        OR m.reason LIKE '%$s_esc%'
    )";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT m.*, fa.association_name, fa.work_type, fa.work_field, fa.work_subcity, fa.work_woreda,
               sc.subcityname, w.woredaname
        FROM machinery m
        LEFT JOIN farmer_association fa ON fa.id = m.assoc_id
        LEFT JOIN subcity sc ON sc.id = m.subcity_id
        LEFT JOIN woreda w ON w.id = m.woreda_id
        $where_sql
        ORDER BY m.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=machinery_data_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, [
        '#', 'Code', 'Association', 'Work Type', 'Work Field', 'Subcity', 'Woreda',
        'Direct Support', 'Revolving Credit', 'Machines Purchased', 'Machine Type',
        'Repaid Loan', 'Complete Repayment Loan', 'Extension Services', 'Market Linkages', 'Reason'
    ]);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        fputcsv($out, [
            $n,
            $row['code'],
            $row['association_name'] ?? 'N/A',
            $row['work_type'] ?? 'N/A',
            $row['work_field'] ?? 'N/A',
            $row['subcityname'] ?? $row['work_subcity'] ?? $subcity_name,
            $row['woredaname'] ? 'Woreda ' . $row['woredaname'] : ($row['work_woreda'] ?? 'N/A'),
            $row['direct_support'] ?? '',
            $row['revolve_credit'] ?? '',
            $row['machine_purchase'] ?? '',
            $row['machine_type'] ?? '',
            $row['repaid_loan'] ?? '',
            $row['c_repay_loan'] ?? '',
            $row['r_extension_service'] ?? '',
            $row['market_linkages'] ?? '',
            $row['reason'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM machinery m
    LEFT JOIN farmer_association fa ON fa.id = m.assoc_id
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Fetch Data ─────────────────────────────────────────────────────────────
$rows = [];
$q = mysqli_query($con, "
    SELECT m.*, fa.association_name, fa.work_type, fa.work_field, fa.work_subcity, fa.work_woreda,
           sc.subcityname, w.woredaname
    FROM machinery m
    LEFT JOIN farmer_association fa ON fa.id = m.assoc_id
    LEFT JOIN subcity sc ON sc.id = m.subcity_id
    LEFT JOIN woreda w ON w.id = m.woreda_id
    $where_sql
    ORDER BY m.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) {
    while ($r = mysqli_fetch_assoc($q)) {
        $rows[] = $r;
    }
}

// ─── Stats ──────────────────────────────────────────────────────────────────
$stats_q = mysqli_query($con, "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN m.machine_purchase > 0 THEN CAST(m.machine_purchase AS UNSIGNED) ELSE 0 END) as total_machines,
        SUM(CASE WHEN m.revolve_credit > 0 THEN CAST(m.revolve_credit AS DECIMAL(15,2)) ELSE 0 END) as total_credit
    FROM machinery m
    LEFT JOIN farmer_association fa ON fa.id = m.assoc_id
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'total_machines' => 0, 'total_credit' => 0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Machinery Information | FUADIMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">

  <style>
    :root {
      --brand: #008785;
      --brand-dark: #006866;
      --brand-light: #e6f6f5;
      --text: #0f172a;
      --muted: #64748b;
      --border: #e2e8f0;
      --bg: #f8fafc;
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background: var(--bg); color: var(--text); }

    .page-card { 
      background: #fff; 
      border-radius: 14px; 
      border: 1px solid var(--border);
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03); 
      margin-bottom: 2rem; 
      overflow: hidden; 
    }
    .card-header-custom {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      padding: 1.25rem 1.5rem; 
      display: flex; 
      align-items: center; 
      justify-content: space-between; 
      flex-wrap: wrap; 
      gap: 12px;
    }
    .card-header-custom h2 { color:#fff; margin:0; font-size:1.25rem; font-weight:700; letter-spacing: -0.02em; }
    .card-header-custom p  { color:#c7eeec; margin:0; font-size:0.825rem; opacity: 0.9; }

    .stat-chip { 
      background: rgba(255, 255, 255, 0.15); 
      border: 1px solid rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(10px);
      border-radius: 20px; 
      padding: 5px 14px; 
      color: #fff;
      font-size: 0.825rem; 
      font-weight: 600; 
      white-space: nowrap; 
    }

    .toolbar { 
      padding: 1rem 1.5rem; 
      border-bottom: 1px solid var(--border);
      display: flex; 
      align-items: center; 
      gap: 10px; 
      flex-wrap: wrap; 
      background: #ffffff; 
    }
    .toolbar input[type=text], .toolbar select {
      border: 1px solid var(--border); 
      border-radius: 8px; 
      padding: 8px 12px;
      font-size: 13px; 
      background: #fff; 
      color: var(--text); 
      outline: none;
      transition: all 0.2s;
    }
    .toolbar input[type=text]:focus, .toolbar select:focus { 
      border-color: var(--brand); 
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
    }
    .search-wrap { position: relative; flex: 1; min-width: 200px; }
    .search-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 14px; }
    .search-wrap input { padding-left: 36px; width: 100%; }

    .btn-brand { 
      background: var(--brand); 
      color: #fff; 
      border: none; 
      border-radius: 8px; 
      padding: 8px 18px; 
      font-size: 13px; 
      font-weight: 600; 
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      text-decoration: none !important;
      transition: background 0.2s, transform 0.1s;
    }
    .btn-brand:hover { background: var(--brand-dark); color: #fff; }
    .btn-outline-brand {
      background: #fff;
      color: var(--brand);
      border: 1.5px solid var(--brand);
      border-radius: 8px;
      padding: 7px 16px;
      font-size: 13px;
      font-weight: 600;
      text-decoration: none !important;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.2s;
    }
    .btn-outline-brand:hover { background: var(--brand-light); color: var(--brand-dark); }
    .btn-export {
      background: #0284c7;
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: 8px 14px;
      font-size: 13px;
      font-weight: 600;
      text-decoration: none !important;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.2s;
    }
    .btn-export:hover { background: #0369a1; color: #fff; }

    .btn-tbl-action {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      transition: all 0.2s;
      text-decoration: none !important;
      font-size: 13px;
    }
    .btn-tbl-action.files { background: #f3e8ff; color: #7e22ce; }
    .btn-tbl-action:hover { opacity: 0.85; transform: translateY(-1px); }

    .table-wrap { overflow-x: auto; }
    table.modern { width: 100%; border-collapse: collapse; font-size: 13px; text-align: left; }
    table.modern thead th {
      background: #f8fafc;
      color: #475569;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      padding: 12px 14px;
      border-bottom: 2px solid var(--border);
      white-space: nowrap;
    }
    table.modern tbody td {
      padding: 10px 14px;
      border-bottom: 1px solid var(--border);
      vertical-align: middle;
      color: var(--text);
      white-space: nowrap;
    }
    table.modern tbody tr:hover { background: #f0fdfa; }

    .badge-pill { display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; }
    .badge-machinery { background: var(--brand-light); color: var(--brand-dark); }
    .badge-neutral { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }

    .pagination-wrap { 
      padding: 1rem 1.5rem; 
      border-top: 1px solid var(--border);
      display: flex; 
      align-items: center; 
      justify-content: space-between; 
      flex-wrap: wrap; 
      gap: 12px; 
      background: #fff; 
    }
    .pagination-info { font-size: 13px; color: var(--muted); }
    .pagination-nav { display: flex; gap: 4px; align-items: center; }
    .pag-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 34px;
      height: 34px;
      padding: 0 10px;
      border-radius: 6px;
      border: 1px solid var(--border);
      background: #fff;
      font-size: 12px;
      font-weight: 600;
      color: var(--text);
      text-decoration: none !important;
      transition: all 0.2s;
    }
    .pag-btn:hover:not(.disabled) { border-color: var(--brand); color: var(--brand); }
    .pag-btn.active { background: var(--brand); color: #fff; border-color: var(--brand); }
    .pag-btn.disabled { opacity: 0.4; pointer-events: none; }

    .no-results { text-align: center; padding: 3rem 1rem; color: var(--muted); }
    .no-results i { font-size: 48px; margin-bottom: 1rem; color: #cbd5e1; }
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
              <i class="fas fa-cogs mr-2" style="color:#008785;"></i>Machinery Information (<?= htmlspecialchars($subcity_name) ?> Subcity)
            </h4>
            <small class="text-muted">DFR Management &bull; Machinery Registry &bull; <?= htmlspecialchars($subcity_name) ?></small>
          </div>
          <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn-export">
            <i class="fas fa-file-csv"></i> Export CSV
          </a>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
        <div class="page-card">
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-cogs mr-2"></i>Machinery Information Data</h2>
              <p>Total <?= number_format($total_rows) ?> records matching current filter</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-cogs mr-1"></i><?= number_format((int)$stats['total']) ?> Records</span>
              <span class="stat-chip"><i class="fas fa-tools mr-1"></i><?= number_format((int)$stats['total_machines']) ?> Machines</span>
              <span class="stat-chip"><i class="fas fa-coins mr-1"></i>ETB <?= number_format((float)$stats['total_credit'], 2) ?> Credit</span>
            </div>
          </div>

          <form method="GET" action="viewMachinery.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Search code, association, machine type, direct support…" value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach([10, 25, 50, 100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page == $pp ? 'selected' : '' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-brand"><i class="fas fa-filter mr-1"></i>Filter</button>
              <?php if($search !== ''): ?>
                <a href="viewMachinery.php" class="btn-outline-brand"><i class="fas fa-times mr-1"></i>Reset</a>
              <?php endif; ?>
            </div>
          </form>

          <div class="table-wrap">
            <table class="modern">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Code</th>
                  <th>Association</th>
                  <th>Work Type</th>
                  <th>Work Field</th>
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Direct Support</th>
                  <th>Revolving Credit</th>
                  <th>Machines Purchased</th>
                  <th>Machine Type</th>
                  <th>Repaid Loan</th>
                  <th>Complete Repayment</th>
                  <th>Extension Services</th>
                  <th>Market Linkages</th>
                  <th>Reason</th>
                  <th>File</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($rows)): ?>
                  <tr><td colspan="17"><div class="no-results"><i class="fas fa-cogs d-block"></i><p>No machinery records found</p></div></td></tr>
                <?php else: ?>
                  <?php $rn = $offset; foreach($rows as $row): $rn++; ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                      <td><code style="background:var(--brand-light);padding:2px 6px;border-radius:4px;font-size:11px;color:var(--brand-dark);font-weight:700;"><?= htmlspecialchars($row['code'] ?? '-') ?></code></td>
                      <td><div style="font-weight:600;"><?= htmlspecialchars($row['association_name'] ?? '-') ?></div></td>
                      <td><?= htmlspecialchars($row['work_type'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['work_field'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['subcityname'] ?? $row['work_subcity'] ?? $subcity_name) ?></td>
                      <td><?= htmlspecialchars($row['woredaname'] ? 'Woreda ' . $row['woredaname'] : ($row['work_woreda'] ?: '-')) ?></td>
                      <td><span class="badge-pill badge-machinery"><?= htmlspecialchars($row['direct_support'] ?? '-') ?></span></td>
                      <td><strong><?= htmlspecialchars($row['revolve_credit'] ?? '-') ?></strong></td>
                      <td><?= htmlspecialchars($row['machine_purchase'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['machine_type'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['repaid_loan'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['c_repay_loan'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['r_extension_service'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($row['market_linkages'] ?? '-') ?></td>
                      <td><span class="text-muted" style="max-width:180px;display:inline-block;overflow:hidden;text-overflow:ellipsis;vertical-align:bottom;" title="<?= htmlspecialchars($row['reason'] ?? '') ?>"><?= htmlspecialchars($row['reason'] ?: '-') ?></span></td>
                      <td>
                        <a href="regMachineryFile.php?cid=<?= htmlspecialchars($row['id']) ?>" class="btn-tbl-action files" title="View Files">
                          <i class="fas fa-file-alt"></i>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="pagination-wrap">
            <div class="pagination-info">
              Showing <?= $total_rows > 0 ? $offset + 1 : 0 ?> to <?= min($offset + $per_page, $total_rows) ?> of <?= number_format($total_rows) ?> records
            </div>
            <div class="pagination-nav">
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="pag-btn <?= $page <= 1 ? 'disabled' : '' ?>" title="First Page">
                <i class="fas fa-angle-double-left"></i>
              </a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page - 1)])) ?>" class="pag-btn <?= $page <= 1 ? 'disabled' : '' ?>" title="Previous Page">
                <i class="fas fa-angle-left"></i>
              </a>
              <?php
                $start_p = max(1, $page - 2);
                $end_p   = min($total_pages, $page + 2);
                for ($p = $start_p; $p <= $end_p; $p++):
              ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>" class="pag-btn <?= $p == $page ? 'active' : '' ?>">
                  <?= $p ?>
                </a>
              <?php endfor; ?>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => min($total_pages, $page + 1)])) ?>" class="pag-btn <?= $page >= $total_pages ? 'disabled' : '' ?>" title="Next Page">
                <i class="fas fa-angle-right"></i>
              </a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="pag-btn <?= $page >= $total_pages ? 'disabled' : '' ?>" title="Last Page">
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