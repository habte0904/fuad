<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'];
include('graph/variables.php');
if (strlen($_SESSION['wadmin']) == 0) {
  header('location:../index.php');
} else {

  ?>
  <?php include("graph/graphdata.php") ?>
  <?php include("graph/ldgraphdata.php") ?>
  <?php //include("graph/analytics.php") ?>
  <!DOCTYPE html>
  <html lang="en">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard </title>

    <link rel="stylesheet"
      href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <link rel="stylesheet" href="../dist/css/adminlte.min.css">
    <link rel="stylesheet" href="../assets/plugins/flag-icon-css/css/flag-icon.min.css">

    <style>
      @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap');

      body {
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
        background-color: #f8fafc !important;
        color: #1e293b;
      }

      .content-wrapper {
        background-color: #f8fafc !important;
      }

      /* Welcome Hero Banner */
      .dashboard-hero-banner {
        background: linear-gradient(135deg, #008785 0%, #005f5d 60%, #034241 100%);
        border-radius: 16px;
        padding: 22px 26px;
        color: #ffffff;
        margin-bottom: 24px;
        box-shadow: 0 10px 25px -5px rgba(0, 135, 133, 0.25);
        position: relative;
        overflow: hidden;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
      }

      .dashboard-hero-banner::before {
        content: '';
        position: absolute;
        top: -40px;
        right: -40px;
        width: 180px;
        height: 180px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        pointer-events: none;
      }

      .hero-title {
        font-size: 22px;
        font-weight: 800;
        letter-spacing: -0.4px;
        margin: 0 0 4px 0;
        color: #ffffff;
      }

      .hero-subtitle {
        font-size: 13px;
        color: #ccfbf1;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
      }

      .hero-badges {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
      }

      .hero-pill {
        background: rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 30px;
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 600;
        color: #ffffff;
        display: flex;
        align-items: center;
        gap: 6px;
      }

      /* Section Headings */
      .page-head-line {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 15px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #0f766e;
        background: linear-gradient(135deg, rgba(15, 118, 110, 0.09) 0%, rgba(20, 184, 166, 0.04) 100%);
        border-left: 4px solid #008785;
        padding: 9px 18px;
        border-radius: 0 10px 10px 0;
        margin: 18px 0 16px 0;
        border-bottom: none;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
      }

      .page-head-line i {
        color: #008785;
        font-size: 16px;
      }

      /* Info Boxes (Metrics Cards) */
      .info-box {
        background: #ffffff !important;
        border-radius: 16px !important;
        padding: 18px 20px !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04), 0 2px 4px -2px rgba(0, 0, 0, 0.02) !important;
        display: flex !important;
        align-items: center !important;
        transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1) !important;
        margin-bottom: 20px !important;
        position: relative;
        overflow: hidden;
      }

      .info-box:hover {
        transform: translateY(-4px) !important;
        box-shadow: 0 12px 24px -4px rgba(0, 135, 133, 0.16), 0 4px 8px -2px rgba(0, 135, 133, 0.08) !important;
        border-color: rgba(0, 135, 133, 0.3) !important;
      }

      .info-box::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: #008785;
        opacity: 0;
        transition: opacity 0.25s ease;
      }

      .info-box:hover::after {
        opacity: 1;
      }

      .info-box .info-box-content {
        order: 1 !important;
        padding-right: 12px !important;
        text-align: left !important;
      }

      .info-box .info-box-text {
        color: #64748b !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.5px !important;
        margin-bottom: 4px !important;
        display: block !important;
      }

      .info-box .info-box-number {
        font-size: 1.6rem !important;
        font-weight: 800 !important;
        color: #0f172a !important;
        letter-spacing: -0.5px !important;
        line-height: 1.1 !important;
      }

      .info-box .info-box-icon {
        order: 2 !important;
        margin-left: auto !important;
        width: 52px !important;
        height: 52px !important;
        border-radius: 14px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        box-shadow: none !important;
        transition: transform 0.25s ease !important;
      }

      .info-box:hover .info-box-icon {
        transform: scale(1.1);
      }

      a:has(> .info-box),
      a .info-box,
      .content a {
        text-decoration: none !important;
      }

      /* Cards & Chart Wrappers */
      .card {
        border-radius: 16px !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04) !important;
        background: #ffffff !important;
        margin-bottom: 24px !important;
        overflow: hidden;
      }

      .card-header {
        background: transparent !important;
        padding: 16px 22px !important;
        border-bottom: 1px solid #f1f5f9 !important;
      }

      .card-title {
        font-size: 15px !important;
        font-weight: 700 !important;
        color: #1e293b !important;
      }

      .card-header a {
        color: #008785 !important;
        font-weight: 600 !important;
        font-size: 13px !important;
      }

      .card-body {
        padding: 22px !important;
      }

      /* ── Analytics Section ── */
      .analytics-section-head {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 15px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .6px;
        color: #0f766e;
        background: linear-gradient(135deg, rgba(15, 118, 110, .09) 0%, rgba(20, 184, 166, .04) 100%);
        border-left: 4px solid #008785;
        padding: 9px 18px;
        border-radius: 0 10px 10px 0;
        margin: 26px 0 18px 0;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .02);
      }

      .analytics-section-head i {
        color: #008785;
        font-size: 16px;
      }

      .stat-kpi-row {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 14px;
        margin-bottom: 24px;
      }

      .kpi-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .04);
        transition: transform .2s, box-shadow .2s;
        position: relative;
        overflow: hidden;
      }

      .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 135, 133, .12);
      }

      .kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        border-radius: 2px 0 0 2px;
      }

      .kpi-card.green::before {
        background: #10b981;
      }

      .kpi-card.blue::before {
        background: #3b82f6;
      }

      .kpi-card.amber::before {
        background: #f59e0b;
      }

      .kpi-card.rose::before {
        background: #f43f5e;
      }

      .kpi-card.violet::before {
        background: #8b5cf6;
      }

      .kpi-card.cyan::before {
        background: #06b6d4;
      }

      .kpi-card .kpi-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: #64748b;
        margin-bottom: 6px;
      }

      .kpi-card .kpi-val {
        font-size: 1.55rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -.5px;
        line-height: 1.1;
      }

      .kpi-card .kpi-sub {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 4px;
      }

      .kpi-card .kpi-icon {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 28px;
        opacity: .1;
      }

      .chart-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 24px;
      }

      .chart-grid-3 {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 20px;
        margin-bottom: 24px;
      }

      @media(max-width:900px) {

        .chart-grid-2,
        .chart-grid-3 {
          grid-template-columns: 1fr;
        }
      }

      .chart-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px 22px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, .04);
      }

      .chart-card-title {
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 16px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        gap: 8px;
      }

      .chart-card-title .chart-badge {
        background: #e6f6f6;
        color: #008785;
        border-radius: 6px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
      }

      .progress-stat {
        margin-bottom: 10px;
      }

      .progress-stat-label {
        display: flex;
        justify-content: space-between;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 4px;
      }

      .progress-bar-wrap {
        height: 8px;
        background: #f1f5f9;
        border-radius: 4px;
        overflow: hidden;
      }

      .progress-bar-fill {
        height: 100%;
        border-radius: 4px;
        transition: width .6s ease;
      }

      .summary-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
      }

      .summary-table th {
        background: #f8fafc;
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
        padding: 8px 12px;
        text-align: left;
        border-bottom: 2px solid #e2e8f0;
      }

      .summary-table td {
        padding: 9px 12px;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        font-weight: 500;
      }

      .summary-table tr:hover td {
        background: #f8fafc;
      }

      .badge-pill {
        display: inline-block;
        padding: 2px 10px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 700;
      }

      .badge-green {
        background: #d1fae5;
        color: #059669;
      }

      .badge-blue {
        background: #dbeafe;
        color: #2563eb;
      }

      .badge-amber {
        background: #fef3c7;
        color: #d97706;
      }
    </style>
  </head>
  <!--
`body` tag options:

  Apply one or more of the following classes to to the body tag
  to get the desired effect

  * sidebar-collapse
  * sidebar-mini
-->

  <body class="hold-transition sidebar-mini">
    <div class="wrapper">

      <!-- Navbar -->
      <?php include("includes/header.php") ?>

      <!-- Sidebar -->
      <?php include("includes/sidebar.php") ?>



      <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
          <div class="container-fluid">
            <div class="row mb-2">
              <div class="col-sm-6">
                <!-- <h1 class="m-0">Dashboard </h1> -->
              </div><!-- /.col -->
              <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                  <!-- <li class="breadcrumb-item"><a href="indexhigher.php">Home</a></li>
              <li class="breadcrumb-item active">Dashboard </li> -->
                </ol>
              </div><!-- /.col -->
            </div><!-- /.row -->
          </div><!-- /.container-fluid -->
        </div>
        <!-- /.content-header -->


        <!-- Main content -->
        <div class="content">
          <div class="container-fluid">

            <!-- Welcome Hero Banner -->
            <div class="dashboard-hero-banner">
              <div>
                <h2 class="hero-title">Woreda Operational Dashboard</h2>
                <p class="hero-subtitle">
                  <i class="fas fa-map-marker-alt"></i> Live Monitoring & Registration Summary Overview
                </p>
              </div>
              <div class="hero-badges">
                <span class="hero-pill">
                  <i class="far fa-calendar-alt"></i> <?php echo date('l, F j, Y'); ?>
                </span>
                <span class="hero-pill"
                  style="background: rgba(16, 185, 129, 0.25); border-color: rgba(16, 185, 129, 0.4);">
                  <i class="fas fa-circle" style="font-size: 8px; color: #34d399;"></i> System Active
                </span>
              </div>
            </div>

            <?php
            $query = mysqli_query($con, "select * from users where id = '$uid'");
            while ($row = mysqli_fetch_array($query)) {
              ?>
              <!-- header line -->
              <?php if ($row['fdrModule'] == 'on') {
                $checked = 'checked'; ?>

                <div class="row">
                  <div class="col-md-12">
                    <h1 class="page-head-line"><i class="fas fa-seedling"></i> DFR Summary Reports</h1>
                  </div>
                </div>
                <div class="row">

                  <?php
                  $qp = mysqli_query($con, "select * from permissions1 where users_id = '$uid'");
                  while ($rowp = mysqli_fetch_array($qp)) {
                    ?>

                    <?php if ($rowp['dfr1'] == 'on') { ?>
                      <!-- Column 1 - -->



                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="ViewFarmer.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-tractor" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Farmers</span>

                              <span class="info-box-number"><?php echo $totalFarmer; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php }
                    if ($rowp['dfr2'] == 'on') { ?>
                      <!-- Column 2 - -->



                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewFarmerFamilyAll.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-users" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Farmer family</span>

                              <span class="info-box-number"><?php echo $totalFamily; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php }
                    if ($rowp['dfr5'] == 'on') { ?>
                      <!-- Column 3 - -->



                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewAssociation.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-handshake" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Association</span>

                              <span class="info-box-number"><?php echo $Totalassociation; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                      <!-- fix for small devices only -->
                      <div class="clearfix hidden-md-up"></div>

                      <!-- Column 4 - -->
                    <?php }
                    if ($rowp['dfr6'] == 'on') { ?>



                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewAssociationMember.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-user-friends" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Assoc members</span>

                              <span class="info-box-number"><?php echo $Totalassociation_member; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>
                    </div>

                  <?php } ?>
                  <?php if ($rowp['dfr0'] == 'on') { ?>
                    <div class="row">
                      <!-- Column 1 - -->


                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewDirectSupport.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-hands-helping" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Direct support</span>

                              <span class="info-box-number"><?php echo $TotalSupport; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>



                      <!-- Column 3 - -->

                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewDirectSupport.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-utensils" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Basic consumption Support</span>

                              <span class="info-box-number"><?php echo $Totalbasic_consumption;
                              echo " br"; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                      <!-- Column 4 - -->

                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewDirectSupport.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-home" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Accommodation support</span>

                              <span class="info-box-number"><?php echo $Totalaccommodation;
                              echo " br"; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                      <!-- Column 4 - -->
                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewDirectSupport.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-hand-holding-heart" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Total Direct support</span>

                              <span class="info-box-number"><?php echo $total_month_support;
                              echo " br"; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>
                      <!-- fix for small devices only -->
                      <div class="clearfix hidden-md-up"></div>


                    </div>
                  <?php } ?>
                  <div class="row">

                    <?php if ($rowp['dfr3'] == 'on') { ?>
                      <!-- Column 1 - -->
                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewFarmerPossessionAll.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-map-marked-alt" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Claimed Land</span>

                              <span class="info-box-number"><?php echo $TotalclaimedLand;
                              echo " Sq.m"; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php }
                    if ($rowp['dfr4'] == 'on') { ?>
                      <!-- Column 2 - -->



                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewFarmerUnclaimedPossession.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-map" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">UnClaimed Land</span>

                              <span class="info-box-number"><?php echo $TotalunclaimedLand;
                              echo " Sq.m"; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php }
                    if ($rowp['dfr11'] == 'on') { ?>
                      <!-- Column 3 - -->



                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewCondominiumLot.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-building" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Condominium Lot</span>

                              <span class="info-box-number"><?php echo $condominium_lot; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php }
                    if ($rowp['dfr12'] == 'on') { ?>
                      <!-- Column 2 - -->
                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="viewYetawawaluAll.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-file-signature" style="font-size: 1.0rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">Contracted</span>

                              <span class="info-box-number"><?php echo $Tcontracted; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>


                    <?php }
                  }
                  ?>
                </div>

              <?php } ?>


              <?php if ($row['adModule'] == 'on') {
                $checked = 'checked'; ?>
                <div class="row">
                  <div class="col-md-12">
                    <h1 class="page-head-line"><i class="fas fa-leaf"></i> AD Summary Reports</h1>
                  </div>
                </div>

                <div class="row">

                  <?php
                  $qp = mysqli_query($con, "select * from permissions1 where users_id = '$uid'");
                  while ($rowp = mysqli_fetch_array($qp)) {
                    ?>
                    <!-- Column 1 - -->
                    <div class="col-12 col-sm-6 col-md-3">
                      <div class="info-box mb-3">
                        <span class="info-box-icon  elevation-1"><i class="fas fa-users"></i></span>
                        <div class="info-box-content">
                          <span class="info-box-text">AD Reports </span>
                          <span class="info-box-number">0 </span>
                        </div>
                      </div>

                    </div>


                  <?php } ?>
                </div>
              <?php } ?>

              <?php if ($row['ldModule'] == 'on') {
                $checked = 'checked'; ?>
                <div class="row">
                  <div class="col-md-12">
                    <h1 class="page-head-line"><i class="fas fa-paw"></i> LD Summary Reports</h1>
                  </div>
                </div>
                <div class="row">

                  <?php
                  $qp = mysqli_query($con, "select * from permissions where users_id = '$uid'");
                  while ($rowp = mysqli_fetch_array($qp)) {
                    ?>
                    <?php
                    if ($rowp['hen'] == 'on') { ?>
                      <!-- Column 1 - -->

                      <!-- Column 1 - -->

                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_indexhen.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-drumstick-bite" style="font-size: 1.2rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;"> ዶሮ ብዛት</span>

                              <span class="info-box-number"><?php
                              $totalhenst = $totalhens + $totalhens1 + $totalhens2;
                              echo $totalhenst; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>



                    <?php } ?>
                    <?php if ($rowp['beens'] == 'on') { ?>

                      <!--  -->
                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_indexbeen.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-bug" style="font-size: 1.2rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">የንብ ቀፎ ብዛት</span>

                              <span class="info-box-number"><?php echo $totalbeen; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>


                    <?php } ?>
                    <?php if ($rowp['kebiti'] == 'on') { ?>

                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_indexcattle.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-hippo" style="font-size: 1.2rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;"> ከብት ብዛት</span>

                              <span class="info-box-number"><?php echo $totctd; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php } ?>
                    <?php if ($rowp['sheep'] == 'on') { ?>



                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_indexsheep.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-horse" style="font-size: 1.2rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">በግና ፍየል</span>

                              <span class="info-box-number"><?php echo $totalsheep; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php } ?>

                    <?php if ($rowp['asema'] == 'on') { ?>


                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_indexpig.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-piggy-bank" style="font-size: 1.2rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">አሳማ</span>

                              <span class="info-box-number"><?php echo $totalpig; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php } ?>
                    <?php if ($rowp['fish'] == 'on') { ?>




                      <!--  -->
                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_indexfish.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-fish" style="font-size: 1.2rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">አሳ ዕርባታ</span>

                              <span class="info-box-number"><?php echo $totalfish; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>


                    <?php } ?>
                    <?php if ($rowp['meno'] == 'on') { ?>

                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_indexfoodprocess.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fas fa-box" style="font-size: 1.2rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">መኖ ማቀነባበር</span>

                              <span class="info-box-number"><?php echo $totalfa; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>




                    <?php } ?>
                    <?php if ($rowp['resources'] == 'on') { ?>



                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="L_indexfoodprocess.php">
                          <div class="info-box mb-3">
                            <!-- keep markup simple; bg class removed so custom light background applies -->
                            <span class="info-box-icon elevation-1"
                              style="background-color: #e6f9ec; color: #228B22; font-family:open sans; ">
                              <i class="fa fa-anchor" style="font-size: 1.2rem;"></i>
                            </span>
                            <div class="info-box-content">
                              <span class="info-box-text" style=" font-weight:100;">የግብአት መረጃ</span>

                              <span class="info-box-number"><?php echo $condominium_lot; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php } ?>
                    <?php if ($rowp['health'] == 'on') { ?>
                      <div class="col-12 col-sm-6 col-md-3">
                        <a href="">
                          <div class="info-box mb-3">
                            <span class="info-box-icon  elevation-1"><i class="fas fa-tachometer-alt"></i></span>

                            <div class="info-box-content">
                              <span class="info-box-text">የጤና መረጃ </span>
                              <span class="info-box-number"> <?php echo $condominium_lot; ?></span>

                            </div>
                          </div>
                        </a>
                      </div>

                    <?php } ?>


                  <?php } ?>
                </div>
              <?php } ?>





              <!-- ========================================= -->
              <!-- ===========       FDR Graph      ======= -->
              <!-- ========================================= -->

              <?php if ($row['fdrModule'] == 'on') {
                $checked = 'checked'; ?>

                <div class="row">
                  <div class="col-md-12">
                    <h1 class="page-head-line">Total Graphs </h1>
                  </div>
                </div>
                <div class="row">
                  <div class="col-lg-6">
                    <div class="card">
                      <div class="card-header border-0">
                        <div class="d-flex justify-content-between">
                          <h3 class="card-title">DFR Data </h3>
                          <a href="javascript:void(0);">DFR Report</a>
                        </div>
                      </div>
                      <div class="card-body">

                        <div class="position-relative mb-4">
                          <!-- <canvas id="visitors-chart" height="200"></canvas> -->
                          <canvas id="myChart" height="200"></canvas>
                        </div>


                      </div>
                    </div>
                    <!-- /.card -->

                    <!-- /.card -->
                  </div>



                  <!-- /.col-md-6 -->
                  <div class="col-lg-6">
                    <div class="card">
                      <div class="card-header border-0">
                        <div class="d-flex justify-content-between">
                          <h3 class="card-title">Gender Data </h3>
                          <a href="javascript:void(0);">Gender Report</a>
                        </div>
                      </div>
                      <div class="card-body">

                        <div class="position-relative mb-4">
                          <!-- <canvas id="visitors-chart" height="200"></canvas> -->
                          <canvas id="myChart2" height="200"></canvas>
                        </div>


                      </div>
                    </div>
                    <!-- /.card -->

                    <!-- /.card -->
                  </div>
                </div>
                <!-- /.row -->


                <div class="row">
                  <div class="col-lg-6">
                    <div class="card ">
                      <div class="card-header">
                        <h3 class="card-title">Farmer Status</h3>

                        <div class="card-tools">
                          <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                          </button>
                          <button type="button" class="btn btn-tool" data-card-widget="remove">
                            <i class="fas fa-times"></i>
                          </button>
                        </div>
                      </div>
                      <div class="card-body">
                        <canvas id="donutChart"
                          style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                      </div>
                      <!-- /.card-body -->
                    </div>
                    <!-- /.card -->

                    <!-- /.card -->
                  </div>
                  <!-- /.col-md-6 -->
                  <div class="col-lg-6">
                    <div class="card ">
                      <div class="card-header">
                        <h3 class="card-title">Farmer Family Status</h3>

                        <div class="card-tools">
                          <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                          </button>
                          <button type="button" class="btn btn-tool" data-card-widget="remove">
                            <i class="fas fa-times"></i>
                          </button>
                        </div>
                      </div>
                      <div class="card-body">
                        <canvas id="Farmerchart"
                          style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                      </div>
                      <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                  </div>
                  <!-- /.col-md-6 -->
                </div>
                <!-- /.row -->
              <?php } ?>








              <!-- ========================================= -->
              <!-- ===========       LD Graph        ======= -->
              <!-- ========================================= -->
              <?php if ($row['ldModule'] == 'on') {
                $checked = 'checked'; ?>


                <div class="row">
                  <div class="col-lg-6">
                    <div class="card">
                      <div class="card-header border-0">
                        <div class="d-flex justify-content-between">
                          <h3 class="card-title">LD Data </h3>
                          <a href="javascript:void(0);">LD Report</a>
                        </div>
                      </div>
                      <div class="card-body">

                        <div class="position-relative mb-4">
                          <!-- <canvas id="visitors-chart" height="200"></canvas> -->
                          <canvas id="lmyChart" height="200"></canvas>
                        </div>


                      </div>
                    </div>
                    <!-- /.card -->

                    <!-- /.card -->
                  </div>



                  <!-- /.col-md-6 -->
                  <div class="col-lg-6">
                    <div class="card">
                      <div class="card-header border-0">
                        <div class="d-flex justify-content-between">
                          <h3 class="card-title">LD Data </h3>
                          <a href="javascript:void(0);">LD Report</a>
                        </div>
                      </div>
                      <div class="card-body">

                        <div class="position-relative mb-4">
                          <!-- <canvas id="visitors-chart" height="200"></canvas> -->
                          <canvas id="ldmyChart" height="200"></canvas>
                        </div>


                      </div>
                    </div>
                    <!-- /.card -->

                    <!-- /.card -->
                  </div>
                </div>
                <!-- /.row -->







              <?php } ?>


            <?php } ?>


            <!-- ============================================================ -->
            <!-- ====  ENHANCED ANALYTICS SECTION (DFR + LD)  ============== -->
            <!-- ============================================================ -->
            <?php if (!empty($hasFdrModule)): ?>

              <!-- ─── DFR DEEP ANALYSIS ─── -->
              <h1 class="analytics-section-head"><i class="fas fa-chart-bar"></i> DFR Deep Analysis</h1>

              <!-- KPI Row -->
              <div class="stat-kpi-row">
                <div class="kpi-card green">
                  <div class="kpi-icon"><i class="fas fa-tractor"></i></div>
                  <div class="kpi-label">Total Farmers</div>
                  <div class="kpi-val"><?= $totalFarmer ?></div>
                  <div class="kpi-sub"><?= $dfr_male ?> M / <?= $dfr_female ?> F</div>
                </div>
                <div class="kpi-card blue">
                  <div class="kpi-icon"><i class="fas fa-users"></i></div>
                  <div class="kpi-label">Farmer Family</div>
                  <div class="kpi-val"><?= $totalFamily ?></div>
                  <div class="kpi-sub"><?= $ff_male ?> M / <?= $ff_female ?> F</div>
                </div>
                <div class="kpi-card amber">
                  <div class="kpi-icon"><i class="fas fa-handshake"></i></div>
                  <div class="kpi-label">Associations</div>
                  <div class="kpi-val"><?= $Totalassociation ?></div>
                  <div class="kpi-sub"><?= $Totalassociation_member ?> members</div>
                </div>
                <div class="kpi-card green">
                  <div class="kpi-icon"><i class="fas fa-map-marked-alt"></i></div>
                  <div class="kpi-label">Claimed Land</div>
                  <div class="kpi-val"><?= number_format($claimed_land, 0) ?></div>
                  <div class="kpi-sub">Sq. meters</div>
                </div>
                <div class="kpi-card rose">
                  <div class="kpi-icon"><i class="fas fa-map"></i></div>
                  <div class="kpi-label">Unclaimed Land</div>
                  <div class="kpi-val"><?= number_format($unclaimed_land, 0) ?></div>
                  <div class="kpi-sub">Sq. meters</div>
                </div>
                <div class="kpi-card violet">
                  <div class="kpi-icon"><i class="fas fa-seedling"></i></div>
                  <div class="kpi-label">Investment Land</div>
                  <div class="kpi-val"><?= number_format($investment_land, 0) ?></div>
                  <div class="kpi-sub">Sq. meters invested</div>
                </div>
                <div class="kpi-card cyan">
                  <div class="kpi-icon"><i class="fas fa-hands-helping"></i></div>
                  <div class="kpi-label">Direct Support</div>
                  <div class="kpi-val"><?= $TotalSupport ?></div>
                  <div class="kpi-sub"><?= number_format($ds_total, 0) ?> ETB total</div>
                </div>
                <div class="kpi-card blue">
                  <div class="kpi-icon"><i class="fas fa-building"></i></div>
                  <div class="kpi-label">Condominium Lot</div>
                  <div class="kpi-val"><?= $condo_count ?></div>
                  <div class="kpi-sub"><?= $contracted_count ?> contracted</div>
                </div>
                <div class="kpi-card amber">
                  <div class="kpi-icon"><i class="fas fa-cogs"></i></div>
                  <div class="kpi-label">Machinery</div>
                  <div class="kpi-val"><?= $machinery_count ?></div>
                  <div class="kpi-sub">Equipment registered</div>
                </div>
                <div class="kpi-card green">
                  <div class="kpi-icon"><i class="fas fa-graduation-cap"></i></div>
                  <div class="kpi-label">Trainees</div>
                  <div class="kpi-val"><?= $trainees_count ?></div>
                  <div class="kpi-sub"><?= $train_male ?> M / <?= $train_female ?> F</div>
                </div>
                <div class="kpi-card rose">
                  <div class="kpi-icon"><i class="fas fa-store"></i></div>
                  <div class="kpi-label">Shop / House Info</div>
                  <div class="kpi-val"><?= $shop_count ?></div>
                  <div class="kpi-sub">Registered properties</div>
                </div>
                <div class="kpi-card violet">
                  <div class="kpi-icon"><i class="fas fa-chart-line"></i></div>
                  <div class="kpi-label">Investment Cases</div>
                  <div class="kpi-val"><?= $invest_count ?></div>
                  <div class="kpi-sub"><?= $assoc_support_count ?> assoc. support</div>
                </div>
              </div>

              <!-- Charts Row 1: Farmer Demographics -->
              <div class="chart-grid-2">
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-venus-mars" style="color:#008785"></i> Farmer Gender &amp;
                    Work Status <span class="chart-badge">DFR</span></div>
                  <canvas id="dfrGenderChart" height="220"></canvas>
                </div>
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-user-friends" style="color:#008785"></i> Farmer Family
                    Analysis <span class="chart-badge">DFR</span></div>
                  <canvas id="dfrFamilyChart" height="220"></canvas>
                </div>
              </div>

              <!-- Charts Row 2: Education & Work Type -->
              <div class="chart-grid-2">
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-graduation-cap" style="color:#008785"></i> Farmer Education
                    Level <span class="chart-badge">DFR</span></div>
                  <canvas id="dfrEduChart" height="240"></canvas>
                </div>
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-briefcase" style="color:#008785"></i> Farmer Work Type
                    Distribution <span class="chart-badge">DFR</span></div>
                  <canvas id="dfrWorkChart" height="240"></canvas>
                </div>
              </div>

              <!-- Charts Row 3: Land & Investment -->
              <div class="chart-grid-3">
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-map" style="color:#008785"></i> Land Summary (Sq.m) <span
                      class="chart-badge">DFR</span></div>
                  <canvas id="dfrLandChart" height="220"></canvas>
                </div>
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-chart-line" style="color:#008785"></i> Investment Sector
                    Breakdown <span class="chart-badge">DFR</span></div>
                  <canvas id="dfrInvestChart" height="220"></canvas>
                </div>
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-money-bill-wave" style="color:#008785"></i> Direct Support
                    Budget (ETB) <span class="chart-badge">DFR</span></div>
                  <canvas id="dfrSupportChart" height="220"></canvas>
                </div>
              </div>

              <!-- Work Ability Progress Bars -->
              <div class="chart-grid-2">
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-tractor" style="color:#008785"></i> Farmer Work Ability
                    Breakdown</div>
                  <?php $ftotal = max(1, $dfr_able + $dfr_unable); ?>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span><i class="fas fa-check-circle" style="color:#10b981"></i> Able to
                        Work</span><span><?= $dfr_able ?> / <?= $dfr_able + $dfr_unable ?></span></div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill"
                        style="width:<?= round($dfr_able / $ftotal * 100) ?>%; background:#10b981;"></div>
                    </div>
                  </div>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span><i class="fas fa-times-circle" style="color:#ef4444"></i> Unable
                        to Work</span><span><?= $dfr_unable ?></span></div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill"
                        style="width:<?= round($dfr_unable / $ftotal * 100) ?>%; background:#ef4444;"></div>
                    </div>
                  </div>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span><i class="fas fa-wheelchair" style="color:#f59e0b"></i> With
                        Disability</span><span><?= $dfr_disab ?></span></div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill"
                        style="width:<?= round($dfr_disab / $ftotal * 100) ?>%; background:#f59e0b;"></div>
                    </div>
                  </div>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span><i class="fas fa-coins" style="color:#3b82f6"></i> With
                        Income</span><span><?= $dfr_income_yes ?></span></div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill"
                        style="width:<?= round($dfr_income_yes / max(1, $totalFarmer) * 100) ?>%; background:#3b82f6;"></div>
                    </div>
                  </div>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span><i class="fas fa-ban" style="color:#94a3b8"></i> No
                        Income</span><span><?= $dfr_income_no ?></span></div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill"
                        style="width:<?= round($dfr_income_no / max(1, $totalFarmer) * 100) ?>%; background:#94a3b8;"></div>
                    </div>
                  </div>
                </div>

                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-handshake" style="color:#008785"></i> Association &amp;
                    Member Summary</div>
                  <table class="summary-table">
                    <thead>
                      <tr>
                        <th>Category</th>
                        <th>Count</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>Total Associations</td>
                        <td><strong><?= $Totalassociation ?></strong></td>
                        <td><span class="badge-pill badge-green">Active</span></td>
                      </tr>
                      <tr>
                        <td>Association Members</td>
                        <td><strong><?= $Totalassociation_member ?></strong></td>
                        <td><span class="badge-pill badge-blue">Registered</span></td>
                      </tr>
                      <tr>
                        <td>Male Members</td>
                        <td><?= $assoc_male ?></td>
                        <td><span class="badge-pill badge-blue">Male</span></td>
                      </tr>
                      <tr>
                        <td>Female Members</td>
                        <td><?= $assoc_female ?></td>
                        <td><span class="badge-pill badge-amber">Female</span></td>
                      </tr>
                      <tr>
                        <td>Assoc. Received Support</td>
                        <td><?= $assoc_support_count ?></td>
                        <td><span class="badge-pill badge-green">Supported</span></td>
                      </tr>
                      <tr>
                        <td>Contracted (Yetawawalu)</td>
                        <td><?= $contracted_count ?></td>
                        <td><span class="badge-pill badge-amber">Contracted</span></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- DFR 6-Year Trend Chart -->
              <div class="chart-card" style="margin-bottom:20px;">
                <div class="chart-card-title"><i class="fas fa-chart-line" style="color:#008785"></i> 6-Year Registration
                  Trend (Farmers vs. Family) <span class="chart-badge">DFR Trend</span></div>
                <div style="position:relative; height:240px;">
                  <canvas id="dfrTrendChart"></canvas>
                </div>
              </div>

            <?php endif; /* fdrModule */ ?>


            <!-- ─── LD DEEP ANALYSIS ─── -->
            <?php if (!empty($hasLdModule)): ?>
              <h1 class="analytics-section-head"><i class="fas fa-paw"></i> LD Deep Analysis</h1>

              <!-- LD KPI Row -->
              <div class="stat-kpi-row">
                <div class="kpi-card green">
                  <div class="kpi-icon"><i class="fas fa-drumstick-bite"></i></div>
                  <div class="kpi-label">Chickens (Total)</div>
                  <div class="kpi-val"><?= number_format($totalhens + $totalhens1 + $totalhens2, 0) ?></div>
                  <div class="kpi-sub">Egg + Meat + Chick</div>
                </div>
                <div class="kpi-card blue">
                  <div class="kpi-icon"><i class="fas fa-hippo"></i></div>
                  <div class="kpi-label">Cattle</div>
                  <div class="kpi-val"><?= number_format($totctd, 0) ?></div>
                  <div class="kpi-sub"><?= number_format($mcows2, 0) ?> milking cows</div>
                </div>
                <div class="kpi-card amber">
                  <div class="kpi-icon"><i class="fas fa-horse"></i></div>
                  <div class="kpi-label">Sheep &amp; Goat</div>
                  <div class="kpi-val"><?= number_format($totalsheep, 0) ?></div>
                  <div class="kpi-sub">Total breeding</div>
                </div>
                <div class="kpi-card rose">
                  <div class="kpi-icon"><i class="fas fa-piggy-bank"></i></div>
                  <div class="kpi-label">Pigs</div>
                  <div class="kpi-val"><?= number_format($totalpig, 0) ?></div>
                  <div class="kpi-sub">Total breeding</div>
                </div>
                <div class="kpi-card cyan">
                  <div class="kpi-icon"><i class="fas fa-fish"></i></div>
                  <div class="kpi-label">Fish Farming</div>
                  <div class="kpi-val"><?= number_format($totalfish, 0) ?></div>
                  <div class="kpi-sub">Total breeding</div>
                </div>
                <div class="kpi-card violet">
                  <div class="kpi-icon"><i class="fas fa-bug"></i></div>
                  <div class="kpi-label">Beehives</div>
                  <div class="kpi-val"><?= number_format($totalbeen, 0) ?></div>
                  <div class="kpi-sub">Total hives</div>
                </div>
                <div class="kpi-card green">
                  <div class="kpi-icon"><i class="fas fa-tint"></i></div>
                  <div class="kpi-label">Milk Production</div>
                  <div class="kpi-val"><?= number_format($milk_total, 0) ?></div>
                  <div class="kpi-sub"><?= $milk_records ?> records</div>
                </div>
                <div class="kpi-card blue">
                  <div class="kpi-icon"><i class="fas fa-syringe"></i></div>
                  <div class="kpi-label">Vaccinated Animals</div>
                  <div class="kpi-val"><?= $vacc_count ?></div>
                  <div class="kpi-sub"><?= $treated_count ?> treated</div>
                </div>
                <div class="kpi-card amber">
                  <div class="kpi-icon"><i class="fas fa-dna"></i></div>
                  <div class="kpi-label">Inseminations</div>
                  <div class="kpi-val"><?= $insem_count ?></div>
                  <div class="kpi-sub">Recorded sessions</div>
                </div>
                <div class="kpi-card rose">
                  <div class="kpi-icon"><i class="fas fa-dog"></i></div>
                  <div class="kpi-label">Dog Registered</div>
                  <div class="kpi-val"><?= $dog_reg ?></div>
                  <div class="kpi-sub"><?= $dog_vacc ?> vaccinated</div>
                </div>
                <div class="kpi-card cyan">
                  <div class="kpi-icon"><i class="fas fa-box"></i></div>
                  <div class="kpi-label">Feed Processing</div>
                  <div class="kpi-val"><?= number_format($totalfa, 0) ?></div>
                  <div class="kpi-sub">Production units</div>
                </div>
                <div class="kpi-card violet">
                  <div class="kpi-icon"><i class="fas fa-users"></i></div>
                  <div class="kpi-label">LD Service Users</div>
                  <div class="kpi-val"><?= $ld_total_users ?></div>
                  <div class="kpi-sub"><?= $ld_male_users ?> M / <?= $ld_female_users ?> F</div>
                </div>
              </div>

              <!-- LD Charts Row 1 -->
              <div class="chart-grid-2">
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-paw" style="color:#008785"></i> Livestock Population
                    Overview <span class="chart-badge">LD</span></div>
                  <canvas id="ldLivestockChart" height="240"></canvas>
                </div>
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-drumstick-bite" style="color:#008785"></i> Chicken Type
                    Breakdown <span class="chart-badge">LD</span></div>
                  <canvas id="ldChickenChart" height="240"></canvas>
                </div>
              </div>

              <!-- LD Charts Row 2 -->
              <div class="chart-grid-2">
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-syringe" style="color:#008785"></i> Veterinary Services
                    <span class="chart-badge">LD</span></div>
                  <canvas id="ldVetChart" height="220"></canvas>
                </div>
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-users" style="color:#008785"></i> LD User &amp; Institution
                    Summary <span class="chart-badge">LD</span></div>
                  <table class="summary-table">
                    <thead>
                      <tr>
                        <th>Category</th>
                        <th>Count</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>Total Service Users</td>
                        <td><strong><?= $ld_total_users ?></strong></td>
                      </tr>
                      <tr>
                        <td>Male Users</td>
                        <td><?= $ld_male_users ?></td>
                      </tr>
                      <tr>
                        <td>Female Users</td>
                        <td><?= $ld_female_users ?></td>
                      </tr>
                      <tr>
                        <td>LD Associations</td>
                        <td><?= $asusq ?></td>
                      </tr>
                      <tr>
                        <td>LD Institutions</td>
                        <td><?= $inusq ?></td>
                      </tr>
                      <tr>
                        <td>Resource Teams</td>
                        <td><?= $resource_count ?></td>
                      </tr>
                      <tr>
                        <td>LD Support Records</td>
                        <td><?= $ld_support_count ?></td>
                      </tr>
                      <tr>
                        <td>Dog Eliminated</td>
                        <td><?= $dog_elim ?></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Cattle Detail -->
              <div class="chart-grid-3">
                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-hippo" style="color:#008785"></i> Cattle Detail Breakdown
                  </div>
                  <?php $cattleT = max(1, $mcows2 + $nmcows + $noheifers + $malecalves + $femalecalves); ?>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span>Milking Cows</span><span><?= number_format($mcows2, 0) ?></span>
                    </div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill" style="width:<?= round($mcows2 / $cattleT * 100) ?>%; background:#10b981;">
                      </div>
                    </div>
                  </div>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span>Non-Milking
                        Cows</span><span><?= number_format($nmcows, 0) ?></span></div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill" style="width:<?= round($nmcows / $cattleT * 100) ?>%; background:#64748b;">
                      </div>
                    </div>
                  </div>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span>Heifers</span><span><?= number_format($noheifers, 0) ?></span>
                    </div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill"
                        style="width:<?= round($noheifers / $cattleT * 100) ?>%; background:#f59e0b;"></div>
                    </div>
                  </div>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span>Male
                        Calves</span><span><?= number_format($malecalves, 0) ?></span></div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill"
                        style="width:<?= round($malecalves / $cattleT * 100) ?>%; background:#3b82f6;"></div>
                    </div>
                  </div>
                  <div class="progress-stat">
                    <div class="progress-stat-label"><span>Female
                        Calves</span><span><?= number_format($femalecalves, 0) ?></span></div>
                    <div class="progress-bar-wrap">
                      <div class="progress-bar-fill"
                        style="width:<?= round($femalecalves / $cattleT * 100) ?>%; background:#f43f5e;"></div>
                    </div>
                  </div>
                </div>

                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-bug" style="color:#008785"></i> Beehive Type Breakdown
                  </div>
                  <canvas id="ldBeenChart" height="220"></canvas>
                </div>

                <div class="chart-card">
                  <div class="chart-card-title"><i class="fas fa-dog" style="color:#008785"></i> Dog Management Services
                  </div>
                  <canvas id="ldDogChart" height="220"></canvas>
                </div>
              </div>

            <?php endif; /* ldModule */ ?>


          </div>
          <!-- /.container-fluid -->
        </div>
        <!-- /.content -->
      </div>
      <!-- /.content-wrapper -->

      <!-- Control Sidebar -->
      <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
      </aside>

      <?php include("includes/footer.php"); ?>
    </div>
    <script src="../assets/plugins/jquery/jquery.min.js"></script>
    <script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/adminlte.js"></script>
    <script src="../assets/plugins/chart.js/Chart.min.js"></script>
    <script src="../dist/js/demo.js"></script>
    <script src="../dist/js/pages/dashboard3.js"></script>
    <script src="../assets/plugins/flot/jquery.flot.js"></script>
    <script src="../assets/plugins/flot/plugins/jquery.flot.resize.js"></script>
    <script src="../assets/plugins/flot/plugins/jquery.flot.pie.js"></script>
    <script>
      //-------------
      //- DONUT CHART -
      //-------------
      // Get context with jQuery - using jQuery's .get() method.
      var donutChartCanvas = $('#donutChart').get(0).getContext('2d')
      var donutData = {
        labels: [
          'Live = <?php echo $Fstatus1; ?>',
          'Unlive = <?php echo $Fstatus2; ?>',
          'Able to work = <?php echo $AbleTw; ?>',
          'Unable to work = <?php echo $UnableTw; ?>',
          'Disability = <?php echo $Disability; ?>'
        ],
        datasets: [
          {
            data: [<?php echo $Fstatus1; ?>, <?php echo $Fstatus2; ?>, <?php echo $AbleTw; ?>, <?php echo $UnableTw; ?>, <?php echo $Disability; ?>],
            backgroundColor: ['#f39c12', 'red', '#3c8dbc', '#00c0ef', '#d2d6de'],
          }
        ]
      }
      var donutOptions = {
        maintainAspectRatio: false,
        responsive: true,
      }
      //Create pie or douhnut chart
      // You can switch between pie and douhnut using the method below.
      new Chart(donutChartCanvas, {
        type: 'doughnut',
        data: donutData,
        options: donutOptions
      })

      //-------------
      //- PIE CHART -
      //-------------
      // Get context with jQuery - using jQuery's .get() method.

      var pieChartCanvas = $('#Farmerchart').get(0).getContext('2d')
      var pieDatas = {
        labels: [
          'Able to work = <?php echo $ffAbleTw; ?>',
          'Unable to work = <?php echo $ffUnableTw; ?>',
          'Disability = <?php echo $ffDisab; ?>',
          'Not Disable = <?php echo $ffDisaba; ?>'
        ],
        datasets: [
          {
            data: [<?php echo $ffAbleTw; ?>, <?php echo $ffUnableTw; ?>, <?php echo $ffDisab; ?>, <?php echo $ffDisaba; ?>],
            backgroundColor: ['#3c8dbc', '#00c0ef', 'red', '#d2d6de'],
          }
        ]
      }
      var pieData = pieDatas;
      var pieOptions = {
        maintainAspectRatio: false,
        responsive: true,
      }
      //Create pie or douhnut chart
      // You can switch between pie and douhnut using the method below.
      new Chart(pieChartCanvas, {
        type: 'pie',
        data: pieData,
        options: pieOptions
      })



      //Create pie or douhnut chart
      // You can switch between pie and douhnut using the method below.
      new Chart(donutChartCanvas, {
        type: 'doughnut',
        data: donutData,
        options: donutOptions
      })

      //-------------
      //- PIE CHART -
      //-------------
      // Get context with jQuery - using jQuery's .get() method.
      var pieChartCanvas = $('#pieChart2').get(0).getContext('2d')
      var pieData = donutData;
      var pieOptions = {
        maintainAspectRatio: false,
        responsive: true,
      }
      //Create pie or douhnut chart
      // You can switch between pie and douhnut using the method below.
      new Chart(pieChartCanvas, {
        type: 'pie',
        data: pieData,
        options: pieOptions
      })


    </script>



    <!-- FD report -->
    <script>
      var xValues = ["Farmer", "Farmer Family", "Direct Support", "Association"];
      var yValues = [<?php echo $totalFarmer; ?>, <?php echo $totalFamily; ?>, <?php echo $TotalSupport; ?>, <?php echo $Totalassociation; ?>, 0];
      var barColors = ["blue", "red", "green", "orange", "brown"];

      new Chart("myChart", {
        type: "bar",
        data: {
          labels: xValues,
          datasets: [{
            backgroundColor: barColors,
            data: yValues
          }]
        },
        options: {
          legend: { display: false },
          title: {
            display: true,
            text: "DFR"
          }
        }
      });
    </script>

    <!-- Gender checking -->
    <script>
      var xValues = ["Male Farmer", "Female Farmer", "Male Farmer Family", "Female Farmer Family", "Male Assocation Member", "Female Assocation Member"];
      var yValues = [<?php echo $totalMaleFarmer; ?>, <?php echo $totalFemaleFarmer; ?>, <?php echo $totalMaleFamily; ?>, <?php echo $TotalMaleMember; ?>, <?php echo $TotalFemaleMember; ?>, 0];
      var barColors = ["#06BBCC", "#fd7e14", "green", "orange", "brown"];

      new Chart("myChart2", {
        type: "bar",
        data: {
          labels: xValues,
          datasets: [{
            backgroundColor: barColors,
            data: yValues
          }]
        },
        options: {
          legend: { display: false },
          title: {
            display: true,
            text: "Family and Association Member gender"
          }
        }
      });
    </script>

    <!-- Total checking -->
    <script>
      var xValues = ["Male Farmer Family", "Female Farmer Family", "Male Assocation Member", "Female Assocation Member", "Male Farmer Family", "Female Farmer Family", "Male Assocation Member", "Female Assocation Member", "Male Farmer Family", "Female Farmer Family", "Male Assocation Member", "Female Assocation Member"];
      var yValues = [<?php echo $totalFarmer; ?>, <?php echo $totalFamily; ?>, <?php echo $TotalSupport; ?>, <?php echo $Totalassociation; ?>, <?php echo $totalFarmer; ?>, <?php echo $totalFamily; ?>, <?php echo $TotalSupport; ?>, <?php echo $Totalassociation; ?>, 0];
      var barColors = ["#06BBCC", "#fd7e14", "green", "orange", "brown", "#06BBCC", "#fd7e14", "green", "orange", "brown", "#06BBCC", "#fd7e14", "green", "orange", "brown"];

      new Chart("myChart3", {
        type: "bar",
        data: {
          labels: xValues,
          datasets: [{
            backgroundColor: barColors,
            data: yValues
          }]
        },
        options: {
          legend: { display: false },
          title: {
            display: true,
            text: "Family and Association Member gender"
          }
        }
      });
    </script>

    <script>
      $(function () {
        /*
         * Flot Interactive Chart
         * -----------------------
         */
        // We use an inline data source in the example, usually data would
        // be fetched from a server
        var data = [],
          totalPoints = 100

        function getRandomData() {

          if (data.length > 0) {
            data = data.slice(1)
          }

          // Do a random walk
          while (data.length < totalPoints) {

            var prev = data.length > 0 ? data[data.length - 1] : 50,
              y = prev + Math.random() * 10 - 5

            if (y < 0) {
              y = 0
            } else if (y > 100) {
              y = 100
            }

            data.push(y)
          }

          // Zip the generated y values with the x values
          var res = []
          for (var i = 0; i < data.length; ++i) {
            res.push([i, data[i]])
          }

          return res
        }

        var interactive_plot = $.plot('#interactive', [
          {
            data: getRandomData(),
          }
        ],
          {
            grid: {
              borderColor: '#f3f3f3',
              borderWidth: 1,
              tickColor: '#f3f3f3'
            },
            series: {
              color: '#3c8dbc',
              lines: {
                lineWidth: 2,
                show: true,
                fill: true,
              },
            },
            yaxis: {
              min: 0,
              max: 100,
              show: true
            },
            xaxis: {
              show: true
            }
          }
        )

        var updateInterval = 500 //Fetch data ever x milliseconds
        var realtime = 'on' //If == to on then fetch data every x seconds. else stop fetching
        function update() {

          interactive_plot.setData([getRandomData()])

          // Since the axes don't change, we don't need to call plot.setupGrid()
          interactive_plot.draw()
          if (realtime === 'on') {
            setTimeout(update, updateInterval)
          }
        }

        //INITIALIZE REALTIME DATA FETCHING
        if (realtime === 'on') {
          update()
        }
        //REALTIME TOGGLE
        $('#realtime .btn').click(function () {
          if ($(this).data('toggle') === 'on') {
            realtime = 'on'
          }
          else {
            realtime = 'off'
          }
          update()
        })
        /*
         * END INTERACTIVE CHART
         */


        /*
         * LINE CHART
         * ----------
         */
        //LINE randomly generated data

        var sin = [],
          cos = []
        for (var i = 0; i < 14; i += 0.5) {
          sin.push([i, Math.sin(i)])
          cos.push([i, Math.cos(i)])
        }
        var line_data1 = {
          data: sin,
          color: '#3c8dbc'
        }
        var line_data2 = {
          data: cos,
          color: '#00c0ef'
        }
        $.plot('#line-chart', [line_data1, line_data2], {
          grid: {
            hoverable: true,
            borderColor: '#f3f3f3',
            borderWidth: 1,
            tickColor: '#f3f3f3'
          },
          series: {
            shadowSize: 0,
            lines: {
              show: true
            },
            points: {
              show: true
            }
          },
          lines: {
            fill: false,
            color: ['#3c8dbc', '#f56954']
          },
          yaxis: {
            show: true
          },
          xaxis: {
            show: true
          }
        })
        //Initialize tooltip on hover
        $('<div class="tooltip-inner" id="line-chart-tooltip"></div>').css({
          position: 'absolute',
          display: 'none',
          opacity: 0.8
        }).appendTo('body')
        $('#line-chart').bind('plothover', function (event, pos, item) {

          if (item) {
            var x = item.datapoint[0].toFixed(2),
              y = item.datapoint[1].toFixed(2)

            $('#line-chart-tooltip').html(item.series.label + ' of ' + x + ' = ' + y)
              .css({
                top: item.pageY + 5,
                left: item.pageX + 5
              })
              .fadeIn(200)
          } else {
            $('#line-chart-tooltip').hide()
          }

        })
        /* END LINE CHART */

        /*
         * FULL WIDTH STATIC AREA CHART
         * -----------------
         */
        var areaData = [[2, 88.0], [3, 93.3], [4, 102.0], [5, 108.5], [6, 115.7], [7, 115.6],
        [8, 124.6], [9, 130.3], [10, 134.3], [11, 141.4], [12, 146.5], [13, 151.7], [14, 159.9],
        [15, 165.4], [16, 167.8], [17, 168.7], [18, 169.5], [19, 168.0]]
        $.plot('#area-chart', [areaData], {
          grid: {
            borderWidth: 0
          },
          series: {
            shadowSize: 0, // Drawing is faster without shadows
            color: '#00c0ef',
            lines: {
              fill: true //Converts the line chart to area chart
            },
          },
          yaxis: {
            show: false
          },
          xaxis: {
            show: false
          }
        })

        /* END AREA CHART */

        /*
         * BAR CHART
         * ---------
         */

        var bar_data = {
          data: [[1, 10], [2, 8], [3, 4], [4, 13], [5, 17], [6, 9]],
          bars: { show: true }
        }
        $.plot('#bar-chart', [bar_data], {
          grid: {
            borderWidth: 1,
            borderColor: '#f3f3f3',
            tickColor: '#f3f3f3'
          },
          series: {
            bars: {
              show: true, barWidth: 0.5, align: 'center',
            },
          },
          colors: ['#3c8dbc'],
          xaxis: {
            ticks: [[1, 'January'], [2, 'February'], [3, 'March'], [4, 'April'], [5, 'May'], [6, 'June']]
          }
        })
        /* END BAR CHART */

        /*
         * DONUT CHART
         * -----------
         */


        /*
         * END DONUT CHART
         */

      })

      /*
       * Custom Label formatter
       * ----------------------
       */
      function labelFormatter(label, series) {
        return '<div style="font-size:13px; text-align:center; padding:2px; color: #fff; font-weight: 600;">'
          + label
          + '<br>'
          + Math.round(series.percent) + '%</div>'
      }
    </script>




    <!-- ==================================== -->
    <!-- === LD Report ===================== -->
    <!-- FD report -->
    <script>
      var xValues = ["ተጠቃሚው ብዛት", "ወንድ ተጠቃሚው ብዛት", "ሴት ተጠቃሚው ብዛት",];
      var yValues = [<?php echo $usq; ?>, <?php echo $musq; ?>, <?php echo $fusq; ?>, 0];
      var barColors = ["blue", "red", "green", "orange", "brown"];

      new Chart("lmyChart", {
        type: "bar",
        data: {
          labels: xValues,
          datasets: [{
            backgroundColor: barColors,
            data: yValues
          }]
        },
        options: {
          legend: { display: false },
          title: {
            display: true,
            text: ""
          }
        }
      });
    </script>
    <script>
      var xValues = ["ማህበር ብዛት", "ተቋም ብዛት",];
      var yValues = [<?php echo $asusq; ?>, <?php echo $inusq; ?>, 0];
      var barColors = ["Orange", "red", "brown", "blue", "green"];

      new Chart("ldmyChart", {
        type: "bar",
        data: {
          labels: xValues,
          datasets: [{
            backgroundColor: barColors,
            data: yValues
          }]
        },
        options: {
          legend: { display: false },
          title: {
            display: true,
            text: ""
          }
        }
      });
    </script>

    <!-- ======================================================== -->
    <!-- === DFR & LD DEEP ANALYTICS CHARTS ===================== -->
    <!-- ======================================================== -->

    <?php if (!empty($hasFdrModule)): ?>
      <script>
        $(function () {
          var pieDoughnutOpts = {
            responsive: true,
            maintainAspectRatio: false,
            legend: { position: 'bottom', labels: { boxWidth: 12, fontSize: 11, padding: 10 } }
          };

          // 1. DFR Gender & Work Status (Bar)
          if (document.getElementById('dfrGenderChart')) {
            new Chart('dfrGenderChart', {
              type: 'bar',
              data: {
                labels: ['Male Farmers', 'Female Farmers', 'Able to Work', 'Unable to Work', 'Disability', 'With Income', 'No Income'],
                datasets: [{
                  backgroundColor: ['#3b82f6', '#f43f5e', '#10b981', '#ef4444', '#f59e0b', '#06b6d4', '#94a3b8'],
                  data: [<?= (int) $dfr_male ?>, <?= (int) $dfr_female ?>, <?= (int) $dfr_able ?>, <?= (int) $dfr_unable ?>, <?= (int) $dfr_disab ?>, <?= (int) $dfr_income_yes ?>, <?= (int) $dfr_income_no ?>]
                }]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                  yAxes: [{ ticks: { beginAtZero: true } }]
                }
              }
            });
          }

          // 2. DFR Family Breakdown (Doughnut)
          if (document.getElementById('dfrFamilyChart')) {
            new Chart('dfrFamilyChart', {
              type: 'doughnut',
              data: {
                labels: ['Male Family', 'Female Family', 'Able to Work', 'Unable to Work', 'Disability'],
                datasets: [{
                  backgroundColor: ['#3b82f6', '#f43f5e', '#10b981', '#ef4444', '#f59e0b'],
                  data: [<?= (int) $ff_male ?>, <?= (int) $ff_female ?>, <?= (int) $ff_able ?>, <?= (int) $ff_unable ?>, <?= (int) $ff_disab ?>]
                }]
              },
              options: pieDoughnutOpts
            });
          }

          // 3. DFR Education Level (Horizontal Bar)
          if (document.getElementById('dfrEduChart')) {
            new Chart('dfrEduChart', {
              type: 'horizontalBar',
              data: {
                labels: <?= !empty($edu_labels) ? $edu_labels_json : '["No Data"]' ?>,
                datasets: [{
                  backgroundColor: '#008785',
                  data: <?= !empty($edu_vals) ? $edu_vals_json : '[0]' ?>
                }]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                  xAxes: [{ ticks: { beginAtZero: true } }]
                }
              }
            });
          }

          // 4. DFR Work Type (Pie)
          if (document.getElementById('dfrWorkChart')) {
            new Chart('dfrWorkChart', {
              type: 'pie',
              data: {
                labels: <?= !empty($wtype_labels) ? $wtype_labels_json : '["No Data"]' ?>,
                datasets: [{
                  backgroundColor: ['#008785', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#10b981', '#f43f5e'],
                  data: <?= !empty($wtype_vals) ? $wtype_vals_json : '[0]' ?>
                }]
              },
              options: pieDoughnutOpts
            });
          }

          // 5. DFR Land Summary (Doughnut)
          if (document.getElementById('dfrLandChart')) {
            new Chart('dfrLandChart', {
              type: 'doughnut',
              data: {
                labels: ['Claimed Land (Sq.m)', 'Unclaimed Land (Sq.m)', 'Investment Land (Sq.m)'],
                datasets: [{
                  backgroundColor: ['#10b981', '#f43f5e', '#8b5cf6'],
                  data: [<?= (float) $claimed_land ?>, <?= (float) $unclaimed_land ?>, <?= (float) $investment_land ?>]
                }]
              },
              options: pieDoughnutOpts
            });
          }

          // 6. DFR Investment Sector (Bar)
          if (document.getElementById('dfrInvestChart')) {
            new Chart('dfrInvestChart', {
              type: 'bar',
              data: {
                labels: <?= !empty($isec_labels) ? $isec_labels_json : '["General"]' ?>,
                datasets: [{
                  backgroundColor: '#8b5cf6',
                  data: <?= !empty($isec_vals) ? $isec_vals_json : '[0]' ?>
                }]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                  yAxes: [{ ticks: { beginAtZero: true } }]
                }
              }
            });
          }

          // 7. DFR Support Budget (Doughnut)
          if (document.getElementById('dfrSupportChart')) {
            new Chart('dfrSupportChart', {
              type: 'doughnut',
              data: {
                labels: ['Basic Consumption (ETB)', 'Accommodation (ETB)'],
                datasets: [{
                  backgroundColor: ['#06b6d4', '#f59e0b'],
                  data: [<?= (float) $ds_basic ?>, <?= (float) $ds_accomm ?>]
                }]
              },
              options: pieDoughnutOpts
            });
          }

          // 8. DFR 6-Year Registration Trend (Line)
          if (document.getElementById('dfrTrendChart')) {
            new Chart('dfrTrendChart', {
              type: 'line',
              data: {
                labels: <?= $reg_years_json ?>,
                datasets: [
                  {
                    label: 'Farmers Registered',
                    borderColor: '#008785',
                    backgroundColor: 'rgba(0, 135, 133, 0.15)',
                    data: <?= $reg_fv_json ?>,
                    fill: true,
                    lineTension: 0.25,
                    pointRadius: 4,
                    pointBackgroundColor: '#008785'
                  },
                  {
                    label: 'Family Members Registered',
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    data: <?= $reg_ffv_json ?>,
                    fill: true,
                    lineTension: 0.25,
                    pointRadius: 4,
                    pointBackgroundColor: '#3b82f6'
                  }
                ]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { position: 'top', labels: { boxWidth: 12, fontSize: 12 } },
                scales: {
                  yAxes: [{ ticks: { beginAtZero: true } }]
                }
              }
            });
          }
        });
      </script>
    <?php endif; /* fdrModule */ ?>

    <?php if (!empty($hasLdModule)): ?>
      <script>
        $(function () {
          var pieDoughnutOpts = {
            responsive: true,
            maintainAspectRatio: false,
            legend: { position: 'bottom', labels: { boxWidth: 12, fontSize: 11, padding: 10 } }
          };

          // 9. LD Livestock Overview (Bar)
          if (document.getElementById('ldLivestockChart')) {
            new Chart('ldLivestockChart', {
              type: 'bar',
              data: {
                labels: ['ዶሮ (Poultry)', 'ከብት (Cattle)', 'በግ/ፍየል (Sheep/Goat)', 'አሳማ (Pig)', 'አሳ (Fish)', 'ንብ ቀፎ (Beehives)', 'መኖ ምርት (Feed)'],
                datasets: [{
                  backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#f43f5e', '#06b6d4', '#8b5cf6', '#f97316'],
                  data: [
                    <?= (int) ($totalhens + $totalhens1 + $totalhens2) ?>,
                    <?= (int) $totctd ?>,
                    <?= (int) $totalsheep ?>,
                    <?= (int) $totalpig ?>,
                    <?= (int) $totalfish ?>,
                    <?= (int) $totalbeen ?>,
                    <?= (int) $totalfa ?>
                  ]
                }]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                  yAxes: [{ ticks: { beginAtZero: true } }]
                }
              }
            });
          }

          // 10. LD Chicken Types (Doughnut)
          if (document.getElementById('ldChickenChart')) {
            new Chart('ldChickenChart', {
              type: 'doughnut',
              data: {
                labels: ['እንቁላል ጣይ ዶሮ (Layers)', 'ጫጩት የስጋ (Meat Chicks)', 'ጫጩት የእንቁላል (Egg Chicks)'],
                datasets: [{
                  backgroundColor: ['#10b981', '#f59e0b', '#3b82f6'],
                  data: [<?= (int) $totalhens ?>, <?= (int) $totalhens1 ?>, <?= (int) $totalhens2 ?>]
                }]
              },
              options: pieDoughnutOpts
            });
          }

          // 11. LD Vet Services (Bar)
          if (document.getElementById('ldVetChart')) {
            new Chart('ldVetChart', {
              type: 'bar',
              data: {
                labels: ['Vaccinated', 'Treated', 'Inseminated', 'Dog Registered', 'Dog Vaccinated', 'Dog Eliminated'],
                datasets: [{
                  backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#06b6d4', '#ef4444'],
                  data: [
                    <?= (int) $vacc_count ?>,
                    <?= (int) $treated_count ?>,
                    <?= (int) $insem_count ?>,
                    <?= (int) $dog_reg ?>,
                    <?= (int) $dog_vacc ?>,
                    <?= (int) $dog_elim ?>
                  ]
                }]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                  yAxes: [{ ticks: { beginAtZero: true } }]
                }
              }
            });
          }

          // 12. LD Beehives (Doughnut)
          if (document.getElementById('ldBeenChart')) {
            new Chart('ldBeenChart', {
              type: 'doughnut',
              data: {
                labels: ['ዘመናዊ (Modern)', 'ሽግግር (Transitional)', 'ባህላዊ (Traditional)'],
                datasets: [{
                  backgroundColor: ['#8b5cf6', '#f59e0b', '#64748b'],
                  data: [<?= (int) $sumh1 ?>, <?= (int) $sumh2 ?>, <?= (int) $sumh3 ?>]
                }]
              },
              options: pieDoughnutOpts
            });
          }

          // 13. LD Dog Management (Bar)
          if (document.getElementById('ldDogChart')) {
            new Chart('ldDogChart', {
              type: 'bar',
              data: {
                labels: ['Registered', 'Vaccinated', 'Eliminated'],
                datasets: [{
                  backgroundColor: ['#3b82f6', '#10b981', '#ef4444'],
                  data: [<?= (int) $dog_reg ?>, <?= (int) $dog_vacc ?>, <?= (int) $dog_elim ?>]
                }]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                  yAxes: [{ ticks: { beginAtZero: true } }]
                }
              }
            });
          }
        });
      </script>
    <?php endif; /* ldModule */ ?>

  </body>

  </html>

<?php } ?>