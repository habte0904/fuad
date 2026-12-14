<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$uid = $_SESSION['id'] ?? '';

// ─── Permission Resolution ────────────────────────────────────────────────────
$can_edit   = false;
$can_delete = false;
$u_status   = '';
if (!empty($uid)) {
    $u_res  = mysqli_query($con, "SELECT userStatus FROM users WHERE id='$uid' LIMIT 1");
    $u_row  = mysqli_fetch_assoc($u_res);
    $u_status = $u_row['userStatus'] ?? '';
    if ($u_status === 'admin') {
        $can_edit = $can_delete = true;
    } else {
        $p_res = mysqli_query($con, "SELECT can_edit, can_delete FROM permissions1 WHERE users_id='$uid' LIMIT 1");
        if ($p_res && mysqli_num_rows($p_res) > 0) {
            $p_row      = mysqli_fetch_assoc($p_res);
            $can_edit   = ($p_row['can_edit']   === 'on');
            $can_delete = ($p_row['can_delete']  === 'on');
        }
    }
}
// ─────────────────────────────────────────────────────────────────────────────

if (empty($_SESSION['wadmin'])) { header('location:../index.php'); exit; }

// ─── Filters & Pagination ────────────────────────────────────────────────────
$per_page = in_array((int)($_GET['per_page'] ?? 25), [10, 25, 50, 100])
            ? (int)($_GET['per_page'] ?? 25) : 25;
$page     = max(1, (int)($_GET['page'] ?? 1));
$search   = trim($_GET['search'] ?? '');

// Get user's woreda
$st     = mysqli_query($con, "SELECT woreda_id FROM users WHERE id='$uid' LIMIT 1");
$ns     = mysqli_fetch_assoc($st);
$woredas = $ns['woreda_id'] ?? 0;

// WHERE clause — scope to current user & woreda
$where_parts = ["am.users_id='$uid'", "am.woreda_id='$woredas'"];
if (!empty($search)) {
    $se = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(am.code LIKE '%$se%'
                    OR am.registered_status LIKE '%$se%'
                    OR am.zones LIKE '%$se%'
                    OR am.phone LIKE '%$se%'
                    OR fa.association_name LIKE '%$se%'
                    OR fa.finance LIKE '%$se%'
                    OR fm.fullname LIKE '%$se%'
                    OR ff.fullname LIKE '%$se%')";
}
$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// ─── CSV Export ──────────────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $eq = mysqli_query($con, "
        SELECT am.*, fa.association_name, fa.finance, fa.association_year,
               fa.work_subcity, fa.work_woreda, fa.work_zone, fa.work_phone,
               COALESCE(fm.fullname, ff.fullname) AS member_fullname,
               COALESCE(fm.gender, ff.gender) AS member_gender,
               sc.subcityname, w.woredaname
        FROM associationmember am
        LEFT JOIN farmer_association fa ON fa.id = am.assoc_id
        LEFT JOIN farmersdb fm ON am.registered_status = 'አርሶ አደር' AND fm.id = am.member_id
        LEFT JOIN farmerfamilydb ff ON am.registered_status = 'የአርሶ አደር ቤተሰብ' AND ff.id = am.member_id
        LEFT JOIN subcity sc ON sc.id = am.subcity_id
        LEFT JOIN woreda w ON w.id = am.woreda_id
        $where_sql
        ORDER BY am.id DESC
    ");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=finance_' . date('Y-m-d_His') . '.csv');
    $o = fopen('php://output', 'w');
    fprintf($o, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($o, ['#', 'Code', 'Finance', 'Association', 'Year', 'Member Name', 'Gender', 'Status', 'Subcity', 'Woreda', 'Zone', 'Phone', 'Work Subcity', 'Work Woreda', 'Work Zone', 'Work Phone']);
    $n = 0;
    while ($r = mysqli_fetch_assoc($eq)) {
        $n++;
        fputcsv($o, [
            $n,
            $r['code']            ?? '',
            $r['finance']         ?? '',
            $r['association_name'] ?? '',
            $r['association_year'] ?? '',
            $r['member_fullname']  ?? '',
            $r['member_gender']    ?? '',
            $r['registered_status'] ?? '',
            $r['subcityname']      ?? '',
            $r['woredaname']       ?? '',
            $r['zones']            ?? '',
            $r['phone']            ?? '',
            $r['work_subcity']     ?? '',
            $r['work_woreda']      ?? '',
            $r['work_zone']        ?? '',
            $r['work_phone']       ?? '',
        ]);
    }
    fclose($o);
    exit;
}

// ─── Count & Pagination ───────────────────────────────────────────────────────
$count_q    = mysqli_query($con, "
    SELECT COUNT(*)
    FROM associationmember am
    LEFT JOIN farmer_association fa ON fa.id = am.assoc_id
    LEFT JOIN farmersdb fm ON am.registered_status = 'አርሶ አደር' AND fm.id = am.member_id
    LEFT JOIN farmerfamilydb ff ON am.registered_status = 'የአርሶ አደር ቤተሰብ' AND ff.id = am.member_id
    $where_sql
");
$total_rows  = (int)mysqli_fetch_row($count_q)[0];
$total_pages = max(1, ceil($total_rows / $per_page));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * $per_page;

// ─── Fetch Records ────────────────────────────────────────────────────────────
$records = [];
$q = mysqli_query($con, "
    SELECT am.id, am.code, am.registered_status, am.zones, am.phone, am.subcity_id, am.woreda_id,
           fa.association_name, fa.finance, fa.association_year,
           fa.work_subcity, fa.work_woreda, fa.work_zone, fa.work_phone,
           COALESCE(fm.fullname, ff.fullname) AS member_fullname,
           COALESCE(fm.gender,   ff.gender)   AS member_gender,
           sc.subcityname, w.woredaname
    FROM associationmember am
    LEFT JOIN farmer_association fa ON fa.id = am.assoc_id
    LEFT JOIN farmersdb fm ON am.registered_status = 'አርሶ አደር' AND fm.id = am.member_id
    LEFT JOIN farmerfamilydb ff ON am.registered_status = 'የአርሶ አደር ቤተሰብ' AND ff.id = am.member_id
    LEFT JOIN subcity sc ON sc.id = am.subcity_id
    LEFT JOIN woreda w ON w.id = am.woreda_id
    $where_sql
    ORDER BY am.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) while ($r = mysqli_fetch_assoc($q)) $records[] = $r;

// ─── Stats ────────────────────────────────────────────────────────────────────
$stats_q = mysqli_query($con, "
    SELECT COUNT(*) as total,
           SUM(CASE WHEN am.registered_status = 'አርሶ አደር' THEN 1 ELSE 0 END) as farmers,
           SUM(CASE WHEN am.registered_status = 'የአርሶ አደር ቤተሰብ' THEN 1 ELSE 0 END) as family
    FROM associationmember am
    LEFT JOIN farmer_association fa ON fa.id = am.assoc_id
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'farmers' => 0, 'family' => 0];

// ─── Handle Delete ────────────────────────────────────────────────────────────
session_write_close(); session_start();
if (!empty($_GET['dfr_del']) && !$can_delete) {
    $_SESSION['dfr_flash'] = '<div class="flash-dfr err"><i class="fas fa-ban"></i> Permission denied: You cannot delete records.</div>';
    header('Location: viewFinance.php'); exit;
}
if (isset($_GET['dfr_del']) && !empty($_GET['dfr_del'])) {
    $del_id = intval($_GET['dfr_del']);
    mysqli_query($con, "DELETE FROM associationmember WHERE id='$del_id' AND users_id='$uid'");
    $_SESSION['dfr_flash'] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Finance record deleted.</div>';
    header('Location: viewFinance.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Finance Records | FUADIMS</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root{--brand:#008785;--brand-dark:#006866;--brand-light:#e6f6f5;--text:#0f172a;--muted:#64748b;--border:#e2e8f0;--bg:#f1f5f9;}
    body{font-family:'Plus Jakarta Sans',sans-serif !important;background:var(--bg);}
    .page-card{background:#fff;border-radius:14px;border:1px solid var(--border);box-shadow:0 2px 8px rgba(15,23,42,.05);margin-bottom:20px;overflow:hidden;}
    .card-header-custom{background:linear-gradient(135deg,#008785 0%,#005a58 100%);padding:20px 24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;}
    .card-header-custom h2{color:#fff;margin:0;font-size:18px;font-weight:700;}
    .card-header-custom p{color:#c7eeec;margin:0;font-size:13px;}
    .stat-chip{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:9999px;padding:4px 14px;color:#fff;font-size:12.5px;font-weight:600;white-space:nowrap;}
    .stat-chips{display:flex;gap:8px;flex-wrap:wrap;}
    .toolbar{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#fafcfd;}
    .toolbar input[type=text],.toolbar select{border:1px solid var(--border);border-radius:8px;padding:7px 12px;font-size:13px;background:#fff;color:var(--text);outline:none;transition:border-color .2s;}
    .toolbar input[type=text]:focus,.toolbar select:focus{border-color:var(--brand);}
    .search-wrap{position:relative;flex:1;min-width:180px;max-width:280px;}
    .search-wrap i{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--muted);}
    .search-wrap input{padding-left:32px;width:100%;}
    .btn-brand{background:var(--brand);color:#fff;border:none;border-radius:8px;padding:7px 18px;font-size:13px;font-weight:600;cursor:pointer;transition:background .2s;display:inline-flex;align-items:center;gap:6px;text-decoration:none !important;}
    .btn-brand:hover{background:var(--brand-dark);color:#fff;}
    .btn-outline-brand{background:#fff;color:var(--brand);border:1.5px solid var(--brand);border-radius:8px;padding:6px 16px;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;}
    .btn-outline-brand:hover{background:var(--brand-light);}
    .btn-export{background:#fff;color:#0f766e;border:1.5px solid #0f766e;border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;transition:all .2s;}
    .btn-export:hover{background:#0f766e;color:#fff;}
    .table-wrap{overflow-x:auto;}
    table.modern{width:100%;border-collapse:collapse;}
    table.modern thead th{background:#f8fafc;color:var(--muted);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;padding:11px 14px;border-bottom:2px solid var(--border);white-space:nowrap;}
    table.modern tbody td{padding:10px 14px;font-size:13px;border-bottom:1px solid #f1f5f9;vertical-align:middle;color:var(--text);}
    table.modern tbody tr:hover{background:#f8fafc;}
    table.modern tbody tr:last-child td{border-bottom:none;}
    .badge-pill{display:inline-block;padding:3px 10px;border-radius:6px;font-size:11px;font-weight:700;}
    .badge-male{background:#e0f2fe;color:#0369a1;} .badge-female{background:#fce7f3;color:#be185d;}
    .badge-status{background:#fef9c3;color:#854d0e;} .badge-finance{background:#ecfdf5;color:#065f46;}
    .badge-family{background:#ede9fe;color:#5b21b6;}
    .pagination-wrap{padding:14px 20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
    .pagination-info{font-size:13px;color:var(--muted);}
    .pagination-nav{display:flex;gap:4px;align-items:center;flex-wrap:wrap;}
    .pag-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border-radius:8px;border:1px solid var(--border);background:#fff;font-size:13px;font-weight:600;color:var(--text);text-decoration:none !important;transition:all .2s;}
    .pag-btn:hover{border-color:var(--brand);color:var(--brand);}
    .pag-btn.active{background:var(--brand);color:#fff;border-color:var(--brand);}
    .pag-btn.disabled{opacity:.4;pointer-events:none;}
    .no-results{text-align:center;padding:48px 20px;color:var(--muted);}
    .no-results i{font-size:36px;margin-bottom:12px;color:#cbd5e1;}
    .btn-tbl-action{width:30px;height:30px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;text-decoration:none !important;transition:all .2s;font-size:12px;border:none;margin:0 2px;}
    .btn-tbl-action.del{background:#fee2e2;color:#dc2626;} .btn-tbl-action.del:hover{background:#dc2626;color:#fff;}
    .flash-dfr{padding:10px 18px;border-radius:10px;margin:10px 20px;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:10px;}
    .flash-dfr.ok{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;}
    .flash-dfr.err{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}
    .sub-info{font-size:11px;color:var(--muted);margin-top:2px;}
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>
  <div class="content-wrapper">
    <div class="content-header pb-0">
      <?php if (!empty($_SESSION['dfr_flash'])) { echo $_SESSION['dfr_flash']; unset($_SESSION['dfr_flash']); } ?>
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-wallet mr-2" style="color:var(--brand);"></i>Finance Records
            </h4>
            <small class="text-muted">DFR Management &bull; Association Finance Registry</small>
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
              <h2><i class="fas fa-wallet mr-2"></i>Finance Records</h2>
              <p>Association member finance registry — <?= number_format($total_rows) ?> record<?= $total_rows != 1 ? 's' : '' ?> found</p>
            </div>
            <div class="stat-chips">
              <span class="stat-chip"><i class="fas fa-users mr-1"></i><?= number_format($stats['total']) ?> Total</span>
              <span class="stat-chip"><i class="fas fa-seedling mr-1"></i><?= number_format($stats['farmers']) ?> Farmers</span>
              <span class="stat-chip"><i class="fas fa-home mr-1"></i><?= number_format($stats['family']) ?> Family</span>
            </div>
          </div>

          <form method="GET" action="viewFinance.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput"
                       placeholder="Search code, finance, association, member…"
                       value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach ([10, 25, 50, 100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page == $pp ? 'selected' : '' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-brand"><i class="fas fa-search"></i> Search</button>
              <?php if (!empty($search)): ?>
                <a href="viewFinance.php" class="btn-outline-brand"><i class="fas fa-times"></i> Clear</a>
              <?php endif; ?>
              <input type="hidden" name="page" value="1">
            </div>
          </form>

          <div class="table-wrap">
            <table class="modern">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Code</th>
                  <th>Finance</th>
                  <th>Association</th>
                  <th>Year</th>
                  <th>Member</th>
                  <th>Gender</th>
                  <th>Status</th>
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Zone</th>
                  <th>Phone</th>
                  <th>Work Subcity</th>
                  <th>Work Woreda</th>
                  <?php if ($can_delete): ?><th style="text-align:center;">Action</th><?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($records)): ?>
                  <tr><td colspan="<?= $can_delete ? 15 : 14 ?>">
                    <div class="no-results">
                      <i class="fas fa-wallet d-block"></i>
                      <p>No finance records found<?= !empty($search) ? ' for &ldquo;' . htmlspecialchars($search) . '&rdquo;' : '' ?></p>
                    </div>
                  </td></tr>
                <?php else: ?>
                  <?php $rn = $offset; foreach ($records as $row): $rn++; ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                      <td><code style="background:#f1f5f9;padding:2px 7px;border-radius:4px;font-size:11.5px;"><?= htmlspecialchars($row['code'] ?? '-') ?></code></td>
                      <td>
                        <?php if (!empty($row['finance'])): ?>
                          <span class="badge-pill badge-finance"><?= htmlspecialchars($row['finance']) ?></span>
                        <?php else: ?>
                          <span class="text-muted">—</span>
                        <?php endif; ?>
                      </td>
                      <td style="font-weight:600;max-width:160px;"><?= htmlspecialchars($row['association_name'] ?? 'N/A') ?></td>
                      <td><?= htmlspecialchars($row['association_year'] ?? '—') ?></td>
                      <td style="font-weight:600;">
                        <?= htmlspecialchars($row['member_fullname'] ?? '—') ?>
                      </td>
                      <td>
                        <?php $g = strtolower($row['member_gender'] ?? ''); ?>
                        <?php if ($g === 'male' || $g === 'ወንድ'): ?>
                          <span class="badge-pill badge-male"><?= htmlspecialchars($row['member_gender']) ?></span>
                        <?php elseif ($g === 'female' || $g === 'ሴት'): ?>
                          <span class="badge-pill badge-female"><?= htmlspecialchars($row['member_gender']) ?></span>
                        <?php else: ?>
                          <span class="text-muted">—</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php $st_cls = ($row['registered_status'] ?? '') === 'አርሶ አደር' ? 'badge-status' : 'badge-family'; ?>
                        <span class="badge-pill <?= $st_cls ?>"><?= htmlspecialchars($row['registered_status'] ?? '—') ?></span>
                      </td>
                      <td><?= htmlspecialchars($row['subcityname'] ?? '—') ?></td>
                      <td><?= htmlspecialchars($row['woredaname'] ?? '—') ?></td>
                      <td><?= htmlspecialchars($row['zones'] ?? '—') ?></td>
                      <td><?= htmlspecialchars($row['phone'] ?? '—') ?></td>
                      <td><?= htmlspecialchars($row['work_subcity'] ?? '—') ?></td>
                      <td><?= htmlspecialchars($row['work_woreda'] ?? '—') ?></td>
                      <?php if ($can_delete): ?>
                        <td style="text-align:center;">
                          <a href="viewFinance.php?dfr_del=<?= $row['id'] ?>"
                             class="btn-tbl-action del"
                             title="Delete"
                             onclick="return confirm('Delete this record?')">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div class="pagination-wrap">
            <div class="pagination-info">
              Showing <strong><?= $total_rows > 0 ? ($offset + 1) : 0 ?>&#8211;<?= min($offset + $per_page, $total_rows) ?></strong>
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
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script>
var searchTimer;
document.getElementById('searchInput').addEventListener('input', function(){
  clearTimeout(searchTimer);
  searchTimer = setTimeout(function(){
    document.querySelector('input[name="page"]').value = 1;
    document.getElementById('filterForm').submit();
  }, 400);
});
</script>
</body>
</html>
