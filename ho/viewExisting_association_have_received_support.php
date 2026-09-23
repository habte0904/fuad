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

$page           = max(1, (int)($_GET['page'] ?? 1));
$search         = trim($_GET['search'] ?? '');
$filter_subcity = trim($_GET['subcity'] ?? '');
$filter_year    = trim($_GET['year'] ?? '');

$where_parts = ["1=1"];

if (!empty($filter_subcity) && $filter_subcity !== 'All') {
    $subcity_esc = mysqli_real_escape_string($con, $filter_subcity);
    $where_parts[] = "fa.work_subcity = '$subcity_esc'";
}

if (!empty($filter_year) && $filter_year !== 'All') {
    $year_esc = mysqli_real_escape_string($con, $filter_year);
    $where_parts[] = "t.support_year = '$year_esc'";
}

if (!empty($search)) {
    $s_esc = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(fa.association_name LIKE '%$s_esc%' OR fa.work_type LIKE '%$s_esc%' OR fa.work_field LIKE '%$s_esc%' OR fa.work_subcity LIKE '%$s_esc%' OR fa.work_woreda LIKE '%$s_esc%' OR t.support_year LIKE '%$s_esc%')";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, fa.association_name, fa.work_type, fa.work_field, fa.work_subcity, fa.work_woreda
        FROM association_recieved_support t
        LEFT JOIN farmer_association fa ON t.assoc_id = fa.id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=association_received_support_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Association Name', 'Work Type', 'Work Field', 'Subcity', 'Woreda', 'Support Year', 'Direct Money Given', 'Indirect Loan Given', 'Deposit Amount', 'Loan Repaid']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        fputcsv($out, [
            $n,
            $row['association_name'] ?? 'N/A',
            $row['work_type'] ?? 'N/A',
            $row['work_field'] ?? 'N/A',
            $row['work_subcity'] ?? 'N/A',
            $row['work_woreda'] ?? 'N/A',
            $row['support_year'] ?? '',
            $row['money_given_directly'] ?? '',
            $row['money_given_indirect'] ?? '',
            $row['amount_deposit'] ?? '',
            $row['repayment_loan'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM association_recieved_support t
    LEFT JOIN farmer_association fa ON t.assoc_id = fa.id
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*, fa.association_name, fa.work_type, fa.work_field, fa.work_subcity, fa.work_woreda
    FROM association_recieved_support t
    LEFT JOIN farmer_association fa ON t.assoc_id = fa.id
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");

// Distinct subcities & years for filter
$subcities_q = mysqli_query($con, "SELECT DISTINCT work_subcity FROM farmer_association WHERE work_subcity IS NOT NULL AND work_subcity != '' ORDER BY work_subcity ASC");
$subcities = [];
while ($sc = mysqli_fetch_assoc($subcities_q)) {
    $subcities[] = $sc['work_subcity'];
}

$years_q = mysqli_query($con, "SELECT DISTINCT support_year FROM association_recieved_support WHERE support_year IS NOT NULL AND support_year != '' ORDER BY support_year DESC");
$years = [];
while ($yr = mysqli_fetch_assoc($years_q)) {
    $years[] = $yr['support_year'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ድጋፍ ያገኙ ነባር ማህበራት መረጃ</title>

  <!-- Google Fonts & Icons -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary-color: #008785;
      --primary-dark: #005a58;
      --primary-gradient: linear-gradient(135deg, #008785 0%, #005a58 100%);
      --surface-bg: #f8fafc;
      --card-border: #e2e8f0;
      --text-main: #1e293b;
      --text-muted: #64748b;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif !important;
      background-color: #f1f5f9;
      color: var(--text-main);
    }

    .main-card {
      border: 1px solid var(--card-border);
      border-radius: 12px;
      box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05);
      overflow: hidden;
      background: #ffffff;
      margin-top: 1rem;
    }

    .card-header-custom {
      background: var(--primary-gradient);
      color: white;
      padding: 1.25rem 1.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .card-header-custom h3 {
      margin: 0;
      font-size: 1.25rem;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .filter-panel {
      background: #ffffff;
      padding: 1.25rem 1.5rem;
      border-bottom: 1px solid var(--card-border);
    }

    .search-input-group {
      position: relative;
    }

    .search-input-group i {
      position: absolute;
      left: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-muted);
    }

    .search-input-group input {
      padding-left: 2.5rem;
      border-radius: 8px;
      border: 1px solid #cbd5e1;
      height: 42px;
    }

    .custom-select-control {
      border-radius: 8px;
      border: 1px solid #cbd5e1;
      height: 42px;
    }

    .btn-export {
      background: rgba(255, 255, 255, 0.15);
      border: 1px solid rgba(255, 255, 255, 0.3);
      color: white;
      font-weight: 500;
      border-radius: 8px;
      padding: 0.5rem 1rem;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      text-decoration: none;
    }

    .btn-export:hover {
      background: white;
      color: var(--primary-color);
      text-decoration: none;
    }

    .table-modern {
      margin-bottom: 0;
      width: 100%;
    }

    .table-modern thead th {
      background: #f8fafc;
      color: #475569;
      font-size: 0.75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      border-bottom: 1px solid var(--card-border);
      padding: 0.75rem 0.6rem;
      vertical-align: middle;
      white-space: nowrap;
    }

    .table-modern tbody td {
      padding: 0.75rem 0.6rem;
      vertical-align: middle;
      font-size: 0.84rem;
      border-bottom: 1px solid #f1f5f9;
      white-space: nowrap;
    }

    .table-modern tbody tr:hover {
      background-color: #f8fafc;
    }

    .badge-pill-custom {
      font-weight: 500;
      font-size: 0.75rem;
      padding: 0.35em 0.75em;
      border-radius: 50rem;
    }

    .pagination-custom .page-link {
      color: var(--primary-color);
      border-radius: 6px;
      margin: 0 2px;
      border: 1px solid #e2e8f0;
      padding: 0.4rem 0.75rem;
      font-size: 0.85rem;
    }

    .pagination-custom .page-item.active .page-link {
      background-color: var(--primary-color);
      border-color: var(--primary-color);
      color: white;
    }

    .btn-file-action {
      background-color: #0284c7;
      color: white;
      border-radius: 6px;
      padding: 0.25rem 0.65rem;
      font-size: 0.75rem;
      font-weight: 600;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      transition: background-color 0.2s;
    }
    .btn-file-action:hover {
      background-color: #0369a1;
      color: white;
      text-decoration: none;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="index.php" class="nav-link">Mega Menu</a>
      </li>
    </ul>

    <ul class="navbar-nav ml-auto">
      <li class="nav-item">
        <a class="nav-link" data-widget="fullscreen" href="#" role="button">
          <i class="fas fa-expand-arrows-alt"></i>
        </a>
      </li>
      <li class="nav-item">
        <a href="logout.php" class="nav-link text-danger">
          <i class="fas fa-sign-out-alt"></i>
        </a>
      </li>
    </ul>
  </nav>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php")?>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0" style="font-weight: 700; color: #1e293b;">ድጋፍ ያገኙ ነባር ማህበራት መረጃ</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">ድጋፍ ያገኙ ነባር ማህበራት</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <div class="main-card">
          <!-- Card Header -->
          <div class="card-header-custom">
            <h3>
              <i class="fas fa-hand-holding-usd"></i>
              ድጋፍ ያገኙ ነባር ማህበራት (Supported Associations)
              <span class="badge badge-light ml-2 text-dark font-weight-bold">
                <?php echo number_format($total_rows); ?> Total
              </span>
            </h3>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="btn-export">
              <i class="fas fa-file-csv"></i> Export CSV
            </a>
          </div>

          <!-- Filter & Search Bar -->
          <div class="filter-panel">
            <form method="GET" id="filterForm" class="row align-items-center">
              <div class="col-md-4 mb-2 mb-md-0">
                <div class="search-input-group">
                  <i class="fas fa-search"></i>
                  <input type="text" name="search" id="searchInput" class="form-control" 
                         placeholder="Search association name, type, field, woreda..." 
                         value="<?php echo htmlspecialchars($search); ?>">
                </div>
              </div>

              <div class="col-md-3 mb-2 mb-md-0">
                <select name="subcity" class="form-control custom-select-control" onchange="this.form.submit()">
                  <option value="All">All Subcities</option>
                  <?php foreach ($subcities as $sc): ?>
                    <option value="<?php echo htmlspecialchars($sc); ?>" <?php if ($filter_subcity === $sc) echo 'selected'; ?>>
                      <?php echo htmlspecialchars($sc); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-3 mb-2 mb-md-0">
                <select name="year" class="form-control custom-select-control" onchange="this.form.submit()">
                  <option value="All">All Support Years</option>
                  <?php foreach ($years as $yr): ?>
                    <option value="<?php echo htmlspecialchars($yr); ?>" <?php if ($filter_year === $yr) echo 'selected'; ?>>
                      <?php echo htmlspecialchars($yr); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-2 text-right">
                <select name="per_page" class="form-control custom-select-control d-inline-block w-auto" onchange="this.form.submit()">
                  <option value="10" <?php if ($per_page == 10) echo 'selected'; ?>>10 / page</option>
                  <option value="25" <?php if ($per_page == 25) echo 'selected'; ?>>25 / page</option>
                  <option value="50" <?php if ($per_page == 50) echo 'selected'; ?>>50 / page</option>
                  <option value="100" <?php if ($per_page == 100) echo 'selected'; ?>>100 / page</option>
                </select>
              </div>
            </form>
          </div>

          <!-- Table Content -->
          <div class="table-responsive">
            <table class="table table-modern">
              <thead>
                <tr>
                  <th>#</th>
                  <th>የማህበሩ ስም</th>
                  <th>ዘርፍ</th>
                  <th>መስክ</th>
                  <th>ክ/ከተማ</th>
                  <th>ወረዳ</th>
                  <th>ድጋፍ የተደረገበት ዓ.ም</th>
                  <th>በቀጥታ ድጋፍ (ብር)</th>
                  <th>በተዘዋዋሪ ብድር (ብር)</th>
                  <th>የተቆጠበ ብር</th>
                  <th>የተመለሰ መጠን</th>
                  <th>ምርመራ</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($query) > 0) {
                    $cnt = $offset + 1;
                    while ($row = mysqli_fetch_assoc($query)) {
                ?>
                  <tr>
                    <td><strong><?php echo $cnt++; ?></strong></td>
                    <td><strong><?php echo htmlentities($row['association_name'] ?? 'N/A'); ?></strong></td>
                    <td><?php echo htmlentities($row['work_type'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlentities($row['work_field'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlentities($row['work_subcity'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlentities($row['work_woreda'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlentities($row['support_year'] ?? '-'); ?></td>
                    <td><?php echo !empty($row['money_given_directly']) ? number_format((float)$row['money_given_directly'], 2) : '-'; ?></td>
                    <td><?php echo !empty($row['money_given_indirect']) ? number_format((float)$row['money_given_indirect'], 2) : '-'; ?></td>
                    <td><?php echo !empty($row['amount_deposit']) ? number_format((float)$row['amount_deposit'], 2) : '-'; ?></td>
                    <td><?php echo !empty($row['repayment_loan']) ? number_format((float)$row['repayment_loan'], 2) : '-'; ?></td>
                    <td>
                      <a href="regAssociationReceivedSupportFile.php?cid=<?php echo htmlentities($row['id']); ?>" class="btn-file-action">
                        <i class="fas fa-file-alt"></i> File
                      </a>
                    </td>
                  </tr>
                <?php
                    }
                } else {
                ?>
                  <tr>
                    <td colspan="12" class="text-center py-4 text-muted">
                      <i class="fas fa-inbox fa-3x mb-2 d-block"></i>
                      No records found matching your filters.
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination Footer -->
          <?php if ($total_pages > 1): ?>
          <div class="card-footer bg-white border-top py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
              <small class="text-muted">
                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $per_page, $total_rows); ?> of <?php echo $total_rows; ?> entries
              </small>
              <ul class="pagination pagination-custom mb-0">
                <li class="page-item <?php if ($page <= 1) echo 'disabled'; ?>">
                  <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">&laquo;</a>
                </li>
                <li class="page-item <?php if ($page <= 1) echo 'disabled'; ?>">
                  <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">&lsaquo;</a>
                </li>

                <?php
                $start = max(1, $page - 2);
                $end   = min($total_pages, $page + 2);
                for ($p = $start; $p <= $end; $p++):
                ?>
                  <li class="page-item <?php if ($p == $page) echo 'active'; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $p])); ?>">
                      <?php echo $p; ?>
                    </a>
                  </li>
                <?php endfor; ?>

                <li class="page-item <?php if ($page >= $total_pages) echo 'disabled'; ?>">
                  <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">&rsaquo;</a>
                </li>
                <li class="page-item <?php if ($page >= $total_pages) echo 'disabled'; ?>">
                  <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>">&raquo;</a>
                </li>
              </ul>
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
<script src="../dist/js/adminlte.min.js"></script>
<script>
  let timeout = null;
  document.getElementById('searchInput').addEventListener('input', function () {
    clearTimeout(timeout);
    timeout = setTimeout(function () {
      document.getElementById('filterForm').submit();
    }, 400);
  });
</script>
</body>
</html>