<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['scadmin']) || empty($uid)) { header('location:../index.php'); exit; }

if(isset($_GET['data'])&&$_GET['action']==='del'){ $del=(int)$_GET['data']; mysqli_query($con,"DELETE FROM direct_support WHERE id='$del'"); }

$subcity_id=''; $subcity_name='Subcity';
$uq=mysqli_query($con,"SELECT u.workplace,s.subcityname FROM users u LEFT JOIN subcity s ON s.id=u.workplace WHERE u.id='$uid' LIMIT 1");
if($uq&&($ud=mysqli_fetch_assoc($uq))){ $subcity_id=$ud['workplace']??''; $subcity_name=$ud['subcityname']??'Subcity'; }
$subcity_esc=mysqli_real_escape_string($con,$subcity_id);

$per_page=isset($_GET['per_page'])?(int)$_GET['per_page']:25;
if(!in_array($per_page,[10,25,50,100])) $per_page=25;
$page=max(1,(int)($_GET['page']??1));
$search=trim($_GET['search']??'');

$wp=["d.subcity_id='$subcity_esc'"];
if(!empty($search)){ $se=mysqli_real_escape_string($con,$search); $wp[]="(d.code LIKE '%$se%' OR d.account_no LIKE '%$se%')"; }
$where_sql='WHERE '.implode(' AND ',$wp);

if(isset($_GET['export'])&&$_GET['export']==='csv'){
    $eq=mysqli_query($con,"SELECT * FROM direct_support d $where_sql ORDER BY d.id DESC");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=direct_support_'.date('Y-m-d_His').'.csv');
    $out=fopen('php://output','w'); fprintf($out,chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out,['#','Code','Status','Farmer ID','Basic Consumption','Accommodation','Total Month','Account No']);
    $n=0; while($row=mysqli_fetch_assoc($eq)){ $n++; fputcsv($out,[$n,$row['code'],$row['registered_status'],$row['farmer_id'],$row['basic_consumption'],$row['accommodation'],$row['total_month'],$row['account_no']]); }
    fclose($out); exit;
}

$cr=mysqli_query($con,"SELECT COUNT(*) FROM direct_support d $where_sql");
$total_rows=(int)mysqli_fetch_row($cr)[0];
$total_pages=max(1,ceil($total_rows/$per_page));
$page=min($page,$total_pages);
$offset=($page-1)*$per_page;

$rows=[];
$q=mysqli_query($con,"SELECT * FROM direct_support d $where_sql ORDER BY d.id DESC LIMIT $per_page OFFSET $offset");
if($q){ while($r=mysqli_fetch_assoc($q)) $rows[]=$r; }

function resolveDirectFarmer($con,$farmer_id,$status){
    $fid=mysqli_real_escape_string($con,$farmer_id);
    if($status==='አርሶ አደር') $q=mysqli_query($con,"SELECT fullname,gender,farmerStatus,replace_id FROM farmersdb WHERE id='$fid'");
    elseif($status==='የአርሶ አደር ልጅ') $q=mysqli_query($con,"SELECT fullname,gender,'' as farmerStatus,0 as replace_id FROM farmerfamilydb WHERE id='$fid'");
    else return [];
    return $q?(mysqli_fetch_assoc($q)?:[]):[];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Direct Support Data | FUADIMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="../assets/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="../dist/css/adminlte.min.css">
  <link rel="stylesheet" href="../assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
  <style>
    :root{--brand:#008785;--brand-dark:#006866;--brand-light:#e6f6f5;--text:#0f172a;--muted:#64748b;--border:#e2e8f0;--bg:#f8fafc;}
    body{font-family:'Plus Jakarta Sans',sans-serif !important;background:var(--bg);color:var(--text);}
    .page-card{background:#fff;border-radius:14px;border:1px solid var(--border);box-shadow:0 4px 6px -1px rgba(0,0,0,.05);margin-bottom:2rem;overflow:hidden;}
    .card-header-custom{background:linear-gradient(135deg,#008785 0%,#005a58 100%);padding:1.25rem 1.5rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;}
    .card-header-custom h2{color:#fff;margin:0;font-size:1.25rem;font-weight:700;}
    .card-header-custom p{color:#c7eeec;margin:0;font-size:.825rem;}
    .stat-chip{background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:20px;padding:5px 14px;color:#fff;font-size:.825rem;font-weight:600;white-space:nowrap;}
    .toolbar{padding:1rem 1.5rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#fff;}
    .toolbar input[type=text],.toolbar select{border:1px solid var(--border);border-radius:8px;padding:8px 12px;font-size:13px;background:#fff;color:var(--text);outline:none;transition:all .2s;}
    .toolbar input[type=text]:focus,.toolbar select:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(0,135,133,.15);}
    .search-wrap{position:relative;flex:1;min-width:200px;}
    .search-wrap i{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:14px;}
    .search-wrap input{padding-left:36px;width:100%;}
    .btn-brand{background:var(--brand);color:#fff;border:none;border-radius:8px;padding:8px 18px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none !important;transition:background .2s;}
    .btn-brand:hover{background:var(--brand-dark);color:#fff;}
    .btn-outline-brand{background:#fff;color:var(--brand);border:1.5px solid var(--brand);border-radius:8px;padding:7px 16px;font-size:13px;font-weight:600;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;}
    .btn-outline-brand:hover{background:var(--brand-light);color:var(--brand-dark);}
    .btn-export{background:#0284c7;color:#fff;border:none;border-radius:8px;padding:8px 14px;font-size:13px;font-weight:600;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;transition:all .2s;}
    .btn-export:hover{background:#0369a1;color:#fff;}
    .btn-tbl-action{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;border:none;cursor:pointer;transition:all .2s;text-decoration:none !important;font-size:13px;}
    .btn-tbl-action.files{background:#f3e8ff;color:#7e22ce;}
    .btn-tbl-action:hover{opacity:.85;transform:translateY(-1px);}
    .table-wrap{overflow-x:auto;}
    table.modern{width:100%;border-collapse:collapse;font-size:13px;text-align:left;}
    table.modern thead th{background:#f8fafc;color:#475569;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;padding:12px 14px;border-bottom:2px solid var(--border);white-space:nowrap;}
    table.modern tbody td{padding:10px 14px;border-bottom:1px solid var(--border);vertical-align:middle;color:var(--text);white-space:nowrap;}
    table.modern tbody tr:hover{background:#f0fdfa;}
    table.modern tbody tr.row-live:hover{background:#f0fdfa;}
    table.modern tbody tr.row-pending{background:#fffbeb;}
    table.modern tbody tr.row-pending:hover{background:#fef3c7;}
    table.modern tbody tr.row-replaced{background:#f0fdf4;}
    table.modern tbody tr.row-replaced:hover{background:#dcfce7;}
    .badge-pill{display:inline-block;padding:4px 10px;border-radius:12px;font-size:11px;font-weight:700;}
    .badge-male{background:#e0f2fe;color:#0369a1;}
    .badge-female{background:#fce7f3;color:#be185d;}
    .badge-live{background:#dcfce7;color:#15803d;}
    .badge-pending{background:#fef3c7;color:#b45309;}
    .badge-replaced{background:#e0e7ff;color:#4338ca;}
    .badge-status{background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;}
    .pagination-wrap{padding:1rem 1.5rem;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:gap:12px;background:#fff;}
    .pagination-info{font-size:13px;color:var(--muted);}
    .pagination-nav{display:flex;gap:4px;align-items:center;}
    .pag-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border-radius:6px;border:1px solid var(--border);background:#fff;font-size:12px;font-weight:600;color:var(--text);text-decoration:none !important;transition:all .2s;}
    .pag-btn:hover:not(.disabled){border-color:var(--brand);color:var(--brand);}
    .pag-btn.active{background:var(--brand);color:#fff;border-color:var(--brand);}
    .pag-btn.disabled{opacity:.4;pointer-events:none;}
    .no-results{text-align:center;padding:3rem 1rem;color:var(--muted);}
    .no-results i{font-size:48px;margin-bottom:1rem;color:#cbd5e1;}
    .legend{display:flex;gap:12px;flex-wrap:wrap;padding:.75rem 1.5rem;background:#f8fafc;border-bottom:1px solid var(--border);font-size:12px;align-items:center;}
    .legend-dot{width:10px;height:10px;border-radius:50%;display:inline-block;margin-right:4px;}
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>

  <div class="content-wrapper">
    <div class="content-header pb-0">
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-hand-holding-heart mr-2" style="color:#008785;"></i>Direct Support Data (<?= htmlspecialchars($subcity_name) ?> Subcity)
            </h4>
            <small class="text-muted">DFR Management &bull; Direct Support Registry &bull; <?= htmlspecialchars($subcity_name) ?></small>
          </div>
          <a href="?<?= http_build_query(array_merge($_GET,['export'=>'csv'])) ?>" class="btn-export"><i class="fas fa-file-csv"></i> Export CSV</a>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
        <div class="page-card">
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-hand-holding-heart mr-2"></i>Direct Support (<?= htmlspecialchars($subcity_name) ?>)</h2>
              <p>Total <?= number_format($total_rows) ?> records matching current filter</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-heart mr-1"></i><?= number_format($total_rows) ?> Records</span>
            </div>
          </div>

          <!-- Legend -->
          <div class="legend">
            <span><span class="legend-dot" style="background:#fff;border:2px solid #e2e8f0;"></span>Active (live farmer)</span>
            <span><span class="legend-dot" style="background:#fef3c7;border:2px solid #fde68a;"></span>Pending (unlive, no replacement)</span>
            <span><span class="legend-dot" style="background:#dcfce7;border:2px solid #bbf7d0;"></span>Replaced (unlive, has replacement)</span>
          </div>

          <form method="GET" action="viewDirectSupport.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Search code, account number…" value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach([10,25,50,100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page==$pp?'selected':'' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-brand"><i class="fas fa-search"></i> Search</button>
              <?php if(!empty($search)): ?><a href="viewDirectSupport.php" class="btn-outline-brand"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
              <input type="hidden" name="page" value="1">
            </div>
          </form>

          <div class="table-wrap">
            <table class="modern">
              <thead>
                <tr>
                  <th>#</th><th>Code</th><th>Status</th><th>Farmer</th><th>Gender</th>
                  <th>Family &lt;18</th><th>Family &gt;18</th><th>Total Family</th>
                  <th>Basic/mo</th><th>Accomm/mo</th><th>Total/mo</th><th>Months</th><th>Cumulative</th>
                  <th>Account No</th><th style="text-align:center;">Files</th><th>State</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($rows)): ?>
                  <tr><td colspan="16"><div class="no-results"><i class="fas fa-hand-holding-heart d-block"></i><p>No direct support records found</p></div></td></tr>
                <?php else: ?>
                  <?php $rn=$offset; foreach($rows as $row): $rn++;
                    $status=$row['registered_status']??'';
                    $farmer_id=mysqli_real_escape_string($con,$row['farmer_id']??'');
                    $finfo=resolveDirectFarmer($con,$farmer_id,$status);
                    $fst=strtolower($finfo['farmerStatus']??'');
                    $frid=(int)($finfo['replace_id']??0);
                    $gender_val=strtolower($finfo['gender']??'');
                    // Calculate family counts
                    $bAge=0;$gAge=0;
                    $fqu=mysqli_query($con,"SELECT birth_date,able_to_work FROM farmerfamilydb WHERE farmers_id='$farmer_id'");
                    if($fqu){ while($frw=mysqli_fetch_assoc($fqu)){ $yrs=(date('Y')-date('Y',strtotime($frw['birth_date']??''))); if($yrs<18) $bAge++; elseif($yrs>18&&strtolower($frw['able_to_work']??'')==='unable to work') $gAge++; } }
                    $totalFam=$bAge+$gAge;
                    $ba=(float)($row['basic_consumption']??0); $amc=(float)($row['accommodation']??0); $tot=(int)($row['total_month']??0);
                    $monthly=$ba+$amc; $cumulative=$monthly*$tot;
                    // Determine row class
                    $rowClass='';
                    if($fst==='live') $rowClass='row-live';
                    elseif($fst==='unlive'&&$frid===0) $rowClass='row-pending';
                    elseif($fst==='unlive'&&$frid!==0) $rowClass='row-replaced';
                  ?>
                    <tr class="<?= $rowClass ?>">
                      <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                      <td><code style="background:var(--brand-light);padding:2px 6px;border-radius:4px;font-size:11px;color:var(--brand-dark);font-weight:700;"><?= htmlspecialchars($row['code']??'-') ?></code></td>
                      <td><span class="badge-pill badge-status"><?= htmlspecialchars($status) ?></span></td>
                      <td><div style="font-weight:600;"><?= htmlspecialchars($finfo['fullname']??'-') ?></div></td>
                      <td><span class="badge-pill <?= $gender_val==='female'?'badge-female':'badge-male' ?>"><?= ucfirst($gender_val?:'-') ?></span></td>
                      <td><?= $bAge ?></td>
                      <td><?= $gAge ?></td>
                      <td><strong><?= $totalFam ?></strong></td>
                      <td><?= number_format($ba,2) ?></td>
                      <td><?= number_format($amc,2) ?></td>
                      <td><strong><?= number_format($monthly,2) ?></strong></td>
                      <td><?= $tot ?></td>
                      <td><strong><?= number_format($cumulative,2) ?></strong></td>
                      <td><?= htmlspecialchars($row['account_no']??'-') ?></td>
                      <td style="text-align:center;">
                        <?php if($fst==='live'||($fst==='unlive'&&$frid!==0)): ?>
                          <a href="regDirectSupportFile.php?cid=<?= $row['id'] ?>" class="btn-tbl-action files" title="Files"><i class="fas fa-folder"></i></a>
                        <?php else: ?>
                          <span class="badge-pill badge-pending">Pending</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if($rowClass==='row-live'): ?><span class="badge-pill badge-live">Live</span>
                        <?php elseif($rowClass==='row-pending'): ?><span class="badge-pill badge-pending">Pending</span>
                        <?php else: ?><span class="badge-pill badge-replaced">Replaced</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="pagination-wrap">
            <div class="pagination-info">Showing <strong><?= $total_rows>0?($offset+1):0 ?>–<?= min($offset+$per_page,$total_rows) ?></strong> of <strong><?= number_format($total_rows) ?></strong> records</div>
            <div class="pagination-nav">
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>1])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>"><i class="fas fa-angle-double-left"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>max(1,$page-1)])) ?>" class="pag-btn <?= $page<=1?'disabled':'' ?>"><i class="fas fa-angle-left"></i></a>
              <?php for($p=max(1,$page-2);$p<=min($total_pages,$page+2);$p++): ?><a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>" class="pag-btn <?= $p==$page?'active':'' ?>"><?= $p ?></a><?php endfor; ?>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>min($total_pages,$page+1)])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>"><i class="fas fa-angle-right"></i></a>
              <a href="?<?= http_build_query(array_merge($_GET,['page'=>$total_pages])) ?>" class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>"><i class="fas fa-angle-double-right"></i></a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php include("includes/footer.php"); ?>
</div>
<script src="../assets/plugins/jquery/jquery.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../dist/js/adminlte.min.js"></script>
</body>
</html>