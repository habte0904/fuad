<?php
session_start();
include(__DIR__ . '/../database/includes/config.php');

$uid = $_SESSION['id'] ?? $_SESSION['uid'] ?? '';
if (empty($_SESSION['hoadmin']) && empty($_SESSION['id'])) {
    header('location:../index.php');
    exit;
}

// Fetch Super Admin User Info
$admin_name = 'Super Admin';
$admin_email = $_SESSION['hoadmin'] ?? '';
$admin_img = 'user.png';
if (!empty($uid)) {
    $q_admin = mysqli_query($con, "SELECT firstname, lastname, email, images FROM users WHERE id = '$uid' LIMIT 1");
    if ($q_admin && mysqli_num_rows($q_admin) > 0) {
        $row_admin = mysqli_fetch_assoc($q_admin);
        $admin_name = trim(($row_admin['firstname'] ?? '') . ' ' . ($row_admin['lastname'] ?? ''));
        if (empty($admin_name)) {
            $admin_name = $row_admin['email'] ?? 'Super Admin';
        }
        $admin_email = $row_admin['email'] ?? $admin_email;
        if (!empty($row_admin['images'])) {
            $admin_img = $row_admin['images'];
        }
    }
}

// 1. User Aggregate Statistics
$user_stats = [
    'total_users' => 0,
    'active_users' => 0,
    'inactive_users' => 0,
    'admin_count' => 0,
    'user_count' => 0,
    'director_count' => 0,
    'dfr_module_users' => 0,
    'ld_module_users' => 0,
    'ad_module_users' => 0
];
$q_ustat = mysqli_query($con, "
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN activeStatus = 1 THEN 1 ELSE 0 END) as active_users,
        SUM(CASE WHEN activeStatus = 0 OR activeStatus IS NULL THEN 1 ELSE 0 END) as inactive_users,
        SUM(CASE WHEN userStatus = 'admin' THEN 1 ELSE 0 END) as admin_count,
        SUM(CASE WHEN userStatus = 'user' THEN 1 ELSE 0 END) as user_count,
        SUM(CASE WHEN userStatus = 'director' THEN 1 ELSE 0 END) as director_count,
        SUM(CASE WHEN fdrModule = 'on' THEN 1 ELSE 0 END) as dfr_module_users,
        SUM(CASE WHEN ldModule = 'on' THEN 1 ELSE 0 END) as ld_module_users,
        SUM(CASE WHEN adModule = 'on' THEN 1 ELSE 0 END) as ad_module_users
    FROM users
");
if ($q_ustat && mysqli_num_rows($q_ustat) > 0) {
    $user_stats = mysqli_fetch_assoc($q_ustat);
}

// 2. Structural & Sector Counts
$subcity_cnt = 0;
$woreda_cnt = 0;
$farmer_cnt = 0;
$family_cnt = 0;
$assoc_cnt = 0;

$q_sc_cnt = mysqli_query($con, "SELECT COUNT(*) FROM subcity");
if ($q_sc_cnt) { $subcity_cnt = (int)mysqli_fetch_row($q_sc_cnt)[0]; }

$q_wd_cnt = mysqli_query($con, "SELECT COUNT(*) FROM woreda");
if ($q_wd_cnt) { $woreda_cnt = (int)mysqli_fetch_row($q_wd_cnt)[0]; }

$q_fm_cnt = mysqli_query($con, "SELECT COUNT(*) FROM farmersdb");
if ($q_fm_cnt) { $farmer_cnt = (int)mysqli_fetch_row($q_fm_cnt)[0]; }

$q_ff_cnt = mysqli_query($con, "SELECT COUNT(*) FROM farmerfamilydb");
if ($q_ff_cnt) { $family_cnt = (int)mysqli_fetch_row($q_ff_cnt)[0]; }

$q_as_cnt = mysqli_query($con, "SELECT COUNT(*) FROM associationmember");
if ($q_as_cnt) { $assoc_cnt = (int)mysqli_fetch_row($q_as_cnt)[0]; }

// 3. System Log Statistics
$log_stats = [
    'total_logs' => 0,
    'today_logs' => 0,
    'success_logs' => 0,
    'failed_logs' => 0
];
$q_lstat = mysqli_query($con, "
    SELECT 
        COUNT(*) as total_logs,
        SUM(CASE WHEN DATE(login_time) = CURDATE() THEN 1 ELSE 0 END) as today_logs,
        SUM(CASE WHEN status = '1' OR status = 1 THEN 1 ELSE 0 END) as success_logs,
        SUM(CASE WHEN status = '0' OR status = 0 THEN 1 ELSE 0 END) as failed_logs
    FROM userlog
");
if ($q_lstat && mysqli_num_rows($q_lstat) > 0) {
    $log_stats = mysqli_fetch_assoc($q_lstat);
}
$success_rate = ($log_stats['total_logs'] > 0) ? round(($log_stats['success_logs'] / $log_stats['total_logs']) * 100, 1) : 100;

// 4. Subcity Breakdown (for Chart & Table)
$sc_labels = [];
$sc_users = [];
$sc_woredas = [];
$sc_table_data = [];

$q_sc_breakdown = mysqli_query($con, "
    SELECT 
        s.id,
        s.subcityname,
        COUNT(DISTINCT u.id) as user_count,
        COUNT(DISTINCT CASE WHEN u.activeStatus = 1 THEN u.id END) as active_user_count,
        COUNT(DISTINCT w.id) as woreda_count
    FROM subcity s
    LEFT JOIN users u ON u.workplace = s.id
    LEFT JOIN woreda w ON w.sc_id = s.id
    GROUP BY s.id, s.subcityname
    ORDER BY user_count DESC
");
if ($q_sc_breakdown) {
    while ($r = mysqli_fetch_assoc($q_sc_breakdown)) {
        $sc_labels[] = $r['subcityname'];
        $sc_users[] = (int)$r['user_count'];
        $sc_woredas[] = (int)$r['woreda_count'];
        $sc_table_data[] = $r;
    }
}

// 5. Recent Logins (Security Audit Trail)
$recent_logs = [];
$q_rec_logs = mysqli_query($con, "
    SELECT ul.*, u.firstname, u.lastname, u.images, u.userStatus
    FROM userlog ul
    LEFT JOIN users u ON u.email = ul.username OR u.userid = ul.username
    ORDER BY ul.id DESC 
    LIMIT 8
");
if ($q_rec_logs) {
    while ($r = mysqli_fetch_assoc($q_rec_logs)) {
        $recent_logs[] = $r;
    }
}

// 6. Login Activity (Last 7 distinct active days)
$daily_log_labels = [];
$daily_log_counts = [];
$temp_daily = [];
$q_daily = mysqli_query($con, "
    SELECT DATE(login_time) as log_date, COUNT(*) as cnt 
    FROM userlog 
    WHERE login_time IS NOT NULL 
    GROUP BY DATE(login_time) 
    ORDER BY DATE(login_time) DESC 
    LIMIT 7
");
if ($q_daily) {
    while ($r = mysqli_fetch_assoc($q_daily)) {
        $temp_daily[] = $r;
    }
    $temp_daily = array_reverse($temp_daily);
    foreach ($temp_daily as $td) {
        $daily_log_labels[] = date('M d', strtotime($td['log_date']));
        $daily_log_counts[] = (int)$td['cnt'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Super Admin Analysis Dashboard | FUADIMS</title>

  <!-- Google Font -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <!-- AdminLTE Theme -->
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --brand-primary: #008785;
      --brand-primary-dark: #006866;
      --brand-primary-light: #e6f6f5;
      --brand-emerald: #10b981;
      --brand-amber: #f59e0b;
      --brand-indigo: #6366f1;
      --brand-rose: #f43f5e;
      --brand-blue: #0284c7;
      --bg-surface: #f8fafc;
      --card-border: #e2e8f0;
      --text-main: #0f172a;
      --text-muted: #64748b;
    }

    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
      background-color: #f1f5f9;
      color: var(--text-main);
    }

    /* Welcome Header */
    .dashboard-hero {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      color: #ffffff;
      border-radius: 16px;
      padding: 26px 30px;
      margin-bottom: 24px;
      box-shadow: 0 10px 25px -5px rgba(0, 135, 133, 0.25);
      position: relative;
      overflow: hidden;
    }
    .dashboard-hero::after {
      content: '';
      position: absolute;
      right: -30px;
      bottom: -40px;
      width: 220px;
      height: 220px;
      background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 70%);
      border-radius: 50%;
      pointer-events: none;
    }
    .dashboard-hero h1 {
      font-size: 24px;
      font-weight: 700;
      margin-bottom: 6px;
      letter-spacing: -0.3px;
    }
    .dashboard-hero p {
      color: #d1f2f0;
      font-size: 14px;
      margin-bottom: 0;
    }
    .hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(8px);
      padding: 6px 14px;
      border-radius: 9999px;
      font-size: 12px;
      font-weight: 600;
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.2);
    }

    /* KPI Stat Cards */
    .kpi-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid var(--card-border);
      padding: 20px;
      margin-bottom: 24px;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      position: relative;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      height: calc(100% - 24px);
    }
    .kpi-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 24px -6px rgba(15, 23, 42, 0.08);
    }
    .kpi-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 12px;
    }
    .kpi-title {
      font-size: 13px;
      font-weight: 600;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .kpi-icon-wrap {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
    }
    .kpi-icon-teal { background: #e6f6f5; color: #008785; }
    .kpi-icon-blue { background: #e0f2fe; color: #0284c7; }
    .kpi-icon-purple { background: #ede9fe; color: #6366f1; }
    .kpi-icon-amber { background: #fef3c7; color: #d97706; }

    .kpi-number {
      font-size: 28px;
      font-weight: 800;
      color: var(--text-main);
      line-height: 1.1;
      margin-bottom: 10px;
      letter-spacing: -0.5px;
    }
    .kpi-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 12.5px;
      padding-top: 10px;
      border-top: 1px solid #f1f5f9;
    }

    /* Modern Analytics Cards */
    .analytics-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid var(--card-border);
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
      margin-bottom: 24px;
      overflow: hidden;
    }
    .analytics-card .card-header {
      background: transparent;
      border-bottom: 1px solid #f1f5f9;
      padding: 16px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .analytics-card .card-title {
      font-size: 15px;
      font-weight: 700;
      color: var(--text-main);
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 0;
    }
    .analytics-card .card-body {
      padding: 20px;
    }

    /* Quick Command Hub */
    .command-hub {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
      gap: 12px;
      margin-bottom: 24px;
    }
    .command-btn {
      background: #ffffff;
      border: 1px solid var(--card-border);
      border-radius: 12px;
      padding: 14px 12px;
      text-align: center;
      color: var(--text-main);
      text-decoration: none !important;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: all 0.2s ease;
      box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }
    .command-btn:hover {
      background: var(--brand-primary-light);
      border-color: var(--brand-primary);
      color: var(--brand-primary);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 135, 133, 0.15);
    }
    .command-btn i {
      font-size: 20px;
      color: var(--brand-primary);
    }
    .command-btn span {
      font-size: 12px;
      font-weight: 600;
    }

    /* Tables */
    .table-modern {
      width: 100%;
      border-collapse: collapse;
    }
    .table-modern th {
      background: #f8fafc;
      color: var(--text-muted);
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      padding: 10px 14px;
      border-bottom: 1px solid #e2e8f0;
      border-top: none;
    }
    .table-modern td {
      padding: 12px 14px;
      font-size: 13px;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
    }
    .table-modern tbody tr:hover {
      background-color: #f8fafc;
    }

    /* Badges */
    .badge-soft-success {
      background-color: #dcfce7;
      color: #15803d;
      font-weight: 600;
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 11px;
    }
    .badge-soft-danger {
      background-color: #fee2e2;
      color: #b91c1c;
      font-weight: 600;
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 11px;
    }
    .badge-soft-info {
      background-color: #e0f2fe;
      color: #0369a1;
      font-weight: 600;
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 11px;
    }

    /* Pulse Indicator */
    .pulse-dot {
      display: inline-block;
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background-color: #22c55e;
      box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
      animation: pulseGreen 2s infinite;
    }
    @keyframes pulseGreen {
      0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
      70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(34, 197, 94, 0); }
      100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
    }
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">

  <!-- Top Navbar -->
  <?php include("includes/header.php"); ?>

  <!-- Sidebar -->
  <?php include("includes/sidebar.php"); ?>

  <!-- Main Content Wrapper -->
  <div class="content-wrapper">
    <div class="content-header pb-1">
      <div class="container-fluid">
        <!-- Hero Header -->
        <div class="dashboard-hero">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2">
                <span class="pulse-dot"></span>
                <span class="hero-badge"><i class="fas fa-shield-alt"></i> Super Admin Executive Portal</span>
              </div>
              <h1>Welcome back, <?php echo htmlentities($admin_name); ?>!</h1>
              <p>Executive System Analytics, Access Controls & Infrastructure Intelligence Overview</p>
            </div>
            <div class="text-md-right mt-3 mt-md-0">
              <div class="hero-badge">
                <i class="far fa-calendar-alt"></i> <?php echo date('l, F j, Y'); ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="content">
      <div class="container-fluid">

        <!-- 1. Executive Stat KPI Cards -->
        <div class="row">

          <!-- Card 1: Users -->
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
              <div>
                <div class="kpi-header">
                  <span class="kpi-title">System Users</span>
                  <div class="kpi-icon-wrap kpi-icon-teal">
                    <i class="fas fa-users"></i>
                  </div>
                </div>
                <div class="kpi-number"><?php echo number_format($user_stats['total_users']); ?></div>
              </div>
              <div class="kpi-footer">
                <span class="text-success font-weight-bold">
                  <i class="fas fa-check-circle"></i> <?php echo $user_stats['active_users']; ?> Active
                </span>
                <span class="text-muted">
                  <?php echo $user_stats['inactive_users']; ?> Inactive
                </span>
              </div>
            </div>
          </div>

          <!-- Card 2: Administrative Hierarchy -->
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
              <div>
                <div class="kpi-header">
                  <span class="kpi-title">Administrative Structure</span>
                  <div class="kpi-icon-wrap kpi-icon-blue">
                    <i class="fas fa-sitemap"></i>
                  </div>
                </div>
                <div class="kpi-number"><?php echo number_format($subcity_cnt); ?> <span style="font-size: 15px; font-weight: 600; color: #64748b;">Subcities</span></div>
              </div>
              <div class="kpi-footer">
                <span class="text-primary font-weight-bold">
                  <i class="fas fa-map-marker-alt"></i> <?php echo number_format($woreda_cnt); ?> Woredas
                </span>
                <a href="subcity.php" class="text-primary" style="font-size: 12px; font-weight: 600;">Manage <i class="fas fa-arrow-right"></i></a>
              </div>
            </div>
          </div>

          <!-- Card 3: Security & Access Logins -->
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
              <div>
                <div class="kpi-header">
                  <span class="kpi-title">Security & Sessions</span>
                  <div class="kpi-icon-wrap kpi-icon-purple">
                    <i class="fas fa-user-lock"></i>
                  </div>
                </div>
                <div class="kpi-number"><?php echo number_format($log_stats['total_logs']); ?> <span style="font-size: 15px; font-weight: 600; color: #64748b;">Logins</span></div>
              </div>
              <div class="kpi-footer">
                <span class="text-info font-weight-bold">
                  <i class="fas fa-bolt"></i> <?php echo $log_stats['today_logs']; ?> Today
                </span>
                <span class="badge-soft-success">
                  <?php echo $success_rate; ?>% Success
                </span>
              </div>
            </div>
          </div>

          <!-- Card 4: Enterprise Sector Records -->
          <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
              <div>
                <div class="kpi-header">
                  <span class="kpi-title">Registered Farmers</span>
                  <div class="kpi-icon-wrap kpi-icon-amber">
                    <i class="fas fa-seedling"></i>
                  </div>
                </div>
                <div class="kpi-number"><?php echo number_format($farmer_cnt); ?></div>
              </div>
              <div class="kpi-footer">
                <span class="text-muted font-weight-bold">
                  <i class="fas fa-user-friends"></i> <?php echo number_format($family_cnt); ?> Family
                </span>
                <span class="text-muted">
                  <?php echo number_format($assoc_cnt); ?> Assocs
                </span>
              </div>
            </div>
          </div>

        </div>

        <!-- 2. Super Admin Quick Command Bar -->
        <div class="command-hub">
          <a href="subcity.php" class="command-btn">
            <i class="fas fa-city"></i>
            <span>Add Subcity</span>
          </a>
          <a href="account.php" class="command-btn">
            <i class="fas fa-user-plus"></i>
            <span>Add User</span>
          </a>
          <a href="permission.php" class="command-btn">
            <i class="fas fa-user-shield"></i>
            <span>Permissions</span>
          </a>
          <a href="viewUsers.php" class="command-btn">
            <i class="fas fa-users-cog"></i>
            <span>User Directory</span>
          </a>
          <a href="logreport.php" class="command-btn">
            <i class="fas fa-history"></i>
            <span>Audit Logs</span>
          </a>
          <a href="settingv.php" class="command-btn">
            <i class="fas fa-cogs"></i>
            <span>Settings</span>
          </a>
        </div>

        <!-- 3. Visual Intelligence Charts -->
        <div class="row">

          <!-- Chart 1: Subcity User Distribution -->
          <div class="col-lg-8">
            <div class="analytics-card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-chart-bar text-primary"></i>
                  User Distribution by Subcity
                </h3>
                <span class="badge-soft-info"><?php echo count($sc_labels); ?> Subcities Tracked</span>
              </div>
              <div class="card-body">
                <div style="position: relative; height: 290px;">
                  <canvas id="subcityBarChart"></canvas>
                </div>
              </div>
            </div>
          </div>

          <!-- Chart 2: User Status & Roles Breakdown -->
          <div class="col-lg-4">
            <div class="analytics-card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-chart-pie text-success"></i>
                  User Role Distribution
                </h3>
              </div>
              <div class="card-body">
                <div style="position: relative; height: 230px;">
                  <canvas id="roleDonutChart"></canvas>
                </div>
                <div class="d-flex justify-content-around text-center mt-3 pt-2 border-top">
                  <div>
                    <div style="font-size: 11px; color: var(--text-muted); font-weight: 600;">ADMINS</div>
                    <div style="font-size: 16px; font-weight: 700; color: #008785;"><?php echo $user_stats['admin_count']; ?></div>
                  </div>
                  <div>
                    <div style="font-size: 11px; color: var(--text-muted); font-weight: 600;">USERS</div>
                    <div style="font-size: 16px; font-weight: 700; color: #3b82f6;"><?php echo $user_stats['user_count']; ?></div>
                  </div>
                  <div>
                    <div style="font-size: 11px; color: var(--text-muted); font-weight: 600;">DIRECTORS</div>
                    <div style="font-size: 16px; font-weight: 700; color: #f59e0b;"><?php echo $user_stats['director_count']; ?></div>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>

        <!-- 4. Secondary Analytics Row -->
        <div class="row">

          <!-- Chart 3: Login Traffic Trends -->
          <div class="col-lg-7">
            <div class="analytics-card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-wave-square text-info"></i>
                  System Login Traffic Trends
                </h3>
                <span class="text-muted" style="font-size: 12px;">Recent Active Cycles</span>
              </div>
              <div class="card-body">
                <div style="position: relative; height: 250px;">
                  <canvas id="loginTrafficChart"></canvas>
                </div>
              </div>
            </div>
          </div>

          <!-- Chart 4: Module Permission Allocation -->
          <div class="col-lg-5">
            <div class="analytics-card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-th-large text-warning"></i>
                  Module Permission Adoption
                </h3>
              </div>
              <div class="card-body">
                <div class="mb-3">
                  <div class="d-flex justify-content-between mb-1" style="font-size: 13px; font-weight: 600;">
                    <span><i class="fas fa-paw text-primary mr-1"></i> Livestock (LD) Module</span>
                    <span><?php echo $user_stats['ld_module_users']; ?> Users (<?php echo round(($user_stats['ld_module_users'] / max(1, $user_stats['total_users'])) * 100); ?>%)</span>
                  </div>
                  <div class="progress" style="height: 8px; border-radius: 6px; background: #e2e8f0;">
                    <div class="progress-bar bg-info" style="width: <?php echo round(($user_stats['ld_module_users'] / max(1, $user_stats['total_users'])) * 100); ?>%; border-radius: 6px;"></div>
                  </div>
                </div>

                <div class="mb-3">
                  <div class="d-flex justify-content-between mb-1" style="font-size: 13px; font-weight: 600;">
                    <span><i class="fas fa-seedling text-success mr-1"></i> DFR Agriculture Module</span>
                    <span><?php echo $user_stats['dfr_module_users']; ?> Users (<?php echo round(($user_stats['dfr_module_users'] / max(1, $user_stats['total_users'])) * 100); ?>%)</span>
                  </div>
                  <div class="progress" style="height: 8px; border-radius: 6px; background: #e2e8f0;">
                    <div class="progress-bar bg-success" style="width: <?php echo round(($user_stats['dfr_module_users'] / max(1, $user_stats['total_users'])) * 100); ?>%; border-radius: 6px;"></div>
                  </div>
                </div>

                <div class="mb-3">
                  <div class="d-flex justify-content-between mb-1" style="font-size: 13px; font-weight: 600;">
                    <span><i class="fas fa-leaf text-warning mr-1"></i> AD Management Module</span>
                    <span><?php echo $user_stats['ad_module_users']; ?> Users (<?php echo round(($user_stats['ad_module_users'] / max(1, $user_stats['total_users'])) * 100); ?>%)</span>
                  </div>
                  <div class="progress" style="height: 8px; border-radius: 6px; background: #e2e8f0;">
                    <div class="progress-bar bg-warning" style="width: <?php echo round(($user_stats['ad_module_users'] / max(1, $user_stats['total_users'])) * 100); ?>%; border-radius: 6px;"></div>
                  </div>
                </div>

                <div class="pt-2 border-top">
                  <a href="permission.php" class="btn btn-sm btn-outline-primary btn-block font-weight-bold">
                    <i class="fas fa-user-shield mr-1"></i> Open Access Permission Manager
                  </a>
                </div>
              </div>
            </div>
          </div>

        </div>

        <!-- 5. Operational Tables Row -->
        <div class="row">

          <!-- Recent Logins Table -->
          <div class="col-lg-7">
            <div class="analytics-card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-shield-alt text-teal" style="color: #008785;"></i>
                  Recent Security & Login Audit Trail
                </h3>
                <a href="logreport.php" class="text-primary font-weight-bold" style="font-size: 12.5px;">View Full Logs <i class="fas fa-arrow-right"></i></a>
              </div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table-modern">
                    <thead>
                      <tr>
                        <th>User</th>
                        <th>IP Address</th>
                        <th>Login Time</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (!empty($recent_logs)): ?>
                        <?php foreach ($recent_logs as $log): ?>
                          <tr>
                            <td>
                              <div class="d-flex align-items-center gap-2">
                                <div>
                                  <div class="font-weight-bold" style="font-size: 13px; color: #0f172a;">
                                    <?php 
                                      $fullName = trim(($log['firstname'] ?? '') . ' ' . ($log['lastname'] ?? ''));
                                      echo !empty($fullName) ? htmlentities($fullName) : htmlentities($log['username'] ?? 'User');
                                    ?>
                                  </div>
                                  <div class="text-muted" style="font-size: 11px;">
                                    <?php echo htmlentities($log['username'] ?? ''); ?>
                                  </div>
                                </div>
                              </div>
                            </td>
                            <td>
                              <code style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: #475569; font-size: 11.5px;">
                                <?php echo htmlentities($log['userip'] ?? 'N/A'); ?>
                              </code>
                            </td>
                            <td class="text-muted" style="font-size: 12px;">
                              <?php echo !empty($log['login_time']) ? date('M j, Y H:i', strtotime($log['login_time'])) : '-'; ?>
                            </td>
                            <td>
                              <?php if ($log['status'] == '1' || $log['status'] === 1): ?>
                                <span class="badge-soft-success"><i class="fas fa-check-circle mr-1"></i> Success</span>
                              <?php else: ?>
                                <span class="badge-soft-danger"><i class="fas fa-times-circle mr-1"></i> Failed</span>
                              <?php endif; ?>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <tr>
                          <td colspan="4" class="text-center text-muted py-4">No recent activity logs found.</td>
                        </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- Subcity Directory Summary -->
          <div class="col-lg-5">
            <div class="analytics-card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-city text-primary"></i>
                  Subcity Administrative Overview
                </h3>
                <a href="subcity.php" class="text-primary font-weight-bold" style="font-size: 12.5px;">All Subcities <i class="fas fa-arrow-right"></i></a>
              </div>
              <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                  <table class="table-modern">
                    <thead>
                      <tr>
                        <th>Subcity</th>
                        <th>Woredas</th>
                        <th>Accounts</th>
                        <th>Active</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (!empty($sc_table_data)): ?>
                        <?php foreach ($sc_table_data as $sc): ?>
                          <tr>
                            <td class="font-weight-bold" style="color: #1e293b;">
                              <?php echo htmlentities($sc['subcityname']); ?>
                            </td>
                            <td>
                              <span class="badge badge-light" style="font-size: 12px; border: 1px solid #e2e8f0;">
                                <?php echo (int)$sc['woreda_count']; ?>
                              </span>
                            </td>
                            <td>
                              <span class="font-weight-600"><?php echo (int)$sc['user_count']; ?></span>
                            </td>
                            <td>
                              <span class="badge-soft-success"><?php echo (int)$sc['active_user_count']; ?></span>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <tr>
                          <td colspan="4" class="text-center text-muted py-4">No subcities recorded.</td>
                        </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

        </div>

      </div>
    </div>
  </div>

  <!-- Footer -->
  <?php include("includes/footer.php"); ?>
</div>

<!-- Required Scripts -->
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script src="../assets/plugins/chart.js/Chart.min.js"></script>

<script>
$(function () {
  'use strict';

  // 1. Subcity Bar Chart
  var scLabels = <?php echo json_encode($sc_labels); ?>;
  var scData = <?php echo json_encode($sc_users); ?>;

  var subcityCtx = document.getElementById('subcityBarChart').getContext('2d');
  new Chart(subcityCtx, {
    type: 'bar',
    data: {
      labels: scLabels,
      datasets: [{
        label: 'Users Registered',
        backgroundColor: '#008785',
        borderColor: '#006e6c',
        borderRadius: 6,
        borderWidth: 1,
        hoverBackgroundColor: '#00a3a0',
        data: scData
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      legend: { display: false },
      scales: {
        xAxes: [{
          gridLines: { display: false },
          ticks: {
            fontFamily: "'Plus Jakarta Sans', sans-serif",
            fontSize: 11,
            fontColor: '#64748b',
            maxRotation: 45,
            minRotation: 25
          }
        }],
        yAxes: [{
          gridLines: {
            color: '#f1f5f9',
            zeroLineColor: '#e2e8f0'
          },
          ticks: {
            beginAtZero: true,
            stepSize: 5,
            fontFamily: "'Plus Jakarta Sans', sans-serif",
            fontSize: 11,
            fontColor: '#64748b'
          }
        }]
      },
      tooltips: {
        backgroundColor: '#0f172a',
        titleFontFamily: "'Plus Jakarta Sans', sans-serif",
        bodyFontFamily: "'Plus Jakarta Sans', sans-serif",
        cornerRadius: 8,
        xPadding: 12,
        yPadding: 10
      }
    }
  });

  // 2. Role Donut Chart
  var roleCtx = document.getElementById('roleDonutChart').getContext('2d');
  new Chart(roleCtx, {
    type: 'doughnut',
    data: {
      labels: ['Administrators', 'Regular Users', 'Directors'],
      datasets: [{
        data: [
          <?php echo (int)$user_stats['admin_count']; ?>,
          <?php echo (int)$user_stats['user_count']; ?>,
          <?php echo (int)$user_stats['director_count']; ?>
        ],
        backgroundColor: ['#008785', '#3b82f6', '#f59e0b'],
        borderWidth: 2,
        borderColor: '#ffffff'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutoutPercentage: 68,
      legend: {
        position: 'bottom',
        labels: {
          fontFamily: "'Plus Jakarta Sans', sans-serif",
          fontSize: 12,
          usePointStyle: true,
          padding: 14
        }
      },
      tooltips: {
        backgroundColor: '#0f172a',
        cornerRadius: 8,
        xPadding: 12,
        yPadding: 10
      }
    }
  });

  // 3. Login Traffic Trend Chart
  var dailyLabels = <?php echo json_encode($daily_log_labels); ?>;
  var dailyCounts = <?php echo json_encode($daily_log_counts); ?>;

  var trafficCtx = document.getElementById('loginTrafficChart').getContext('2d');
  var gradient = trafficCtx.createLinearGradient(0, 0, 0, 240);
  gradient.addColorStop(0, 'rgba(2, 132, 199, 0.25)');
  gradient.addColorStop(1, 'rgba(2, 132, 199, 0.00)');

  new Chart(trafficCtx, {
    type: 'line',
    data: {
      labels: dailyLabels,
      datasets: [{
        label: 'Login Events',
        data: dailyCounts,
        backgroundColor: gradient,
        borderColor: '#0284c7',
        borderWidth: 3,
        pointBackgroundColor: '#0284c7',
        pointBorderColor: '#ffffff',
        pointBorderWidth: 2,
        pointRadius: 5,
        pointHoverRadius: 7,
        tension: 0.35,
        fill: true
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      legend: { display: false },
      scales: {
        xAxes: [{
          gridLines: { display: false },
          ticks: {
            fontFamily: "'Plus Jakarta Sans', sans-serif",
            fontSize: 11,
            fontColor: '#64748b'
          }
        }],
        yAxes: [{
          gridLines: {
            color: '#f1f5f9',
            zeroLineColor: '#e2e8f0'
          },
          ticks: {
            beginAtZero: true,
            fontFamily: "'Plus Jakarta Sans', sans-serif",
            fontSize: 11,
            fontColor: '#64748b'
          }
        }]
      },
      tooltips: {
        backgroundColor: '#0f172a',
        cornerRadius: 8,
        xPadding: 12,
        yPadding: 10
      }
    }
  });

});
</script>
</body>
</html>