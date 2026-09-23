<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

$successmsg = '';
$errormsg   = '';

if (isset($_POST['submit'])) {
    $firstname = trim(mysqli_real_escape_string($con, $_POST['firstname'] ?? ''));
    $lastname  = trim(mysqli_real_escape_string($con, $_POST['lastname']  ?? ''));
    $gender    = mysqli_real_escape_string($con, $_POST['gender']    ?? 'male');
    $email     = trim(mysqli_real_escape_string($con, $_POST['email']     ?? ''));
    $password  = $_POST['password'] ?? '';
    $cpassword = $_POST['cpassword'] ?? '';
    $ad        = isset($_POST['ad'])  ? 'on' : '';
    $ld        = isset($_POST['ld'])  ? 'on' : '';
    $dfr       = isset($_POST['dfr']) ? 'on' : '';
    $phone     = trim(mysqli_real_escape_string($con, $_POST['phone']     ?? ''));
    $status    = mysqli_real_escape_string($con, $_POST['status']    ?? 'user');
    $workplace = mysqli_real_escape_string($con, $_POST['workplace']  ?? 'Head Office');
    $compfile  = $_FILES['images']['name'] ?? '';

    // Workplace type
    $wp_check = ($workplace === 'Head Office') ? 'ho' : 'sc';

    if (empty($email)) {
        $errormsg = "Email is required.";
    } else {
        $check = mysqli_query($con, "SELECT id FROM users WHERE email = '$email' LIMIT 1");
        if (mysqli_num_rows($check) > 0) {
            $errormsg = "This email is already in use.";
        } elseif ($password !== $cpassword) {
            $errormsg = "Password and confirm password do not match.";
        } else {
            $passwordhash = md5($password);
            if (!empty($compfile)) {
                move_uploaded_file($_FILES['images']['tmp_name'], "includes/userimages/" . $compfile);
            }
            $sql = "INSERT INTO users (firstname,lastname,email,passwords,phone,images,genders,userStatus,workplace,wp_check,adModule,ldModule,fdrModule,prv_id)
                    VALUES('$firstname','$lastname','$email','$passwordhash','$phone','$compfile','$gender','$status','$workplace','$wp_check','$ad','$ld','$dfr','$uid')";
            if ($con->query($sql)) {
                $last_id   = $con->insert_id;
                $userid    = "UID00" . $last_id;
                $con->query("UPDATE users SET userid = '$userid' WHERE id = $last_id");
                $successmsg = "User created successfully! User ID: <strong>$userid</strong>";
            } else {
                $errormsg = "Error creating user: " . $con->error;
            }
        }
    }
}

// Fetch subcities for dropdown
$subcities_q = mysqli_query($con, "SELECT id, subcityname FROM subcity ORDER BY subcityname");
$subcities   = [];
while ($r = mysqli_fetch_assoc($subcities_q)) $subcities[] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Add User | FUADIMS</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root { --brand:#008785; --brand-dark:#006866; --brand-light:#e6f6f5; --border:#e2e8f0; --text:#0f172a; --muted:#64748b; }
    body { font-family:'Plus Jakarta Sans',sans-serif !important; background:#f1f5f9; }

    /* Two-column layout: form left, summary right */
    .split-layout { display:grid; grid-template-columns:1fr 320px; gap:20px; align-items:start; }
    @media(max-width:900px){ .split-layout { grid-template-columns:1fr; } }

    /* Card base */
    .pro-card { background:#fff; border-radius:14px; border:1px solid var(--border);
                box-shadow:0 2px 8px rgba(15,23,42,.05); overflow:hidden; }
    .pro-card .card-head {
      background:linear-gradient(135deg, #008785 0%, #005a58 100%);
      padding:20px 24px; color:#fff;
    }
    .pro-card .card-head h3 { margin:0; font-size:17px; font-weight:700; }
    .pro-card .card-head p  { margin:4px 0 0; font-size:12.5px; color:#c7eeec; }
    .pro-card .card-body-p  { padding:24px; }

    /* Section dividers inside form */
    .form-section-label {
      font-size:11px; font-weight:800; color:var(--muted); text-transform:uppercase;
      letter-spacing:.7px; margin:22px 0 12px; padding-bottom:8px;
      border-bottom:2px solid var(--brand-light); display:flex; align-items:center; gap:8px;
    }
    .form-section-label i { color:var(--brand); }

    /* Grid for inline fields */
    .form-row-2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    @media(max-width:640px){ .form-row-2 { grid-template-columns:1fr; } }

    /* Form group */
    .fgroup { margin-bottom:16px; }
    .fgroup label { display:block; font-size:12px; font-weight:700; color:var(--muted);
                    text-transform:uppercase; letter-spacing:.4px; margin-bottom:6px; }
    .fgroup input, .fgroup select {
      width:100%; border:1.5px solid var(--border); border-radius:9px;
      padding:9px 13px; font-size:14px; color:var(--text);
      background:#fafcfd; outline:none; transition:border-color .2s;
      font-family:inherit; box-sizing:border-box; appearance:auto;
    }
    .fgroup input:focus, .fgroup select:focus { border-color:var(--brand); background:#fff; }

    /* Input with icon prefix */
    .input-icon-wrap { position:relative; }
    .input-icon-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%);
                         color:var(--muted); font-size:13px; }
    .input-icon-wrap input { padding-left:36px; }

    /* Alerts */
    .alert-modern { border-radius:10px; padding:12px 16px; font-size:13.5px; font-weight:500;
                    margin-bottom:16px; border:none; display:flex; align-items:center; gap:10px; }
    .alert-success-m { background:#dcfce7; color:#15803d; }
    .alert-danger-m  { background:#fee2e2; color:#b91c1c; }

    /* Checkbox modern */
    .module-checks { display:flex; flex-direction:column; gap:10px; }
    .check-item { display:flex; align-items:center; gap:10px; padding:10px 14px;
                  border:1.5px solid var(--border); border-radius:9px; cursor:pointer;
                  transition:border-color .2s, background .2s; }
    .check-item:hover { border-color:var(--brand); background:var(--brand-light); }
    .check-item input[type=checkbox] { width:16px; height:16px; accent-color:var(--brand); flex-shrink:0; }
    .check-item .check-label { font-size:13.5px; font-weight:600; color:var(--text); }
    .check-item .check-desc  { font-size:11.5px; color:var(--muted); }

    /* Submit */
    .btn-submit { width:100%; background:var(--brand); color:#fff; border:none; border-radius:9px;
                  padding:12px; font-size:15px; font-weight:700; cursor:pointer;
                  transition:background .2s; display:flex; align-items:center; justify-content:center; gap:8px;
                  margin-top:6px; }
    .btn-submit:hover { background:var(--brand-dark); }

    /* Info panel */
    .info-list li { font-size:13px; color:#475569; padding:7px 0; border-bottom:1px solid var(--border);
                    display:flex; align-items:flex-start; gap:8px; }
    .info-list li:last-child { border:none; }
    .info-list .badge-tag { display:inline-block; padding:2px 7px; border-radius:5px;
                             font-size:11px; font-weight:700; white-space:nowrap; }
    .tag-ad  { background:#dbeafe; color:#1d4ed8; }
    .tag-ld  { background:#fef9c3; color:#a16207; }
    .tag-dfr { background:#fce7f3; color:#9d174d; }

    /* Photo upload preview */
    .photo-upload { border:2px dashed var(--border); border-radius:10px; padding:18px;
                    text-align:center; cursor:pointer; transition:border-color .2s; position:relative; }
    .photo-upload:hover { border-color:var(--brand); }
    .photo-upload input[type=file] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%; }
    .photo-upload i { font-size:28px; color:#cbd5e1; }
    .photo-upload p { margin:6px 0 0; font-size:12.5px; color:var(--muted); }
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <div class="content-header pb-0">
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-user-plus mr-2" style="color:#008785;"></i>Add New User
            </h4>
            <small class="text-muted">Create a new system user account</small>
          </div>
          <a href="viewUsers.php" style="background:#f1f5f9; color:#475569; border:1px solid var(--border);
             border-radius:8px; padding:7px 16px; font-size:13px; font-weight:600; text-decoration:none;
             display:inline-flex; align-items:center; gap:6px;">
            <i class="fas fa-arrow-left"></i> View All Users
          </a>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
        <div class="split-layout">

          <!-- LEFT: Form -->
          <div class="pro-card">
            <div class="card-head">
              <h3><i class="fas fa-user-edit mr-2"></i>User Registration Form</h3>
              <p>Fill in all required fields to create a new user account</p>
            </div>
            <div class="card-body-p">

              <?php if (!empty($successmsg)): ?>
                <div class="alert-modern alert-success-m">
                  <i class="fas fa-check-circle fa-lg"></i><span><?= $successmsg ?></span>
                </div>
              <?php endif; ?>
              <?php if (!empty($errormsg)): ?>
                <div class="alert-modern alert-danger-m">
                  <i class="fas fa-exclamation-circle fa-lg"></i><span><?= htmlspecialchars($errormsg) ?></span>
                </div>
              <?php endif; ?>

              <form method="POST" action="account.php" enctype="multipart/form-data" id="userForm">

                <!-- Personal Info -->
                <div class="form-section-label"><i class="fas fa-id-card"></i>Personal Information</div>

                <div class="form-row-2">
                  <div class="fgroup">
                    <label for="firstname">First Name <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="firstname" name="firstname" placeholder="Enter first name" required>
                  </div>
                  <div class="fgroup">
                    <label for="lastname">Last Name <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="lastname" name="lastname" placeholder="Enter last name" required>
                  </div>
                </div>

                <div class="form-row-2">
                  <div class="fgroup">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender">
                      <option value="male">Male</option>
                      <option value="female">Female</option>
                    </select>
                  </div>
                  <div class="fgroup">
                    <label for="phone">Phone Number</label>
                    <div class="input-icon-wrap">
                      <i class="fas fa-phone"></i>
                      <input type="text" id="phone" name="phone" placeholder="0911-234-567">
                    </div>
                  </div>
                </div>

                <div class="fgroup">
                  <label for="email">Email Address <span style="color:#ef4444;">*</span></label>
                  <div class="input-icon-wrap">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="user@example.com" required>
                  </div>
                </div>

                <!-- Profile Photo -->
                <div class="fgroup">
                  <label>Profile Photo (Optional)</label>
                  <div class="photo-upload">
                    <input type="file" name="images" accept="image/*" onchange="previewPhoto(this)">
                    <i class="fas fa-cloud-upload-alt" id="uploadIcon"></i>
                    <p id="uploadLabel">Click to upload or drag & drop a photo</p>
                  </div>
                </div>

                <!-- Credentials -->
                <div class="form-section-label"><i class="fas fa-lock"></i>Account Credentials</div>

                <div class="form-row-2">
                  <div class="fgroup">
                    <label for="password">Password <span style="color:#ef4444;">*</span></label>
                    <div class="input-icon-wrap">
                      <i class="fas fa-key"></i>
                      <input type="password" id="password" name="password" placeholder="Min. 6 characters" required>
                    </div>
                  </div>
                  <div class="fgroup">
                    <label for="cpassword">Confirm Password <span style="color:#ef4444;">*</span></label>
                    <div class="input-icon-wrap">
                      <i class="fas fa-key"></i>
                      <input type="password" id="cpassword" name="cpassword" placeholder="Repeat password" required>
                    </div>
                  </div>
                </div>

                <!-- Role & Workplace -->
                <div class="form-section-label"><i class="fas fa-building"></i>Role & Workplace</div>

                <div class="form-row-2">
                  <div class="fgroup">
                    <label for="status">User Role <span style="color:#ef4444;">*</span></label>
                    <select id="status" name="status">
                      <option value="admin">Admin</option>
                      <option value="user" selected>Expert</option>
                      <option value="director">Director</option>
                      <option value="sector">Sector</option>
                      <option value="commission">Commission</option>
                    </select>
                  </div>
                  <div class="fgroup">
                    <label for="workplace">Workplace <span style="color:#ef4444;">*</span></label>
                    <select id="workplace" name="workplace">
                      <option value="Head Office">Head Office</option>
                      <?php foreach ($subcities as $sc): ?>
                        <option value="<?= $sc['id'] ?>"><?= htmlspecialchars($sc['subcityname']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>

                <!-- Module Access -->
                <div class="form-section-label"><i class="fas fa-puzzle-piece"></i>Module Access Permissions</div>

                <div class="module-checks">
                  <label class="check-item">
                    <input type="checkbox" name="ad" id="ad">
                    <div>
                      <div class="check-label"><span class="badge-tag tag-ad">AD</span> Agriculture Development</div>
                      <div class="check-desc">Access to AD module reports and data management</div>
                    </div>
                  </label>
                  <label class="check-item">
                    <input type="checkbox" name="ld" id="ld">
                    <div>
                      <div class="check-label"><span class="badge-tag tag-ld">LD</span> Livestock Development</div>
                      <div class="check-desc">Access to LD module reports and data management</div>
                    </div>
                  </label>
                  <label class="check-item">
                    <input type="checkbox" name="dfr" id="dfr">
                    <div>
                      <div class="check-label"><span class="badge-tag tag-dfr">DFR</span> Displaced Farmer Rehabilitation</div>
                      <div class="check-desc">Access to DFR module reports and data management</div>
                    </div>
                  </label>
                </div>

                <button type="submit" name="submit" class="btn-submit">
                  <i class="fas fa-user-plus"></i> Create User Account
                </button>

              </form>
            </div>
          </div>

          <!-- RIGHT: Info panel -->
          <div style="display:flex; flex-direction:column; gap:16px;">

            <!-- Role Reference -->
            <div class="pro-card">
              <div class="card-head">
                <h3><i class="fas fa-shield-alt mr-2"></i>Role Reference</h3>
                <p>Permission levels explained</p>
              </div>
              <div class="card-body-p" style="padding:18px;">
                <ul class="info-list" style="list-style:none; padding:0; margin:0;">
                  <li>
                    <i class="fas fa-crown" style="color:#f59e0b; margin-top:2px;"></i>
                    <div><strong>Admin</strong> — Full system access, manages all users and settings</div>
                  </li>
                  <li>
                    <i class="fas fa-user-tie" style="color:#6366f1; margin-top:2px;"></i>
                    <div><strong>Director</strong> — Oversees reports and approves submissions</div>
                  </li>
                  <li>
                    <i class="fas fa-user" style="color:#0284c7; margin-top:2px;"></i>
                    <div><strong>Expert</strong> — Day-to-day data entry and reporting</div>
                  </li>
                  <li>
                    <i class="fas fa-building" style="color:#10b981; margin-top:2px;"></i>
                    <div><strong>Sector</strong> — Sector-level reporting and oversight</div>
                  </li>
                  <li>
                    <i class="fas fa-gavel" style="color:#ef4444; margin-top:2px;"></i>
                    <div><strong>Commission</strong> — Read-only oversight across all modules</div>
                  </li>
                </ul>
              </div>
            </div>

            <!-- Module Reference -->
            <div class="pro-card">
              <div class="card-head">
                <h3><i class="fas fa-puzzle-piece mr-2"></i>Module Reference</h3>
                <p>What each access module covers</p>
              </div>
              <div class="card-body-p" style="padding:18px;">
                <ul class="info-list" style="list-style:none; padding:0; margin:0;">
                  <li>
                    <span class="badge-tag tag-ad" style="margin-top:2px;">AD</span>
                    <div><strong>Agriculture Development</strong> — Crop production, inputs, and extension services</div>
                  </li>
                  <li>
                    <span class="badge-tag tag-ld" style="margin-top:2px;">LD</span>
                    <div><strong>Livestock Development</strong> — Animal population, health, and productivity</div>
                  </li>
                  <li>
                    <span class="badge-tag tag-dfr" style="margin-top:2px;">DFR</span>
                    <div><strong>Displaced Farmer Rehabilitation</strong> — Resettlement and support programs</div>
                  </li>
                </ul>
              </div>
            </div>

            <!-- Quick tip -->
            <div style="background:linear-gradient(135deg,#e6f6f5,#c7eeec); border-radius:12px; padding:16px; border:1px solid #b0e0de;">
              <div style="font-size:12px; font-weight:800; color:#006866; text-transform:uppercase; letter-spacing:.5px; margin-bottom:8px;">
                <i class="fas fa-lightbulb mr-1"></i>Quick Tip
              </div>
              <div style="font-size:12.5px; color:#005a58; line-height:1.7;">
                A unique User ID (UID00X) is auto-generated on creation.
                Grant only the minimum modules needed for each user's role.
              </div>
            </div>

          </div><!-- /.right column -->

        </div><!-- /.split-layout -->
      </div>
    </div>
  </div>

  <?php include("includes/footer.php"); ?>
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script>
// Password match indicator
document.getElementById('cpassword').addEventListener('input', function() {
  var p = document.getElementById('password').value;
  this.style.borderColor = (this.value === p && p.length > 0) ? '#008785' : '#ef4444';
});

// Photo upload label
function previewPhoto(input) {
  if (input.files && input.files[0]) {
    document.getElementById('uploadLabel').textContent = input.files[0].name;
    document.getElementById('uploadIcon').className = 'fas fa-check-circle';
    document.getElementById('uploadIcon').style.color = '#008785';
  }
}
</script>
</body>
</html>
