<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

$farmerID = (int)($_GET['cid'] ?? 0);

// Fetch Farmer Details for Context Banner
$farmer_res = mysqli_query($con, "
    SELECT f.*, s.subcityname, w.woredaname 
    FROM farmersdb f
    LEFT JOIN subcity s ON f.subcity_id = s.id
    LEFT JOIN woreda w ON f.woreda_id = w.id
    WHERE f.id = '$farmerID'
");
$farmer = mysqli_fetch_assoc($farmer_res);

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page          = max(1, (int)($_GET['page'] ?? 1));
$search        = trim($_GET['search'] ?? '');
$filter_gender = trim($_GET['gender'] ?? '');
$filter_work   = trim($_GET['have_work'] ?? '');

$where_parts = ["t.farmers_id = '$farmerID'"];

if (!empty($filter_gender) && $filter_gender !== 'All') {
    $g_esc = mysqli_real_escape_string($con, $filter_gender);
    $where_parts[] = "t.gender = '$g_esc'";
}

if (!empty($filter_work) && $filter_work !== 'All') {
    $w_esc = mysqli_real_escape_string($con, $filter_work);
    $where_parts[] = "t.have_work = '$w_esc'";
}

if (!empty($search)) {
    $s_esc = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(t.reg_code_no LIKE '%$s_esc%' OR t.fullname LIKE '%$s_esc%' OR t.relationship LIKE '%$s_esc%' OR t.education_level LIKE '%$s_esc%' OR t.work_type LIKE '%$s_esc%' OR t.job_current_status LIKE '%$s_esc%')";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*
        FROM farmerfamilydb t
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=farmer_family_' . ($farmer['reg_code_no'] ?? $farmerID) . '_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Family Code', 'Full Name', 'Relationship', 'Gender', 'Age', 'Education Level', 'Residential Address', 'Able To Work', 'Unable Reason', 'Disabilities', 'Damage Type', 'Have Work', 'Work Type', 'Work Field Desired', 'Job Status']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $years = '';
        if (!empty($row['birth_date']) && $row['birth_date'] !== '0000-00-00') {
            $years = (int)date('Y') - (int)date('Y', strtotime($row['birth_date']));
        }
        fputcsv($out, [
            $n,
            $row['reg_code_no'],
            $row['fullname'],
            $row['relationship'],
            $row['gender'],
            $years,
            $row['education_level'],
            $row['residential_address'],
            $row['able_to_work'],
            $row['unable_reason'],
            $row['disabilities'],
            $row['type_of_damage'],
            $row['have_work'],
            $row['work_type'],
            $row['work_field_wants_engage'],
            $row['job_current_status']
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "SELECT COUNT(*) FROM farmerfamilydb t $where_sql");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*
    FROM farmerfamilydb t
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Family Members | <?php echo htmlspecialchars($farmer['fullname'] ?? 'Farmer'); ?></title>

  <!-- Google Fonts & Icons -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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

    .farmer-hero-card {
      background: #ffffff;
      border: 1px solid var(--card-border);
      border-radius: 12px;
      padding: 1.25rem 1.5rem;
      margin-top: 1rem;
      box-shadow: 0 2px 10px rgba(0,0,0,0.03);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .farmer-profile-meta {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .farmer-avatar-badge {
      width: 54px;
      height: 54px;
      border-radius: 12px;
      background: var(--primary-gradient);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 1.5rem;
      font-weight: 700;
      box-shadow: 0 4px 12px rgba(0, 135, 133, 0.25);
    }

    .farmer-info-title {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--text-main);
      margin: 0;
    }

    .farmer-sub-chips {
      display: flex;
      gap: 0.5rem;
      margin-top: 0.35rem;
      flex-wrap: wrap;
    }

    .chip-badge {
      font-size: 0.75rem;
      font-weight: 600;
      padding: 0.25rem 0.65rem;
      border-radius: 6px;
      background: #f1f5f9;
      color: #475569;
      border: 1px solid #e2e8f0;
    }

    .main-card {
      border: 1px solid var(--card-border);
      border-radius: 12px;
      box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05);
      overflow: hidden;
      background: #ffffff;
      margin-top: 1.25rem;
    }

    .card-header-custom {
      background: var(--primary-gradient);
      color: white;
      padding: 1.15rem 1.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .card-header-custom h3 {
      margin: 0;
      font-size: 1.15rem;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .filter-panel {
      background: #ffffff;
      padding: 1.15rem 1.5rem;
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
      height: 40px;
    }

    .custom-select-control {
      border-radius: 8px;
      border: 1px solid #cbd5e1;
      height: 40px;
    }

    .btn-action-back {
      background: white;
      color: #475569;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      padding: 0.5rem 1rem;
      font-weight: 600;
      font-size: 0.85rem;
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      text-decoration: none;
      transition: all 0.2s ease;
    }

    .btn-action-back:hover {
      background: #f8fafc;
      color: #1e293b;
      text-decoration: none;
    }

    .btn-export {
      background: rgba(255, 255, 255, 0.15);
      border: 1px solid rgba(255, 255, 255, 0.3);
      color: white;
      font-weight: 500;
      border-radius: 8px;
      padding: 0.45rem 0.95rem;
      font-size: 0.85rem;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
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
      padding: 0.75rem 0.65rem;
      vertical-align: middle;
      white-space: nowrap;
    }

    .table-modern tbody td {
      padding: 0.75rem 0.65rem;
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

    .badge-pill-cyan { background-color: #e0f2fe; color: #0369a1; }
    .badge-pill-indigo { background-color: #e0e7ff; color: #4338ca; }
    .badge-pill-emerald { background-color: #d1fae5; color: #065f46; }
    .badge-pill-amber { background-color: #fef3c7; color: #92400e; }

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
            <h1 class="m-0" style="font-weight: 700; color: #1e293b;">Household Family Members</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="viewFarmer.php">Farmers</a></li>
              <li class="breadcrumb-item active">Family Data</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Farmer Context Hero Banner -->
        <div class="farmer-hero-card">
          <div class="farmer-profile-meta">
            <div class="farmer-avatar-badge">
              <i class="fas fa-user"></i>
            </div>
            <div>
              <h2 class="farmer-info-title">
                <?php echo htmlspecialchars($farmer['fullname'] ?? 'Farmer Record #' . $farmerID); ?>
              </h2>
              <div class="farmer-sub-chips">
                <span class="chip-badge"><code><?php echo htmlspecialchars($farmer['reg_code_no'] ?? 'N/A'); ?></code></span>
                <span class="chip-badge"><i class="fas fa-map-marker-alt text-danger mr-1"></i> <?php echo htmlspecialchars($farmer['subcityname'] ?? 'N/A'); ?> - Woreda <?php echo htmlspecialchars($farmer['woredaname'] ?? 'N/A'); ?></span>
                <span class="chip-badge"><i class="fas fa-venus-mars text-info mr-1"></i> <?php echo htmlspecialchars($farmer['gender'] ?? '-'); ?></span>
                <span class="chip-badge"><i class="fas fa-users text-success mr-1"></i> <?php echo number_format($total_rows); ?> Family Members</span>
              </div>
            </div>
          </div>
          <div>
            <a href="viewFarmer.php" class="btn-action-back">
              <i class="fas fa-arrow-left"></i> Back to Farmers List
            </a>
          </div>
        </div>

        <div class="main-card">
          <!-- Card Header -->
          <div class="card-header-custom">
            <h3>
              <i class="fas fa-people-roof"></i>
              Family Members List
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
              <input type="hidden" name="cid" value="<?php echo htmlspecialchars($farmerID); ?>">

              <div class="col-md-5 mb-2 mb-md-0">
                <div class="search-input-group">
                  <i class="fas fa-search"></i>
                  <input type="text" name="search" id="searchInput" class="form-control" 
                         placeholder="Search code, name, relationship, education, job..." 
                         value="<?php echo htmlspecialchars($search); ?>">
                </div>
              </div>

              <div class="col-md-3 mb-2 mb-md-0">
                <select name="gender" class="form-control custom-select-control" onchange="this.form.submit()">
                  <option value="All">All Genders</option>
                  <option value="Male" <?php if ($filter_gender === 'Male') echo 'selected'; ?>>Male</option>
                  <option value="Female" <?php if ($filter_gender === 'Female') echo 'selected'; ?>>Female</option>
                </select>
              </div>

              <div class="col-md-2 mb-2 mb-md-0">
                <select name="have_work" class="form-control custom-select-control" onchange="this.form.submit()">
                  <option value="All">Employment Status</option>
                  <option value="Yes" <?php if ($filter_work === 'Yes') echo 'selected'; ?>>Has Work</option>
                  <option value="No" <?php if ($filter_work === 'No') echo 'selected'; ?>>No Work</option>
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
                  <th>Family Code</th>
                  <th>Full Name</th>
                  <th>Relationship</th>
                  <th>Gender</th>
                  <th>Age</th>
                  <th>Education</th>
                  <th>Residential Address</th>
                  <th>Work Ability</th>
                  <th>Unable Reason</th>
                  <th>Disability</th>
                  <th>Damage Info</th>
                  <th>Have Work</th>
                  <th>Work Type</th>
                  <th>Desired Field</th>
                  <th>Job Status</th>
                </tr>
              </thead>
              <tbody>
                <?php
                if (mysqli_num_rows($query) > 0) {
                    $cnt = $offset + 1;
                    while ($row = mysqli_fetch_assoc($query)) {
                        $age = '-';
                        if (!empty($row['birth_date']) && $row['birth_date'] !== '0000-00-00') {
                            $age = (int)date('Y') - (int)date('Y', strtotime($row['birth_date']));
                        }
                ?>
                  <tr>
                    <td><strong><?php echo $cnt++; ?></strong></td>
                    <td><code><?php echo htmlentities($row['reg_code_no']); ?></code></td>
                    <td><strong><?php echo htmlentities($row['fullname']); ?></strong></td>
                    <td><span class="badge badge-pill-cyan"><?php echo htmlentities($row['relationship']); ?></span></td>
                    <td><?php echo htmlentities($row['gender']); ?></td>
                    <td><?php echo htmlentities($age); ?></td>
                    <td><?php echo htmlentities($row['education_level'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['residential_address'] ?? '-'); ?></td>
                    <td>
                      <span class="badge <?php echo ($row['able_to_work'] === 'Yes' || $row['able_to_work'] === 'አዎ') ? 'badge-pill-emerald' : 'badge-pill-amber'; ?>">
                        <?php echo htmlentities($row['able_to_work'] ?? '-'); ?>
                      </span>
                    </td>
                    <td><?php echo htmlentities($row['unable_reason'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['disabilities'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['type_of_damage'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['have_work'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['work_type'] ?? '-'); ?></td>
                    <td><?php echo htmlentities($row['work_field_wants_engage'] ?? '-'); ?></td>
                    <td><span class="badge badge-pill-indigo"><?php echo htmlentities($row['job_current_status'] ?? '-'); ?></span></td>
                  </tr>
                <?php
                    }
                } else {
                ?>
                  <tr>
                    <td colspan="16" class="text-center py-5 text-muted">
                      <i class="fas fa-users-slash fa-3x mb-2 d-block text-secondary"></i>
                      No family member records found for this farmer.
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