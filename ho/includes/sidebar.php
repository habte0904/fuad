<?php
// Determine current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF'] ?? '');

if (!function_exists('getSystemName')) {
  function getSystemName()
  {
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
  function getLogoUrl()
  {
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
if (!empty($uid)) {
  $q_user = mysqli_query($con, "SELECT * FROM users WHERE id = '$uid' LIMIT 1");
  if ($q_user && mysqli_num_rows($q_user) > 0) {
    $user_info = mysqli_fetch_assoc($q_user);
  }
}

// Fetch permissions once
$user_perm_ld = null;
$user_perm_dfr = null;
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
$dash_link = ($user_status === 'admin') ? 'index.php' : 'indexhigher.php';
$logo_img = getLogoUrl();
?>

<aside class="main-sidebar elevation-3 custom-app-sidebar">
  <style>
    /* Professional Sidebar Theme */
    .custom-app-sidebar {
      background: linear-gradient(180deg, #008785 0%, #006b69 100%) !important;
      color: #ffffff !important;
      box-shadow: 2px 0 16px rgba(0, 0, 0, 0.12) !important;
      font-family: inherit;
      transition: all 0.3s ease;
    }

    /* Brand Header */
    .custom-app-sidebar .brand-link {
      background: rgba(0, 0, 0, 0.08);
      border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
      padding: 16px 18px;
      display: flex;
      align-items: center;
      gap: 12px;
      transition: background 0.25s ease;
    }

    .custom-app-sidebar .brand-link:hover {
      background: rgba(0, 0, 0, 0.14);
    }

    .custom-app-sidebar .brand-image {
      width: 36px;
      height: 36px;
      object-fit: cover;
      border: 2px solid rgba(255, 255, 255, 0.3);
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
    }

    .custom-app-sidebar .brand-text {
      color: #ffffff !important;
      font-size: 16px;
      letter-spacing: 0.5px;
      font-weight: 700;
    }

    /* User Profile Box */
    .custom-app-sidebar .user-panel {
      border-bottom: 1px solid rgba(255, 255, 255, 0.12) !important;
      padding: 14px 16px;
      margin: 10px 10px 14px 10px;
      background: rgba(255, 255, 255, 0.07);
      border-radius: 12px;
      display: flex;
      align-items: center;
      gap: 12px;
      transition: background 0.2s ease;
    }

    .custom-app-sidebar .user-panel:hover {
      background: rgba(255, 255, 255, 0.12);
    }

    .custom-app-sidebar .user-avatar-wrap {
      position: relative;
    }

    .custom-app-sidebar .user-panel img {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      border: 2px solid rgba(255, 255, 255, 0.4);
      object-fit: cover;
    }

    .custom-app-sidebar .status-indicator {
      width: 10px;
      height: 10px;
      background: #22c55e;
      border: 2px solid #008785;
      border-radius: 50%;
      position: absolute;
      bottom: 0;
      right: 0;
    }

    .custom-app-sidebar .user-info-name {
      color: #ffffff !important;
      font-size: 14px;
      font-weight: 600;
      text-transform: capitalize;
      line-height: 1.2;
      margin-bottom: 3px;
    }

    .custom-app-sidebar .user-role-badge {
      display: inline-block;
      font-size: 11px;
      font-weight: 600;
      color: #e6f6f5;
      background: rgba(255, 255, 255, 0.18);
      padding: 2px 8px;
      border-radius: 6px;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }

    /* Section Headers */
    .custom-app-sidebar .nav-header {
      font-size: 11px !important;
      text-transform: uppercase !important;
      letter-spacing: 0.8px !important;
      color: rgba(255, 255, 255, 0.6) !important;
      padding: 12px 18px 6px 18px !important;
      font-weight: 700 !important;
    }

    /* Navigation Links */
    .custom-app-sidebar .nav-sidebar .nav-item {
      margin-bottom: 3px;
    }

    .custom-app-sidebar .nav-sidebar .nav-link {
      color: rgba(255, 255, 255, 0.88) !important;
      border-radius: 9px;
      padding: 9px 14px;
      margin: 0 10px;
      font-size: 13.5px;
      font-weight: 500;
      display: flex;
      align-items: center;
      transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .custom-app-sidebar .nav-sidebar .nav-link .nav-icon {
      color: rgba(255, 255, 255, 0.75) !important;
      font-size: 15px;
      width: 22px;
      margin-right: 10px;
      transition: transform 0.2s ease, color 0.2s ease;
    }

    /* Hover & Active States */
    .custom-app-sidebar .nav-sidebar .nav-link:hover {
      background: rgba(255, 255, 255, 0.14) !important;
      color: #ffffff !important;
      transform: translateX(3px);
    }

    .custom-app-sidebar .nav-sidebar .nav-link:hover .nav-icon {
      color: #ffffff !important;
      transform: scale(1.1);
    }

    .custom-app-sidebar .nav-sidebar .nav-link.active {
      background: rgba(255, 255, 255, 0.22) !important;
      color: #ffffff !important;
      font-weight: 600;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
      border-left: 3px solid #ffffff;
    }

    .custom-app-sidebar .nav-sidebar .nav-link.active .nav-icon {
      color: #ffffff !important;
    }

    /* Treeview Child Items */
    .custom-app-sidebar .nav-treeview {
      padding-left: 8px;
      margin: 4px 10px 4px 18px;
      border-left: 1.5px solid rgba(255, 255, 255, 0.18);
    }

    .custom-app-sidebar .nav-treeview .nav-link {
      margin: 2px 0;
      padding: 7px 12px;
      font-size: 13px;
    }

    .custom-app-sidebar .nav-treeview .nav-icon {
      font-size: 10px !important;
      width: 16px !important;
      margin-right: 8px !important;
    }

    /* Custom Scrollbar for Sidebar */
    .custom-app-sidebar .sidebar::-webkit-scrollbar {
      width: 5px;
    }

    .custom-app-sidebar .sidebar::-webkit-scrollbar-thumb {
      background: rgba(255, 255, 255, 0.2);
      border-radius: 4px;
    }
  </style>

  <!-- Brand Logo -->
  <a href="<?php echo htmlentities($dash_link); ?>" class="brand-link">
    <?php if (!empty($logo_img)): ?>
      <img src="../assets/img/uploadimage/<?php echo htmlentities($logo_img); ?>" alt="Logo"
        class="brand-image img-circle">
    <?php else: ?>
      <img src="../assets/img/uploadimage/logo.png" alt="Logo" class="brand-image img-circle"
        onerror="this.src='includes/userimages/user.png'">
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
            HO &bull; <?php echo htmlentities($user_status); ?>
          </span>
        </div>
      </div>
    <?php endif; ?>

    <!-- Navigation Menu -->
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview" role="menu"
        data-accordion="false">

        <!-- 1. Dashboard -->
        <li class="nav-item">
          <a href="<?php echo htmlentities($dash_link); ?>"
            class="nav-link <?php echo ($current_page == 'index.php' || $current_page == 'indexhigher.php' || $current_page == 'amhindexhigher.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-th-large"></i>
            <p>Dashboard</p>
          </a>
        </li>

        <!-- 2. Admin Only: Account Management -->
        <?php if ($user_status === 'admin'): ?>
          <li class="nav-header">Admin Control</li>
          <li
            class="nav-item <?php echo in_array($current_page, ['subcity.php', 'account.php', 'permission.php', 'viewUsers.php']) ? 'menu-open' : ''; ?>">
            <a href="#"
              class="nav-link <?php echo in_array($current_page, ['subcity.php', 'account.php', 'permission.php', 'viewUsers.php']) ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-user-shield"></i>
              <p>
                Account & Access
                <i class="fas fa-angle-left right"></i>
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="subcity.php" class="nav-link <?php echo ($current_page == 'subcity.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Add Subcity</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="account.php" class="nav-link <?php echo ($current_page == 'account.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Add Account</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="permission.php"
                  class="nav-link <?php echo ($current_page == 'permission.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Access Permissions</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="viewUsers.php"
                  class="nav-link <?php echo ($current_page == 'viewUsers.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>View Users</p>
                </a>
              </li>
            </ul>
          </li>
        <?php endif; ?>

        <!-- 3. Modules Management (Non-Admin & Role-Based) -->
        <?php if ($user_status !== 'admin' || !empty($user_info)): ?>
          <li class="nav-header">Modules Management</li>

          <!-- AD Management -->
          <?php if (($user_info['adModule'] ?? '') === 'on'): ?>
            <li class="nav-item">
              <a href="#" class="nav-link">
                <i class="nav-icon fas fa-tractor"></i>
                <p>
                  AD Management
                  <i class="right fas fa-angle-left"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="L_viewuserinformation.php" class="nav-link">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የተጠቃሚው መረጃ</p>
                  </a>
                </li>
              </ul>
            </li>
          <?php endif; ?>

          <!-- Livestock / LD Management -->
          <?php if (($user_info['ldModule'] ?? '') === 'on'): ?>
            <?php if ($user_status === 'director'): ?>
              <li
                class="nav-item <?php echo in_array($current_page, ['L_mainsector.php', 'L_subsector.php', 'L_sub_subsector.php']) ? 'menu-open' : ''; ?>">
                <a href="#"
                  class="nav-link <?php echo in_array($current_page, ['L_mainsector.php', 'L_subsector.php', 'L_sub_subsector.php']) ? 'active' : ''; ?>">
                  <i class="nav-icon fas fa-folder-plus"></i>
                  <p>
                    Add Sector
                    <i class="fas fa-angle-left right"></i>
                  </p>
                </a>
                <ul class="nav nav-treeview">
                  <li class="nav-item">
                    <a href="L_mainsector.php"
                      class="nav-link <?php echo ($current_page == 'L_mainsector.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Main Sector</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="L_subsector.php"
                      class="nav-link <?php echo ($current_page == 'L_subsector.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Sub-Sector</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="L_sub_subsector.php"
                      class="nav-link <?php echo ($current_page == 'L_sub_subsector.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>Add Sub Sub-Sector</p>
                    </a>
                  </li>
                </ul>
              </li>
            <?php endif; ?>

            <li class="nav-item">
              <a href="#" class="nav-link">
                <i class="nav-icon fas fa-paw"></i>
                <p>
                  LD Management
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
                <?php if (($user_perm_ld['userinfo'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewuserinformation.php"
                      class="nav-link <?php echo ($current_page == 'L_viewuserinformation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የተጠቃሚው መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['assoc'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewAssociation.php"
                      class="nav-link <?php echo ($current_page == 'L_viewAssociation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>ማህበር መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['institution'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewInstitution.php"
                      class="nav-link <?php echo ($current_page == 'L_viewInstitution.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የተቋም መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['kebiti'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewmilkinfo.php"
                      class="nav-link <?php echo ($current_page == 'L_viewmilkinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የከብት መረጃ (ወተት)</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="L_viewmilkinfo1.php"
                      class="nav-link <?php echo ($current_page == 'L_viewmilkinfo1.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የዳልጋ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['hen'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewchickeninfo1.php"
                      class="nav-link <?php echo ($current_page == 'L_viewchickeninfo1.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የዶሮ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['sheep'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewsheepinfo.php"
                      class="nav-link <?php echo ($current_page == 'L_viewsheepinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የበግና ፍየል መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['beens'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewbeeninfo.php"
                      class="nav-link <?php echo ($current_page == 'L_viewbeeninfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የንብ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['asema'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewpiginfo.php"
                      class="nav-link <?php echo ($current_page == 'L_viewpiginfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የአሳማ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['fish'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewfishinfo.php"
                      class="nav-link <?php echo ($current_page == 'L_viewfishinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የአሳ መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['meno'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewfeedprocessinginfo.php"
                      class="nav-link <?php echo ($current_page == 'L_viewfeedprocessinginfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የመኖ ማቀነባበር መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['insemination'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="L_viewinseminationinfo.php"
                      class="nav-link <?php echo ($current_page == 'L_viewinseminationinfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>የማዳቀል አገልግሎት መረጃ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_ld['health'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="#" class="nav-link">
                      <i class="nav-icon fas fa-notes-medical"></i>
                      <p>
                        የጤና መረጃ
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                    <ul class="nav nav-treeview">
                      <li class="nav-item">
                        <a href="L_viewmanimaltreated.php" class="nav-link">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ህክምና</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmanimalreceivedvaccine.php" class="nav-link">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ክትባት</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmcertificatedogreg.php" class="nav-link">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ምዝገባ</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmdogeliminate.php" class="nav-link">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ማሳረፍ</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmreportmeaslesvaccine.php" class="nav-link">
                          <i class="far fa-dot-circle nav-icon"></i>
                          <p>ፍንዳታ</p>
                        </a>
                      </li>
                      <li class="nav-item">
                        <a href="L_viewmsupport.php" class="nav-link">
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

          <!-- DFR Management -->
          <?php if (($user_info['fdrModule'] ?? '') === 'on'): ?>
            <li class="nav-item">
              <a href="#" class="nav-link">
                <i class="nav-icon fas fa-seedling"></i>
                <p>
                  DFR Management
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
                <?php if (($user_perm_dfr['dfr1'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFarmer.php"
                      class="nav-link <?php echo ($current_page == 'viewFarmer.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Farmer Data</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr2'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFarmerFamilyAll.php"
                      class="nav-link <?php echo ($current_page == 'viewFarmerFamilyAll.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Family Member</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr3'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFarmerPossessionAll.php"
                      class="nav-link <?php echo ($current_page == 'viewFarmerPossessionAll.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Claimed Possession</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr4'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFarmerUnclaimedPossession.php"
                      class="nav-link <?php echo ($current_page == 'viewFarmerUnclaimedPossession.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Unclaimed Possession</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr5'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewAssociation.php"
                      class="nav-link <?php echo ($current_page == 'viewAssociation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Associations</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr6'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewAssociationMember.php"
                      class="nav-link <?php echo ($current_page == 'viewAssociationMember.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Assoc. Members</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr7'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewTraineesInformation.php"
                      class="nav-link <?php echo ($current_page == 'viewTraineesInformation.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Trainees Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr8'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewFinance.php"
                      class="nav-link <?php echo ($current_page == 'viewFinance.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Finance Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr9'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewShopHouseInfo.php"
                      class="nav-link <?php echo ($current_page == 'viewShopHouseInfo.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Shop House Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr0'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewDirectSupport.php"
                      class="nav-link <?php echo ($current_page == 'viewDirectSupport.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Direct Support</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr10'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewMachinery.php"
                      class="nav-link <?php echo ($current_page == 'viewMachinery.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Machinery Info</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr11'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewCondominiumLot.php"
                      class="nav-link <?php echo ($current_page == 'viewCondominiumLot.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Condominium Lot</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr12'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewYetawawaluAll.php"
                      class="nav-link <?php echo ($current_page == 'viewYetawawaluAll.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View የተዋዋሉ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr13'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewKulifnakartaYewosaduAll.php"
                      class="nav-link <?php echo ($current_page == 'viewKulifnakartaYewosaduAll.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View ቁልፍና ካርታ የወሰዱ</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr14'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewExisting_association_have_received_support.php"
                      class="nav-link <?php echo ($current_page == 'viewExisting_association_have_received_support.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Supported Assoc.</p>
                    </a>
                  </li>
                <?php endif; ?>

                <?php if (($user_perm_dfr['dfr15'] ?? '') === 'on'): ?>
                  <li class="nav-item">
                    <a href="viewfarmers_engaged_in_investment.php"
                      class="nav-link <?php echo ($current_page == 'viewfarmers_engaged_in_investment.php') ? 'active' : ''; ?>">
                      <i class="far fa-circle nav-icon"></i>
                      <p>View Investment Farmers</p>
                    </a>
                  </li>
                <?php endif; ?>
              </ul>
            </li>
          <?php endif; ?>
        <?php endif; ?>

        <!-- 4. Reports Section -->
        <li class="nav-header">Analytics & Reports</li>
        <li
          class="nav-item <?php echo in_array($current_page, ['reportFarmers.php', 'reportFamily.php']) ? 'menu-open' : ''; ?>">
          <a href="#"
            class="nav-link <?php echo in_array($current_page, ['reportFarmers.php', 'reportFamily.php' ]) ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-chart-line"></i>
            <p>
              Reports
              <i class="fas fa-angle-left right"></i>
            </p>
          </a>
          <ul class="nav nav-treeview">
            <li class="nav-item">
              <a href="reportFarmers.php"
                class="nav-link <?php echo ($current_page == 'reportFarmers.php') ? 'active' : ''; ?>">
                <i class="far fa-circle nav-icon"></i>
                <p>Farmer Report</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="reportFamily.php"
                class="nav-link <?php echo ($current_page == 'reportFamily.php') ? 'active' : ''; ?>">
                <i class="far fa-circle nav-icon"></i>
                <p>Family Report</p>
              </a>
            </li>

          </ul>
        </li>

        <!-- 5. Settings & Profile -->
        <li class="nav-header">Account Settings</li>
        <li
          class="nav-item <?php echo in_array($current_page, ['profile.php', 'password.php', 'passwordUD.php', 'settingv.php']) ? 'menu-open' : ''; ?>">
          <a href="#"
            class="nav-link <?php echo in_array($current_page, ['profile.php', 'password.php', 'passwordUD.php', 'settingv.php']) ? 'active' : ''; ?>">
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
              <a href="<?php echo ($user_status === 'admin') ? 'password.php' : 'passwordUD.php'; ?>"
                class="nav-link <?php echo ($current_page == 'password.php' || $current_page == 'passwordUD.php') ? 'active' : ''; ?>">
                <i class="far fa-circle nav-icon"></i>
                <p>Change Password</p>
              </a>
            </li>
            <?php if ($user_status === 'admin'): ?>
              <li class="nav-item">
                <a href="settingv.php" class="nav-link <?php echo ($current_page == 'settingv.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>System Settings</p>
                </a>
              </li>
            <?php endif; ?>
          </ul>
        <?php if ($user_status === 'admin'): ?>
          <li class="nav-header">Audit Logs</li>
          <li class="nav-item">
            <a href="logreport.php" class="nav-link <?php echo ($current_page == 'logreport.php') ? 'active' : ''; ?>">
              <i class="fas fa-list-ul nav-icon"></i>
              <p>System Log</p>
            </a>
          </li>
         
          <li class="nav-item">
            <a href="viewAuditLogs.php"
              class="nav-link <?php echo ($current_page == 'viewAuditLogs.php') ? 'active' : ''; ?>">
              <i class="fas fa-shield-alt nav-icon text-warning"></i>
              <p>Security Audit Logs</p>
            </a>
          </li>
        <?php endif; ?>

        <!-- 6. Logout -->
        <li class="nav-item mt-3 mb-4">
          <a href="logout.php" class="nav-link"
            style="background: rgba(239, 68, 68, 0.15); color: #fecaca !important; border: 1px solid rgba(239, 68, 68, 0.3);">
            <i class="nav-icon fas fa-sign-out-alt" style="color: #f87171 !important;"></i>
            <p>Sign Out</p>
          </a>
        </li>

      </ul>
    </nav>
  </div>
</aside>