<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['wadmin'])) { header('location:../index.php'); exit; }
$per_page = in_array((int)($_GET['per_page']??25),[10,25,50,100])?(int)($_GET['per_page']??25):25;
$page = max(1,(int)($_GET['page']??1));
$search = trim($_GET['search']??'');
$where_parts = ["t.approval='$uid'"];
if(!empty($search)){$se=mysqli_real_escape_string($con,$search);$where_parts[]="(t.Reg_code_no LIKE '%$se%' OR t.Full_name_Dev_household LIKE '%$se%' OR t.Gender LIKE '%$se%')";}
$where_sql = 'WHERE '.implode(' AND ',$where_parts);
if(isset($_GET['export'])&&$_GET['export']==='csv'){
  $eq=mysqli_query($con,"SELECT t.*,s.subcityname,w.woredaname FROM farmerddl t LEFT JOIN subcity s ON s.id=t.subcity_id LEFT JOIN woreda w ON w.id=t.woreda_id $where_sql ORDER BY t.id DESC");
  header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename=farmer_dir_'.date('Y-m-d_His').'.csv');
  $o=fopen('php://output','w');fprintf($o,chr(0xEF).chr(0xBB).chr(0xBF));fputcsv($o,['#','Reg Code','Full Name','Gender','Age','Male Family','Female Family','Total Family','Subcity','Woreda']);
  $n=0;while($r=mysqli_fetch_assoc($eq)){$n++;$tot=($r['family_male_no']??0)+($r['family_female_no']??0);fputcsv($o,[$n,$r['Reg_code_no']??'',$r['Full_name_Dev_household']??'',$r['Gender']??'',$r['Age']??'',$r['family_male_no']??'',$r['family_female_no']??'',$tot,$r['subcityname']??'',$r['woredaname']??'']);}fclose($o);exit;
}
$count_result=mysqli_query($con,"SELECT COUNT(*) FROM farmerddl t $where_sql");
$total_rows=(int)mysqli_fetch_row($count_result)[0];$total_pages=max(1,ceil($total_rows/$per_page));$page=min($page,$total_pages);$offset=($page-1)*$per_page;
$records=[];$q=mysqli_query($con,"SELECT t.*,s.subcityname,w.woredaname FROM farmerddl t LEFT JOIN subcity s ON s.id=t.subcity_id LEFT JOIN woreda w ON w.id=t.woreda_id $where_sql ORDER BY t.id DESC LIMIT $per_page OFFSET $offset");
if($q)while($r=mysqli_fetch_assoc($q))$records[]=$r;
$page_title='Farmer Directory';$page_subtitle='DFR Management &bull; Farmer Directory (DDL)';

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
    .btn-tbl-action.view{background:#f1f5f9;color:#334155;} .btn-tbl-action.view:hover{background:#334155;color:#fff;}
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include("includes/header.php"); ?>
  <?php include("includes/sidebar.php"); ?>
  <div class="content-wrapper">
    <div class="content-header pb-0">
      <div class="container-fluid">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;"><i class="fas fa-users mr-2" style="color:var(--brand);"></i><?= htmlspecialchars($page_title) ?></h4>
            <small class="text-muted"><?= $page_subtitle ?></small>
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
              <h2><i class="fas fa-users mr-2"></i><?= htmlspecialchars($page_title) ?></h2>
              <p>Total <?= number_format($total_rows) ?> records</p>
            </div>
            <span class="stat-chip"><i class="fas fa-list mr-1"></i><?= number_format($total_rows) ?> Total</span>
          </div>
          <form method="GET" action="viewFarmerDir.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
              </div>
              <select name="per_page" onchange="document.getElementById('filterForm').submit()">
                <?php foreach([10,25,50,100] as $pp): ?><option value="<?= $pp ?>" <?= $per_page==$pp?'selected':'' ?>><?= $pp ?> per page</option><?php endforeach; ?>
              </select>
              <button type="submit" class="btn-brand"><i class="fas fa-search"></i> Search</button>
              <?php if(!empty($search)): ?><a href="viewFarmerDir.php" class="btn-outline-brand"><i class="fas fa-times"></i> Clear</a><?php endif; ?>
              <input type="hidden" name="page" value="1">
            </div>
          </form>
          <div class="table-wrap">
            <table class="modern">
              <thead><tr><th>#</th><th>Reg Code</th><th>Full Name</th><th>Gender</th><th>Age</th><th>Male Fam.</th><th>Female Fam.</th><th>Total Fam.</th><th>Subcity</th><th>Woreda</th><th style="text-align:center;">Actions</th></tr></thead>
              <tbody>
                <?php if(empty($records)): ?>
                  <tr><td colspan="11"><div class="no-results"><i class="fas fa-users d-block"></i><p>No records found<?= !empty($search)?' for &ldquo;'.htmlspecialchars($search).'&rdquo;':'' ?></p></div></td></tr>
                <?php else: ?>
                  <?php $rn=$offset; foreach($records as $row): $rn++; $tot=($row['family_male_no']??0)+($row['family_female_no']??0); $gb=strtolower($row['Gender']??'')==='female'?'badge-female':'badge-male'; ?>
                    <tr>
                      <td class="text-muted" style="font-size:12px;"><?= $rn ?></td>
                      <td><code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:11.5px;"><?= htmlspecialchars($row['Reg_code_no']??'-') ?></code></td>
                      <td style="font-weight:600;color:#0f172a;"><?= htmlspecialchars($row['Full_name_Dev_household']??'-') ?></td>
                      <td><span class="badge-pill <?= $gb ?>"><?= htmlspecialchars(ucfirst($row['Gender']??'-')) ?></span></td>
                      <td><?= htmlspecialchars($row['Age']??'-') ?></td>
                      <td><?= htmlspecialchars($row['family_male_no']??'-') ?></td>
                      <td><?= htmlspecialchars($row['family_female_no']??'-') ?></td>
                      <td style="font-weight:600;"><?= $tot ?></td>
                      <td><span class="badge-pill badge-subcity"><?= htmlspecialchars($row['subcityname']??'N/A') ?></span></td>
                      <td><span class="badge-pill badge-woreda"><?= htmlspecialchars($row['woredaname']??'N/A') ?></span></td>
                      <td style="text-align:center;white-space:nowrap;">
                        <a href="viewDetailsFarmer.php?cid=<?= $row['id'] ?>" class="btn-tbl-action view" title="View"><i class="fas fa-eye"></i></a>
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
var st;document.getElementById('searchInput').addEventListener('input',function(){clearTimeout(st);st=setTimeout(function(){document.querySelector('input[name="page"]').value=1;document.getElementById('filterForm').submit();},400);});
</script>
</body>
</html>
