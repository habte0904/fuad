<?php
session_start();
error_reporting(0);
include("database/includes/config.php");

// Helper to resolve beneficiary/owner details
function getBeneficiaryDetails($con, $row) {
    $farmers_id = $row['member_id'];
    $status     = $row['registered_status'];
    $structure  = $row['structure'];
    $fullname = ""; $gender = ""; $block = ""; $phone = ""; $birthDate = "";

    if ($structure == "በግል") {
        if ($status == "አርሶ አደር") {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM farmersdb WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $birthDate = $w['birth_date'] ?? ''; $block = $w['c_seferi'] ?? ''; $phone = $w['c_phone_no'] ?? '';
        } elseif ($status == "የአርሶ አደር ቤተሰብ") {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM farmerfamilydb WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $block = "--"; $birthDate = $w['birth_date'] ?? ''; $phone = "--";
        } else {
            $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_userinformation WHERE reg_code_no = '$farmers_id'"));
            $fullname = $w['fullname'] ?? ''; $gender = $w['gender'] ?? ''; $block = $w['blocks'] ?? ''; $birthDate = $w['birth_date'] ?? ''; $phone = $w['phone'] ?? '';
        }
    } elseif ($structure == "በተቋም") {
        $sw = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_institution WHERE code = '$farmers_id'"));
        $fullname = $sw['institution_name'] ?? ''; $gender = "--"; $birthDate = "--"; $block = $sw['blocks'] ?? ''; $phone = $sw['phones'] ?? '';
    } else {
        $sw = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_association WHERE id = '$farmers_id'"));
        $fullname = $sw['association_name'] ?? ''; $gender = "--"; $birthDate = $sw['association_year'] ?? ''; $block = $sw['work_zone'] ?? ''; $phone = $sw['work_phone'] ?? '';
    }

    return [
        'fullname' => $fullname ?: ($row['member_id'] ?: 'ያልተገለጸ'),
        'gender'   => $gender ?: '-',
        'block'    => $block ?: '-',
        'phone'    => $phone ?: '-'
    ];
}

$id   = intval($_GET['id'] ?? 0);
$code = mysqli_real_escape_string($con, trim($_GET['code'] ?? ''));

$where = "1=0";
if ($id > 0) {
    $where = "t.id = '$id'";
} elseif (!empty($code)) {
    $where = "(t.dfnumber = '$code' OR t.code = '$code')";
}

$query = mysqli_query($con, "
    SELECT t.*, u.workplace, w.woredaname, s.subcityname 
    FROM l_certificate_dog_registration t 
    JOIN users u ON t.users_id = u.id 
    LEFT JOIN woreda w ON u.woreda_id = w.id 
    LEFT JOIN subcity s ON u.workplace = s.id 
    WHERE $where 
    LIMIT 1
");

$found = ($query && mysqli_num_rows($query) > 0);
$row   = $found ? mysqli_fetch_assoc($query) : null;
$b     = $found ? getBeneficiaryDetails($con, $row) : null;

$dogCode = $found ? (!empty($row['dfnumber']) ? $row['dfnumber'] : ($row['code'] ?: 'DG-'.str_pad($row['id'], 5, '0', STR_PAD_LEFT))) : ($code ?: 'N/A');
?>
<!DOCTYPE html>
<html lang="am">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <title>የውሻ ምዝገባ ማረጋገጫ (Dog ID Verification) - <?= htmlspecialchars($dogCode) ?></title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/plugins/fontawesome-free/css/all.min.css">

  <style>
    :root {
      --primary: #008785;
      --primary-dark: #005a58;
      --primary-light: #e6f6f5;
      --success: #10b981;
      --success-light: #ecfdf5;
      --bg: #0f172a;
      --surface: #ffffff;
      --border: #e2e8f0;
      --text: #0f172a;
      --text-muted: #64748b;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Plus Jakarta Sans', 'Noto Sans Ethiopic', sans-serif;
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      color: var(--text);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 16px 12px 30px;
    }

    .verify-container {
      width: 100%;
      max-width: 520px;
      margin: 0 auto;
    }

    /* Top Official Brand */
    .official-header {
      text-align: center;
      color: #ffffff;
      margin-bottom: 16px;
      padding: 6px 10px;
    }
    .official-logo {
      width: 52px;
      height: 52px;
      border-radius: 14px;
      background: rgba(255, 255, 255, 0.12);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.2);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 26px;
      color: #ffffff;
      margin-bottom: 8px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.25);
    }
    .official-title {
      font-size: 13.5px;
      font-weight: 800;
      letter-spacing: 0.3px;
      line-height: 1.4;
      color: #f8fafc;
    }
    .official-subtitle {
      font-size: 11px;
      opacity: 0.8;
      margin-top: 2px;
      color: #94a3b8;
    }

    /* Main Card */
    .card-verify {
      background: var(--surface);
      border-radius: 20px;
      box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.4), 0 0 0 1px rgba(255, 255, 255, 0.1);
      overflow: hidden;
      margin-bottom: 18px;
    }

    /* Status Bar */
    .status-banner {
      padding: 14px 18px;
      display: flex;
      align-items: center;
      gap: 12px;
      border-bottom: 1px solid var(--border);
    }
    .status-banner.valid {
      background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
      color: #065f46;
    }
    .status-banner.invalid {
      background: #fef2f2;
      color: #991b1b;
    }
    .status-icon-circle {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: #10b981;
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
      flex-shrink: 0;
      box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
      animation: pulseGreen 2s infinite;
    }
    @keyframes pulseGreen {
      0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
      70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
      100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    .status-text h4 {
      font-size: 14px;
      font-weight: 800;
      margin: 0;
      line-height: 1.2;
    }
    .status-text p {
      font-size: 11px;
      margin: 2px 0 0;
      opacity: 0.9;
    }

    /* Dog Identity Hero */
    .dog-hero {
      padding: 20px 20px 16px;
      text-align: center;
      background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
      border-bottom: 1px solid var(--border);
    }
    .dog-avatar-box {
      width: 72px;
      height: 72px;
      border-radius: 22px;
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      color: #ffffff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 34px;
      margin-bottom: 10px;
      box-shadow: 0 10px 20px rgba(0, 135, 133, 0.28);
    }
    .dog-hero-name {
      font-size: 24px;
      font-weight: 800;
      color: #0f172a;
      letter-spacing: -0.02em;
      margin-bottom: 6px;
    }
    .dog-code-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: #f0fdfa;
      border: 1.5px solid #008785;
      color: #008785;
      font-size: 15px;
      font-weight: 800;
      padding: 4px 14px;
      border-radius: 8px;
      letter-spacing: 1px;
      font-family: monospace, sans-serif;
    }

    /* Section Cards */
    .section-wrap {
      padding: 16px 18px;
      border-bottom: 1px solid var(--border);
    }
    .section-wrap:last-child {
      border-bottom: none;
    }
    .section-title {
      font-size: 12px;
      font-weight: 800;
      color: #008785;
      text-transform: uppercase;
      letter-spacing: 0.6px;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 7px;
    }

    /* Detail Grid Rows */
    .info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }
    @media (max-width: 420px) {
      .info-grid {
        grid-template-columns: 1fr;
      }
    }

    .info-cell {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 10px 12px;
    }
    .info-cell.full {
      grid-column: 1 / -1;
    }
    .info-cell-lbl {
      font-size: 11px;
      color: #64748b;
      font-weight: 600;
      margin-bottom: 3px;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .info-cell-val {
      font-size: 13.5px;
      color: #0f172a;
      font-weight: 700;
      word-break: break-word;
    }

    /* Contact Action Buttons */
    .action-row {
      display: flex;
      gap: 10px;
      margin-top: 14px;
    }
    .btn-call {
      flex: 1;
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      color: #ffffff;
      padding: 12px 14px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 13.5px;
      text-decoration: none !important;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
      transition: all 0.2s ease;
    }
    .btn-call:hover {
      color: #ffffff;
      transform: translateY(-1px);
      box-shadow: 0 6px 16px rgba(16, 185, 129, 0.45);
    }
    .btn-sms {
      background: #f1f5f9;
      color: #334155;
      padding: 12px 16px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 13.5px;
      text-decoration: none !important;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      border: 1px solid #cbd5e1;
    }

    /* Digital Seal / Watermark */
    .seal-footer {
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
      padding: 14px 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      font-size: 10.5px;
      color: #64748b;
    }
    .seal-stamp {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      font-weight: 800;
      color: #008785;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border: 1px dashed #008785;
      padding: 4px 8px;
      border-radius: 6px;
    }

    .footer-note {
      text-align: center;
      color: #94a3b8;
      font-size: 11px;
      margin-top: 10px;
    }
  </style>
</head>
<body>

  <div class="verify-container">
    
    <!-- Top Official Header -->
    <div class="official-header">
      <div class="official-logo">
        <i class="fas fa-shield-alt"></i>
      </div>
      <div class="official-title">
        አዲስ አበባ ከተማ አስተዳደር አርሶ አደርና ከተማ ግብርና ልማት ኮሚሽን
      </div>
      <div class="official-subtitle">
        AAFUAMIS &bull; የእንስሳት ጤና እና ውሻ ምዝገባ ኦፊሴላዊ መረጃ
      </div>
    </div>

    <!-- Verification Card -->
    <div class="card-verify">

      <?php if ($found): ?>
        <!-- Valid Record Status Banner -->
        <div class="status-banner valid">
          <div class="status-icon-circle">
            <i class="fas fa-check"></i>
          </div>
          <div class="status-text">
            <h4>የተረጋገጠ ኦፊሴላዊ መዝገብ &bull; VERIFIED</h4>
            <p>በስርዓቱ ውስጥ የተመዘገበ ህጋዊ የውሻ መለያ ታግ</p>
          </div>
        </div>

        <!-- Dog Hero Profile -->
        <div class="dog-hero">
          <div class="dog-avatar-box">
            <i class="fas fa-dog"></i>
          </div>
          <div class="dog-hero-name"><?= htmlspecialchars($row['dname'] ?: 'ያልተገለጸ') ?></div>
          <div class="dog-code-badge">
            <i class="fas fa-tag"></i> <?= htmlspecialchars($dogCode) ?>
          </div>
        </div>

        <!-- 1. Dog Profile Details -->
        <div class="section-wrap">
          <div class="section-title">
            <i class="fas fa-paw"></i> 1. የውሻው መለያ መረጃ (Dog Profile)
          </div>

          <div class="info-grid">
            <div class="info-cell">
              <div class="info-cell-lbl"><i class="fas fa-venus-mars"></i> ጾታ (Gender)</div>
              <div class="info-cell-val"><?= htmlspecialchars($row['gender'] ?: '-') ?></div>
            </div>

            <div class="info-cell">
              <div class="info-cell-lbl"><i class="fas fa-hourglass-half"></i> ዕድሜ (Age)</div>
              <div class="info-cell-val"><?= htmlspecialchars($row['age'] ? ($row['age'] . ' ዓመት') : '-') ?></div>
            </div>

            <div class="info-cell">
              <div class="info-cell-lbl"><i class="fas fa-palette"></i> ቀለም/መልክ (Color)</div>
              <div class="info-cell-val"><?= htmlspecialchars($row['dcolor'] ?: '-') ?></div>
            </div>

            <div class="info-cell">
              <div class="info-cell-lbl"><i class="fas fa-calendar-alt"></i> የምዝገባ ዓ.ም (Year)</div>
              <div class="info-cell-val"><?= htmlspecialchars($row['years'] ?: '-') ?></div>
            </div>

            <div class="info-cell">
              <div class="info-cell-lbl"><i class="fas fa-home"></i> የቤት ውሻ ብዛት</div>
              <div class="info-cell-val"><?= htmlspecialchars($row['domestic_quantity'] ?? '0') ?></div>
            </div>

            <div class="info-cell">
              <div class="info-cell-lbl"><i class="fas fa-road"></i> የመንገድ ውሻ ብዛት</div>
              <div class="info-cell-val"><?= htmlspecialchars($row['outsiders_quantity'] ?? '0') ?></div>
            </div>
          </div>
        </div>

        <!-- 2. Owner Information -->
        <div class="section-wrap">
          <div class="section-title">
            <i class="fas fa-user-shield"></i> 2. የባለቤቱ መረጃ (Owner Information)
          </div>

          <div class="info-grid">
            <div class="info-cell full">
              <div class="info-cell-lbl"><i class="fas fa-user"></i> የባለቤቱ ስም (Owner Full Name)</div>
              <div class="info-cell-val" style="color:var(--primary); font-size:15px;">
                <?= htmlspecialchars($b['fullname'] ?: '-') ?>
              </div>
            </div>

            <div class="info-cell">
              <div class="info-cell-lbl"><i class="fas fa-sitemap"></i> አደረጃጀት (Structure)</div>
              <div class="info-cell-val"><?= htmlspecialchars($row['structure'] ?: '-') ?></div>
            </div>

            <div class="info-cell">
              <div class="info-cell-lbl"><i class="fas fa-phone"></i> ስልክ ቁጥር (Phone)</div>
              <div class="info-cell-val"><?= htmlspecialchars($b['phone'] ?: '-') ?></div>
            </div>

            <div class="info-cell full">
              <div class="info-cell-lbl"><i class="fas fa-map-marker-alt"></i> አድራሻ (Location)</div>
              <div class="info-cell-val">
                ክፍለ ከተማ፡ <?= htmlspecialchars($row['subcityname'] ?: 'N/A') ?> &bull; 
                ወረዳ፡ <?= htmlspecialchars($row['woredaname'] ?: 'N/A') ?>
                <?php if (!empty($b['block']) && $b['block'] !== '--' && $b['block'] !== '-'): ?>
                  &bull; ብሎክ፡ <?= htmlspecialchars($b['block']) ?>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Direct Call Actions if Phone available -->
          <?php if (!empty($b['phone']) && $b['phone'] !== '--' && $b['phone'] !== '-'): ?>
            <div class="action-row">
              <a href="tel:<?= htmlspecialchars($b['phone']) ?>" class="btn-call">
                <i class="fas fa-phone-alt"></i> ለባለቤቱ ደውል (Call Owner)
              </a>
              <a href="sms:<?= htmlspecialchars($b['phone']) ?>" class="btn-sms" title="SMS">
                <i class="fas fa-comment-dots"></i> SMS
              </a>
            </div>
          <?php endif; ?>
        </div>

        <!-- Digital Seal & Timestamp -->
        <div class="seal-footer">
          <div>
            <span class="seal-stamp">
              <i class="fas fa-certificate"></i> ኦፊሴላዊ ማህተም
            </span>
          </div>
          <div style="text-align:right;">
            የተረጋገጠበት ቀን፡ <?= date('Y-m-d H:i') ?><br>
            <span style="opacity:0.7;">AAFUAMIS Digital Registry</span>
          </div>
        </div>

      <?php else: ?>
        <!-- Record Not Found Banner -->
        <div class="status-banner invalid">
          <div class="status-icon-circle" style="background:#ef4444; animation:none;">
            <i class="fas fa-times"></i>
          </div>
          <div class="status-text">
            <h4>ምንም መረጃ አልተገኘም &bull; NOT FOUND</h4>
            <p>የተጠየቀው የውሻ መለያ ኮድ በስርዓቱ ውስጥ አልተመዘገበም</p>
          </div>
        </div>

        <div style="padding:30px 20px; text-align:center;">
          <i class="fas fa-exclamation-triangle fa-3x mb-3" style="color:#f59e0b;"></i>
          <p style="font-size:14px; color:#475569; margin-bottom:10px;">
            መለያ ኮድ፡ <b><?= htmlspecialchars($dogCode) ?></b>
          </p>
          <p style="font-size:12.5px; color:#64748b;">
            እባክዎን ትክክለኛውን ኮድ መቃኘትዎን ወይም በስርዓቱ መመዝገቡን ያረጋግጡ።
          </p>
        </div>
      <?php endif; ?>

    </div>

    <div class="footer-note">
      &copy; <?= date('Y') ?> AAFUAMIS &bull; አዲስ አበባ ከተማ አስተዳደር አርሶ አደርና ከተማ ግብርና ልማት ኮሚሽን
    </div>

  </div>

</body>
</html>
