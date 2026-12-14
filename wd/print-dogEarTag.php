<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
include(__DIR__ . '/../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}

// User Woreda Check
$st_u = mysqli_query($con, "
    SELECT u.userStatus, u.woreda_id, u.wp_check, u.workplace, w.woredaname 
    FROM users u 
    LEFT JOIN woreda w ON w.id = u.woreda_id 
    WHERE u.id = '$uid' LIMIT 1
");
$u_row        = mysqli_fetch_assoc($st_u);
$u_status     = $u_row['userStatus'] ?? '';
$u_woreda_id  = (int)($u_row['woreda_id'] ?? 0);
$u_woredaname = $u_row['woredaname'] ?? '';

// Helper function to resolve beneficiary details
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
    } elseif ($structure == "የማህበር") {
        $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_association WHERE id = '$farmers_id'"));
        $fullname = $w['association_name'] ?? 'ማህበር';
        $phone = $w['work_phone'] ?? ($w['phone'] ?? '--');
    } elseif ($structure == "በተቋም") {
        $w = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM l_institution WHERE code = '$farmers_id'"));
        $fullname = $w['institution_name'] ?? 'ተቋም';
        $phone = $w['phones'] ?? ($w['phone'] ?? '--');
    } else {
        $fullname = $row['orgname'] ?: "ያልተገለጸ";
        $phone = $row['phone'] ?? '--';
    }

    return [
        'fullname' => $fullname ?: 'ያልተገለጸ',
        'gender'   => $gender ?: '--',
        'block'    => $block ?: '--',
        'phone'    => $phone ?: '--'
    ];
}

// Fetch record
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    die("Invalid record ID.");
}

$where_owner = ($u_woreda_id > 0) ? " AND (t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')" : "";

$query = mysqli_query($con, "
    SELECT t.*, u.workplace, w.woredaname, s.subcityname 
    FROM l_certificate_dog_registration t 
    JOIN users u ON t.users_id = u.id 
    LEFT JOIN woreda w ON u.woreda_id = w.id 
    LEFT JOIN subcity s ON u.workplace = s.id 
    WHERE t.id = '$id' $where_owner 
    LIMIT 1
");

if (!$query || mysqli_num_rows($query) === 0) {
    die("Dog record not found or access denied.");
}

$row = mysqli_fetch_assoc($query);
$b   = getBeneficiaryDetails($con, $row);

$dogName   = $row['dname'] ?: 'ያልተገለጸ';
$dogRegId  = !empty($row['code']) ? $row['code'] : ('DG-' . str_pad($row['id'], 5, '0', STR_PAD_LEFT));
$earTagNo  = !empty($row['dfnumber']) ? $row['dfnumber'] : $dogRegId;
$dogCode   = $earTagNo; // backward compatible identifier
$dogGender = $row['gender'] ?: 'N/A';
$dogAge    = $row['age'] ? $row['age'] . " ዓመት" : 'N/A';
$dogColor  = $row['dcolor'] ?: 'N/A';
$ownerName = $b['fullname'] ?: 'N/A';
$ownerPhone= ($b['phone'] && $b['phone'] !== '--') ? $b['phone'] : ($row['orgname'] ?: '--');
$woreda    = $row['woredaname'] ?: ($u_woredaname ?: 'N/A');
$subcity   = $row['subcityname'] ?: 'N/A';
$regDate   = !empty($row['years']) ? $row['years'] : (!empty($row['created_at']) ? substr($row['created_at'], 0, 10) : date('Y-m-d'));
$autoprint = intval($_GET['autoprint'] ?? 0);

// Authority branding
$authorityTitle = "AAFUAMIS • VETERINARY SERVICES";
$authoritySub   = "የአ.አ. ከተማ ግብርና • የእንስሳት ጤና እና ቁጥጥር";

// Retrieve official system logo from settings (same logo as top of left sidebar)
$logoSetting = '';
$st_logo = mysqli_query($con, "SELECT logo FROM settings LIMIT 1");
if ($st_logo && $l_row = mysqli_fetch_assoc($st_logo)) {
    $logoSetting = trim($l_row['logo'] ?? '');
}

$logoPath = '';
if (!empty($logoSetting) && file_exists(__DIR__ . '/../assets/img/uploadimage/' . $logoSetting)) {
    $logoPath = __DIR__ . '/../assets/img/uploadimage/' . $logoSetting;
} elseif (file_exists(__DIR__ . '/../assets/img/uploadimage/image.png')) {
    $logoPath = __DIR__ . '/../assets/img/uploadimage/image.png';
} elseif (file_exists(__DIR__ . '/../assets/img/uploadimage/logo.png')) {
    $logoPath = __DIR__ . '/../assets/img/uploadimage/logo.png';
} elseif (file_exists(__DIR__ . '/../assets/img/uploadimage/logo.jpg')) {
    $logoPath = __DIR__ . '/../assets/img/uploadimage/logo.jpg';
}

$logoBase64 = '';
if (!empty($logoPath) && file_exists($logoPath)) {
    $mime = function_exists('mime_content_type') ? mime_content_type($logoPath) : 'image/png';
    $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
}
$logoSrc = !empty($logoBase64) ? $logoBase64 : (!empty($logoSetting) ? ('../assets/img/uploadimage/' . $logoSetting) : '../assets/img/uploadimage/image.png');

// Initial Design Selection (from URL or default to 'circle')
$initialDesign = $_GET['design'] ?? 'circle';
$validDesigns = ['circle', 'eartag', 'collar', 'idcard', 'safety', 'all'];
if (!in_array($initialDesign, $validDesigns)) {
    $initialDesign = 'circle';
}

// Compute Verification URL for QR code scan
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$clean_host = parse_url("http://" . $host, PHP_URL_HOST);
if ($clean_host === 'localhost' || $clean_host === '127.0.0.1') {
    $lan_ip = gethostbyname(gethostname());
    if (!empty($lan_ip) && $lan_ip !== '127.0.0.1' && filter_var($lan_ip, FILTER_VALIDATE_IP)) {
        $port = parse_url("http://" . $host, PHP_URL_PORT);
        $host = $lan_ip . ($port ? ':' . $port : '');
    }
}
$verifyUrl = $protocol . $host . '/fuad/verify_dog.php?id=' . $id;
$qrText = $verifyUrl;

// Initial Dimensions for selected design
$dimMap = [
    'circle' => ['w' => 85, 'h' => 95],
    'eartag' => ['w' => 70, 'h' => 95],
    'collar' => ['w' => 75, 'h' => 95],
    'idcard' => ['w' => 90, 'h' => 58],
    'safety' => ['w' => 75, 'h' => 95],
    'all'    => ['w' => 210, 'h' => 297]
];
$activeDim = $dimMap[$initialDesign] ?? ['w' => 85, 'h' => 95];
?>
<!DOCTYPE html>
<html lang="am">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>የውሻ መለያ ካርድ እና ታግ (Dog Tag & ID Card) - <?= htmlspecialchars($dogCode) ?></title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800;900&family=Noto+Sans+Ethiopic:wght@500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  
  <!-- Dynamic @page size for card-only printing without A4 page layout -->
  <style id="dynamic_print_page_style">
    @page {
      size: <?= $initialDesign === 'all' ? 'A4 portrait' : ($activeDim['w'] . 'mm ' . $activeDim['h'] . 'mm') ?>;
      margin: <?= $initialDesign === 'all' ? '8mm' : '0' ?>;
    }
  </style>

  <style>
    :root {
      --brand: #008785;
      --brand-dark: #005a58;
      --brand-light: #e6f6f5;
      --brand-accent: #0f766e;
      --text-main: #0f172a;
      --text-muted: #64748b;
      --tag-border: #cbd5e1;
    }
    
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Plus Jakarta Sans', 'Noto Sans Ethiopic', sans-serif;
      background: #0f172a;
      color: var(--text-main);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 24px 15px;
    }

    /* ── Screen Action Bar ─────────────────────────────────────────────────── */
    .screen-action-bar {
      width: 100%;
      max-width: 1080px;
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border: 1px solid rgba(255, 255, 255, 0.15);
      border-radius: 16px;
      padding: 14px 20px;
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      margin-bottom: 22px;
      color: #ffffff;
      box-shadow: 0 10px 35px rgba(0,0,0,0.35);
    }

    .btn-screen {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 9px 18px;
      border-radius: 10px;
      font-weight: 700;
      font-size: 13.5px;
      cursor: pointer;
      text-decoration: none !important;
      border: none;
      transition: all 0.2s ease;
      white-space: nowrap;
    }

    .btn-print-action {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      color: #ffffff;
      box-shadow: 0 4px 14px rgba(16, 185, 129, 0.4);
    }
    .btn-print-action:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 18px rgba(16, 185, 129, 0.55);
      color: #ffffff;
    }

    .btn-download-pdf {
      background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
      color: #ffffff;
      box-shadow: 0 4px 14px rgba(2, 132, 199, 0.4);
    }
    .btn-download-pdf:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 18px rgba(2, 132, 199, 0.55);
      color: #ffffff;
    }

    .btn-download-png {
      background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
      color: #ffffff;
      box-shadow: 0 4px 14px rgba(13, 148, 136, 0.4);
    }
    .btn-download-png:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 18px rgba(13, 148, 136, 0.55);
      color: #ffffff;
    }

    .btn-back-action {
      background: rgba(255, 255, 255, 0.15);
      color: #ffffff;
    }
    .btn-back-action:hover {
      background: rgba(255, 255, 255, 0.25);
      color: #ffffff;
    }

    /* Design Selector Pills */
    .design-selector-bar {
      display: flex;
      background: rgba(15, 23, 42, 0.6);
      padding: 4px;
      border-radius: 12px;
      gap: 4px;
      border: 1px solid rgba(255, 255, 255, 0.12);
      flex-wrap: wrap;
    }
    .design-pill-btn {
      background: transparent;
      border: none;
      color: #94a3b8;
      font-size: 12px;
      font-weight: 700;
      padding: 6px 12px;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .design-pill-btn:hover {
      color: #ffffff;
      background: rgba(255, 255, 255, 0.08);
    }
    .design-pill-btn.active {
      background: #008785;
      color: #ffffff;
      box-shadow: 0 2px 10px rgba(0, 135, 133, 0.5);
    }

    /* ── Printable Area Canvas ─────────────────────────────────────────────── */
    .printable-canvas-area {
      background: transparent;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      width: 100%;
      max-width: 1080px;
    }

    .printable-wrapper {
      display: flex;
      gap: 24px;
      justify-content: center;
      align-items: center;
      flex-wrap: wrap;
      width: 100%;
      padding: 10px 0;
    }

    /* Common Card Tag Properties */
    .card-item-box {
      page-break-inside: avoid;
      transition: transform 0.2s ease;
      position: relative;
    }

    /* ─── TEMPLATE 0: Professional Circular Dog Ear Tag (ክብ ሜዳሊያ የጆሮ ታግ) ─── */
    .big-circle-container {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 4px 0;
    }
    .big-circle-tag-unit {
      display: flex;
      flex-direction: column;
      align-items: center;
      position: relative;
    }
    
    /* Top Mounting Ear Pin Tab / Grommet Lug */
    .big-circle-header-tab {
      width: 58px;
      height: 36px;
      background: linear-gradient(180deg, #94a3b8 0%, #cbd5e1 55%, #64748b 100%);
      border: 2px solid #475569;
      border-bottom: none;
      border-radius: 26px 26px 0 0;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      z-index: 2;
      margin-bottom: -5px;
      box-shadow: 0 -2px 6px rgba(0,0,0,0.15);
    }
    .big-circle-hole {
      width: 20px;
      height: 20px;
      background: #ffffff;
      border: 2.5px solid #334155;
      border-radius: 50%;
      box-shadow: inset 0 2px 4px rgba(0,0,0,0.35);
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
    }
    .big-circle-hole .crosshair-h {
      position: absolute;
      width: 100%;
      height: 1px;
      background: rgba(51, 65, 85, 0.4);
    }
    .big-circle-hole .crosshair-v {
      position: absolute;
      width: 1px;
      height: 100%;
      background: rgba(51, 65, 85, 0.4);
    }
    .big-circle-split-ring {
      position: absolute;
      top: -14px;
      left: 50%;
      transform: translateX(-50%);
      width: 34px;
      height: 34px;
      border: 3.5px solid #64748b;
      border-radius: 50%;
      pointer-events: none;
      box-shadow: 0 2px 6px rgba(0,0,0,0.2);
    }

    /* Single Big Circular Medallion Body */
    .big-circle-medallion {
      width: 320px;
      height: 320px;
      border-radius: 50%;
      background: #ffffff;
      border: 7px solid #cbd5e1;
      box-shadow: 0 16px 40px rgba(0,0,0,0.22), inset 0 0 0 2.5px #008785;
      box-sizing: border-box;
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      background-color: #ffffff;
    }

    /* Curved Text Layer circling the medallion */
    .circle-curved-layer {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
      z-index: 1;
    }
    .curved-char {
      position: absolute;
      top: 50%;
      left: 50%;
      transform-origin: center center;
      display: inline-block;
      white-space: pre;
      user-select: none;
      font-size: 10px;
      font-weight: 800;
      line-height: 1;
    }
    .curved-char.top-char {
      color: #008785;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .curved-char.bottom-char {
      color: #1e293b;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }

    /* Inner Card Content within the Circle */
    .medallion-inner-content {
      position: relative;
      z-index: 4;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      width: 240px;
      text-align: center;
    }

    .medallion-header-row {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      margin-bottom: 3px;
    }
    .medallion-logo-img {
      width: 22px;
      height: 22px;
      object-fit: contain;
      border-radius: 4px;
    }
    .medallion-org-text {
      display: flex;
      flex-direction: column;
      text-align: left;
      line-height: 1.1;
    }
    .medallion-org-title {
      font-size: 9px;
      font-weight: 900;
      color: #008785;
      letter-spacing: 0.4px;
    }
    .medallion-org-sub {
      font-size: 7.5px;
      font-weight: 700;
      color: #64748b;
    }

    .medallion-dog-name {
      font-size: 14.5px;
      font-weight: 900;
      color: #0f172a;
      line-height: 1.2;
      margin-bottom: 2px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 4px;
    }
    .medallion-badges-row {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
      margin-bottom: 6px;
    }
    .medallion-badge {
      font-size: 9.5px;
      font-weight: 800;
      padding: 1.5px 6px;
      border-radius: 5px;
      font-family: monospace, sans-serif;
      line-height: 1.2;
    }
    .medallion-badge.tag-num {
      background: #f0fdfa;
      border: 1px solid #008785;
      color: #005a58;
    }
    .medallion-badge.reg-id {
      background: #f1f5f9;
      border: 1px solid #cbd5e1;
      color: #334155;
    }

    .big-circle-qr-box {
      width: 114px;
      height: 114px;
      background: #ffffff;
      border: 1.5px solid #cbd5e1;
      border-radius: 10px;
      padding: 4px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 3px 10px rgba(0,0,0,0.06);
      margin-bottom: 3px;
    }
    .big-circle-qr-box canvas, .big-circle-qr-box img {
      width: 104px !important;
      height: 104px !important;
      display: block;
    }

    .medallion-scan-prompt {
      font-size: 7.5px;
      font-weight: 800;
      color: #008785;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      margin-bottom: 4px;
    }

    .medallion-owner-line {
      font-size: 10px;
      font-weight: 800;
      color: #1e293b;
      line-height: 1.2;
      margin-bottom: 2px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 220px;
    }
    .medallion-phone-pill {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      padding: 1.5px 8px;
      border-radius: 6px;
      font-size: 9.5px;
      font-weight: 800;
      color: #0f766e;
      margin-bottom: 2px;
    }
    .medallion-meta-line {
      font-size: 8px;
      color: #64748b;
      font-weight: 700;
    }

    /* ─── TEMPLATE 1: Standard Dog Ear Tag (የጆሮ መለያ ታግ) ─── */
    .dog-ear-tag-item {
      width: 240px;
      background: #ffffff;
      border: 2px dashed #008785;
      border-radius: 22px;
      padding: 14px 12px 12px;
      display: flex;
      flex-direction: column;
      align-items: center;
      position: relative;
      box-shadow: 0 15px 35px rgba(0,0,0,0.3);
      background-color: #ffffff;
    }
    .cut-guide-tag {
      position: absolute;
      top: -10px;
      left: 50%;
      transform: translateX(-50%);
      background: #008785;
      color: #ffffff;
      font-size: 8.5px;
      font-weight: 800;
      letter-spacing: 0.5px;
      padding: 2px 10px;
      border-radius: 999px;
      text-transform: uppercase;
      white-space: nowrap;
      box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    .tag-pin-header {
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-top: 2px;
      margin-bottom: 6px;
    }
    .pin-punch-hole {
      width: 22px;
      height: 22px;
      border: 2px dashed #008785;
      border-radius: 50%;
      background: #f8fafc;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      margin-bottom: 3px;
    }
    .pin-punch-hole::after {
      content: '';
      width: 6px;
      height: 6px;
      background: #008785;
      border-radius: 50%;
    }
    .pin-hole-label {
      font-size: 7.5px;
      font-weight: 800;
      color: #64748b;
      letter-spacing: 0.4px;
      text-transform: uppercase;
      margin-bottom: 3px;
    }
    .tag-brand-title {
      font-size: 10px;
      font-weight: 900;
      color: #008785;
      letter-spacing: 0.6px;
      text-transform: uppercase;
      line-height: 1.2;
      display: flex;
      align-items: center;
      gap: 4px;
    }
    .tag-id-badge {
      background: #f0fdfa;
      border: 1.5px solid #008785;
      color: #005a58;
      font-size: 13px;
      font-weight: 900;
      letter-spacing: 0.8px;
      padding: 2px 8px;
      border-radius: 6px;
      margin-top: 3px;
      margin-bottom: 6px;
      text-align: center;
      font-family: monospace, sans-serif;
    }
    .tag-qr-box {
      background: #ffffff;
      padding: 5px;
      border: 1.5px solid #e2e8f0;
      border-radius: 10px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.04);
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 6px;
    }
    .tag-qr-box canvas, .tag-qr-box img {
      display: block;
      width: 125px !important;
      height: 125px !important;
    }
    .tag-minimal-footer {
      width: 100%;
      border-top: 1px solid #f1f5f9;
      padding-top: 6px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 2px;
      text-align: center;
    }
    .tag-dog-name {
      font-size: 12.5px;
      font-weight: 900;
      color: #0f172a;
      line-height: 1.2;
    }
    .tag-dog-sub {
      font-size: 9px;
      color: #64748b;
      font-weight: 700;
    }

    /* ─── TEMPLATE 2: Collar Charm (የአንገት ጌጥ) ─── */
    .dog-collar-charm-item {
      width: 240px;
      background: #ffffff;
      border: 2.5px solid #008785;
      border-radius: 28px;
      padding: 16px 12px 12px;
      display: flex;
      flex-direction: column;
      align-items: center;
      position: relative;
      box-shadow: 0 15px 35px rgba(0,0,0,0.3);
      background-color: #ffffff;
    }
    .collar-ring-hole {
      width: 20px;
      height: 20px;
      border: 2.5px solid #008785;
      border-radius: 50%;
      background: #ffffff;
      margin-top: -6px;
      margin-bottom: 6px;
      box-shadow: inset 0 2px 4px rgba(0,0,0,0.12);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .collar-ring-hole::after {
      content: '';
      width: 6px;
      height: 6px;
      background: #008785;
      border-radius: 50%;
    }
    .collar-header-banner {
      background: linear-gradient(135deg, #008785, #005655);
      color: #ffffff;
      font-size: 8.5px;
      font-weight: 800;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      padding: 3px 10px;
      border-radius: 20px;
      margin-bottom: 5px;
      display: flex;
      align-items: center;
      gap: 4px;
      white-space: nowrap;
    }
    .collar-dog-name {
      font-size: 14.5px;
      font-weight: 900;
      color: #0f172a;
      margin-bottom: 2px;
    }
    .collar-code {
      font-family: monospace;
      font-size: 10.5px;
      font-weight: 800;
      color: #008785;
      background: #e6f6f6;
      padding: 1px 7px;
      border-radius: 4px;
      margin-bottom: 6px;
    }
    .collar-phone-box {
      background: #f0fdf4;
      border: 1px solid #bbf7d0;
      color: #166534;
      font-size: 10.5px;
      font-weight: 800;
      padding: 4px 10px;
      border-radius: 8px;
      margin-top: 6px;
      width: 100%;
      text-align: center;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
    }

    /* ─── TEMPLATE 3: Official Dog ID Card (የውሻ መታወቂያ ካርድ) ─── */
    .dog-id-card-item {
      width: 375px;
      background: #ffffff;
      border: 2px solid #008785;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 15px 35px rgba(0,0,0,0.3);
      display: flex;
      flex-direction: column;
      background-color: #ffffff;
    }
    .idcard-top-bar {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      color: #ffffff;
      padding: 9px 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .idcard-agency-title {
      font-size: 10px;
      font-weight: 900;
      letter-spacing: 0.4px;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .idcard-badge-sub {
      font-size: 7.5px;
      opacity: 0.9;
    }
    .idcard-body-row {
      display: flex;
      padding: 10px 14px;
      gap: 12px;
      align-items: center;
    }
    .idcard-left-info {
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 3px;
      font-size: 10.5px;
      color: #334155;
    }
    .idcard-dog-title {
      font-size: 15px;
      font-weight: 900;
      color: #0f172a;
      line-height: 1.2;
    }
    .idcard-tag-pill {
      display: inline-block;
      background: #e6f6f6;
      color: #008785;
      font-family: monospace;
      font-weight: 800;
      font-size: 11px;
      padding: 1px 6px;
      border-radius: 4px;
      width: fit-content;
      margin-bottom: 2px;
    }
    .idcard-data-line {
      display: flex;
      align-items: center;
      gap: 4px;
      font-size: 10px;
    }
    .idcard-data-label {
      color: #64748b;
      font-weight: 600;
    }
    .idcard-data-val {
      color: #0f172a;
      font-weight: 800;
    }
    .idcard-qr-box {
      width: 96px;
      height: 96px;
      background: #ffffff;
      border: 1.5px solid #cbd5e1;
      border-radius: 8px;
      padding: 3px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .idcard-qr-box canvas, .idcard-qr-box img {
      width: 88px !important;
      height: 88px !important;
    }
    .idcard-bottom-bar {
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
      padding: 5px 14px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 8.5px;
      color: #64748b;
      font-weight: 700;
    }

    /* ─── TEMPLATE 4: Safety Shield (የደህንነት ባጅ) ─── */
    .dog-safety-shield-item {
      width: 245px;
      background: #ffffff;
      border: 3px solid #f59e0b;
      border-radius: 26px;
      padding: 16px 12px 12px;
      display: flex;
      flex-direction: column;
      align-items: center;
      box-shadow: 0 15px 35px rgba(0,0,0,0.3);
      position: relative;
      background-color: #ffffff;
    }
    .safety-top-hole {
      width: 20px;
      height: 20px;
      border: 3px solid #f59e0b;
      border-radius: 50%;
      margin-top: -6px;
      margin-bottom: 6px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .safety-top-hole::after {
      content: '';
      width: 6px;
      height: 6px;
      background: #f59e0b;
      border-radius: 50%;
    }
    .safety-alert-badge {
      background: #fef3c7;
      border: 1.5px solid #f59e0b;
      color: #b45309;
      font-size: 9px;
      font-weight: 900;
      padding: 2px 9px;
      border-radius: 20px;
      margin-bottom: 5px;
      text-transform: uppercase;
      display: flex;
      align-items: center;
      gap: 4px;
    }
    .safety-dog-name {
      font-size: 15px;
      font-weight: 900;
      color: #0f172a;
      margin-bottom: 2px;
    }
    .safety-call-box {
      background: #dc2626;
      color: #ffffff;
      font-size: 11px;
      font-weight: 900;
      padding: 5px 10px;
      border-radius: 8px;
      width: 100%;
      text-align: center;
      margin-top: 6px;
      box-shadow: 0 2px 8px rgba(220, 38, 38, 0.3);
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
    }

    /* Screen Preview Details (Hidden during Print) */
    .screen-details-card {
      width: 100%;
      max-width: 1080px;
      background: #ffffff;
      border-radius: 16px;
      padding: 18px 22px;
      margin-top: 24px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.25);
    }
    .screen-details-title {
      font-size: 13.5px;
      font-weight: 800;
      color: #008785;
      margin-bottom: 8px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .screen-code-block {
      background: #f0fdfa;
      border: 1px solid #99f6e4;
      border-radius: 10px;
      padding: 10px 14px;
      font-family: monospace;
      font-size: 12px;
      color: #008785;
      font-weight: 700;
      word-break: break-all;
    }

    /* ─── DEDICATED PRINT STYLES (EXACT CARD ONLY, NO A4 PAGE) ─────────────── */
    @media print {
      @page {
        margin: 0 !important;
      }

      html, body {
        background: #ffffff !important;
        padding: 0 !important;
        margin: 0 !important;
        color: #000000 !important;
        width: 100% !important;
        height: 100% !important;
        overflow: hidden !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }

      /* Hide all surrounding screen UI completely */
      .screen-action-bar, 
      .screen-details-card,
      .cut-guide-tag,
      .no-print,
      nav,
      header,
      footer {
        display: none !important;
      }

      /* Dedicated print container fills paper exactly */
      .printable-canvas-area,
      #print_canvas_container {
        width: 100% !important;
        height: 100% !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: transparent !important;
        border: none !important;
      }

      .printable-wrapper,
      #cards_render_row {
        width: 100% !important;
        height: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 0 !important;
      }

      /* Hide non-selected cards */
      .card-item-box {
        display: none !important;
        box-shadow: none !important;
        page-break-inside: avoid !important;
        page-break-before: avoid !important;
        page-break-after: avoid !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }

      /* Display ONLY the active card centered on the card-sized print page */
      .card-item-box.print-active-card {
        display: flex !important;
        margin: 0 auto !important;
        box-shadow: none !important;
        page-break-inside: avoid !important;
      }

      /* Print optimization for borders */
      .dog-ear-tag-item {
        border: 1.5px dashed #008785 !important;
      }
      .dog-collar-charm-item {
        border: 2px solid #008785 !important;
      }
      .dog-id-card-item {
        border: 1.5px solid #008785 !important;
      }
      .dog-safety-shield-item {
        border: 2.5px solid #d97706 !important;
      }
      .big-circle-medallion {
        border: 6px solid #cbd5e1 !important;
        box-shadow: none !important;
      }
    }
  </style>
</head>
<body>

  <!-- Screen Action Bar -->
  <div class="screen-action-bar">
    <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
      <a href="L_viewmcertificatedogreg.php" class="btn-screen btn-back-action">
        <i class="fas fa-arrow-left"></i> ወደ ዝርዝር ተመለስ (Back)
      </a>
      
      <!-- Design Filter Switcher -->
      <div class="design-selector-bar">
        <button type="button" class="design-pill-btn <?= $initialDesign === 'circle' ? 'active' : '' ?>" data-view="circle" onclick="switchPrintView('circle')">
          <i class="fas fa-circle-notch"></i> ክብ ሜዳሊያ (Circle)
        </button>
        <button type="button" class="design-pill-btn <?= $initialDesign === 'eartag' ? 'active' : '' ?>" data-view="eartag" onclick="switchPrintView('eartag')">
          <i class="fas fa-tag"></i> የጆሮ ታግ (Ear)
        </button>
        <button type="button" class="design-pill-btn <?= $initialDesign === 'collar' ? 'active' : '' ?>" data-view="collar" onclick="switchPrintView('collar')">
          <i class="fas fa-award"></i> የአንገት ጌጥ (Charm)
        </button>
        <button type="button" class="design-pill-btn <?= $initialDesign === 'idcard' ? 'active' : '' ?>" data-view="idcard" onclick="switchPrintView('idcard')">
          <i class="fas fa-id-card"></i> መታወቂያ (ID Card)
        </button>
        <button type="button" class="design-pill-btn <?= $initialDesign === 'safety' ? 'active' : '' ?>" data-view="safety" onclick="switchPrintView('safety')">
          <i class="fas fa-shield-alt"></i> ደህንነት (Safety)
        </button>
        <button type="button" class="design-pill-btn <?= $initialDesign === 'all' ? 'active' : '' ?>" data-view="all" onclick="switchPrintView('all')">
          <i class="fas fa-th-large"></i> ሁሉም (All)
        </button>
      </div>
    </div>

    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
      <!-- Download PDF Action (Dedicated Card Dimensions, No A4 Margin) -->
      <button onclick="downloadCardAsPdf()" id="btn_screen_download_pdf" class="btn-screen btn-download-pdf">
        <i class="fas fa-file-pdf"></i> PDF አውርድ (Download PDF)
      </button>

      <!-- Download PNG Action -->
      <button onclick="downloadActivePrintCanvas()" id="btn_screen_download_png" class="btn-screen btn-download-png">
        <i class="fas fa-file-image"></i> PNG አውርድ
      </button>

      <!-- Print Action (Card Only, Custom Dimensions) -->
      <button onclick="window.print()" class="btn-screen btn-print-action">
        <i class="fas fa-print"></i> ታጉን አትም (Print Ear Tag)
      </button>
    </div>
  </div>

  <!-- Dedicated Printable Canvas Area -->
  <div class="printable-canvas-area" id="print_canvas_container">
    <div class="printable-wrapper" id="cards_render_row">

      <!-- ── CARD 0: Professional Circular Dog Ear Tag with Attachment Tab ── -->
      <div class="card-item-box card-box-circle <?= in_array($initialDesign, ['circle', 'all']) ? 'print-active-card' : '' ?>" id="card_circle_1">
        <div class="big-circle-container">
          <div class="big-circle-tag-unit">
            
            <!-- Protruding Top Header Tab & Ear Pin Hole with Keyring -->
            <div class="big-circle-header-tab">
              <div class="big-circle-split-ring"></div>
              <div class="big-circle-hole" title="ለጆሮ ክሊፕ / ቀለበት መበሻ (Ear Pin / Ring Hole)">
                <div class="crosshair-h"></div>
                <div class="crosshair-v"></div>
              </div>
            </div>

            <!-- Single Big Circular Medallion Body -->
            <div class="big-circle-medallion">
              
              <!-- Circular Curved Header & Footer Text Layer (Around the QR) -->
              <div class="circle-curved-layer" id="print_circle_curved_layer"></div>

              <!-- Inner Card Content -->
              <div class="medallion-inner-content">
                
                <!-- Authority Header & Logo -->
                <div class="medallion-header-row">
                  <?php if (!empty($logoSrc)): ?>
                    <img src="<?= $logoSrc ?>" alt="Logo" class="medallion-logo-img">
                  <?php endif; ?>
                  <div class="medallion-org-text">
                    <span class="medallion-org-title">የአ.አ. ከተማ ግብርና • የእንስሳት ጤና</span>
                    <span class="medallion-org-sub">CANINE IDENTIFICATION EAR TAG</span>
                  </div>
                </div>

                <!-- Dog Name & Identification Badges -->
                <div class="medallion-dog-name">
                  <i class="fas fa-dog" style="color:#008785; font-size:13px;"></i> <?= htmlspecialchars($dogName) ?>
                </div>

                <div class="medallion-badges-row">
                  <span class="medallion-badge tag-num" title="የጆሮ ታግ ቁጥር (Ear Tag No)">
                    TAG: <?= htmlspecialchars($earTagNo) ?>
                  </span>
                  <span class="medallion-badge reg-id" title="የምዝገባ ኮድ (Dog Reg ID)">
                    ID: <?= htmlspecialchars($dogRegId) ?>
                  </span>
                </div>

                <!-- Central Scannable QR Code -->
                <div class="big-circle-qr-box" id="qr_print_circle_1"></div>
                <div class="medallion-scan-prompt">
                  <i class="fas fa-qrcode mr-1"></i>ስካን ያድርጉ (Scan to Verify)
                </div>

                <!-- Owner Information & Verification Details -->
                <div class="medallion-owner-line" title="ባለቤት">
                  <i class="fas fa-user-circle mr-1" style="color:#008785;"></i><?= htmlspecialchars($ownerName) ?>
                </div>

                <div class="medallion-phone-pill">
                  <i class="fas fa-phone-alt"></i> <?= htmlspecialchars($ownerPhone) ?>
                </div>

                <div class="medallion-meta-line">
                  <?= htmlspecialchars($subcity) ?> • ወረዳ <?= htmlspecialchars($woreda) ?> &bull; <?= htmlspecialchars($regDate) ?>
                </div>

              </div>

            </div>

          </div>
        </div>
      </div>

      <!-- ── CARD 1: Ear Tag (የጆሮ መለያ ታግ) ── -->
      <div class="card-item-box card-box-eartag <?= in_array($initialDesign, ['eartag', 'all']) ? 'print-active-card' : '' ?>" id="card_eartag_1">
        <div class="dog-ear-tag-item">
          <span class="cut-guide-tag"><i class="fas fa-cut mr-1"></i> መቁረጫ መስመር (Ear Tag)</span>
          <div class="tag-pin-header">
            <div class="pin-punch-hole" title="ለጆሮ ክሊፕ መበሻ"></div>
            <div class="pin-hole-label">ለጆሮ ክሊፕ (Ear Pin)</div>
            <div class="tag-brand-title">
              <?php if (!empty($logoSrc)): ?>
                <img src="<?= $logoSrc ?>" alt="Logo" style="width:16px; height:16px; object-fit:contain; border-radius:3px;">
              <?php endif; ?>
              <span>AAFUAMIS VET</span>
            </div>
            <div class="tag-id-badge">TAG: <?= htmlspecialchars($earTagNo) ?></div>
          </div>
          <div class="tag-qr-box" id="qr_print_eartag_1"></div>
          <div class="tag-minimal-footer">
            <div class="tag-dog-name">🐕 <?= htmlspecialchars($dogName) ?></div>
            <div style="font-size:9.5px; font-weight:800; color:#005a58; margin-top:1px;">
              <i class="fas fa-hashtag"></i> ID: <?= htmlspecialchars($dogRegId) ?>
            </div>
            <div class="tag-dog-sub" style="margin-top:2px;">
              ባለቤት: <?= htmlspecialchars($ownerName) ?>
            </div>
            <div class="tag-dog-sub" style="font-weight:800; color:#0f766e;">
              📞 <?= htmlspecialchars($ownerPhone) ?>
            </div>
            <div class="tag-dog-sub" style="font-size:8px; margin-top:2px;">
              <?= htmlspecialchars($subcity) ?> • ወረዳ <?= htmlspecialchars($woreda) ?> &bull; <?= htmlspecialchars($regDate) ?>
            </div>
          </div>
        </div>
      </div>

      <!-- ── CARD 2: Collar Charm / Pendant (የአንገት ጌጥ) ── -->
      <div class="card-item-box card-box-collar <?= in_array($initialDesign, ['collar', 'all']) ? 'print-active-card' : '' ?>" id="card_collar_1">
        <div class="dog-collar-charm-item">
          <div class="collar-ring-hole" title="ለአንገት ልጓም ቀለበት መበሻ (Collar Ring)"></div>
          <div class="collar-header-banner">
            <?php if (!empty($logoSrc)): ?>
              <img src="<?= $logoSrc ?>" alt="Logo" style="width:14px; height:14px; object-fit:contain; border-radius:3px; margin-right:4px;">
            <?php endif; ?>
            <span>SCAN IF LOST / ብጠፋ ስካን ያድርጉ</span>
          </div>
          <div class="collar-dog-name"><?= htmlspecialchars($dogName) ?></div>
          <div class="collar-code">TAG: <?= htmlspecialchars($earTagNo) ?> &bull; ID: <?= htmlspecialchars($dogRegId) ?></div>
          <div class="tag-qr-box" id="qr_print_collar_1" style="margin-bottom:6px;"></div>
          <div class="collar-phone-box">
            <i class="fas fa-phone-alt mr-1"></i> <?= htmlspecialchars($ownerPhone) ?>
          </div>
          <div style="font-size:9px; color:#1e293b; margin-top:4px; font-weight:700;">
            ባለቤት: <?= htmlspecialchars($ownerName) ?>
          </div>
          <div style="font-size:8px; color:#64748b; margin-top:2px; font-weight:600;">
            <?= htmlspecialchars($subcity) ?> - ወረዳ <?= htmlspecialchars($woreda) ?> &bull; <?= htmlspecialchars($regDate) ?>
          </div>
        </div>
      </div>

      <!-- ── CARD 3: Official Dog ID Card (የውሻ መታወቂያ ካርድ) ── -->
      <div class="card-item-box card-box-idcard <?= in_array($initialDesign, ['idcard', 'all']) ? 'print-active-card' : '' ?>" id="card_idcard_1">
        <div class="dog-id-card-item">
          <div class="idcard-top-bar">
            <div style="display:flex; align-items:center; gap:8px;">
              <?php if (!empty($logoSrc)): ?>
                <img src="<?= $logoSrc ?>" alt="Logo" style="width:24px; height:24px; object-fit:contain; border-radius:4px;">
              <?php endif; ?>
              <div>
                <div class="idcard-agency-title">AAFUAMIS • የውሻ መታወቂያ ካርድ</div>
                <div class="idcard-badge-sub">OFFICIAL CANINE IDENTIFICATION CARD</div>
              </div>
            </div>
            <div style="font-size:16px;"><i class="fas fa-dog"></i></div>
          </div>
          <div class="idcard-body-row">
            <div class="idcard-left-info">
              <div class="idcard-dog-title"><?= htmlspecialchars($dogName) ?></div>
              <div style="display:flex; gap:4px; flex-wrap:wrap; margin-bottom:2px;">
                <span class="idcard-tag-pill">TAG: <?= htmlspecialchars($earTagNo) ?></span>
                <span class="idcard-tag-pill" style="background:#f1f5f9; color:#334155;">ID: <?= htmlspecialchars($dogRegId) ?></span>
              </div>
              <div class="idcard-data-line"><span class="idcard-data-label">ፆታ / Sex:</span> <span class="idcard-data-val"><?= htmlspecialchars($dogGender) ?></span></div>
              <div class="idcard-data-line"><span class="idcard-data-label">ዕድሜ / Age:</span> <span class="idcard-data-val"><?= htmlspecialchars($dogAge) ?></span></div>
              <div class="idcard-data-line"><span class="idcard-data-label">ቀለም / Color:</span> <span class="idcard-data-val"><?= htmlspecialchars($dogColor) ?></span></div>
              <div class="idcard-data-line"><span class="idcard-data-label">ባለቤት / Owner:</span> <span class="idcard-data-val"><?= htmlspecialchars($ownerName) ?></span></div>
              <div class="idcard-data-line"><span class="idcard-data-label">ስልክ / Phone:</span> <span class="idcard-data-val"><?= htmlspecialchars($ownerPhone) ?></span></div>
            </div>
            <div class="idcard-qr-box" id="qr_print_idcard_1"></div>
          </div>
          <div class="idcard-bottom-bar">
            <span><i class="fas fa-map-marker-alt text-danger mr-1"></i> <?= htmlspecialchars($subcity) ?> - ወረዳ <?= htmlspecialchars($woreda) ?></span>
            <span><i class="fas fa-calendar-alt text-primary mr-1"></i> <?= htmlspecialchars($regDate) ?></span>
          </div>
        </div>
      </div>

      <!-- ── CARD 4: High-Visibility Safety Shield (የደህንነት ባጅ) ── -->
      <div class="card-item-box card-box-safety <?= in_array($initialDesign, ['safety', 'all']) ? 'print-active-card' : '' ?>" id="card_safety_1">
        <div class="dog-safety-shield-item">
          <div class="safety-top-hole" title="ለአንገት ልጓም መበሻ"></div>
          <div class="safety-alert-badge">
            <?php if (!empty($logoSrc)): ?>
              <img src="<?= $logoSrc ?>" alt="Logo" style="width:14px; height:14px; object-fit:contain; border-radius:3px; margin-right:4px;">
            <?php endif; ?>
            <span>EMERGENCY SAFETY TAG</span>
          </div>
          <div class="safety-dog-name"><?= htmlspecialchars($dogName) ?></div>
          <div style="font-size:10px; font-weight:800; color:#b45309; margin-bottom:4px;">
            TAG: <?= htmlspecialchars($earTagNo) ?> &bull; ID: <?= htmlspecialchars($dogRegId) ?>
          </div>
          <div class="tag-qr-box" id="qr_print_safety_1" style="border-color:#fde68a;"></div>
          <div class="safety-call-box">
            <i class="fas fa-phone-volume"></i> CALL: <?= htmlspecialchars($ownerPhone) ?>
          </div>
          <div style="font-size:9px; color:#1e293b; font-weight:700; margin-top:4px;">
            ባለቤት: <?= htmlspecialchars($ownerName) ?>
          </div>
          <div style="font-size:8px; color:#78350f; font-weight:700; margin-top:3px; text-align:center;">
            ይህ ውሻ ከጠፋ እባክዎ ስካን ያድርጉ ወይም ይደውሉ!
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Screen Details: Scan Preview (hidden in print) -->
  <div class="screen-details-card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
      <div class="screen-details-title" style="margin-bottom:0;">
        <i class="fas fa-globe text-primary"></i> በስልክ ሲነበብ በብራውዘር የሚከፈተው ገጽ (Scanned Browser URL):
      </div>
      <a href="<?= htmlspecialchars($verifyUrl) ?>" target="_blank" class="btn-screen btn-print-action" style="padding:6px 14px; font-size:12px; background:#008785;">
        <i class="fas fa-external-link-alt mr-1"></i> ገጹን በብራውዘር ክፈት (Open in Browser)
      </a>
    </div>
    <div class="screen-code-block">
      <i class="fas fa-link mr-1"></i> <?= htmlspecialchars($verifyUrl) ?>
    </div>
    <div style="font-size:12px; color:#64748b; margin-top:10px; line-height:1.5;">
      <i class="fas fa-info-circle mr-1 text-primary"></i> <strong>የህትመትና የማውረድ መመሪያ፡</strong> 
      ይህ ገጽ ለውሻው የጆሮ ታግ ካርድ ብቻ የተዘጋጀ ነው። <strong>«ታጉን አትም»</strong> ሲጫኑ ብራውዘሩ ሙሉ የA4 ገጽ ሳይሆን የካርዱን ትክክለኛ መጠን ብቻ ለይቶ ያትማል። እንዲሁም <strong>«PDF አውርድ»</strong> ሲጫኑ የካርዱን ትክክለኛ ልክ የያዘ ጥራት ያለው PDF በቀጥታ ይወርዳል።
    </div>
  </div>

  <!-- Local Script Dependencies -->
  <script src="../assets/plugins/jquery/jquery.min.js"></script>
  <script src="../assets/plugins/qrcode/qrcode.min.js"></script>
  <script src="../assets/plugins/html2canvas.min.js"></script>
  <script src="../assets/plugins/pdfmake/pdfmake.min.js"></script>
  <script src="../assets/plugins/pdfmake/vfs_fonts.js"></script>

  <script>
    var currentDogId  = <?= json_encode($id) ?>;
    var qrPayload     = <?= json_encode($qrText, JSON_UNESCAPED_UNICODE) ?>;
    var currentView   = <?= json_encode($initialDesign) ?>;
    var dogName       = <?= json_encode($dogName, JSON_UNESCAPED_UNICODE) ?>;
    var dogRegId      = <?= json_encode($dogRegId, JSON_UNESCAPED_UNICODE) ?>;
    var earTagNo      = <?= json_encode($earTagNo, JSON_UNESCAPED_UNICODE) ?>;
    var dogCode       = <?= json_encode($dogCode, JSON_UNESCAPED_UNICODE) ?>;
    var ownerName     = <?= json_encode($ownerName, JSON_UNESCAPED_UNICODE) ?>;
    var ownerPhone    = <?= json_encode($ownerPhone, JSON_UNESCAPED_UNICODE) ?>;
    var autoprint     = <?= json_encode($autoprint) ?>;

    // Card dimensions dictionary in millimeters
    function getCardDimensions(viewName) {
      switch (viewName) {
        case 'circle':
          return { widthMm: 85, heightMm: 95 };
        case 'eartag':
          return { widthMm: 70, heightMm: 95 };
        case 'collar':
          return { widthMm: 75, heightMm: 95 };
        case 'idcard':
          return { widthMm: 90, heightMm: 58 };
        case 'safety':
          return { widthMm: 75, heightMm: 95 };
        case 'all':
        default:
          return { widthMm: 210, heightMm: 297 };
      }
    }

    // Render Curved Header and Footer Text Circling around Medallion
    function renderCurvedCircleTexts(containerId, topText, bottomText, radius) {
      var container = document.getElementById(containerId);
      if (!container) return;
      container.innerHTML = '';
      radius = radius || 136;

      // Top arc: curves over the top of the medallion
      var topChars = Array.from(topText);
      if (topChars.length > 0) {
        var maxTopArc = 140;
        var stepTop = Math.min(5.8, maxTopArc / Math.max(topChars.length - 1, 1));
        var startTop = -((topChars.length - 1) * stepTop) / 2;

        topChars.forEach(function(ch, i) {
          var angle = startTop + (i * stepTop);
          var span = document.createElement('span');
          span.textContent = ch;
          span.className = 'curved-char top-char';
          span.style.transform = 'translate(-50%, -50%) rotate(' + angle + 'deg) translateY(-' + radius + 'px)';
          container.appendChild(span);
        });
      }

      // Bottom arc: curves under the bottom of the medallion
      var botChars = Array.from(bottomText);
      if (botChars.length > 0) {
        var maxBotArc = 140;
        var stepBot = Math.min(5.6, maxBotArc / Math.max(botChars.length - 1, 1));
        var startBot = -((botChars.length - 1) * stepBot) / 2;

        botChars.forEach(function(ch, i) {
          var angle = startBot + (i * stepBot);
          var span = document.createElement('span');
          span.textContent = ch;
          span.className = 'curved-char bottom-char';
          span.style.transform = 'translate(-50%, -50%) rotate(' + angle + 'deg) translateY(' + radius + 'px)';
          container.appendChild(span);
        });
      }
    }

    // Render High Quality QR Codes
    function initQRCodes() {
      var configs = [
        { id: "qr_print_circle_1", size: 104 },
        { id: "qr_print_eartag_1", size: 125 },
        { id: "qr_print_collar_1", size: 120 },
        { id: "qr_print_idcard_1", size: 88 },
        { id: "qr_print_safety_1", size: 120 }
      ];

      configs.forEach(function(item) {
        var el = document.getElementById(item.id);
        if (el) {
          el.innerHTML = '';
          new QRCode(el, {
            text: qrPayload,
            width: item.size,
            height: item.size,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.M
          });
        }
      });
    }

    // Switch visible design cards and update @page print dimensions
    window.switchPrintView = function(viewName) {
      currentView = viewName;

      // Update pill buttons
      $('.design-pill-btn').removeClass('active');
      $('.design-pill-btn[data-view="' + viewName + '"]').addClass('active');

      // Update dynamic print @page dimensions so Chrome prints only the exact card
      var dim = getCardDimensions(viewName);
      var styleEl = document.getElementById('dynamic_print_page_style');
      if (styleEl) {
        if (viewName === 'all') {
          styleEl.innerHTML = '@page { size: A4 portrait; margin: 8mm; }';
        } else {
          styleEl.innerHTML = '@page { size: ' + dim.widthMm + 'mm ' + dim.heightMm + 'mm; margin: 0; }';
        }
      }

      // Filter displayed card boxes and mark the active print card
      $('.card-item-box').removeClass('print-active-card');
      if (viewName === 'all') {
        $('.card-item-box').show().addClass('print-active-card');
      } else {
        $('.card-item-box').hide();
        var activeBox = $('.card-box-' + viewName);
        activeBox.show().addClass('print-active-card');
      }

      // Update URL query string without reloading page
      if (window.history && window.history.replaceState) {
        var newUrl = window.location.pathname + '?id=' + currentDogId + '&design=' + viewName;
        window.history.replaceState({ path: newUrl }, '', newUrl);
      }
    };

    // Download Active Card as Standalone PDF with Exact Card Dimensions (No A4 Layout)
    window.downloadCardAsPdf = function() {
      var btn = document.getElementById('btn_screen_download_pdf');
      var origHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> PDF በማዘጋጀት ላይ...';
      }

      var targetEl = (currentView === 'all') 
        ? document.getElementById('cards_render_row') 
        : document.querySelector('.card-box-' + currentView);

      if (!targetEl) targetEl = document.getElementById('cards_render_row');

      var dim = getCardDimensions(currentView);
      // 1 mm = 72 / 25.4 pt = 2.83464567 pt
      var widthPt = dim.widthMm * 2.83464567;
      var heightPt = dim.heightMm * 2.83464567;

      html2canvas(targetEl, {
        scale: 4, // Ultra-sharp 4x resolution
        useCORS: true,
        backgroundColor: '#ffffff',
        logging: false
      }).then(function(canvas) {
        var imgData = canvas.toDataURL('image/png');
        var docDefinition = {
          pageSize: {
            width: widthPt,
            height: heightPt
          },
          pageMargins: [0, 0, 0, 0],
          content: [
            {
              image: imgData,
              width: widthPt,
              height: heightPt
            }
          ]
        };

        var cleanName = (dogName || 'Dog').replace(/\s+/g, '_');
        var cleanCode = (earTagNo || dogCode || 'Tag').replace(/[^a-zA-Z0-9_-]/g, '_');
        var filename = 'DogEarTag_' + cleanName + '_' + cleanCode + '_' + currentView + '.pdf';

        pdfMake.createPdf(docDefinition).download(filename);

        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-check mr-1"></i> PDF ወርዷል!';
          setTimeout(function() { btn.innerHTML = origHtml; }, 2000);
        }
      }).catch(function(err) {
        console.error('PDF generation error:', err);
        alert('PDF ማውረድ አልተቻለም። እባክዎ እንደገና ይሞክሩ።');
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = origHtml;
        }
      });
    };

    // Download Active Card as High-Resolution PNG
    window.downloadActivePrintCanvas = function() {
      var btn = document.getElementById('btn_screen_download_png');
      var origHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> PNG በማዘጋጀት ላይ...';
      }

      var targetEl = (currentView === 'all') 
        ? document.getElementById('cards_render_row') 
        : document.querySelector('.card-box-' + currentView);

      if (!targetEl) targetEl = document.getElementById('cards_render_row');

      html2canvas(targetEl, {
        scale: 4,
        useCORS: true,
        backgroundColor: '#ffffff',
        logging: false
      }).then(function(canvas) {
        var link = document.createElement('a');
        var cleanName = (dogName || 'Dog').replace(/\s+/g, '_');
        var cleanCode = (earTagNo || dogCode || 'Tag').replace(/[^a-zA-Z0-9_-]/g, '_');
        link.download = 'DogEarTag_' + cleanName + '_' + cleanCode + '_' + currentView + '.png';
        link.href = canvas.toDataURL('image/png');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-check mr-1"></i> PNG ወርዷል!';
          setTimeout(function() { btn.innerHTML = origHtml; }, 2000);
        }
      }).catch(function(err) {
        console.error('Download error:', err);
        alert('ምስሉን ማውረድ አልተቻለም። እባክዎ እንደገና ይሞክሩ።');
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = origHtml;
        }
      });
    };

    // Initialize on load
    $(document).ready(function() {
      var topCurved = '★ SCAN QR CODE • AAFUAMIS PET TAG ★';
      var bottomCurved = 'TAG: ' + earTagNo + ' • ID: ' + dogRegId + (ownerPhone && ownerPhone !== '--' ? (' • ' + ownerPhone) : '');
      renderCurvedCircleTexts('print_circle_curved_layer', topCurved, bottomCurved, 136);

      initQRCodes();
      switchPrintView(currentView);

      // Auto-trigger print if requested via URL (?autoprint=1)
      if (autoprint === 1) {
        setTimeout(function() {
          window.print();
        }, 600);
      }
    });
  </script>
</body>
</html>
