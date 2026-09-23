<?php
// Fetch current user info once
$_header_user = [];
if (!empty($uid)) {
  $hq = mysqli_query($con, "SELECT firstname, lastname, userStatus, images FROM users WHERE id = '$uid' LIMIT 1");
  if ($hq)
    $_header_user = mysqli_fetch_assoc($hq) ?? [];
}
$_h_name = trim(($_header_user['firstname'] ?? '') . ' ' . ($_header_user['lastname'] ?? ''));
$_h_role = ucfirst($_header_user['userStatus'] ?? 'User');
$_h_img = $_header_user['images'] ?? '';
$_h_init = strtoupper(substr($_header_user['firstname'] ?? 'U', 0, 1));
$_h_time = date('D, d M Y · H:i');
?>
<style>
  /* ── Professional Top Header ─────────────────────────────── */
  .main-header.navbar {
    background: #ffffff !important;
    border-bottom: 1px solid #e2e8f0 !important;
    box-shadow: 0 1px 6px rgba(15, 23, 42, .07) !important;
    padding: 0 20px !important;
    height: 60px !important;
    min-height: 60px !important;
  }

  /* Sidebar toggle button */
  .main-header .pushmenu-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border-radius: 9px;
    background: #f1f5f9;
    border: none;
    cursor: pointer;
    color: #475569;
    transition: background .2s, color .2s;
    text-decoration: none;
  }

  .main-header .pushmenu-btn:hover {
    background: #008785;
    color: #fff;
  }

  /* Brand pill — system name */
  .header-brand {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 4px 12px;
    border-radius: 9999px;
    background: linear-gradient(135deg, #008785 0%, #006866 100%);
    text-decoration: none !important;
  }

  .header-brand span {
    font-size: 13px;
    font-weight: 800;
    color: #fff;
    letter-spacing: .3px;
    font-family: 'Plus Jakarta Sans', sans-serif;
  }

  .header-brand i {
    color: rgba(255, 255, 255, .8);
    font-size: 13px;
  }

  /* Date/time chip */
  .header-datetime {
    font-size: 11.5px;
    color: #94a3b8;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    white-space: nowrap;
  }

  .header-datetime i {
    color: #008785;
    font-size: 11px;
  }

  /* Icon action buttons */
  .hdr-icon-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border-radius: 9px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #475569;
    transition: all .2s;
    cursor: pointer;
    text-decoration: none !important;
    position: relative;
  }

  .hdr-icon-btn:hover {
    background: #008785;
    border-color: #008785;
    color: #fff;
  }

  .hdr-icon-btn .badge-dot {
    position: absolute;
    top: 6px;
    right: 6px;
    width: 8px;
    height: 8px;
    background: #ef4444;
    border-radius: 50%;
    border: 2px solid #fff;
  }

  /* Dropdown override */
  .hdr-dropdown .dropdown-menu {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(15, 23, 42, .12);
    padding: 6px;
    min-width: 200px;
    margin-top: 8px;
  }

  .hdr-dropdown .dropdown-menu .dropdown-item {
    border-radius: 8px;
    padding: 9px 12px;
    font-size: 13px;
    color: #374151;
    display: flex;
    align-items: center;
    gap: 9px;
    transition: background .15s;
    font-family: 'Plus Jakarta Sans', sans-serif;
  }

  .hdr-dropdown .dropdown-menu .dropdown-item:hover {
    background: #f1f5f9;
    color: #008785;
  }

  .hdr-dropdown .dropdown-menu .dropdown-item.danger {
    color: #dc2626;
  }

  .hdr-dropdown .dropdown-menu .dropdown-item.danger:hover {
    background: #fee2e2;
    color: #b91c1c;
  }

  .hdr-dropdown .dropdown-divider {
    margin: 4px 6px;
    border-color: #f1f5f9;
  }

  /* User avatar trigger */
  .user-avatar-btn {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 4px 10px 4px 4px;
    border-radius: 9999px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    cursor: pointer;
    transition: border-color .2s;
    text-decoration: none !important;
  }

  .user-avatar-btn:hover {
    border-color: #008785;
  }

  .user-avatar-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e2e8f0;
    flex-shrink: 0;
  }

  .user-avatar-initials {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: linear-gradient(135deg, #008785, #006866);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  .user-info-text .user-name {
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
    line-height: 1.2;
  }

  .user-info-text .user-role {
    font-size: 11px;
    color: #94a3b8;
  }

  /* User dropdown card */
  .user-dropdown-card {
    padding: 12px 14px 10px;
    border-bottom: 1px solid #f1f5f9;
    margin-bottom: 4px;
  }

  .user-dropdown-card .ud-name {
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
  }

  .user-dropdown-card .ud-role {
    display: inline-block;
    margin-top: 3px;
    background: #e6f6f5;
    color: #008785;
    border-radius: 5px;
    padding: 1px 7px;
    font-size: 11px;
    font-weight: 700;
  }

  /* Language switcher items */
  .lang-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 13px;
    color: #374151;
    transition: background .15s;
    cursor: pointer;
  }

  .lang-item:hover {
    background: #f1f5f9;
  }

  .lang-item.active {
    background: #e6f6f5;
    color: #008785;
    font-weight: 600;
  }

  .lang-flag {
    font-size: 16px;
  }

  .lang-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 4px 6px;
  }

  @media (max-width: 576px) {

    .header-datetime,
    .header-brand span {
      display: none !important;
    }
  }
</style>

<nav class="main-header navbar navbar-expand" style="font-family:'Plus Jakarta Sans',sans-serif;">

  <!-- ── Left: Toggle + Brand ─────────────────────── -->
  <ul class="navbar-nav" style="gap:10px; align-items:center;">
    <li class="nav-item">
      <a class="nav-link pushmenu-btn" data-widget="pushmenu" href="#" role="button" title="Toggle Sidebar">
        <i class="fas fa-bars" style="font-size:14px;"></i>
      </a>
    </li>
    <li class="nav-item d-none d-md-flex">
      <a href="index.php" class="header-brand" title="Dashboard">
        <i class="fas fa-seedling"></i>
        <span>FUADIMS</span>
      </a>
    </li>
    <li class="nav-item d-none d-lg-flex">
      <div class="header-datetime">
        <i class="far fa-clock"></i>
        <span id="hdr-clock"><?= $_h_time ?></span>
      </div>
    </li>
  </ul>

  <!-- ── Right: Actions + User ────────────────────── -->
  <ul class="navbar-nav ml-auto" style="gap:8px; align-items:center;">

    <!-- Fullscreen toggle -->
    <li class="nav-item d-none d-sm-flex">
      <a class="hdr-icon-btn" data-widget="fullscreen" href="#" role="button" title="Toggle Fullscreen">
        <i class="fas fa-expand-alt" style="font-size:13px;"></i>
      </a>
    </li>

    <!-- Language switcher -->
    <li class="nav-item dropdown hdr-dropdown">
      <a class="hdr-icon-btn" data-toggle="dropdown" href="#" title="Language">
        <i class="fas fa-globe" style="font-size:13px;"></i>
      </a>
      <div class="dropdown-menu dropdown-menu-right" style="min-width:160px; padding:8px;">
        <div style="font-size:10.5px; font-weight:800; color:#94a3b8; text-transform:uppercase;
                    letter-spacing:.5px; padding:4px 12px 8px;">Language</div>
        <a href="index.php" class="lang-item active">
          <span class="lang-flag">🇬🇧</span> English
        </a>
        <div class="lang-divider"></div>
        <a href="amhindex.php" class="lang-item">
          <span class="lang-flag">🇪🇹</span> አማርኛ
        </a>
      </div>
    </li>

    <!-- Help -->
    <li class="nav-item d-none d-sm-flex">
      <a href="help.php" class="hdr-icon-btn" title="Help & Documentation">
        <i class="fas fa-question" style="font-size:13px;"></i>
      </a>
    </li>

    <!-- User profile dropdown -->
    <li class="nav-item dropdown hdr-dropdown">
      <a class="nav-link user-avatar-btn" data-toggle="dropdown" href="#" id="userMenuToggle">
        <?php if (!empty($_h_img)): ?>
          <img src="includes/userimages/<?= htmlspecialchars($_h_img) ?>" class="user-avatar-circle" alt="Profile">
        <?php else: ?>
          <div class="user-avatar-initials"><?= $_h_init ?></div>
        <?php endif; ?>
        <div class="user-info-text d-none d-md-block">
          <div class="user-name"><?= htmlspecialchars($_h_name ?: 'User') ?></div>
          <div class="user-role"><?= htmlspecialchars($_h_role) ?></div>
        </div>
        <i class="fas fa-chevron-down ml-1 d-none d-md-block" style="font-size:10px; color:#94a3b8;"></i>
      </a>

      <div class="dropdown-menu dropdown-menu-right" style="min-width:220px;">
        <!-- User card -->
        <div class="user-dropdown-card">
          <div style="display:flex; align-items:center; gap:10px;">
            <?php if (!empty($_h_img)): ?>
              <img src="includes/userimages/<?= htmlspecialchars($_h_img) ?>" class="user-avatar-circle" alt="">
            <?php else: ?>
              <div class="user-avatar-initials"><?= $_h_init ?></div>
            <?php endif; ?>
            <div>
              <div class="ud-name"><?= htmlspecialchars($_h_name ?: 'User') ?></div>
              <span class="ud-role"><?= htmlspecialchars($_h_role) ?></span>
            </div>
          </div>
        </div>

        <!-- Menu items -->
        <a href="profile.php" class="dropdown-item">
          <i class="fas fa-user-circle" style="color:#008785; width:16px;"></i> My Profile
        </a>
        <?php if ($_h_role === 'superadmin' || $_h_role === 'admin'): ?>
          <a href="account.php" class="dropdown-item">
            <i class="fas fa-user-plus" style="color:#6366f1; width:16px;"></i> Add New User
          </a>
        <?php endif; ?>
        <div class="dropdown-divider"></div>
        <a href="logout.php" class="dropdown-item danger">
          <i class="fas fa-sign-out-alt" style="width:16px;"></i> Sign Out
        </a>
      </div>
    </li>

  </ul>
</nav>

<script>
  // Live clock update
  (function () {
    function updateClock() {
      var el = document.getElementById('hdr-clock');
      if (!el) return;
      var d = new Date();
      var days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
      var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
      var h = d.getHours().toString().padStart(2, '0');
      var m = d.getMinutes().toString().padStart(2, '0');
      el.textContent = days[d.getDay()] + ', ' + d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear() + ' · ' + h + ':' + m;
    }
    updateClock();
    setInterval(updateClock, 30000);
  })();
</script>