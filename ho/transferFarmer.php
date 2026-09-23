<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid    = $_SESSION['id'] ?? '';
$errors = '';
$success = '';

if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

$farmerID = (int)($_GET['cid'] ?? 0);

// Handle Transfer Form Submission
if (isset($_POST['do_transfer']) && $farmerID > 0) {
    $new_subcity  = (int)$_POST['new_subcity'];
    $new_woreda   = (int)$_POST['new_woreda'];
    $assigned_to  = (int)$_POST['assigned_to'];

    if ($new_woreda > 0) {
        $upd = mysqli_query($con,
            "UPDATE farmersdb SET subcity_id='$new_subcity', woreda_id='$new_woreda', users_id='$assigned_to' WHERE id='$farmerID'"
        );
        if ($upd) {
            $success = "Farmer has been successfully transferred.";
        } else {
            $errors = "Database error: " . mysqli_error($con);
        }
    } else {
        $errors = "Please select a valid Woreda before transferring.";
    }
}

// Fetch farmer details (refresh after possible update)
$farmer_res = mysqli_query($con, "
    SELECT f.*, s.subcityname, w.woredaname, u.firstname AS reg_firstname, u.lastname AS reg_lastname
    FROM farmersdb f
    LEFT JOIN subcity s ON f.subcity_id = s.id
    LEFT JOIN woreda w ON f.woreda_id = w.id
    LEFT JOIN users u ON f.users_id = u.id
    WHERE f.id = '$farmerID'
");
$farmer = mysqli_fetch_assoc($farmer_res);

// Fetch all subcities for the dropdown
$subcities_q = mysqli_query($con, "SELECT id, subcityname FROM subcity ORDER BY subcityname ASC");
$subcities = [];
while ($sc = mysqli_fetch_assoc($subcities_q)) $subcities[] = $sc;

// Fetch all woredas for the dropdown
$woredas_q = mysqli_query($con, "SELECT id, woredaname, sc_id FROM woreda ORDER BY woredaname ASC");
$woredas = [];
while ($wd = mysqli_fetch_assoc($woredas_q)) $woredas[] = $wd;

// Fetch all HO users for assignment
$users_q = mysqli_query($con, "
    SELECT u.id, u.firstname, u.lastname, w.woredaname
    FROM users u
    LEFT JOIN woreda w ON u.woreda_id = w.id
    ORDER BY u.firstname ASC
");
$users = [];
while ($usr = mysqli_fetch_assoc($users_q)) $users[] = $usr;

// Age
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
  <title>Transfer Farmer | <?php echo htmlspecialchars($farmer['fullname'] ?? 'Farmer'); ?></title>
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

    .page-grid {
      display: grid;
      grid-template-columns: 1fr 340px;
      gap: 1.5rem;
      margin-top: 1rem;
    }
    @media (max-width: 991px) { .page-grid { grid-template-columns: 1fr; } }

    /* ── Form Card ─────────────────────── */
    .form-card {
      background: white;
      border: 1px solid var(--border);
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 4px 20px rgba(0,0,0,.05);
    }
    .form-card-header {
      background: var(--gradient);
      color: white;
      padding: 1.25rem 1.5rem;
      display: flex;
      align-items: center;
      gap: .75rem;
    }
    .form-card-header h3 { margin: 0; font-size: 1.15rem; font-weight: 700; }
    .form-card-body { padding: 1.5rem; }

    /* ── Alert Messages ────────────────── */
    .alert-modern {
      border-radius: 10px;
      padding: .9rem 1.2rem;
      display: flex;
      align-items: center;
      gap: .65rem;
      font-weight: 600;
      font-size: .88rem;
      margin-bottom: 1.25rem;
    }
    .alert-success-mod { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    .alert-error-mod   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

    /* ── Form Controls ─────────────────── */
    .form-label-modern {
      font-weight: 600;
      font-size: .82rem;
      color: #475569;
      text-transform: uppercase;
      letter-spacing: .04em;
      margin-bottom: .4rem;
      display: block;
    }
    .form-control-modern {
      width: 100%;
      padding: .6rem .9rem;
      border: 1.5px solid #cbd5e1;
      border-radius: 8px;
      font-size: .88rem;
      font-family: 'Plus Jakarta Sans', sans-serif;
      color: var(--text-main);
      background: #f8fafc;
      transition: border-color .2s, box-shadow .2s;
      appearance: none;
      -webkit-appearance: none;
    }
    .form-control-modern:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(0,135,133,.12);
      background: white;
    }
    .form-group-modern { margin-bottom: 1.25rem; }

    .section-divider {
      font-size: .72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .06em;
      color: var(--text-muted);
      margin: 1.5rem 0 1rem;
      display: flex;
      align-items: center;
      gap: .5rem;
    }
    .section-divider::after {
      content: '';
      flex: 1;
      height: 1px;
      background: var(--border);
    }

    .btn-transfer {
      width: 100%;
      background: var(--gradient);
      color: white;
      border: none;
      border-radius: 10px;
      padding: .75rem 1.5rem;
      font-weight: 700;
      font-size: .95rem;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: .5rem;
      cursor: pointer;
      transition: opacity .2s, transform .1s;
      letter-spacing: .02em;
      margin-top: 1.5rem;
    }
    .btn-transfer:hover { opacity: .9; transform: translateY(-1px); }
    .btn-transfer:active { transform: translateY(0); }

    .btn-back-link {
      display: inline-flex;
      align-items: center;
      gap: .4rem;
      color: #475569;
      font-weight: 600;
      font-size: .85rem;
      text-decoration: none;
      padding: .45rem .9rem;
      border: 1px solid var(--border);
      border-radius: 8px;
      background: white;
      margin-bottom: 1rem;
      transition: all .2s;
    }
    .btn-back-link:hover { color: #1e293b; background: #f8fafc; text-decoration: none; }

    /* ── Farmer Profile Card ───────────── */
    .farmer-profile-card {
      background: white;
      border: 1px solid var(--border);
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 4px 20px rgba(0,0,0,.05);
    }
    .farmer-profile-top {
      background: var(--gradient);
      padding: 1.5rem;
      text-align: center;
      position: relative;
    }
    .farmer-profile-top::before {
      content: '';
      position: absolute;
      top: -20px; right: -30px;
      width: 120px; height: 120px;
      border-radius: 50%;
      background: rgba(255,255,255,.07);
    }
    .farmer-img {
      width: 100px; height: 100px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid rgba(255,255,255,.5);
      box-shadow: 0 4px 16px rgba(0,0,0,.2);
      position: relative; z-index: 1;
    }
    .farmer-img-placeholder {
      width: 100px; height: 100px;
      border-radius: 50%;
      background: rgba(255,255,255,.15);
      border: 3px solid rgba(255,255,255,.3);
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto;
      font-size: 2.5rem; color: white;
      position: relative; z-index: 1;
    }
    .farmer-profile-name {
      color: white;
      font-size: 1.1rem;
      font-weight: 700;
      margin: .75rem 0 .25rem;
      position: relative; z-index: 1;
    }
    .farmer-profile-code {
      background: rgba(255,255,255,.15);
      border-radius: 6px;
      padding: .2em .6em;
      color: white;
      font-size: .78rem;
      font-weight: 600;
      position: relative; z-index: 1;
    }
    .farmer-profile-details { padding: 1.25rem; }
    .profile-detail-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: .55rem 0;
      border-bottom: 1px solid #f1f5f9;
      font-size: .85rem;
    }
    .profile-detail-row:last-child { border-bottom: none; }
    .profile-detail-label { color: var(--text-muted); font-weight: 500; }
    .profile-detail-value { color: var(--text-main); font-weight: 600; text-align: right; }

    /* ── Current Location Badge ────────── */
    .location-badge {
      background: #f0fdf4;
      border: 1px solid #bbf7d0;
      border-radius: 8px;
      padding: .75rem 1rem;
      margin: 1rem;
      font-size: .82rem;
    }
    .location-badge-label { color: #065f46; font-weight: 700; margin-bottom: .25rem; }
    .location-badge-value { color: #047857; }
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
            <h1 class="m-0" style="font-weight:700;color:#1e293b;">Transfer Farmer</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="viewFarmer.php">Farmers</a></li>
              <li class="breadcrumb-item active">Transfer</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <a href="viewFarmer.php" class="btn-back-link"><i class="fas fa-arrow-left"></i> Back to Farmers List</a>

        <?php if (!$farmer): ?>
          <div class="alert alert-danger">Farmer not found. <a href="viewFarmer.php">Return to list</a></div>
        <?php else: ?>

        <div class="page-grid">

          <!-- ── LEFT: Transfer Form ────────────────── -->
          <div class="form-card">
            <div class="form-card-header">
              <i class="fas fa-exchange-alt" style="font-size:1.3rem;"></i>
              <div>
                <h3>Transfer Farmer Assignment</h3>
                <p style="margin:0;opacity:.8;font-size:.82rem;">Reassign <?php echo htmlspecialchars($farmer['fullname']); ?> to a new subcity, woreda, and officer</p>
              </div>
            </div>
            <div class="form-card-body">

              <?php if ($success): ?>
                <div class="alert-modern alert-success-mod">
                  <i class="fas fa-check-circle fa-lg"></i> <?php echo htmlspecialchars($success); ?>
                </div>
              <?php endif; ?>
              <?php if ($errors): ?>
                <div class="alert-modern alert-error-mod">
                  <i class="fas fa-exclamation-circle fa-lg"></i> <?php echo htmlspecialchars($errors); ?>
                </div>
              <?php endif; ?>

              <form method="POST" action="transferFarmer.php?cid=<?php echo $farmerID; ?>">

                <div class="section-divider"><i class="fas fa-map-marker-alt"></i> New Location</div>

                <div class="form-group-modern">
                  <label class="form-label-modern" for="new_subcity">New Subcity</label>
                  <select name="new_subcity" id="new_subcity" class="form-control-modern" onchange="filterWoredas(this.value)">
                    <option value="">— Select Subcity —</option>
                    <?php foreach ($subcities as $sc): ?>
                      <option value="<?php echo $sc['id']; ?>"
                        <?php if ($sc['id'] == $farmer['subcity_id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($sc['subcityname']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-group-modern">
                  <label class="form-label-modern" for="new_woreda">New Woreda</label>
                  <select name="new_woreda" id="new_woreda" class="form-control-modern">
                    <option value="">— Select Subcity First —</option>
                    <?php foreach ($woredas as $wd): ?>
                      <option value="<?php echo $wd['id']; ?>"
                              data-sc="<?php echo $wd['sc_id']; ?>"
                        <?php if ($wd['id'] == $farmer['woreda_id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($wd['woredaname']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="section-divider"><i class="fas fa-user-tie"></i> Assigned Officer</div>

                <div class="form-group-modern">
                  <label class="form-label-modern" for="assigned_to">Assign To (Officer)</label>
                  <select name="assigned_to" id="assigned_to" class="form-control-modern">
                    <option value="0">— Select Officer —</option>
                    <?php foreach ($users as $usr): ?>
                      <option value="<?php echo $usr['id']; ?>"
                        <?php if ($usr['id'] == ($farmer['users_id'] ?? 0)) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($usr['woredaname'] ? $usr['woredaname'] . ' → ' : ''); ?><?php echo htmlspecialchars($usr['firstname'] . ' ' . $usr['lastname']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <button type="submit" name="do_transfer" class="btn-transfer">
                  <i class="fas fa-exchange-alt"></i> Transfer Farmer Now
                </button>

              </form>
            </div>
          </div>

          <!-- ── RIGHT: Farmer Profile Card ─────────── -->
          <div>
            <div class="farmer-profile-card">
              <div class="farmer-profile-top">
                <?php if (!empty($farmer['images'])): ?>
                  <img src="includes/userimages/<?php echo htmlentities($farmer['images']); ?>" alt="Farmer" class="farmer-img">
                <?php else: ?>
                  <div class="farmer-img-placeholder"><i class="fas fa-user"></i></div>
                <?php endif; ?>
                <p class="farmer-profile-name"><?php echo htmlspecialchars($farmer['fullname']); ?></p>
                <span class="farmer-profile-code"><?php echo htmlspecialchars($farmer['reg_code_no'] ?? 'No Code'); ?></span>
              </div>

              <div class="location-badge">
                <div class="location-badge-label"><i class="fas fa-map-pin mr-1"></i> Current Assignment</div>
                <div class="location-badge-value">
                  <?php echo htmlspecialchars($farmer['subcityname'] ?? 'N/A'); ?> &rarr; 
                  <?php echo htmlspecialchars($farmer['woredaname'] ?? 'N/A'); ?>
                </div>
              </div>

              <div class="farmer-profile-details">
                <?php
                $profile_rows = [
                  'Gender'      => $farmer['gender'] ?? '-',
                  'Age'         => calcAge($farmer['birth_date'] ?? ''),
                  'Education'   => $farmer['education_level'] ?? '-',
                  'Have Work'   => $farmer['have_work'] ?? '-',
                  'Disability'  => $farmer['disability'] ?? '-',
                  'Registered By' => trim(($farmer['reg_firstname'] ?? '') . ' ' . ($farmer['reg_lastname'] ?? '')) ?: '-',
                ];
                foreach ($profile_rows as $lbl => $val):
                ?>
                <div class="profile-detail-row">
                  <span class="profile-detail-label"><?php echo $lbl; ?></span>
                  <span class="profile-detail-value"><?php echo htmlspecialchars($val ?: '-'); ?></span>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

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
<script>
function filterWoredas(subcityId) {
  const sel = document.getElementById('new_woreda');
  const opts = sel.querySelectorAll('option');
  let first = true;
  opts.forEach(opt => {
    if (!opt.value) { opt.style.display = ''; return; }
    const sc = opt.dataset.sc;
    const show = !subcityId || sc == subcityId;
    opt.style.display = show ? '' : 'none';
    if (show && first) { sel.value = opt.value; first = false; }
  });
  if (!subcityId) sel.value = '';
}

// Run on page load to filter to current subcity
document.addEventListener('DOMContentLoaded', function() {
  const subcitySel = document.getElementById('new_subcity');
  if (subcitySel && subcitySel.value) filterWoredas(subcitySel.value);
});
</script>
</body>
</html>
