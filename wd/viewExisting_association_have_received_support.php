<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$uid = $_SESSION['id'] ?? '';

// ─── DFR Permission Resolution ───────────────────────────────────────────────
$can_edit   = false;
$can_delete = false;
$woredas    = 0;

if (!empty($uid)) {
    $u_res   = mysqli_query($con, "SELECT userStatus, woreda_id FROM users WHERE id = '$uid' LIMIT 1");
    $u_row   = mysqli_fetch_assoc($u_res);
    $u_status = $u_row['userStatus'] ?? '';
    $woredas  = (int)($u_row['woreda_id'] ?? 0);
    if ($u_status === 'admin') {
        $can_edit   = true;
        $can_delete = true;
    } else {
        $p_res = mysqli_query($con, "SELECT can_edit, can_delete FROM permissions1 WHERE users_id = '$uid' LIMIT 1");
        if ($p_res && mysqli_num_rows($p_res) > 0) {
            $p_row      = mysqli_fetch_assoc($p_res);
            $can_edit   = ($p_row['can_edit']   === 'on');
            $can_delete = ($p_row['can_delete']  === 'on');
        }
    }
}
// ─────────────────────────────────────────────────────────────────────────────

if (empty($_SESSION['wadmin'])) { header('location:../index.php'); exit; }

// ─── Delete Handling ─────────────────────────────────────────────────────────
if (isset($_GET["dfr_del"]) && !empty($_GET["dfr_del"])) {
    if (!$can_delete) {
        $_SESSION["dfr_flash"] = '<div class="flash-dfr err"><i class="fas fa-ban"></i> Permission denied: You cannot delete records.</div>';
        header('Location: viewExisting_association_have_received_support.php'); exit;
    }
    $del_id = intval($_GET["dfr_del"]);
    mysqli_query($con, "DELETE FROM association_recieved_support WHERE id='$del_id'");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Record deleted successfully.</div>';
    header("Location: viewExisting_association_have_received_support.php"); exit;
}

// ─── Update Handling ─────────────────────────────────────────────────────────
if (isset($_POST["dfr_update"]) && $_POST["dfr_update"] === "existsupport") {
    if (!$can_edit) {
        $_SESSION['dfr_flash'] = '<div class="flash-dfr err"><i class="fas fa-exclamation-triangle"></i> You do not have permission to edit records.</div>';
        header('Location: viewExisting_association_have_received_support.php'); exit;
    }
    $eid = intval($_POST["dfr_id"]);
    $sy  = mysqli_real_escape_string($con, trim($_POST["support_year"] ?? ""));
    $mgd = mysqli_real_escape_string($con, trim($_POST["money_given_directly"] ?? ""));
    $mgi = mysqli_real_escape_string($con, trim($_POST["money_given_indirect"] ?? ""));
    $ad  = mysqli_real_escape_string($con, trim($_POST["amount_deposit"] ?? ""));
    $rl  = mysqli_real_escape_string($con, trim($_POST["repayment_loan"] ?? ""));

    mysqli_query($con, "UPDATE association_recieved_support SET 
        support_year='$sy', 
        money_given_directly='$mgd', 
        money_given_indirect='$mgi', 
        amount_deposit='$ad', 
        repayment_loan='$rl' 
        WHERE id='$eid'");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Record updated successfully.</div>';
    header("Location: viewExisting_association_have_received_support.php"); exit;
}

// ─── Query Parameters & Woreda-scoping ───────────────────────────────────────
$per_page = in_array((int)($_GET['per_page'] ?? 25), [10, 25, 50, 100]) ? (int)($_GET['per_page'] ?? 25) : 25;
$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');

if ($woredas > 0) {
    $where_parts = ["(t.woreda_id='$woredas' OR t.users_id='$uid')"];
} else {
    $where_parts = ["t.users_id='$uid'"];
}

if (!empty($search)) {
    $se = mysqli_real_escape_string($con, $search);
    $where_parts[] = "(fa.association_name LIKE '%$se%' OR fa.work_type LIKE '%$se%' OR fa.work_field LIKE '%$se%' OR t.support_year LIKE '%$se%' OR s.subcityname LIKE '%$se%' OR w.woredaname LIKE '%$se%')";
}
$where_sql = 'WHERE ' . implode(' AND ', $where_parts);

// ─── CSV Export ──────────────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $eq = mysqli_query($con, "SELECT t.*, fa.association_name, fa.work_type, fa.work_field, fa.work_subcity, fa.work_woreda,
                                     s.subcityname, w.woredaname 
                              FROM association_recieved_support t 
                              LEFT JOIN farmer_association fa ON t.assoc_id = fa.id 
                              LEFT JOIN subcity s ON t.subcity_id = s.id 
                              LEFT JOIN woreda w ON t.woreda_id = w.id 
                              $where_sql 
                              ORDER BY t.id DESC");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=assoc_received_support_' . date('Y-m-d_His') . '.csv');
    $o = fopen('php://output', 'w');
    fprintf($o, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($o, ['#', 'Association Name', 'Work Type', 'Work Field', 'Subcity', 'Woreda', 'Support Year', 'Direct Support (ETB)', 'Indirect Loan (ETB)', 'Deposit Amount (ETB)', 'Loan Repaid (ETB)']);
    $n = 0;
    while ($r = mysqli_fetch_assoc($eq)) {
        $n++;
        fputcsv($o, [
            $n,
            $r['association_name'] ?? 'N/A',
            $r['work_type'] ?? 'N/A',
            $r['work_field'] ?? 'N/A',
            !empty($r['subcityname']) ? $r['subcityname'] : ($r['work_subcity'] ?? 'N/A'),
            !empty($r['woredaname']) ? $r['woredaname'] : ($r['work_woreda'] ?? 'N/A'),
            $r['support_year'] ?? '',
            $r['money_given_directly'] ?? '',
            $r['money_given_indirect'] ?? '',
            $r['amount_deposit'] ?? '',
            $r['repayment_loan'] ?? ''
        ]);
    }
    fclose($o);
    exit;
}

// ─── Pagination & Row Fetching ──────────────────────────────────────────────
$count_result = mysqli_query($con, "SELECT COUNT(*) 
                                     FROM association_recieved_support t 
                                     LEFT JOIN farmer_association fa ON t.assoc_id = fa.id 
                                     LEFT JOIN subcity s ON t.subcity_id = s.id 
                                     LEFT JOIN woreda w ON t.woreda_id = w.id 
                                     $where_sql");
$total_rows = (int)mysqli_fetch_row($count_result)[0];
$total_pages = max(1, ceil($total_rows / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$records = [];
$q = mysqli_query($con, "SELECT t.*, fa.association_name, fa.work_type, fa.work_field, fa.work_subcity, fa.work_woreda,
                                s.subcityname, w.woredaname 
                         FROM association_recieved_support t 
                         LEFT JOIN farmer_association fa ON t.assoc_id = fa.id 
                         LEFT JOIN subcity s ON t.subcity_id = s.id 
                         LEFT JOIN woreda w ON t.woreda_id = w.id 
                         $where_sql 
                         ORDER BY t.id DESC 
                         LIMIT $per_page OFFSET $offset");
if ($q) while ($r = mysqli_fetch_assoc($q)) $records[] = $r;

$page_title = 'Associations with Received Support';
$page_subtitle = 'DFR Management &bull; Association Support Registry';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($page_title) ?> | FUADIMS</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <style>
    :root{--brand:#008785;--brand-dark:#006866;--brand-light:#e6f6f5;--text:#0f172a;--muted:#64748b;--border:#e2e8f0;--bg:#f1f5f9;}
    body{font-family:'Plus Jakarta Sans',sans-serif !important;background:var(--bg);}
    .page-card{background:#fff;border-radius:14px;border:1px solid var(--border);box-shadow:0 2px 8px rgba(15,23,42,.05);margin-bottom:20px;overflow:hidden;}
    .card-header-custom{background:linear-gradient(135deg,#008785 0%,#005a58 100%);padding:20px 24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;}
    .card-header-custom h2{color:#fff;margin:0;font-size:18px;font-weight:700;}
    .card-header-custom p{color:#c7eeec;margin:0;font-size:13px;}
    .stat-chip{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:9999px;padding:4px 14px;color:#fff;font-size:12.5px;font-weight:600;white-space:nowrap;}
    .toolbar{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#fafcfd;}
    .toolbar input[type=text],.toolbar select{border:1px solid var(--border);border-radius:8px;padding:7px 12px;font-size:13px;background:#fff;color:var(--text);outline:none;transition:border-color .2s;}
    .toolbar input[type=text]:focus,.toolbar select:focus{border-color:var(--brand);}
    .search-wrap{position:relative;flex:1;min-width:180px;max-width:280px;}
    .search-wrap i{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--muted);}
    .search-wrap input{padding-left:32px;width:100%;}
    .btn-brand{background:var(--brand);color:#fff;border:none;border-radius:8px;padding:7px 18px;font-size:13px;font-weight:600;cursor:pointer;transition:background .2s;display:inline-flex;align-items:center;gap:6px;text-decoration:none !important;}
    .btn-brand:hover{background:var(--brand-dark);color:#fff;}
    .btn-outline-brand{background:#fff;color:var(--brand);border:1.5px solid var(--brand);border-radius:8px;padding:6px 16px;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;}
    .btn-outline-brand:hover{background:var(--brand-light);}
    .btn-export{background:#fff;color:#0f766e;border:1.5px solid #0f766e;border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;transition:all .2s;}
    .btn-export:hover{background:#0f766e;color:#fff;}
    .table-wrap{overflow-x:auto;}
    table.modern{width:100%;border-collapse:collapse;}
    table.modern thead th{background:#f8fafc;color:var(--muted);font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;padding:11px 12px;border-bottom:2px solid var(--border);white-space:nowrap;}
    table.modern tbody td{padding:11px 12px;font-size:13px;border-bottom:1px solid #f1f5f9;vertical-align:middle;color:var(--text);white-space:nowrap;}
    table.modern tbody tr:hover{background:#f8fafc;}
    table.modern tbody tr:last-child td{border-bottom:none;}
    .badge-pill{display:inline-block;padding:3px 9px;border-radius:6px;font-size:11px;font-weight:700;}
    .badge-info{background:#ecfdf5;color:#065f46;}
    .badge-subcity{background:#e0f2fe;color:#0369a1;font-weight:600;} 
    .badge-woreda{background:#f1f5f9;color:#475569;font-weight:600;}
    .pagination-wrap{padding:14px 20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
    .pagination-info{font-size:13px;color:var(--muted);}
    .pagination-nav{display:flex;gap:4px;align-items:center;flex-wrap:wrap;}
    .pag-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border-radius:8px;border:1px solid var(--border);background:#fff;font-size:13px;font-weight:600;color:var(--text);text-decoration:none !important;transition:all .2s;}
    .pag-btn:hover{border-color:var(--brand);color:var(--brand);}
    .pag-btn.active{background:var(--brand);color:#fff;border-color:var(--brand);}
    .pag-btn.disabled{opacity:.4;pointer-events:none;}
    .no-results{text-align:center;padding:48px 20px;color:var(--muted);}
    .no-results i{font-size:36px;margin-bottom:12px;color:#cbd5e1;}
    .btn-tbl-action{width:30px;height:30px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;text-decoration:none !important;transition:all .2s;font-size:12px;border:none;margin:0 2px;}
    .btn-tbl-action.edit{background:#e0f2fe;color:#0284c7;} .btn-tbl-action.edit:hover{background:#0284c7;color:#fff;}
    .btn-tbl-action.del{background:#fee2e2;color:#dc2626;} .btn-tbl-action.del:hover{background:#dc2626;color:#fff;}
    .btn-tbl-action.info{background:#d1fae5;color:#065f46;} .btn-tbl-action.info:hover{background:#065f46;color:#fff;}
  
    /* ─── DFR Edit Modal ─── */
    .dfr-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(15,23,42,.55);z-index:9998;backdrop-filter:blur(3px);align-items:center;justify-content:center;}
    .dfr-overlay.show{display:flex;}
    .dfr-modal{background:#fff;border-radius:16px;width:94%;max-width:720px;max-height:90vh;overflow-y:auto;box-shadow:0 25px 60px rgba(15,23,42,.25);animation:dfrSlide .25s ease;}
    @keyframes dfrSlide{from{transform:translateY(-30px);opacity:0;}to{transform:translateY(0);opacity:1;}}
    .dfr-mhead{background:linear-gradient(135deg,#0f766e,#008785,#0d9488);padding:20px 24px;border-radius:16px 16px 0 0;display:flex;align-items:center;gap:14px;}
    .dfr-mhead .dfr-icon{width:46px;height:46px;background:rgba(255,255,255,.18);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;}
    .dfr-mhead .dfr-title h5{color:#fff;margin:0;font-size:16px;font-weight:700;}
    .dfr-mhead .dfr-title p{color:rgba(255,255,255,.8);margin:0;font-size:12.5px;}
    .dfr-mclose{margin-left:auto;background:rgba(255,255,255,.18);border:none;border-radius:8px;width:36px;height:36px;color:#fff;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;}
    .dfr-mclose:hover{background:rgba(255,255,255,.35);}
    .dfr-mbody{padding:22px 24px;}
    .dfr-section{background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;margin-bottom:16px;}
    .dfr-section h6{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin:0 0 14px;}
    .dfr-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
    .dfr-row.c1{grid-template-columns:1fr;}
    .dfr-fg{display:flex;flex-direction:column;gap:5px;}
    .dfr-fg label{font-size:12px;font-weight:700;color:#374151;}
    .dfr-fg input,.dfr-fg select,.dfr-fg textarea{border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:13px;color:#0f172a;background:#fff;transition:border-color .2s;outline:none;width:100%;box-sizing:border-box;}
    .dfr-fg input:focus,.dfr-fg select:focus{border-color:#0d9488;box-shadow:0 0 0 3px rgba(13,148,136,.1);}
    .dfr-fg input[readonly]{background:#f1f5f9;color:#64748b;cursor:not-allowed;}
    .dfr-mfoot{padding:16px 24px;border-top:1px solid #e2e8f0;display:flex;justify-content:flex-end;gap:10px;}
    .btn-dfr-save{background:linear-gradient(135deg,#0f766e,#0d9488);color:#fff;border:none;border-radius:10px;padding:10px 28px;font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:all .2s;}
    .btn-dfr-save:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(13,148,136,.35);}
    .btn-dfr-cancel{background:#f1f5f9;color:#64748b;border:none;border-radius:10px;padding:10px 20px;font-size:13px;font-weight:600;cursor:pointer;}
    .btn-dfr-cancel:hover{background:#e2e8f0;}
    .flash-dfr{padding:10px 18px;border-radius:10px;margin:10px 20px;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:10px;}
    .flash-dfr.ok{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;}
    .flash-dfr.err{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}
    @media(max-width:640px){.dfr-row{grid-template-columns:1fr;}}
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>
  <div class="content-wrapper">
    <div class="content-header pb-0">
    <?php if (!empty($_SESSION["dfr_flash"])) { echo $_SESSION["dfr_flash"]; unset($_SESSION["dfr_flash"]); } ?>
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-hand-holding-usd mr-2" style="color:var(--brand);"></i><?= htmlspecialchars($page_title) ?>
            </h4>
            <small class="text-muted"><?= $page_subtitle ?></small>
          </div>
          <a href="?<?= http_build_query(array_merge($_GET,['export'=>'csv'])) ?>" class="btn-export">
            <i class="fas fa-file-csv"></i> Export CSV
          </a>
        </div>
      </div>
    </div>
    <div class="content">
      <div class="container-fluid">
        <div class="page-card">
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-hand-holding-usd mr-2"></i><?= htmlspecialchars($page_title) ?></h2>
              <p>Total <?= number_format($total_rows) ?> records matching current filters</p>
            </div>
            <span class="stat-chip"><i class="fas fa-list mr-1"></i><?= number_format($total_rows) ?> Total</span>
          </div>
          <form method="GET" action="viewExisting_association_have_received_support.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search association, type, field, woreda..." value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach([10,25,50,100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page==$pp?'selected':'' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-brand"><i class="fas fa-search"></i> Search</button>
              <?php if(!empty($search)): ?>
                <a href="viewExisting_association_have_received_support.php" class="btn-outline-brand"><i class="fas fa-times"></i> Clear</a>
              <?php endif; ?>
              <input type="hidden" name="page" value="1">
            </div>
          </form>
          <div class="table-wrap">
            <table class="modern">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Association Name</th>
                  <th>Work Type</th>
                  <th>Work Field</th>
                  <th>Subcity</th>
                  <th>Woreda</th>
                  <th>Support Year</th>
                  <th>Direct Support (ETB)</th>
                  <th>Indirect Loan (ETB)</th>
                  <th>Deposit Amount (ETB)</th>
                  <th>Loan Repaid (ETB)</th>
                  <th style="text-align:center;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($records)): ?>
                  <tr><td colspan="12"><div class="no-results"><i class="fas fa-hand-holding-usd d-block"></i><p>No records found<?= !empty($search)?' for &ldquo;'.htmlspecialchars($search).'&rdquo;':'' ?></p></div></td></tr>
                <?php else: ?>
                  <?php $rn=$offset; foreach($records as $row): $rn++; 
                    $sc_name = !empty($row['subcityname']) ? $row['subcityname'] : ($row['work_subcity'] ?? 'N/A');
                    $wd_name = !empty($row['woredaname']) ? $row['woredaname'] : ($row['work_woreda'] ?? 'N/A');
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                      <td style="font-weight:600;"><?= htmlspecialchars($row['association_name'] ?? 'N/A') ?></td>
                      <td><span class="badge-pill badge-info"><?= htmlspecialchars($row['work_type'] ?? 'N/A') ?></span></td>
                      <td><?= htmlspecialchars($row['work_field'] ?? '-') ?></td>
                      <td><span class="badge-pill badge-subcity"><?= htmlspecialchars($sc_name) ?></span></td>
                      <td><span class="badge-pill badge-woreda"><?= htmlspecialchars($wd_name) ?></span></td>
                      <td style="font-size:12.5px;color:#475569;font-weight:600;"><?= htmlspecialchars($row['support_year'] ?? '-') ?></td>
                      <td style="font-weight:600;color:#0f172a;"><?= !empty($row['money_given_directly']) ? number_format((float)$row['money_given_directly'], 2) : '-' ?></td>
                      <td style="font-weight:600;color:#0f172a;"><?= !empty($row['money_given_indirect']) ? number_format((float)$row['money_given_indirect'], 2) : '-' ?></td>
                      <td style="font-weight:600;color:#0f172a;"><?= !empty($row['amount_deposit']) ? number_format((float)$row['amount_deposit'], 2) : '-' ?></td>
                      <td style="font-weight:600;color:#0f172a;"><?= !empty($row['repayment_loan']) ? number_format((float)$row['repayment_loan'], 2) : '-' ?></td>
                      <td style="text-align:center;white-space:nowrap;">
                        <?php if ($can_edit): ?>
                          <button type="button" class="btn-tbl-action edit" title="Quick Edit" onclick="dfrOpen(this)"
                            data-id="<?= $row['id'] ?>"
                            data-assoc_name="<?= htmlspecialchars($row['association_name'] ?? '', ENT_QUOTES) ?>"
                            data-support_year="<?= htmlspecialchars($row['support_year'] ?? '', ENT_QUOTES) ?>"
                            data-money_given_directly="<?= htmlspecialchars($row['money_given_directly'] ?? '', ENT_QUOTES) ?>"
                            data-money_given_indirect="<?= htmlspecialchars($row['money_given_indirect'] ?? '', ENT_QUOTES) ?>"
                            data-amount_deposit="<?= htmlspecialchars($row['amount_deposit'] ?? '', ENT_QUOTES) ?>"
                            data-repayment_loan="<?= htmlspecialchars($row['repayment_loan'] ?? '', ENT_QUOTES) ?>">
                            <i class="fas fa-edit"></i>
                          </button>
                        <?php endif; ?>
                        <a href="regAssociationReceivedSupportFile.php?cid=<?= $row['id'] ?>" class="btn-tbl-action info" title="Attachment Files">
                          <i class="fas fa-file-alt"></i>
                        </a>
                        <?php if ($can_delete): ?>
                          <a href="viewExisting_association_have_received_support.php?dfr_del=<?= $row['id'] ?>" class="btn-tbl-action del" title="Delete" onclick="return confirm('Are you sure you want to delete this support record?')">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        <?php endif; ?>
                        <?php if (!$can_edit && !$can_delete): ?>
                          <span class="text-muted" style="font-size:11px;">View only</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
          <div class="pagination-wrap">
            <div class="pagination-info">
              Showing <strong><?= $total_rows>0?($offset+1):0 ?>&#8211;<?= min($offset+$per_page,$total_rows) ?></strong> of <strong><?= number_format($total_rows) ?></strong> records
            </div>
            <div class="pagination-nav">
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>1])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>"><i class="fas fa-angle-double-left"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>max(1,$page-1)])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>"><i class="fas fa-angle-left"></i></a>
              <?php for($p=max(1,$page-2);$p<=min($total_pages,$page+2);$p++): ?>
                <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>" class="pag-btn <?= $p==$page?'active':'' ?>"><?= $p ?></a>
              <?php endfor; ?>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>min($total_pages,$page+1)])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>"><i class="fas fa-angle-right"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>$total_pages])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>"><i class="fas fa-angle-double-right"></i></a>
            </div>
          </div>
        </div>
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
var searchTimer;
document.getElementById('searchInput').addEventListener('input', function(){
  clearTimeout(searchTimer);
  searchTimer = setTimeout(function(){ document.querySelector('input[name="page"]').value=1; document.getElementById('filterForm').submit(); }, 400);
});
</script>

<!-- DFR ExistingSupport Modal -->
<div class="dfr-overlay" id="dfrOverlay"><div class="dfr-modal">
  <div class="dfr-mhead"><div class="dfr-icon">💼</div><div class="dfr-title"><h5>Edit Association Support Record</h5><p>Update support financial details</p></div><button class="dfr-mclose" onclick="dfrClose()"><i class="fas fa-times"></i></button></div>
  <form method="POST" action="viewExisting_association_have_received_support.php">
    <input type="hidden" name="dfr_update" value="existsupport">
    <input type="hidden" name="dfr_id" id="dfr_id">
    <div class="dfr-mbody">
      <div class="dfr-section">
        <h6>💼 Association &amp; Year</h6>
        <div class="dfr-row c1">
          <div class="dfr-fg"><label>Association Name</label><input type="text" id="d_assoc_name" readonly></div>
        </div>
        <div class="dfr-row" style="margin-top:12px;">
          <div class="dfr-fg"><label>Support Year (ዓ.ም)</label><input type="text" name="support_year" id="d_sy" required></div>
          <div class="dfr-fg"><label>Direct Support Amount (ብር)</label><input type="text" name="money_given_directly" id="d_mgd"></div>
        </div>
      </div>
      <div class="dfr-section">
        <h6>💰 Loans &amp; Savings</h6>
        <div class="dfr-row">
          <div class="dfr-fg"><label>Indirect Loan Amount (ብር)</label><input type="text" name="money_given_indirect" id="d_mgi"></div>
          <div class="dfr-fg"><label>Deposit Amount (ብር)</label><input type="text" name="amount_deposit" id="d_ad"></div>
        </div>
        <div class="dfr-row" style="margin-top:12px;">
          <div class="dfr-fg"><label>Repaid Loan Amount (ብር)</label><input type="text" name="repayment_loan" id="d_rl"></div>
        </div>
      </div>
    </div>
    <div class="dfr-mfoot">
      <button type="button" class="btn-dfr-cancel" onclick="dfrClose()">Cancel</button>
      <button type="submit" class="btn-dfr-save"><i class="fas fa-save"></i> Save Changes</button>
    </div>
  </form>
</div></div>
<script>
function dfrOpen(b){
  var d=b.dataset;
  document.getElementById("dfr_id").value=d.id;
  document.getElementById("d_assoc_name").value=d.assoc_name||"";
  document.getElementById("d_sy").value=d.support_year||"";
  document.getElementById("d_mgd").value=d.money_given_directly||"";
  document.getElementById("d_mgi").value=d.money_given_indirect||"";
  document.getElementById("d_ad").value=d.amount_deposit||"";
  document.getElementById("d_rl").value=d.repayment_loan||"";
  document.getElementById("dfrOverlay").classList.add("show");
}
function dfrClose(){document.getElementById("dfrOverlay").classList.remove("show");}
document.getElementById("dfrOverlay").addEventListener("click",function(e){if(e.target===this)dfrClose();});
</script>

</body>
</html>
