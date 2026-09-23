<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

$subname = "ንብ";
$qla = mysqli_query($con, "SELECT * FROM lsubsubsector WHERE sub_name LIKE '%$subname%'");
$nsq = mysqli_fetch_array($qla);
$idq = $nsq['id'] ?? '';

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page           = max(1, (int)($_GET['page'] ?? 1));
$search         = trim($_GET['search'] ?? '');
$filter_subcity = trim($_GET['subcity'] ?? '');
$filter_struct  = trim($_GET['structure'] ?? '');

$where_parts = ["t.types = '$idq'"];

if (!empty($filter_subcity) && $filter_subcity !== 'All') {
    $subcity_esc = mysqli_real_escape_string($con, $filter_subcity);
    $where_parts[] = "u.workplace = '$subcity_esc'";
}

if (!empty($filter_struct) && $filter_struct !== 'All') {
    $struct_esc = mysqli_real_escape_string($con, $filter_struct);
    $where_parts[] = "t.structure = '$struct_esc'";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

function getBeneficiaryDetails($con, $row) {
    $farmers_id = $row['member_id'];
    $status     = $row['registered_status'];
    $structure  = $row['structure'];
    $fullname = ""; $gender = ""; $worktype = ""; $block = ""; $phone = ""; $birthDate = "";

    if ($structure == "በግል") {
        if ($status == "አርሶ አደር") {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $worktype = $w['work_type'] ?? ''; $birthDate = $w['birth_date'] ?? ''; $block = $w['c_seferi'] ?? ''; $phone = $w['c_phone_no'] ?? '';
        } elseif ($status == "የአርሶ አደር ቤተሰብ") {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $worktype = $w['work_type'] ?? ''; $block = "--"; $birthDate = $w['birth_date'] ?? ''; $phone = "--";
        } else {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_userinformation WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $worktype = $w['work_type'] ?? ''; $block = $w['blocks'] ?? ''; $birthDate = $w['birth_date'] ?? ''; $phone = $w['phone'] ?? '';
        }
    } elseif ($structure == "በተቋም") {
        $sw = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_institution WHERE code = '$farmers_id'"));
        $fullname = $sw['institution_name'] ?? ''; $gender = "--"; $worktype = $sw['work_type'] ?? ''; $birthDate = "--"; $block = $sw['blocks'] ?? ''; $phone = $sw['phones'] ?? '';
    } else {
        $sw = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_association WHERE id = '$farmers_id'"));
        $fullname = $sw['association_name'] ?? ''; $gender = "--"; $worktype = $sw['work_type'] ?? ''; $birthDate = $sw['association_year'] ?? ''; $block = $sw['work_zone'] ?? ''; $phone = $sw['work_phone'] ?? '';
    }

    $age = "--";
    if ($birthDate && $birthDate != "--" && strtotime($birthDate)) {
        $age = date('Y') - date('Y', strtotime($birthDate));
    }
    return [
        'fullname' => $fullname ?: $farmers_id,
        'gender' => $gender ?: '-',
        'worktype' => $worktype ?: '-',
        'block' => $block ?: '-',
        'phone' => $phone ?: '-',
        'age' => $age
    ];
}

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, u.workplace, w.woredaname, s.subcityname
        FROM l_been t
        JOIN users u ON t.users_id = u.id
        LEFT JOIN woreda w ON u.woreda_id = w.id
        LEFT JOIN subcity s ON u.workplace = s.id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ld_bee_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Woreda', 'Beneficiary', 'Block', 'Gender', 'Age', 'Phone', 'Sector', 'Structure', 'Modern Haves', 'Modern Lacks', 'Modern Product', 'Trans Haves', 'Trans Lacks', 'Trans Product', 'Trad Haves', 'Trad Lacks', 'Trad Product', 'Total Hives']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $b = getBeneficiaryDetails($con, $row);
        if (!empty($search)) {
            if (stripos($b['fullname'], $search) === false && stripos($row['woredaname'] ?? '', $search) === false) {
                continue;
            }
        }
        $m_total = (int)$row['m_have_been'] + (int)$row['m_have_not_been'];
        $tran_total = (int)$row['tran_have_been'] + (int)$row['tran_have_not_been'];
        $trad_total = (int)$row['trad_have_been'] + (int)$row['trad_have_not_been'];
        $grand_total = $m_total + $tran_total + $trad_total;

        fputcsv($out, [
            $n,
            $row['subcityname'] ?? 'N/A',
            $row['woredaname'] ?? 'N/A',
            $b['fullname'],
            $b['block'],
            $b['gender'],
            $b['age'],
            $b['phone'],
            $b['worktype'],
            $row['structure'] ?? '',
            $row['m_have_been'] ?? '0',
            $row['m_have_not_been'] ?? '0',
            $row['m_product'] ?? '0',
            $row['tran_have_been'] ?? '0',
            $row['tran_have_not_been'] ?? '0',
            $row['tran_product'] ?? '0',
            $row['trad_have_been'] ?? '0',
            $row['trad_have_not_been'] ?? '0',
            $row['trad_product'] ?? '0',
            $grand_total
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM l_been t 
    JOIN users u ON t.users_id = u.id 
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*, u.workplace, w.woredaname, s.subcityname 
    FROM l_been t 
    JOIN users u ON t.users_id = u.id 
    LEFT JOIN woreda w ON u.woreda_id = w.id 
    LEFT JOIN subcity s ON u.workplace = s.id 
    $where_sql 
    ORDER BY t.id DESC 
    LIMIT $per_page OFFSET $offset
");

// Pre-filter options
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
  <title>ንብ መረጃ (Head Office) | Modern View</title>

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

    .badge-stat {
      background: #dcfce7;
      color: #15803d;
      padding: 0.25rem 0.65rem;
      border-radius: 9999px;
      font-weight: 700;
      font-size: 0.8rem;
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
            <h1 class="m-0" style="font-weight:800; letter-spacing:-0.02em;">ንብ መረጃ (Head Office)</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="#">LD Management</a></li>
              <li class="breadcrumb-item active">ንብ መረጃ</li>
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
              <i class="fas fa-archive fa-lg"></i>
              <h3>ንብ መረጃ (Bee Records)</h3>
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
                       placeholder="ፈልግ (ስም፣ ወረዳ)..." value="<?= htmlspecialchars($search) ?>">
              </div>

              <select name="subcity" class="form-select-modern" onchange="this.form.submit()">
                <option value="All">ሁሉም ክፍለ ከተማ (Subcity)</option>
                <?php foreach ($subcities as $sc_id => $sc_name): ?>
                  <option value="<?= $sc_id ?>" <?= $filter_subcity == $sc_id ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sc_name) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <select name="structure" class="form-select-modern" onchange="this.form.submit()">
                <option value="All">ሁሉም አደረጃጀት (Structure)</option>
                <option value="በግል" <?= $filter_struct === 'በግል' ? 'selected' : '' ?>>በግል</option>
                <option value="በማህበር" <?= $filter_struct === 'በማህበር' ? 'selected' : '' ?>>በማህበር</option>
                <option value="በተቋም" <?= $filter_struct === 'በተቋም' ? 'selected' : '' ?>>በተቋም</option>
              </select>

              <select name="per_page" class="form-select-modern" onchange="this.form.submit()">
                <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10 / page</option>
                <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25 / page</option>
                <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50 / page</option>
                <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100 / page</option>
              </select>
            </div>

            <?php if (!empty($search) || (!empty($filter_subcity) && $filter_subcity !== 'All') || (!empty($filter_struct) && $filter_struct !== 'All')): ?>
              <a href="L_viewbeeninfo.php" class="btn-action" style="background:#f1f5f9; color:#475569;">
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
                  <th>ስም ዝርዝር</th>
                  <th>ወረዳ</th>
                  <th>ብሎክ</th>
                  <th>ፆታ</th>
                  <th>ዕድሜ</th>
                  <th>ስልክ</th>
                  <th>የስራው ዘርፍ</th>
                  <th>አደረጃጀት</th>
                  <th>ዘመናዊ (ያለው)</th>
                  <th>ዘመናዊ (የሌለው)</th>
                  <th>ዘመናዊ ምርት</th>
                  <th>ሽግግር (ያለው)</th>
                  <th>ሽግግር (የሌለው)</th>
                  <th>ሽግግር ምርት</th>
                  <th>ባህላዊ (ያለው)</th>
                  <th>ባህላዊ (የሌለው)</th>
                  <th>ባህላዊ ምርት</th>
                  <th>ድምር ቀፎ</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $num = $offset;
                $has_rows = false;
                while ($row = mysqli_fetch_assoc($query)):
                    $b = getBeneficiaryDetails($con, $row);
                    if (!empty($search)) {
                        if (stripos($b['fullname'], $search) === false && stripos($row['woredaname'] ?? '', $search) === false) {
                            continue;
                        }
                    }
                    $has_rows = true;
                    $num++;
                    $m_total = (int)$row['m_have_been'] + (int)$row['m_have_not_been'];
                    $tran_total = (int)$row['tran_have_been'] + (int)$row['tran_have_not_been'];
                    $trad_total = (int)$row['trad_have_been'] + (int)$row['trad_have_not_been'];
                    $grand_total = $m_total + $tran_total + $trad_total;
                ?>
                  <tr>
                    <td><?= $num ?></td>
                    <td><span class="badge-subcity"><?= htmlspecialchars($row['subcityname'] ?? 'N/A') ?></span></td>
                    <td style="font-weight:700; color:#0f172a;"><?= htmlspecialchars($b['fullname']) ?></td>
                    <td><span class="badge-woreda"><?= htmlspecialchars($row['woredaname'] ?? 'N/A') ?></span></td>
                    <td><?= htmlspecialchars($b['block']) ?></td>
                    <td><?= htmlspecialchars($b['gender']) ?></td>
                    <td><?= htmlspecialchars($b['age']) ?></td>
                    <td><?= htmlspecialchars($b['phone']) ?></td>
                    <td><?= htmlspecialchars($b['worktype']) ?></td>
                    <td><?= htmlspecialchars($row['structure'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['m_have_been'] ?? '0') ?></td>
                    <td><?= htmlspecialchars($row['m_have_not_been'] ?? '0') ?></td>
                    <td><?= htmlspecialchars($row['m_product'] ?? '0') ?></td>
                    <td><?= htmlspecialchars($row['tran_have_been'] ?? '0') ?></td>
                    <td><?= htmlspecialchars($row['tran_have_not_been'] ?? '0') ?></td>
                    <td><?= htmlspecialchars($row['tran_product'] ?? '0') ?></td>
                    <td><?= htmlspecialchars($row['trad_have_been'] ?? '0') ?></td>
                    <td><?= htmlspecialchars($row['trad_have_not_been'] ?? '0') ?></td>
                    <td><?= htmlspecialchars($row['trad_product'] ?? '0') ?></td>
                    <td><span class="badge-stat"><?= $grand_total ?></span></td>
                  </tr>
                <?php endwhile; ?>
                <?php if (!$has_rows): ?>
                  <tr>
                    <td colspan="20" style="text-align:center; padding:3rem 1rem; color:var(--text-muted);">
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
