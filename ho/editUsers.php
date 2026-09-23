<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
$did = (int) ($_GET['cid'] ?? 0);

if (empty($_SESSION['hoadmin'])) {
  header('location:../index.php');
  exit;
}

$successmsg = '';
$errormsg = '';

if (isset($_POST['submitUs'])) {
  $firstname = mysqli_real_escape_string($con, $_POST['firstname'] ?? '');
  $lastname = mysqli_real_escape_string($con, $_POST['lastname'] ?? '');
  $gender = mysqli_real_escape_string($con, $_POST['gender'] ?? '');
  $phone = mysqli_real_escape_string($con, $_POST['phone'] ?? '');
  $status = mysqli_real_escape_string($con, $_POST['status'] ?? '');
  $workplace = mysqli_real_escape_string($con, $_POST['workplace'] ?? '');
  $ad = isset($_POST['ad']) ? 'on' : 'off';
  $ld = isset($_POST['ld']) ? 'on' : 'off';
  $dfr = isset($_POST['dfr']) ? 'on' : 'off';

  $sql = "UPDATE users SET
                firstname  = '$firstname',
                lastname   = '$lastname',
                phone      = '$phone',
                genders    = '$gender',
                userStatus = '$status',
                workplace  = '$workplace',
                adModule   = '$ad',
                ldModule   = '$ld',
                fdrModule  = '$dfr'
            WHERE id = '$did'";

  if ($con->query($sql) === TRUE) {
    $successmsg = "User account updated successfully.";
  } else {
    $errormsg = "Error updating user: " . $con->error;
  }
}

// Fetch user data
$query = mysqli_query($con, "SELECT * FROM users WHERE id = '$did' LIMIT 1");
$row = mysqli_fetch_assoc($query);
if (!$row) {
  die("User not found.");
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit User | <?php echo htmlentities($row['firstname'] . ' ' . $row['lastname']); ?></title>
  <link rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2/css/select2.min.css">
  <link rel="stylesheet" href="../assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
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

    body {
      font-family: 'Plus Jakarta Sans', sans-serif !important;
      background: var(--bg);
      color: var(--text-main);
    }

    /* Page Header */
    .page-header-card {
      background: var(--gradient);
      border-radius: 16px;
      padding: 1.75rem 2rem;
      color: white;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      gap: 1rem;
      box-shadow: 0 8px 32px rgba(0, 135, 133, 0.25);
    }

    .page-header-card .header-icon {
      width: 52px;
      height: 52px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.4rem;
    }

    .page-header-card h1 {
      margin: 0;
      font-size: 1.4rem;
      font-weight: 700;
    }

    .page-header-card p {
      margin: 0;
      opacity: .85;
      font-size: .875rem;
    }

    /* Cards */
    .modern-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 14px;
      box-shadow: 0 4px 20px -2px rgba(0, 0, 0, .06);
      overflow: hidden;
    }

    .modern-card-header {
      padding: 1.1rem 1.5rem;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: .75rem;
    }

    .modern-card-header .card-icon {
      width: 36px;
      height: 36px;
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: .85rem;
    }

    .modern-card-header h5 {
      margin: 0;
      font-weight: 700;
      font-size: 1rem;
      color: var(--text-main);
    }

    .modern-card-body {
      padding: 1.5rem;
    }

    /* Form Controls */
    .form-label {
      font-weight: 600;
      font-size: .82rem;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: .04em;
      margin-bottom: .5rem;
    }

    .form-control,
    .custom-select {
      border: 1.5px solid #e2e8f0;
      border-radius: 8px;
      height: 42px;
      font-size: .9rem;
      transition: border-color .2s, box-shadow .2s;
    }

    .form-control:focus,
    .custom-select:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(0, 135, 133, .12);
    }

    textarea.form-control {
      height: auto;
    }

    .input-group-text {
      border-radius: 8px 0 0 8px;
      border: 1.5px solid #e2e8f0;
      background: #f8fafc;
      color: var(--text-muted);
    }

    /* Toggles / Permissions */
    .permission-card {
      border: 1.5px solid var(--border);
      border-radius: 10px;
      padding: 1rem 1.25rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      transition: border-color .2s, background .2s;
      cursor: pointer;
      margin-bottom: .75rem;
    }

    .permission-card:last-child {
      margin-bottom: 0;
    }

    .permission-card:hover {
      border-color: var(--primary);
      background: #f0fdfb;
    }

    .permission-card .perm-info {
      display: flex;
      align-items: center;
      gap: .85rem;
    }

    .permission-card .perm-icon {
      width: 38px;
      height: 38px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: .9rem;
      color: white;
    }

    .perm-icon-ad {
      background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    }

    .perm-icon-ld {
      background: linear-gradient(135deg, #10b981, #065f46);
    }

    .perm-icon-dfr {
      background: linear-gradient(135deg, #f59e0b, #b45309);
    }

    .permission-card .perm-title {
      font-weight: 600;
      font-size: .88rem;
      margin-bottom: 2px;
    }

    .permission-card .perm-desc {
      font-size: .75rem;
      color: var(--text-muted);
    }

    /* Toggle Switch */
    .toggle-switch {
      position: relative;
      width: 44px;
      height: 24px;
      flex-shrink: 0;
    }

    .toggle-switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .toggle-slider {
      position: absolute;
      inset: 0;
      background: #cbd5e1;
      border-radius: 50px;
      transition: .3s;
      cursor: pointer;
    }

    .toggle-slider:before {
      content: '';
      position: absolute;
      width: 18px;
      height: 18px;
      left: 3px;
      bottom: 3px;
      background: white;
      border-radius: 50%;
      transition: .3s;
      box-shadow: 0 1px 4px rgba(0, 0, 0, .2);
    }

    .toggle-switch input:checked+.toggle-slider {
      background: var(--primary);
    }

    .toggle-switch input:checked+.toggle-slider:before {
      transform: translateX(20px);
    }

    /* Buttons */
    .btn-primary-custom {
      background: var(--gradient);
      border: none;
      color: white;
      font-weight: 600;
      padding: .65rem 1.75rem;
      border-radius: 9px;
      font-size: .9rem;
      transition: all .2s;
      box-shadow: 0 4px 14px rgba(0, 135, 133, .3);
    }

    .btn-primary-custom:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 20px rgba(0, 135, 133, .4);
      color: white;
    }

    .btn-secondary-custom {
      background: #f1f5f9;
      border: 1.5px solid #e2e8f0;
      color: var(--text-main);
      font-weight: 600;
      padding: .65rem 1.5rem;
      border-radius: 9px;
      font-size: .9rem;
      transition: all .2s;
    }

    .btn-secondary-custom:hover {
      background: #e2e8f0;
      color: var(--text-main);
    }

    /* Info box */
    .info-box-modern {
      background: #f0fdfb;
      border: 1.5px solid #b2dfdb;
      border-radius: 10px;
      padding: 1rem 1.25rem;
      margin-bottom: .75rem;
    }

    .info-box-modern h6 {
      font-weight: 700;
      color: var(--primary-dark);
      font-size: .85rem;
      margin-bottom: .35rem;
    }

    .info-box-modern p {
      font-size: .8rem;
      color: var(--text-muted);
      margin: 0;
    }

    /* Alert */
    .alert-modern {
      border-radius: 10px;
      border: none;
      padding: .9rem 1.25rem;
      font-size: .88rem;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: .65rem;
      margin-bottom: 1.25rem;
    }

    .alert-success-modern {
      background: #d1fae5;
      color: #065f46;
    }

    .alert-danger-modern {
      background: #fee2e2;
      color: #991b1b;
    }

    /* select2 overrides */
    .select2-container--bootstrap4 .select2-selection--single {
      height: 42px !important;
      border-radius: 8px !important;
      border: 1.5px solid #e2e8f0 !important;
    }

    .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
      line-height: 40px !important;
    }

    .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
      height: 40px !important;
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
              <h1 class="m-0" style="font-weight:700;">Edit User Account</h1>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="viewUsers.php">Users</a></li>
                <li class="breadcrumb-item active">Edit User</li>
              </ol>
            </div>
          </div>
        </div>
      </div>

      <section class="content">
        <div class="container-fluid">

          <!-- Page Header -->
          <div class="page-header-card">
            <div class="header-icon"><i class="fas fa-user-edit"></i></div>
            <div>
              <h1>Edit: <?php echo htmlentities($row['firstname'] . ' ' . $row['lastname']); ?></h1>
              <p>Modify account information, roles, and module access permissions.</p>
            </div>
            <div class="ml-auto">
              <a href="viewUsers.php" class="btn btn-light btn-sm" style="border-radius:8px; font-weight:600;">
                <i class="fas fa-arrow-left mr-1"></i> Back to Users
              </a>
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

          <form id="editUserForm" action="editUsers.php?cid=<?php echo $did; ?>&action=edit" method="post">
            <div class="row">

              <!-- Left: Main Info -->
              <div class="col-lg-8">
                <div class="modern-card mb-4">
                  <div class="modern-card-header">
                    <div class="card-icon"><i class="fas fa-id-card"></i></div>
                    <h5>Personal Information</h5>
                  </div>
                  <div class="modern-card-body">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label class="form-label">First Name</label>
                          <input type="text" name="firstname" class="form-control" id="firstname"
                            value="<?php echo htmlentities($row['firstname']); ?>" required>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label class="form-label">Last Name</label>
                          <input type="text" name="lastname" class="form-control" id="lastname"
                            value="<?php echo htmlentities($row['lastname']); ?>" required>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label class="form-label">Gender</label>
                          <select name="gender" class="form-control select2bs4" id="gender">
                            <option value="male" <?php if ($row['genders'] == 'male')
                              echo 'selected'; ?>>Male</option>
                            <option value="female" <?php if ($row['genders'] == 'female')
                              echo 'selected'; ?>>Female
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label class="form-label">Phone Number</label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><i class="fas fa-phone"></i></span>
                            </div>
                            <input type="text" name="phone" class="form-control" id="phone"
                              value="<?php echo htmlentities($row['phone']); ?>">
                          </div>
                        </div>
                      </div>
                      <div class="col-12">
                        <div class="form-group">
                          <label class="form-label">Email Address</label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            </div>
                            <input type="email" name="email" class="form-control" id="email"
                              value="<?php echo htmlentities($row['email']); ?>">
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Role & Workplace -->
                <div class="modern-card mb-4">
                  <div class="modern-card-header">
                    <div class="card-icon"><i class="fas fa-briefcase"></i></div>
                    <h5>Role & Workplace</h5>
                  </div>
                  <div class="modern-card-body">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label class="form-label">Account Status / Role</label>
                          <select name="status" class="form-control select2bs4" id="status">
                            <option value="admin" <?php if ($row['userStatus'] == 'admin')
                              echo 'selected'; ?>>Admin
                            </option>
                            <option value="user" <?php if ($row['userStatus'] == 'user')
                              echo 'selected'; ?>>Expert
                            </option>
                            <option value="director" <?php if ($row['userStatus'] == 'director')
                              echo 'selected'; ?>>
                              Director</option>
                            <option value="sector" <?php if ($row['userStatus'] == 'sector')
                              echo 'selected'; ?>>Sector
                            </option>
                            <option value="commission" <?php if ($row['userStatus'] == 'commission')
                              echo 'selected'; ?>>
                              Commission</option>
                          </select>
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label class="form-label">Workplace / Branch</label>
                          <select name="workplace" class="form-control select2bs4" id="workplace">
                            <option value="Head Office" <?php if ($row['workplace'] == 'Head Office')
                              echo 'selected'; ?>>
                              Head Office</option>
                              <?php
                              $sb = mysqli_query($con, "SELECT * FROM subcity ORDER BY subcityname ASC");
                              while ($sc = mysqli_fetch_assoc($sb)):
                                ?>
                              <option value="<?php echo $sc['id']; ?>" <?php if ($row['workplace'] == $sc['id'])
                                   echo 'selected'; ?>>
                                  <?php echo htmlentities($sc['subcityname']); ?>
                              </option>
                              <?php endwhile; ?>
                          </select>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Right: Permissions -->
              <div class="col-lg-4">
                <div class="modern-card mb-4">
                  <div class="modern-card-header">
                    <div class="card-icon"><i class="fas fa-shield-alt"></i></div>
                    <h5>Module Access</h5>
                  </div>
                  <div class="modern-card-body">
                    <!-- AD -->
                    <label class="permission-card d-flex w-100" for="toggle_ad">
                      <div class="perm-info">
                        <div class="perm-icon perm-icon-ad"><i class="fas fa-seedling"></i></div>
                        <div>
                          <div class="perm-title">AD Management</div>
                          <div class="perm-desc">Agriculture Development</div>
                        </div>
                      </div>
                      <label class="toggle-switch">
                        <input type="checkbox" name="ad" id="toggle_ad" <?php if ($row['adModule'] == 'on')
                          echo 'checked'; ?>>
                        <span class="toggle-slider"></span>
                      </label>
                    </label>
                    <!-- LD -->
                    <label class="permission-card d-flex w-100" for="toggle_ld">
                      <div class="perm-info">
                        <div class="perm-icon perm-icon-ld"><i class="fas fa-cow"></i></div>
                        <div>
                          <div class="perm-title">LD Management</div>
                          <div class="perm-desc">Livestock Development</div>
                        </div>
                      </div>
                      <label class="toggle-switch">
                        <input type="checkbox" name="ld" id="toggle_ld" <?php if ($row['ldModule'] == 'on')
                          echo 'checked'; ?>>
                        <span class="toggle-slider"></span>
                      </label>
                    </label>
                    <!-- DFR -->
                    <label class="permission-card d-flex w-100" for="toggle_dfr">
                      <div class="perm-info">
                        <div class="perm-icon perm-icon-dfr"><i class="fas fa-users"></i></div>
                        <div>
                          <div class="perm-title">DFR Management</div>
                          <div class="perm-desc">Displaced Farmers & Rehab.</div>
                        </div>
                      </div>
                      <label class="toggle-switch">
                        <input type="checkbox" name="dfr" id="toggle_dfr" <?php if ($row['fdrModule'] == 'on')
                          echo 'checked'; ?>>
                        <span class="toggle-slider"></span>
                      </label>
                    </label>
                  </div>
                </div>

                <!-- Info Guide -->
                <div class="modern-card">
                  <div class="modern-card-header">
                    <div class="card-icon"><i class="fas fa-info-circle"></i></div>
                    <h5>Role Guide</h5>
                  </div>
                  <div class="modern-card-body">
                    <div class="info-box-modern">
                      <h6><i class="fas fa-user-shield mr-1"></i> Admin</h6>
                      <p>Full system access, user management, audit logs, and settings.</p>
                    </div>
                    <div class="info-box-modern">
                      <h6><i class="fas fa-user-tie mr-1"></i> Director</h6>
                      <p>Can view sector data and generate reports for their division.</p>
                    </div>
                    <div class="info-box-modern" style="margin-bottom:0;">
                      <h6><i class="fas fa-user mr-1"></i> User</h6>
                      <p>Standard data entry and view access based on module permissions.</p>
                    </div>
                  </div>
                </div>
              </div>

            </div><!-- /.row -->

            <!-- Action Buttons -->
            <div class="d-flex align-items-center gap-3 mb-4">
              <button type="submit" name="submitUs" class="btn btn-primary-custom">
                <i class="fas fa-save mr-2"></i> Save Changes
              </button>
              <a href="viewUsers.php" class="btn btn-secondary-custom ml-2">
                <i class="fas fa-times mr-1"></i> Cancel
              </a>
            </div>

          </form>
        </div>
      </section>
    </div>

      <?php include("includes/footer.php"); ?>
  </div>

  <script src="../assets/plugins/jquery/jquery.min.js"></script>
  <script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../dist/js/adminlte.min.js"></script>
  <script src="../assets/plugins/select2/js/select2.full.min.js"></script>
  <script>
    $(function () {
      $('.select2bs4').select2({ theme: 'bootstrap4' });
    });
  </script>
</body>

</html>