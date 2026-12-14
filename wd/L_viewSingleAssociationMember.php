<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['wadmin'])) {
    header('location:../index.php');
    exit;
}

$AssocID = intval($_GET['cid'] ?? 0);
if ($AssocID <= 0 && isset($_GET['data'])) {
    $AssocID = intval($_GET['data']);
}

// ─── Resolve the current user's status, woreda & permissions ─────────────────
$u_status     = '';
$u_woreda_id  = 0;
$u_subcity_id = 0;
$u_woredaname = '';
$can_edit     = false;
$can_delete   = false;

if (!empty($uid)) {
    $u_res = mysqli_query($con, "
        SELECT u.userStatus, u.woreda_id, u.workplace, w.woredaname 
        FROM users u 
        LEFT JOIN woreda w ON w.id = u.woreda_id 
        WHERE u.id = '$uid' LIMIT 1
    ");
    if ($u_res && $u_row = mysqli_fetch_assoc($u_res)) {
        $u_status     = $u_row['userStatus'] ?? '';
        $u_woreda_id  = (int)($u_row['woreda_id'] ?? 0);
        $u_subcity_id = (int)($u_row['workplace'] ?? 0);
        $u_woredaname = $u_row['woredaname'] ?? '';
    }

    if ($u_status === 'admin') {
        $can_edit   = true;
        $can_delete = true;
    } else {
        $p_res = mysqli_query($con, "SELECT can_edit, can_delete FROM permissions WHERE users_id = '$uid' LIMIT 1");
        if ($p_res && mysqli_num_rows($p_res) > 0) {
            $p_row      = mysqli_fetch_assoc($p_res);
            $can_edit   = (($p_row['can_edit'] ?? '') === 'on');
            $can_delete = (($p_row['can_delete'] ?? '') === 'on');
        } else {
            $p_res2 = mysqli_query($con, "SELECT can_edit, can_delete FROM permissions1 WHERE users_id = '$uid' LIMIT 1");
            if ($p_res2 && mysqli_num_rows($p_res2) > 0) {
                $p_row2     = mysqli_fetch_assoc($p_res2);
                $can_edit   = (($p_row2['can_edit'] ?? '') === 'on');
                $can_delete = (($p_row2['can_delete'] ?? '') === 'on');
            }
        }
    }
}

// ─── Fetch Association Details (Primary: l_association, Fallback: farmer_association) ──
$assoc_name     = 'Association #' . $AssocID;
$assoc_year     = '';
$assoc_subcity  = '';
$assoc_woreda   = '';
$assoc_finance  = '';
$assoc_worktype = '';
$assoc_code     = '';

if ($AssocID > 0) {
    $assoc_q = mysqli_query($con, "
        SELECT fa.*, s.subcityname, w.woredaname 
        FROM l_association fa 
        LEFT JOIN subcity s ON s.id = fa.subcity_id 
        LEFT JOIN woreda w ON w.id = fa.woreda_id 
        WHERE fa.id = '$AssocID' LIMIT 1
    ");
    if ($assoc_q && mysqli_num_rows($assoc_q) > 0) {
        $assoc_data     = mysqli_fetch_assoc($assoc_q);
        $assoc_name     = $assoc_data['association_name'] ?? ('Association #' . $AssocID);
        $assoc_year     = $assoc_data['association_year'] ?? '';
        $assoc_subcity  = $assoc_data['subcityname'] ?? '';
        $assoc_woreda   = $assoc_data['woredaname'] ?? '';
        $assoc_finance  = $assoc_data['finance'] ?? '';
        $assoc_worktype = $assoc_data['work_type'] ?? '';
        $assoc_code     = $assoc_data['code'] ?? '';
    } else {
        // Fallback to farmer_association
        $assoc_q2 = mysqli_query($con, "
            SELECT fa.*, s.subcityname, w.woredaname 
            FROM farmer_association fa 
            LEFT JOIN subcity s ON s.id = fa.subcity_id 
            LEFT JOIN woreda w ON w.id = fa.woreda_id 
            WHERE fa.id = '$AssocID' LIMIT 1
        ");
        if ($assoc_q2 && mysqli_num_rows($assoc_q2) > 0) {
            $assoc_data     = mysqli_fetch_assoc($assoc_q2);
            $assoc_name     = $assoc_data['association_name'] ?? ('Association #' . $AssocID);
            $assoc_year     = $assoc_data['association_year'] ?? '';
            $assoc_subcity  = $assoc_data['subcityname'] ?? '';
            $assoc_woreda   = $assoc_data['woredaname'] ?? '';
            $assoc_finance  = $assoc_data['finance'] ?? '';
            $assoc_worktype = $assoc_data['work_type'] ?? '';
            $assoc_code     = $assoc_data['code'] ?? '';
        }
    }
}

// Check which columns exist in l_associationmember
$has_zones = false;
$has_phone = false;
$col_check1 = mysqli_query($con, "SHOW COLUMNS FROM l_associationmember LIKE 'zones'");
if ($col_check1 && mysqli_num_rows($col_check1) > 0) $has_zones = true;
$col_check2 = mysqli_query($con, "SHOW COLUMNS FROM l_associationmember LIKE 'phone'");
if ($col_check2 && mysqli_num_rows($col_check2) > 0) $has_phone = true;

// ─── Modal Edit POST Handler ────────────────────────────────────────────────
if (isset($_POST['update_assoc_member'])) {
    if (!$can_edit) {
        header("Location: L_viewSingleAssociationMember.php?cid=$AssocID&del_err=1&dmsg=" . urlencode("Permission denied."));
        exit;
    }
    $rec_id     = intval($_POST['record_id']);
    $reg_status = mysqli_real_escape_string($con, trim($_POST['registered_status'] ?? ''));
    $zone       = mysqli_real_escape_string($con, trim($_POST['zones'] ?? ''));
    $phone      = mysqli_real_escape_string($con, trim($_POST['phone'] ?? ''));

    $owner_check = ($u_status === 'admin') ? "" : " AND users_id = '$uid'";
    
    $update_fields = ["registered_status = '$reg_status'"];
    if ($has_zones) $update_fields[] = "zones = '$zone'";
    if ($has_phone) $update_fields[] = "phone = '$phone'";

    $up_sql = "UPDATE l_associationmember SET " . implode(', ', $update_fields) . " WHERE id = '$rec_id' $owner_check";

    if (mysqli_query($con, $up_sql)) {
        header("Location: L_viewSingleAssociationMember.php?cid=$AssocID&del_ok=1&dmsg=" . urlencode("Member record updated successfully."));
    } else {
        header("Location: L_viewSingleAssociationMember.php?cid=$AssocID&del_err=1&dmsg=" . urlencode("Update error: " . mysqli_error($con)));
    }
    exit;
}

// ─── Handle Delete (GET) ────────────────────────────────────────────────────
$delete_msg = '';
if ((isset($_GET['del']) && !empty($_GET['del'])) || (isset($_GET['data']) && ($_GET['action'] ?? '') === 'del')) {
    $del_id = intval($_GET['del'] ?? $_GET['data']);
    if (!$can_delete) {
        $delete_msg = 'error:You do not have permission to delete records.';
    } else {
        $owner_check = ($u_status === 'admin') ? "" : " AND users_id = '$uid'";
        $del_q = mysqli_query($con, "DELETE FROM l_associationmember WHERE id = '$del_id' $owner_check");
        if ($del_q && mysqli_affected_rows($con) > 0) {
            $delete_msg = 'success:Member removed from association successfully.';
        } else {
            $delete_msg = 'error:Record could not be deleted or was already removed.';
        }
    }
    $qs = $_GET;
    unset($qs['del'], $qs['data'], $qs['action']);
    $type = strpos($delete_msg, 'success') === 0 ? 'del_ok' : 'del_err';
    $msg  = urlencode(substr($delete_msg, strpos($delete_msg, ':') + 1));
    header("Location: L_viewSingleAssociationMember.php?" . http_build_query($qs) . "&$type=1&dmsg=$msg");
    exit;
}

// ─── Helper function to resolve member details ──────────────────────────────
function getMemberDetails($con, $row) {
    $member_code = mysqli_real_escape_string($con, trim($row['member_id'] ?? ''));
    $status      = trim($row['registered_status'] ?? '');
    
    $fullname = '';
    $gender = '';
    $worktype = '';
    $workfield = '';
    $subcityname = '';
    $woredaname = '';
    $phone = $row['phone'] ?? '';
    $zone = $row['zones'] ?? '';

    $m_data = null;

    if ($status === "አርሶ አደር") {
        $q = mysqli_query($con, "
            SELECT f.*, s.subcityname, wr.woredaname 
            FROM farmersdb f 
            LEFT JOIN subcity s ON f.subcity_id = s.id 
            LEFT JOIN woreda wr ON f.woreda_id = wr.id 
            WHERE f.reg_code_no = '$member_code' LIMIT 1
        ");
        if ($q && mysqli_num_rows($q) > 0) $m_data = mysqli_fetch_assoc($q);
    } elseif ($status === "የአርሶ አደር ቤተሰብ") {
        $q = mysqli_query($con, "
            SELECT f.*, s.subcityname, wr.woredaname 
            FROM farmerfamilydb f 
            LEFT JOIN subcity s ON f.subcity_id = s.id 
            LEFT JOIN woreda wr ON f.woreda_id = wr.id 
            WHERE f.reg_code_no = '$member_code' LIMIT 1
        ");
        if ($q && mysqli_num_rows($q) > 0) $m_data = mysqli_fetch_assoc($q);
    } else {
        // Primary for LD: l_userinformation
        $q = mysqli_query($con, "
            SELECT f.*, s.subcityname, wr.woredaname 
            FROM l_userinformation f 
            LEFT JOIN subcity s ON f.subcity_id = s.id 
            LEFT JOIN woreda wr ON f.woreda_id = wr.id 
            WHERE f.reg_code_no = '$member_code' LIMIT 1
        ");
        if ($q && mysqli_num_rows($q) > 0) {
            $m_data = mysqli_fetch_assoc($q);
        } else {
            $q2 = mysqli_query($con, "
                SELECT f.*, s.subcityname, wr.woredaname 
                FROM farmersdb f 
                LEFT JOIN subcity s ON f.subcity_id = s.id 
                LEFT JOIN woreda wr ON f.woreda_id = wr.id 
                WHERE f.reg_code_no = '$member_code' LIMIT 1
            ");
            if ($q2 && mysqli_num_rows($q2) > 0) $m_data = mysqli_fetch_assoc($q2);
        }
    }

    if ($m_data) {
        $fullname    = $m_data['fullname'] ?? '';
        $gender      = $m_data['gender'] ?? '';
        $worktype    = $m_data['work_type'] ?? '';
        $workfield   = $m_data['blocks'] ?? ($m_data['work_field_wants_engage'] ?? '');
        $subcityname = $m_data['subcityname'] ?? '';
        $woredaname  = $m_data['woredaname'] ?? '';
        if (empty($phone)) {
            $phone = $m_data['phone'] ?? ($m_data['c_phone_no'] ?? '');
        }
        if (empty($zone)) {
            $zone = $m_data['blocks'] ?? ($m_data['c_seferi'] ?? '');
        }
    }

    // Fallback subcity and woreda from l_associationmember itself if still empty
    if (empty($subcityname) && !empty($row['subcity_id'])) {
        $sc_id = intval($row['subcity_id']);
        $sc_q = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id = '$sc_id' LIMIT 1");
        if ($sc_q && $sc_r = mysqli_fetch_assoc($sc_q)) $subcityname = $sc_r['subcityname'];
    }
    if (empty($woredaname) && !empty($row['woreda_id'])) {
        $wd_id = intval($row['woreda_id']);
        $wd_q = mysqli_query($con, "SELECT woredaname FROM woreda WHERE id = '$wd_id' LIMIT 1");
        if ($wd_q && $wd_r = mysqli_fetch_assoc($wd_q)) $woredaname = $wd_r['woredaname'];
    }

    return [
        'fullname'    => $fullname ?: ($member_code ?: 'N/A'),
        'gender'      => $gender ?: '-',
        'worktype'    => $worktype ?: '-',
        'workfield'   => $workfield ?: '-',
        'subcityname' => $subcityname ?: 'N/A',
        'woredaname'  => $woredaname ?: 'N/A',
        'phone'       => $phone ?: '-',
        'zone'        => $zone ?: '-'
    ];
}

// ─── Filters & Server-side Pagination ───────────────────────────────────────
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page          = max(1, (int)($_GET['page'] ?? 1));
$search        = trim($_GET['search'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_gender = trim($_GET['gender'] ?? '');

$where_parts = [];
$where_parts[] = "t.assoc_id = '$AssocID'";

if ($u_status !== 'admin') {
    if ($u_woreda_id > 0) {
        $where_parts[] = "(t.woreda_id = '$u_woreda_id' OR t.users_id = '$uid')";
    } else {
        $where_parts[] = "t.users_id = '$uid'";
    }
}

if (!empty($filter_status) && $filter_status !== 'All') {
    $st_esc = mysqli_real_escape_string($con, $filter_status);
    $where_parts[] = "t.registered_status = '$st_esc'";
}

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($con, $search);
    $matched_codes = [];
    $name_q1 = mysqli_query($con, "SELECT reg_code_no FROM l_userinformation WHERE fullname LIKE '%$search_escaped%' LIMIT 50");
    if ($name_q1) { while($nr = mysqli_fetch_assoc($name_q1)) { $matched_codes[] = "'" . mysqli_real_escape_string($con, $nr['reg_code_no']) . "'"; } }
    $name_q2 = mysqli_query($con, "SELECT reg_code_no FROM farmersdb WHERE fullname LIKE '%$search_escaped%' LIMIT 50");
    if ($name_q2) { while($nr = mysqli_fetch_assoc($name_q2)) { $matched_codes[] = "'" . mysqli_real_escape_string($con, $nr['reg_code_no']) . "'"; } }
    $name_q3 = mysqli_query($con, "SELECT reg_code_no FROM farmerfamilydb WHERE fullname LIKE '%$search_escaped%' LIMIT 50");
    if ($name_q3) { while($nr = mysqli_fetch_assoc($name_q3)) { $matched_codes[] = "'" . mysqli_real_escape_string($con, $nr['reg_code_no']) . "'"; } }

    $name_in = !empty($matched_codes) ? " OR t.member_id IN (" . implode(',', array_unique($matched_codes)) . ")" : "";
    
    $zone_phone_search = "";
    if ($has_phone) $zone_phone_search .= " OR t.phone LIKE '%$search_escaped%'";
    if ($has_zones) $zone_phone_search .= " OR t.zones LIKE '%$search_escaped%'";
    
    $where_parts[] = "(t.code LIKE '%$search_escaped%' OR t.member_id LIKE '%$search_escaped%' OR t.registered_status LIKE '%$search_escaped%' $zone_phone_search $name_in)";
}

if (!empty($filter_gender) && $filter_gender !== 'All') {
    $g_esc = mysqli_real_escape_string($con, $filter_gender);
    $g_codes = [];
    $gq1 = mysqli_query($con, "SELECT reg_code_no FROM l_userinformation WHERE gender = '$g_esc' LIMIT 200");
    if ($gq1) { while($r = mysqli_fetch_assoc($gq1)) { $g_codes[] = "'" . mysqli_real_escape_string($con, $r['reg_code_no']) . "'"; } }
    $gq2 = mysqli_query($con, "SELECT reg_code_no FROM farmersdb WHERE gender = '$g_esc' LIMIT 200");
    if ($gq2) { while($r = mysqli_fetch_assoc($gq2)) { $g_codes[] = "'" . mysqli_real_escape_string($con, $r['reg_code_no']) . "'"; } }
    $gq3 = mysqli_query($con, "SELECT reg_code_no FROM farmerfamilydb WHERE gender = '$g_esc' LIMIT 200");
    if ($gq3) { while($r = mysqli_fetch_assoc($gq3)) { $g_codes[] = "'" . mysqli_real_escape_string($con, $r['reg_code_no']) . "'"; } }
    if (!empty($g_codes)) {
        $where_parts[] = "t.member_id IN (" . implode(',', array_unique($g_codes)) . ")";
    } else {
        $where_parts[] = "1=0";
    }
}

$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// ─── Instant CSV Export ─────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $export_query = mysqli_query($con, "
        SELECT t.* 
        FROM l_associationmember t
        $where_sql
        ORDER BY t.id DESC
    ");

    $safe_assoc_file = preg_replace('/[^A-Za-z0-9_-]/', '_', $assoc_name) ?: 'association';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ld_association_members_' . $safe_assoc_file . '_' . date('Y-m-d_His') . '.csv');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out, ['#', 'Subscriber Status', 'Member Code', 'Full Name', 'Gender', 'Work Type', 'Work Field', 'Subcity', 'Woreda', 'Zone / Block', 'Phone', 'Association Name', 'Year']);

    $n = 0;
    while ($row = mysqli_fetch_assoc($export_query)) {
        $n++;
        $m = getMemberDetails($con, $row);
        fputcsv($out, [
            $n,
            $row['registered_status'] ?? '',
            $row['code'] ?? '',
            $m['fullname'],
            $m['gender'],
            $m['worktype'],
            $m['workfield'],
            $m['subcityname'],
            $m['woredaname'],
            $m['zone'],
            $m['phone'],
            $assoc_name,
            $assoc_year
        ]);
    }
    fclose($out);
    exit;
}

// ─── Total Count & Pagination ───────────────────────────────────────────────
$count_result = mysqli_query($con, "SELECT COUNT(*) FROM l_associationmember t $where_sql");
$total_rows   = $count_result ? (int)mysqli_fetch_row($count_result)[0] : 0;
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// ─── Fetch Records ──────────────────────────────────────────────────────────
$records = [];
$q = mysqli_query($con, "
    SELECT t.* 
    FROM l_associationmember t
    $where_sql
    ORDER BY t.id DESC
    LIMIT $per_page OFFSET $offset
");
if ($q) {
    while ($row = mysqli_fetch_assoc($q)) {
        $records[] = $row;
    }
}

// ─── Live Stats Calculation for Association ─────────────────────────────────
$where_base_parts = ["t.assoc_id = '$AssocID'"];
if ($u_status !== 'admin') {
    if ($u_woreda_id > 0) {
        $where_base_parts[] = "(t.woreda_id = '$u_woreda_id' OR t.users_id = '$uid')";
    } else {
        $where_base_parts[] = "t.users_id = '$uid'";
    }
}
$where_base_sql = "WHERE " . implode(' AND ', $where_base_parts);

$all_assoc_members_q = mysqli_query($con, "SELECT member_id, registered_status FROM l_associationmember t $where_base_sql");
$count_male   = 0;
$count_female = 0;
$count_total  = 0;
if ($all_assoc_members_q) {
    while ($am = mysqli_fetch_assoc($all_assoc_members_q)) {
        $count_total++;
        $m_id = mysqli_real_escape_string($con, $am['member_id']);
        $st   = $am['registered_status'];
        $tbl  = ($st === 'አርሶ አደር') ? 'farmersdb' : (($st === 'የአርሶ አደር ቤተሰብ') ? 'farmerfamilydb' : 'l_userinformation');
        $g_res = mysqli_query($con, "SELECT gender FROM $tbl WHERE reg_code_no = '$m_id' LIMIT 1");
        $g_val = '';
        if ($g_res && $gr = mysqli_fetch_assoc($g_res)) {
            $g_val = strtolower($gr['gender'] ?? '');
        } else {
            // Fallback check in l_userinformation / farmersdb
            $g_res2 = mysqli_query($con, "SELECT gender FROM l_userinformation WHERE reg_code_no = '$m_id' LIMIT 1");
            if ($g_res2 && $gr2 = mysqli_fetch_assoc($g_res2)) {
                $g_val = strtolower($gr2['gender'] ?? '');
            }
        }
        if ($g_val === 'male' || $g_val === 'ወንድ') {
            $count_male++;
        } elseif ($g_val === 'female' || $g_val === 'ሴት') {
            $count_female++;
        }
    }
}
$stats = ['total' => $count_total, 'males' => $count_male, 'females' => $count_female];

// Distinct statuses for filter
$status_q = mysqli_query($con, "
    SELECT DISTINCT registered_status 
    FROM l_associationmember 
    WHERE assoc_id = '$AssocID' AND registered_status IS NOT NULL AND registered_status != ''
    ORDER BY registered_status
");
$statuses_list = [];
if ($status_q) {
    while ($sq = mysqli_fetch_assoc($status_q)) {
        $statuses_list[] = $sq['registered_status'];
    }
}
if (empty($statuses_list)) {
    $statuses_list = ['የተጠቃሚ መረጃ', 'አርሶ አደር', 'የአርሶ አደር ቤተሰብ'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($assoc_name) ?> - LD Association Members | FUADIMS</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root {
      --brand: #008785;
      --brand-dark: #006866;
      --brand-light: #e6f6f5;
      --text: #0f172a;
      --muted: #64748b;
      --border: #e2e8f0;
      --bg: #f1f5f9;
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif !important; background: var(--bg); }

    /* Page card */
    .page-card { background:#fff; border-radius:14px; border:1px solid var(--border);
                 box-shadow:0 2px 8px rgba(15,23,42,.05); margin-bottom:20px; overflow:hidden; }
    .page-card .card-header-custom {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    }
    .page-card .card-header-custom h2 { color:#fff; margin:0; font-size:18px; font-weight:700; }
    .page-card .card-header-custom p  { color:#c7eeec; margin:0; font-size:13px; }

    .btn-tbl-action { width:30px; height:30px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; text-decoration:none !important; transition:all .2s; font-size:12px; border:none; cursor:pointer; }
    .btn-tbl-action.edit { background: #e0f2fe; color: #0284c7; }
    .btn-tbl-action.edit:hover { background: #0284c7; color: #fff; }
    .btn-tbl-action.del { background: #fee2e2; color: #dc2626; margin-left:4px; }
    .btn-tbl-action.del:hover { background: #dc2626; color: #fff; }

    /* Flash notification */
    .flash-alert { padding:11px 18px; border-radius:10px; font-size:13px; font-weight:600;
                   margin-bottom:0; display:flex; align-items:center; gap:8px; }
    .flash-alert.success { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
    .flash-alert.error   { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }

    .stat-chip { background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.2);
                 border-radius:9999px; padding:4px 14px; color:#fff;
                 font-size:12.5px; font-weight:600; white-space:nowrap; }

    /* Toolbar */
    .toolbar { padding:16px 20px; border-bottom:1px solid var(--border);
               display:flex; align-items:center; gap:10px; flex-wrap:wrap; background:#fafcfd; }
    .toolbar input[type=text], .toolbar select {
      border:1px solid var(--border); border-radius:8px; padding:7px 12px;
      font-size:13px; background:#fff; color:var(--text); outline:none;
      transition:border-color .2s;
    }
    .toolbar input[type=text]:focus, .toolbar select:focus { border-color:var(--brand); }
    .search-wrap { position:relative; flex:1; min-width:180px; max-width:280px; }
    .search-wrap i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); }
    .search-wrap input { padding-left:32px; width:100%; }

    .btn-brand { background:var(--brand); color:#fff; border:none; border-radius:8px;
                 padding:7px 18px; font-size:13px; font-weight:600; cursor:pointer;
                 transition:background .2s; display:inline-flex; align-items:center; gap:6px; text-decoration:none !important; }
    .btn-brand:hover { background:var(--brand-dark); color:#fff; }
    .btn-outline-brand { background:#fff; color:var(--brand); border:1.5px solid var(--brand);
                         border-radius:8px; padding:6px 16px; font-size:13px; font-weight:600;
                         cursor:pointer; transition:all .2s; text-decoration:none !important; display:inline-flex; align-items:center; gap:6px; }
    .btn-outline-brand:hover { background:var(--brand-light); }
    .btn-export { background:#fff; color:#0f766e; border:1.5px solid #0f766e; border-radius:8px; padding:6px 14px; font-size:13px; font-weight:600; text-decoration:none !important; display:inline-flex; align-items:center; gap:6px; transition:all .2s; }
    .btn-export:hover { background:#0f766e; color:#fff; }

    /* Table */
    .table-wrap { overflow-x:auto; }
    table.modern { width:100%; border-collapse:collapse; }
    table.modern thead th {
      background:#f8fafc; color:var(--muted); font-size:11.5px; font-weight:700;
      text-transform:uppercase; letter-spacing:.5px;
      padding:11px 14px; border-bottom:2px solid var(--border); white-space:nowrap;
    }
    table.modern tbody td { padding:11px 14px; font-size:13px; border-bottom:1px solid #f1f5f9; vertical-align:middle; color:var(--text); }
    table.modern tbody tr:hover { background:#f8fafc; }
    table.modern tbody tr:last-child td { border-bottom:none; }

    /* Badges */
    .badge-pill { display:inline-block; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; }
    .badge-male     { background:#e0f2fe; color:#0369a1; }
    .badge-female   { background:#fce7f3; color:#be185d; }
    .badge-subcity  { background:#ecfdf5; color:#065f46; font-weight:600; }
    .badge-woreda   { background:#f1f5f9; color:#475569; font-weight:600; }
    .badge-status   { background:#eff6ff; color:#1d4ed8; font-weight:600; }

    /* Pagination */
    .pagination-wrap { padding:14px 20px; border-top:1px solid var(--border);
                       display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; }
    .pagination-info { font-size:13px; color:var(--muted); }
    .pagination-nav { display:flex; gap:4px; align-items:center; flex-wrap:wrap; }
    .pag-btn { display:inline-flex; align-items:center; justify-content:center;
               min-width:34px; height:34px; padding:0 10px;
               border-radius:8px; border:1px solid var(--border); background:#fff;
               font-size:13px; font-weight:600; color:var(--text); text-decoration:none !important;
               transition:all .2s; }
    .pag-btn:hover { border-color:var(--brand); color:var(--brand); }
    .pag-btn.active { background:var(--brand); color:#fff; border-color:var(--brand); }
    .pag-btn.disabled { opacity:.4; pointer-events:none; }

    /* Empty state */
    .no-results { text-align:center; padding:48px 20px; color:var(--muted); }
    .no-results i { font-size:36px; margin-bottom:12px; color:#cbd5e1; }
    .no-results p { font-size:14px; margin:0; }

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
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header pb-0">
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-users mr-2" style="color:var(--brand);"></i>የማህበር አባላት መረጃ (LD Association Members)
            </h4>
            <small class="text-muted">
              ማህበር (Association): <strong style="color:var(--brand-dark);"><?= htmlspecialchars($assoc_name) ?></strong>
              <?php if (!empty($assoc_year)): ?> &bull; ዓ.ም (Year): <strong><?= htmlspecialchars($assoc_year) ?></strong><?php endif; ?>
              <?php if (!empty($assoc_subcity)): ?> &bull; ክፍለ ከተማ (Subcity): <?= htmlspecialchars($assoc_subcity) ?><?php endif; ?>
              <?php if (!empty($assoc_woreda)): ?> &bull; ወረዳ (Woreda): <?= htmlspecialchars($assoc_woreda) ?><?php endif; ?>
            </small>
          </div>
          <div class="d-flex align-items-center gap-2">
            <a href="L_viewAssociation.php" class="btn-outline-brand">
              <i class="fas fa-arrow-left"></i> ወደ ማህበራት ዝርዝር (Back)
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['export'=>'csv', 'cid'=>$AssocID])) ?>" class="btn-export">
              <i class="fas fa-file-csv"></i> Export CSV
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="content">
      <div class="container-fluid">

        <?php if (!empty($_GET['del_ok']) || !empty($_GET['del_err'])): ?>
          <div class="flash-alert <?= !empty($_GET['del_ok']) ? 'success' : 'error' ?> mb-3">
            <i class="fas <?= !empty($_GET['del_ok']) ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
            <?= htmlspecialchars($_GET['dmsg'] ?? (!empty($_GET['del_ok']) ? 'Operation completed successfully.' : 'Operation failed.')) ?>
          </div>
        <?php endif; ?>

        <div class="page-card">

          <!-- Card Header with Gradient and Live Stats -->
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-id-badge mr-2"></i><?= htmlspecialchars($assoc_name) ?></h2>
              <p>Total <?= number_format($total_rows) ?> registered members matching criteria</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-users mr-1"></i><?= number_format((int)$stats['total']) ?> Total</span>
              <span class="stat-chip"><i class="fas fa-male mr-1"></i><?= number_format((int)$stats['males']) ?> Male</span>
              <span class="stat-chip"><i class="fas fa-female mr-1"></i><?= number_format((int)$stats['females']) ?> Female</span>
            </div>
          </div>

          <!-- Toolbar: Search + Multi-Filters -->
          <form method="GET" action="L_viewSingleAssociationMember.php" id="filterForm">
            <input type="hidden" name="cid" value="<?= $AssocID ?>">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search name, code, phone, block…" value="<?= htmlspecialchars($search) ?>">
              </div>

              <!-- Woreda Tag Indicator -->
              <?php if (!empty($u_woredaname)): ?>
                <span class="stat-chip" style="background:#008785; color:#fff; border-radius:8px; padding:6px 12px; font-size:13px;" title="Data scoped to this Woreda">
                  <i class="fas fa-map-marker-alt mr-1"></i>Woreda <?= htmlspecialchars($u_woredaname) ?>
                </span>
              <?php endif; ?>

              <!-- Subscriber Status Filter -->
              <select name="status" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Member Statuses</option>
                <?php foreach ($statuses_list as $stt): ?>
                  <option value="<?= htmlspecialchars($stt) ?>" <?= $filter_status === $stt ? 'selected' : '' ?>>
                    <?= htmlspecialchars($stt) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <!-- Gender Filter -->
              <select name="gender" onchange="document.getElementById('filterForm').submit()">
                <option value="All">All Genders</option>
                <option value="male" <?= strtolower($filter_gender) === 'male' ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= strtolower($filter_gender) === 'female' ? 'selected' : '' ?>>Female</option>
              </select>

              <!-- Per Page -->
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach ([10, 25, 50, 100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page == $pp ? 'selected' : '' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>

              <button type="submit" class="btn-brand">
                <i class="fas fa-search"></i> Search
              </button>

              <?php if (!empty($search) || ($filter_status !== '' && $filter_status !== 'All') || ($filter_gender !== '' && $filter_gender !== 'All')): ?>
                <a href="L_viewSingleAssociationMember.php?cid=<?= $AssocID ?>" class="btn-outline-brand">
                  <i class="fas fa-times"></i> Clear
                </a>
              <?php endif; ?>

              <input type="hidden" name="page" value="1">
            </div>
          </form>

          <!-- Table -->
          <div class="table-wrap">
            <table class="modern">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Subscriber Status</th>
                  <th>Member Code</th>
                  <th>Full Name</th>
                  <th>Gender</th>
                  <th>Work Type</th>
                  <th>Work Field / Block</th>
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Zone / Seferi</th>
                  <th>Phone</th>
                  <?php if ($can_edit || $can_delete): ?>
                    <th style="text-align:center;">Action</th>
                  <?php endif; ?>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($records)): ?>
                  <tr>
                    <td colspan="<?= ($can_edit || $can_delete) ? 12 : 11 ?>">
                      <div class="no-results">
                        <i class="fas fa-search d-block"></i>
                        <p>No members found<?= !empty($search) ? ' for "'.htmlspecialchars($search).'"' : '' ?> in this association.</p>
                      </div>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php 
                    $row_num = $offset; 
                    foreach ($records as $row): 
                      $row_num++;
                      $m = getMemberDetails($con, $row);
                      $gender_val   = strtolower($m['gender'] ?? '');
                      $gender_badge = ($gender_val === 'female' || $gender_val === 'ሴት') ? 'badge-female' : (($gender_val === 'male' || $gender_val === 'ወንድ') ? 'badge-male' : 'badge-woreda');
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $row_num ?></td>
                      <td>
                        <span class="badge-pill badge-status">
                          <?= htmlspecialchars($row['registered_status'] ?: 'አባል') ?>
                        </span>
                      </td>
                      <td>
                        <code style="background:#f1f5f9; padding:2px 6px; border-radius:4px; font-size:11.5px; color:#475569; font-weight:600;">
                          <?= htmlspecialchars($row['code'] ?: ($row['member_id'] ?: '-')) ?>
                        </code>
                      </td>
                      <td>
                        <div style="font-weight:600; font-size:13.5px; color:#0f172a;">
                          <?= htmlspecialchars($m['fullname']) ?>
                        </div>
                      </td>
                      <td>
                        <span class="badge-pill <?= $gender_badge ?>">
                          <?= htmlspecialchars(ucfirst($m['gender'] ?? '-')) ?>
                        </span>
                      </td>
                      <td>
                        <span style="font-weight:500; color:#334155;">
                          <?= htmlspecialchars($m['worktype'] ?: '-') ?>
                        </span>
                      </td>
                      <td style="color:#64748b; font-size:12.5px;">
                        <?= htmlspecialchars($m['workfield'] ?: '-') ?>
                      </td>
                      <td>
                        <span class="badge-pill badge-subcity">
                          <?= htmlspecialchars($m['subcityname'] ?: 'N/A') ?>
                        </span>
                      </td>
                      <td>
                        <span class="badge-pill badge-woreda">
                          <?= htmlspecialchars($m['woredaname'] ?: 'N/A') ?>
                        </span>
                      </td>
                      <td style="color:#64748b; font-size:12.5px;">
                        <?= htmlspecialchars($m['zone'] ?: '-') ?>
                      </td>
                      <td style="font-size:12.5px; color:#475569;">
                        <?= htmlspecialchars($m['phone'] ?: '-') ?>
                      </td>
                      <?php if ($can_edit || $can_delete): ?>
                        <td style="text-align:center; white-space:nowrap;">
                          <?php if ($can_edit): ?>
                            <button type="button" class="btn-tbl-action edit" title="Edit Member Details"
                              data-id="<?= $row['id'] ?>"
                              data-code="<?= htmlspecialchars($row['code'] ?: ($row['member_id'] ?? ''), ENT_QUOTES) ?>"
                              data-fullname="<?= htmlspecialchars($m['fullname'] ?? '', ENT_QUOTES) ?>"
                              data-status="<?= htmlspecialchars($row['registered_status'] ?? '', ENT_QUOTES) ?>"
                              data-zone="<?= htmlspecialchars($m['zone'] ?? '', ENT_QUOTES) ?>"
                              data-phone="<?= htmlspecialchars($m['phone'] ?? '', ENT_QUOTES) ?>"
                              onclick="openEditMemberModal(this)">
                              <i class="fas fa-edit"></i>
                            </button>
                          <?php endif; ?>
                          <?php if ($can_delete): ?>
                            <a href="L_viewSingleAssociationMember.php?<?= http_build_query(array_merge(array_diff_key($_GET, ['del'=>1,'del_ok'=>1,'del_err'=>1,'dmsg'=>1]), ['cid'=>$AssocID])) ?>&del=<?= $row['id'] ?>"
                               class="btn-tbl-action del" title="Remove Member"
                               onclick="return confirm('Are you sure you want to remove <?= addslashes(htmlspecialchars($m['fullname'])) ?> from this association?')">
                              <i class="fas fa-trash-alt"></i>
                            </a>
                          <?php endif; ?>
                        </td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination Footer -->
          <div class="pagination-wrap">
            <div class="pagination-info">
              Showing <strong><?= $total_rows > 0 ? ($offset + 1) : 0 ?>–<?= min($offset + $per_page, $total_rows) ?></strong>
              of <strong><?= number_format($total_rows) ?></strong> records
            </div>

            <div class="pagination-nav">
              <!-- First & Prev -->
              <a href="?<?= http_build_query(array_merge($_GET, ['cid'=>$AssocID, 'page'=>1])) ?>"
                 class="pag-btn <?= $page<=1?'disabled':'' ?>" title="First Page">
                <i class="fas fa-angle-double-left"></i>
              </a>
              <a href="?<?= http_build_query(array_merge($_GET, ['cid'=>$AssocID, 'page'=>max(1,$page-1)])) ?>"
                 class="pag-btn <?= $page<=1?'disabled':'' ?>" title="Previous Page">
                <i class="fas fa-angle-left"></i>
              </a>

              <!-- Page numbers (window of 5 pages) -->
              <?php
                $start_page = max(1, $page - 2);
                $end_page   = min($total_pages, $page + 2);
                for ($p = $start_page; $p <= $end_page; $p++):
              ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['cid'=>$AssocID, 'page'=>$p])) ?>"
                   class="pag-btn <?= $p==$page?'active':'' ?>">
                  <?= $p ?>
                </a>
              <?php endfor; ?>

              <!-- Next & Last -->
              <a href="?<?= http_build_query(array_merge($_GET, ['cid'=>$AssocID, 'page'=>min($total_pages,$page+1)])) ?>"
                 class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>" title="Next Page">
                <i class="fas fa-angle-right"></i>
              </a>
              <a href="?<?= http_build_query(array_merge($_GET, ['cid'=>$AssocID, 'page'=>$total_pages])) ?>"
                 class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>" title="Last Page">
                <i class="fas fa-angle-double-right"></i>
              </a>
            </div>
          </div>

        </div><!-- /.page-card -->
      </div>
    </div>
  </div>

  <!-- ========================================================================= -->
  <!-- Professional Edit Modal for Association Member                             -->
  <!-- ========================================================================= -->
  <div class="modal fade modal-modern" id="editMemberModal" tabindex="-1" role="dialog" aria-labelledby="editMemberModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
      <div class="modal-content">
        
        <!-- Modal Header -->
        <div class="modal-header">
          <div class="d-flex align-items-center">
            <div class="modal-header-icon-box">
              <i class="fas fa-user-edit"></i>
            </div>
            <div>
              <h5 class="modal-title font-weight-bold mb-1" id="editMemberModalLabel" style="font-size:16px; letter-spacing:-0.2px;">
                የአባል መረጃ ማስተካከል &bull; Edit Association Member
              </h5>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge-header-info">
                  <i class="fas fa-barcode"></i> <span id="mem_badge_code">Code: -</span>
                </span>
                <span class="badge-header-info">
                  <i class="fas fa-user"></i> <span id="mem_badge_name">Name: -</span>
                </span>
              </div>
            </div>
          </div>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <!-- Modal Form -->
        <form action="L_viewSingleAssociationMember.php?cid=<?= $AssocID ?>" method="POST" id="editMemberForm">
          <input type="hidden" name="record_id" id="mem_record_id">

          <div class="modal-body px-4 py-3" style="max-height: calc(85vh - 140px); overflow-y: auto;">
            
            <!-- SECTION 1: Member Data -->
            <div class="modal-section-card">
              <div class="modal-section-title">
                <i class="fas fa-id-card"></i> 1. የአባል መረጃ (Member Data)
              </div>
              
              <div class="row">
                <div class="col-md-6 form-group mb-3">
                  <label class="form-label-modern"><i class="fas fa-user"></i> ሙሉ ስም (Full Name)</label>
                  <input type="text" id="mem_fullname" class="form-control-modern" readonly style="background:#f8fafc; color:#475569;">
                </div>

                <div class="col-md-6 form-group mb-3">
                  <label class="form-label-modern"><i class="fas fa-tag"></i> የተመዝጋቢ ሁኔታ (Subscriber Status)</label>
                  <select name="registered_status" id="mem_reg_status" class="form-control-modern" required>
                    <?php foreach ($statuses_list as $stt): ?>
                      <option value="<?= htmlspecialchars($stt) ?>"><?= htmlspecialchars($stt) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6 form-group mb-2">
                  <label class="form-label-modern"><i class="fas fa-map-marker-alt"></i> ዞን / ሰፈር / ብሎክ (Zone / Seferi / Block)</label>
                  <input type="text" name="zones" id="mem_zones" class="form-control-modern" placeholder="Zone / Seferi / Block">
                </div>
                <div class="col-md-6 form-group mb-2">
                  <label class="form-label-modern"><i class="fas fa-phone"></i> ስልክ ቁጥር (Phone)</label>
                  <input type="text" name="phone" id="mem_phone" class="form-control-modern" placeholder="09...">
                </div>
              </div>
            </div>

            <!-- SECTION 2: Association Context -->
            <div class="modal-section-card mb-0">
              <div class="modal-section-title">
                <i class="fas fa-building"></i> 2. የተመደበበት ማህበር (Assigned Association)
              </div>

              <div class="row">
                <div class="col-md-8 form-group mb-2">
                  <label class="form-label-modern"><i class="fas fa-users"></i> የማህበር ስም (Association Name)</label>
                  <input type="text" class="form-control-modern" value="<?= htmlspecialchars($assoc_name) ?>" readonly style="background:#f8fafc; color:#475569;">
                </div>

                <div class="col-md-4 form-group mb-2">
                  <label class="form-label-modern"><i class="far fa-calendar-alt"></i> ዓ/ም (Year)</label>
                  <input type="text" class="form-control-modern" value="<?= htmlspecialchars($assoc_year ?: '-') ?>" readonly style="background:#f8fafc; color:#475569;">
                </div>
              </div>
            </div>

          </div>

          <!-- Modal Footer -->
          <div class="modal-footer-modern">
            <button type="button" class="btn-cancel-modern" data-dismiss="modal">
              <i class="fas fa-times mr-1"></i> Cancel / ሰርዝ
            </button>
            <button type="submit" name="update_assoc_member" class="btn-save-modern">
              <i class="fas fa-check-circle mr-1"></i> Save Changes / ለውጦችን መዝግብ
            </button>
          </div>
        </form>

      </div>
    </div>
  </div>

  <script>
  function openEditMemberModal(btn) {
    var recId    = btn.getAttribute('data-id') || '';
    var code     = btn.getAttribute('data-code') || ('#' + recId);
    var fullname = btn.getAttribute('data-fullname') || 'N/A';
    var status   = btn.getAttribute('data-status') || '';
    var zone     = btn.getAttribute('data-zone') || '';
    var phone    = btn.getAttribute('data-phone') || '';

    document.getElementById('mem_record_id').value = recId;
    document.getElementById('mem_badge_code').textContent = 'Code: ' + code;
    document.getElementById('mem_badge_name').textContent = fullname;

    document.getElementById('mem_fullname').value = fullname;
    document.getElementById('mem_zones').value = zone;
    document.getElementById('mem_phone').value = phone;

    var sSel = document.getElementById('mem_reg_status');
    if (sSel) {
      for (var i = 0; i < sSel.options.length; i++) {
        if (sSel.options[i].value === status) {
          sSel.selectedIndex = i;
          break;
        }
      }
    }

    $('#editMemberModal').modal('show');
  }
  </script>

  <?php include("includes/footer.php"); ?>
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.js"></script>
<script>
// Live search with debounce — auto submits form after 400ms without typing
var searchTimer;
var searchInput = document.getElementById('searchInput');
if (searchInput) {
  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      var p = document.querySelector('input[name="page"]');
      if (p) p.value = 1;
      document.getElementById('filterForm').submit();
    }, 400);
  });
}
</script>
</body>
</html>