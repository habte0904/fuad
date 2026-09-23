<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

// Optionally include the file upload processor if it handles POSTs on this page
// include('../database/wd/fileUpload.php');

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

// Fetch files
$files_q = mysqli_query($con, "SELECT * FROM files WHERE farmer_id='$farmerID' ORDER BY id DESC");
$file_count = mysqli_num_rows($files_q);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Farmer Files | <?php echo htmlspecialchars($farmer['fullname'] ?? 'Farmer'); ?></title>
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
    
    .btn-action-back { background:white; color:#475569; border:1px solid #cbd5e1; border-radius:8px; padding:.5rem 1rem; font-weight:600; font-size:.85rem; display:inline-flex; align-items:center; gap:.4rem; text-decoration:none; transition:all .2s ease; }
    .btn-action-back:hover { background:#f8fafc; color:#1e293b; text-decoration:none; }
    
    .main-card { border:1px solid var(--card-border); border-radius:12px; box-shadow:0 4px 20px -2px rgba(0,0,0,.05); overflow:hidden; background:#fff; margin-top:1.25rem; }
    .card-header-custom { background:var(--primary-gradient); color:white; padding:1.15rem 1.5rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; }
    .card-header-custom h3 { margin:0; font-size:1.15rem; font-weight:600; display:flex; align-items:center; gap:.5rem; }
    
    .file-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 1.25rem;
      padding: 1.5rem;
    }
    
    .file-card {
      border: 1px solid var(--card-border);
      border-radius: 10px;
      overflow: hidden;
      background: #f8fafc;
      transition: transform 0.2s, box-shadow 0.2s;
    }
    .file-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 24px rgba(0,0,0,0.08);
      border-color: #cbd5e1;
    }
    
    .file-preview {
      height: 200px;
      width: 100%;
      border-bottom: 1px solid var(--card-border);
      background: #e2e8f0;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
    }
    .file-preview iframe {
      width: 100%;
      height: 100%;
      border: none;
    }
    .file-overlay {
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: rgba(0,0,0,0.4);
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      transition: opacity 0.2s;
    }
    .file-card:hover .file-overlay { opacity: 1; }
    
    .btn-view-file {
      background: white;
      color: var(--text-main);
      padding: 0.5rem 1rem;
      border-radius: 8px;
      font-weight: 700;
      text-decoration: none;
      font-size: 0.85rem;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
    }
    .btn-view-file:hover { color: var(--primary-color); text-decoration: none; }
    
    .file-footer {
      padding: 1rem;
      background: white;
    }
    .file-name {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--text-main);
      margin: 0;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .file-meta {
      font-size: 0.75rem;
      color: var(--text-muted);
      margin-top: 0.25rem;
    }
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
            <h1 class="m-0" style="font-weight:700;color:#1e293b;">Farmer Files</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="viewFarmer.php">Farmers</a></li>
              <li class="breadcrumb-item active">Files</li>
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
            <div class="farmer-avatar-badge"><i class="fas fa-folder-open"></i></div>
            <div>
              <h2 class="farmer-info-title">Documents for <?php echo htmlspecialchars($farmer['fullname'] ?? 'Farmer #' . $farmerID); ?></h2>
              <div class="farmer-sub-chips">
                <span class="chip-badge"><code><?php echo htmlspecialchars($farmer['reg_code_no'] ?? 'N/A'); ?></code></span>
                <span class="chip-badge"><i class="fas fa-map-marker-alt text-danger mr-1"></i> <?php echo htmlspecialchars($farmer['subcityname'] ?? 'N/A'); ?></span>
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
              <i class="fas fa-file-alt"></i>
              Uploaded Digital Documents
              <span class="badge badge-light ml-2 text-dark font-weight-bold"><?php echo $file_count; ?> Files</span>
            </h3>
          </div>

          <?php if ($file_count > 0): ?>
          <div class="file-grid">
            <?php while ($row = mysqli_fetch_assoc($files_q)): 
                $fileUrl = "../wd/FramerFiles/" . rawurlencode($row['file_name']);
            ?>
            <div class="file-card">
              <div class="file-preview">
                <!-- Using iframe to preview PDF/images. For purely images, an <img> tag would be better, but iframe works for both PDFs and images in modern browsers -->
                <iframe src="<?php echo $fileUrl; ?>#toolbar=0&navpanes=0&scrollbar=0"></iframe>
                <div class="file-overlay">
                  <a href="<?php echo $fileUrl; ?>" target="_blank" class="btn-view-file">
                    <i class="fas fa-external-link-alt"></i> Open Full
                  </a>
                </div>
              </div>
              <div class="file-footer">
                <p class="file-name" title="<?php echo htmlspecialchars($row['file_name']); ?>">
                  <i class="fas fa-file text-info mr-1"></i> <?php echo htmlspecialchars($row['file_name']); ?>
                </p>
                <div class="file-meta">
                  Uploaded Document
                </div>
              </div>
            </div>
            <?php endwhile; ?>
          </div>
          <?php else: ?>
          <div class="text-center py-5">
            <i class="fas fa-folder-open fa-4x mb-3 text-muted" style="opacity:0.3;"></i>
            <h5 class="text-muted font-weight-bold">No Files Found</h5>
            <p class="text-muted">There are no digital documents uploaded for this farmer.</p>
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
<script src="../dist/js/adminlte.min.js"></script>
</body>
</html>