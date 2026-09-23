<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

$successmsg = '';
$errormsg   = '';

if (isset($_POST['submit'])) {
    $subcityname = trim(mysqli_real_escape_string($con, $_POST['subcityname'] ?? ''));
    $phone       = trim(mysqli_real_escape_string($con, $_POST['phone'] ?? ''));

    if (empty($subcityname)) {
        $errormsg = "Subcity name is required.";
    } else {
        $check = mysqli_query($con, "SELECT id FROM subcity WHERE subcityname = '$subcityname' LIMIT 1");
        if (mysqli_num_rows($check) > 0) {
            $errormsg = "This subcity is already registered.";
        } else {
            $insert = mysqli_query($con, "INSERT INTO subcity (subcityname, phone) VALUES ('$subcityname', '$phone')");
            if ($insert) {
                $last_id   = $con->insert_id;
                $scid      = "SC00" . $last_id;
                $con->query("UPDATE subcity SET scid = '$scid' WHERE id = $last_id");
                $successmsg = "Subcity registered successfully! ID: <strong>$scid</strong>";
            } else {
                $errormsg = "Error registering subcity: " . $con->error;
            }
        }
    }
}

// Fetch list for server-side table
$sc_search  = trim($_GET['search'] ?? '');
$per_page   = max(5, (int)($_GET['per_page'] ?? 15));
$page       = max(1, (int)($_GET['page'] ?? 1));
$where_sql  = '';

if (!empty($sc_search)) {
    $sesc = mysqli_real_escape_string($con, $sc_search);
    $where_sql = "WHERE subcityname LIKE '%$sesc%' OR scid LIKE '%$sesc%' OR phone LIKE '%$sesc%'";
}

$total_sc    = (int)mysqli_fetch_row(mysqli_query($con, "SELECT COUNT(*) FROM subcity $where_sql"))[0];
$total_pages = max(1, ceil($total_sc / $per_page));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * $per_page;

$subcities = [];
$q = mysqli_query($con, "SELECT s.*, COUNT(DISTINCT w.id) as woreda_count, COUNT(DISTINCT u.id) as user_count
    FROM subcity s
    LEFT JOIN woreda w ON w.sc_id = s.id
    LEFT JOIN users u ON u.workplace = s.id
    $where_sql
    GROUP BY s.id ORDER BY s.id ASC LIMIT $per_page OFFSET $offset");
while ($r = mysqli_fetch_assoc($q)) {
    $subcities[] = $r;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Subcity Management | FUADIMS</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root { --brand:#008785; --brand-dark:#006866; --brand-light:#e6f6f5; --border:#e2e8f0; --text:#0f172a; --muted:#64748b; }
    body { font-family:'Plus Jakarta Sans',sans-serif !important; background:#f1f5f9; }

    /* Layout: two-panel split */
    .split-layout { display:grid; grid-template-columns:340px 1fr; gap:20px; align-items:start; }
    @media(max-width:900px){ .split-layout { grid-template-columns:1fr; } }

    /* Card */
    .pro-card { background:#fff; border-radius:14px; border:1px solid var(--border);
                box-shadow:0 2px 8px rgba(15,23,42,.05); overflow:hidden; }
    .pro-card .card-head {
      background:linear-gradient(135deg, #008785 0%, #005a58 100%);
      padding:18px 22px; color:#fff;
    }
    .pro-card .card-head h3 { margin:0; font-size:16px; font-weight:700; }
    .pro-card .card-head p  { margin:4px 0 0; font-size:12.5px; color:#c7eeec; }
    .pro-card .card-body-custom { padding:22px; }

    /* Form */
    .form-group-modern { margin-bottom:18px; }
    .form-group-modern label { display:block; font-size:12.5px; font-weight:700;
                               color:var(--muted); text-transform:uppercase; letter-spacing:.4px; margin-bottom:6px; }
    .form-group-modern input {
      width:100%; border:1.5px solid var(--border); border-radius:9px;
      padding:9px 13px; font-size:14px; color:var(--text);
      transition:border-color .2s; background:#fafcfd; outline:none; box-sizing:border-box;
      font-family:inherit;
    }
    .form-group-modern input:focus { border-color:var(--brand); background:#fff; }

    /* Alert banners */
    .alert-modern { border-radius:10px; padding:12px 16px; font-size:13.5px;
                    font-weight:500; margin-bottom:16px; border:none; display:flex; align-items:center; gap:10px; }
    .alert-success-m { background:#dcfce7; color:#15803d; }
    .alert-danger-m  { background:#fee2e2; color:#b91c1c; }

    /* Submit button */
    .btn-submit { width:100%; background:var(--brand); color:#fff; border:none; border-radius:9px;
                  padding:11px; font-size:14px; font-weight:700; cursor:pointer;
                  transition:background .2s; display:flex; align-items:center; justify-content:center; gap:8px; }
    .btn-submit:hover { background:var(--brand-dark); }

    /* Table Toolbar */
    .tbl-toolbar { padding:14px 20px; border-bottom:1px solid var(--border);
                   display:flex; align-items:center; gap:10px; flex-wrap:wrap; background:#fafcfd; }
    .search-wrap { position:relative; flex:1; min-width:150px; }
    .search-wrap i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:13px; }
    .search-wrap input { padding:7px 12px 7px 32px; border:1.5px solid var(--border);
                         border-radius:8px; font-size:13px; width:100%; outline:none; background:#fff;
                         transition:border-color .2s; font-family:inherit; }
    .search-wrap input:focus { border-color:var(--brand); }
    .btn-sm-brand { background:var(--brand); color:#fff; border:none; border-radius:8px;
                    padding:7px 16px; font-size:13px; font-weight:600; cursor:pointer; }
    .btn-sm-outline { background:#fff; color:var(--brand); border:1.5px solid var(--brand);
                      border-radius:8px; padding:6px 14px; font-size:13px; font-weight:600;
                      cursor:pointer; text-decoration:none !important; }

    /* Table */
    .table-wrap { overflow-x:auto; }
    table.modern { width:100%; border-collapse:collapse; }
    table.modern thead th { background:#f8fafc; color:var(--muted); font-size:11px; font-weight:700;
                            text-transform:uppercase; letter-spacing:.5px; padding:10px 14px;
                            border-bottom:2px solid var(--border); white-space:nowrap; }
    table.modern tbody td { padding:11px 14px; font-size:13px; border-bottom:1px solid #f1f5f9;
                            vertical-align:middle; color:var(--text); }
    table.modern tbody tr:hover { background:#f8fafc; }

    /* Stat badges */
    .badge-count { display:inline-flex; align-items:center; justify-content:center;
                   min-width:24px; height:24px; background:var(--brand-light); color:var(--brand);
                   border-radius:6px; font-size:12px; font-weight:700; padding:0 6px; }

    /* Action buttons */
    .btn-action { display:inline-flex; align-items:center; justify-content:center;
                  width:30px; height:30px; border-radius:7px; border:none; cursor:pointer;
                  transition:all .2s; text-decoration:none !important; }
    .btn-action.edit { background:#dcfce7; color:#15803d; }
    .btn-action.edit:hover { background:#15803d; color:#fff; }

    /* Pagination */
    .pag-wrap { padding:12px 18px; border-top:1px solid var(--border);
                display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; }
    .pag-info { font-size:12.5px; color:var(--muted); }
    .pag-nav  { display:flex; gap:4px; }
    .pag-btn  { display:inline-flex; align-items:center; justify-content:center;
                min-width:32px; height:32px; padding:0 8px; border-radius:7px;
                border:1px solid var(--border); background:#fff; font-size:13px; font-weight:600;
                color:var(--text); text-decoration:none !important; transition:all .2s; }
    .pag-btn:hover { border-color:var(--brand); color:var(--brand); }
    .pag-btn.active { background:var(--brand); color:#fff; border-color:var(--brand); }
    .pag-btn.disabled { opacity:.4; pointer-events:none; }
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <div class="content-header pb-0">
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-city mr-2" style="color:#008785;"></i>Subcity Management
            </h4>
            <small class="text-muted">Register and manage administrative subcities</small>
          </div>
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb m-0 bg-transparent p-0" style="font-size:13px;">
              <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
              <li class="breadcrumb-item active">Subcity</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
        <div class="split-layout">

          <!-- LEFT: Registration Form -->
          <div class="pro-card">
            <div class="card-head">
              <h3><i class="fas fa-plus-circle mr-2"></i>Register New Subcity</h3>
              <p>Add a new subcity to the system</p>
            </div>
            <div class="card-body-custom">

              <?php if (!empty($successmsg)): ?>
                <div class="alert-modern alert-success-m">
                  <i class="fas fa-check-circle"></i>
                  <span><?= $successmsg ?></span>
                </div>
              <?php endif; ?>
              <?php if (!empty($errormsg)): ?>
                <div class="alert-modern alert-danger-m">
                  <i class="fas fa-exclamation-circle"></i>
                  <span><?= htmlspecialchars($errormsg) ?></span>
                </div>
              <?php endif; ?>

              <form method="POST" action="subcity.php">
                <div class="form-group-modern">
                  <label for="subcityname">Subcity Name <span style="color:#ef4444;">*</span></label>
                  <input type="text" id="subcityname" name="subcityname" placeholder="e.g. Bole, Yeka, Kirkos…" required>
                </div>

                <div class="form-group-modern">
                  <label for="phone">Contact Phone</label>
                  <input type="text" id="phone" name="phone" placeholder="e.g. 0911-234-567">
                </div>

                <button type="submit" name="submit" class="btn-submit">
                  <i class="fas fa-plus-circle"></i> Register Subcity
                </button>
              </form>

              <!-- Info box -->
              <div style="margin-top:20px; background:#f8fafc; border-radius:10px; padding:14px; border:1px solid var(--border);">
                <div style="font-size:12.5px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.4px; margin-bottom:8px;">
                  <i class="fas fa-info-circle mr-1"></i>System Info
                </div>
                <div style="font-size:12.5px; color:#475569; line-height:1.7;">
                  A unique Subcity ID (SC00X) is auto-generated after registration.
                  Subcities serve as the first tier of the administrative hierarchy under the Head Office.
                </div>
              </div>
            </div>
          </div>

          <!-- RIGHT: Subcity List Table -->
          <div class="pro-card">
            <div class="card-head">
              <h3><i class="fas fa-list mr-2"></i>Registered Subcities</h3>
              <p><?= number_format($total_sc) ?> total subcities in the system</p>
            </div>

            <!-- Toolbar -->
            <form method="GET" action="subcity.php" id="scSearchForm">
              <div class="tbl-toolbar">
                <div class="search-wrap">
                  <i class="fas fa-search"></i>
                  <input type="text" name="search" placeholder="Search subcity name or ID…"
                         value="<?= htmlspecialchars($sc_search) ?>" id="scSearchInput">
                </div>
                <select name="per_page" onchange="document.getElementById('scSearchForm').submit()"
                        style="border:1.5px solid var(--border); border-radius:8px; padding:7px 10px; font-size:13px; background:#fff; outline:none;">
                  <?php foreach ([10,15,25,50] as $pp): ?>
                    <option value="<?=$pp?>" <?=$per_page==$pp?'selected':''?>><?=$pp?>/page</option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-sm-brand"><i class="fas fa-search mr-1"></i>Search</button>
                <?php if (!empty($sc_search)): ?>
                  <a href="subcity.php" class="btn-sm-outline">Clear</a>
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
                    <th>Subcity ID</th>
                    <th>Subcity Name</th>
                    <th>Phone</th>
                    <th style="text-align:center;">Woredas</th>
                    <th style="text-align:center;">Users</th>
                    <th style="text-align:center;">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($subcities)): ?>
                    <tr>
                      <td colspan="7" style="text-align:center; padding:40px; color:var(--muted);">
                        <i class="fas fa-city" style="font-size:28px; color:#cbd5e1; display:block; margin-bottom:8px;"></i>
                        No subcities found.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $sn = $offset; foreach ($subcities as $sc): $sn++; ?>
                      <tr>
                        <td class="text-muted" style="font-size:12px;"><?= $sn ?></td>
                        <td>
                          <code style="background:#f1f5f9; padding:2px 6px; border-radius:4px; font-size:11.5px; color:#475569;">
                            <?= htmlspecialchars($sc['scid'] ?: '-') ?>
                          </code>
                        </td>
                        <td style="font-weight:600;"><?= htmlspecialchars($sc['subcityname']) ?></td>
                        <td style="color:var(--muted);"><?= htmlspecialchars($sc['phone'] ?: '-') ?></td>
                        <td style="text-align:center;">
                          <span class="badge-count"><?= (int)$sc['woreda_count'] ?></span>
                        </td>
                        <td style="text-align:center;">
                          <span class="badge-count"><?= (int)$sc['user_count'] ?></span>
                        </td>
                        <td style="text-align:center;">
                          <a href="editSubcity.php?cid=<?= $sc['id'] ?>&action=edit" class="btn-action edit" title="Edit Subcity">
                            <i class="fas fa-edit" style="font-size:12px;"></i>
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
              <div class="pag-wrap">
                <span class="pag-info">
                  <?= $offset+1 ?>–<?= min($offset+$per_page, $total_sc) ?> of <?= number_format($total_sc) ?>
                </span>
                <div class="pag-nav">
                  <a href="?<?= http_build_query(array_merge($_GET,['page'=>max(1,$page-1)])) ?>" class="pag-btn <?=$page<=1?'disabled':''?>">
                    <i class="fas fa-angle-left"></i>
                  </a>
                  <?php for ($p=max(1,$page-2); $p<=min($total_pages,$page+2); $p++): ?>
                    <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>" class="pag-btn <?=$p==$page?'active':''?>"><?=$p?></a>
                  <?php endfor; ?>
                  <a href="?<?= http_build_query(array_merge($_GET,['page'=>min($total_pages,$page+1)])) ?>" class="pag-btn <?=$page>=$total_pages?'disabled':''?>">
                    <i class="fas fa-angle-right"></i>
                  </a>
                </div>
              </div>
            <?php endif; ?>

          </div><!-- /.pro-card (table) -->

        </div><!-- /.split-layout -->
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
// Debounce live search
var t;
document.getElementById('scSearchInput').addEventListener('input', function(){
  clearTimeout(t);
  t = setTimeout(function(){ document.querySelector('#scSearchForm input[name="page"]').value=1; document.getElementById('scSearchForm').submit(); }, 400);
});
</script>
</body>
</html>
