<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}

// Fetch creator info to verify permissions and woreda
$creator_q = mysqli_query($con, "SELECT * FROM users WHERE id='$uid' LIMIT 1");
$creator   = mysqli_fetch_assoc($creator_q);
$creator_ad  = ($creator['adModule'] ?? '') === 'on';
$creator_ld  = ($creator['ldModule'] ?? '') === 'on';
$creator_dfr = ($creator['fdrModule'] ?? '') === 'on';

$errormsg = "";
$successmsg = "";

// Handle User Update via Modal
if (isset($_POST['update_user'])) {
    $edit_id   = (int)($_POST['edit_id'] ?? 0);
    $firstname = mysqli_real_escape_string($con, trim($_POST['firstname'] ?? ''));
    $lastname  = mysqli_real_escape_string($con, trim($_POST['lastname'] ?? ''));
    $phone     = mysqli_real_escape_string($con, trim($_POST['phone'] ?? ''));
    $gender    = mysqli_real_escape_string($con, trim($_POST['gender'] ?? 'male'));
    $status    = mysqli_real_escape_string($con, trim($_POST['status'] ?? 'user'));
    
    // Module permissions (only assign if creator is allowed)
    $ad_val  = ($creator_ad && isset($_POST['adModule'])) ? 'on' : '';
    $ld_val  = ($creator_ld && isset($_POST['ldModule'])) ? 'on' : '';
    $dfr_val = ($creator_dfr && isset($_POST['fdrModule'])) ? 'on' : '';

    if ($edit_id > 0 && !empty($firstname) && !empty($lastname)) {
        // Verify user was created by this admin or this admin is super admin
        $chk = mysqli_query($con, "SELECT id FROM users WHERE id='$edit_id' AND prv_id='$uid' LIMIT 1");
        if ($chk && mysqli_num_rows($chk) > 0) {
            $up_sql = "UPDATE users SET 
                       firstname='$firstname',
                       lastname='$lastname',
                       phone='$phone',
                       genders='$gender',
                       userStatus='$status',
                       adModule='$ad_val',
                       ldModule='$ld_val',
                       fdrModule='$dfr_val'
                       WHERE id='$edit_id' AND prv_id='$uid'";
            if (mysqli_query($con, $up_sql)) {
                $successmsg = "User account updated successfully!";
            } else {
                $errormsg = "Database update error: " . mysqli_error($con);
            }
        } else {
            $errormsg = "Permission denied: You can only edit users created under your administration.";
        }
    } else {
        $errormsg = "Please provide both First Name and Last Name.";
    }
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page          = max(1, (int)($_GET['page'] ?? 1));
$search        = trim($_GET['search'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_gender = trim($_GET['gender'] ?? '');

// Build WHERE clause
$where_parts = ["u.prv_id = '$uid'"];

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(u.firstname LIKE '%$search_escaped%' OR u.lastname LIKE '%$search_escaped%' OR u.email LIKE '%$search_escaped%' OR u.userid LIKE '%$search_escaped%' OR u.phone LIKE '%$search_escaped%')";
}

if (!empty($filter_status) && $filter_status !== 'All') {
    $status_esc = mysqli_real_escape_string($con, $filter_status);
    $where_parts[] = "u.userStatus = '$status_esc'";
}

if (!empty($filter_gender) && $filter_gender !== 'All') {
    $gender_esc = mysqli_real_escape_string($con, $filter_gender);
    $where_parts[] = "u.genders = '$gender_esc'";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT u.id, u.userid, u.firstname, u.lastname, u.email, u.phone, u.genders, u.userStatus, 
               w.woredaname, u.adModule, u.ldModule, u.fdrModule, u.register_time
        FROM users u
        LEFT JOIN woreda w ON w.id = u.woreda_id
        $where_sql
        ORDER BY u.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=woreda_users_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'User ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Gender', 'Role / Status', 'Workplace Woreda', 'AD Module', 'LD Module', 'DFR Module', 'Registered Date']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        fputcsv($out, [
            $n,
            $row['userid'] ?? ('WU00' . $row['id']),
            $row['firstname'],
            $row['lastname'],
            $row['email'],
            $row['phone'],
            ucfirst($row['genders'] ?? ''),
            ucfirst($row['userStatus'] ?? 'User'),
            $row['woredaname'] ?? 'N/A',
            ($row['adModule'] === 'on') ? 'Enabled' : 'Disabled',
            ($row['ldModule'] === 'on') ? 'Enabled' : 'Disabled',
            ($row['fdrModule'] === 'on') ? 'Enabled' : 'Disabled',
            $row['register_time'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "SELECT COUNT(*) FROM users u $where_sql");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Fetch Users with Woreda Join ───────────────────────────────────────────
$users_list = [];
$q = mysqli_query($con, "
    SELECT u.*, w.woredaname
    FROM users u
    LEFT JOIN woreda w ON w.id = u.woreda_id
    $where_sql
    ORDER BY u.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $users_list[] = $row;
    }
}

// ─── Stats for Summary Chips ────────────────────────────────────────────────
$stats_q = mysqli_query($con, "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN userStatus='admin' THEN 1 ELSE 0 END) as admins,
        SUM(CASE WHEN userStatus='user' OR userStatus='' OR userStatus IS NULL THEN 1 ELSE 0 END) as regulars,
        SUM(CASE WHEN userStatus='director' THEN 1 ELSE 0 END) as directors
    FROM users u
    $where_sql
");
$stats = mysqli_fetch_assoc($stats_q) ?: ['total' => 0, 'admins' => 0, 'regulars' => 0, 'directors' => 0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Woreda Users Management | FUADIMS</title>
  
  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --brand: #008785;
      --brand-dark: #005a58;
      --brand-light: #e6f6f5;
      --brand-subtle: #f0fdfa;
      --text: #0f172a;
      --muted: #64748b;
      --border: #e2e8f0;
      --bg: #f1f5f9;
      --card-bg: #ffffff;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif !important;
      background: var(--bg);
      color: var(--text);
    }

    .content-wrapper {
      background-color: var(--bg) !important;
      padding-bottom: 40px;
    }

    /* Page card */
    .page-card {
      background: #fff;
      border-radius: 14px;
      border: 1px solid var(--border);
      box-shadow: 0 2px 8px rgba(15, 23, 42, .05);
      margin-bottom: 24px;
      overflow: hidden;
    }

    .page-card .card-header-custom {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      padding: 20px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 14px;
    }

    .page-card .card-header-custom h2 {
      color: #fff;
      margin: 0;
      font-size: 19px;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .page-card .card-header-custom p {
      color: #c7eeec;
      margin: 3px 0 0;
      font-size: 13px;
    }

    /* Stat chips */
    .stat-chips-group {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .stat-chip {
      background: rgba(255, 255, 255, .15);
      border: 1px solid rgba(255, 255, 255, .25);
      border-radius: 9999px;
      padding: 5px 14px;
      color: #fff;
      font-size: 12.5px;
      font-weight: 600;
      white-space: nowrap;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    /* Toolbar */
    .toolbar {
      padding: 16px 20px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      background: #fafcfd;
    }

    .toolbar input[type=text], .toolbar select {
      border: 1.5px solid var(--border);
      border-radius: 8px;
      padding: 7px 12px;
      font-size: 13px;
      background: #fff;
      color: var(--text);
      outline: none;
      transition: border-color .2s;
    }

    .toolbar input[type=text]:focus, .toolbar select:focus {
      border-color: var(--brand);
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.12);
    }

    .search-wrap {
      position: relative;
      flex: 1;
      min-width: 200px;
      max-width: 320px;
    }

    .search-wrap i {
      position: absolute;
      left: 11px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--muted);
      font-size: 13px;
    }

    .search-wrap input {
      padding-left: 34px !important;
      width: 100%;
    }

    .btn-brand {
      background: var(--brand);
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: 8px 18px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: background .2s, transform .1s;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      text-decoration: none !important;
    }

    .btn-brand:hover {
      background: var(--brand-dark);
      color: #fff;
      transform: translateY(-1px);
    }

    .btn-outline-brand {
      background: #fff;
      color: var(--brand);
      border: 1.5px solid var(--brand);
      border-radius: 8px;
      padding: 7px 16px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: all .2s;
      text-decoration: none !important;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .btn-outline-brand:hover {
      background: var(--brand-light);
    }

    .btn-export {
      background: #fff;
      color: #0f766e;
      border: 1.5px solid #0f766e;
      border-radius: 8px;
      padding: 7px 14px;
      font-size: 13px;
      font-weight: 600;
      text-decoration: none !important;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all .2s;
    }

    .btn-export:hover {
      background: #0f766e;
      color: #fff;
    }

    /* Action icon buttons */
    .btn-tbl-action {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      transition: all .2s;
      text-decoration: none !important;
      font-size: 12.5px;
    }

    .btn-tbl-action.edit   { background: #e0f2fe; color: #0284c7; }
    .btn-tbl-action.perm   { background: #fef3c7; color: #b45309; }
    .btn-tbl-action:hover  { opacity: .85; transform: translateY(-1px); }

    /* Table */
    .table-wrap {
      overflow-x: auto;
    }

    table.modern {
      width: 100%;
      border-collapse: collapse;
    }

    table.modern thead th {
      background: #f8fafc;
      color: var(--muted);
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      padding: 12px 14px;
      border-bottom: 2px solid var(--border);
      white-space: nowrap;
    }

    table.modern tbody td {
      padding: 12px 14px;
      font-size: 13px;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
      color: var(--text);
    }

    table.modern tbody tr:hover {
      background: #f8fafc;
    }

    table.modern tbody tr:last-child td {
      border-bottom: none;
    }

    /* Badges */
    .badge-uid {
      font-family: monospace;
      font-weight: 700;
      font-size: 12px;
      background: #f1f5f9;
      color: #0f172a;
      padding: 3px 8px;
      border-radius: 6px;
      border: 1px solid #e2e8f0;
      letter-spacing: 0.5px;
    }

    .user-avatar-pill {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      background: var(--brand-light);
      color: var(--brand);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: 700;
      flex-shrink: 0;
    }

    .badge-pill {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 3px 8px;
      border-radius: 6px;
      font-size: 11.5px;
      font-weight: 700;
    }

    .badge-admin     { background: #e0f2fe; color: #0369a1; }
    .badge-user      { background: #ecfdf5; color: #065f46; }
    .badge-director  { background: #fef3c7; color: #92400e; }
    .badge-woreda    { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; font-weight: 600; }

    .module-pill {
      font-size: 10.5px;
      font-weight: 700;
      padding: 2px 6px;
      border-radius: 4px;
      margin-right: 3px;
    }
    .module-pill.active-m   { background: #dcfce7; color: #166534; }
    .module-pill.inactive-m { background: #f1f5f9; color: #94a3b8; }

    /* Pagination */
    .pagination-wrap {
      padding: 14px 20px;
      border-top: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
    }

    .pagination-info {
      font-size: 13px;
      color: var(--muted);
    }

    .pagination-nav {
      display: flex;
      gap: 4px;
      align-items: center;
      flex-wrap: wrap;
    }

    .pag-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 34px;
      height: 34px;
      padding: 0 10px;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: #fff;
      font-size: 13px;
      font-weight: 600;
      color: var(--text);
      text-decoration: none !important;
      transition: all .2s;
    }

    .pag-btn:hover {
      border-color: var(--brand);
      color: var(--brand);
    }

    .pag-btn.active {
      background: var(--brand);
      color: #fff;
      border-color: var(--brand);
    }

    .pag-btn.disabled {
      opacity: .4;
      pointer-events: none;
    }

    /* Empty state */
    .no-results {
      text-align: center;
      padding: 48px 20px;
      color: var(--muted);
    }

    .no-results i {
      font-size: 38px;
      margin-bottom: 12px;
      color: #cbd5e1;
    }

    .no-results p {
      font-size: 14px;
      margin: 0;
    }

    /* Alerts */
    .flash-alert {
      padding: 12px 18px;
      border-radius: 10px;
      margin-bottom: 18px;
      font-size: 13.5px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .flash-alert.ok  { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    .flash-alert.err { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

    /* Edit User Modal */
    .user-modal-overlay {
      display: none;
      position: fixed;
      top: 0; left: 0; width: 100%; height: 100%;
      background: rgba(15, 23, 42, .6);
      z-index: 9998;
      backdrop-filter: blur(4px);
      align-items: center;
      justify-content: center;
    }

    .user-modal-overlay.show {
      display: flex;
    }

    .user-modal-box {
      background: #fff;
      border-radius: 16px;
      width: 94%;
      max-width: 600px;
      max-height: 90vh;
      overflow-y: auto;
      box-shadow: 0 25px 60px rgba(15, 23, 42, .25);
      animation: modalSlide .25s ease;
    }

    @keyframes modalSlide {
      from { transform: translateY(-25px); opacity: 0; }
      to   { transform: translateY(0); opacity: 1; }
    }

    .user-modal-head {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      padding: 20px 24px;
      border-radius: 16px 16px 0 0;
      display: flex;
      align-items: center;
      gap: 14px;
      color: #fff;
    }

    .user-modal-head .modal-icon {
      width: 44px;
      height: 44px;
      background: rgba(255, 255, 255, .18);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
    }

    .user-modal-head .modal-title h5 {
      color: #fff;
      margin: 0;
      font-size: 16px;
      font-weight: 700;
    }

    .user-modal-head .modal-title p {
      color: #c7eeec;
      margin: 2px 0 0;
      font-size: 12px;
    }

    .user-modal-close {
      margin-left: auto;
      background: rgba(255, 255, 255, .18);
      border: none;
      border-radius: 8px;
      width: 34px;
      height: 34px;
      color: #fff;
      font-size: 16px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background .2s;
    }

    .user-modal-close:hover {
      background: rgba(255, 255, 255, .3);
    }

    .user-modal-body {
      padding: 22px 24px;
    }

    .modal-grid-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
      margin-bottom: 14px;
    }

    .modal-fg {
      display: flex;
      flex-direction: column;
      gap: 5px;
    }

    .modal-fg label {
      font-size: 12px;
      font-weight: 700;
      color: #374151;
      margin: 0;
    }

    .modal-fg input, .modal-fg select {
      border: 1.5px solid #e2e8f0;
      border-radius: 8px;
      padding: 8px 12px;
      font-size: 13px;
      color: #0f172a;
      background: #fff;
      transition: border-color .2s;
      outline: none;
      width: 100%;
      box-sizing: border-box;
    }

    .modal-fg input:focus, .modal-fg select:focus {
      border-color: var(--brand);
      box-shadow: 0 0 0 3px rgba(0, 135, 133, .12);
    }

    .modal-section-card {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 14px 16px;
      margin-top: 14px;
    }

    .modal-section-card h6 {
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: .6px;
      color: #64748b;
      margin: 0 0 10px;
    }

    .perm-toggle-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 8px 0;
      border-bottom: 1px solid #f1f5f9;
    }

    .perm-toggle-row:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }

    .perm-toggle-row span {
      font-size: 13px;
      font-weight: 600;
      color: #1e293b;
    }

    .user-modal-foot {
      padding: 16px 24px;
      border-top: 1px solid #e2e8f0;
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      background: #f8fafc;
      border-radius: 0 0 16px 16px;
    }

    .btn-modal-save {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      color: #fff;
      border: none;
      border-radius: 8px;
      padding: 9px 24px;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all .2s;
    }

    .btn-modal-save:hover {
      opacity: .9;
      transform: translateY(-1px);
    }

    .btn-modal-cancel {
      background: #fff;
      color: #64748b;
      border: 1.5px solid #e2e8f0;
      border-radius: 8px;
      padding: 8px 18px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  <?php include("includes/header.php"); ?>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php"); ?>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <section class="content pt-3">
      <div class="container-fluid">

        <!-- Flash Messages -->
        <?php if (!empty($successmsg)): ?>
          <div class="flash-alert ok">
            <i class="fas fa-check-circle"></i>
            <div><?php echo htmlspecialchars($successmsg); ?></div>
            <button type="button" class="close ml-auto" onclick="this.parentElement.remove();">&times;</button>
          </div>
        <?php endif; ?>

        <?php if (!empty($errormsg)): ?>
          <div class="flash-alert err">
            <i class="fas fa-exclamation-triangle"></i>
            <div><?php echo htmlspecialchars($errormsg); ?></div>
            <button type="button" class="close ml-auto" onclick="this.parentElement.remove();">&times;</button>
          </div>
        <?php endif; ?>

        <!-- Page Main Card -->
        <div class="page-card">

          <!-- Card Header Custom with Teal Gradient -->
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-users-cog"></i> Woreda Users Management</h2>
              <p>Active user accounts created and managed under this Woreda administration</p>
            </div>
            <!-- Stat Chips -->
            <div class="stat-chips-group">
              <span class="stat-chip">
                <i class="fas fa-users"></i> Total: <?php echo number_format($stats['total'] ?? 0); ?>
              </span>
              <span class="stat-chip">
                <i class="fas fa-user-shield"></i> Admins: <?php echo number_format($stats['admins'] ?? 0); ?>
              </span>
              <span class="stat-chip">
                <i class="fas fa-user"></i> Users: <?php echo number_format($stats['regulars'] ?? 0); ?>
              </span>
              <span class="stat-chip">
                <i class="fas fa-user-tie"></i> Directors: <?php echo number_format($stats['directors'] ?? 0); ?>
              </span>
            </div>
          </div>

          <!-- Toolbar with Filters & Export -->
          <form method="GET" action="viewUsers.php" class="toolbar" id="filterForm">
            <!-- Search Wrap -->
            <div class="search-wrap">
              <i class="fas fa-search"></i>
              <input type="text" name="search" placeholder="Search by name, email, user ID..." value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <!-- Role Filter -->
            <select name="status" onchange="document.getElementById('filterForm').submit();">
              <option value="All">All Roles</option>
              <option value="admin" <?php echo ($filter_status === 'admin') ? 'selected' : ''; ?>>Admins</option>
              <option value="user" <?php echo ($filter_status === 'user') ? 'selected' : ''; ?>>Standard Users</option>
              <option value="director" <?php echo ($filter_status === 'director') ? 'selected' : ''; ?>>Directors</option>
            </select>

            <!-- Gender Filter -->
            <select name="gender" onchange="document.getElementById('filterForm').submit();">
              <option value="All">All Genders</option>
              <option value="male" <?php echo ($filter_gender === 'male') ? 'selected' : ''; ?>>Male</option>
              <option value="female" <?php echo ($filter_gender === 'female') ? 'selected' : ''; ?>>Female</option>
            </select>

            <!-- Per Page Selector -->
            <select name="per_page" onchange="document.getElementById('filterForm').submit();">
              <option value="10" <?php echo ($per_page == 10) ? 'selected' : ''; ?>>10 / page</option>
              <option value="25" <?php echo ($per_page == 25) ? 'selected' : ''; ?>>25 / page</option>
              <option value="50" <?php echo ($per_page == 50) ? 'selected' : ''; ?>>50 / page</option>
              <option value="100" <?php echo ($per_page == 100) ? 'selected' : ''; ?>>100 / page</option>
            </select>

            <button type="submit" class="btn-brand">
              <i class="fas fa-filter"></i> Filter
            </button>

            <?php if (!empty($search) || (!empty($filter_status) && $filter_status !== 'All') || (!empty($filter_gender) && $filter_gender !== 'All')): ?>
              <a href="viewUsers.php" class="btn-outline-brand">
                <i class="fas fa-times"></i> Reset
              </a>
            <?php endif; ?>

            <!-- Action buttons right aligned -->
            <div class="ml-auto d-flex align-items-center gap-2">
              <a href="viewUsers.php?<?php echo http_build_query(array_merge($_GET, ['export' => 'csv'])); ?>" class="btn-export">
                <i class="fas fa-file-csv"></i> Export CSV
              </a>
              <a href="waccount.php" class="btn-brand">
                <i class="fas fa-user-plus"></i> New User
              </a>
            </div>
          </form>

          <!-- Table Wrap -->
          <div class="table-wrap">
            <?php if (empty($users_list)): ?>
              <div class="no-results">
                <i class="fas fa-user-slash"></i>
                <p>No user accounts found matching your search and filter criteria.</p>
              </div>
            <?php else: ?>
              <table class="modern">
                <thead>
                  <tr>
                    <th style="width: 50px;">#</th>
                    <th>User ID</th>
                    <th>Full Name</th>
                    <th>Contact Info</th>
                    <th>Role / Status</th>
                    <th>Workplace</th>
                    <th>Module Access</th>
                    <th style="text-align: right; width: 100px;">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php 
                  $idx = $offset;
                  foreach ($users_list as $row): 
                    $idx++;
                    $fullName = trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''));
                    $initial = strtoupper(substr($row['firstname'] ?? 'U', 0, 1));
                    $uid_str = !empty($row['userid']) ? $row['userid'] : ('WU00' . $row['id']);
                    $role = strtolower($row['userStatus'] ?? 'user');
                  ?>
                  <tr>
                    <td><span class="text-muted font-weight-600"><?php echo $idx; ?></span></td>
                    <td>
                      <span class="badge-uid"><?php echo htmlspecialchars($uid_str); ?></span>
                    </td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <div class="user-avatar-pill"><?php echo $initial; ?></div>
                        <div>
                          <div class="font-weight-700 text-dark"><?php echo htmlspecialchars($fullName); ?></div>
                          <small class="text-muted"><?php echo ucfirst($row['genders'] ?? 'Male'); ?></small>
                        </div>
                      </div>
                    </td>
                    <td>
                      <div><i class="fas fa-envelope text-muted mr-1"></i> <?php echo htmlspecialchars($row['email']); ?></div>
                      <?php if (!empty($row['phone'])): ?>
                        <small class="text-muted"><i class="fas fa-phone text-muted mr-1"></i> <?php echo htmlspecialchars($row['phone']); ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($role === 'admin'): ?>
                        <span class="badge-pill badge-admin"><i class="fas fa-shield-alt"></i> Admin</span>
                      <?php elseif ($role === 'director'): ?>
                        <span class="badge-pill badge-director"><i class="fas fa-user-tie"></i> Director</span>
                      <?php else: ?>
                        <span class="badge-pill badge-user"><i class="fas fa-user"></i> User</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="badge-pill badge-woreda">
                        <i class="fas fa-map-marker-alt text-primary mr-1"></i>
                        <?php echo htmlspecialchars($row['woredaname'] ?? 'Woreda'); ?>
                      </span>
                    </td>
                    <td>
                      <span class="module-pill <?php echo ($row['adModule'] === 'on') ? 'active-m' : 'inactive-m'; ?>">AD</span>
                      <span class="module-pill <?php echo ($row['ldModule'] === 'on') ? 'active-m' : 'inactive-m'; ?>">LD</span>
                      <span class="module-pill <?php echo ($row['fdrModule'] === 'on') ? 'active-m' : 'inactive-m'; ?>">DFR</span>
                    </td>
                    <td style="text-align: right;">
                      <div class="d-inline-flex gap-1">
                        <!-- Edit Button -->
                        <button type="button" class="btn-tbl-action edit" title="Edit User" 
                                onclick='openEditModal(<?php echo json_encode($row, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>)'>
                          <i class="fas fa-edit"></i>
                        </button>
                        <!-- Permissions Link -->
                        <a href="permission.php?users=<?php echo urlencode($row['id']); ?>" class="btn-tbl-action perm" title="Configure Permissions">
                          <i class="fas fa-key"></i>
                        </a>
                      </div>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>

          <!-- Pagination Bar -->
          <?php if ($total_pages > 1): ?>
            <div class="pagination-wrap">
              <div class="pagination-info">
                Showing <strong><?php echo number_format($offset + 1); ?></strong> to <strong><?php echo number_format(min($offset + $per_page, $total_rows)); ?></strong> of <strong><?php echo number_format($total_rows); ?></strong> accounts
              </div>
              <div class="pagination-nav">
                <!-- Previous Button -->
                <?php if ($page > 1): ?>
                  <a href="viewUsers.php?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="pag-btn">
                    <i class="fas fa-chevron-left"></i>
                  </a>
                <?php else: ?>
                  <span class="pag-btn disabled"><i class="fas fa-chevron-left"></i></span>
                <?php endif; ?>

                <!-- Page Numbers -->
                <?php 
                  $start_p = max(1, $page - 2);
                  $end_p   = min($total_pages, $page + 2);
                  for ($p = $start_p; $p <= $end_p; $p++):
                ?>
                  <a href="viewUsers.php?<?php echo http_build_query(array_merge($_GET, ['page' => $p])); ?>" class="pag-btn <?php echo ($p == $page) ? 'active' : ''; ?>">
                    <?php echo $p; ?>
                  </a>
                <?php endfor; ?>

                <!-- Next Button -->
                <?php if ($page < $total_pages): ?>
                  <a href="viewUsers.php?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="pag-btn">
                    <i class="fas fa-chevron-right"></i>
                  </a>
                <?php else: ?>
                  <span class="pag-btn disabled"><i class="fas fa-chevron-right"></i></span>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

        </div>

      </div>
    </section>
  </div>

  <!-- Edit User Modal -->
  <div class="user-modal-overlay" id="userEditOverlay">
    <div class="user-modal-box">
      <div class="user-modal-head">
        <div class="modal-icon">
          <i class="fas fa-user-edit"></i>
        </div>
        <div class="modal-title">
          <h5>Edit User Account</h5>
          <p id="modalSubTitle">Update user identity and module access</p>
        </div>
        <button type="button" class="user-modal-close" onclick="closeEditModal()">&times;</button>
      </div>

      <form method="POST" action="viewUsers.php">
        <input type="hidden" name="edit_id" id="modal_edit_id" value="">

        <div class="user-modal-body">
          <div class="modal-grid-2">
            <div class="modal-fg">
              <label>First Name</label>
              <input type="text" name="firstname" id="modal_firstname" required>
            </div>
            <div class="modal-fg">
              <label>Last Name</label>
              <input type="text" name="lastname" id="modal_lastname" required>
            </div>
          </div>

          <div class="modal-grid-2">
            <div class="modal-fg">
              <label>Phone Number</label>
              <input type="text" name="phone" id="modal_phone" placeholder="091-234-5678">
            </div>
            <div class="modal-fg">
              <label>Gender</label>
              <select name="gender" id="modal_gender">
                <option value="male">Male</option>
                <option value="female">Female</option>
              </select>
            </div>
          </div>

          <div class="modal-fg">
            <label>System Role</label>
            <select name="status" id="modal_status">
              <option value="user">User (Standard)</option>
              <option value="admin">Woreda Admin</option>
              <option value="director">Director</option>
            </select>
          </div>

          <!-- Module Permissions in Modal -->
          <div class="modal-section-card">
            <h6>Departmental Module Permissions</h6>
            
            <div class="perm-toggle-row">
              <span>AD : Agriculture Development</span>
              <input type="checkbox" name="adModule" id="modal_adModule" <?php echo $creator_ad ? '' : 'disabled title="Restricted"'; ?>>
            </div>

            <div class="perm-toggle-row">
              <span>LD : Livestock Development</span>
              <input type="checkbox" name="ldModule" id="modal_ldModule" <?php echo $creator_ld ? '' : 'disabled title="Restricted"'; ?>>
            </div>

            <div class="perm-toggle-row">
              <span>DFR : Displaced Farmers & Rehab</span>
              <input type="checkbox" name="fdrModule" id="modal_fdrModule" <?php echo $creator_dfr ? '' : 'disabled title="Restricted"'; ?>>
            </div>
          </div>
        </div>

        <div class="user-modal-foot">
          <button type="button" class="btn-modal-cancel" onclick="closeEditModal()">Cancel</button>
          <button type="submit" name="update_user" class="btn-modal-save">
            <i class="fas fa-save"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Footer -->
  <?php include("includes/footer.php"); ?>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>

<script>
function openEditModal(userData) {
  document.getElementById('modal_edit_id').value = userData.id || '';
  document.getElementById('modal_firstname').value = userData.firstname || '';
  document.getElementById('modal_lastname').value = userData.lastname || '';
  document.getElementById('modal_phone').value = userData.phone || '';
  document.getElementById('modal_gender').value = (userData.genders || 'male').toLowerCase();
  document.getElementById('modal_status').value = (userData.userStatus || 'user').toLowerCase();
  
  var uid = userData.userid || ('WU00' + userData.id);
  document.getElementById('modalSubTitle').innerText = 'User ID: ' + uid + ' • ' + (userData.email || '');

  // Checkboxes
  document.getElementById('modal_adModule').checked = (userData.adModule === 'on');
  document.getElementById('modal_ldModule').checked = (userData.ldModule === 'on');
  document.getElementById('modal_fdrModule').checked = (userData.fdrModule === 'on');

  document.getElementById('userEditOverlay').classList.add('show');
}

function closeEditModal() {
  document.getElementById('userEditOverlay').classList.remove('show');
}

// Close when clicking overlay backdrop
document.getElementById('userEditOverlay').addEventListener('click', function(e) {
  if (e.target === this) {
    closeEditModal();
  }
});
</script>
</body>
</html>