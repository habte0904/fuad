<?php
// Determine current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF'] ?? '');

if (!function_exists('getSystemName')) {
    function getSystemName() {
        global $con;
        $systemNameQuery = "SELECT system_name FROM settings LIMIT 1";
        $systemNameResult = $con ? $con->query($systemNameQuery) : null;
        if ($systemNameResult && $systemNameResult->num_rows > 0) {
            $systemNameRow = $systemNameResult->fetch_assoc();
            return $systemNameRow['system_name'] ?? 'FUADIMS';
        }
        return 'FUADIMS';
    }
}

if (!function_exists('getLogoUrl')) {
    function getLogoUrl() {
        global $con;
        $logoQuery = "SELECT logo FROM settings LIMIT 1";
        $logoResult = $con ? $con->query($logoQuery) : null;
        if ($logoResult && $logoResult->num_rows > 0) {
            $logoRow = $logoResult->fetch_assoc();
            return $logoRow['logo'] ?? '';
        }
        return '';
    }
}

// Fetch user information once
$user_info = null;
$subcity_name = '';
$woreda_name = '';
if (!empty($uid)) {
    $q_user = mysqli_query($con, "SELECT * FROM users WHERE id = '$uid' LIMIT 1");
    if ($q_user && mysqli_num_rows($q_user) > 0) {
        $user_info = mysqli_fetch_assoc($q_user);
        
        $workplace_id = $user_info['workplace'] ?? '';
        if ($workplace_id !== 'subcity' && !empty($workplace_id)) {
            $q_sc = mysqli_query($con, "SELECT subcityname FROM subcity WHERE id = '$workplace_id' LIMIT 1");
            if ($q_sc && mysqli_num_rows($q_sc) > 0) {
                $row_sc = mysqli_fetch_assoc($q_sc);
                $subcity_name = $row_sc['subcityname'] ?? '';
            }
        }
        
        $woreda_id = $user_info['woreda_id'] ?? '';
        if (!empty($woreda_id)) {
            $q_wd = mysqli_query($con, "SELECT woredaname FROM woreda WHERE id = '$woreda_id' LIMIT 1");
            if ($q_wd && mysqli_num_rows($q_wd) > 0) {
                $row_wd = mysqli_fetch_assoc($q_wd);
                $woreda_name = $row_wd['woredaname'] ?? '';
            }
        }
    }
}

// Fetch permissions once
$user_perm_ld = [];
$user_perm_dfr = [];
if (!empty($uid)) {
    $q_pld = mysqli_query($con, "SELECT * FROM permissions WHERE users_id = '$uid' LIMIT 1");
    if ($q_pld && mysqli_num_rows($q_pld) > 0) {
        $user_perm_ld = mysqli_fetch_assoc($q_pld);
    }
    
    $q_pdfr = mysqli_query($con, "SELECT * FROM permissions1 WHERE users_id = '$uid' LIMIT 1");
    if ($q_pdfr && mysqli_num_rows($q_pdfr) > 0) {
        $user_perm_dfr = mysqli_fetch_assoc($q_pdfr);
    }
}

$user_status = $user_info['userStatus'] ?? 'user';
$dash_link = 'index.php';
$logo_img = getLogoUrl();
?>

<aside class="main-sidebar elevation-3 custom-app-sidebar">
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

    /* Premium Glassmorphic Sidebar Theme */
    .custom-app-sidebar {
      background: linear-gradient(180deg, #052625 0%, #0a3836 45%, #041c1b 100%) !important;
      color: #e6fffa !important;
      box-shadow: 4px 0 24px rgba(0, 0, 0, 0.25) !important;
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
      transition: all 0.3s ease;
      overflow-x: hidden;
    }

    /* Brand Header */
    .custom-app-sidebar .brand-link {
      background: rgba(0, 0, 0, 0.15) !important;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
      padding: 16px 18px !important;
      display: flex;
      align-items: center;
      gap: 12px;
      transition: background 0.25s ease;
    }
    .custom-app-sidebar .brand-link:hover {
      background: rgba(255, 255, 255, 0.08) !important;
    }
    .custom-app-sidebar .brand-image {
      width: 38px;
      height: 38px;
      object-fit: cover;
      border: 2px solid rgba(45, 212, 191, 0.6);
      box-shadow: 0 0 12px rgba(45, 212, 191, 0.3);
      border-radius: 10px !important;
    }
    .custom-app-sidebar .brand-text {
      color: #ffffff !important;
      font-size: 15px;
      letter-spacing: 0.8px;
      font-weight: 700;
      text-transform: uppercase;
      text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    /* User Profile Box */
    .custom-app-sidebar .user-panel {
      border: 1px solid rgba(255, 255, 255, 0.12) !important;
      padding: 12px 14px !important;
      margin: 14px 12px 16px 12px !important;
      background: rgba(255, 255, 255, 0.06) !important;
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border-radius: 14px !important;
      display: flex;
      align-items: center;
      gap: 12px;
      transition: all 0.25s ease;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    }
    .custom-app-sidebar .user-panel:hover {
      background: rgba(255, 255, 255, 0.1) !important;
      border-color: rgba(45, 212, 191, 0.4) !important;
      transform: translateY(-1px);
    }
    .custom-app-sidebar .user-avatar-wrap {
      position: relative;
      flex-shrink: 0;
    }
    .custom-app-sidebar .user-panel img {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      border: 2px solid rgba(45, 212, 191, 0.7);
      object-fit: cover;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }
    .custom-app-sidebar .status-indicator {
      width: 11px;
      height: 11px;
      background: #10b981;
      border: 2px solid #052625;
      border-radius: 50%;
      position: absolute;
      bottom: 1px;
      right: 1px;
      animation: pulse-indicator 2s infinite;
    }
    @keyframes pulse-indicator {
      0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
      70% { box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
      100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    .custom-app-sidebar .user-info-name {
      color: #ffffff !important;
      font-size: 13.5px;
      font-weight: 600;
      text-transform: capitalize;
      line-height: 1.25;
      margin-bottom: 4px;
      letter-spacing: 0.2px;
    }
    .custom-app-sidebar .user-role-badge {
      display: inline-block;
      font-size: 10.5px;
      font-weight: 600;
      color: #ccfbf1;
      background: linear-gradient(135deg, rgba(20, 184, 166, 0.35) 0%, rgba(13, 148, 136, 0.2) 100%);
      padding: 2px 9px;
      border-radius: 6px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border: 1px solid rgba(45, 212, 191, 0.3);
    }

    /* Section Headers */
    .custom-app-sidebar .nav-header {
      font-size: 10.5px !important;
      text-transform: uppercase !important;
      letter-spacing: 1px !important;
      color: #5eead4 !important;
      background: rgba(20, 184, 166, 0.12) !important;
      border-left: 3px solid #14b8a6 !important;
      padding: 6px 14px !important;
      margin: 14px 12px 6px 12px !important;
      border-radius: 4px !important;
      font-weight: 700 !important;
    }

    /* Navigation Links */
    .custom-app-sidebar .nav-sidebar .nav-item {
      margin-bottom: 2px;
    }
    .custom-app-sidebar .nav-sidebar .nav-link {
      color: rgba(240, 253, 250, 0.88) !important;
      border-radius: 10px;
      padding: 8.5px 14px;
      margin: 1px 10px;
      font-size: 13px;
      font-weight: 500;
      display: flex;
      align-items: center;
      transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .custom-app-sidebar .nav-sidebar .nav-link .nav-icon {
      color: #5eead4 !important;
      font-size: 14px;
      width: 22px;
      margin-right: 10px;
      opacity: 0.85;
      transition: transform 0.2s ease, opacity 0.2s ease;
    }

    /* Hover & Active States */
    .custom-app-sidebar .nav-sidebar .nav-link:hover {
      background: rgba(255, 255, 255, 0.1) !important;
      color: #ffffff !important;
      transform: translateX(3px);
    }
    .custom-app-sidebar .nav-sidebar .nav-link:hover .nav-icon {
      opacity: 1;
      transform: scale(1.15);
      color: #2dd4bf !important;
    }
    .custom-app-sidebar .nav-sidebar .nav-link.active {
      background: linear-gradient(90deg, rgba(20, 184, 166, 0.35) 0%, rgba(20, 184, 166, 0.1) 100%) !important;
      color: #ffffff !important;
      font-weight: 600;
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
      border-left: 3.5px solid #2dd4bf;
    }
    .custom-app-sidebar .nav-sidebar .nav-link.active .nav-icon {
      color: #2dd4bf !important;
      opacity: 1;
    }

    /* Treeview Child Items */
    .custom-app-sidebar .nav-treeview {
      padding-left: 6px;
      margin: 3px 8px 3px 18px;
      border-left: 1.5px solid rgba(45, 212, 191, 0.25);
    }
    .custom-app-sidebar .nav-treeview .nav-link {
      margin: 2px 0;
      padding: 6.5px 12px;
      font-size: 12.5px;
      border-radius: 8px;
    }
    .custom-app-sidebar .nav-treeview .nav-icon {
      font-size: 9px !important;
      width: 16px !important;
      margin-right: 8px !important;
      color: #2dd4bf !important;
    }
    .custom-app-sidebar .nav-treeview .nav-link:hover .nav-icon {
      color: #ffffff !important;
    }

    /* Custom Scrollbar for Sidebar */
    .custom-app-sidebar .sidebar::-webkit-scrollbar {
      width: 5px;
    }
    .custom-app-sidebar .sidebar::-webkit-scrollbar-thumb {
      background: rgba(45, 212, 191, 0.25);
      border-radius: 4px;
    }
    .custom-app-sidebar .sidebar::-webkit-scrollbar-thumb:hover {
      background: rgba(45, 212, 191, 0.45);
    }
  </style>

  <!-- Brand Logo -->
  <a href="<?php echo htmlentities($dash_link); ?>" class="brand-link">
    <?php if (!empty($logo_img)): ?>
      <img src="../assets/img/uploadimage/<?php echo htmlentities($logo_img); ?>" alt="Logo" class="brand-image img-circle">
    <?php else: ?>
      <img src="../assets/img/uploadimage/logo.png" alt="Logo" class="brand-image img-circle" onerror="this.src='includes/userimages/user.png'">
    <?php endif; ?>
    <span class="brand-text"><b><?php echo htmlentities(getSystemName()); ?></b></span>
  </a>

  <!-- Sidebar Content -->
  <div class="sidebar">

    <!-- User Profile Header -->
    <?php if ($user_info): ?>
      <div class="user-panel">
        <div class="user-avatar-wrap">
          <?php 
            $u_img = $user_info['images'] ?? '';
            if (!empty($u_img)): 
          ?>
            <img src="includes/userimages/<?php echo htmlentities($u_img); ?>" alt="User Avatar">
          <?php else: ?>
            <img src="includes/userimages/user.png" alt="User Avatar">
          <?php endif; ?>
          <span class="status-indicator"></span>
        </div>
        <div class="info p-0">
          <a href="profile.php" class="d-block user-info-name">
            <?php echo htmlentities(($user_info['firstname'] ?? '') . ' ' . ($user_info['lastname'] ?? '')); ?>
          </a>
          <span class="user-role-badge">
            <?php 
              $display_loc = !empty($woreda_name) ? ('Woreda ' . $woreda_name) : (!empty($subcity_name) ? $subcity_name : 'Woreda');
              echo htmlentities($display_loc . ' • ' . $user_status); 
            ?>
          </span>
        </div>
      </div>
    <?php endif; ?>

    <!-- Navigation Menu -->
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview" role="menu" data-accordion="false">

        <!-- 1. Dashboard -->
        <li class="nav-item">
          <a href="<?php echo htmlentities($dash_link); ?>" class="nav-link <?php echo ($current_page == 'index.php' || $current_page == 'amhindexhigher.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-th-large"></i>
            <p>Dashboard</p>
          </a>
        </li>

        <!-- 2. Admin Only: Account Management -->
        <?php if ($user_status === 'admin'): ?>
          <li class="nav-header">Admin Control</li>
          <li class="nav-item <?php echo in_array($current_page, ['waccount.php', 'viewUsers.php']) ? 'menu-open' : ''; ?>">
            <a href="#" class="nav-link <?php echo in_array($current_page, ['waccount.php', 'viewUsers.php']) ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-user-shield"></i>
              <p>
                Account & Access
                <i class="fas fa-angle-left right"></i>
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="waccount.php" class="nav-link <?php echo ($current_page == 'waccount.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Create Account</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="viewUsers.php" class="nav-link <?php echo ($current_page == 'viewUsers.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>View Users</p>
                </a>
              </li>
            </ul>
          </li>
        <?php endif; ?>

        <!-- 3. Regular User: FUAD Registration -->
        <?php if ($user_status === 'user' && $user_info): ?>
          <li class="nav-header">FUAD Registration</li>

          <!-- AD Management -->
          <?php if (($user_info['adModule'] ?? '') === 'on'): ?>
            <li class="nav-item">
              <a href="#" class="nav-link">
                <i class="nav-icon fas fa-leaf"></i>
                <p>
                  AD Management
                  <i class="right fas fa-angle-left"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
              </ul>
            </li>
          <?php endif; ?>

          <!-- LD Registration Module -->
          <?php if (($user_info['ldModule'] ?? '') === 'on'): ?>
            <?php 
              $ld_reg_pages = [
                'L_userinformation.php', 'L_regAssociation.php', 'L_regAssociationMember.php',
                'L_regInstitution.php', 'L_chickeninfo.php', 'L_milkinfo.php',
                'L_sheepinfo.php', 'L_beeninfo.php', 'L_piginfo.php',
                'L_fishinfo.php', 'L_feedprocessinginfo.php', 'L_inseminationinfo.php',
                'L_resourceteam.php', 'L_manimaltreated.php', 'L_manimalreceivedvaccine.php',
                'L_mcertificatedogreg.php', 'L_mdogeliminate.php', 'L_mreportmeaslesvaccine.php', 'L_msupport.php'
              ];
            ?>
            <li class="nav-item <?php echo in_array($current_page, $ld_reg_pages) ? 'menu-open' : ''; ?>">
              <a href="#" class="nav-link <?php echo in_array($current_page, $ld_reg_pages) ? 'active' : ''; ?>">
                <i class="nav-icon fas fa-paw"></i>
                <p>
                  LD Registration
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
                <?php if (($user_perm_ld['userinfo'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_userinformation.php" class="nav-link <?php echo ($current_page == 'L_userinformation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የተጠቃሚው መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['assoc'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_regAssociation.php" class="nav-link <?php echo ($current_page == 'L_regAssociation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ማህበር መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['assmember'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_regAssociationMember.php" class="nav-link <?php echo ($current_page == 'L_regAssociationMember.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የማህበር አባላት</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['institution'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_regInstitution.php" class="nav-link <?php echo ($current_page == 'L_regInstitution.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የተቋም መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['hen'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_chickeninfo.php" class="nav-link <?php echo ($current_page == 'L_chickeninfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ዶሮ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['kebiti'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_milkinfo.php" class="nav-link <?php echo ($current_page == 'L_milkinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ከብት መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['sheep'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_sheepinfo.php" class="nav-link <?php echo ($current_page == 'L_sheepinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>በግና ፍየል መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['beens'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_beeninfo.php" class="nav-link <?php echo ($current_page == 'L_beeninfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ንብ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['asema'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_piginfo.php" class="nav-link <?php echo ($current_page == 'L_piginfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>አሳማ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['fish'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_fishinfo.php" class="nav-link <?php echo ($current_page == 'L_fishinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>አሳ ዕርባታ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['meno'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_feedprocessinginfo.php" class="nav-link <?php echo ($current_page == 'L_feedprocessinginfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>መኖ ማቀነባበር መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['insemination'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_inseminationinfo.php" class="nav-link <?php echo ($current_page == 'L_inseminationinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የማዳቀል አገልግሎት መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['resources'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_resourceteam.php" class="nav-link <?php echo ($current_page == 'L_resourceteam.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የግብአት መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['health'] ?? '') === 'on'): ?>
                  <?php 
                    $health_reg_pages = ['L_manimaltreated.php', 'L_manimalreceivedvaccine.php', 'L_mcertificatedogreg.php', 'L_mdogeliminate.php', 'L_mreportmeaslesvaccine.php', 'L_msupport.php'];
                  ?>
                  <li class="nav-item <?php echo in_array($current_page, $health_reg_pages) ? 'menu-open' : ''; ?>">
                    <a href="#" class="nav-link <?php echo in_array($current_page, $health_reg_pages) ? 'active' : ''; ?>">
                      <i class="nav-icon fas fa-notes-medical"></i>
                      <p>
                        የጤና መረጃ
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                    <ul class="nav nav-treeview">
                      <li class="nav-item">
                        <a href="L_manimaltreated.php" class="nav-link <?php echo ($current_page == 'L_manimaltreated.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ህክምና</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_manimalreceivedvaccine.php" class="nav-link <?php echo ($current_page == 'L_manimalreceivedvaccine.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ክትባት</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_mcertificatedogreg.php" class="nav-link <?php echo ($current_page == 'L_mcertificatedogreg.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ምዝገባ</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_mdogeliminate.php" class="nav-link <?php echo ($current_page == 'L_mdogeliminate.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ማሳረፍ</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_mreportmeaslesvaccine.php" class="nav-link <?php echo ($current_page == 'L_mreportmeaslesvaccine.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ፍንዳታ</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_msupport.php" class="nav-link <?php echo ($current_page == 'L_msupport.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ድጋፍ</p>
                        </a>
                      </li>
                    </ul>
                  </li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>

          <!-- DFR Registration Module -->
          <?php if (($user_info['fdrModule'] ?? '') === 'on'): ?>
            <?php 
              $dfr_reg_pages = [
                'regFarmer.php', 'regFarmerFamily.php', 'regFarmerPossession.php',
                'regFarmerUnclaimedPossession.php', 'regAssociation.php', 'regAssociationMember.php',
                'regTraineesInformation.php', 'regShopHouseInfo.php', 'regDirectSupport.php',
                'regMachinery.php', 'regCondominiumLot.php', 'regyetawawalu.php',
                'regkulifnakartaYewosadu.php', 'regExisting_association_have_received_support.php', 'regfarmers_engaged_in_investment.php'
              ];
            ?>
            <li class="nav-item <?php echo in_array($current_page, $dfr_reg_pages) ? 'menu-open' : ''; ?>">
              <a href="#" class="nav-link <?php echo in_array($current_page, $dfr_reg_pages) ? 'active' : ''; ?>">
                <i class="nav-icon fas fa-seedling"></i>
                <p>
                  DFR Registration
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
                <?php if (($user_perm_dfr['dfr1'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regFarmer.php" class="nav-link <?php echo ($current_page == 'regFarmer.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Farmer</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr2'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regFarmerFamily.php" class="nav-link <?php echo ($current_page == 'regFarmerFamily.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Farmer Family</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr3'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regFarmerPossession.php" class="nav-link <?php echo ($current_page == 'regFarmerPossession.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Claimed Possession</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr4'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regFarmerUnclaimedPossession.php" class="nav-link <?php echo ($current_page == 'regFarmerUnclaimedPossession.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Unclaimed Possession</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr5'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regAssociation.php" class="nav-link <?php echo ($current_page == 'regAssociation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Association</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr6'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regAssociationMember.php" class="nav-link <?php echo ($current_page == 'regAssociationMember.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Association Member</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr7'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regTraineesInformation.php" class="nav-link <?php echo ($current_page == 'regTraineesInformation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Trainees Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr9'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regShopHouseInfo.php" class="nav-link <?php echo ($current_page == 'regShopHouseInfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Shop House Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr0'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regDirectSupport.php" class="nav-link <?php echo ($current_page == 'regDirectSupport.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Direct Support</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr10'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regMachinery.php" class="nav-link <?php echo ($current_page == 'regMachinery.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Machinery Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr11'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regCondominiumLot.php" class="nav-link <?php echo ($current_page == 'regCondominiumLot.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Condominium Lot</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr12'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regyetawawalu.php" class="nav-link <?php echo ($current_page == 'regyetawawalu.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Contracted (የተዋዋሉ)</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr13'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regkulifnakartaYewosadu.php" class="nav-link <?php echo ($current_page == 'regkulifnakartaYewosadu.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add ቁልፍና ካርታ የወሰዱ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr14'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regExisting_association_have_received_support.php" class="nav-link <?php echo ($current_page == 'regExisting_association_have_received_support.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Associations with Support</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr15'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="regfarmers_engaged_in_investment.php" class="nav-link <?php echo ($current_page == 'regfarmers_engaged_in_investment.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Farmers for Investment</p>
                    </a>
                  </li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>
        <?php endif; ?>

        <!-- 4. Non-Admin FUAD View (View Management) -->
        <?php if ($user_status !== 'admin' && $user_info): ?>
          <li class="nav-header">FUAD View</li>

          <!-- AD View -->
          <?php if (($user_info['adModule'] ?? '') === 'on'): ?>
            <li class="nav-item">
              <a href="#" class="nav-link">
                <i class="nav-icon fas fa-leaf"></i>
                <p>
                  AD Management
                  <i class="right fas fa-angle-left"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
              </ul>
            </li>
          <?php endif; ?>

          <!-- LD View Module -->
          <?php if (($user_info['ldModule'] ?? '') === 'on'): ?>
            <?php 
              $ld_view_pages = [
                'L_viewuserinformation.php', 'L_viewAssociation.php', 'L_viewInstitution.php',
                'L_viewchickeninfo1.php', 'L_viewchickeninfo2.php', 'L_viewchickeninfo3.php',
                'L_viewmilkinfo.php', 'L_viewmilkinfo1.php', 'L_viewsheepinfo.php',
                'L_viewbeeninfo.php', 'L_viewpiginfo.php', 'L_viewfishinfo.php',
                'L_viewfeedprocessinginfo.php', 'L_viewinseminationinfo.php', 'L_viewresourceteam.php',
                'L_viewmanimaltreated.php', 'L_viewmanimalreceivedvaccine.php', 'L_viewmcertificatedogreg.php',
                'L_viewmdogeliminate.php', 'L_viewmreportmeaslesvaccine.php', 'L_viewmsupport.php'
              ];
            ?>
            <li class="nav-item <?php echo in_array($current_page, $ld_view_pages) ? 'menu-open' : ''; ?>">
              <a href="#" class="nav-link <?php echo in_array($current_page, $ld_view_pages) ? 'active' : ''; ?>">
                <i class="nav-icon fas fa-paw"></i>
                <p>
                  LD View
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
                <?php if (($user_perm_ld['userinfo'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewuserinformation.php" class="nav-link <?php echo ($current_page == 'L_viewuserinformation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የተጠቃሚው መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['assoc'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewAssociation.php" class="nav-link <?php echo ($current_page == 'L_viewAssociation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ማህበር መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['institution'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewInstitution.php" class="nav-link <?php echo ($current_page == 'L_viewInstitution.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የተቋም መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['hen'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewchickeninfo1.php" class="nav-link <?php echo ($current_page == 'L_viewchickeninfo1.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>እንቁላል ጣይ ዶሮ</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="L_viewchickeninfo2.php" class="nav-link <?php echo ($current_page == 'L_viewchickeninfo2.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ጫጩት የእንቁላል</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="L_viewchickeninfo3.php" class="nav-link <?php echo ($current_page == 'L_viewchickeninfo3.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ጫጩት የስጋ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['kebiti'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewmilkinfo.php" class="nav-link <?php echo ($current_page == 'L_viewmilkinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ወተት መረጃ</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="L_viewmilkinfo1.php" class="nav-link <?php echo ($current_page == 'L_viewmilkinfo1.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ዳልጋ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['sheep'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewsheepinfo.php" class="nav-link <?php echo ($current_page == 'L_viewsheepinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>በግና ፍየል መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['beens'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewbeeninfo.php" class="nav-link <?php echo ($current_page == 'L_viewbeeninfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ንብ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['asema'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewpiginfo.php" class="nav-link <?php echo ($current_page == 'L_viewpiginfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>አሳማ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['fish'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewfishinfo.php" class="nav-link <?php echo ($current_page == 'L_viewfishinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>አሳ ዕርባታ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['meno'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewfeedprocessinginfo.php" class="nav-link <?php echo ($current_page == 'L_viewfeedprocessinginfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>መኖ ማቀነባበር መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['insemination'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewinseminationinfo.php" class="nav-link <?php echo ($current_page == 'L_viewinseminationinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የማዳቀል አገልግሎት መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['resources'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewresourceteam.php" class="nav-link <?php echo ($current_page == 'L_viewresourceteam.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የግብአት መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['health'] ?? '') === 'on'): ?>
                  <?php 
                    $health_view_pages = ['L_viewmanimaltreated.php', 'L_viewmanimalreceivedvaccine.php', 'L_viewmcertificatedogreg.php', 'L_viewmdogeliminate.php', 'L_viewmreportmeaslesvaccine.php', 'L_viewmsupport.php'];
                  ?>
                  <li class="nav-item <?php echo in_array($current_page, $health_view_pages) ? 'menu-open' : ''; ?>">
                    <a href="#" class="nav-link <?php echo in_array($current_page, $health_view_pages) ? 'active' : ''; ?>">
                      <i class="nav-icon fas fa-notes-medical"></i>
                      <p>
                        የጤና መረጃ
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                    <ul class="nav nav-treeview">
                      <li class="nav-item">
                        <a href="L_viewmanimaltreated.php" class="nav-link <?php echo ($current_page == 'L_viewmanimaltreated.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ህክምና</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmanimalreceivedvaccine.php" class="nav-link <?php echo ($current_page == 'L_viewmanimalreceivedvaccine.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ክትባት</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmcertificatedogreg.php" class="nav-link <?php echo ($current_page == 'L_viewmcertificatedogreg.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ምዝገባ</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmdogeliminate.php" class="nav-link <?php echo ($current_page == 'L_viewmdogeliminate.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ማሳረፍ</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmreportmeaslesvaccine.php" class="nav-link <?php echo ($current_page == 'L_viewmreportmeaslesvaccine.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ፍንዳታ</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmsupport.php" class="nav-link <?php echo ($current_page == 'L_viewmsupport.php') ? 'active' : ''; ?>">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ድጋፍ</p>
                        </a>
                      </li>
                    </ul>
                  </li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>

          <!-- DFR View Module -->
          <?php if (($user_info['fdrModule'] ?? '') === 'on'): ?>
            <?php 
              $dfr_view_pages = [
                'viewFarmer.php', 'viewFarmerFamilyAll.php', 'viewFarmerPossessionAll.php',
                'viewFarmerUnclaimedPossession.php', 'viewAssociation.php', 'viewAssociationMember.php',
                'viewTraineesInformation.php', 'viewFinance.php', 'viewShopHouseInfo.php',
                'viewDirectSupport.php', 'viewMachinery.php', 'viewCondominiumLot.php',
                'viewYetawawaluAll.php', 'viewKulifnakartaYewosaduAll.php',
                'viewExisting_association_have_received_support.php', 'viewfarmers_engaged_in_investment.php'
              ];
            ?>
            <li class="nav-item <?php echo in_array($current_page, $dfr_view_pages) ? 'menu-open' : ''; ?>">
              <a href="#" class="nav-link <?php echo in_array($current_page, $dfr_view_pages) ? 'active' : ''; ?>">
                <i class="nav-icon fas fa-seedling"></i>
                <p>
                  DFR View
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
                <?php if (($user_perm_dfr['dfr1'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFarmer.php" class="nav-link <?php echo ($current_page == 'viewFarmer.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Farmer Data</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr2'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFarmerFamilyAll.php" class="nav-link <?php echo ($current_page == 'viewFarmerFamilyAll.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Farmer Family</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr3'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFarmerPossessionAll.php" class="nav-link <?php echo ($current_page == 'viewFarmerPossessionAll.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Claimed Possession</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr4'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFarmerUnclaimedPossession.php" class="nav-link <?php echo ($current_page == 'viewFarmerUnclaimedPossession.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Unclaimed Possession</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr5'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewAssociation.php" class="nav-link <?php echo ($current_page == 'viewAssociation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Associations</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr6'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewAssociationMember.php" class="nav-link <?php echo ($current_page == 'viewAssociationMember.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Association Members</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr7'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewTraineesInformation.php" class="nav-link <?php echo ($current_page == 'viewTraineesInformation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Trainees Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr8'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFinance.php" class="nav-link <?php echo ($current_page == 'viewFinance.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Finance Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr9'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewShopHouseInfo.php" class="nav-link <?php echo ($current_page == 'viewShopHouseInfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Shop House Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr0'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewDirectSupport.php" class="nav-link <?php echo ($current_page == 'viewDirectSupport.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Direct Support</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr10'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewMachinery.php" class="nav-link <?php echo ($current_page == 'viewMachinery.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Machinery Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr11'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewCondominiumLot.php" class="nav-link <?php echo ($current_page == 'viewCondominiumLot.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Condominium Lot</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr12'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewYetawawaluAll.php" class="nav-link <?php echo ($current_page == 'viewYetawawaluAll.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Contracted (የተዋዋሉ)</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr13'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewKulifnakartaYewosaduAll.php" class="nav-link <?php echo ($current_page == 'viewKulifnakartaYewosaduAll.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View ቁልፍና ካርታ የወሰዱ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr14'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewExisting_association_have_received_support.php" class="nav-link <?php echo ($current_page == 'viewExisting_association_have_received_support.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Associations with Support</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr15'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewfarmers_engaged_in_investment.php" class="nav-link <?php echo ($current_page == 'viewfarmers_engaged_in_investment.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Farmers for Investment</p>
                    </a>
                  </li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>

        <?php endif; ?>

        <!-- 5. Account Settings -->
        <li class="nav-header">Account Settings</li>
        <li class="nav-item <?php echo in_array($current_page, ['profile.php', 'passwordUD.php']) ? 'menu-open' : ''; ?>">
          <a href="#" class="nav-link <?php echo in_array($current_page, ['profile.php', 'passwordUD.php']) ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-cog"></i>
            <p>
              Preferences
              <i class="fas fa-angle-left right"></i>
            </p>
          </a>
          <ul class="nav nav-treeview">
            <li class="nav-item">
              <a href="profile.php" class="nav-link <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
                <i class="far fa-circle nav-icon"></i>
                <p>My Profile</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="passwordUD.php" class="nav-link <?php echo ($current_page == 'passwordUD.php') ? 'active' : ''; ?>">
                <i class="far fa-circle nav-icon"></i>
                <p>Change Password</p>
              </a>
            </li>
          </ul>
        </li>

        <!-- 6. Logout -->
        <li class="nav-item mt-3 mb-4">
          <a href="logout.php" class="nav-link" style="background: rgba(239, 68, 68, 0.15); color: #fecaca !important; border: 1px solid rgba(239, 68, 68, 0.3);">
            <i class="nav-icon fas fa-sign-out-alt" style="color: #f87171 !important;"></i>
            <p>Sign Out</p>
          </a>
        </li>

      </ul>
    </nav>
  </div>
</aside>
