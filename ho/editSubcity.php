<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
$eds = (int)($_GET['cid'] ?? 0);

if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

$successmsg = '';
$errormsg   = '';

if (isset($_POST['submit'])) {
    $subcityname = mysqli_real_escape_string($con, trim($_POST['subcityname'] ?? ''));
    $phone       = mysqli_real_escape_string($con, trim($_POST['phone']       ?? ''));

    if (!empty($subcityname)) {
        $sql = "UPDATE subcity SET subcityname='$subcityname', phone='$phone' WHERE id='$eds'";
        if ($con->query($sql) === TRUE) {
            $successmsg = "Sub-city record updated successfully!";
            $eds_redirect = $eds; // keep editing same record
        } else {
            $errormsg = "Error updating record: " . $con->error;
        }
    } else {
        $errormsg = "Sub-city name cannot be empty.";
    }
}

// Fetch current subcity
$eq  = mysqli_query($con, "SELECT * FROM subcity WHERE id='$eds' LIMIT 1");
$row = mysqli_fetch_assoc($eq);
if (!$row) {
    // Default to first subcity if ID not found
    $eq  = mysqli_query($con, "SELECT * FROM subcity LIMIT 1");
    $row = mysqli_fetch_assoc($eq);
    $eds = $row['id'] ?? 0;
}

// Fetch all subcities for the list
$all_subcities = [];
$sq = mysqli_query($con, "SELECT * FROM subcity ORDER BY subcityname ASC");
while ($r = mysqli_fetch_assoc($sq)) $all_subcities[] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Sub-City | FUADIMS</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="../assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
  <style>
    :root {
      --primary: #008785;
      --primary-dark: #005a58;
      --gradient: linear-gradient(135deg, #008785 0%, #005a58 100%);
      --border: #e2e8f0;
      --bg: #f1f5f9;
      --text-main: #1e293b;
      --text-muted: #64748b;
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background: var(--bg); color: var(--text-main); }

    /* Page Header */
    .page-header-card {
      background: var(--gradient);
      border-radius: 16px; padding: 1.75rem 2rem; color: white;
      margin-bottom: 1.5rem; display: flex; align-items: center; gap: 1rem;
      box-shadow: 0 8px 32px rgba(0,135,133,0.25);
    }
    .page-header-card .header-icon {
      width: 52px; height: 52px;
      background: rgba(255,255,255,0.2); border-radius: 12px;
      display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
    }
    .page-header-card h1 { margin: 0; font-size: 1.4rem; font-weight: 700; }
    .page-header-card p  { margin: 0; opacity: .85; font-size: .875rem; }

    /* Modern Card */
    .modern-card {
      background: #fff; border: 1px solid var(--border); border-radius: 14px;
      box-shadow: 0 4px 20px -2px rgba(0,0,0,.06); overflow: hidden;
    }
    .modern-card-header {
      padding: 1.1rem 1.5rem; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; gap: .75rem;
    }
    .modern-card-header .card-icon {
      width: 36px; height: 36px;
      background: var(--gradient); border-radius: 8px;
      display: flex; align-items: center; justify-content: center; color: white; font-size: .85rem;
    }
    .modern-card-header h5 { margin: 0; font-weight: 700; font-size: 1rem; }
    .modern-card-body { padding: 1.5rem; }

    /* Form */
    .form-label { font-weight: 600; font-size: .82rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: .04em; margin-bottom: .5rem; }
    .form-control {
      border: 1.5px solid #e2e8f0; border-radius: 8px; height: 42px; font-size: .9rem;
      transition: border-color .2s, box-shadow .2s;
    }
    .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(0,135,133,.12); }
    .input-group-text { border-radius: 8px 0 0 8px; border: 1.5px solid #e2e8f0; background: #f8fafc; color: var(--text-muted); }

    /* Buttons */
    .btn-primary-custom {
      background: var(--gradient); border: none; color: white; font-weight: 600;
      padding: .65rem 1.75rem; border-radius: 9px; font-size: .9rem;
      transition: all .2s; box-shadow: 0 4px 14px rgba(0,135,133,.3);
    }
    .btn-primary-custom:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0,135,133,.4); color: white; }

    /* Table */
    .table-modern thead th {
      background: #f8fafc; color: var(--text-muted); font-size: .75rem; font-weight: 700;
      text-transform: uppercase; letter-spacing: .05em; border-bottom: 2px solid var(--border);
      padding: .85rem 1rem; white-space: nowrap;
    }
    .table-modern tbody td { padding: .9rem 1rem; font-size: .875rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .table-modern tbody tr:hover { background: #f8fafc; }
    .table-modern tbody tr.active-row { background: #f0fdfb; }

    /* Action badge */
    .edit-btn {
      background: var(--gradient); border: none; color: white; padding: .35rem .85rem;
      border-radius: 7px; font-size: .8rem; font-weight: 600; transition: all .2s;
      display: inline-flex; align-items: center; gap: .4rem;
    }
    .edit-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,135,133,.3); color: white; }

    /* Alert */
    .alert-modern {
      border-radius: 10px; border: none; padding: .9rem 1.25rem; font-size: .88rem; font-weight: 500;
      display: flex; align-items: center; gap: .65rem; margin-bottom: 1.25rem;
    }
    .alert-success-modern { background: #d1fae5; color: #065f46; }
    .alert-danger-modern  { background: #fee2e2; color: #991b1b; }

    /* Editing indicator */
    .editing-pill {
      display: inline-flex; align-items: center; gap: .4rem; background: #e0f2fe;
      color: #0369a1; border-radius: 50rem; padding: .25rem .85rem; font-size: .78rem; font-weight: 600;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0" style="font-weight:700;">Sub-City Management</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="subcity.php">Sub-Cities</a></li>
              <li class="breadcrumb-item active">Edit</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <!-- Page Header -->
        <div class="page-header-card">
          <div class="header-icon"><i class="fas fa-city"></i></div>
          <div>
            <h1>Edit Sub-City Record</h1>
            <p>Select a sub-city from the list and update its name or phone number.</p>
          </div>
        </div>

        <?php if ($successmsg): ?>
          <div class="alert-modern alert-success-modern">
            <i class="fas fa-check-circle fa-lg"></i> <?php echo htmlentities($successmsg); ?>
          </div>
        <?php endif; ?>
        <?php if ($errormsg): ?>
          <div class="alert-modern alert-danger-modern">
            <i class="fas fa-exclamation-circle fa-lg"></i> <?php echo htmlentities($errormsg); ?>
          </div>
        <?php endif; ?>

        <div class="row">
          <!-- Edit Form -->
          <div class="col-lg-4 mb-4">
            <div class="modern-card">
              <div class="modern-card-header">
                <div class="card-icon"><i class="fas fa-pen"></i></div>
                <div>
                  <h5>Edit Details</h5>
                </div>
                <?php if ($row): ?>
                  <span class="editing-pill ml-auto"><i class="fas fa-dot-circle"></i> Editing</span>
                <?php endif; ?>
              </div>
              <div class="modern-card-body">
                <?php if ($row): ?>
                  <form id="editSubForm" action="editSubcity.php?cid=<?php echo $eds; ?>&action=edit" method="post">
                    <div class="form-group">
                      <label class="form-label">Sub-City Name</label>
                      <input type="text" name="subcityname" class="form-control" id="subcityname"
                             value="<?php echo htmlentities($row['subcityname']); ?>" required placeholder="Enter sub-city name">
                    </div>
                    <div class="form-group">
                      <label class="form-label">Phone Number</label>
                      <div class="input-group">
                        <div class="input-group-prepend">
                          <span class="input-group-text"><i class="fas fa-phone"></i></span>
                        </div>
                        <input type="text" name="phone" class="form-control"
                               value="<?php echo htmlentities($row['phone']); ?>" placeholder="e.g. 011-123-4567">
                      </div>
                    </div>
                    <div class="d-flex align-items-center" style="gap:.75rem; margin-top:1.5rem;">
                      <button type="submit" name="submit" id="submitSubBtn" class="btn btn-primary-custom">
                        <i class="fas fa-save mr-1"></i> Save Changes
                      </button>
                      <a href="subcity.php" class="btn btn-outline-secondary" style="border-radius:9px; font-weight:600;">
                        Cancel
                      </a>
                    </div>
                  </form>
                <?php else: ?>
                  <div class="text-center py-4">
                    <i class="fas fa-city fa-3x text-muted mb-3" style="opacity:.3;"></i>
                    <p class="text-muted">Select a sub-city from the list to edit it.</p>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Sub-city List -->
          <div class="col-lg-8 mb-4">
            <div class="modern-card">
              <div class="modern-card-header">
                <div class="card-icon"><i class="fas fa-list"></i></div>
                <h5>All Sub-Cities <span class="badge badge-light text-dark ml-2"><?php echo count($all_subcities); ?></span></h5>
              </div>
              <div class="table-responsive">
                <table id="subcityTable" class="table table-modern mb-0">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Unique ID</th>
                      <th>Sub-City Name</th>
                      <th>Phone</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($all_subcities as $i => $sc): ?>
                      <tr class="<?php echo ($sc['id'] == $eds) ? 'active-row' : ''; ?>">
                        <td><?php echo $i + 1; ?></td>
                        <td><code><?php echo htmlentities($sc['scid'] ?? $sc['id']); ?></code></td>
                        <td>
                          <strong><?php echo htmlentities($sc['subcityname']); ?></strong>
                          <?php if ($sc['id'] == $eds): ?>
                            <span class="badge badge-success ml-1" style="font-size:.7rem;">Editing</span>
                          <?php endif; ?>
                        </td>
                        <td><?php echo htmlentities($sc['phone'] ?: '—'); ?></td>
                        <td>
                          <a href="editSubcity.php?cid=<?php echo $sc['id']; ?>&action=edit" class="edit-btn">
                            <i class="fas fa-edit"></i> Edit
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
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
<script src="../assets/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="../assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="../assets/plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="../assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script>
  $(function () {
    $('#subcityTable').DataTable({
      responsive: true,
      lengthChange: false,
      pageLength: 10,
      autoWidth: false,
      columnDefs: [{ orderable: false, targets: 4 }]
    });
  });
</script>
</body>
</html>
