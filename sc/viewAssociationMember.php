<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');

$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['scadmin']) || empty($uid)) { header('location:../index.php'); exit; }

// Handle delete
if (isset($_GET['data']) && $_GET['action'] === 'del') {
    $del_id = (int)$_GET['data'];
    mysqli_query($con, "DELETE FROM associationmember WHERE id='$del_id'");
}

$subcity_id=''; $subcity_name='Subcity';
$uq=mysqli_query($con,"SELECT u.workplace,s.subcityname FROM users u LEFT JOIN subcity s ON s.id=u.workplace WHERE u.id='$uid' LIMIT 1");
if($uq&&($ud=mysqli_fetch_assoc($uq))){ $subcity_id=$ud['workplace']??''; $subcity_name=$ud['subcityname']??'Subcity'; }
$subcity_esc=mysqli_real_escape_string($con,$subcity_id);

$per_page=isset($_GET['per_page'])?(int)$_GET['per_page']:25;
if(!in_array($per_page,[10,25,50,100])) $per_page=25;
$page=max(1,(int)($_GET['page']??1));
$search=trim($_GET['search']??'');
$filter_status=trim($_GET['reg_status']??'');

$wp=["m.subcity_id='$subcity_esc'"];
if(!empty($search)){ $se=mysqli_real_escape_string($con,$search); $wp[]="(m.code LIKE '%$se%' OR m.phone LIKE '%$se%')"; }
if(!empty($filter_status)&&$filter_status!=='All'){ $ste=mysqli_real_escape_string($con,$filter_status); $wp[]="m.registered_status='$ste'"; }
$where_sql='WHERE '.implode(' AND ',$wp);

if(isset($_GET['export'])&&$_GET['export']==='csv'){
    $eq=mysqli_query($con,"SELECT m.*,a.association_name,a.association_year FROM associationmember m LEFT JOIN farmer_association a ON a.id=m.assoc_id $where_sql ORDER BY m.id DESC");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=assoc_members_'.date('Y-m-d_His').'.csv');
    $out=fopen('php://output','w'); fprintf($out,chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($out,['#','Status','Code','Association','Year','Member ID','Zone','Phone']);
    $n=0; while($row=mysqli_fetch_assoc($eq)){ $n++; fputcsv($out,[$n,$row['registered_status'],$row['code'],$row['association_name'],$row['association_year'],$row['member_id'],$row['zones'],$row['phone']]); }
    fclose($out); exit;
}

$cr=mysqli_query($con,"SELECT COUNT(*) FROM associationmember m $where_sql");
$total_rows=(int)mysqli_fetch_row($cr)[0];
$total_pages=max(1,ceil($total_rows/$per_page));
$page=min($page,$total_pages);
$offset=($page-1)*$per_page;

$stats_q=mysqli_query($con,"SELECT COUNT(*) as total FROM associationmember m $where_sql");
$stats=mysqli_fetch_assoc($stats_q)?:['total'=>0];

$rows=[];
$q=mysqli_query($con,"SELECT m.*,a.association_name,a.association_year FROM associationmember m LEFT JOIN farmer_association a ON a.id=m.assoc_id $where_sql ORDER BY m.id DESC LIMIT $per_page OFFSET $offset");
if($q){ while($r=mysqli_fetch_assoc($q)) $rows[]=$r; }

// Resolve member name helper
function resolveMemberName($con, $member_id, $status) {
    if ($status === 'አርሶ አደር') {
        $q = mysqli_query($con, "SELECT fullname, gender, work_type, work_field_wants_engage, subcity_id, woreda_id FROM farmersdb WHERE reg_code_no='$member_id'");
    } elseif ($status === 'የአርሶ አደር ቤተሰብ') {
        $q = mysqli_query($con, "SELECT fullname, gender, work_type, work_field_wants_engage, subcity_id, woreda_id FROM farmerfamilydb WHERE reg_code_no='$member_id'");
    } else { return []; }
    return $q ? (mysqli_fetch_assoc($q) ?: []) : [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Association Members | FUADIMS</title>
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
    .btn-export{background:#0284c7;color:#fff;border:none;border-radius:8px;padding:8px 14px;font-size:13px;font-weight:600;text-decoration:none !important;display:inline-flex;align-items:center;gap:6px;transition:all .2s;}
    .btn-export:hover{background:#0369a1;color:#fff;}
    .table-wrap{overflow-x:auto;}
    table.modern{width:100%;border-collapse:collapse;font-size:13px;text-align:left;}
    table.modern thead th{background:#f8fafc;color:#475569;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;padding:12px 14px;border-bottom:2px solid var(--border);white-space:nowrap;}
    table.modern tbody td{padding:10px 14px;border-bottom:1px solid var(--border);vertical-align:middle;color:var(--text);white-space:nowrap;}
    table.modern tbody tr:hover{background:#f1f5f9;}
    .badge-pill{display:inline-block;padding:4px 10px;border-radius:12px;font-size:11px;font-weight:700;}
    .badge-male{background:#e0f2fe;color:#0369a1;}
    .badge-female{background:#fce7f3;color:#be185d;}
    .badge-assoc{background:#e0e7ff;color:#4338ca;}
    .badge-neutral{background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;}
    .pagination-wrap{padding:1rem 1.5rem;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;background:#fff;}
    .pagination-info{font-size:13px;color:var(--muted);}
    .pagination-nav{display:flex;gap:4px;align-items:center;}
    .pag-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border-radius:6px;border:1px solid var(--border);background:#fff;font-size:12px;font-weight:600;color:var(--text);text-decoration:none !important;transition:all .2s;}
    .pag-btn:hover:not(.disabled){border-color:var(--brand);color:var(--brand);}
    .pag-btn.active{background:var(--brand);color:#fff;border-color:var(--brand);}
    .pag-btn.disabled{opacity:.4;pointer-events:none;}
    .no-results{text-align:center;padding:3rem 1rem;color:var(--muted);}
    .no-results i{font-size:48px;margin-bottom:1rem;color:#cbd5e1;}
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
              <i class="fas fa-user-friends mr-2" style="color:var(--brand);"></i>Association Member Data (<?= htmlspecialchars($subcity_name) ?> Subcity)
            </h4>
            <small class="text-muted">DFR Management &bull; Association Member Registry &bull; <?= htmlspecialchars($subcity_name) ?></small>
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
              <h2><i class="fas fa-user-friends mr-2"></i>All Association Members (<?= htmlspecialchars($subcity_name) ?>)</h2>
              <p>Total <?= number_format($total_rows) ?> members matching current filter</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-users mr-1"></i><?= number_format((int)$stats['total']) ?> Members</span>
            </div>
          </div>

          <form method="GET" action="viewAssociationMember.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Search code, phone…" value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach([10,25,50,100] as $pp): ?>
                  <option value="<?= $pp ?>" <?= $per_page==$pp?'selected':'' ?>><?= $pp ?> per page</option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn-brand"><i class="fas fa-search"></i> Search</button>
              <?php if(!empty($search)): ?><a href="viewAssociationMember.php" class="btn-outline-brand"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
              <input type="hidden" name="page" value="1">
            </div>
          </form>

          <div class="table-wrap">
            <table class="modern">
              <thead>
                <tr>
                  <th>#</th><th>Status</th><th>Code</th><th>Association</th><th>Year</th>
                  <th>Member Name</th><th>Gender</th><th>Work Type</th><th>Work Field</th>
                  <th>Subcity</th><th>Woreda</th><th>Zone</th><th>Phone</th>
                </tr>
              </thead>
              <tbody>
                <?php if(empty($rows)): ?>
                  <tr><td colspan="13"><div class="no-results"><i class="fas fa-user-friends d-block"></i><p>No members found</p></div></td></tr>
                <?php else: ?>
                  <?php $rn=$offset; foreach($rows as $row): $rn++;
                    $member_id=mysqli_real_escape_string($con,$row['member_id']??'');
                    $status=$row['registered_status']??'';
                    $minfo=resolveMemberName($con,$member_id,$status);
                    $subcity_name_m='';
                    if(!empty($minfo['subcity_id'])){ $sq=mysqli_query($con,"SELECT subcityname FROM subcity WHERE id='".$minfo['subcity_id']."'"); if($sq&&$sr=mysqli_fetch_assoc($sq)) $subcity_name_m=$sr['subcityname']??''; }
                    $woreda_name_m='';
                    if(!empty($minfo['woreda_id'])){ $wq=mysqli_query($con,"SELECT woredaname FROM woreda WHERE id='".$minfo['woreda_id']."'"); if($wq&&$wr=mysqli_fetch_assoc($wq)) $woreda_name_m=$wr['woredaname']??''; }
                    $gender_val=strtolower($minfo['gender']??'');
                  ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                      <td><span class="badge-pill badge-assoc"><?= htmlspecialchars($status) ?></span></td>
                      <td><code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:11px;color:#475569;"><?= htmlspecialchars($row['code']??'-') ?></code></td>
                      <td><div style="font-weight:600;"><?= htmlspecialchars($row['association_name']??'-') ?></div></td>
                      <td><?= htmlspecialchars($row['association_year']??'-') ?></td>
                      <td><?= htmlspecialchars($minfo['fullname']??'-') ?></td>
                      <td><span class="badge-pill <?= $gender_val==='female'?'badge-female':'badge-male' ?>"><?= ucfirst($gender_val?:'-') ?></span></td>
                      <td><?= htmlspecialchars($minfo['work_type']??'-') ?></td>
                      <td><?= htmlspecialchars($minfo['work_field_wants_engage']??'-') ?></td>
                      <td><?= htmlspecialchars($subcity_name_m?:'-') ?></td>
                      <td><?= htmlspecialchars($woreda_name_m?'Woreda '.$woreda_name_m:'-') ?></td>
                      <td><?= htmlspecialchars($row['zones']??'-') ?></td>
                      <td><?= htmlspecialchars($row['phone']??'-') ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="pagination-wrap">
            <div class="pagination-info">Showing <strong><?= $total_rows>0?($offset+1):0 ?>–<?= min($offset+$per_page,$total_rows) ?></strong> of <strong><?= number_format($total_rows) ?></strong> members</div>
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