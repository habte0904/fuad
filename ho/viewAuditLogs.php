<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

// Restrict access to Administrator role
$chk_u  = mysqli_query($con, "SELECT userStatus FROM users WHERE id='$uid' LIMIT 1");
$u_role = mysqli_fetch_assoc($chk_u)['userStatus'] ?? '';
if ($u_role !== 'admin') {
    header('location:indexhigher.php');
    exit;
}

// ── Filters & Pagination ─────────────────────────────────────────────────────
$per_page      = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;
$page          = max(1, (int)($_GET['page']        ?? 1));
$search        = trim($_GET['search']       ?? '');
$filter_table  = trim($_GET['table_name']   ?? '');
$filter_action = trim($_GET['action_type']  ?? '');
$filter_date   = trim($_GET['filter_date']  ?? '');

// ── WHERE builder ────────────────────────────────────────────────────────────
$wp = [];
if (!empty($search)) {
    $se = mysqli_real_escape_string($con, $search);
    $wp[] = "(u.firstname LIKE '%$se%' OR u.lastname LIKE '%$se%' OR u.userid LIKE '%$se%' OR a.record_id LIKE '%$se%' OR a.table_name LIKE '%$se%')";
}
if ($filter_table  !== '' && $filter_table  !== 'All') { $wp[] = "a.table_name='".mysqli_real_escape_string($con,$filter_table)."'"; }
if ($filter_action !== '' && $filter_action !== 'All') { $wp[] = "a.action_type='".mysqli_real_escape_string($con,$filter_action)."'"; }
if (!empty($filter_date)) { $wp[] = "DATE(a.changed_at)='".mysqli_real_escape_string($con,$filter_date)."'"; }
$where_sql = !empty($wp) ? 'WHERE '.implode(' AND ',$wp) : '';

// ── Summary stats ────────────────────────────────────────────────────────────
$stat_total   = (int)mysqli_fetch_row(mysqli_query($con,"SELECT COUNT(*) FROM system_audit_logs"))[0];
$stat_today   = (int)mysqli_fetch_row(mysqli_query($con,"SELECT COUNT(*) FROM system_audit_logs WHERE DATE(changed_at)=CURDATE()"))[0];
$stat_insert  = (int)mysqli_fetch_row(mysqli_query($con,"SELECT COUNT(*) FROM system_audit_logs WHERE action_type='INSERT'"))[0];
$stat_update  = (int)mysqli_fetch_row(mysqli_query($con,"SELECT COUNT(*) FROM system_audit_logs WHERE action_type='UPDATE'"))[0];
$stat_delete  = (int)mysqli_fetch_row(mysqli_query($con,"SELECT COUNT(*) FROM system_audit_logs WHERE action_type='DELETE'"))[0];

// ── Count filtered ───────────────────────────────────────────────────────────
$cr = mysqli_query($con,"SELECT COUNT(*) FROM system_audit_logs a LEFT JOIN users u ON u.id=a.changed_by $where_sql");
$total_rows  = (int)mysqli_fetch_row($cr)[0];
$total_pages = max(1, ceil($total_rows / $per_page));
$page        = min($page, $total_pages);
$offset      = ($page - 1) * $per_page;

// ── Fetch logs ───────────────────────────────────────────────────────────────
$logs_q = mysqli_query($con,"
    SELECT a.*, u.firstname, u.lastname, u.email, u.userid AS user_code, u.userStatus
    FROM system_audit_logs a
    LEFT JOIN users u ON u.id = a.changed_by
    $where_sql
    ORDER BY a.id DESC
    LIMIT $per_page OFFSET $offset
");

// ── Distinct tables for dropdown ─────────────────────────────────────────────
$tq = mysqli_query($con,"SELECT DISTINCT table_name FROM system_audit_logs ORDER BY table_name ASC");
$table_options = [];
while ($t = mysqli_fetch_assoc($tq)) $table_options[] = $t['table_name'];

// ── Diff generator ───────────────────────────────────────────────────────────
function buildDiff($old_json, $new_json, $action) {
    // Fields to skip (internal/timestamps)
    $skip = ['update_time','created_at','reg_time','changed_at'];

    if ($action === 'DELETE') {
        $data = json_decode($old_json, true) ?: [];
        return ['type'=>'delete','fields'=>$data,'changes'=>[]];
    }
    if ($action === 'INSERT') {
        $data = json_decode($new_json, true) ?: [];
        return ['type'=>'insert','fields'=>$data,'changes'=>[]];
    }

    // UPDATE
    $old = json_decode($old_json, true) ?: [];
    $new = json_decode($new_json, true) ?: [];
    $changes = [];
    foreach ($new as $k => $v) {
        if (in_array($k, $skip)) continue;
        $ov = $old[$k] ?? null;
        if ($ov !== $v) {
            $changes[$k] = ['old' => $ov, 'new' => $v];
        }
    }
    return ['type'=>'update','fields'=>$new,'changes'=>$changes];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>System Audit Logs | FUADIMS Security</title>
  <meta name="description" content="Full system audit trail - track every database change, who made it, and exactly what changed.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root {
      --brand: #008785; --brand-dark: #005a58; --brand-light: #e6f6f5;
      --insert: #16a34a; --insert-bg: #f0fdf4; --insert-border: #bbf7d0;
      --update: #2563eb; --update-bg: #eff6ff; --update-border: #bfdbfe;
      --delete: #dc2626; --delete-bg: #fef2f2; --delete-border: #fecaca;
      --bg: #f1f5f9; --card-bg: #fff;
      --border: #e2e8f0; --muted: #64748b; --text: #0f172a;
      --radius: 12px; --mono: ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background: var(--bg); color: var(--text); }

    /* ── Hero banner ── */
    .audit-hero {
      background: linear-gradient(135deg, var(--brand) 0%, var(--brand-dark) 100%);
      border-radius: var(--radius); padding: 22px 28px; color: #fff;
      margin-bottom: 20px; box-shadow: 0 8px 24px -4px rgba(0,135,133,.28);
      position: relative; overflow: hidden;
    }
    .audit-hero::after {
      content:''; position:absolute; top:-60px; right:-60px;
      width:250px; height:250px; background:rgba(255,255,255,.07); border-radius:50%;
    }
    .audit-hero h2 { font-size: 1.4rem; font-weight: 800; margin:0; }
    .audit-hero p  { margin: 4px 0 0; font-size: 13px; color: rgba(255,255,255,.75); }

    /* ── Stat cards ── */
    .stat-row { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:20px; }
    .stat-card {
      flex:1; min-width:120px; background:var(--card-bg); border:1px solid var(--border);
      border-radius:10px; padding:14px 18px; box-shadow:0 2px 8px rgba(0,0,0,.04);
      display:flex; align-items:center; gap:14px; transition:box-shadow .2s;
    }
    .stat-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); }
    .stat-icon { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0; }
    .stat-icon.total  { background:var(--brand-light);    color:var(--brand);   }
    .stat-icon.today  { background:#fef3c7;               color:#b45309;        }
    .stat-icon.ins    { background:var(--insert-bg);      color:var(--insert);  }
    .stat-icon.upd    { background:var(--update-bg);      color:var(--update);  }
    .stat-icon.del    { background:var(--delete-bg);      color:var(--delete);  }
    .stat-num  { font-size:22px; font-weight:800; line-height:1; }
    .stat-lbl  { font-size:11px; color:var(--muted); font-weight:600; text-transform:uppercase; letter-spacing:.04em; margin-top:2px; }

    /* ── Main card ── */
    .main-card { background:var(--card-bg); border:1px solid var(--border); border-radius:var(--radius); overflow:hidden; box-shadow:0 4px 18px rgba(0,0,0,.05); }

    /* ── Filter toolbar ── */
    .filter-bar { padding:14px 20px; border-bottom:1px solid var(--border); display:flex; flex-wrap:wrap; gap:10px; align-items:center; background:#fafcff; }
    .filter-bar input, .filter-bar select {
      border:1.5px solid var(--border); border-radius:8px; padding:7px 12px;
      font-size:13px; color:var(--text); background:#fff; outline:none;
      font-family:'Plus Jakarta Sans',sans-serif; transition:border-color .2s;
    }
    .filter-bar input:focus, .filter-bar select:focus { border-color:var(--brand); box-shadow:0 0 0 3px rgba(0,135,133,.12); }
    .search-wrap { position:relative; flex:1; min-width:200px; }
    .search-wrap i { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:13px; }
    .search-wrap input { padding-left:34px; width:100%; }
    .btn-filter { background:var(--brand); color:#fff; border:none; border-radius:8px; padding:7px 16px; font-size:13px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:background .2s; }
    .btn-filter:hover { background:var(--brand-dark); }
    .btn-clear { background:#fff; color:var(--muted); border:1.5px solid var(--border); border-radius:8px; padding:7px 12px; font-size:13px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:5px; }
    .btn-clear:hover { border-color:var(--brand); color:var(--brand); }

    /* ── Active filter chips ── */
    .filter-chips { padding:8px 20px; border-bottom:1px solid var(--border); display:flex; gap:8px; flex-wrap:wrap; align-items:center; background:#f8fafc; font-size:12px; }
    .filter-chip { background:var(--brand-light); color:var(--brand-dark); border:1px solid #b2e4e2; border-radius:20px; padding:3px 10px; font-weight:600; display:inline-flex; align-items:center; gap:5px; }
    .filter-chip a { color:inherit; text-decoration:none; font-weight:800; }

    /* ── Table ── */
    .audit-table { width:100%; border-collapse:collapse; font-size:13px; }
    .audit-table thead th {
      background:#f8fafc; color:#475569; font-size:10.5px; font-weight:700;
      text-transform:uppercase; letter-spacing:.06em; padding:11px 14px;
      border-bottom:2px solid var(--border); white-space:nowrap; position:sticky; top:0; z-index:1;
    }
    .audit-table tbody td { padding:12px 14px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
    .audit-table tbody tr:hover { background:#f8fafc; }
    .audit-table tbody tr.row-insert { border-left:3px solid var(--insert); }
    .audit-table tbody tr.row-update { border-left:3px solid var(--update); }
    .audit-table tbody tr.row-delete { border-left:3px solid var(--delete); }

    /* ── Action badges ── */
    .badge-action { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:20px; font-size:10.5px; font-weight:700; letter-spacing:.04em; white-space:nowrap; }
    .badge-insert { background:var(--insert-bg); color:var(--insert); border:1px solid var(--insert-border); }
    .badge-update { background:var(--update-bg); color:var(--update); border:1px solid var(--update-border); }
    .badge-delete { background:var(--delete-bg); color:var(--delete); border:1px solid var(--delete-border); }

    /* ── Table pill ── */
    .table-pill { display:inline-block; background:#f1f5f9; color:#334155; border:1px solid #e2e8f0; border-radius:6px; padding:3px 8px; font-family:var(--mono); font-size:11px; font-weight:600; }

    /* ── Diff panel ── */
    .diff-panel { font-size:12.5px; }
    .diff-summary { margin-bottom:6px; font-weight:600; color:var(--muted); font-size:11.5px; }

    /* Before/After grid */
    .diff-field-row { display:grid; grid-template-columns:120px 1fr 16px 1fr; align-items:center; gap:6px; background:#f8fafc; border:1px solid var(--border); border-radius:7px; padding:6px 10px; margin-bottom:5px; font-family:var(--mono); font-size:11.5px; }
    .diff-field-row:last-child { margin-bottom:0; }
    .diff-key   { font-weight:700; color:#334155; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-family:var(--mono); }
    .diff-old   { background:#fef2f2; color:#991b1b; padding:2px 7px; border-radius:5px; text-decoration:line-through; overflow-wrap:break-word; word-break:break-all; max-width:200px; }
    .diff-new   { background:#f0fdf4; color:#166534; padding:2px 7px; border-radius:5px; font-weight:700; overflow-wrap:break-word; word-break:break-all; max-width:200px; }
    .diff-arrow { color:var(--muted); font-size:10px; text-align:center; }

    /* Insert/Delete full data */
    .diff-json-toggle { background:none; border:none; color:var(--brand); font-size:12px; font-weight:600; cursor:pointer; padding:0; display:inline-flex; align-items:center; gap:4px; font-family:'Plus Jakarta Sans',sans-serif; }
    .diff-json-toggle:hover { text-decoration:underline; }
    .diff-json-box { display:none; margin-top:8px; background:#1e293b; color:#e2e8f0; border-radius:8px; padding:12px 14px; font-family:var(--mono); font-size:11px; max-height:200px; overflow-y:auto; white-space:pre-wrap; word-break:break-all; }
    .diff-json-box.open { display:block; }

    /* No-changes note */
    .diff-no-change { color:var(--muted); font-size:12px; font-style:italic; display:flex; align-items:center; gap:6px; }

    /* ── User cell ── */
    .user-chip { display:flex; align-items:center; gap:8px; }
    .user-avatar { width:32px; height:32px; border-radius:50%; background:var(--brand-light); color:var(--brand); font-weight:700; font-size:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
    .user-name  { font-weight:600; color:var(--text); font-size:12.5px; }
    .user-meta  { font-size:11px; color:var(--muted); }

    /* ── Timestamp cell ── */
    .ts-date { font-weight:600; font-size:12.5px; }
    .ts-time { font-size:11.5px; color:var(--muted); }
    .ts-ago  { font-size:10.5px; color:#94a3b8; margin-top:1px; }

    /* ── Pagination ── */
    .pag-wrap { padding:12px 20px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; background:#fafcff; }
    .pag-info { font-size:12.5px; color:var(--muted); }
    .pag-nav  { display:flex; gap:4px; }
    .pag-btn  { display:inline-flex; align-items:center; justify-content:center; min-width:32px; height:32px; padding:0 8px; border-radius:6px; border:1px solid var(--border); background:#fff; font-size:12px; font-weight:600; color:var(--text); text-decoration:none; transition:all .18s; }
    .pag-btn:hover:not(.disabled):not(.active) { border-color:var(--brand); color:var(--brand); }
    .pag-btn.active  { background:var(--brand); color:#fff; border-color:var(--brand); }
    .pag-btn.disabled { opacity:.4; pointer-events:none; }

    /* ── Empty state ── */
    .empty-state { text-align:center; padding:60px 20px; color:var(--muted); }
    .empty-state i { font-size:52px; color:#cbd5e1; margin-bottom:16px; }
    .empty-state h5 { font-weight:700; color:#475569; }

    /* ── Record ID badge ── */
    .rec-id { display:inline-block; background:#f1f5f9; color:#475569; font-family:var(--mono); font-size:11px; border-radius:5px; padding:1px 6px; }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
      <li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a></li>
    </ul>
    <ul class="navbar-nav ml-auto">
      <li class="nav-item"><a href="indexhigher.php" class="nav-link"><i class="fas fa-home"></i></a></li>
      <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i></a></li>
    </ul>
  </nav>

  <?php include("includes/sidebar.php") ?>

  <div class="content-wrapper">
    <section class="content pt-3">
      <div class="container-fluid">

        <!-- Hero -->
        <div class="audit-hero">
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
              <div style="width:52px;height:52px;border-radius:12px;background:rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">
                <i class="fas fa-shield-alt"></i>
              </div>
              <div>
                <h2>System Audit Trail</h2>
                <p><i class="fas fa-database mr-1"></i> Every database change is recorded — who, what, when, and exactly what changed (before &amp; after).</p>
              </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span style="background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);border-radius:20px;padding:5px 14px;font-size:12px;font-weight:700;">
                <i class="fas fa-lock mr-1"></i> Admin Only
              </span>
              <span style="background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);border-radius:20px;padding:5px 14px;font-size:12px;font-weight:700;">
                <i class="fas fa-history mr-1"></i> <?= number_format($stat_total) ?> Total Logs
              </span>
            </div>
          </div>
        </div>

        <!-- Stat cards -->
        <div class="stat-row">
          <div class="stat-card">
            <div class="stat-icon total"><i class="fas fa-database"></i></div>
            <div><div class="stat-num"><?= number_format($stat_total) ?></div><div class="stat-lbl">Total Logs</div></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon today"><i class="fas fa-calendar-day"></i></div>
            <div><div class="stat-num"><?= number_format($stat_today) ?></div><div class="stat-lbl">Today</div></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon ins"><i class="fas fa-plus-circle"></i></div>
            <div><div class="stat-num"><?= number_format($stat_insert) ?></div><div class="stat-lbl">Inserts</div></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon upd"><i class="fas fa-edit"></i></div>
            <div><div class="stat-num"><?= number_format($stat_update) ?></div><div class="stat-lbl">Updates</div></div>
          </div>
          <div class="stat-card">
            <div class="stat-icon del"><i class="fas fa-trash-alt"></i></div>
            <div><div class="stat-num"><?= number_format($stat_delete) ?></div><div class="stat-lbl">Deletes</div></div>
          </div>
        </div>

        <!-- Main card -->
        <div class="main-card">

          <!-- Filter bar -->
          <form method="GET" id="filterForm">
            <div class="filter-bar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search user, record ID, or table…" value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="table_name" onchange="this.form.submit()">
                <option value="All">All Tables</option>
                <?php foreach ($table_options as $t): ?>
                  <option value="<?= htmlspecialchars($t) ?>" <?= $filter_table === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                <?php endforeach; ?>
              </select>
              <select name="action_type" onchange="this.form.submit()">
                <option value="All">All Actions</option>
                <option value="INSERT" <?= $filter_action==='INSERT' ? 'selected':'' ?>>INSERT (Created)</option>
                <option value="UPDATE" <?= $filter_action==='UPDATE' ? 'selected':'' ?>>UPDATE (Modified)</option>
                <option value="DELETE" <?= $filter_action==='DELETE' ? 'selected':'' ?>>DELETE (Removed)</option>
              </select>
              <input type="date" name="filter_date" value="<?= htmlspecialchars($filter_date) ?>" title="Filter by date" onchange="this.form.submit()">
              <select name="per_page" onchange="this.form.submit()">
                <?php foreach ([10,25,50,100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page==$pp ? 'selected':'' ?>><?= $pp ?>/page</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Search</button>
              <?php if (!empty($search)||($filter_table&&$filter_table!=='All')||($filter_action&&$filter_action!=='All')||!empty($filter_date)): ?>
                <a href="viewAuditLogs.php" class="btn-clear"><i class="fas fa-times"></i> Clear</a>
              <?php endif; ?>
              <input type="hidden" name="page" value="1">
            </div>
          </form>

          <!-- Active filter chips -->
          <?php if (!empty($search)||($filter_table&&$filter_table!=='All')||($filter_action&&$filter_action!=='All')||!empty($filter_date)): ?>
          <div class="filter-chips">
            <span style="color:var(--muted);font-size:11px;font-weight:700;">FILTERS:</span>
            <?php if (!empty($search)): ?>
              <span class="filter-chip"><i class="fas fa-search"></i> "<?= htmlspecialchars($search) ?>" <a href="?<?= http_build_query(array_merge($_GET,['search'=>'','page'=>1])) ?>">×</a></span>
            <?php endif; ?>
            <?php if ($filter_table && $filter_table !== 'All'): ?>
              <span class="filter-chip"><i class="fas fa-table"></i> <?= htmlspecialchars($filter_table) ?> <a href="?<?= http_build_query(array_merge($_GET,['table_name'=>'All','page'=>1])) ?>">×</a></span>
            <?php endif; ?>
            <?php if ($filter_action && $filter_action !== 'All'): ?>
              <span class="filter-chip"><i class="fas fa-bolt"></i> <?= htmlspecialchars($filter_action) ?> <a href="?<?= http_build_query(array_merge($_GET,['action_type'=>'All','page'=>1])) ?>">×</a></span>
            <?php endif; ?>
            <?php if (!empty($filter_date)): ?>
              <span class="filter-chip"><i class="fas fa-calendar"></i> <?= htmlspecialchars($filter_date) ?> <a href="?<?= http_build_query(array_merge($_GET,['filter_date'=>'','page'=>1])) ?>">×</a></span>
            <?php endif; ?>
            <span style="color:var(--muted);font-size:11px;margin-left:4px;"><?= number_format($total_rows) ?> result<?= $total_rows!==1?'s':'' ?></span>
          </div>
          <?php endif; ?>

          <!-- Table -->
          <div style="overflow-x:auto;">
            <table class="audit-table">
              <thead>
                <tr>
                  <th style="width:130px;">Timestamp</th>
                  <th style="width:160px;">Performed By</th>
                  <th style="width:90px;">Action</th>
                  <th style="width:130px;">Table / Record</th>
                  <th>Changes (Before → After)</th>
                </tr>
              </thead>
              <tbody>
                <?php if (mysqli_num_rows($logs_q) > 0):
                  while ($row = mysqli_fetch_assoc($logs_q)):
                    $action = $row['action_type'];
                    $diff   = buildDiff($row['old_data'], $row['new_data'], $action);
                    $rowClass = $action === 'INSERT' ? 'row-insert' : ($action === 'DELETE' ? 'row-delete' : 'row-update');
                    $badgeClass = $action === 'INSERT' ? 'badge-insert' : ($action === 'DELETE' ? 'badge-delete' : 'badge-update');
                    $badgeIcon  = $action === 'INSERT' ? 'fa-plus-circle' : ($action === 'DELETE' ? 'fa-trash-alt' : 'fa-pen');
                    $initials = strtoupper(substr($row['firstname'] ?? 'S', 0, 1) . substr($row['lastname'] ?? 'Y', 0, 1));
                    $logId = 'log_' . $row['id'];
                ?>
                  <tr class="<?= $rowClass ?>">

                    <!-- Timestamp -->
                    <td>
                      <div class="ts-date"><?= date('M d, Y', strtotime($row['changed_at'])) ?></div>
                      <div class="ts-time"><i class="far fa-clock mr-1"></i><?= date('h:i:s A', strtotime($row['changed_at'])) ?></div>
                      <div class="ts-ago"><?php
                        $diff_secs = time() - strtotime($row['changed_at']);
                        if ($diff_secs < 60) echo $diff_secs.'s ago';
                        elseif ($diff_secs < 3600) echo floor($diff_secs/60).'m ago';
                        elseif ($diff_secs < 86400) echo floor($diff_secs/3600).'h ago';
                        else echo floor($diff_secs/86400).'d ago';
                      ?></div>
                    </td>

                    <!-- User -->
                    <td>
                      <div class="user-chip">
                        <div class="user-avatar"><?= $initials ?></div>
                        <div>
                          <?php if ($row['firstname']): ?>
                            <div class="user-name"><?= htmlspecialchars($row['firstname'].' '.$row['lastname']) ?></div>
                            <div class="user-meta"><i class="fas fa-id-badge mr-1"></i><?= htmlspecialchars($row['user_code'] ?? '#'.$row['changed_by']) ?></div>
                            <?php if (!empty($row['userStatus'])): ?>
                              <div class="user-meta text-capitalize"><?= htmlspecialchars($row['userStatus']) ?></div>
                            <?php endif; ?>
                          <?php else: ?>
                            <div class="user-name">System</div>
                            <div class="user-meta">Automated / Internal</div>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>

                    <!-- Action -->
                    <td><span class="badge-action <?= $badgeClass ?>"><i class="fas <?= $badgeIcon ?>"></i> <?= $action ?></span></td>

                    <!-- Table / Record -->
                    <td>
                      <span class="table-pill"><?= htmlspecialchars($row['table_name']) ?></span><br>
                      <span class="rec-id" style="margin-top:5px;display:inline-block;">ID: <?= (int)$row['record_id'] ?></span>
                    </td>

                    <!-- Diff -->
                    <td class="diff-panel">
                      <?php if ($action === 'UPDATE'): ?>
                        <?php if (empty($diff['changes'])): ?>
                          <div class="diff-no-change">
                            <i class="fas fa-check-circle text-muted"></i>
                            No significant field changes (only timestamps updated).
                          </div>
                        <?php else: ?>
                          <div class="diff-summary">
                            <i class="fas fa-exchange-alt mr-1" style="color:var(--update);"></i>
                            <?= count($diff['changes']) ?> field<?= count($diff['changes'])>1?'s':'' ?> changed
                          </div>
                          <?php foreach ($diff['changes'] as $field => $vals): ?>
                            <div class="diff-field-row">
                              <span class="diff-key" title="<?= htmlspecialchars($field) ?>"><?= htmlspecialchars($field) ?></span>
                              <span class="diff-old"><?= $vals['old'] === null ? '<em>null</em>' : (htmlspecialchars($vals['old']) ?: '<em>empty</em>') ?></span>
                              <span class="diff-arrow"><i class="fas fa-arrow-right"></i></span>
                              <span class="diff-new"><?= $vals['new'] === null ? '<em>null</em>' : (htmlspecialchars($vals['new']) ?: '<em>empty</em>') ?></span>
                            </div>
                          <?php endforeach; ?>
                        <?php endif; ?>

                      <?php elseif ($action === 'INSERT'): ?>
                        <div class="diff-summary" style="color:var(--insert);">
                          <i class="fas fa-plus-circle mr-1"></i>
                          New record created with <?= count($diff['fields']) ?> fields.
                        </div>
                        <button class="diff-json-toggle" onclick="toggleJson('<?= $logId ?>')">
                          <i class="fas fa-chevron-down" id="ico_<?= $logId ?>"></i> View record data
                        </button>
                        <div class="diff-json-box" id="<?= $logId ?>"><?= htmlspecialchars(json_encode(json_decode($row['new_data']), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></div>

                      <?php elseif ($action === 'DELETE'): ?>
                        <div class="diff-summary" style="color:var(--delete);">
                          <i class="fas fa-trash-alt mr-1"></i>
                          Record permanently deleted (<?= count($diff['fields']) ?> fields captured).
                        </div>
                        <button class="diff-json-toggle" onclick="toggleJson('<?= $logId ?>')">
                          <i class="fas fa-chevron-down" id="ico_<?= $logId ?>"></i> View deleted data
                        </button>
                        <div class="diff-json-box" id="<?= $logId ?>"><?= htmlspecialchars(json_encode(json_decode($row['old_data']), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></div>
                      <?php endif; ?>
                    </td>

                  </tr>
                <?php endwhile; else: ?>
                  <tr>
                    <td colspan="5">
                      <div class="empty-state">
                        <i class="fas fa-shield-alt d-block"></i>
                        <h5>No Audit Logs Found</h5>
                        <p>No records match your current filters. Try adjusting the search or clearing filters.</p>
                        <a href="viewAuditLogs.php" class="btn-clear mt-2"><i class="fas fa-times mr-1"></i> Clear all filters</a>
                      </div>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div class="pag-wrap">
            <div class="pag-info">
              Showing <strong><?= $total_rows > 0 ? $offset+1 : 0 ?>–<?= min($offset+$per_page,$total_rows) ?></strong>
              of <strong><?= number_format($total_rows) ?></strong> log entries
            </div>
            <div class="pag-nav">
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>1])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>"><i class="fas fa-angle-double-left"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>max(1,$page-1)])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>"><i class="fas fa-angle-left"></i></a>
              <?php for ($p=max(1,$page-2);$p<=min($total_pages,$page+2);$p++): ?>
                <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>" class="pag-btn <?= $p==$page?'active':'' ?>"><?= $p ?></a>
              <?php endfor; ?>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>min($total_pages,$page+1)])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>"><i class="fas fa-angle-right"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>$total_pages])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>"><i class="fas fa-angle-double-right"></i></a>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

  <?php include("includes/footer.php"); ?>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
<script>
// Auto-submit search with debounce
let _st = null;
document.getElementById('searchInput').addEventListener('input', function() {
  clearTimeout(_st);
  _st = setTimeout(() => document.getElementById('filterForm').submit(), 420);
});

// Toggle JSON viewer
function toggleJson(id) {
  const box = document.getElementById(id);
  const ico = document.getElementById('ico_' + id);
  const isOpen = box.classList.contains('open');
  box.classList.toggle('open', !isOpen);
  ico.className = isOpen ? 'fas fa-chevron-down' : 'fas fa-chevron-up';
}
</script>
</body>
</html>
