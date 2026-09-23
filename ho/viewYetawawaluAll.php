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
$filter_status  = trim($_GET['status'] ?? '');

$where_parts = ["1=1"];

if (!empty($filter_subcity) && $filter_subcity !== 'All') {
    $subcity_esc = mysqli_real_escape_string($con, $filter_subcity);
    $where_parts[] = "t.SUBCITY_ID = '$subcity_esc'";
}

if (!empty($filter_status) && $filter_status !== 'All') {
    $stat_esc = mysqli_real_escape_string($con, $filter_status);
    $where_parts[] = "t.registered_status = '$stat_esc'";
}

if (!empty($search)) {
    $s_esc = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(t.family_member_id LIKE '%$s_esc%' OR cl.SEQUENCE_NUMBER LIKE '%$s_esc%' OR cl.HOUSE_NUMBER LIKE '%$s_esc%' OR cl.BUILDING_NAME LIKE '%$s_esc%' OR cl.SITE_NAME LIKE '%$s_esc%')";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

function getYetawawaluMemberDetails($con, $row) {
    $farmers_id = $row['family_member_id'];
    $status     = $row['registered_status'];
    $fullname = ""; $gender = ""; $reg_code_no = ""; $relationship = "";

    if ($status == "አርሶ አደር") {
        $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT fullname, gender, reg_code_no FROM farmersdb WHERE reg_code_no = '$farmers_id'"));
        if ($w) {
            $fullname = $w['fullname']; $gender = $w['gender']; $reg_code_no = $w['reg_code_no'];
            $relationship = "Household";
        }
    } elseif ($status == "የአርሶ አደር ቤተሰብ") {
        $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT fullname, gender, reg_code_no, relationship FROM farmerfamilydb WHERE reg_code_no = '$farmers_id'"));
        if ($w) {
            $fullname = $w['fullname']; $gender = $w['gender']; $reg_code_no = $w['reg_code_no'];
            $relationship = $w['relationship'];
        }
    }

    return [
        'fullname' => $fullname ?: $farmers_id,
        'gender' => $gender ?: '-',
        'reg_code_no' => $reg_code_no ?: $farmers_id,
        'relationship' => $relationship ?: '-'
    ];
}

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, s.subcityname, w.woredaname,
               cl.SEQUENCE_NUMBER, cl.SPECIAL_TREATMENT, cl.HOUSE_TYPE, cl.HOUSE_NUMBER, cl.FLOOR_NUMBER, cl.BUILDING_NAME, cl.SITE_NAME
        FROM yetewawalu t
        LEFT JOIN subcity s ON t.SUBCITY_ID = s.id
        LEFT JOIN woreda w ON t.woreda_id = w.id
        LEFT JOIN condominium_lot cl ON cl.FARMER_ID = t.family_member_id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=yetewawalu_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Woreda', 'Sequence Number', 'Farmer Code', 'Family Full Name', 'Gender', 'Relationship Type', 'Special Treatment', 'House Type', 'House Number', 'Floor Number', 'Building Name', 'Site Name']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $m = getYetawawaluMemberDetails($con, $row);
        fputcsv($out, [
            $n,
            $row['subcityname'] ?? 'N/A',
            $row['woredaname'] ?? 'N/A',
            $row['SEQUENCE_NUMBER'] ?? '',
            $m['reg_code_no'],
            $m['fullname'],
            $m['gender'],
            $m['relationship'],
            $row['SPECIAL_TREATMENT'] ?? '',
            $row['HOUSE_TYPE'] ?? '',
            $row['HOUSE_NUMBER'] ?? '',
            $row['FLOOR_NUMBER'] ?? '',
            $row['BUILDING_NAME'] ?? '',
            $row['SITE_NAME'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM yetewawalu t
    LEFT JOIN condominium_lot cl ON cl.FARMER_ID = t.family_member_id
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*, s.subcityname, w.woredaname,
           cl.SEQUENCE_NUMBER, cl.SPECIAL_TREATMENT, cl.HOUSE_TYPE, cl.HOUSE_NUMBER, cl.FLOOR_NUMBER, cl.BUILDING_NAME, cl.SITE_NAME
    FROM yetewawalu t
    LEFT JOIN subcity s ON t.SUBCITY_ID = s.id
    LEFT JOIN woreda w ON t.woreda_id = w.id
    LEFT JOIN condominium_lot cl ON cl.FARMER_ID = t.family_member_id
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");

$subcities_q = mysqli_query($con, "SELECT id, subcityname FROM subcity ORDER BY subcityname ASC");
$subcities = [];
while ($sc = mysqli_fetch_assoc($subcities_q)) {
    $subcities[$sc['id']] = $sc['subcityname'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>የተዋዋሉ Data</title>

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

    .badge-pill-cyan {
      background-color: #e0f2fe;
      color: #0369a1;
    }

    .badge-pill-primary {
      background-color: #e0e7ff;
      color: #4338ca;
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
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#">
          <i class="flag-icon flag-icon-us"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right p-0">
          <a href="viewYetawawaluAll.php" class="dropdown-item active">
            <i class="flag-icon flag-icon-us mr-2"></i> English
          </a>
          <a href="amhviewYetawawaluAll.php" class="dropdown-item">
            <i class="flag-icon flag-icon-et mr-2"></i> Amharic
          </a>
        </div>
      </li>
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
            <h1 class="m-0" style="font-weight: 700; color: #1e293b;">የተዋዋሉ Data</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item active">የተዋዋሉ Data</li>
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
              <i class="fas fa-file-contract"></i>
              የተዋዋሉ (Contract Agreements)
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
                         placeholder="Search code, seq, house, building, site..." 
                         value="<?php echo htmlspecialchars($search); ?>">
                </div>
              </div>

              <div class="col-md-3 mb-2 mb-md-0">
                <select name="subcity" class="form-control custom-select-control" onchange="this.form.submit()">
                  <option value="All">All Subcities</option>
                  <?php foreach ($subcities as $id => $name): ?>
                    <option value="<?php echo $id; ?>" <?php if ($filter_subcity == $id) echo 'selected'; ?>>
                      <?php echo htmlspecialchars($name); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-3 mb-2 mb-md-0">
                <select name="status" class="form-control custom-select-control" onchange="this.form.submit()">
                  <option value="All">All Statuses</option>
                  <option value="አርሶ አደር" <?php if ($filter_status === 'አርሶ አደር') echo 'selected'; ?>>አርሶ አደር</option>
                  <option value="የአርሶ አደር ቤተሰብ" <?php if ($filter_status === 'የአርሶ አደር ቤተሰብ') echo 'selected'; ?>>የአርሶ አደር ቤተሰብ</option>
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
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Sequence No</th>
                  <th>Farmer Code</th>
                  <th>Family Fullname</th>
                  <th>Gender</th>
                  <th>Relationship Type</th>
                  <th>Special Treatment</th>
                  <th>House Type</th>
                  <th>House No</th>
                  <th>Floor No</th>
                  <th>Building Name</th>
                  <th>Site Name</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($query) > 0) {
                    $cnt = $offset + 1;
                    while ($row = mysqli_fetch_assoc($query)) {
                        $m = getYetawawaluMemberDetails($con, $row);
                ?>
                  <tr>
                    <td><strong><?php echo $cnt++; ?></strong></td>
                    <td><?php echo htmlentities($row['subcityname'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlentities($row['woredaname'] ?? 'N/A'); ?></td>
                    <td><span class="badge badge-pill-cyan"><?php echo htmlentities($row['SEQUENCE_NUMBER'] ?? '-'); ?></span></td>
                    <td><code><?php echo htmlentities($m['reg_code_no']); ?></code></td>
                    <td><strong><?php echo htmlentities($m['fullname']); ?></strong></td>
                    <td><?php echo htmlentities($m['gender']); ?></td>
                    <td><?php echo htmlentities($m['relationship']); ?></td>
                    <td><?php echo htmlentities($row['SPECIAL_TREATMENT'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['HOUSE_TYPE'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['HOUSE_NUMBER'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['FLOOR_NUMBER'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['BUILDING_NAME'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['SITE_NAME'] ?? '-'); ?></td>
                    <td>
                      <a href="regYetawawaluFile.php?cid=<?php echo htmlentities($row['id']); ?>" class="btn-file-action">
                        <i class="fas fa-file-alt"></i> File
                      </a>
                    </td>
                  </tr>
                <?php
                    }
                } else {
                ?>
                  <tr>
                    <td colspan="15" class="text-center py-4 text-muted">
                      <i class="fas fa-inbox fa-3x mb-2 d-block"></i>
                      No contract records found matching your filters.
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