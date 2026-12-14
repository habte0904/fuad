<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

// ─── Fetch system logo for modal card previews ───────────────────────────────
$st_logo_q = mysqli_query($con, "SELECT logo FROM settings LIMIT 1");
$logo_row   = mysqli_fetch_assoc($st_logo_q);
$modal_logo_file = trim($logo_row['logo'] ?? 'image.png');
if (empty($modal_logo_file)) $modal_logo_file = 'image.png';
$modal_logo_url  = '../assets/img/uploadimage/' . htmlspecialchars($modal_logo_file);

$uid = $_SESSION['id'] ?? '';

$st_u = mysqli_query($con, "SELECT woreda_id FROM users WHERE id='$uid' LIMIT 1");
$ns_u = mysqli_fetch_assoc($st_u);
$woredas = $con->real_escape_string($ns_u['woreda_id'] ?? '');

if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}
// ─── Permission & User Woreda Check ──────────────────────────────────────────
$can_edit = false;
$can_delete = false;
$u_status     = '';
$u_woreda_id  = 0;
$u_wp_check   = '';
$u_workplace  = '';
$u_woredaname = '';

if (!empty($uid)) {
    $u_res = mysqli_query($con, "
        SELECT u.userStatus, u.woreda_id, u.wp_check, u.workplace, w.woredaname 
        FROM users u 
        LEFT JOIN woreda w ON w.id = u.woreda_id 
        WHERE u.id = '$uid' LIMIT 1
    ");
    if ($u_res && $u_row = mysqli_fetch_assoc($u_res)) {
        $u_status     = $u_row['userStatus'] ?? '';
        $u_woreda_id  = (int)($u_row['woreda_id'] ?? 0);
        $u_wp_check   = strtolower(trim($u_row['wp_check'] ?? ''));
        $u_workplace  = $u_row['workplace'] ?? '';
        $u_woredaname = $u_row['woredaname'] ?? '';
    }
    if ($u_status === 'admin') {
        $can_edit = true;
        $can_delete = true;
    } else {
        $p_res = mysqli_query($con, "SELECT can_edit, can_delete FROM permissions WHERE users_id = '$uid' LIMIT 1");
        if ($p_res && mysqli_num_rows($p_res) > 0) {
            $p_row = mysqli_fetch_assoc($p_res);
            $can_edit = ($p_row['can_edit'] === 'on');
            $can_delete = ($p_row['can_delete'] === 'on');
        }
    }
}

// ─── Delete Handler ─────────────────────────────────────────────────────────
if (isset($_GET['del']) && !empty($_GET['del'])) {
    if (!$can_delete) { header("Location: L_viewmcertificatedogreg.php?del_err=1&dmsg=" . urlencode("Permission denied.")); exit; }
    $del_id = intval($_GET['del']);
    $owner_check = ($u_woreda_id > 0) ? " AND (t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')" : (($u_status === 'admin') ? "" : " AND t.users_id = '$uid'");
    mysqli_query($con, "DELETE t FROM l_certificate_dog_registration t JOIN users u ON t.users_id = u.id WHERE t.id = '$del_id' $owner_check");
    if (mysqli_affected_rows($con) > 0) {
        header("Location: L_viewmcertificatedogreg.php?del_ok=1&dmsg=" . urlencode("Dog registration record deleted."));
    } else { header("Location: L_viewmcertificatedogreg.php?del_err=1&dmsg=" . urlencode("Delete failed.")); }
    exit;
}
// ─── Modal Edit POST Handler (Dog Registration) ──────────────────────────────
if (isset($_POST['update_dogreg'])) {
    if (!$can_edit) {
        header("Location: L_viewmcertificatedogreg.php?del_err=1&dmsg=" . urlencode("Permission denied."));
        exit;
    }
    $rec_id    = intval($_POST['record_id']);
    $dname     = mysqli_real_escape_string($con, trim($_POST['dname'] ?? ''));
    $gender    = mysqli_real_escape_string($con, trim($_POST['gender'] ?? ''));
    $age       = mysqli_real_escape_string($con, trim($_POST['age'] ?? ''));
    $dfnumber  = mysqli_real_escape_string($con, trim($_POST['dfnumber'] ?? ''));
    $dcolor    = mysqli_real_escape_string($con, trim($_POST['dcolor'] ?? ''));
    $years     = mysqli_real_escape_string($con, trim($_POST['years'] ?? ''));
    $dom_qty   = intval($_POST['domestic_quantity'] ?? 0);
    $out_qty   = intval($_POST['outsiders_quantity'] ?? 0);

    $owner_check = ($u_woreda_id > 0) ? " AND (woreda_id = '$u_woreda_id')" : (($u_status === 'admin') ? "" : " AND users_id = '$uid'");
    $up_sql = "UPDATE l_certificate_dog_registration SET 
        dname              = '$dname',
        gender             = '$gender',
        age                = '$age',
        dfnumber           = '$dfnumber',
        dcolor             = '$dcolor',
        years              = '$years',
        domestic_quantity  = '$dom_qty',
        outsiders_quantity = '$out_qty'
        WHERE id = '$rec_id' $owner_check";

    if (mysqli_query($con, $up_sql)) {
        header("Location: L_viewmcertificatedogreg.php?del_ok=1&dmsg=" . urlencode("Dog registration updated successfully."));
    } else {
        header("Location: L_viewmcertificatedogreg.php?del_err=1&dmsg=" . urlencode("Update error: " . mysqli_error($con)));
    }
    exit;
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page           = max(1, (int)($_GET['page'] ?? 1));
$search         = trim($_GET['search'] ?? '');
$filter_struct  = trim($_GET['structure'] ?? '');

// Build WHERE clause: ALWAYS enforce woreda filter for woreda users
$where_parts = [];
if ($u_woreda_id > 0) {
    $where_parts[] = "(t.woreda_id = '$u_woreda_id' OR u.woreda_id = '$u_woreda_id')";
} else {
    $where_parts[] = "t.users_id = '$uid'";
}

if (!empty($filter_struct) && $filter_struct !== 'All') {
    $struct_esc = mysqli_real_escape_string($con, $filter_struct);
    $where_parts[] = "t.structure = '$struct_esc'";
}

$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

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

    $age = "--";
    if ($birthDate && $birthDate != "--" && strtotime($birthDate)) {
        $age = date('Y') - date('Y', strtotime($birthDate));
    }
    return [
        'fullname' => $fullname ?: $farmers_id,
        'gender' => $gender ?: '-',
        'block' => $block ?: '-',
        'phone' => $phone ?: '-',
        'age' => $age
    ];
}

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.*, u.workplace, w.woredaname, s.subcityname
        FROM l_certificate_dog_registration t
        JOIN users u ON t.users_id = u.id
        LEFT JOIN woreda w ON u.woreda_id = w.id
        LEFT JOIN subcity s ON u.workplace = s.id
        $where_sql
        ORDER BY t.id DESC
    ");

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ld_dog_registration_report_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subcity', 'Date', 'Owner Name', 'Woreda', 'Block', 'Owner Gender', 'Age', 'Phone', 'Structure', 'Service Provider', 'Provider Name', 'Dog Name', 'Dog Gender', 'Dog Age', 'Domestic Qty', 'Outsiders Qty', 'Code Number', 'Color/Look']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $b = getBeneficiaryDetails($con, $row);
        if (!empty($search)) {
            if (stripos($b['fullname'], $search) === false && stripos($row['woredaname'] ?? '', $search) === false && stripos($row['dname'] ?? '', $search) === false && stripos($row['dfnumber'] ?? '', $search) === false) {
                continue;
            }
        }
        fputcsv($out, [
            $n,
            $row['subcityname'] ?? 'N/A',
            $row['years'] ?? '',
            $b['fullname'],
            $row['woredaname'] ?? 'N/A',
            $b['block'],
            $b['gender'],
            $b['age'],
            $b['phone'],
            $row['structure'] ?? '',
            $row['orgn'] ?? '',
            $row['orgname'] ?? '',
            $row['dname'] ?? '',
            $row['gender'] ?? '',
            $row['age'] ?? '',
            $row['domestic_quantity'] ?? '0',
            $row['outsiders_quantity'] ?? '0',
            $row['dfnumber'] ?? '',
            $row['dcolor'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM l_certificate_dog_registration t 
    JOIN users u ON t.users_id = u.id 
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch page rows
$query = mysqli_query($con, "
    SELECT t.*, u.workplace, w.woredaname, s.subcityname 
    FROM l_certificate_dog_registration t 
    JOIN users u ON t.users_id = u.id 
    LEFT JOIN woreda w ON u.woreda_id = w.id 
    LEFT JOIN subcity s ON u.workplace = s.id 
    $where_sql 
    ORDER BY t.id DESC 
    LIMIT $per_page OFFSET $offset
");

// Compute Verification Base URL for QR codes
$app_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$app_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$app_clean_host = parse_url("http://" . $app_host, PHP_URL_HOST);
if ($app_clean_host === 'localhost' || $app_clean_host === '127.0.0.1') {
    $lan_ip = gethostbyname(gethostname());
    if (!empty($lan_ip) && $lan_ip !== '127.0.0.1' && filter_var($lan_ip, FILTER_VALIDATE_IP)) {
        $app_port = parse_url("http://" . $app_host, PHP_URL_PORT);
        $app_host = $lan_ip . ($app_port ? ':' . $app_port : '');
    }
}
$app_verify_base = $app_protocol . $app_host . '/fuad/verify_dog.php?id=';

// Subcity filter removed for woreda-level users
$subcities = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>የውሻ ምዝገባ ምስክር ወረቀት (Head Office) | Modern View</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=fallback" rel="stylesheet">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">

  <style>
    :root {
      --brand: #008785;
      --brand-hover: #006b69;
      --brand-gradient: linear-gradient(135deg, #008785 0%, #005a58 100%);
      --surface: #ffffff;
      --border: #e2e8f0;
      --text: #0f172a;
      --text-muted: #64748b;
      --radius: 12px;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: #f8fafc;
      color: var(--text);
    }

    .card-modern {
      background: var(--surface);
      border-radius: var(--radius);
      border: 1px solid var(--border);
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
      overflow: hidden;
      margin-bottom: 2rem;
    }

    .card-header-modern {
      background: var(--brand-gradient);
      padding: 1.25rem 1.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      color: white;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .header-title-wrapper {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    .header-title-wrapper h3 {
      font-size: 1.25rem;
      font-weight: 700;
      margin: 0;
      letter-spacing: -0.01em;
    }

    .filter-bar {
      padding: 1.25rem 1.5rem;
      background: #ffffff;
      border-bottom: 1px solid var(--border);
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      align-items: center;
      justify-content: space-between;
    }

    .filter-group {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
      align-items: center;
      flex: 1;
    }

    .form-control-modern, .form-select-modern {
      height: 40px;
      padding: 0.375rem 0.875rem;
      font-size: 0.875rem;
      font-weight: 500;
      color: var(--text);
      background-color: #f8fafc;
      border: 1px solid var(--border);
      border-radius: 8px;
      outline: none;
      transition: all 0.2s ease;
    }

    .form-control-modern:focus, .form-select-modern:focus {
      background-color: #ffffff;
      border-color: var(--brand);
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
    }

    .table-modern-wrapper {
      position: relative;
      overflow-x: auto;
      min-height: 250px;
    }

    table.modern {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.875rem;
      text-align: left;
    }

    table.modern th {
      background: #f1f5f9;
      color: #334155;
      font-weight: 700;
      padding: 0.85rem 1rem;
      border-bottom: 2px solid var(--border);
      white-space: nowrap;
      text-transform: uppercase;
      font-size: 0.725rem;
      letter-spacing: 0.05em;
    }

    table.modern td {
      padding: 0.85rem 1rem;
      border-bottom: 1px solid var(--border);
      color: #334155;
      font-weight: 500;
      vertical-align: middle;
      white-space: nowrap;
    }

    table.modern tbody tr:hover {
      background-color: #f8fafc;
    }

    .badge-subcity {
      background: #e0f2fe;
      color: #0369a1;
      padding: 0.25rem 0.6rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.75rem;
    }

    .badge-woreda {
      background: #f1f5f9;
      color: #475569;
      padding: 0.25rem 0.6rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.75rem;
    }

    .pagination-bar {
      padding: 1rem 1.5rem;
      background: #ffffff;
      border-top: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .page-link-modern {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 36px;
      height: 36px;
      padding: 0 0.5rem;
      border-radius: 6px;
      border: 1px solid var(--border);
      background: #ffffff;
      color: var(--text);
      font-size: 0.875rem;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.15s;
    }

    .page-link-modern:hover:not(.disabled) {
      background: #f1f5f9;
      border-color: #cbd5e1;
      color: var(--text);
    }

    .page-link-modern.active {
      background: var(--brand);
      border-color: var(--brand);
      color: #ffffff;
    }

    .btn-action {
      height: 38px;
      padding: 0 1rem;
      border-radius: 8px;
      font-weight: 600;
      font-size: 0.875rem;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      transition: all 0.2s ease;
      cursor: pointer;
      border: none;
      text-decoration: none;
    }

    .btn-export {
      background: rgba(255, 255, 255, 0.15);
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.25);
    }

    .btn-export:hover {
      background: rgba(255, 255, 255, 0.25);
      color: #ffffff;
    }
          .btn-tbl-action { display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; border-radius:7px; border:1px solid transparent; font-size:12.5px; text-decoration:none !important; transition:all .2s; cursor:pointer; }
    .btn-tbl-action.edit { background:#eff6ff; color:#2563eb; border-color:#bfdbfe; }
    .btn-tbl-action.edit:hover { background:#2563eb; color:#fff; }
    .btn-tbl-action.del { background:#fef2f2; color:#dc2626; border-color:#fecaca; }
    .btn-tbl-action.del:hover { background:#dc2626; color:#fff; }
    .btn-tbl-action.qr { background:#e0f2fe; color:#0284c7; border-color:#bae6fd; }
    .btn-tbl-action.qr:hover { background:#0284c7; color:#fff; }

    /* Modal Dog Ear Tag Preview */
    .ear-tag-preview-card {
      width: 280px;
      margin: 0 auto;
      background: #ffffff;
      border: 3px solid #008785;
      border-radius: 22px 22px 28px 28px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.12);
      overflow: hidden;
      display: flex;
      flex-direction: column;
    }
    .ear-tag-preview-top {
      background: linear-gradient(180deg, #008785 0%, #006e6c 100%);
      padding: 12px 10px 8px;
      text-align: center;
      color: #ffffff;
    }
    .ear-tag-preview-punch {
      width: 20px;
      height: 20px;
      border: 2px dashed rgba(255,255,255,0.85);
      border-radius: 50%;
      background: #0f172a;
      margin: 0 auto 5px;
    }
    .ear-tag-preview-body {
      padding: 14px 16px 12px;
      display: flex;
      flex-direction: column;
      align-items: center;
      background: #ffffff;
    }
    .ear-tag-preview-qr {
      background: #fff;
      padding: 8px;
      border: 1.5px solid #e2e8f0;
      border-radius: 12px;
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .ear-tag-preview-qr canvas, .ear-tag-preview-qr img {
      width: 140px !important;
      height: 140px !important;
      display: block;
    }
    .ear-tag-preview-code {
      background: #f0fdfa;
      border: 1.5px solid #008785;
      color: #008785;
      font-family: monospace;
      font-size: 15px;
      font-weight: 800;
      letter-spacing: 1px;
      padding: 4px 12px;
      border-radius: 6px;
      margin-bottom: 10px;
      width: 100%;
      text-align: center;
    }
    .ear-tag-preview-details {
      width: 100%;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 10px 12px;
      font-size: 11.5px;
      display: flex;
      flex-direction: column;
      gap: 5px;
    }
    .ear-tag-preview-row {
      display: flex;
      justify-content: space-between;
      border-bottom: 1px dashed #e2e8f0;
      padding-bottom: 3px;
    }
    .ear-tag-preview-row:last-child {
      border-bottom: none;
      padding-bottom: 0;
    }
    .ear-tag-preview-bottom {
      background: #f1f5f9;
      border-top: 1px solid #e2e8f0;
      padding: 6px 10px;
      display: flex;
      justify-content: space-between;
      font-size: 9px;
      color: #475569;
      font-weight: 600;
    }
    .flash-alert { padding:12px 18px; border-radius:10px; font-weight:500; font-size:13.5px; display:flex; align-items:center; gap:10px; margin-bottom:15px; }
    .flash-alert.success { background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; }
    .flash-alert.error { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; }
      /* Professional Modal Styles */
    .modal-modern .modal-content {
      border: none;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
      background: #ffffff;
    }
    .modal-modern .modal-header {
      background: linear-gradient(135deg, #0f766e 0%, #008785 50%, #0d9488 100%);
      color: #ffffff;
      padding: 1.15rem 1.6rem;
      border-bottom: none;
      position: relative;
    }
    .modal-modern .modal-header .close {
      color: #ffffff;
      opacity: 0.85;
      text-shadow: none;
      font-weight: 300;
      font-size: 1.6rem;
      transition: all 0.2s ease;
      outline: none;
      margin: -0.5rem -0.5rem -0.5rem auto;
      padding: 0.5rem;
    }
    .modal-modern .modal-header .close:hover {
      opacity: 1;
      transform: scale(1.1);
    }
    .modal-header-icon-box {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      background: rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(8px);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      color: #ffffff;
      margin-right: 14px;
      flex-shrink: 0;
    }
    .modal-section-card {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 16px;
      margin-bottom: 14px;
      transition: all 0.2s ease;
    }
    .modal-section-card:hover {
      border-color: #cbd5e1;
      box-shadow: 0 2px 8px rgba(0,0,0,0.03);
    }
    .modal-section-title {
      font-size: 12.5px;
      font-weight: 700;
      color: #0f766e;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 7px;
    }
    .form-label-modern {
      font-size: 12.5px;
      font-weight: 600;
      color: #334155;
      margin-bottom: 4px;
      display: block;
    }
    .form-label-modern i {
      color: #0d9488;
      margin-right: 3px;
    }
    .form-control-modern {
      border-radius: 8px;
      border: 1.5px solid #e2e8f0;
      font-size: 13.5px;
      height: 38px;
      padding: 6px 12px;
      color: #0f172a;
      background-color: #ffffff;
      transition: all 0.2s ease;
      width: 100%;
    }
    .form-control-modern:focus {
      border-color: #008785;
      box-shadow: 0 0 0 3px rgba(0, 135, 133, 0.15);
      background-color: #ffffff;
      outline: none;
    }
    .modal-footer-modern {
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
      padding: 12px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .btn-save-modern {
      background: linear-gradient(135deg, #008785 0%, #0d9488 100%);
      color: #ffffff;
      font-weight: 600;
      font-size: 13.5px;
      padding: 8px 22px;
      border-radius: 9px;
      border: none;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      box-shadow: 0 4px 12px rgba(0, 135, 133, 0.25);
      transition: all 0.2s ease;
      cursor: pointer;
    }
    .btn-save-modern:hover {
      background: linear-gradient(135deg, #00706e 0%, #0b8277 100%);
      color: #ffffff;
      transform: translateY(-1px);
      box-shadow: 0 6px 16px rgba(0, 135, 133, 0.35);
    }
    .btn-cancel-modern {
      background: #ffffff;
      color: #64748b;
      font-weight: 600;
      font-size: 13px;
      padding: 8px 18px;
      border-radius: 9px;
      border: 1.5px solid #cbd5e1;
      transition: all 0.2s ease;
      cursor: pointer;
    }
    .btn-cancel-modern:hover {
      background: #f1f5f9;
      color: #334155;
      border-color: #94a3b8;
    }
    .badge-header-info {
      background: rgba(255, 255, 255, 0.22);
      color: #ffffff;
      font-size: 11.5px;
      font-weight: 600;
      padding: 3px 9px;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }
    /* ─── Multi-Template Dog Cards & Badges ─── */
    .dog-tag-tabs {
      display: flex;
      gap: 8px;
      background: #f1f5f9;
      padding: 6px;
      border-radius: 12px;
      margin-bottom: 16px;
      overflow-x: auto;
    }
    .dog-tag-tab-btn {
      flex: 1;
      min-width: 120px;
      padding: 8px 12px;
      border-radius: 9px;
      border: none;
      background: transparent;
      font-size: 12px;
      font-weight: 700;
      color: #64748b;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      transition: all 0.2s ease;
      white-space: nowrap;
    }
    .dog-tag-tab-btn:hover {
      color: #0f172a;
      background: rgba(255, 255, 255, 0.6);
    }
    .dog-tag-tab-btn.active {
      background: #ffffff;
      color: #008785;
      box-shadow: 0 2px 8px rgba(0, 135, 133, 0.12);
    }
    .tag-showcase-container {
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px 10px;
      min-height: 330px;
      background: radial-gradient(circle at center, #ffffff 0%, #f1f5f9 100%);
      border-radius: 16px;
      border: 1.5px dashed #cbd5e1;
      position: relative;
    }
    .tag-tmpl-card {
      display: none;
      animation: tmplFadeIn 0.25s ease forwards;
    }
    .tag-tmpl-card.active {
      display: flex !important;
    }
    @keyframes tmplFadeIn {
      from { opacity: 0; transform: scale(0.96); }
      to { opacity: 1; transform: scale(1); }
    }

    /* Template 1: Ear Tag */
    .dog-ear-tag-preview {
      width: 220px;
      background: #ffffff;
      border: 2px dashed #008785;
      border-radius: 20px;
      padding: 14px 12px 10px;
      display: flex;
      flex-direction: column;
      align-items: center;
      position: relative;
      box-shadow: 0 10px 25px rgba(0, 135, 133, 0.12);
    }
    .cut-guide-tag {
      position: absolute;
      top: -10px;
      left: 50%;
      transform: translateX(-50%);
      background: #008785;
      color: #ffffff;
      font-size: 8.5px;
      font-weight: 700;
      letter-spacing: 0.5px;
      padding: 2px 8px;
      border-radius: 999px;
      text-transform: uppercase;
      white-space: nowrap;
    }
    .tag-pin-header {
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-top: 4px;
      margin-bottom: 6px;
    }
    .pin-punch-hole {
      width: 20px;
      height: 20px;
      border: 2px dashed #008785;
      border-radius: 50%;
      background: #f8fafc;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 3px;
    }
    .pin-punch-hole::after {
      content: '';
      width: 5px;
      height: 5px;
      background: #008785;
      border-radius: 50%;
    }
    .pin-hole-label {
      font-size: 8px;
      font-weight: 700;
      color: #64748b;
      letter-spacing: 0.3px;
      text-transform: uppercase;
      margin-bottom: 2px;
    }
    .tag-brand-title {
      font-size: 10px;
      font-weight: 800;
      color: #008785;
      letter-spacing: 0.8px;
      text-transform: uppercase;
      line-height: 1.2;
    }
    .tag-id-badge {
      background: #f0fdfa;
      border: 1.5px solid #008785;
      color: #005a58;
      font-size: 13px;
      font-weight: 800;
      letter-spacing: 1px;
      padding: 2px 10px;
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
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 6px;
    }
    .tag-qr-box canvas, .tag-qr-box img {
      display: block;
      width: 130px !important;
      height: 130px !important;
    }
    .tag-minimal-footer {
      width: 100%;
      border-top: 1px solid #f1f5f9;
      padding-top: 5px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 2px;
      text-align: center;
    }
    .tag-dog-name {
      font-size: 11.5px;
      font-weight: 800;
      color: #0f172a;
    }
    .tag-dog-sub {
      font-size: 9px;
      color: #64748b;
      font-weight: 600;
    }

    /* Template 2: Collar Pendant / Charm */
    .card-tmpl-collar {
      width: 235px;
      background: #ffffff;
      border: 2.5px solid #008785;
      border-radius: 28px;
      padding: 16px 14px 12px;
      flex-direction: column;
      align-items: center;
      position: relative;
      box-shadow: 0 12px 30px rgba(0, 135, 133, 0.2);
    }
    .collar-ring-hole {
      width: 22px;
      height: 22px;
      border: 2.5px solid #008785;
      border-radius: 50%;
      background: #ffffff;
      margin-top: -6px;
      margin-bottom: 8px;
      box-shadow: inset 0 2px 4px rgba(0,0,0,0.12);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .collar-ring-hole::after {
      content: '';
      width: 7px;
      height: 7px;
      background: #008785;
      border-radius: 50%;
    }
    .collar-header-banner {
      background: linear-gradient(135deg, #008785, #005655);
      color: #ffffff;
      font-size: 9.5px;
      font-weight: 800;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      padding: 3px 12px;
      border-radius: 20px;
      margin-bottom: 6px;
      display: flex;
      align-items: center;
      gap: 4px;
    }
    .collar-dog-name {
      font-size: 15px;
      font-weight: 800;
      color: #0f172a;
      margin-bottom: 2px;
    }
    .collar-code {
      font-family: monospace;
      font-size: 11px;
      font-weight: 700;
      color: #008785;
      background: #e6f6f6;
      padding: 1px 8px;
      border-radius: 4px;
      margin-bottom: 8px;
    }
    .collar-phone-box {
      background: #f0fdf4;
      border: 1px solid #bbf7d0;
      color: #166534;
      font-size: 10.5px;
      font-weight: 700;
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

    /* Template 3: Official Dog ID Card */
    .card-tmpl-idcard {
      width: 370px;
      background: #ffffff;
      border: 2px solid #008785;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 15px 35px rgba(0,0,0,0.15);
      flex-direction: column;
    }
    .idcard-top-bar {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      color: #ffffff;
      padding: 8px 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .idcard-agency-title {
      font-size: 10px;
      font-weight: 800;
      letter-spacing: 0.4px;
    }
    .idcard-badge-sub {
      font-size: 8px;
      opacity: 0.9;
    }
    .idcard-body-row {
      display: flex;
      padding: 10px 12px;
      gap: 12px;
      align-items: center;
    }
    .idcard-left-info {
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 3px;
      font-size: 11px;
      color: #334155;
    }
    .idcard-dog-title {
      font-size: 15px;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.2;
    }
    .idcard-tag-pill {
      display: inline-block;
      background: #e6f6f6;
      color: #008785;
      font-family: monospace;
      font-weight: 700;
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
      font-weight: 700;
    }
    .idcard-qr-box {
      width: 105px;
      height: 105px;
      background: #ffffff;
      border: 1.5px solid #cbd5e1;
      border-radius: 8px;
      padding: 4px;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .idcard-qr-box canvas, .idcard-qr-box img {
      width: 95px !important;
      height: 95px !important;
    }
    .idcard-bottom-bar {
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
      padding: 5px 12px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 8.5px;
      color: #64748b;
      font-weight: 600;
    }

    /* Template 4: High-Visibility Safety Shield */
    .card-tmpl-safety {
      width: 245px;
      background: #ffffff;
      border: 3px solid #f59e0b;
      border-radius: 26px;
      padding: 16px 14px 12px;
      flex-direction: column;
      align-items: center;
      box-shadow: 0 12px 30px rgba(245, 158, 11, 0.25);
      position: relative;
    }
    .safety-top-hole {
      width: 22px;
      height: 22px;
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
      font-size: 10px;
      font-weight: 800;
      padding: 3px 10px;
      border-radius: 20px;
      margin-bottom: 6px;
      text-transform: uppercase;
      display: flex;
      align-items: center;
      gap: 4px;
    }
    .safety-dog-name {
      font-size: 15px;
      font-weight: 800;
      color: #0f172a;
      margin-bottom: 2px;
    }
    .safety-call-box {
      background: #dc2626;
      color: #ffffff;
      font-size: 11px;
      font-weight: 800;
      padding: 5px 10px;
      border-radius: 8px;
      width: 100%;
      text-align: center;
      margin-top: 8px;
      box-shadow: 0 2px 8px rgba(220, 38, 38, 0.3);
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
    }

    /* ── Template: Realistic Single Big Circle Pet Tag with Header Loop (አንድ ትልቅ ክብ ሜዳሊያ ታግ) ── */
    .big-circle-container {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 10px 0;
    }
    .big-circle-tag-unit {
      display: flex;
      flex-direction: column;
      align-items: center;
      position: relative;
    }
    .big-circle-cut-guide {
      font-size: 8.5px;
      font-weight: 700;
      color: #64748b;
      margin-bottom: 8px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    /* Top Header Lug / Eyelet Tab with Keyring (matches user's sample picture) */
    .big-circle-header-tab {
      width: 54px;
      height: 34px;
      background: linear-gradient(180deg, #94a3b8 0%, #cbd5e1 50%, #64748b 100%);
      border: 2.5px solid #475569;
      border-bottom: none;
      border-radius: 26px 26px 0 0;
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      z-index: 2;
      margin-bottom: -5px;
      box-shadow: 0 -3px 8px rgba(0,0,0,0.18);
    }
    .big-circle-hole {
      width: 18px;
      height: 18px;
      background: #ffffff;
      border: 2.5px solid #334155;
      border-radius: 50%;
      box-shadow: inset 0 2px 4px rgba(0,0,0,0.4);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .big-circle-hole::after {
      content: '';
      width: 5px;
      height: 5px;
      background: #334155;
      border-radius: 50%;
    }
    .big-circle-split-ring {
      position: absolute;
      top: -16px;
      left: 50%;
      transform: translateX(-50%);
      width: 36px;
      height: 36px;
      border: 3.5px solid #64748b;
      border-radius: 50%;
      pointer-events: none;
      box-shadow: 0 2px 6px rgba(0,0,0,0.25);
    }
    /* Single Big Circular Medallion Body with Curved Header & Footer */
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
      color: #0f172a;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }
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
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <?php include("includes/header.php")?>
  <?php include("includes/sidebar.php")?>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0" style="font-weight:800; letter-spacing:-0.02em;">የውሻ ምዝገባ ምስክር ወረቀት (Head Office)</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Home</a></li>
              <li class="breadcrumb-item"><a href="#">LD Management</a></li>
              <li class="breadcrumb-item active">የውሻ ምዝገባ</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <div class="card-modern">
          <div class="card-header-modern">
            <div class="header-title-wrapper">
              <i class="fas fa-certificate fa-lg"></i>
              <h3>የውሻ ምዝገባ ምስክር ወረቀት (Dog Registration Certificate)</h3>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge" style="background:rgba(255,255,255,0.2); font-size:0.85rem; padding:0.4rem 0.8rem; border-radius:8px;">
                Total: <?= number_format($total_rows) ?>
              </span>
              <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn-action btn-export">
                <i class="fas fa-file-csv"></i> Export CSV
              </a>
            </div>
          </div>

          <!-- Filter & Search Form -->
          <form method="GET" id="filterForm" class="filter-bar">
            <div class="filter-group">
              <div style="position:relative; min-width:240px; flex:1;">
                <i class="fas fa-search" style="position:absolute; left:12px; top:12px; color:var(--text-muted); font-size:0.875rem;"></i>
                <input type="text" name="search" id="searchInput" class="form-control-modern" style="padding-left:36px; width:100%;" 
                       placeholder="ፈልግ (ስም፣ ወረዳ፣ የውሻው ስም፣ መለያ ኮድ)..." value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Subcity Filter REMOVED for woreda-level users -->
              <!-- Woreda Tag Indicator -->
              <?php if (!empty($u_woredaname)): ?>
                <span class="stat-chip" style="background:#008785; color:#fff; border-radius:8px; padding:6px 12px; font-size:13px; display:inline-flex; align-items:center;" title="Data scoped to this Woreda">
                  <i class="fas fa-map-marker-alt" style="margin-right:5px;"></i>Woreda <?= htmlspecialchars($u_woredaname) ?>
                </span>
              <?php endif; ?>

              <select name="structure" class="form-select-modern" onchange="this.form.submit()">
                <option value="All">ሁሉም አደረጃጀት (Structure)</option>
                <option value="በግል" <?= $filter_struct === 'በግል' ? 'selected' : '' ?>>በግል</option>
                <option value="በማህበር" <?= $filter_struct === 'በማህበር' ? 'selected' : '' ?>>በማህበር</option>
                <option value="በተቋም" <?= $filter_struct === 'በተቋም' ? 'selected' : '' ?>>በተቋም</option>
              </select>

              <select name="per_page" class="form-select-modern" onchange="this.form.submit()">
                <option value="10" <?= $per_page == 10 ? 'selected' : '' ?>>10 / page</option>
                <option value="25" <?= $per_page == 25 ? 'selected' : '' ?>>25 / page</option>
                <option value="50" <?= $per_page == 50 ? 'selected' : '' ?>>50 / page</option>
                <option value="100" <?= $per_page == 100 ? 'selected' : '' ?>>100 / page</option>
              </select>
            </div>

            <?php if (!empty($search) || (!empty($filter_struct) && $filter_struct !== 'All')): ?>
              <a href="L_viewmcertificatedogreg.php" class="btn-action" style="background:#f1f5f9; color:#475569;">
                <i class="fas fa-times"></i> አጽዳ
              </a>
            <?php endif; ?>
          </form>

          <!-- Table View -->
          <div class="table-modern-wrapper">
            <table class="modern">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Subcity</th>
                  <th>ቀን</th>
                  <th>የባለቤቱ ስም</th>
                  <th>ወረዳ</th>
                  <th>ብሎክ</th>
                  <th>ፆታ</th>
                  <th>ዕድሜ</th>
                  <th>ሰልክ</th>
                  <th>አደረጃጀት</th>
                  <th>አገልግሎት ሰጪ ተቋም</th>
                  <th>ተቋም ስም</th>
                  <th>የውሻው ስም</th>
                  <th>ፆታ</th>
                  <th>ዕድሜ</th>
                  <th>የአገር ውስጥ</th>
                  <th>የውጪ</th>
                  <th>መለያ ኮድ</th>
                  <th>ቀለም/መልክ</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $num = $offset;
                $has_rows = false;
                while ($row = mysqli_fetch_assoc($query)):
                    $b = getBeneficiaryDetails($con, $row);
                    if (!empty($search)) {
                        if (stripos($b['fullname'], $search) === false && stripos($row['woredaname'] ?? '', $search) === false && stripos($row['dname'] ?? '', $search) === false && stripos($row['dfnumber'] ?? '', $search) === false) {
                            continue;
                        }
                    }
                    $has_rows = true;
                    $num++;
                ?>
                  <tr>
                    <td><?= $num ?></td>
                    <td><span class="badge-subcity"><?= htmlspecialchars($row['subcityname'] ?? 'N/A') ?></span></td>
                    <td><?= htmlspecialchars($row['years'] ?? '-') ?></td>
                    <td style="font-weight:700; color:#0f172a;"><?= htmlspecialchars($b['fullname']) ?></td>
                    <td><span class="badge-woreda"><?= htmlspecialchars($row['woredaname'] ?? 'N/A') ?></span></td>
                    <td><?= htmlspecialchars($b['block']) ?></td>
                    <td><?= htmlspecialchars($b['gender']) ?></td>
                    <td><?= htmlspecialchars($b['age']) ?></td>
                    <td><?= htmlspecialchars($b['phone']) ?></td>
                    <td><?= htmlspecialchars($row['structure'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['orgn'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['orgname'] ?? '-') ?></td>
                    <td style="font-weight:600;"><?= htmlspecialchars($row['dname'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['gender'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['age'] ?? '-') ?></td>
                    <td><span class="badge" style="background:#f1f5f9;"><?= htmlspecialchars($row['domestic_quantity'] ?? '0') ?></span></td>
                    <td><span class="badge" style="background:#f1f5f9;"><?= htmlspecialchars($row['outsiders_quantity'] ?? '0') ?></span></td>
                    <td><span class="badge" style="background:#e0f2fe; color:#0369a1;"><?= htmlspecialchars($row['dfnumber'] ?? '-') ?></span></td>
                    <td><?= htmlspecialchars($row['dcolor'] ?? '-') ?></td>
                    <td style="text-align:center; white-space:nowrap;">
                      <button type="button" class="btn-tbl-action qr mr-1" title="የውሻ ጆሮ መለያ QR ታግ አትም (Dog Ear Tag QR)"
                        data-id="<?= $row['id'] ?>"
                        data-dname="<?= htmlspecialchars($row['dname'] ?? '-', ENT_QUOTES) ?>"
                        data-dfnumber="<?= htmlspecialchars(!empty($row['dfnumber']) ? $row['dfnumber'] : ($row['code'] ?? ('DG-' . str_pad($row['id'], 5, '0', STR_PAD_LEFT))), ENT_QUOTES) ?>"
                        data-code="<?= htmlspecialchars($row['code'] ?? ('DG-' . str_pad($row['id'], 5, '0', STR_PAD_LEFT)), ENT_QUOTES) ?>"
                        data-eartagno="<?= htmlspecialchars(!empty($row['dfnumber']) ? $row['dfnumber'] : ($row['code'] ?? ('DG-' . str_pad($row['id'], 5, '0', STR_PAD_LEFT))), ENT_QUOTES) ?>"
                        data-gender="<?= htmlspecialchars($row['gender'] ?? '-', ENT_QUOTES) ?>"
                        data-age="<?= htmlspecialchars($row['age'] ?? '-', ENT_QUOTES) ?>"
                        data-dcolor="<?= htmlspecialchars($row['dcolor'] ?? '-', ENT_QUOTES) ?>"
                        data-owner="<?= htmlspecialchars($b['fullname'] ?? '-', ENT_QUOTES) ?>"
                        data-phone="<?= htmlspecialchars(($b['phone'] && $b['phone'] !== '--') ? $b['phone'] : ($row['orgname'] ?? '--'), ENT_QUOTES) ?>"
                        data-woreda="<?= htmlspecialchars($row['woredaname'] ?? ($u_woredaname ?: 'N/A'), ENT_QUOTES) ?>"
                        data-subcity="<?= htmlspecialchars($row['subcityname'] ?? 'N/A', ENT_QUOTES) ?>"
                        data-date="<?= htmlspecialchars(!empty($row['years']) ? $row['years'] : (!empty($row['created_at']) ? substr($row['created_at'], 0, 10) : date('Y-m-d')), ENT_QUOTES) ?>"
                        data-verifyurl="<?= htmlspecialchars($app_verify_base . $row['id'], ENT_QUOTES) ?>"
                        onclick="openDogEarTagModal(this)">
                        <i class="fas fa-qrcode"></i>
                      </button>
                      <?php if ($can_edit): ?>
                        <button type="button" class="btn-tbl-action edit mr-1" title="Edit"
                          data-id="<?= $row['id'] ?>"
                          data-dname="<?= htmlspecialchars($row['dname'] ?? '', ENT_QUOTES) ?>"
                          data-gender="<?= htmlspecialchars($row['gender'] ?? '', ENT_QUOTES) ?>"
                          data-age="<?= htmlspecialchars($row['age'] ?? '', ENT_QUOTES) ?>"
                          data-dfnumber="<?= htmlspecialchars($row['dfnumber'] ?? '', ENT_QUOTES) ?>"
                          data-dcolor="<?= htmlspecialchars($row['dcolor'] ?? '', ENT_QUOTES) ?>"
                          data-years="<?= htmlspecialchars($row['years'] ?? '', ENT_QUOTES) ?>"
                          data-domqty="<?= htmlspecialchars($row['domestic_quantity'] ?? '0', ENT_QUOTES) ?>"
                          data-outqty="<?= htmlspecialchars($row['outsiders_quantity'] ?? '0', ENT_QUOTES) ?>"
                          onclick="openEditupdate_dogregModal(this)">
                          <i class="fas fa-edit"></i>
                        </button>
                      <?php endif; ?>
                      <?php if ($can_delete): ?>
                        <a href="L_viewmcertificatedogreg.php?del=<?= $row['id'] ?>" class="btn-tbl-action del" title="Delete"
                          onclick="return confirm('Delete this record?')">
                          <i class="fas fa-trash-alt"></i>
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
                <?php if (!$has_rows): ?>
                  <tr>
                    <td colspan="19" style="text-align:center; padding:3rem 1rem; color:var(--text-muted);">
                      <i class="fas fa-inbox fa-3x mb-3" style="opacity:0.3;"></i>
                      <p class="mb-0">ምንም መረጃ አልተገኘም (No records found)</p>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination Bar -->
          <?php if ($total_pages > 1): ?>
            <div class="pagination-bar">
              <div style="font-size:0.875rem; color:var(--text-muted);">
                Showing <b><?= min($total_rows, $offset + 1) ?></b> to <b><?= min($total_rows, $offset + $per_page) ?></b> of <b><?= number_format($total_rows) ?></b> records
              </div>
              <div class="d-flex gap-1">
                <?php
                  $params = $_GET;
                  if ($page > 1):
                    $params['page'] = $page - 1;
                ?>
                  <a href="?<?= http_build_query($params) ?>" class="page-link-modern"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>

                <?php
                  $start = max(1, $page - 2);
                  $end   = min($total_pages, $page + 2);
                  for ($p = $start; $p <= $end; $p++):
                    $params['page'] = $p;
                ?>
                  <a href="?<?= http_build_query($params) ?>" class="page-link-modern <?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>

                <?php
                  if ($page < $total_pages):
                    $params['page'] = $page + 1;
                ?>
                  <a href="?<?= http_build_query($params) ?>" class="page-link-modern"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </section>
  </div>

  <!-- ========================================================================= -->
<!-- Professional Edit Modal for Dog Certificate Registration                  -->
<!-- ========================================================================= -->
<div class="modal fade modal-modern" id="editDogRegModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      
      <div class="modal-header">
        <div class="d-flex align-items-center">
          <div class="modal-header-icon-box">
            <i class="fas fa-dog"></i>
          </div>
          <div>
            <h5 class="modal-title font-weight-bold mb-1" style="font-size:16px; letter-spacing:-0.2px;">
              የውሻ ምዝገባ ምስክር ወረቀት ማስተካከል &bull; Edit Dog Registration
            </h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge-header-info">
                <i class="fas fa-barcode"></i> <span id="dc_badge_code">Code: -</span>
              </span>
              <span class="badge-header-info">
                <i class="fas fa-dog"></i> <span id="dc_badge_name">Name: -</span>
              </span>
            </div>
          </div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <form action="L_viewmcertificatedogreg.php" method="POST">
        <input type="hidden" name="record_id" id="dc_record_id">

        <div class="modal-body px-4 py-3" style="max-height: calc(85vh - 140px); overflow-y: auto;">
          
          <div class="modal-section-card">
            <div class="modal-section-title">
              <i class="fas fa-paw"></i> 1. የውሻው መለያ መረጃ (Dog Profile)
            </div>
            
            <div class="row">
              <div class="col-md-6 form-group mb-3">
                <label class="form-label-modern">የውሻ ስም (Dog Name)</label>
                <input type="text" name="dname" id="dc_dname" class="form-control-modern" required>
              </div>
              <div class="col-md-3 form-group mb-3">
                <label class="form-label-modern">ፆታ (Gender)</label>
                <select name="gender" id="dc_gender" class="form-control-modern">
                  <option value="ተባዕት">ተባዕት (Male)</option>
                  <option value="አንስታይ">አንስታይ (Female)</option>
                </select>
              </div>
              <div class="col-md-3 form-group mb-3">
                <label class="form-label-modern">ዕድሜ (Age)</label>
                <input type="text" name="age" id="dc_age" class="form-control-modern">
              </div>
            </div>

            <div class="row">
              <div class="col-md-4 form-group mb-2">
                <label class="form-label-modern">DF ቁጥር (DF Number)</label>
                <input type="text" name="dfnumber" id="dc_dfnumber" class="form-control-modern">
              </div>
              <div class="col-md-4 form-group mb-2">
                <label class="form-label-modern">ቀለም (Color)</label>
                <input type="text" name="dcolor" id="dc_dcolor" class="form-control-modern">
              </div>
              <div class="col-md-4 form-group mb-2">
                <label class="form-label-modern">ዓመተ ምህረት (Year)</label>
                <input type="text" name="years" id="dc_years" class="form-control-modern">
              </div>
            </div>
          </div>

          <div class="modal-section-card mb-0">
            <div class="modal-section-title">
              <i class="fas fa-calculator"></i> 2. የውሾች ብዛት (Dog Quantities)
            </div>

            <div class="row">
              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern">የቤት ውሻ ብዛት (Domestic Qty)</label>
                <input type="number" name="domestic_quantity" id="dc_domqty" class="form-control-modern" min="0">
              </div>
              <div class="col-md-6 form-group mb-2">
                <label class="form-label-modern">የመንገድ ውሻ ብዛት (Outsider Qty)</label>
                <input type="number" name="outsiders_quantity" id="dc_outqty" class="form-control-modern" min="0">
              </div>
            </div>
          </div>

        </div>

        <div class="modal-footer-modern">
          <button type="button" class="btn-cancel-modern" data-dismiss="modal">
            <i class="fas fa-times mr-1"></i> Cancel / ሰርዝ
          </button>
          <button type="submit" name="update_dogreg" class="btn-save-modern">
            <i class="fas fa-check-circle mr-1"></i> Save Changes / ለውጦችን መዝግብ
          </button>
        </div>
      </form>

    </div>
  </div>
</div>



  <!-- Edit Modal -->
<div class="modal fade" id="editupdate_dogregModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content" style="border-radius:12px; overflow:hidden; border:none; box-shadow:0 10px 30px rgba(0,0,0,0.15);">
      <div class="modal-header text-white" style="background:linear-gradient(135deg, #008785 0%, #006664 100%);">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-dog mr-2"></i>Edit Dog Registration / የውሻ ምዝገባ ማስተካከል</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form action="L_viewmcertificatedogreg.php" method="POST">
        <div class="modal-body px-4 py-3">
          <input type="hidden" name="record_id" id="update_dogreg_id">
          <div class="row">
            <div class="col-md-8 form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">Dog Name / የውሻ ስም</label><input type="text" name="dname" id="update_dogreg_dname" class="form-control"></div>
            <div class="col-md-4 form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">DF Number</label><input type="text" name="dfnumber" id="update_dogreg_dfnumber" class="form-control"></div>
          </div>
          <div class="row">
            <div class="col-md-4 form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">Gender / ፆታ</label><input type="text" name="gender" id="update_dogreg_gender" class="form-control"></div>
            <div class="col-md-4 form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">Age / ዕድሜ</label><input type="text" name="age" id="update_dogreg_age" class="form-control"></div>
            <div class="col-md-4 form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">Color / ቀለም</label><input type="text" name="dcolor" id="update_dogreg_dcolor" class="form-control"></div>
          </div>
          <div class="row">
            <div class="col-md-4 form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">Year / ዓ.ም</label><input type="text" name="years" id="update_dogreg_years" class="form-control"></div>
            <div class="col-md-4 form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">Domestic Qty</label><input type="number" name="domestic_quantity" id="update_dogreg_domqty" class="form-control" min="0"></div>
            <div class="col-md-4 form-group mb-3"><label class="font-weight-bold text-dark" style="font-size:13px;">Outsider Qty</label><input type="number" name="outsiders_quantity" id="update_dogreg_outqty" class="form-control" min="0"></div>
          </div>
        </div>
        <div class="modal-footer bg-light px-4 py-3 d-flex justify-content-between">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" name="update_dogreg" class="btn text-white font-weight-bold" style="background:#008785; padding:8px 24px;"><i class="fas fa-save mr-1"></i> Save</button>
        </div>
      </form>
    </div>
  </div>
</div>


<!-- Dog Ear Tag QR Modal with Multi-Card Designs -->
<div class="modal fade" id="dogEarTagModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document" style="max-width:580px;">
    <div class="modal-content" style="border-radius:18px; overflow:hidden; border:none; box-shadow:0 25px 60px -15px rgba(15,23,42,0.35);">
      
      <!-- Modal Header -->
      <div class="modal-header text-white" style="background:linear-gradient(135deg, #008785 0%, #005a58 100%); padding:16px 20px;">
        <div class="d-flex align-items-center gap-2">
          <div style="width:38px; height:38px; border-radius:10px; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; font-size:18px;">
            <i class="fas fa-id-badge"></i>
          </div>
          <div>
            <h5 class="modal-title font-weight-bold mb-0" style="font-size:16px;">የውሻ መለያ ካርድ እና QR ታግ ዲዛይኖች</h5>
            <div style="font-size:11.5px; opacity:0.9;">Dog Identification Tags & Printable Cards</div>
          </div>
        </div>
        <button type="button" class="close text-white" data-dismiss="modal" style="opacity:0.9;">
          <span>&times;</span>
        </button>
      </div>

      <!-- Modal Body -->
      <div class="modal-body p-4" style="background:#f8fafc;">
        
        <!-- Design Selector Tabs -->
        <div class="dog-tag-tabs">
          <button type="button" class="dog-tag-tab-btn active" data-tmpl="circle" onclick="switchDogTagDesign('circle')">
            <i class="fas fa-circle-notch mr-1"></i> ክብ ሜዳሊያ (Circle Tag)
          </button>
          <button type="button" class="dog-tag-tab-btn" data-tmpl="eartag" onclick="switchDogTagDesign('eartag')">
            <i class="fas fa-tag mr-1"></i> የጆሮ ታግ (Ear Tag)
          </button>
          <button type="button" class="dog-tag-tab-btn" data-tmpl="collar" onclick="switchDogTagDesign('collar')">
            <i class="fas fa-award mr-1"></i> የአንገት ጌጥ (Charm)
          </button>
          <button type="button" class="dog-tag-tab-btn" data-tmpl="idcard" onclick="switchDogTagDesign('idcard')">
            <i class="fas fa-id-card mr-1"></i> መታወቂያ (ID Card)
          </button>
          <button type="button" class="dog-tag-tab-btn" data-tmpl="safety" onclick="switchDogTagDesign('safety')">
            <i class="fas fa-shield-alt mr-1"></i> ደህንነት (Safety)
          </button>
        </div>

        <!-- Card Showcase Area -->
        <div id="dog_tag_showcase_area" style="display:flex; justify-content:center; align-items:center; min-height:280px; margin-bottom:18px;">
          
          <!-- Template 0: Single Big Circle Tag with Header Loop (Curved Text Circling Around QR) -->
          <div class="card-tmpl-container active" id="tmpl_circle">
            <div id="card_canvas_circle" class="big-circle-container">
              <div class="big-circle-tag-unit">
                
                <!-- Protruding Top Header Tab & Ear Pin Hole with Keyring -->
                <div class="big-circle-header-tab">
                  <div class="big-circle-split-ring"></div>
                  <div class="big-circle-hole" title="ለጆሮ ክሊፕ / ቀለበት መበሻ (Ear Pin / Ring Hole)">
                    <div style="position:absolute; width:100%; height:1px; background:rgba(51,65,85,0.4);"></div>
                    <div style="position:absolute; width:1px; height:100%; background:rgba(51,65,85,0.4);"></div>
                  </div>
                </div>

                <!-- Single Big Circular Medallion -->
                <div class="big-circle-medallion">
                  
                  <!-- Circular Curved Header & Footer Text Layer -->
                  <div class="circle-curved-layer" id="circle_curved_layer"></div>

                  <!-- Inner Card Content -->
                  <div class="medallion-inner-content">
                    <div class="medallion-header-row">
                      <img src="<?= $modal_logo_url ?>" alt="Logo" class="medallion-logo-img" onerror="this.style.display='none'">
                      <div class="medallion-org-text">
                        <span class="medallion-org-title">የአ.አ. ከተማ ግብርና • የእንስሳት ጤና</span>
                        <span class="medallion-org-sub">CANINE IDENTIFICATION EAR TAG</span>
                      </div>
                    </div>

                    <div class="medallion-dog-name">
                      <i class="fas fa-dog" style="color:#008785; font-size:13px;"></i> <span class="tag-field-dname">-</span>
                    </div>

                    <div class="medallion-badges-row">
                      <span class="medallion-badge tag-num" title="የጆሮ ታግ ቁጥር">TAG: <span class="tag-field-eartagno">-</span></span>
                      <span class="medallion-badge reg-id" title="የምዝገባ ኮድ">ID: <span class="tag-field-regid">-</span></span>
                    </div>

                    <!-- Central High-Resolution Scannable QR Code -->
                    <div class="big-circle-qr-box" id="qr_box_circle"></div>
                    <div class="medallion-scan-prompt">
                      <i class="fas fa-qrcode mr-1"></i>ስካን ያድርጉ (Scan to Verify)
                    </div>

                    <div class="medallion-owner-line" title="ባለቤት">
                      <i class="fas fa-user-circle mr-1" style="color:#008785;"></i>ባለቤት: <span class="tag-field-owner">-</span>
                    </div>

                    <div class="medallion-phone-pill">
                      <i class="fas fa-phone-alt"></i> <span class="tag-field-phone">--</span>
                    </div>

                    <div class="medallion-meta-line">
                      <span class="tag-field-location">-</span> &bull; <span class="tag-field-date">-</span>
                    </div>
                  </div>

                </div>

              </div>
            </div>
          </div>

          <!-- Template 1: Ear Tag -->
          <div class="card-tmpl-container" id="tmpl_eartag">
            <div class="card-tmpl-eartag" id="card_canvas_eartag">
              <span class="cut-guide-tag"><i class="fas fa-cut mr-1"></i> መቁረጫ መስመር (Ear Tag)</span>
              <div class="tag-pin-header">
                <div class="pin-punch-hole" title="ለጆሮ ክሊፕ መበሻ"></div>
                <div class="pin-hole-label">ለጆሮ ክሊፕ (Ear Pin)</div>
                <div class="tag-brand-title">
                  <img src="<?= $modal_logo_url ?>" alt="Logo" style="width:16px; height:16px; object-fit:contain; border-radius:3px;" onerror="this.style.display='none'">
                  <span>AAFUAMIS VET</span>
                </div>
                <div class="tag-id-badge">TAG: <span class="tag-field-eartagno">-</span></div>
              </div>
              <div class="tag-qr-box" id="qr_box_eartag"></div>
              <div class="tag-minimal-footer">
                <div class="tag-dog-name">🐕 <span class="tag-field-dname">-</span></div>
                <div style="font-size:9.5px; font-weight:800; color:#005a58; margin-top:1px;">
                  <i class="fas fa-hashtag"></i> ID: <span class="tag-field-regid">-</span>
                </div>
                <div class="tag-dog-sub" style="margin-top:2px;">
                  ባለቤት: <span class="tag-field-owner">-</span>
                </div>
                <div class="tag-dog-sub" style="font-weight:800; color:#0f766e;">
                  📞 <span class="tag-field-phone">--</span>
                </div>
                <div class="tag-dog-sub" style="font-size:8px; margin-top:2px;">
                  <span class="tag-field-location">-</span> &bull; <span class="tag-field-date">-</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Template 2: Collar Charm / Pendant -->
          <div class="card-tmpl-container" id="tmpl_collar">
            <div class="card-tmpl-collar" id="card_canvas_collar">
              <div class="collar-ring-hole" title="ለአንገት ልጓም ቀለበት መበሻ (Collar Ring Hole)"></div>
              <div class="collar-header-banner">
                <img src="<?= $modal_logo_url ?>" alt="Logo" style="width:14px; height:14px; object-fit:contain; border-radius:3px; margin-right:4px;" onerror="this.style.display='none'">
                <span>SCAN IF LOST / ብጠፋ ስካን ያድርጉ</span>
              </div>
              <div class="collar-dog-name tag-field-dname">-</div>
              <div class="collar-code">TAG: <span class="tag-field-eartagno">-</span> &bull; ID: <span class="tag-field-regid">-</span></div>
              <div class="tag-qr-box" id="qr_box_collar" style="margin-bottom:4px;"></div>
              <div class="collar-phone-box">
                <i class="fas fa-phone-alt mr-1"></i> <span class="tag-field-phone">--</span>
              </div>
              <div style="font-size:9px; color:#1e293b; margin-top:4px; font-weight:700;">
                ባለቤት: <span class="tag-field-owner">-</span>
              </div>
              <div style="font-size:8px; color:#64748b; margin-top:2px; font-weight:600;">
                <span class="tag-field-location">-</span> &bull; <span class="tag-field-date">-</span>
              </div>
            </div>
          </div>

          <!-- Template 3: Official Dog ID Card -->
          <div class="card-tmpl-container" id="tmpl_idcard">
            <div class="card-tmpl-idcard" id="card_canvas_idcard">
              <div class="idcard-top-bar">
                <div style="display:flex; align-items:center; gap:8px;">
                  <img src="<?= $modal_logo_url ?>" alt="Logo" style="width:24px; height:24px; object-fit:contain; border-radius:4px;" onerror="this.style.display='none'">
                  <div>
                    <div class="idcard-agency-title">AAFUAMIS • የውሻ መታወቂያ ካርድ</div>
                    <div class="idcard-badge-sub">OFFICIAL CANINE IDENTIFICATION CARD</div>
                  </div>
                </div>
                <div style="font-size:16px;"><i class="fas fa-dog"></i></div>
              </div>
              <div class="idcard-body-row">
                <div class="idcard-left-info">
                  <div class="idcard-dog-title tag-field-dname">-</div>
                  <div style="display:flex; gap:4px; flex-wrap:wrap; margin-bottom:2px;">
                    <span class="idcard-tag-pill">TAG: <span class="tag-field-eartagno">-</span></span>
                    <span class="idcard-tag-pill" style="background:#f1f5f9; color:#334155;">ID: <span class="tag-field-regid">-</span></span>
                  </div>
                  <div class="idcard-data-line"><span class="idcard-data-label">ፆታ / Sex:</span> <span class="idcard-data-val tag-field-gender">-</span></div>
                  <div class="idcard-data-line"><span class="idcard-data-label">ዕድሜ / Age:</span> <span class="idcard-data-val tag-field-age">-</span></div>
                  <div class="idcard-data-line"><span class="idcard-data-label">ቀለም / Color:</span> <span class="idcard-data-val tag-field-dcolor">-</span></div>
                  <div class="idcard-data-line"><span class="idcard-data-label">ባለቤት / Owner:</span> <span class="idcard-data-val tag-field-owner">-</span></div>
                  <div class="idcard-data-line"><span class="idcard-data-label">ስልክ / Phone:</span> <span class="idcard-data-val tag-field-phone">-</span></div>
                </div>
                <div class="idcard-qr-box" id="qr_box_idcard"></div>
              </div>
              <div class="idcard-bottom-bar">
                <span><i class="fas fa-map-marker-alt text-danger mr-1"></i> <span class="tag-field-location">-</span></span>
                <span><i class="fas fa-calendar-alt text-primary mr-1"></i> <span class="tag-field-date">-</span></span>
              </div>
            </div>
          </div>

          <!-- Template 4: High-Visibility Safety Shield -->
          <div class="card-tmpl-container" id="tmpl_safety">
            <div class="card-tmpl-safety" id="card_canvas_safety">
              <div class="safety-top-hole" title="ለአንገት ልጓም መበሻ"></div>
              <div class="safety-alert-badge">
                <img src="<?= $modal_logo_url ?>" alt="Logo" style="width:14px; height:14px; object-fit:contain; border-radius:3px; margin-right:4px;" onerror="this.style.display='none'">
                <span>EMERGENCY SAFETY TAG</span>
              </div>
              <div class="safety-dog-name tag-field-dname">-</div>
              <div style="font-size:10px; font-weight:800; color:#b45309; margin-bottom:4px;">
                TAG: <span class="tag-field-eartagno">-</span> &bull; ID: <span class="tag-field-regid">-</span>
              </div>
              <div class="tag-qr-box" id="qr_box_safety" style="border-color:#fde68a;"></div>
              <div class="safety-call-box">
                <i class="fas fa-phone-volume"></i> CALL: <span class="tag-field-phone">--</span>
              </div>
              <div style="font-size:9px; color:#1e293b; font-weight:700; margin-top:4px;">
                ባለቤት: <span class="tag-field-owner">-</span>
              </div>
              <div style="font-size:8px; color:#78350f; font-weight:700; margin-top:3px; text-align:center;">
                ይህ ውሻ ከጠፋ እባክዎ ስካን ያድርጉ ወይም ይደውሉ!
              </div>
            </div>
          </div>

        </div>

        <!-- Scanned Output Preview -->
        <div style="margin-top:14px;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
            <label style="font-size:11.5px; font-weight:700; color:#475569; margin-bottom:0; display:flex; align-items:center; gap:6px;">
              <i class="fas fa-globe text-primary"></i> በስልክ ሲነበብ በብራውዘር የሚከፈተው ገጽ (Browser URL):
            </label>
            <a href="#" id="modal_open_browser_link" target="_blank" class="btn btn-sm" style="font-size:11px; padding:2px 8px; border-radius:6px; font-weight:700; background:#008785; color:#fff;">
              <i class="fas fa-external-link-alt mr-1"></i> በብራውዘር ክፈት
            </a>
          </div>
          <div id="modal_qr_preview_text" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:8px; padding:8px 12px; font-size:11.5px; font-family:monospace; color:#008785; font-weight:700; word-break:break-all;"></div>
        </div>

      </div>

      <!-- Modal Footer with Actions -->
      <div class="modal-footer bg-white d-flex justify-content-between p-3" style="border-top:1px solid #e2e8f0; flex-wrap:wrap; gap:8px;">
        <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal" style="border-radius:8px; font-size:13px;">
          <i class="fas fa-times mr-1"></i> ዝጋ
        </button>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <!-- Download PDF Button (Dedicated Card Dimensions, No A4 Layout) -->
          <button type="button" id="btn_modal_download_pdf" class="btn font-weight-bold text-white mr-1" onclick="downloadDogTagModalPdf()" style="background:#0284c7; border-radius:8px; font-size:13px; padding:7px 14px;">
            <i class="fas fa-file-pdf mr-1"></i> PDF አውርድ (Download PDF)
          </button>
          <!-- Download PNG Button -->
          <button type="button" id="btn_download_png" class="btn font-weight-bold text-white mr-1" onclick="downloadDogTagCard()" style="background:#0d9488; border-radius:8px; font-size:13px; padding:7px 14px;">
            <i class="fas fa-file-image mr-1"></i> PNG አውርድ
          </button>
          <!-- Full Page Print Studio -->
          <a href="#" id="modal_print_page_btn" target="_blank" class="btn btn-outline-info font-weight-bold mr-1" style="border-radius:8px; font-size:13px; padding:7px 12px;">
            <i class="fas fa-external-link-alt mr-1"></i> ሙሉ ገጽ (Studio)
          </a>
          <!-- Print Selected Design -->
          <button type="button" class="btn text-white font-weight-bold" onclick="printDogTagNow()" style="background:#10b981; border-radius:8px; font-size:13px; padding:7px 18px;">
            <i class="fas fa-print mr-1"></i> ታጉን አትም (Print)
          </button>
        </div>
      </div>

    </div>
  </div>
</div>

  <?php include("includes/footer.php");?>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/plugins/qrcode/qrcode.min.js"></script>
<script src="../assets/plugins/html2canvas.min.js"></script>
<script src="../assets/plugins/pdfmake/pdfmake.min.js"></script>
<script src="../assets/plugins/pdfmake/vfs_fonts.js"></script>
<script src="../dist/js/adminlte.js"></script>

<script>
  window.currentDogTagId = 0;
  window.activeTagTemplate = 'circle';
  window.currentDogData = {};

  // Card dimensions dictionary in millimeters
  function getModalCardDimensions(viewName) {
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
      default:
        return { widthMm: 85, heightMm: 95 };
    }
  }

  // ── Switch Template ──────────────────────────────────────────────────────
  window.switchDogTagDesign = function(tmpl) {
    window.activeTagTemplate = tmpl;
    $('.dog-tag-tab-btn').removeClass('active');
    $('.dog-tag-tab-btn[data-tmpl="' + tmpl + '"]').addClass('active');
    $('.card-tmpl-container').removeClass('active');
    $('#tmpl_' + tmpl).addClass('active');

    // Update full print button href with active design parameter
    var printBtn = document.getElementById('modal_print_page_btn');
    if (printBtn && window.currentDogTagId) {
      printBtn.href = 'print-dogEarTag.php?id=' + window.currentDogTagId + '&design=' + tmpl;
    }
  };

  // ── Download Active Card as Standalone PDF (Exact Card Size, No A4) ──────
  window.downloadDogTagModalPdf = function() {
    var cardId = 'card_canvas_' + window.activeTagTemplate;
    var cardEl = document.getElementById(cardId);
    if (!cardEl) return;

    var btn = document.getElementById('btn_modal_download_pdf');
    var origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> PDF በማዘጋጀት ላይ...';
    }

    var dim = getModalCardDimensions(window.activeTagTemplate);
    // Convert mm to points (1 mm = 72 / 25.4 pt = 2.83464567 pt)
    var widthPt = dim.widthMm * 2.83464567;
    var heightPt = dim.heightMm * 2.83464567;

    html2canvas(cardEl, {
      scale: 4, // 4x high resolution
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

      var dogName = (window.currentDogData && window.currentDogData.dname) ? window.currentDogData.dname.replace(/\s+/g, '_') : 'dog';
      var tagCode = (window.currentDogData && window.currentDogData.eartagno) ? window.currentDogData.eartagno : (window.currentDogData.dfnumber || 'tag');
      var filename = 'DogEarTag_' + dogName + '_' + tagCode + '_' + window.activeTagTemplate + '.pdf';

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

  // ── Download Active Card as Image (PNG) ──────────────────────────────────
  window.downloadDogTagCard = function() {
    var cardId = 'card_canvas_' + window.activeTagTemplate;
    var cardEl = document.getElementById(cardId);
    if (!cardEl) return;

    var btn = document.getElementById('btn_download_png');
    var origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> በማዘጋጀት ላይ...';
    }

    if (typeof html2canvas === 'undefined') {
      alert('html2canvas library is loading, please try again.');
      if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
      return;
    }

    html2canvas(cardEl, {
      scale: 4,
      useCORS: true,
      backgroundColor: '#ffffff',
      logging: false
    }).then(function(canvas) {
      var link = document.createElement('a');
      var dogName = (window.currentDogData && window.currentDogData.dname) ? window.currentDogData.dname.replace(/\s+/g, '_') : 'dog';
      var tagCode = (window.currentDogData && window.currentDogData.eartagno) ? window.currentDogData.eartagno : (window.currentDogData.dfnumber || 'tag');
      link.download = 'DogEarTag_' + dogName + '_' + tagCode + '_' + window.activeTagTemplate + '.png';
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

  // ── Print Current Tag (Opens Dedicated Card Printing Page with Autoprint) ─
  window.printDogTagNow = function() {
    if (window.currentDogTagId) {
      window.open('print-dogEarTag.php?id=' + window.currentDogTagId + '&design=' + window.activeTagTemplate + '&autoprint=1', '_blank');
    }
  };

  // ── Edit Dog Registration Modal ──────────────────────────────────────────
  window.openEditupdate_dogregModal = function(btn) {
    if (!btn) return;
    document.getElementById('update_dogreg_id').value = btn.getAttribute('data-id') || '';
    document.getElementById('update_dogreg_dname').value = btn.getAttribute('data-dname') || '';
    document.getElementById('update_dogreg_gender').value = btn.getAttribute('data-gender') || '';
    document.getElementById('update_dogreg_age').value = btn.getAttribute('data-age') || '';
    document.getElementById('update_dogreg_dfnumber').value = btn.getAttribute('data-dfnumber') || '';
    document.getElementById('update_dogreg_dcolor').value = btn.getAttribute('data-dcolor') || '';
    document.getElementById('update_dogreg_years').value = btn.getAttribute('data-years') || '';
    document.getElementById('update_dogreg_domqty').value = btn.getAttribute('data-domqty') || '0';
    document.getElementById('update_dogreg_outqty').value = btn.getAttribute('data-outqty') || '0';
    $('#editupdate_dogregModal').modal('show');
  };

  // ── Render Curved Header and Footer Text Circling around QR Code ─────────
  window.renderCurvedCircleTexts = function(containerId, topText, bottomText, radius) {
    var container = document.getElementById(containerId);
    if (!container) return;
    container.innerHTML = '';
    radius = radius || 136;

    // Top arc: curves over the top of the QR code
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

    // Bottom arc: curves under the bottom of the QR code, upright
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
  };

  // ── Dog Ear Tag QR Modal ─────────────────────────────────────────────────
  window.openDogEarTagModal = function(btn) {
    if (!btn) return;
    window.currentDogTagId = btn.getAttribute('data-id');
    var dname     = btn.getAttribute('data-dname') || '-';
    var regid     = btn.getAttribute('data-code') || ('DG-' + String(window.currentDogTagId).padStart(5, '0'));
    var eartagno  = btn.getAttribute('data-dfnumber') || btn.getAttribute('data-eartagno') || regid;
    var dfnumber  = eartagno;
    var gender    = btn.getAttribute('data-gender') || '-';
    var age       = btn.getAttribute('data-age') ? (btn.getAttribute('data-age') + ' ዓመት') : '-';
    var dcolor    = btn.getAttribute('data-dcolor') || '-';
    var owner     = btn.getAttribute('data-owner') || '-';
    var phone     = btn.getAttribute('data-phone') || '--';
    var woreda    = btn.getAttribute('data-woreda') || 'N/A';
    var subcity   = btn.getAttribute('data-subcity') || 'N/A';
    var regDate   = btn.getAttribute('data-date') || '-';
    var verifyUrl = btn.getAttribute('data-verifyurl') || ('../verify_dog.php?id=' + window.currentDogTagId);

    window.currentDogData = {
      id: window.currentDogTagId,
      dname: dname,
      dfnumber: dfnumber,
      regid: regid,
      eartagno: eartagno,
      gender: gender,
      age: age,
      dcolor: dcolor,
      owner: owner,
      phone: phone,
      woreda: woreda,
      subcity: subcity,
      date: regDate,
      verifyUrl: verifyUrl
    };

    // Populate all template fields
    $('.tag-field-code').text(dfnumber);
    $('.tag-field-eartagno').text(eartagno);
    $('.tag-field-regid').text(regid);
    $('.tag-field-dname').text(dname);
    $('.tag-field-gender').text(gender);
    $('.tag-field-age').text(age);
    $('.tag-field-dcolor').text(dcolor);
    $('.tag-field-owner').text(owner);
    $('.tag-field-phone').text(phone);
    $('.tag-field-location').text(subcity + ' - ወረዳ ' + woreda);
    $('.tag-field-date').text(regDate);

    // Render curved circular text circling the header and footer around QR code
    var topCurved = '★ SCAN QR CODE • AAFUAMIS PET TAG ★';
    var bottomCurved = 'TAG: ' + eartagno + ' • ID: ' + regid + (phone && phone !== '--' ? (' • ' + phone) : '');
    window.renderCurvedCircleTexts('circle_curved_layer', topCurved, bottomCurved, 136);

    var previewText = document.getElementById('modal_qr_preview_text');
    if (previewText) previewText.textContent = verifyUrl;

    var browserLink = document.getElementById('modal_open_browser_link');
    if (browserLink) browserLink.href = verifyUrl;

    var printBtn = document.getElementById('modal_print_page_btn');
    if (printBtn) printBtn.href = 'print-dogEarTag.php?id=' + window.currentDogTagId + '&design=' + window.activeTagTemplate;

    // Reset to default tab
    window.switchDogTagDesign(window.activeTagTemplate || 'circle');

    // Open modal
    $('#dogEarTagModal').modal('show');

    // Generate QR Code inside all templates
    try {
      if (typeof QRCode !== 'undefined') {
        var qrBoxes = [
          { id: 'qr_box_circle', size: 104 },
          { id: 'qr_box_eartag', size: 125 },
          { id: 'qr_box_collar', size: 120 },
          { id: 'qr_box_idcard', size: 88 },
          { id: 'qr_box_safety', size: 120 }
        ];

        qrBoxes.forEach(function(item) {
          var container = document.getElementById(item.id);
          if (container) {
            container.innerHTML = '';
            new QRCode(container, {
              text: verifyUrl,
              width: item.size,
              height: item.size,
              colorDark: "#000000",
              colorLight: "#ffffff",
              correctLevel: QRCode.CorrectLevel.M
            });
          }
        });
      }
    } catch (e) {
      console.error("QR Code generation error:", e);
    }
  };

  // Delegated click handler as backup to inline onclick
  $(document).on('click', '.btn-tbl-action.qr', function(e) {
    e.preventDefault();
    window.openDogEarTagModal(this);
  });

  $(document).on('click', '.btn-tbl-action.edit', function(e) {
    e.preventDefault();
    window.openEditupdate_dogregModal(this);
  });

  let searchTimer;
  var sInput = document.getElementById('searchInput');
  if (sInput) {
    sInput.addEventListener('input', function() {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        document.getElementById('filterForm').submit();
      }, 400);
    });
  }
</script>
</body>
</html>
