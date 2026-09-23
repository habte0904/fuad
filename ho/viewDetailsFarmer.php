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

// Fetch farmer with joins
$farmer_res = mysqli_query($con, "
    SELECT f.*,
           s.subcityname, w.woredaname,
           sc2.subcityname AS c_subcityname, w2.woredaname AS c_woredaname
    FROM farmersdb f
    LEFT JOIN subcity s ON f.subcity_id = s.id
    LEFT JOIN woreda w ON f.woreda_id = w.id
    LEFT JOIN subcity sc2 ON f.c_subcity = sc2.id
    LEFT JOIN woreda w2 ON f.c_woreda = w2.id
    WHERE f.id = '$farmerID'
");
$farmer = mysqli_fetch_assoc($farmer_res);

// Fetch registered-by user
$reg_user = null;
if (!empty($farmer['users_id'])) {
    $u_id  = (int)$farmer['users_id'];
    $u_res = mysqli_query($con, "SELECT firstname, lastname, phone FROM users WHERE id = '$u_id'");
    $reg_user = mysqli_fetch_assoc($u_res);
}

// Fetch system logo/name
$setting   = mysqli_query($con, "SELECT * FROM settings LIMIT 1");
$st_num    = mysqli_fetch_assoc($setting);

// Fetch land possession records
$land_res   = mysqli_query($con, "SELECT * FROM farmerlandpossessiondb WHERE farmer_id = '$farmerID' ORDER BY id DESC");
$land_count = mysqli_num_rows($land_res);

// Fetch family members
$family_res   = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE farmers_id = '$farmerID' ORDER BY id ASC");
$family_count = mysqli_num_rows($family_res);

// Age helper
function calcAge($birth_date) {
    if (empty($birth_date) || $birth_date === '0000-00-00') return '-';
    return (int)date('Y') - (int)date('Y', strtotime($birth_date));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Farmer Details | <?php echo htmlspecialchars($farmer['fullname'] ?? 'Farmer'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root {
      --primary: #008785;
      --primary-dark: #005a58;
      --gradient: linear-gradient(135deg, #008785 0%, #005a58 100%);
      --border: #e2e8f0;
      --text-main: #1e293b;
      --text-muted: #64748b;
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background: #f1f5f9; color: var(--text-main); }

    /* ── Profile Hero ─────────────────────────── */
    .profile-hero {
      background: var(--gradient);
      border-radius: 16px;
      margin-top: 1rem;
      padding: 2rem 1.75rem 1.25rem;
      color: white;
      position: relative;
      overflow: hidden;
      box-shadow: 0 8px 30px rgba(0,135,133,.25);
    }
    .profile-hero::before {
      content: '';
      position: absolute;
      top: -40px; right: -60px;
      width: 220px; height: 220px;
      border-radius: 50%;
      background: rgba(255,255,255,.07);
      pointer-events: none;
    }
    .profile-hero::after {
      content: '';
      position: absolute;
      bottom: -60px; left: -40px;
      width: 180px; height: 180px;
      border-radius: 50%;
      background: rgba(255,255,255,.05);
      pointer-events: none;
    }
    .profile-avatar {
      width: 80px; height: 80px;
      border-radius: 20px;
      object-fit: cover;
      border: 3px solid rgba(255,255,255,.4);
      box-shadow: 0 4px 16px rgba(0,0,0,.2);
    }
    .profile-avatar-placeholder {
      width: 80px; height: 80px;
      border-radius: 20px;
      background: rgba(255,255,255,.15);
      display: flex; align-items: center; justify-content: center;
      font-size: 2rem; color: white;
      border: 3px solid rgba(255,255,255,.3);
    }
    .profile-hero-name { font-size: 1.75rem; font-weight: 800; margin: 0; letter-spacing: -.4px; }
    .profile-hero-sub  { opacity: .85; font-size: .9rem; margin-top: .3rem; }
    .hero-stat-chip {
      background: rgba(255,255,255,.15);
      border: 1px solid rgba(255,255,255,.25);
      border-radius: 8px;
      padding: .4rem .85rem;
      font-size: .78rem;
      font-weight: 600;
      color: white;
      display: inline-flex;
      align-items: center;
      gap: .4rem;
    }

    /* ── Action Tabs ─────────────────────────── */
    .action-tabs {
      display: flex;
      gap: .75rem;
      margin: 1.25rem 0;
      flex-wrap: wrap;
    }
    .btn-print {
      background: var(--primary);
      color: white;
      border: none;
      border-radius: 8px;
      padding: .5rem 1.1rem;
      font-weight: 600;
      font-size: .85rem;
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      text-decoration: none;
      transition: background .2s;
    }
    .btn-print:hover { background: var(--primary-dark); color: white; text-decoration: none; }
    .btn-back {
      background: white;
      color: #475569;
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: .5rem 1.1rem;
      font-weight: 600;
      font-size: .85rem;
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      text-decoration: none;
      transition: all .2s;
    }
    .btn-back:hover { background: #f8fafc; color: #1e293b; text-decoration: none; }

    /* ── Info Cards ──────────────────────────── */
    .info-card {
      background: white;
      border: 1px solid var(--border);
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,.03);
      margin-bottom: 1.5rem;
    }
    .info-card-header {
      background: #f8fafc;
      border-bottom: 1px solid var(--border);
      padding: .85rem 1.25rem;
      display: flex;
      align-items: center;
      gap: .6rem;
      font-weight: 700;
      font-size: .9rem;
      color: var(--text-main);
    }
    .info-card-header i { color: var(--primary); }
    .info-card-body { padding: 1.25rem; }

    /* ── Details Grid ────────────────────────── */
    .detail-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
      gap: .85rem;
    }
    .detail-item {
      background: #f8fafc;
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: .75rem 1rem;
    }
    .detail-label {
      font-size: .72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .05em;
      color: var(--text-muted);
      margin-bottom: .25rem;
    }
    .detail-value {
      font-size: .9rem;
      font-weight: 600;
      color: var(--text-main);
      word-break: break-word;
    }
    .detail-value.empty { color: #94a3b8; font-weight: 400; font-style: italic; }

    /* ── Address Columns ─────────────────────── */
    .address-cols {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1rem;
    }
    @media (max-width: 768px) { .address-cols { grid-template-columns: 1fr; } }

    /* ── Sub-tables ──────────────────────────── */
    .sub-table { width: 100%; margin: 0; border-collapse: collapse; }
    .sub-table thead th {
      background: #f8fafc;
      color: #475569;
      font-size: .72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .05em;
      padding: .65rem .75rem;
      border-bottom: 1px solid var(--border);
      white-space: nowrap;
    }
    .sub-table tbody td {
      padding: .65rem .75rem;
      font-size: .84rem;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
    }
    .sub-table tbody tr:hover { background: #f8fafc; }
    .sub-table tbody tr:last-child td { border-bottom: none; }

    .badge-pill { font-size: .72rem; padding: .3em .7em; border-radius: 50rem; font-weight: 600; }
    .badge-cyan { background: #e0f2fe; color: #0369a1; }
    .badge-emerald { background: #d1fae5; color: #065f46; }
    .badge-amber { background: #fef3c7; color: #92400e; }
    .badge-violet { background: #ede9fe; color: #5b21b6; }

    /* ── Printed By ──────────────────────────── */
    .printed-by-card {
      background: white;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 1.25rem;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: .75rem;
    }
    .printed-info span { font-size: .8rem; color: var(--text-muted); display: block; }
    .printed-info strong { font-size: .95rem; color: var(--text-main); }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
      <li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a></li>
      <li class="nav-item d-none d-sm-inline-block"><a href="index.php" class="nav-link">Mega Menu</a></li>
    </ul>
    <ul class="navbar-nav ml-auto">
      <li class="nav-item"><a class="nav-link" data-widget="fullscreen" href="#" role="button"><i class="fas fa-expand-arrows-alt"></i></a></li>
      <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i></a></li>
    </ul>
  </nav>

  <?php include("includes/sidebar.php")?>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0" style="font-weight:700;color:#1e293b;">Farmer Details</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="viewFarmer.php">Farmers</a></li>
              <li class="breadcrumb-item active">Details</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <?php if ($farmer): ?>

        <!-- ── Profile Hero ──────────────────────────────────── -->
        <div class="profile-hero">
          <div class="d-flex align-items-start gap-3 flex-wrap" style="gap:1.25rem;">
            <div>
              <?php if (!empty($farmer['images'])): ?>
                <img src="includes/userimages/<?php echo htmlentities($farmer['images']); ?>" alt="Farmer" class="profile-avatar">
              <?php else: ?>
                <div class="profile-avatar-placeholder"><i class="fas fa-user"></i></div>
              <?php endif; ?>
            </div>
            <div style="flex:1; min-width:200px;">
              <p class="profile-hero-name"><?php echo htmlspecialchars($farmer['fullname']); ?></p>
              <p class="profile-hero-sub mb-2">
                <code style="background:rgba(255,255,255,.15);border-radius:4px;padding:.2em .5em;font-size:.8rem;color:white;">
                  <?php echo htmlspecialchars($farmer['reg_code_no'] ?? 'N/A'); ?>
                </code>
              </p>
              <div class="d-flex flex-wrap" style="gap:.5rem; margin-top:.5rem;">
                <span class="hero-stat-chip"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($farmer['subcityname'] ?? 'N/A'); ?> · <?php echo htmlspecialchars($farmer['woredaname'] ?? 'N/A'); ?></span>
                <span class="hero-stat-chip"><i class="fas fa-venus-mars"></i> <?php echo htmlspecialchars($farmer['gender'] ?? '-'); ?></span>
                <span class="hero-stat-chip"><i class="fas fa-birthday-cake"></i> Age <?php echo calcAge($farmer['birth_date'] ?? ''); ?></span>
                <span class="hero-stat-chip"><i class="fas fa-users"></i> <?php echo $family_count; ?> Family Members</span>
                <span class="hero-stat-chip"><i class="fas fa-landmark"></i> <?php echo $land_count; ?> Land Records</span>
              </div>
            </div>
          </div>
        </div>

        <!-- ── Action Tabs ──────────────────────────────────── -->
        <div class="action-tabs">
          <a href="viewFarmer.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Farmers</a>
          <a href="print-FarmerData.php?cid=<?php echo $farmerID; ?>" target="_blank" rel="noopener" class="btn-print">
            <i class="fas fa-print"></i> Print Profile
          </a>
          <a href="viewFarmerFamily.php?cid=<?php echo $farmerID; ?>" class="btn-print" style="background:#7c3aed;">
            <i class="fas fa-people-roof"></i> Family Members (<?php echo $family_count; ?>)
          </a>
          <a href="viewFarmerPossession.php?cid=<?php echo $farmerID; ?>" class="btn-print" style="background:#0284c7;">
            <i class="fas fa-landmark"></i> Land Records (<?php echo $land_count; ?>)
          </a>
        </div>

        <!-- ── Printed By Banner ─────────────────────────────── -->
        <div class="printed-by-card">
          <div class="printed-info">
            <span>Viewed / Printed By</span>
            <?php
            $viewer_q = mysqli_query($con, "SELECT firstname, lastname, phone FROM users WHERE id = '$uid'");
            $viewer   = mysqli_fetch_assoc($viewer_q);
            ?>
            <strong><?php echo htmlspecialchars(($viewer['firstname'] ?? '') . ' ' . ($viewer['lastname'] ?? '')); ?></strong>
            <span><?php echo htmlspecialchars($viewer['phone'] ?? ''); ?></span>
          </div>
          <div class="printed-info text-right">
            <span>Date</span>
            <strong><?php echo date('l, F j, Y'); ?></strong>
          </div>
          <?php if (!empty($st_num['logo'])): ?>
          <div>
            <img src="<?php echo htmlspecialchars($st_num['logo']); ?>" alt="Logo" style="max-height:52px;">
          </div>
          <?php endif; ?>
        </div>

        <!-- ── Personal Information ─────────────────────────── -->
        <div class="info-card">
          <div class="info-card-header">
            <i class="fas fa-id-card"></i> Personal Information
          </div>
          <div class="info-card-body">
            <div class="detail-grid">
              <?php
              $details = [
                'Full Name'           => $farmer['fullname'],
                'Gender'              => $farmer['gender'],
                'Age'                 => calcAge($farmer['birth_date'] ?? ''),
                'Nation / Ethnicity'  => $farmer['nation'],
                'Education Level'     => $farmer['education_level'],
                'Registration Code'   => $farmer['reg_code_no'],
                'Subcity'             => $farmer['subcityname'],
                'Woreda'              => $farmer['woredaname'],
              ];
              foreach ($details as $label => $value):
                $empty = empty($value) || $value === '-';
              ?>
              <div class="detail-item">
                <div class="detail-label"><?php echo $label; ?></div>
                <div class="detail-value <?php echo $empty ? 'empty' : ''; ?>">
                  <?php echo $empty ? 'Not Provided' : htmlspecialchars($value); ?>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- ── Address Information ───────────────────────────── -->
        <div class="info-card">
          <div class="info-card-header">
            <i class="fas fa-map-marked-alt"></i> Address Information
          </div>
          <div class="info-card-body">
            <div class="address-cols">
              <!-- Previous Address -->
              <div>
                <p style="font-weight:700;font-size:.8rem;text-transform:uppercase;color:var(--text-muted);letter-spacing:.05em;margin-bottom:.75rem;">Previous Address</p>
                <div class="detail-grid" style="grid-template-columns:1fr;">
                  <?php
                  $prev = [
                    'Previous Subcity'       => $farmer['p_subcity'],
                    'Previous Woreda'        => $farmer['p_woreda'],
                    'Previous Seferi'        => $farmer['p_seferi'],
                    'Previous Special Place' => $farmer['p_special_place'],
                    'Previous Phone'         => $farmer['p_phone_no'],
                  ];
                  foreach ($prev as $l => $v):
                    $empty = empty($v);
                  ?>
                  <div class="detail-item">
                    <div class="detail-label"><?php echo $l; ?></div>
                    <div class="detail-value <?php echo $empty ? 'empty' : ''; ?>"><?php echo $empty ? 'Not Provided' : htmlspecialchars($v); ?></div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <!-- Current Address -->
              <div>
                <p style="font-weight:700;font-size:.8rem;text-transform:uppercase;color:var(--text-muted);letter-spacing:.05em;margin-bottom:.75rem;">Current Address</p>
                <div class="detail-grid" style="grid-template-columns:1fr;">
                  <?php
                  $curr = [
                    'Current Subcity'       => $farmer['c_subcityname'],
                    'Current Woreda'        => $farmer['c_woredaname'],
                    'Current Seferi'        => $farmer['c_seferi'],
                    'Current Special Place' => $farmer['c_special_place'],
                    'Current Phone'         => $farmer['c_phone_no'],
                  ];
                  foreach ($curr as $l => $v):
                    $empty = empty($v);
                  ?>
                  <div class="detail-item">
                    <div class="detail-label"><?php echo $l; ?></div>
                    <div class="detail-value <?php echo $empty ? 'empty' : ''; ?>"><?php echo $empty ? 'Not Provided' : htmlspecialchars($v); ?></div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ── Work & Disability ─────────────────────────────── -->
        <div class="info-card">
          <div class="info-card-header">
            <i class="fas fa-briefcase"></i> Work & Disability Status
          </div>
          <div class="info-card-body">
            <div class="detail-grid">
              <?php
              $work_data = [
                'Able To Work'          => $farmer['able_to_work'],
                'Unable Reason'         => $farmer['unable_reason'],
                'Disability'            => $farmer['disability'],
                'Type & Amount of Damage' => $farmer['type_of_damage'],
                'Have Work'             => $farmer['have_work'],
                'Work Type'             => $farmer['work_type'],
                'Work Field Desired'    => $farmer['work_field_wants_engage'],
                'Current Job Status'    => $farmer['job_current_status'],
              ];
              foreach ($work_data as $l => $v):
                $empty = empty($v);
              ?>
              <div class="detail-item">
                <div class="detail-label"><?php echo $l; ?></div>
                <div class="detail-value <?php echo $empty ? 'empty' : ''; ?>"><?php echo $empty ? 'Not Provided' : htmlspecialchars($v); ?></div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- ── Land Possession Records ──────────────────────── -->
        <div class="info-card">
          <div class="info-card-header">
            <i class="fas fa-landmark"></i>
            Taken Land Possession Records
            <span class="badge badge-cyan ml-2"><?php echo $land_count; ?></span>
          </div>
          <?php if ($land_count > 0): ?>
          <div class="table-responsive">
            <table class="sub-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Year & Date</th>
                  <th>Project Name</th>
                  <th>Land Area</th>
                  <th>Land Type</th>
                  <th>Compensation</th>
                  <th>Substitute</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $n = 0;
                mysqli_data_seek($land_res, 0);
                while ($row = mysqli_fetch_assoc($land_res)):
                  $n++;
                ?>
                <tr>
                  <td><?php echo $n; ?></td>
                  <td><?php echo htmlentities($row['year_date'] ?? '-'); ?></td>
                  <td><span class="badge badge-cyan"><?php echo htmlentities($row['project_name_launched'] ?? '-'); ?></span></td>
                  <td><strong><?php echo htmlentities($row['land_area'] ?? '-'); ?></strong> m²</td>
                  <td><?php echo htmlentities($row['taken_land_type'] ?? '-'); ?></td>
                  <td><span class="badge badge-emerald"><?php echo htmlentities($row['compensation_status'] ?? '-'); ?></span></td>
                  <td><span class="badge badge-amber"><?php echo htmlentities($row['substitute_status'] ?? '-'); ?></span></td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
          <div class="info-card-body text-muted text-center py-3">
            <i class="fas fa-mountain mr-2"></i> No land possession records registered.
          </div>
          <?php endif; ?>
        </div>

        <!-- ── Family Members ───────────────────────────────── -->
        <div class="info-card">
          <div class="info-card-header">
            <i class="fas fa-people-roof"></i>
            Household Family Members
            <span class="badge badge-violet ml-2"><?php echo $family_count; ?></span>
          </div>
          <?php if ($family_count > 0): ?>
          <div class="table-responsive">
            <table class="sub-table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Full Name</th>
                  <th>Relationship</th>
                  <th>Gender</th>
                  <th>Age</th>
                  <th>Education Level</th>
                  <th>Residential Address</th>
                  <th>Disability</th>
                  <th>Have Work</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $n = 0;
                mysqli_data_seek($family_res, 0);
                while ($row = mysqli_fetch_assoc($family_res)):
                  $n++;
                  $age = calcAge($row['birth_date'] ?? '');
                ?>
                <tr>
                  <td><?php echo $n; ?></td>
                  <td><strong><?php echo htmlentities($row['fullname']); ?></strong></td>
                  <td><span class="badge badge-cyan"><?php echo htmlentities($row['relationship'] ?? '-'); ?></span></td>
                  <td><?php echo htmlentities($row['gender'] ?? '-'); ?></td>
                  <td><?php echo htmlentities($age); ?></td>
                  <td><?php echo htmlentities($row['education_level'] ?? '-'); ?></td>
                  <td><?php echo htmlentities($row['residential_address'] ?? '-'); ?></td>
                  <td><?php echo htmlentities($row['disabilities'] ?? '-'); ?></td>
                  <td>
                    <span class="badge <?php echo ($row['have_work']==='Yes'||$row['have_work']==='አዎ') ? 'badge-emerald' : 'badge-amber'; ?>">
                      <?php echo htmlentities($row['have_work'] ?? '-'); ?>
                    </span>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
          <div class="info-card-body text-muted text-center py-3">
            <i class="fas fa-users-slash mr-2"></i> No family members registered.
          </div>
          <?php endif; ?>
        </div>

        <?php else: ?>
        <div class="alert alert-warning mt-3">
          <i class="fas fa-exclamation-triangle mr-2"></i>
          Farmer record not found. <a href="viewFarmer.php">Return to Farmers List</a>
        </div>
        <?php endif; ?>

      </div>
    </section>
  </div>

  <?php include("includes/footer.php");?>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
</body>
</html>
