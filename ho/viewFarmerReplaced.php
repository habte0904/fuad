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

// Fetch Farmer Details for Context Banner
$farmer_res = mysqli_query($con, "
    SELECT f.*, s.subcityname, w.woredaname 
    FROM farmersdb f
    LEFT JOIN subcity s ON f.subcity_id = s.id
    LEFT JOIN woreda w ON f.woreda_id = w.id
    WHERE f.id = '$farmerID'
");
$farmer = mysqli_fetch_assoc($farmer_res);
$replace_id = (int)($farmer['replace_id'] ?? 0);

// Fetch Replaced Family Member
$family_q = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE id='$replace_id'");
$family = mysqli_fetch_assoc($family_q);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Replacement Person | <?php echo htmlspecialchars($farmer['fullname'] ?? 'Farmer'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root {
      --primary-color: #008785;
      --primary-dark: #005a58;
      --primary-gradient: linear-gradient(135deg, #008785 0%, #005a58 100%);
      --card-border: #e2e8f0;
      --text-main: #1e293b;
      --text-muted: #64748b;
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background-color: #f1f5f9; color: var(--text-main); }
    
    .farmer-hero-card { background:#fff; border:1px solid var(--card-border); border-radius:12px; padding:1.25rem 1.5rem; margin-top:1rem; box-shadow:0 2px 10px rgba(0,0,0,.03); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; }
    .farmer-profile-meta { display:flex; align-items:center; gap:1rem; }
    .farmer-avatar-badge { width:54px; height:54px; border-radius:12px; background:var(--primary-gradient); display:flex; align-items:center; justify-content:center; color:white; font-size:1.5rem; font-weight:700; box-shadow:0 4px 12px rgba(0,135,133,.25); }
    .farmer-info-title { font-size:1.25rem; font-weight:700; color:var(--text-main); margin:0; }
    .farmer-sub-chips { display:flex; gap:.5rem; margin-top:.35rem; flex-wrap:wrap; }
    .chip-badge { font-size:.75rem; font-weight:600; padding:.25rem .65rem; border-radius:6px; background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; }
    
    .main-card { border:1px solid var(--card-border); border-radius:12px; box-shadow:0 4px 20px -2px rgba(0,0,0,.05); overflow:hidden; background:#fff; margin-top:1.25rem; }
    .card-header-custom { background:var(--primary-gradient); color:white; padding:1.15rem 1.5rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; }
    .card-header-custom h3 { margin:0; font-size:1.15rem; font-weight:600; display:flex; align-items:center; gap:.5rem; }
    
    .btn-action-back { background:white; color:#475569; border:1px solid #cbd5e1; border-radius:8px; padding:.5rem 1rem; font-weight:600; font-size:.85rem; display:inline-flex; align-items:center; gap:.4rem; text-decoration:none; transition:all .2s ease; }
    .btn-action-back:hover { background:#f8fafc; color:#1e293b; text-decoration:none; }
    
    .btn-action-edit { background: rgba(255,255,255,0.2); color:white; border:1px solid rgba(255,255,255,0.4); border-radius:8px; padding:.5rem 1rem; font-weight:600; font-size:.85rem; display:inline-flex; align-items:center; gap:.4rem; text-decoration:none; transition:all .2s ease; }
    .btn-action-edit:hover { background:white; color:var(--primary-dark); text-decoration:none; }

    .table-modern { margin-bottom:0; width:100%; }
    .table-modern thead th { background:#f8fafc; color:#475569; font-size:.75rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; border-bottom:1px solid var(--card-border); padding:.75rem .65rem; vertical-align:middle; white-space:nowrap; }
    .table-modern tbody td { padding:.75rem .65rem; vertical-align:middle; font-size:.84rem; border-bottom:1px solid #f1f5f9; white-space:nowrap; }
    .table-modern tbody tr:hover { background-color:#f8fafc; }
    
    .badge-pill-cyan { background-color:#e0f2fe; color:#0369a1; font-size:.75rem; padding:.35em .75em; border-radius:50rem; font-weight:500; }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  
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
            <h1 class="m-0" style="font-weight:700;color:#1e293b;">Replacement Person</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="viewFarmer.php">Farmers</a></li>
              <li class="breadcrumb-item active">Replacement</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <!-- Farmer Context Banner -->
        <div class="farmer-hero-card">
          <div class="farmer-profile-meta">
            <div class="farmer-avatar-badge"><i class="fas fa-user-friends"></i></div>
            <div>
              <h2 class="farmer-info-title">Original Farmer: <?php echo htmlspecialchars($farmer['fullname'] ?? 'Farmer #' . $farmerID); ?></h2>
              <div class="farmer-sub-chips">
                <span class="chip-badge"><code><?php echo htmlspecialchars($farmer['reg_code_no'] ?? 'N/A'); ?></code></span>
                <span class="chip-badge"><i class="fas fa-map-marker-alt text-danger mr-1"></i> <?php echo htmlspecialchars($farmer['subcityname'] ?? 'N/A'); ?> - <?php echo htmlspecialchars($farmer['woredaname'] ?? 'N/A'); ?></span>
              </div>
            </div>
          </div>
          <a href="viewFarmer.php" class="btn-action-back">
            <i class="fas fa-arrow-left"></i> Back to Farmers
          </a>
        </div>

        <div class="main-card">
          <div class="card-header-custom">
            <h3>
              <i class="fas fa-user-check"></i>
              Registered Replacement Person
            </h3>
            <a href="regFarmerReplaced.php?cid=<?php echo $farmerID; ?>" class="btn-action-edit">
              <i class="fas fa-exchange-alt"></i> Change Replacement
            </a>
          </div>

          <div class="table-responsive">
            <table class="table table-modern">
              <thead>
                <tr>
                  <th>Code</th>
                  <th>FullName</th>
                  <th>Gender</th>
                  <th>Age</th>
                  <th>Relationship</th>
                  <th>Education Level</th>
                  <th>Residential Address</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($family): ?>
                <tr>
                  <td><code><?php echo htmlentities($family['reg_code_no'] ?? '-'); ?></code></td>
                  <td><strong><?php echo htmlentities($family['fullname'] ?? '-'); ?></strong></td>
                  <td><?php echo htmlentities($family['gender'] ?? '-'); ?></td>
                  <td>
                    <?php
                      $birthDate = $family['birth_date'] ?? '';
                      $years = (!empty($birthDate) && $birthDate != '0000-00-00') ? (date('Y') - date('Y', strtotime($birthDate))) : '-';
                      echo htmlentities($years);
                    ?>
                  </td>
                  <td><span class="badge badge-pill-cyan"><?php echo htmlentities($family['relationship'] ?? '-'); ?></span></td>
                  <td><?php echo htmlentities($family['education_level'] ?? '-'); ?></td>
                  <td><?php echo htmlentities($family['residential_address'] ?? '-'); ?></td>
                </tr>
                <?php else: ?>
                <tr>
                  <td colspan="7" class="text-center py-5 text-muted">
                    <i class="fas fa-user-slash fa-3x mb-3 d-block text-warning" style="opacity:0.5;"></i>
                    No replacement person registered for this farmer yet.<br><br>
                    <a href="regFarmerReplaced.php?cid=<?php echo $farmerID; ?>" class="btn-action-back" style="background:#f1f5f9;">
                      <i class="fas fa-plus"></i> Set Replacement
                    </a>
                  </td>
                </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          
        </div>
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