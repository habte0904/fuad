<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'];
if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

$farmerID = (int)$_GET['cid'];

// Fetch Farmer Details
$f_query = mysqli_query($con, "
    SELECT f.*, w.woredaname 
    FROM farmersdb f 
    LEFT JOIN woreda w ON f.woreda_id = w.id 
    WHERE f.id = '$farmerID'
");
$farmer = mysqli_fetch_assoc($f_query);

// Fetch Printing User
$u_query = mysqli_query($con, "SELECT firstname, lastname, phone FROM users WHERE id = '$uid'");
$user = mysqli_fetch_assoc($u_query);

// Fetch System Settings
$s_query = mysqli_query($con, "SELECT * FROM settings LIMIT 1");
$settings = mysqli_fetch_assoc($s_query);

// Fetch Family
$family_q = mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE farmers_id='$farmerID'");

// Fetch Land
$land_q = mysqli_query($con, "SELECT * FROM farmerlandpossessiondb WHERE farmer_id='$farmerID'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Print Farmer Data | <?php echo htmlspecialchars($farmer['fullname'] ?? 'Farmer'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <style>
    :root {
      --text-main: #1e293b;
      --text-muted: #475569;
      --border: #cbd5e1;
    }
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      color: var(--text-main);
      margin: 0;
      padding: 0;
      background: #f8fafc;
    }
    .print-container {
      max-width: 1000px;
      margin: 20px auto;
      background: white;
      padding: 40px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      border-radius: 8px;
    }
    
    /* Header Section */
    .print-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 2px solid var(--text-main);
      padding-bottom: 20px;
      margin-bottom: 30px;
    }
    .header-logo {
      max-height: 80px;
    }
    .header-title {
      text-align: center;
      flex: 1;
    }
    .header-title h2 { margin: 0; font-size: 24px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }
    .header-title p { margin: 5px 0 0; font-size: 14px; color: var(--text-muted); }
    
    /* Info Row */
    .info-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 30px;
      font-size: 14px;
      line-height: 1.6;
    }
    .info-col {
      width: 30%;
    }
    .info-col h4 {
      font-size: 12px;
      text-transform: uppercase;
      color: var(--text-muted);
      border-bottom: 1px solid var(--border);
      padding-bottom: 5px;
      margin-bottom: 10px;
      margin-top: 0;
    }
    
    /* Tables */
    .section-title {
      font-size: 16px;
      font-weight: 700;
      margin: 30px 0 15px;
      padding-bottom: 5px;
      border-bottom: 2px solid #e2e8f0;
      text-transform: uppercase;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 30px;
      font-size: 13px;
    }
    th, td {
      border: 1px solid var(--border);
      padding: 10px 12px;
      text-align: left;
    }
    th {
      background-color: #f1f5f9;
      font-weight: 700;
      color: var(--text-muted);
    }
    .table-2col th {
      width: 35%;
      background-color: #f8fafc;
    }
    
    /* Print Specific Styles */
    @media print {
      body { background: white; }
      .print-container {
        margin: 0;
        padding: 0;
        box-shadow: none;
        max-width: 100%;
      }
      .no-print { display: none !important; }
    }
    
    .btn-print {
      display: inline-block;
      background: #008785;
      color: white;
      text-decoration: none;
      padding: 10px 20px;
      border-radius: 6px;
      font-weight: 600;
      margin-bottom: 20px;
      cursor: pointer;
      border: none;
      font-family: inherit;
      font-size: 14px;
    }
  </style>
</head>
<body>

<div class="print-container">
  
  <div class="no-print" style="text-align:right;">
    <button onclick="window.print()" class="btn-print">Print Document</button>
  </div>

  <div class="print-header">
    <div style="width: 150px;">
      <?php if (!empty($settings['logo'])): ?>
        <img src="<?php echo $settings['logo']; ?>" alt="Logo" class="header-logo">
      <?php endif; ?>
    </div>
    <div class="header-title">
      <h2>Farmer Information Profile</h2>
      <p><?php echo htmlspecialchars($settings['system_fullname'] ?? 'Farmer Management System'); ?></p>
    </div>
    <div style="width: 150px; text-align:right;">
      <img src="https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=<?php echo urlencode($farmer['reg_code_no']); ?>" alt="QR Code">
    </div>
  </div>

  <div class="info-row">
    <div class="info-col">
      <h4>Household Farmer</h4>
      <strong>Name:</strong> <?php echo htmlspecialchars($farmer['fullname']); ?><br>
      <strong>Gender:</strong> <?php echo htmlspecialchars($farmer['gender']); ?><br>
      <strong>Age:</strong> <?php 
        $age = (!empty($farmer['birth_date']) && $farmer['birth_date'] != '0000-00-00') ? (date('Y') - date('Y', strtotime($farmer['birth_date']))) : '-';
        echo $age;
      ?><br>
      <strong>Woreda:</strong> <?php echo htmlspecialchars($farmer['woredaname'] ?? '-'); ?>
    </div>
    <div class="info-col">
      <h4>Registration</h4>
      <strong>Reg Code:</strong> <?php echo htmlspecialchars($farmer['reg_code_no']); ?><br>
      <strong>Date Registered:</strong> <?php echo date('M d, Y', strtotime($farmer['created_at'] ?? 'now')); ?>
    </div>
    <div class="info-col">
      <h4>Generated By</h4>
      <strong>Name:</strong> <?php echo htmlspecialchars(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? '')); ?><br>
      <strong>Phone:</strong> <?php echo htmlspecialchars($user['phone'] ?? '-'); ?><br>
      <strong>Date:</strong> <?php echo date('l, F j, Y'); ?>
    </div>
  </div>

  <div class="section-title">Detailed Profile Information</div>
  <table class="table-2col">
    <tbody>
      <tr>
        <th>Nation / Ethnicity</th>
        <td><?php echo htmlspecialchars($farmer['nation']); ?></td>
        <th>Education Level</th>
        <td><?php echo htmlspecialchars($farmer['education_level']); ?></td>
      </tr>
      <tr>
        <th>Previous Address</th>
        <td>
          Subcity: <?php echo htmlspecialchars($farmer['p_subcity']); ?><br>
          Woreda: <?php echo htmlspecialchars($farmer['p_woreda']); ?><br>
          Seferi: <?php echo htmlspecialchars($farmer['p_seferi']); ?><br>
          Special Place: <?php echo htmlspecialchars($farmer['p_special_place']); ?><br>
          Phone: <?php echo htmlspecialchars($farmer['p_phone_no']); ?>
        </td>
        <th>Current Address</th>
        <td>
          Subcity: <?php echo htmlspecialchars($farmer['c_subcity']); ?><br>
          Woreda: <?php echo htmlspecialchars($farmer['c_woreda']); ?><br>
          Seferi: <?php echo htmlspecialchars($farmer['c_seferi']); ?><br>
          Special Place: <?php echo htmlspecialchars($farmer['c_special_place']); ?><br>
          Phone: <?php echo htmlspecialchars($farmer['c_phone_no']); ?>
        </td>
      </tr>
      <tr>
        <th>Work Status</th>
        <td colspan="3">
          <strong>Able To Work:</strong> <?php echo htmlspecialchars($farmer['able_to_work']); ?> | 
          <strong>Have Work:</strong> <?php echo htmlspecialchars($farmer['have_work']); ?> <br>
          <strong>Current Job:</strong> <?php echo htmlspecialchars($farmer['job_current_status']); ?> | 
          <strong>Work Type:</strong> <?php echo htmlspecialchars($farmer['work_type']); ?>
        </td>
      </tr>
      <tr>
        <th>Disability Status</th>
        <td colspan="3">
          <strong>Disability:</strong> <?php echo htmlspecialchars($farmer['disability']); ?> | 
          <strong>Damage Type:</strong> <?php echo htmlspecialchars($farmer['type_of_damage']); ?>
        </td>
      </tr>
    </tbody>
  </table>

  <div class="section-title">Taken Land Possession Records (<?php echo mysqli_num_rows($land_q); ?>)</div>
  <?php if (mysqli_num_rows($land_q) > 0): ?>
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Year & Date</th>
        <th>Project Name</th>
        <th>Land Area (m²)</th>
        <th>Land Type</th>
        <th>Compensation</th>
        <th>Substitute</th>
      </tr>
    </thead>
    <tbody>
      <?php $n=1; while($row = mysqli_fetch_assoc($land_q)): ?>
      <tr>
        <td><?php echo $n++; ?></td>
        <td><?php echo htmlspecialchars($row['year_date']); ?></td>
        <td><?php echo htmlspecialchars($row['project_name_launched']); ?></td>
        <td><?php echo htmlspecialchars($row['land_area']); ?></td>
        <td><?php echo htmlspecialchars($row['taken_land_type']); ?></td>
        <td><?php echo htmlspecialchars($row['compensation_status']); ?></td>
        <td><?php echo htmlspecialchars($row['substitute_status']); ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
  <?php else: ?>
  <p style="font-size:14px; color:var(--text-muted); font-style:italic;">No land possession records found for this farmer.</p>
  <?php endif; ?>

  <div class="section-title">Household Family Members (<?php echo mysqli_num_rows($family_q); ?>)</div>
  <?php if (mysqli_num_rows($family_q) > 0): ?>
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Fullname</th>
        <th>Relationship</th>
        <th>Gender</th>
        <th>Age</th>
        <th>Education</th>
        <th>Disability</th>
        <th>Have Work</th>
      </tr>
    </thead>
    <tbody>
      <?php $n=1; while($row = mysqli_fetch_assoc($family_q)): ?>
      <tr>
        <td><?php echo $n++; ?></td>
        <td><strong><?php echo htmlspecialchars($row['fullname']); ?></strong></td>
        <td><?php echo htmlspecialchars($row['relationship']); ?></td>
        <td><?php echo htmlspecialchars($row['gender']); ?></td>
        <td>
          <?php 
            echo (!empty($row['birth_date']) && $row['birth_date'] != '0000-00-00') ? (date('Y') - date('Y', strtotime($row['birth_date']))) : '-';
          ?>
        </td>
        <td><?php echo htmlspecialchars($row['education_level']); ?></td>
        <td><?php echo htmlspecialchars($row['disabilities']); ?></td>
        <td><?php echo htmlspecialchars($row['have_work']); ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
  <?php else: ?>
  <p style="font-size:14px; color:var(--text-muted); font-style:italic;">No family members found for this farmer.</p>
  <?php endif; ?>

  <div style="margin-top: 50px; text-align: center; color: var(--text-muted); font-size: 12px; border-top: 1px solid var(--border); padding-top: 20px;">
    <p>This document is automatically generated from the FUA System.</p>
  </div>

</div>

<script>
  // Automatically trigger print dialog on page load
  window.onload = function() {
    setTimeout(function() {
      window.print();
    }, 500);
  };
</script>

</body>
</html>
