<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$uid = $_SESSION['id'] ?? '';
/* DFR_PERMISSION_RESOLVED *//* DFR_BUTTONS_GUARDED */
// ─── DFR Permission Resolution ───────────────────────────────────────────────
$can_edit   = false;
$can_delete = false;
if (!empty($uid)) {
    $u_res   = mysqli_query($con, "SELECT userStatus FROM users WHERE id = '$uid' LIMIT 1");
    $u_row   = mysqli_fetch_assoc($u_res);
    $u_status = $u_row['userStatus'] ?? '';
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
$per_page = in_array((int)($_GET['per_page']??25),[10,25,50,100])?(int)($_GET['per_page']??25):25;
$page = max(1,(int)($_GET['page']??1));
$search = trim($_GET['search']??'');
// Woreda-scoped filter: show records for this user's woreda OR entered by this user
$uw_res = mysqli_query($con,"SELECT userStatus, woreda_id FROM users WHERE id='$uid' LIMIT 1");
$uw_row = mysqli_fetch_assoc($uw_res);
$woredas = (int)($uw_row['woreda_id'] ?? 0);
if ($woredas > 0) $where_parts = ["(t.woreda_id='$woredas' OR t.users_id='$uid')"];
else $where_parts = ["t.users_id='$uid'"];
if(!empty($search)){$se=mysqli_real_escape_string($con,$search);$where_parts[]="(t.FARMER_ID LIKE '%$se%' OR t.registered_status LIKE '%$se%' OR t.SITE_NAME LIKE '%$se%' OR t.BUILDING_NAME LIKE '%$se%' OR COALESCE(f.fullname,ff.fullname,'') LIKE '%$se%')";}
$where_sql = 'WHERE '.implode(' AND ',$where_parts);
$joins_sql = "FROM condominium_lot t
    LEFT JOIN subcity s ON t.subcity_id = s.id
    LEFT JOIN woreda w ON t.woreda_id = w.id
    LEFT JOIN farmersdb f ON (t.registered_status = 'አርሶ አደር' AND f.reg_code_no = t.FARMER_ID)
    LEFT JOIN farmerfamilydb ff ON (t.registered_status = 'የአርሶ አደር ቤተሰብ' AND ff.reg_code_no = t.FARMER_ID)";
$select_cols = "t.*, s.subcityname, w.woredaname,
    COALESCE(f.fullname, ff.fullname) AS beneficiary_name,
    COALESCE(f.gender, ff.gender) AS beneficiary_gender,
    CASE WHEN ff.id IS NOT NULL THEN ff.relationship ELSE '' END AS beneficiary_relationship";
if(isset($_GET['export'])&&$_GET['export']==='csv'){
  $eq=mysqli_query($con,"SELECT $select_cols $joins_sql $where_sql ORDER BY t.id DESC");
  header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename=condominium_'.date('Y-m-d_His').'.csv');
  $o=fopen('php://output','w');fprintf($o,chr(0xEF).chr(0xBB).chr(0xBF));fputcsv($o,['#','Subcity','Woreda','Status','Seq No','Farmer Code','Beneficiary Name','Gender','Relationship','Special Treatment','House Type','House No','Floor No','Building','Site Name']);
  $n=0;while($r=mysqli_fetch_assoc($eq)){$n++;fputcsv($o,[$n,$r['subcityname']??'',$r['woredaname']??'',$r['registered_status']??'',$r['SEQUENCE_NUMBER']??'',$r['FARMER_ID']??'',$r['beneficiary_name']??'',$r['beneficiary_gender']??'',$r['beneficiary_relationship']??'',$r['SPECIAL_TREATMENT']??'',$r['HOUSE_TYPE']??'',$r['HOUSE_NUMBER']??'',$r['FLOOR_NUMBER']??'',$r['BUILDING_NAME']??'',$r['SITE_NAME']??'']);}fclose($o);exit;
}
$count_result=mysqli_query($con,"SELECT COUNT(*) $joins_sql $where_sql");
$total_rows=(int)mysqli_fetch_row($count_result)[0];$total_pages=max(1,ceil($total_rows/$per_page));$page=min($page,$total_pages);$offset=($page-1)*$per_page;
$records=[];$q=mysqli_query($con,"SELECT $select_cols $joins_sql $where_sql ORDER BY t.id DESC LIMIT $per_page OFFSET $offset");
if($q)while($r=mysqli_fetch_assoc($q))$records[]=$r;
$page_title='Condominium Lot Records';$page_subtitle='DFR Management &bull; Condominium Registry';


/* DFR_DEL_GUARDED */
session_write_close(); session_start();
if (!empty($_GET["dfr_del"]) && !$can_delete) {
    $_SESSION["dfr_flash"] = '<div class="flash-dfr err"><i class="fas fa-ban"></i> Permission denied: You cannot delete records.</div>';
    header('Location: viewCondominiumLot.php'); exit;
}

/* DFR_CONDOMINIUM_DONE */
session_write_close(); session_start();
if (isset($_GET["dfr_del"]) && !empty($_GET["dfr_del"])) {
    $del_id = intval($_GET["dfr_del"]);
    mysqli_query($con, "DELETE FROM condominium_lot WHERE id='$del_id' AND users_id='$uid'");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Record deleted.</div>';
    header("Location: viewCondominiumLot.php"); exit;
}
if (isset($_POST["dfr_update"]) && $_POST["dfr_update"] === "condo") {
    
    if (!$can_edit) {
        $_SESSION['dfr_flash'] = '<div class="flash-dfr err"><i class="fas fa-exclamation-triangle"></i> You do not have permission to edit records.</div>';
        header('Location: ' . basename($_SERVER['PHP_SELF'])); exit;
    }
$eid = intval($_POST["dfr_id"]);
    $rs = mysqli_real_escape_string($con, $_POST["registered_status"] ?? "");
    $st = mysqli_real_escape_string($con, $_POST["SPECIAL_TREATMENT"] ?? "");
    $ht = mysqli_real_escape_string($con, $_POST["HOUSE_TYPE"] ?? "");
    $hn = mysqli_real_escape_string($con, $_POST["HOUSE_NUMBER"] ?? "");
    $fl = mysqli_real_escape_string($con, $_POST["FLOOR_NUMBER"] ?? "");
    $bn = mysqli_real_escape_string($con, $_POST["BUILDING_NAME"] ?? "");
    $sn = mysqli_real_escape_string($con, $_POST["SITE_NAME"] ?? "");
    mysqli_query($con, "UPDATE condominium_lot SET registered_status='$rs',SPECIAL_TREATMENT='$st',HOUSE_TYPE='$ht',HOUSE_NUMBER='$hn',FLOOR_NUMBER='$fl',BUILDING_NAME='$bn',SITE_NAME='$sn' WHERE id='$eid' AND users_id='$uid'");
    $_SESSION["dfr_flash"] = '<div class="flash-dfr ok"><i class="fas fa-check-circle"></i> Record updated.</div>';
    header("Location: viewCondominiumLot.php"); exit;
}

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
    table.modern thead th{background:#f8fafc;color:var(--muted);font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;padding:11px 14px;border-bottom:2px solid var(--border);white-space:nowrap;}
    table.modern tbody td{padding:11px 14px;font-size:13px;border-bottom:1px solid #f1f5f9;vertical-align:middle;color:var(--text);}
    table.modern tbody tr:hover{background:#f8fafc;}
    table.modern tbody tr:last-child td{border-bottom:none;}
    .badge-pill{display:inline-block;padding:3px 9px;border-radius:6px;font-size:11px;font-weight:700;}
    .badge-male{background:#e0f2fe;color:#0369a1;} .badge-female{background:#fce7f3;color:#be185d;}
    .badge-status{background:#fef9c3;color:#854d0e;} .badge-info{background:#ecfdf5;color:#065f46;}
    .badge-subcity{background:#e0f2fe;color:#0369a1;font-weight:600;} .badge-woreda{background:#f1f5f9;color:#475569;font-weight:600;}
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
    .dfr-row.c3{grid-template-columns:1fr 1fr 1fr;}
    .dfr-fg{display:flex;flex-direction:column;gap:5px;}
    .dfr-fg label{font-size:12px;font-weight:700;color:#374151;}
    .dfr-fg input,.dfr-fg select,.dfr-fg textarea{border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:13px;color:#0f172a;background:#fff;transition:border-color .2s;outline:none;width:100%;box-sizing:border-box;}
    .dfr-fg input:focus,.dfr-fg select:focus{border-color:#0d9488;box-shadow:0 0 0 3px rgba(13,148,136,.1);}
    .dfr-mfoot{padding:16px 24px;border-top:1px solid #e2e8f0;display:flex;justify-content:flex-end;gap:10px;}
    .btn-dfr-save{background:linear-gradient(135deg,#0f766e,#0d9488);color:#fff;border:none;border-radius:10px;padding:10px 28px;font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:all .2s;}
    .btn-dfr-save:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(13,148,136,.35);}
    .btn-dfr-cancel{background:#f1f5f9;color:#64748b;border:none;border-radius:10px;padding:10px 20px;font-size:13px;font-weight:600;cursor:pointer;}
    .btn-dfr-cancel:hover{background:#e2e8f0;}
    .flash-dfr{padding:10px 18px;border-radius:10px;margin:10px 20px;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:10px;}
    .flash-dfr.ok{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;}
    .flash-dfr.err{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}
    @media(max-width:640px){.dfr-row,.dfr-row.c3{grid-template-columns:1fr;}}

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
              <i class="fas fa-building mr-2" style="color:var(--brand);"></i><?= htmlspecialchars($page_title) ?>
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
              <h2><i class="fas fa-building mr-2"></i><?= htmlspecialchars($page_title) ?></h2>
              <p>Total <?= number_format($total_rows) ?> records matching current filters</p>
            </div>
            <span class="stat-chip"><i class="fas fa-list mr-1"></i><?= number_format($total_rows) ?> Total</span>
          </div>
          <form method="GET" action="viewCondominiumLot.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach([10,25,50,100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page==$pp?'selected':'' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-brand"><i class="fas fa-search"></i> Search</button>
              <?php if(!empty($search)): ?>
                <a href="viewCondominiumLot.php" class="btn-outline-brand"><i class="fas fa-times"></i> Clear</a>
              <?php endif; ?>
              <input type="hidden" name="page" value="1">
            </div>
          </form>
          <div class="table-wrap">
            <table class="modern">
              <thead><tr><th>#</th><th>Subcity</th><th>Woreda</th><th>Status</th><th>Seq No</th><th>Farmer Code</th><th>Beneficiary Name</th><th>Gender</th><th>Relationship</th><th>Special Treatment</th><th>House Type</th><th>House No</th><th>Floor No</th><th>Building</th><th>Site Name</th><th style="text-align:center;">Action</th></tr></thead>
              <tbody>
                <?php if(empty($records)): ?>
                  <tr><td colspan="16"><div class="no-results"><i class="fas fa-building d-block"></i><p>No records found<?= !empty($search)?' for &ldquo;'.htmlspecialchars($search).'&rdquo;':'' ?></p></div></td></tr>
                <?php else: ?>
                  <?php $rn=$offset; foreach($records as $row): $rn++; ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                      <td><span class="badge-pill badge-subcity"><?= htmlspecialchars($row['subcityname']??'-') ?></span></td>
                      <td><span class="badge-pill badge-woreda"><?= htmlspecialchars($row['woredaname']??'-') ?></span></td>
                      <td><span class="badge-pill badge-status"><?= htmlspecialchars($row['registered_status']??'-') ?></span></td>
                      <td><code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:11.5px;"><?= htmlspecialchars($row['SEQUENCE_NUMBER']??'-') ?></code></td>
                      <td><code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:11.5px;"><?= htmlspecialchars($row['FARMER_ID']??'-') ?></code></td>
                      <td style="font-weight:600;color:#0f172a;"><?= htmlspecialchars($row['beneficiary_name']??'N/A') ?></td>
                      <?php $gb=strtolower($row['beneficiary_gender']??'')==='female'?'badge-female':'badge-male'; ?>
                      <td><span class="badge-pill <?= $gb ?>"><?= htmlspecialchars(ucfirst($row['beneficiary_gender']??'-')) ?></span></td>
                      <td><?= htmlspecialchars($row['beneficiary_relationship']??'-') ?></td>
                      <td><?= htmlspecialchars($row['SPECIAL_TREATMENT']??'-') ?></td>
                      <td><?= htmlspecialchars($row['HOUSE_TYPE']??'-') ?></td>
                      <td><?= htmlspecialchars($row['HOUSE_NUMBER']??'-') ?></td>
                      <td><?= htmlspecialchars($row['FLOOR_NUMBER']??'-') ?></td>
                      <td><?= htmlspecialchars($row['BUILDING_NAME']??'-') ?></td>
                      <td><?= htmlspecialchars($row['SITE_NAME']??'-') ?></td>
                      <td style="text-align:center;white-space:nowrap;">
                        <?php if ($can_edit): ?>
<button type="button" class="btn-tbl-action edit" title="Quick Edit" onclick="dfrOpen(this)"
                          data-id="<?= $row['id'] ?>"
                          data-registered_status="<?= htmlspecialchars($row['registered_status']??'',ENT_QUOTES) ?>"
                          data-special_treatment="<?= htmlspecialchars($row['SPECIAL_TREATMENT']??'',ENT_QUOTES) ?>"
                          data-house_type="<?= htmlspecialchars($row['HOUSE_TYPE']??'',ENT_QUOTES) ?>"
                          data-house_number="<?= htmlspecialchars($row['HOUSE_NUMBER']??'',ENT_QUOTES) ?>"
                          data-floor_number="<?= htmlspecialchars($row['FLOOR_NUMBER']??'',ENT_QUOTES) ?>"
                          data-building_name="<?= htmlspecialchars($row['BUILDING_NAME']??'',ENT_QUOTES) ?>"
                          data-site_name="<?= htmlspecialchars($row['SITE_NAME']??'',ENT_QUOTES) ?>">
                          <i class="fas fa-edit"></i></button>
<?php endif; ?>
                        <?php if ($can_delete): ?>
                          <a href="viewCondominiumLot.php?dfr_del=<?= $row['id'] ?>" class="btn-tbl-action del" title="Delete" onclick="return confirm('Delete this record?')"><i class="fas fa-trash-alt"></i></a>
                          <?php endif; ?>
<?php if (!$can_edit && !$can_delete): ?><span class="text-muted" style="font-size:11px;">View only</span><?php endif; ?>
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

<!-- DFR Condo Modal -->
<div class="dfr-overlay" id="dfrOverlay"><div class="dfr-modal">
  <div class="dfr-mhead"><div class="dfr-icon">🏢</div><div class="dfr-title"><h5>Edit Condominium Lot</h5><p>Update lot details</p></div><button class="dfr-mclose" onclick="dfrClose()"><i class="fas fa-times"></i></button></div>
  <form method="POST" action="viewCondominiumLot.php"><input type="hidden" name="dfr_update" value="condo"><input type="hidden" name="dfr_id" id="dfr_id">
  <div class="dfr-mbody"><div class="dfr-section"><h6>🏢 Unit Info</h6>
    <div class="dfr-row">
      <div class="dfr-fg"><label>Status</label><input type="text" name="registered_status" id="d_rs"></div>
      <div class="dfr-fg"><label>Special Treatment</label><input type="text" name="SPECIAL_TREATMENT" id="d_st"></div>
    </div>
    <div class="dfr-row c3">
      <div class="dfr-fg"><label>House Type</label><input type="text" name="HOUSE_TYPE" id="d_ht"></div>
      <div class="dfr-fg"><label>House Number</label><input type="text" name="HOUSE_NUMBER" id="d_hn"></div>
      <div class="dfr-fg"><label>Floor Number</label><input type="text" name="FLOOR_NUMBER" id="d_fl"></div>
    </div>
    <div class="dfr-row">
      <div class="dfr-fg"><label>Building Name</label><input type="text" name="BUILDING_NAME" id="d_bn"></div>
      <div class="dfr-fg"><label>Site Name</label><input type="text" name="SITE_NAME" id="d_sn"></div>
    </div>
  </div></div>
  <div class="dfr-mfoot"><button type="button" class="btn-dfr-cancel" onclick="dfrClose()">Cancel</button><button type="submit" class="btn-dfr-save"><i class="fas fa-save"></i> Save</button></div>
  </form>
</div></div>
<script>
function dfrOpen(b){var d=b.dataset;document.getElementById("dfr_id").value=d.id;document.getElementById("d_rs").value=d.registered_status||"";document.getElementById("d_st").value=d.special_treatment||"";document.getElementById("d_ht").value=d.house_type||"";document.getElementById("d_hn").value=d.house_number||"";document.getElementById("d_fl").value=d.floor_number||"";document.getElementById("d_bn").value=d.building_name||"";document.getElementById("d_sn").value=d.site_name||"";document.getElementById("dfrOverlay").classList.add("show");}
function dfrClose(){document.getElementById("dfrOverlay").classList.remove("show");}
document.getElementById("dfrOverlay").addEventListener("click",function(e){if(e.target===this)dfrClose();});
</script>

</body>
</html>
