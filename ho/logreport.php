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

$page          = max(1, (int)($_GET['page'] ?? 1));
$search        = trim($_GET['search'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_period = trim($_GET['period'] ?? '');

// Build WHERE clause
$where_parts = [];

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(u.firstname LIKE '%$search_escaped%' OR u.lastname LIKE '%$search_escaped%' OR ul.username LIKE '%$search_escaped%' OR ul.userip LIKE '%$search_escaped%')";
}

if ($filter_status !== '' && $filter_status !== 'All') {
    $status_esc = mysqli_real_escape_string($con, $filter_status);
    $where_parts[] = "ul.status = '$status_esc'";
}

if ($filter_period === 'today') {
    $where_parts[] = "DATE(ul.login_time) = CURDATE()";
} elseif ($filter_period === 'week') {
    $where_parts[] = "ul.login_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($filter_period === 'month') {
    $where_parts[] = "MONTH(ul.login_time) = MONTH(CURRENT_DATE()) AND YEAR(ul.login_time) = YEAR(CURRENT_DATE())";
}

$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT ul.id, u.firstname, u.lastname, ul.username, ul.userip, ul.status, ul.login_time, ul.logout
        FROM userlog ul
        LEFT JOIN users u ON u.id = ul.uid
        $where_sql
        ORDER BY ul.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=user_logs_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM for Excel
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Full Name', 'Username / Account', 'User IP', 'Status', 'Login Time', 'Logout Time']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $fullname = trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''));
        if (empty($fullname)) $fullname = 'Unknown User';
        $status_text = ($row['status'] == '1') ? 'Success' : 'Failed';
        fputcsv($out, [
            $n,
            $fullname,
            $row['username'],
            $row['userip'],
            $status_text,
            $row['login_time'] ? date('M d, Y h:i A', strtotime($row['login_time'])) : '-',
            $row['logout'] ? date('M d, Y h:i A', strtotime($row['logout'])) : '-'
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM userlog ul
    LEFT JOIN users u ON u.id = ul.uid
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Fetch Logs with User Info ──────────────────────────────────────────────
$logs = [];
$q = mysqli_query($con, "
    SELECT ul.*, u.firstname, u.lastname
    FROM userlog ul
    LEFT JOIN users u ON u.id = ul.uid
    $where_sql
    ORDER BY ul.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $logs[] = $row;
    }
}

// ─── Stats for Summary Chips ────────────────────────────────────────────────
$stats_q = mysqli_query($con, "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN ul.status = '1' THEN 1 ELSE 0 END) as successful,
        SUM(CASE WHEN ul.status = '0' THEN 1 ELSE 0 END) as failed
    FROM userlog ul
    LEFT JOIN users u ON u.id = ul.uid
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'successful' => 0, 'failed' => 0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>User Activity Logs | FUADIMS</title>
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
    .search-wrap { position:relative; flex:1; min-width:180px; max-width:300px; }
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

    /* Badges & User avatar */
    .badge-pill { display:inline-block; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; }
    .badge-success { background:#dcfce7; color:#15803d; }
    .badge-failed  { background:#fee2e2; color:#b91c1c; }

    .user-avatar-placeholder { width:32px; height:32px; border-radius:50%;
                               background:var(--brand-light); color:var(--brand);
                               display:inline-flex; align-items:center; justify-content:center;
                               font-weight:700; font-size:12.5px; }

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
              <i class="fas fa-history mr-2" style="color:var(--brand);"></i>User Activity Logs
            </h4>
            <small class="text-muted">Track and audit user login sessions and activities</small>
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
              <h2><i class="fas fa-user-clock mr-2"></i>Access & Security Log</h2>
              <p>Total <?= number_format($total_rows) ?> log events recorded</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-clipboard-list mr-1"></i><?= number_format((int)$stats['total']) ?> Total</span>
              <span class="stat-chip"><i class="fas fa-check-circle mr-1"></i><?= number_format((int)$stats['successful']) ?> Success</span>
              <span class="stat-chip"><i class="fas fa-exclamation-triangle mr-1"></i><?= number_format((int)$stats['failed']) ?> Failed</span>
            </div>
          </div>

          <!-- Toolbar: Search + Filters -->
          <form method="GET" action="logreport.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search name, username, IP…" value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Status Filter -->
              <select name="status" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Statuses</option>
                <option value="1" <?= $filter_status === '1' ? 'selected' : '' ?>>Success (1)</option>
                <option value="0" <?= $filter_status === '0' ? 'selected' : '' ?>>Failed (0)</option>
              </select>

              <!-- Date Period Filter -->
              <select name="period" onchange="document.getElementById('filterForm').submit()">
                <option value="">All Time</option>
                <option value="today" <?= $filter_period === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="week"  <?= $filter_period === 'week' ? 'selected' : '' ?>>Last 7 Days</option>
                <option value="month" <?= $filter_period === 'month' ? 'selected' : '' ?>>This Month</option>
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

              <?php if (!empty($search) || ($filter_status !== '' && $filter_status !== 'All') || !empty($filter_period)): ?>
                <a href="logreport.php" class="btn-outline-brand">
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
                  <th>User</th>
                  <th>Username / Account</th>
                  <th>User IP</th>
                  <th>Status</th>
                  <th>Login Time</th>
                  <th>Logout Time</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($logs)): ?>
                  <tr>
                    <td colspan="7">
                      <div class="no-results">
                        <i class="fas fa-search d-block"></i>
                        <p>No log records found<?= !empty($search) ? ' for "'.htmlspecialchars($search).'"' : '' ?></p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                    $row_num = $offset; 
                    foreach ($logs as $row): 
                      $row_num++;
                      $fullname = trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''));
                      if (empty($fullname)) $fullname = 'Unknown / Guest';
                      $first_letter = strtoupper(substr($fullname, 0, 1));
                      $is_success = ($row['status'] == '1');
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $row_num ?></td>
                      <td>
                        <div class="d-flex align-items-center" style="gap:9px;">
                          <div class="user-avatar-placeholder">
                            <?= $first_letter ?>
                          </div>
                          <div>
                            <div style="font-weight:600; font-size:13.5px; color:#0f172a;">
                              <?= htmlspecialchars($fullname) ?>
                            </div>
                            <?php if (!empty($row['uid'])): ?>
                              <div style="font-size:11px; color:#94a3b8;">
                                UID: <?= htmlspecialchars($row['uid']) ?>
                              </div>
                            <?php endif; ?>
                          </div>
                        </div>
                      </td>
                      <td style="font-size:13px; color:#334155;">
                        <?= htmlspecialchars($row['username'] ?: '-') ?>
                      </td>
                      <td>
                        <code style="background:#f1f5f9; padding:2px 7px; border-radius:5px; font-size:12px; color:#475569;">
                          <?= htmlspecialchars($row['userip'] ?: '-') ?>
                        </code>
                      </td>
                      <td>
                        <span class="badge-pill <?= $is_success ? 'badge-success' : 'badge-failed' ?>">
                          <?= $is_success ? '<i class="fas fa-check-circle mr-1"></i>Success' : '<i class="fas fa-times-circle mr-1"></i>Failed' ?>
                        </span>
                      </td>
                      <td style="font-size:12.5px; color:#334155; white-space:nowrap;">
                        <?php if (!empty($row['login_time'])): ?>
                          <i class="far fa-clock text-muted mr-1"></i>
                          <?= date('M d, Y h:i:s A', strtotime($row['login_time'])) ?>
                        <?php else: ?>
                          -
                        <?php endif; ?>
                      </td>
                      <td style="font-size:12.5px; color:#64748b; white-space:nowrap;">
                        <?php if (!empty($row['logout']) && $row['logout'] !== '0000-00-00 00:00:00'): ?>
                          <i class="far fa-clock text-muted mr-1"></i>
                          <?= date('M d, Y h:i:s A', strtotime($row['logout'])) ?>
                        <?php else: ?>
                          <span class="text-muted">-</span>
                        <?php endif; ?>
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
