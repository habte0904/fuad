<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
include('../database/includes/config.php');
$uid = $_SESSION['id'] ?? '';
if (empty($_SESSION['hoadmin'])) {
    header('location:../index.php');
    exit;
}

// ─── AJAX: Toggle user active status ────────────────────────────────────────
if (isset($_POST['toggle_status']) && isset($_POST['user_id'])) {
    $toggle_id = (int)$_POST['user_id'];
    // Prevent admin from deactivating their own account
    if ($toggle_id === (int)$uid) {
        echo json_encode(['success' => false, 'message' => 'You cannot deactivate your own account.']);
        exit;
    }
    $cur = mysqli_fetch_assoc(mysqli_query($con, "SELECT activeStatus FROM users WHERE id='$toggle_id' LIMIT 1"));
    if (!$cur) { echo json_encode(['success' => false, 'message' => 'User not found.']); exit; }
    $new_status = ($cur['activeStatus'] == 1) ? 0 : 1;
    mysqli_query($con, "UPDATE users SET activeStatus='$new_status' WHERE id='$toggle_id'");
    echo json_encode(['success' => true, 'new_status' => $new_status]);
    exit;
}

// ─── AJAX: Fetch woredas by subcity ──────────────────────────────────────────
if (isset($_GET['get_woredas']) && isset($_GET['sc_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    $sc_id = (int)$_GET['sc_id'];
    $w_list = [];
    if ($sc_id > 0) {
        $wq = mysqli_query($con, "SELECT id, woredaname FROM woreda WHERE sc_id = '$sc_id' ORDER BY CAST(woredaname AS UNSIGNED), woredaname ASC");
        while ($wr = mysqli_fetch_assoc($wq)) {
            $w_list[] = $wr;
        }
    }
    echo json_encode($w_list);
    exit;
}

// ─── Server-side pagination & search ───────────────────────────────────────
$per_page   = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 25;
if (!in_array($per_page, [10, 25, 50, 100])) $per_page = 25;

$page             = max(1, (int)($_GET['page'] ?? 1));
$search           = trim($_GET['search'] ?? '');
$filter_status    = $_GET['status'] ?? '';
$filter_workplace = $_GET['workplace'] ?? '';
$filter_sc        = isset($_GET['subcity']) ? (int)$_GET['subcity'] : 0;
$filter_wd        = isset($_GET['woreda']) ? (int)$_GET['woreda'] : 0;

// Build WHERE clause
$where_parts = [];

if (!empty($search)) {
    // Multi-term flexible search: matches first name, last name, full name, email, user ID, phone, role, workplace, subcity, woreda
    $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);
    foreach ($terms as $term) {
        $term_escaped = mysqli_real_escape_string($con, $term);
        $where_parts[] = "(
            u.firstname LIKE '%$term_escaped%' OR 
            u.lastname LIKE '%$term_escaped%' OR 
            CONCAT(u.firstname, ' ', u.lastname) LIKE '%$term_escaped%' OR 
            CONCAT(u.lastname, ' ', u.firstname) LIKE '%$term_escaped%' OR 
            u.email LIKE '%$term_escaped%' OR 
            u.userid LIKE '%$term_escaped%' OR 
            u.phone LIKE '%$term_escaped%' OR 
            u.userStatus LIKE '%$term_escaped%' OR
            (CASE WHEN u.userStatus = 'user' THEN 'expert' ELSE '' END) LIKE '%$term_escaped%' OR
            u.workplace LIKE '%$term_escaped%' OR
            s.subcityname LIKE '%$term_escaped%' OR 
            w.woredaname LIKE '%$term_escaped%' OR
            CONCAT('Woreda ', w.woredaname) LIKE '%$term_escaped%' OR
            (CASE WHEN u.wp_check = 'ho' OR TRIM(u.workplace) = 'Head Office' THEN 'Head Office' ELSE '' END) LIKE '%$term_escaped%'
        )";
    }
}
if (!empty($filter_status)) {
    $fs = mysqli_real_escape_string($con, $filter_status);
    $where_parts[] = "u.userStatus = '$fs'";
}
if ($filter_workplace === 'ho') {
    $where_parts[] = "(u.wp_check = 'ho' OR TRIM(u.workplace) = 'Head Office' OR u.workplace = '' OR u.workplace IS NULL)";
} elseif ($filter_workplace === 'sc') {
    $where_parts[] = "(u.wp_check = 'sc' OR (TRIM(u.workplace) != 'Head Office' AND (u.woreda_id = 0 OR u.woreda_id IS NULL OR u.woreda_id = '')))";
} elseif ($filter_workplace === 'wd') {
    $where_parts[] = "(u.wp_check = 'wd' OR u.woreda_id > 0)";
}

if ($filter_sc > 0) {
    $where_parts[] = "(u.workplace = '$filter_sc' OR w.sc_id = '$filter_sc')";
}

if ($filter_wd > 0) {
    $where_parts[] = "u.woreda_id = '$filter_wd'";
}

$where_sql = !empty($where_parts) ? 'WHERE ' . implode(' AND ', $where_parts) : '';

// Total count
$count_result = mysqli_query($con, "
    SELECT COUNT(*) 
    FROM users u
    LEFT JOIN subcity s ON s.id = u.workplace
    LEFT JOIN woreda w ON w.id = u.woreda_id
    $where_sql
");
$total_rows   = (int)mysqli_fetch_row($count_result)[0];
$total_pages  = max(1, ceil($total_rows / $per_page));
$page         = min($page, $total_pages);
$offset       = ($page - 1) * $per_page;

// Fetch users with subcity and woreda join
$users = [];
$q = mysqli_query($con, "
    SELECT u.*, s.subcityname, w.woredaname
    FROM users u
    LEFT JOIN subcity s ON s.id = u.workplace
    LEFT JOIN woreda w ON w.id = u.woreda_id
    $where_sql
    ORDER BY u.id DESC
    LIMIT $per_page OFFSET $offset
");
while ($row = mysqli_fetch_assoc($q)) {
    $users[] = $row;
}

// Stats for summary row
$stats = mysqli_fetch_assoc(mysqli_query($con, "
    SELECT COUNT(*) as total,
           SUM(CASE WHEN activeStatus=1 THEN 1 ELSE 0 END) as active,
           SUM(CASE WHEN userStatus='admin' THEN 1 ELSE 0 END) as admins
    FROM users
"));

// Subcity list for filter
$subcities_q = mysqli_query($con, "SELECT id, subcityname FROM subcity ORDER BY subcityname");
$subcities = [];
while ($r = mysqli_fetch_assoc($subcities_q)) $subcities[] = $r;

// Available woredas if subcity selected
$active_woredas = [];
if ($filter_sc > 0) {
    $wq = mysqli_query($con, "SELECT id, woredaname FROM woreda WHERE sc_id = '$filter_sc' ORDER BY CAST(woredaname AS UNSIGNED), woredaname ASC");
    while ($wr = mysqli_fetch_assoc($wq)) {
        $active_woredas[] = $wr;
    }
}

// ─── Reusable table and pagination renderer ──────────────────────────────────
function renderUserTable($users, $offset, $per_page, $total_rows, $total_pages, $page, $search, $uid) {
    $nav_params = $_GET;
    unset($nav_params['ajax']);
?>
  <!-- Table -->
  <div class="table-wrap">
    <table class="modern">
      <thead>
        <tr>
          <th>#</th>
          <th>User ID</th>
          <th>User</th>
          <th>Email</th>
          <th>Role</th>
          <th>Level</th>
          <th>Workplace</th>
          <th>Modules</th>
          <th>Status</th>
          <th style="text-align:center;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr>
            <td colspan="10">
              <div class="no-results">
                <i class="fas fa-search d-block"></i>
                <p>No users found<?= !empty($search) ? ' for "'.htmlspecialchars($search).'"' : '' ?></p>
                <?php if (!empty($search)): ?>
                  <button type="button" class="btn-outline-brand mt-3" onclick="clearSearchFilter()" style="font-size:12px; padding:5px 14px; display:inline-flex; align-items:center;">
                    <i class="fas fa-times mr-1"></i>Clear Search
                  </button>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php $row_num = $offset; foreach ($users as $row): $row_num++; ?>
            <tr>
              <td class="text-muted" style="font-size:12px;"><?= $row_num ?></td>
              <td>
                <code style="background:#f1f5f9; padding:2px 6px; border-radius:4px; font-size:11.5px; color:#475569;">
                  <?= htmlspecialchars($row['userid'] ?: '-') ?>
                </code>
              </td>
              <td>
                <div class="d-flex align-items-center" style="gap:10px;">
                  <?php if (!empty($row['images'])): ?>
                    <img src="includes/userimages/<?= htmlspecialchars($row['images']) ?>" class="user-avatar" alt="">
                  <?php else: ?>
                    <div class="user-avatar-placeholder">
                      <?= htmlspecialchars(mb_strtoupper(mb_substr(trim($row['firstname'] ?? 'U'), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                    </div>
                  <?php endif; ?>
                  <div>
                    <div style="font-weight:600; font-size:13.5px;">
                      <?= htmlspecialchars(trim(($row['firstname'] ?? '') . ' ' . ($row['lastname'] ?? ''))) ?>
                    </div>
                    <div style="font-size:11.5px; color:#94a3b8;">
                      <?= htmlspecialchars($row['phone'] ?? '') ?>
                    </div>
                  </div>
                </div>
              </td>
              <td style="font-size:13px;">
                <?= htmlspecialchars($row['email'] ?? '') ?>
              </td>
              <td>
                <?php
                  $role = $row['userStatus'] ?? '';
                  $role_class = match($role) {
                    'admin' => 'badge-admin',
                    'director' => 'badge-director',
                    default => 'badge-user'
                  };
                ?>
                <span class="badge-status <?= $role_class ?>">
                  <?= htmlspecialchars(ucfirst($role)) ?>
                </span>
              </td>
              <td>
                <?php
                  $wp_check = strtolower(trim($row['wp_check'] ?? ''));
                  $woreda_id = (int)($row['woreda_id'] ?? 0);
                  $workplace = trim($row['workplace'] ?? '');

                  if ($wp_check === 'wd' || $woreda_id > 0) {
                      echo '<span class="badge-level badge-level-wd"><i class="fas fa-map-marker-alt mr-1"></i>Woreda</span>';
                  } elseif ($wp_check === 'sc' || (!empty($row['subcityname']) && $workplace !== 'Head Office')) {
                      echo '<span class="badge-level badge-level-sc"><i class="fas fa-city mr-1"></i>Subcity</span>';
                  } else {
                      echo '<span class="badge-level badge-level-ho"><i class="fas fa-building mr-1"></i>Head Office</span>';
                  }
                ?>
              </td>
              <td style="font-size:13px;">
                <?php
                  $woreda_id = (int)($row['woreda_id'] ?? 0);
                  $workplace  = trim($row['workplace'] ?? '');
                  $sc_name   = $row['subcityname'] ?? '';
                  $wd_name   = $row['woredaname'] ?? '';

                  if ($woreda_id > 0 && !empty($sc_name)) {
                      echo '<div style="font-weight:600; color:#1e293b;">' . htmlspecialchars($sc_name) . '</div>';
                      echo '<div style="font-size:11.5px; color:#ea580c; display:inline-flex; align-items:center; gap:3px;">';
                      echo '<i class="fas fa-map-pin" style="font-size:10px;"></i> Woreda ' . htmlspecialchars($wd_name ?: $woreda_id);
                      echo '</div>';
                  } elseif ($woreda_id > 0) {
                      echo '<div style="font-size:12px; color:#ea580c; font-weight:600;"><i class="fas fa-map-pin mr-1"></i>Woreda ' . htmlspecialchars($wd_name ?: $woreda_id) . '</div>';
                  } elseif (!empty($sc_name)) {
                      echo '<div style="font-weight:600; color:#0369a1;"><i class="fas fa-city mr-1" style="font-size:11px;"></i>' . htmlspecialchars($sc_name) . '</div>';
                  } elseif ($workplace === 'Head Office' || $workplace === '' || $workplace === null || $wp_check === 'ho') {
                      echo '<span style="color:#008785; font-weight:600;"><i class="fas fa-building mr-1"></i>Head Office</span>';
                  } else {
                      echo htmlspecialchars($workplace);
                  }
                ?>
              </td>
              <td>
                <div class="d-flex" style="gap:4px; flex-wrap:wrap;">
                  <span class="badge-module-<?= $row['adModule']==='on'?'on':'off' ?>">AD</span>
                  <span class="badge-module-<?= $row['ldModule']==='on'?'on':'off' ?>">LD</span>
                  <span class="badge-module-<?= $row['fdrModule']==='on'?'on':'off' ?>">DFR</span>
                </div>
              </td>
              <td>
                <span class="badge-status <?= $row['activeStatus']==1 ? 'badge-active' : 'badge-inactive' ?>">
                  <?= $row['activeStatus']==1 ? 'Active' : 'Inactive' ?>
                </span>
              </td>
              <td style="text-align:center;">
                <div class="d-flex justify-content-center" style="gap:6px;">
                  <a href="editUsers.php?cid=<?= $row['id'] ?>&action=edit" class="btn-action edit" title="Edit User">
                    <i class="fas fa-edit" style="font-size:12px;"></i>
                  </a>
                  <?php if ((int)$row['id'] !== (int)$uid): ?>
                  <button type="button"
                    class="btn-action <?= $row['activeStatus']==1 ? 'deactivate' : 'activate' ?> toggle-status-btn"
                    data-id="<?= $row['id'] ?>"
                    data-status="<?= (int)$row['activeStatus'] ?>"
                    title="<?= $row['activeStatus']==1 ? 'Deactivate User' : 'Activate User' ?>">
                    <i class="fas <?= $row['activeStatus']==1 ? 'fa-lock' : 'fa-lock-open' ?>" style="font-size:12px;"></i>
                  </button>
                  <?php endif; ?>
                </div>
              </td>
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
      of <strong><?= number_format($total_rows) ?></strong> users
    </div>

    <div class="pagination-nav">
      <!-- First & Prev -->
      <a href="?<?= http_build_query(array_merge($nav_params, ['page'=>1])) ?>"
         data-page="1"
         class="pag-btn pag-link <?= $page<=1?'disabled':'' ?>" title="First page">
        <i class="fas fa-angle-double-left"></i>
      </a>
      <a href="?<?= http_build_query(array_merge($nav_params, ['page'=>max(1,$page-1)])) ?>"
         data-page="<?= max(1,$page-1) ?>"
         class="pag-btn pag-link <?= $page<=1?'disabled':'' ?>" title="Previous page">
        <i class="fas fa-angle-left"></i>
      </a>

      <!-- Page numbers -->
      <?php
        $start_page = max(1, $page - 2);
        $end_page   = min($total_pages, $page + 2);
        for ($p = $start_page; $p <= $end_page; $p++):
      ?>
        <a href="?<?= http_build_query(array_merge($nav_params, ['page'=>$p])) ?>"
           data-page="<?= $p ?>"
           class="pag-btn pag-link <?= $p==$page?'active':'' ?>">
          <?= $p ?>
        </a>
      <?php endfor; ?>

      <!-- Next & Last -->
      <a href="?<?= http_build_query(array_merge($nav_params, ['page'=>min($total_pages,$page+1)])) ?>"
         data-page="<?= min($total_pages,$page+1) ?>"
         class="pag-btn pag-link <?= $page>=$total_pages?'disabled':'' ?>" title="Next page">
        <i class="fas fa-angle-right"></i>
      </a>
      <a href="?<?= http_build_query(array_merge($nav_params, ['page'=>$total_pages])) ?>"
         data-page="<?= $total_pages ?>"
         class="pag-btn pag-link <?= $page>=$total_pages?'disabled':'' ?>" title="Last page">
        <i class="fas fa-angle-double-right"></i>
      </a>
    </div>
  </div>
<?php
}

// ─── AJAX Table Response ─────────────────────────────────────────────────────
if (isset($_GET['ajax'])) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    ob_start();
    renderUserTable($users, $offset, $per_page, $total_rows, $total_pages, $page, $search, $uid);
    $html = ob_get_clean();
    echo json_encode([
        'success' => true,
        'html' => $html,
        'total_rows' => $total_rows,
        'summary' => 'Total ' . number_format($total_rows) . ' users matching current filter',
        'has_filters' => (!empty($search) || !empty($filter_status) || !empty($filter_workplace) || $filter_sc > 0 || $filter_wd > 0)
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>User Directory | FUADIMS</title>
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

    /* Page header */
    .page-card { background:#fff; border-radius:14px; border:1px solid var(--border);
                 box-shadow:0 2px 8px rgba(15,23,42,.05); margin-bottom:20px; overflow:hidden; }
    .page-card .card-header-custom {
      background: linear-gradient(135deg, #008785 0%, #005a58 100%);
      padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    }
    .page-card .card-header-custom h2 { color:#fff; margin:0; font-size:18px; font-weight:700; }
    .page-card .card-header-custom p  { color:#c7eeec; margin:0; font-size:13px; }

    /* Stat chips */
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

    .search-wrap { position:relative; flex:1; min-width:200px; max-width:340px; }
    .search-wrap .search-icon { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:13px; pointer-events:none; transition:color .2s; }
    .search-wrap input { padding-left:34px; padding-right:32px; width:100%; border:1px solid var(--border); border-radius:8px; height:36px; font-size:13px; outline:none; transition:border-color .2s; }
    .search-wrap input:focus { border-color:var(--brand); }
    .search-wrap .search-clear {
      position:absolute; right:8px; top:50%; transform:translateY(-50%);
      background:none; border:none; color:#94a3b8; font-size:18px; line-height:1;
      cursor:pointer; padding:2px 6px; border-radius:50%; transition:all .2s;
    }
    .search-wrap .search-clear:hover { color:#0f172a; background:#e2e8f0; }
    .search-wrap.is-loading .search-icon { color:var(--brand); }

    #userTableContainer { position:relative; min-height:160px; transition:opacity .2s; }
    #userTableContainer.is-loading { opacity:0.55; pointer-events:none; }

    .btn-brand { background:var(--brand); color:#fff; border:none; border-radius:8px;
                 padding:7px 18px; font-size:13px; font-weight:600; cursor:pointer;
                 transition:background .2s; display:inline-flex; align-items:center; }
    .btn-brand:hover { background:var(--brand-dark); color:#fff; }
    .btn-outline-brand { background:#fff; color:var(--brand); border:1.5px solid var(--brand);
                         border-radius:8px; padding:6px 16px; font-size:13px; font-weight:600;
                         cursor:pointer; transition:all .2s; text-decoration:none !important; }
    .btn-outline-brand:hover { background:var(--brand-light); }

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
    .badge-status { display:inline-block; padding:3px 9px; border-radius:6px; font-size:11px; font-weight:700; }
    .badge-admin   { background:#dcfce7; color:#15803d; }
    .badge-user    { background:#e0f2fe; color:#0369a1; }
    .badge-director{ background:#fef9c3; color:#a16207; }
    .badge-active  { background:#dcfce7; color:#15803d; }
    .badge-inactive{ background:#fee2e2; color:#b91c1c; }
    .badge-module-on  { background:#dcfce7; color:#15803d; font-size:10px; padding:2px 6px; border-radius:4px; font-weight:700; }
    .badge-module-off { background:#f1f5f9; color:#94a3b8; font-size:10px; padding:2px 6px; border-radius:4px; font-weight:700; }

    /* Work Level Badges */
    .badge-level { display:inline-flex; align-items:center; gap:4px; padding:3px 8px; border-radius:6px; font-size:11px; font-weight:700; white-space:nowrap; }
    .badge-level-ho { background:#e6f6f5; color:#008785; border:1px solid #b2e4e2; }
    .badge-level-sc { background:#e0f2fe; color:#0284c7; border:1px solid #bae6fd; }
    .badge-level-wd { background:#ffedd5; color:#ea580c; border:1px solid #fed7aa; }

    /* Avatar */
    .user-avatar { width:34px; height:34px; border-radius:50%; object-fit:cover;
                   border:2px solid var(--border); }
    .user-avatar-placeholder { width:34px; height:34px; border-radius:50%;
                               background:var(--brand-light); color:var(--brand);
                               display:inline-flex; align-items:center; justify-content:center;
                               font-weight:700; font-size:13px; }

    /* Action buttons */
    .btn-action { display:inline-flex; align-items:center; justify-content:center;
                  width:30px; height:30px; border-radius:7px; border:none; cursor:pointer;
                  transition:all .2s; text-decoration:none !important; }
    .btn-action.view { background:#e0f2fe; color:#0284c7; }
    .btn-action.edit { background:#dcfce7; color:#15803d; }
    .btn-action.view:hover { background:#0284c7; color:#fff; }
    .btn-action.edit:hover { background:#15803d; color:#fff; }
    .btn-action.activate   { background:#dcfce7; color:#15803d; }
    .btn-action.deactivate { background:#fee2e2; color:#b91c1c; }
    .btn-action.activate:hover   { background:#15803d; color:#fff; }
    .btn-action.deactivate:hover { background:#b91c1c; color:#fff; }
    .btn-action.loading { opacity:.6; pointer-events:none; }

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

    /* No results */
    .no-results { text-align:center; padding:48px 20px; color:var(--muted); }
    .no-results i { font-size:36px; margin-bottom:12px; color:#cbd5e1; }
    .no-results p { font-size:14px; margin:0; }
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
            <h4 class="m-0 font-weight-bold" style="color:#0f172a;">
              <i class="fas fa-users mr-2" style="color:var(--brand);"></i>User Directory
            </h4>
            <small class="text-muted">Manage all system user accounts</small>
          </div>
          <a href="account.php" class="btn-brand" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
            <i class="fas fa-user-plus"></i> Add New User
          </a>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
        <div class="page-card">

          <!-- Card Header -->
          <div class="card-header-custom">
            <div>
              <h2><i class="fas fa-users mr-2"></i>All System Users</h2>
              <p id="resultSummary">Total <?= number_format($total_rows) ?> users matching current filter</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <span class="stat-chip"><i class="fas fa-check-circle mr-1"></i><?= $stats['active'] ?> Active</span>
              <span class="stat-chip"><i class="fas fa-shield-alt mr-1"></i><?= $stats['admins'] ?> Admins</span>
              <span class="stat-chip"><i class="fas fa-users mr-1"></i><?= $stats['total'] ?> Total</span>
            </div>
          </div>

          <!-- Toolbar: search + filters -->
          <form method="GET" action="viewUsers.php" id="filterForm">
            <div class="toolbar">
              <div class="search-wrap" id="searchWrap">
                <i class="fas fa-search search-icon" id="searchIcon"></i>
                <input type="text" name="search" id="searchInput" placeholder="Search name, email, phone, ID…" value="<?= htmlspecialchars($search) ?>" autocomplete="off">
                <button type="button" id="searchClearBtn" class="search-clear" title="Clear search" style="<?= !empty($search) ? 'display:block;' : 'display:none;' ?>">&times;</button>
              </div>

              <select name="status" id="statusFilter">
                <option value="">All Roles</option>
                <option value="admin"      <?= $filter_status==='admin'      ? 'selected':'' ?>>Admin</option>
                <option value="user"       <?= $filter_status==='user'       ? 'selected':'' ?>>Expert / User</option>
                <option value="director"   <?= $filter_status==='director'   ? 'selected':'' ?>>Director</option>
                <option value="sector"     <?= $filter_status==='sector'     ? 'selected':'' ?>>Sector</option>
                <option value="commission" <?= $filter_status==='commission' ? 'selected':'' ?>>Commission</option>
              </select>

              <select name="workplace" id="workplaceFilter">
                <option value="">All Workplaces</option>
                <option value="ho" <?= $filter_workplace==='ho' ? 'selected':'' ?>>Head Office</option>
                <option value="sc" <?= $filter_workplace==='sc' ? 'selected':'' ?>>Subcity</option>
                <option value="wd" <?= $filter_workplace==='wd' ? 'selected':'' ?>>Woreda</option>
              </select>

              <!-- Specific Subcity filter -->
              <select name="subcity" id="subcityFilter">
                <option value="">All Subcities</option>
                <?php foreach ($subcities as $sc): ?>
                  <option value="<?= $sc['id'] ?>" <?= $filter_sc == (int)$sc['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($sc['subcityname']) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <!-- Dynamic Woreda filter -->
              <select name="woreda" id="woredaFilter" <?= empty($active_woredas) && $filter_sc == 0 ? 'disabled' : '' ?>>
                <option value="">All Woredas</option>
                <?php foreach ($active_woredas as $wd_item): ?>
                  <option value="<?= $wd_item['id'] ?>" <?= $filter_wd == (int)$wd_item['id'] ? 'selected' : '' ?>>
                    Woreda <?= htmlspecialchars($wd_item['woredaname']) ?>
                  </option>
                <?php endforeach; ?>
              </select>

              <select name="per_page" id="perPageFilter">
                <?php foreach ([10,25,50,100] as $pp): ?>
                  <option value="<?=$pp?>" <?=$per_page==$pp?'selected':''?>><?=$pp?> per page</option>
                <?php endforeach; ?>
              </select>

              <button type="submit" class="btn-brand">
                <i class="fas fa-search mr-1"></i>Search
              </button>

              <a href="viewUsers.php" class="btn-outline-brand" id="clearFilterBtn" style="<?= (!empty($search) || !empty($filter_status) || !empty($filter_workplace) || $filter_sc > 0 || $filter_wd > 0) ? 'display:inline-flex;' : 'display:none;' ?> align-items:center;">
                <i class="fas fa-times mr-1"></i>Clear
              </a>

              <input type="hidden" name="page" id="pageInput" value="<?= $page ?>">
            </div>
          </form>

          <!-- Table Container -->
          <div id="userTableContainer">
            <?php renderUserTable($users, $offset, $per_page, $total_rows, $total_pages, $page, $search, $uid); ?>
          </div>

        </div><!-- /.page-card -->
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
(function () {
  var searchInput        = document.getElementById('searchInput');
  var searchClearBtn     = document.getElementById('searchClearBtn');
  var searchIcon         = document.getElementById('searchIcon');
  var searchWrap         = document.getElementById('searchWrap');
  var filterForm         = document.getElementById('filterForm');
  var pageInput          = document.getElementById('pageInput');
  var userTableContainer = document.getElementById('userTableContainer');
  var resultSummary      = document.getElementById('resultSummary');
  var clearFilterBtn     = document.getElementById('clearFilterBtn');

  var searchTimer = null;
  var currentAbort = null;

  // Toggle clear button icon visibility
  function updateClearButton() {
    if (searchInput.value.length > 0) {
      searchClearBtn.style.display = 'block';
    } else {
      searchClearBtn.style.display = 'none';
    }
  }

  // Clear search field
  window.clearSearchFilter = function () {
    searchInput.value = '';
    updateClearButton();
    searchInput.focus();
    performSearch(true, 1);
  };

  if (searchClearBtn) {
    searchClearBtn.addEventListener('click', window.clearSearchFilter);
  }

  // Perform AJAX search
  function performSearch(immediate, targetPage) {
    clearTimeout(searchTimer);

    var execute = function () {
      if (targetPage !== undefined && pageInput) {
        pageInput.value = targetPage;
      }

      var formData = new FormData(filterForm);
      var params = new URLSearchParams();
      formData.forEach(function (val, key) {
        if (val !== '') params.append(key, val);
      });
      params.set('ajax', '1');

      if (currentAbort) {
        currentAbort.abort();
      }
      currentAbort = new AbortController();

      // Show spinner & loading state without clearing focus
      searchIcon.className = 'fas fa-spinner fa-spin search-icon';
      searchWrap.classList.add('is-loading');
      userTableContainer.classList.add('is-loading');

      fetch('viewUsers.php?' + params.toString(), {
        signal: currentAbort.signal,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then(function (r) {
          if (!r.ok) throw new Error('HTTP status ' + r.status);
          return r.text();
        })
        .then(function (text) {
          var data;
          try {
            data = JSON.parse(text);
          } catch (e) {
            console.error('Search response is not JSON:', text);
            return;
          }
          if (data && data.success) {
            userTableContainer.innerHTML = data.html;
            if (resultSummary && data.summary) {
              resultSummary.textContent = data.summary;
            }
            if (clearFilterBtn) {
              clearFilterBtn.style.display = data.has_filters ? 'inline-flex' : 'none';
            }
            initStatusToggleButtons();

            // Update browser URL silently
            params.delete('ajax');
            var newUrl = 'viewUsers.php' + (params.toString() ? '?' + params.toString() : '');
            window.history.replaceState({}, '', newUrl);
          }
        })
        .catch(function (err) {
          if (err.name !== 'AbortError') {
            console.error('Search request error:', err);
          }
        })
        .finally(function () {
          searchIcon.className = 'fas fa-search search-icon';
          searchWrap.classList.remove('is-loading');
          userTableContainer.classList.remove('is-loading');
        });
    };

    if (immediate) {
      execute();
    } else {
      // 300ms debounce gives smooth and responsive live search
      searchTimer = setTimeout(execute, 300);
    }
  }

  // Typing event: responsive live search on any input
  searchInput.addEventListener('input', function () {
    updateClearButton();
    performSearch(false, 1);
  });

  // Enter key in search input searches immediately (even for single character)
  searchInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      performSearch(true, 1);
    }
  });

  // Submit button clicked
  filterForm.addEventListener('submit', function (e) {
    e.preventDefault();
    performSearch(true, 1);
  });

  var subcityFilter  = document.getElementById('subcityFilter');
  var woredaFilter   = document.getElementById('woredaFilter');

  // Dynamically load woredas when subcity selection changes
  if (subcityFilter && woredaFilter) {
    subcityFilter.addEventListener('change', function () {
      var scId = subcityFilter.value;
      woredaFilter.innerHTML = '<option value="">All Woredas</option>';

      if (!scId) {
        woredaFilter.disabled = true;
        performSearch(true, 1);
        return;
      }

      woredaFilter.disabled = true;
      fetch('viewUsers.php?get_woredas=1&sc_id=' + encodeURIComponent(scId))
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (Array.isArray(data) && data.length > 0) {
            data.forEach(function (wd) {
              var opt = document.createElement('option');
              opt.value = wd.id;
              opt.textContent = 'Woreda ' + wd.woredaname;
              woredaFilter.appendChild(opt);
            });
            woredaFilter.disabled = false;
          } else {
            woredaFilter.disabled = true;
          }
        })
        .catch(function (err) {
          console.error('Error fetching woredas:', err);
        })
        .finally(function () {
          performSearch(true, 1);
        });
    });
  }

  // Dropdown filter changes (status, workplace, woreda, per_page)
  filterForm.querySelectorAll('select').forEach(function (sel) {
    if (sel.id !== 'subcityFilter') {
      sel.addEventListener('change', function () {
        performSearch(true, 1);
      });
    }
  });

  // Reset/Clear toolbar button
  if (clearFilterBtn) {
    clearFilterBtn.addEventListener('click', function (e) {
      e.preventDefault();
      searchInput.value = '';
      updateClearButton();
      var sSel = document.getElementById('statusFilter');
      var wSel = document.getElementById('workplaceFilter');
      if (sSel) sSel.value = '';
      if (wSel) wSel.value = '';
      if (subcityFilter) subcityFilter.value = '';
      if (woredaFilter) {
        woredaFilter.innerHTML = '<option value="">All Woredas</option>';
        woredaFilter.value = '';
        woredaFilter.disabled = true;
      }
      performSearch(true, 1);
    });
  }

  // Pagination click delegation (instant AJAX navigation without full page reload)
  userTableContainer.addEventListener('click', function (e) {
    var link = e.target.closest('.pag-link');
    if (link && !link.classList.contains('disabled') && !link.classList.contains('active')) {
      e.preventDefault();
      var targetPage = link.dataset.page;
      if (targetPage) {
        performSearch(true, targetPage);
        userTableContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    }
  });

  // User active/inactive status toggle
  function initStatusToggleButtons() {
    document.querySelectorAll('.toggle-status-btn').forEach(function (btn) {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';

      btn.addEventListener('click', function () {
        var userId = btn.dataset.id;
        var currentStatus = parseInt(btn.dataset.status);
        var icon = btn.querySelector('i');

        btn.classList.add('loading');
        icon.className = 'fas fa-spinner fa-spin';

        var formData = new FormData();
        formData.append('toggle_status', '1');
        formData.append('user_id', userId);

        fetch('viewUsers.php', { method: 'POST', body: formData })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            btn.classList.remove('loading');
            if (data.success) {
              var newStatus = data.new_status;
              btn.dataset.status = newStatus;

              if (newStatus == 1) {
                btn.classList.remove('activate');
                btn.classList.add('deactivate');
                btn.title = 'Deactivate User';
                icon.className = 'fas fa-lock';
              } else {
                btn.classList.remove('deactivate');
                btn.classList.add('activate');
                btn.title = 'Activate User';
                icon.className = 'fas fa-lock-open';
              }

              var row = btn.closest('tr');
              var badge = row.querySelector('.badge-status.badge-active, .badge-status.badge-inactive');
              if (badge) {
                if (newStatus == 1) {
                  badge.className = 'badge-status badge-active';
                  badge.textContent = 'Active';
                } else {
                  badge.className = 'badge-status badge-inactive';
                  badge.textContent = 'Inactive';
                }
              }
            } else {
              icon.className = 'fas fa-lock';
              alert(data.message || 'An error occurred.');
            }
          })
          .catch(function () {
            btn.classList.remove('loading');
            icon.className = 'fas fa-lock';
            alert('Network error. Please try again.');
          });
      });
    });
  }

  // Initial binding
  initStatusToggleButtons();
})();
</script>
</body>
</html>
