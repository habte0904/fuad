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

function getCondoFarmerDetails($con, $row) {
    $farmers_id = $row['FARMER_ID'];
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
        SELECT t.*, s.subcityname, w.woredaname
        FROM condominium_lot t
        LEFT JOIN subcity s ON t.subcity_id = s.id
        LEFT JOIN woreda w ON t.woreda_id = w.id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=condominium_lot_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Woreda', 'Subscriber Status', 'Sequence Number', 'Farmer Code', 'Full Name', 'Gender', 'Relationship', 'Special Treatment', 'House Type', 'House Number', 'Floor Number', 'Building Name', 'Site Name']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $f = getCondoFarmerDetails($con, $row);
        if (!empty($search)) {
            if (stripos($f['fullname'], $search) === false && stripos($f['reg_code_no'], $search) === false && stripos($row['SITE_NAME'] ?? '', $search) === false && stripos($row['BUILDING_NAME'] ?? '', $search) === false) {
                continue;
            }
        }
        fputcsv($out, [
            $n,
            $row['subcityname'] ?? 'N/A',
            $row['woredaname'] ?? 'N/A',
            $row['registered_status'] ?? '',
            $row['SEQUENCE_NUMBER'] ?? '',
            $f['reg_code_no'],
            $f['fullname'],
            $f['gender'],
            $f['relationship'],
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
    FROM condominium_lot t
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*, s.subcityname, w.woredaname
    FROM condominium_lot t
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
  <title>ኮንዶሚኒየም ዕጣ መረጃ (Condominium Lot) | Modern View</title>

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
            <h1 class="m-0" style="font-weight:800; letter-spacing:-0.02em;">ኮንዶሚኒየም ዕጣ መረጃ (Condominium Lot)</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="#">DFR Management</a></li>
              <li class="breadcrumb-item active">Condominium Lot</li>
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
              <i class="fas fa-building fa-lg"></i>
              <h3>Condominium Lot Records</h3>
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
                       placeholder="ፈልግ (ስም፣ ኮድ፣ ሳይት፣ ህንፃ)..." value="<?= htmlspecialchars($search) ?>">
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
                <option value="የአርሶ አደር ቤተሰብ" <?= $filter_status === 'የአርሶ አደር ቤተሰብ' ? 'selected' : '' ?>>የአርሶ አደር ቤተሰብ</option>
              </select>

              <select name="per_page" class="form-select-modern" onchange="this.form.submit()">
                <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10 / page</option>
                <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25 / page</option>
                <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50 / page</option>
                <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100 / page</option>
              </select>
            </div>

            <?php if (!empty($search) || (!empty($filter_subcity) && $filter_subcity !== 'All') || (!empty($filter_status) && $filter_status !== 'All')): ?>
              <a href="viewCondominiumLot.php" class="btn-action" style="background:#f1f5f9; color:#475569;">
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
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Subscriber status</th>
                  <th>Sequence Number</th>
                  <th>Farmer Code</th>
                  <th>Full Name</th>
                  <th>Gender</th>
                  <th>Relationship</th>
                  <th>Special Treatment</th>
                  <th>House Type</th>
                  <th>House Number</th>
                  <th>Floor Number</th>
                  <th>Building Name</th>
                  <th>Site Name</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $num = $offset;
                $has_rows = false;
                while ($row = mysqli_fetch_assoc($query)):
                    $f = getCondoFarmerDetails($con, $row);
                    if (!empty($search)) {
                        if (stripos($f['fullname'], $search) === false && stripos($f['reg_code_no'], $search) === false && stripos($row['SITE_NAME'] ?? '', $search) === false && stripos($row['BUILDING_NAME'] ?? '', $search) === false) {
                            continue;
                        }
                    }
                    $has_rows = true;
                    $num++;
                ?>
                  <tr>
                    <td><?= $num ?></td>
                    <td><span class="badge-subcity"><?= htmlspecialchars($row['subcityname'] ?? 'N/A') ?></span></td>
                    <td><span class="badge-woreda"><?= htmlspecialchars($row['woredaname'] ?? 'N/A') ?></span></td>
                    <td><span class="badge" style="background:#f1f5f9; color:#0f172a; font-weight:600;"><?= htmlspecialchars($row['registered_status'] ?? '-') ?></span></td>
                    <td style="font-weight:700; color:#0369a1;"><?= htmlspecialchars($row['SEQUENCE_NUMBER'] ?? '-') ?></td>
                    <td><span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;"><?= htmlspecialchars($f['reg_code_no']) ?></span></td>
                    <td style="font-weight:700; color:#0f172a;"><?= htmlspecialchars($f['fullname']) ?></td>
                    <td><?= htmlspecialchars($f['gender']) ?></td>
                    <td><?= htmlspecialchars($f['relationship']) ?></td>
                    <td><?= htmlspecialchars($row['SPECIAL_TREATMENT'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['HOUSE_TYPE'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['HOUSE_NUMBER'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['FLOOR_NUMBER'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['BUILDING_NAME'] ?? '-') ?></td>
                    <td><span class="badge" style="background:#dcfce7; color:#15803d; font-weight:600;"><?= htmlspecialchars($row['SITE_NAME'] ?? '-') ?></span></td>
                  </tr>
                <?php endwhile; ?>
                <?php if (!$has_rows): ?>
                  <tr>
                    <td colspan="15" style="text-align:center; padding:3rem 1rem; color:var(--text-muted);">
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