<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['scadmin'])) {
    header('location:../index.php');
    exit();
}

$errormsg = "";
$successmsg = "";

// Fetch subcity info for this subcity admin
$u_res = mysqli_query($con, "SELECT workplace FROM users WHERE id='$uid' LIMIT 1");
$u_row = mysqli_fetch_assoc($u_res);
$subcity_id = $u_row['workplace'] ?? '';

// Fetch subcity name
$sc_name = 'Subcity';
if (!empty($subcity_id)) {
    $sc_res = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id='$subcity_id' LIMIT 1");
    if ($sc_res && mysqli_num_rows($sc_res) > 0) {
        $sc_row = mysqli_fetch_assoc($sc_res);
        $sc_name = $sc_row['subcityname'] ?? 'Subcity';
    }
}

// Handle Add Woreda Submission
if (isset($_POST['submit'])) {
    $companyName = "w00";
    $woredaname  = mysqli_real_escape_string($con, trim($_POST['woredaname'] ?? ''));
    $phone       = mysqli_real_escape_string($con, trim($_POST['phone'] ?? ''));

    if (!empty($woredaname)) {
        // Check uniqueness of woreda name under this subcity
        $dup_q = mysqli_query($con, "SELECT id FROM woreda WHERE woredaname='$woredaname' AND sc_id='$subcity_id' LIMIT 1");
        if ($dup_q && mysqli_num_rows($dup_q) > 0) {
            $errormsg = "Woreda '{$woredaname}' is already registered in {$sc_name}!";
        } else {
            $sql = "INSERT INTO woreda (woredaname, phone, sc_id, users_id) VALUES ('$woredaname', '$phone', '$subcity_id', '$uid')";
            if ($con->query($sql) === TRUE) {
                $last_inserted_id = $con->insert_id;
                $uniqueUserID = $companyName . $last_inserted_id;
                $update_sql = "UPDATE woreda SET wid = '$uniqueUserID' WHERE id = $last_inserted_id";
                if ($con->query($update_sql) === TRUE) {
                    $successmsg = "Woreda added successfully! Generated Woreda ID: <strong>" . htmlspecialchars($uniqueUserID) . "</strong>";
                } else {
                    $errormsg = "Woreda created but error updating Woreda ID: " . $con->error;
                }
            } else {
                $errormsg = "Error adding woreda: " . $con->error;
            }
        }
    } else {
        $errormsg = "Please enter a valid Woreda name or number.";
    }
}

// Handle Edit Woreda via Modal
if (isset($_POST['update_woreda'])) {
    $edit_id   = (int)($_POST['edit_id'] ?? 0);
    $edit_name = mysqli_real_escape_string($con, trim($_POST['edit_woredaname'] ?? ''));
    $edit_phone= mysqli_real_escape_string($con, trim($_POST['edit_phone'] ?? ''));

    if ($edit_id > 0 && !empty($edit_name)) {
        $up = mysqli_query($con, "UPDATE woreda SET woredaname='$edit_name', phone='$edit_phone' WHERE id='$edit_id' AND users_id='$uid'");
        if ($up) {
            $successmsg = "Woreda details updated successfully!";
        } else {
            $errormsg = "Failed to update woreda: " . mysqli_error($con);
        }
    } else {
        $errormsg = "Please enter a valid Woreda name.";
    }
}

// Handle Delete Woreda
if (isset($_GET['action']) && $_GET['action'] === 'del' && isset($_GET['did'])) {
    $del_id = (int)$_GET['did'];
    if ($del_id > 0) {
        $chk = mysqli_query($con, "SELECT id FROM woreda WHERE id='$del_id' AND users_id='$uid' LIMIT 1");
        if ($chk && mysqli_num_rows($chk) > 0) {
            // Check if users exist in this woreda
            $u_chk = mysqli_query($con, "SELECT COUNT(*) FROM users WHERE woreda_id='$del_id'");
            $u_cnt = (int)mysqli_fetch_row($u_chk)[0];
            if ($u_cnt > 0) {
                $errormsg = "Cannot delete this woreda: {$u_cnt} user account(s) are currently assigned to it.";
            } else {
                mysqli_query($con, "DELETE FROM woreda WHERE id='$del_id' AND users_id='$uid'");
                $successmsg = "Woreda deleted successfully.";
            }
        }
    }
}

// Search & List Woredas
$search = trim($_GET['search'] ?? '');
$search_where = "WHERE users_id='$uid'";
if (!empty($search)) {
    $search_esc = mysqli_real_escape_string($con, $search);
    $search_where .= " AND (woredaname LIKE '%$search_esc%' OR wid LIKE '%$search_esc%' OR phone LIKE '%$search_esc%')";
}

$woreda_query = mysqli_query($con, "SELECT * FROM woreda $search_where ORDER BY id DESC");
$total_woredas_q = mysqli_query($con, "SELECT COUNT(*) FROM woreda WHERE users_id='$uid'");
$total_woredas = (int)mysqli_fetch_row($total_woredas_q)[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Woreda Administration | FUADIMS</title>

  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">

  <style>
    :root {
      --primary: #008785;
      --primary-dark: #005a58;
      --primary-light: #e6f6f5;
      --text-main: #0f172a;
      --text-muted: #64748b;
      --border-color: #e2e8f0;
      --bg-surface: #ffffff;
      --bg-muted: #f8fafc;
      --radius-lg: 14px;
      --radius-md: 10px;
    }

    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
      background-color: #f1f5f9;
      color: var(--text-main);
    }

    .content-wrapper {
      background-color: #f1f5f9 !important;
      padding-bottom: 40px;
    }

    /* Hero Banner */
    .page-hero-card {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      border-radius: var(--radius-lg);
      color: #ffffff;
      padding: 22px 28px;
      margin-bottom: 24px;
      box-shadow: 0 10px 25px -5px rgba(0, 135, 133, 0.3);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
    }

    .hero-meta {
      display: flex;
      align-items: center;
      gap: 18px;
    }

    .hero-avatar {
      width: 52px;
      height: 52px;
      background: rgba(255, 255, 255, 0.18);
      border: 2px solid rgba(255, 255, 255, 0.35);
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      color: #ffffff;
      flex-shrink: 0;
    }

    .hero-title-area h3 {
      margin: 0;
      font-size: 20px;
      font-weight: 700;
      color: #ffffff;
    }

    .hero-title-area p {
      margin: 3px 0 0;
      font-size: 13px;
      color: #c7eeec;
    }

    .hero-stat-chip {
      background: rgba(255, 255, 255, 0.15);
      border: 1px solid rgba(255, 255, 255, 0.25);
      border-radius: 9999px;
      padding: 6px 16px;
      color: #ffffff;
      font-size: 13px;
      font-weight: 600;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    /* Cards */
    .modern-card {
      background: #ffffff;
      border-radius: var(--radius-lg);
      border: 1px solid var(--border-color);
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
      overflow: hidden;
      margin-bottom: 24px;
    }

    .modern-card-header {
      padding: 18px 22px;
      border-bottom: 1px solid var(--border-color);
      background: var(--bg-muted);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }

    .modern-card-header h5 {
      margin: 0;
      font-size: 15px;
      font-weight: 700;
      color: var(--text-main);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .modern-card-body {
      padding: 22px;
    }

    /* Custom Form Group */
    .custom-fg {
      display: flex;
      flex-direction: column;
      gap: 6px;
      margin-bottom: 16px;
    }

    .custom-fg label {
      font-size: 12.5px;
      font-weight: 600;
      color: #334155;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .custom-fg .input-group-custom {
      position: relative;
      display: flex;
      align-items: center;
      width: 100%;
    }

    .custom-fg .input-icon-left {
      position: absolute;
      left: 14px;
      color: #94a3b8;
      font-size: 14px;
      pointer-events: none;
      z-index: 5;
    }

    .custom-fg .form-control {
      height: 42px;
      border: 1.5px solid #cbd5e1;
      border-radius: 9px !important;
      padding: 8px 14px 8px 38px;
      font-size: 13.5px;
      color: #1e293b;
      background-color: #ffffff;
      transition: all 0.2s;
      width: 100%;
    }

    .custom-fg .form-control:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
      outline: none;
    }

    .btn-brand-submit {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      color: #ffffff;
      border: none;
      border-radius: 10px;
      padding: 10px 22px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      width: 100%;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: all 0.2s;
    }

    .btn-brand-submit:hover {
      opacity: 0.92;
      color: #ffffff;
      transform: translateY(-1px);
    }

    /* Table */
    .table-wrap {
      overflow-x: auto;
    }

    table.modern-tbl {
      width: 100%;
      border-collapse: collapse;
    }

    table.modern-tbl thead th {
      background: #f8fafc;
      color: var(--text-muted);
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      padding: 12px 16px;
      border-bottom: 2px solid var(--border-color);
      white-space: nowrap;
    }

    table.modern-tbl tbody td {
      padding: 12px 16px;
      font-size: 13px;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
      color: var(--text-main);
    }

    table.modern-tbl tbody tr:hover {
      background: #f8fafc;
    }

    table.modern-tbl tbody tr:last-child td {
      border-bottom: none;
    }

    .badge-wid {
      font-family: monospace;
      font-weight: 700;
      font-size: 12px;
      background: #f1f5f9;
      color: #0f172a;
      padding: 3px 8px;
      border-radius: 6px;
      border: 1px solid #e2e8f0;
    }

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
      font-size: 12.5px;
      text-decoration: none !important;
    }

    .btn-tbl-action.edit { background: #e0f2fe; color: #0284c7; }
    .btn-tbl-action.del  { background: #fee2e2; color: #b91c1c; }
    .btn-tbl-action:hover { opacity: 0.85; transform: translateY(-1px); }

    .search-input-box {
      position: relative;
      width: 220px;
    }

    .search-input-box i {
      position: absolute;
      left: 10px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--text-muted);
      font-size: 12px;
    }

    .search-input-box input {
      padding-left: 30px !important;
      height: 34px;
      font-size: 12.5px;
      border-radius: 8px;
      border: 1.5px solid #cbd5e1;
      width: 100%;
    }

    /* Modal */
    .edit-modal-overlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.6);
      z-index: 9999;
      backdrop-filter: blur(3px);
      align-items: center;
      justify-content: center;
    }

    .edit-modal-overlay.show {
      display: flex;
    }

    .edit-modal-card {
      background: #ffffff;
      border-radius: var(--radius-lg);
      width: 92%;
      max-width: 460px;
      overflow: hidden;
      box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
      animation: modalSlide 0.2s ease-out;
    }

    @keyframes modalSlide {
      from { transform: translateY(-20px); opacity: 0; }
      to   { transform: translateY(0); opacity: 1; }
    }

    .edit-modal-header {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      color: #ffffff;
      padding: 16px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .edit-modal-header h5 {
      margin: 0;
      font-size: 15px;
      font-weight: 700;
    }

    .edit-modal-close {
      background: rgba(255, 255, 255, 0.2);
      border: none;
      color: #ffffff;
      width: 30px;
      height: 30px;
      border-radius: 6px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .edit-modal-body {
      padding: 20px;
    }

    .edit-modal-footer {
      padding: 14px 20px;
      background: var(--bg-muted);
      border-top: 1px solid var(--border-color);
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }

    /* Alerts */
    .flash-alert {
      padding: 12px 18px;
      border-radius: 10px;
      margin-bottom: 20px;
      font-size: 13.5px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .flash-alert.ok  { background: #ecfdf5; color: #065f46; border: 1.5px solid #a7f3d0; }
    .flash-alert.err { background: #fef2f2; color: #991b1b; border: 1.5px solid #fecaca; }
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

        <!-- Page Hero Banner -->
        <div class="page-hero-card">
          <div class="hero-meta">
            <div class="hero-avatar">
              <i class="fas fa-map-marked-alt"></i>
            </div>
            <div class="hero-title-area">
              <h3>Woreda Administration</h3>
              <p>Municipal jurisdiction management for <strong><?php echo htmlspecialchars($sc_name); ?> Subcity</strong></p>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="hero-stat-chip">
              <i class="fas fa-city"></i> Subcity: <?php echo htmlspecialchars($sc_name); ?>
            </span>
            <span class="hero-stat-chip">
              <i class="fas fa-building"></i> Total Woredas: <?php echo number_format($total_woredas); ?>
            </span>
          </div>
        </div>

        <!-- Flash Messages -->
        <?php if (!empty($successmsg)): ?>
          <div class="flash-alert ok">
            <i class="fas fa-check-circle"></i>
            <div><?php echo $successmsg; ?></div>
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

        <div class="row">
          <!-- Left Column: Add Woreda Form (4 cols) -->
          <div class="col-lg-4 col-12">
            <div class="modern-card">
              <div class="modern-card-header">
                <h5><i class="fas fa-plus-circle text-primary"></i> Register New Woreda</h5>
              </div>
              <div class="modern-card-body">
                <form action="woreda.php" method="POST" autocomplete="off">
                  <div class="custom-fg">
                    <label for="woredaname"><i class="fas fa-building text-primary"></i> Woreda Name / Number <span class="text-danger">*</span></label>
                    <div class="input-group-custom">
                      <i class="fas fa-building input-icon-left"></i>
                      <input type="text" name="woredaname" id="woredaname" class="form-control" placeholder="e.g. Woreda 01 or 10" required>
                    </div>
                  </div>

                  <div class="custom-fg">
                    <label for="phone"><i class="fas fa-phone text-primary"></i> Contact Phone</label>
                    <div class="input-group-custom">
                      <i class="fas fa-phone input-icon-left"></i>
                      <input type="text" name="phone" id="phone" class="form-control" placeholder="e.g. 091-234-5678">
                    </div>
                  </div>

                  <div class="custom-fg">
                    <label><i class="fas fa-map-marker-alt text-primary"></i> Assigned Subcity</label>
                    <div class="input-group-custom">
                      <i class="fas fa-map-marker-alt input-icon-left"></i>
                      <input type="text" class="form-control" value="<?php echo htmlspecialchars($sc_name); ?>" readonly style="background:#f8fafc; pointer-events:none;">
                    </div>
                  </div>

                  <button type="submit" name="submit" class="btn-brand-submit mt-3">
                    <i class="fas fa-save"></i> Save Woreda
                  </button>
                </form>
              </div>
            </div>
          </div>

          <!-- Right Column: Woreda List Table (8 cols) -->
          <div class="col-lg-8 col-12">
            <div class="modern-card">
              <div class="modern-card-header">
                <h5><i class="fas fa-list text-primary"></i> Registered Woredas</h5>
                <form method="GET" action="woreda.php" class="d-flex align-items-center gap-2">
                  <div class="search-input-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search woreda..." value="<?php echo htmlspecialchars($search); ?>">
                  </div>
                  <?php if (!empty($search)): ?>
                    <a href="woreda.php" class="btn btn-sm btn-outline-secondary" title="Reset Search"><i class="fas fa-times"></i></a>
                  <?php endif; ?>
                </form>
              </div>

              <div class="table-wrap">
                <table class="modern-tbl">
                  <thead>
                    <tr>
                      <th style="width: 50px;">#</th>
                      <th>Woreda ID</th>
                      <th>Woreda Name</th>
                      <th>Contact Phone</th>
                      <th style="text-align: right; width: 90px;">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $no = 0;
                    if ($woreda_query && mysqli_num_rows($woreda_query) > 0):
                      while ($row = mysqli_fetch_assoc($woreda_query)): 
                        $no++;
                        $wid_str = !empty($row['wid']) ? $row['wid'] : ('w00' . $row['id']);
                    ?>
                      <tr>
                        <td><span class="text-muted font-weight-600"><?php echo $no; ?></span></td>
                        <td><span class="badge-wid"><?php echo htmlspecialchars($wid_str); ?></span></td>
                        <td>
                          <div class="font-weight-700 text-dark">
                            <?php echo htmlspecialchars($row['woredaname']); ?>
                          </div>
                        </td>
                        <td>
                          <?php if (!empty($row['phone'])): ?>
                            <i class="fas fa-phone text-muted mr-1"></i> <?php echo htmlspecialchars($row['phone']); ?>
                          <?php else: ?>
                            <span class="text-muted italic">N/A</span>
                          <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                          <div class="d-inline-flex gap-1">
                            <button type="button" class="btn-tbl-action edit" title="Edit Woreda"
                                    onclick='openEditWoreda(<?php echo json_encode($row, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>)'>
                              <i class="fas fa-edit"></i>
                            </button>
                            <a href="woreda.php?did=<?php echo $row['id']; ?>&action=del" 
                               class="btn-tbl-action del" title="Delete Woreda"
                               onclick="return confirm('Are you sure you want to delete Woreda \'<?php echo addslashes($row['woredaname']); ?>\'?');">
                              <i class="fas fa-trash-alt"></i>
                            </a>
                          </div>
                        </td>
                      </tr>
                    <?php 
                      endwhile;
                    else: 
                    ?>
                      <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                          <i class="fas fa-info-circle mr-1"></i> No woredas registered yet under this subcity.
                        </td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

  <!-- Edit Woreda Modal -->
  <div class="edit-modal-overlay" id="editWoredaModal">
    <div class="edit-modal-card">
      <div class="edit-modal-header">
        <h5><i class="fas fa-edit mr-2"></i> Edit Woreda Information</h5>
        <button type="button" class="edit-modal-close" onclick="closeEditWoreda()">&times;</button>
      </div>
      <form action="woreda.php" method="POST">
        <input type="hidden" name="edit_id" id="edit_id" value="">
        <div class="edit-modal-body">
          <div class="custom-fg">
            <label>Woreda Name / Number <span class="text-danger">*</span></label>
            <input type="text" name="edit_woredaname" id="edit_woredaname" class="form-control" required>
          </div>
          <div class="custom-fg">
            <label>Contact Phone</label>
            <input type="text" name="edit_phone" id="edit_phone" class="form-control">
          </div>
        </div>
        <div class="edit-modal-footer">
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="closeEditWoreda()">Cancel</button>
          <button type="submit" name="update_woreda" class="btn btn-sm btn-primary" style="background:#008785; border-color:#008785;">
            <i class="fas fa-save mr-1"></i> Save Changes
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
function openEditWoreda(w) {
  document.getElementById('edit_id').value = w.id || '';
  document.getElementById('edit_woredaname').value = w.woredaname || '';
  document.getElementById('edit_phone').value = w.phone || '';
  document.getElementById('editWoredaModal').classList.add('show');
}

function closeEditWoreda() {
  document.getElementById('editWoredaModal').classList.remove('show');
}

document.getElementById('editWoredaModal').addEventListener('click', function(e) {
  if (e.target === this) {
    closeEditWoreda();
  }
});
</script>
</body>
</html>