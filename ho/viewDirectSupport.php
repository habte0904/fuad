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
    $where_parts[] = "t.subcity_id = '$subcity_esc'";
}

if (!empty($filter_status) && $filter_status !== 'All') {
    $stat_esc = mysqli_real_escape_string($con, $filter_status);
    $where_parts[] = "t.registered_status = '$stat_esc'";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

function getDirectSupportFarmer($con, $row) {
    $farmers_id = $row['farmer_id'];
    $status     = $row['registered_status'];
    $fullname = ""; $gender = "";

    if ($status == "አርሶ አደር") {
        $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT fullname, gender FROM farmersdb WHERE id = '$farmers_id'"));
        $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? '';
    } elseif ($status == "የአርሶ አደር ልጅ") {
        $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT fullname, gender FROM farmerfamilydb WHERE id = '$farmers_id'"));
        $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? '';
    }

    $bAge = 0; $GAge = 0;
    $qu = mysqli_query($con, "SELECT birth_date, able_to_work FROM farmerfamilydb WHERE farmers_id='$farmers_id'");
    while ($rws = mysqli_fetch_assoc($qu)) {
        $birthDate = $rws['birth_date'];
        $ability = $rws['able_to_work'];
        $years = (date('Y') - date('Y', strtotime($birthDate)));
        if ($years < 18) {
            $bAge++;
        } elseif ($years >= 18 && $ability == "unable to work") {
            $GAge++;
        }
    }

    return [
        'fullname' => $fullname ?: "ID: $farmers_id",
        'gender' => $gender ?: '-',
        'bAge' => $bAge,
        'GAge' => $GAge,
        'totalFamily' => ($bAge + $GAge)
    ];
}

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, s.subcityname, w.woredaname
        FROM direct_support t
        LEFT JOIN subcity s ON t.subcity_id = s.id
        LEFT JOIN woreda w ON t.woreda_id = w.id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=direct_support_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Code', 'Subcity', 'Woreda', 'Subscriber Status', 'Farmer Name', 'Gender', 'Family Age Below 18', 'Family Age Above 18', 'Total Family', 'Basic Consumption / Month', 'Accommodation / Month', 'Cumulative / Month', 'Total Months', 'Cumulative Support', 'Account Number']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $m = getDirectSupportFarmer($con, $row);
        if (!empty($search)) {
            if (stripos($m['fullname'], $search) === false && stripos($row['code'] ?? '', $search) === false && stripos($row['woredaname'] ?? '', $search) === false) {
                continue;
            }
        }
        $ba = (float)($row['basic_consumption'] ?? 0);
        $amc = (float)($row['accommodation'] ?? 0);
        $tot = (float)($row['total_month'] ?? 0);
        $sum = $ba + $amc;
        $totalSum = $sum * $tot;

        fputcsv($out, [
            $n,
            $row['code'] ?? '',
            $row['subcityname'] ?? 'N/A',
            $row['woredaname'] ?? 'N/A',
            $row['registered_status'] ?? '',
            $m['fullname'],
            $m['gender'],
            $m['bAge'],
            $m['GAge'],
            $m['totalFamily'],
            $ba,
            $amc,
            $sum,
            $tot,
            $totalSum,
            $row['account_no'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM direct_support t
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*, s.subcityname, w.woredaname
    FROM direct_support t
    LEFT JOIN subcity s ON t.subcity_id = s.id
    LEFT JOIN woreda w ON t.woreda_id = w.id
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
  <title>ቀጥታ ድጋፍ መረጃ (Direct Support) | Modern View</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=fallback" rel="stylesheet">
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
      --radius: 12px;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: #f8fafc;
      color: var(--text);
    }

    .card-modern {
      background: var(--surface);
      border-radius: var(--radius);
      border: 1px solid var(--border);
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
      overflow: hidden;
      margin-bottom: 2rem;
    }

    .card-header-modern {
      background: var(--brand-gradient);
      padding: 1.25rem 1.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      color: white;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .header-title-wrapper {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    .header-title-wrapper h3 {
      font-size: 1.25rem;
      font-weight: 700;
      margin: 0;
      letter-spacing: -0.01em;
    }

    .filter-bar {
      padding: 1.25rem 1.5rem;
      background: #ffffff;
      border-bottom: 1px solid var(--border);
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      align-items: center;
      justify-content: space-between;
    }

    .filter-group {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
      align-items: center;
      flex: 1;
    }

    .form-control-modern, .form-select-modern {
      height: 40px;
      padding: 0.375rem 0.875rem;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--text);
      background-color: #f8fafc;
      border: 1px solid var(--border);
      border-radius: 8px;
      outline: none;
      transition: all 0.2s ease;
    }

    .form-control-modern:focus, .form-select-modern:focus {
      background-color: #ffffff;
      border-color: var(--brand);
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
    }

    .table-modern-wrapper {
      position: relative;
      overflow-x: auto;
      min-height: 250px;
    }

    table.modern {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.875rem;
      text-align: left;
    }

    table.modern th {
      background: #f1f5f9;
      color: #334155;
      font-weight: 700;
      padding: 0.85rem 1rem;
      border-bottom: 2px solid var(--border);
      white-space: nowrap;
      text-transform: uppercase;
      font-size: 0.725rem;
      letter-spacing: 0.05em;
    }

    table.modern td {
      padding: 0.85rem 1rem;
      border-bottom: 1px solid var(--border);
      color: #334155;
      font-weight: 500;
      vertical-align: middle;
      white-space: nowrap;
    }

    table.modern tbody tr:hover {
      background-color: #f8fafc;
    }

    .badge-subcity {
      background: #e0f2fe;
      color: #0369a1;
      padding: 0.25rem 0.6rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.75rem;
    }

    .badge-woreda {
      background: #f1f5f9;
      color: #475569;
      padding: 0.25rem 0.6rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.75rem;
    }

    .pagination-bar {
      padding: 1rem 1.5rem;
      background: #ffffff;
      border-top: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .page-link-modern {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 36px;
      height: 36px;
      padding: 0 0.5rem;
      border-radius: 6px;
      border: 1px solid var(--border);
      background: #ffffff;
      color: var(--text);
      font-size: 0.875rem;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.15s;
    }

    .page-link-modern:hover:not(.disabled) {
      background: #f1f5f9;
      border-color: #cbd5e1;
      color: var(--text);
    }

    .page-link-modern.active {
      background: var(--brand);
      border-color: var(--brand);
      color: #ffffff;
    }

    .btn-action {
      height: 38px;
      padding: 0 1rem;
      border-radius: 8px;
      font-weight: 600;
      font-size: 0.875rem;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      transition: all 0.2s ease;
      cursor: pointer;
      border: none;
      text-decoration: none;
    }

    .btn-export {
      background: rgba(255, 255, 255, 0.15);
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.25);
    }

    .btn-export:hover {
      background: rgba(255, 255, 255, 0.25);
      color: #ffffff;
    }

    .btn-tbl {
      padding: 0.25rem 0.65rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.775rem;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      border: none;
      cursor: pointer;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <?php include("includes/header.php")?>
  <?php include("includes/sidebar.php")?>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0" style="font-weight:800; letter-spacing:-0.02em;">ቀጥታ ድጋፍ መረጃ (Direct Support)</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="#">DFR Management</a></li>
              <li class="breadcrumb-item active">Direct Support</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <div class="card-modern">
          <div class="card-header-modern">
            <div class="header-title-wrapper">
              <i class="fas fa-hand-holding-heart fa-lg"></i>
              <h3>Direct Support Records</h3>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge" style="background:rgba(255,255,255,0.2); font-size:0.85rem; padding:0.4rem 0.8rem; border-radius:8px;">
                Total: <?= number_format($total_rows) ?>
              </span>
              <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn-action btn-export">
                <i class="fas fa-file-csv"></i> Export CSV
              </a>
            </div>
          </div>

          <!-- Filter & Search Form -->
          <form method="GET" id="filterForm" class="filter-bar">
            <div class="filter-group">
              <div style="position:relative; min-width:240px; flex:1;">
                <i class="fas fa-search" style="position:absolute; left:12px; top:12px; color:var(--text-muted); font-size:0.875rem;"></i>
                <input type="text" name="search" id="searchInput" class="form-control-modern" style="padding-left:36px; width:100%;" 
                       placeholder="ፈልግ (አርሶ አደር ስም፣ ኮድ፣ ወረዳ)..." value="<?= htmlspecialchars($search) ?>">
              </div>

              <select name="subcity" class="form-select-modern" onchange="this.form.submit()">
                <option value="All">ሁሉም ክፍለ ከተማ (Subcity)</option>
                <?php foreach ($subcities as $sc_id => $sc_name): ?>
                  <option value="<?= $sc_id ?>" <?= $filter_subcity == $sc_id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sc_name) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <select name="status" class="form-select-modern" onchange="this.form.submit()">
                <option value="All">ሁሉም አባልነት (Status)</option>
                <option value="አርሶ አደር" <?= $filter_status === 'አርሶ አደር' ? 'selected' : '' ?>>አርሶ አደር</option>
                <option value="የአርሶ አደር ልጅ" <?= $filter_status === 'የአርሶ አደር ልጅ' ? 'selected' : '' ?>>የአርሶ አደር ልጅ</option>
              </select>

              <select name="per_page" class="form-select-modern" onchange="this.form.submit()">
                <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10 / page</option>
                <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25 / page</option>
                <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50 / page</option>
                <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100 / page</option>
              </select>
            </div>

            <?php if (!empty($search) || (!empty($filter_subcity) && $filter_subcity !== 'All') || (!empty($filter_status) && $filter_status !== 'All')): ?>
              <a href="viewDirectSupport.php" class="btn-action" style="background:#f1f5f9; color:#475569;">
                <i class="fas fa-times"></i> አጽዳ
              </a>
            <?php endif; ?>
          </form>

          <!-- Table View -->
          <div class="table-modern-wrapper">
            <table class="modern">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Code</th>
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Subscriber status</th>
                  <th>Farmer</th>
                  <th>Gender</th>
                  <th>Age &lt; 18</th>
                  <th>Age &gt;= 18 (Disabled)</th>
                  <th>Total Family</th>
                  <th>Basic Consumption</th>
                  <th>Accommodation</th>
                  <th>Cumulative / mo</th>
                  <th>Total Months</th>
                  <th>Cumulative Support</th>
                  <th>Account Number</th>
                  <th>File</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $num = $offset;
                $has_rows = false;
                while ($row = mysqli_fetch_assoc($query)):
                    $m = getDirectSupportFarmer($con, $row);
                    if (!empty($search)) {
                        if (stripos($m['fullname'], $search) === false && stripos($row['code'] ?? '', $search) === false && stripos($row['woredaname'] ?? '', $search) === false) {
                            continue;
                        }
                    }
                    $has_rows = true;
                    $num++;
                    $ba = (float)($row['basic_consumption'] ?? 0);
                    $amc = (float)($row['accommodation'] ?? 0);
                    $tot = (float)($row['total_month'] ?? 0);
                    $sum = $ba + $amc;
                    $totalSum = $sum * $tot;
                ?>
                  <tr>
                    <td><?= $num ?></td>
                    <td><span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;"><?= htmlspecialchars($row['code'] ?? '-') ?></span></td>
                    <td><span class="badge-subcity"><?= htmlspecialchars($row['subcityname'] ?? 'N/A') ?></span></td>
                    <td><span class="badge-woreda"><?= htmlspecialchars($row['woredaname'] ?? 'N/A') ?></span></td>
                    <td><span class="badge" style="background:#f1f5f9; color:#0f172a; font-weight:600;"><?= htmlspecialchars($row['registered_status'] ?? '-') ?></span></td>
                    <td style="font-weight:700; color:#0f172a;"><?= htmlspecialchars($m['fullname']) ?></td>
                    <td><?= htmlspecialchars($m['gender']) ?></td>
                    <td><?= $m['bAge'] ?></td>
                    <td><?= $m['GAge'] ?></td>
                    <td><span class="badge" style="background:#f1f5f9; font-weight:700;"><?= $m['totalFamily'] ?></span></td>
                    <td><?= number_format($ba, 2) ?></td>
                    <td><?= number_format($amc, 2) ?></td>
                    <td style="font-weight:600; color:#0369a1;"><?= number_format($sum, 2) ?></td>
                    <td><?= $tot ?></td>
                    <td style="font-weight:700; color:#15803d;"><?= number_format($totalSum, 2) ?></td>
                    <td><?= htmlspecialchars($row['account_no'] ?? '-') ?></td>
                    <td>
                      <a href="regDirectSupportFile.php?cid=<?= urlencode($row['id']) ?>" class="btn-tbl" style="background:#e0f2fe; color:#0369a1;">
                        <i class="fas fa-folder-open"></i> File
                      </a>
                    </td>
                  </tr>
                <?php endwhile; ?>
                <?php if (!$has_rows): ?>
                  <tr>
                    <td colspan="17" style="text-align:center; padding:3rem 1rem; color:var(--text-muted);">
                      <i class="fas fa-inbox fa-3x mb-3" style="opacity:0.3;"></i>
                      <p class="mb-0">ምንም መረጃ አልተገኘም (No records found)</p>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination Bar -->
          <?php if ($total_pages > 1): ?>
            <div class="pagination-bar">
              <div style="font-size:0.875rem; color:var(--text-muted);">
                Showing <b><?= min($total_rows, $offset + 1) ?></b> to <b><?= min($total_rows, $offset + $per_page) ?></b> of <b><?= number_format($total_rows) ?></b> records
              </div>
              <div class="d-flex gap-1">
                <?php
                  $params = $_GET;
                  if ($page > 1):
                    $params['page'] = $page - 1;
                ?>
                  <a href="?<?= http_build_query($params) ?>" class="page-link-modern"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>

                <?php
                  $start = max(1, $page - 2);
                  $end   = min($total_pages, $page + 2);
                  for ($p = $start; $p <= $end; $p++):
                    $params['page'] = $p;
                ?>
                  <a href="?<?= http_build_query($params) ?>" class="page-link-modern <?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>

                <?php
                  if ($page < $total_pages):
                    $params['page'] = $page + 1;
                ?>
                  <a href="?<?= http_build_query($params) ?>" class="page-link-modern"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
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
<script src="../dist/js/adminlte.js"></script>

<script>
  let searchTimer;
  document.getElementById('searchInput').addEventListener('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      document.getElementById('filterForm').submit();
    }, 400);
  });
</script>
</body>
</html>