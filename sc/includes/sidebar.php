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
      box-shadow: 0 2px 6px rgba(0,0,0,0.15);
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
            <?php echo htmlentities(!empty($subcity_name) ? $subcity_name : 'Subcity'); ?> &bull; <?php echo htmlentities($user_status); ?>
          </span>
        </div>
      </div>
    <?php endif; ?>

    <!-- Navigation Menu -->
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview" role="menu" data-accordion="false">

        <!-- 1. Dashboard -->
        <li class="nav-item">
          <a href="<?php echo htmlentities($dash_link); ?>" class="nav-link <?php echo ($current_page == 'index.php' || $current_page == 'indexhigher.php' || $current_page == 'amhindexhigher.php') ? 'active' : ''; ?>">
            <i class="nav-icon fas fa-th-large"></i>
            <p>Dashboard</p>
          </a>
        </li>

        <!-- 2. Admin Only: Account Management -->
        <?php if ($user_status === 'admin'): ?>
          <li class="nav-header">Admin Control</li>
          <li class="nav-item <?php echo in_array($current_page, ['woreda.php', 'useraccount.php', 'permission.php', 'viewUsers.php']) ? 'menu-open' : ''; ?>">
            <a href="#" class="nav-link <?php echo in_array($current_page, ['woreda.php', 'useraccount.php', 'permission.php', 'viewUsers.php']) ? 'active' : ''; ?>">
              <i class="nav-icon fas fa-user-shield"></i>
              <p>
                Account & Access
                <i class="fas fa-angle-left right"></i>
              </p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="woreda.php" class="nav-link <?php echo ($current_page == 'woreda.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Register Woreda</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="useraccount.php" class="nav-link <?php echo ($current_page == 'useraccount.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Create Account</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="permission.php" class="nav-link <?php echo ($current_page == 'permission.php') ? 'active' : ''; ?>">
                  <i class="far fa-circle nav-icon"></i>
                  <p>Access Permission</p>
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

        <!-- 3. Non-Admin Modules (FUAD View) -->
        <?php if ($user_status !== 'admin' && $user_info): ?>
          <li class="nav-header">FUAD View</li>

          <!-- AD Module -->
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
                <li class="nav-item">
                  <a href="" class="nav-link">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View AD Data</p>
                  </a>
                </li>
              </ul>
            </li>
          <?php endif; ?>

          <!-- LD Module -->
          <?php if (($user_info['ldModule'] ?? '') === 'on'): ?>
            <?php 
              $ld_pages = [
                'L_viewuserinformation.php', 'L_viewAssociation.php', 'L_viewInstitution.php', 
                'L_viewmilkinfo.php', 'L_viewmilkinfo1.php', 'L_viewchickeninfo1.php', 
                'L_viewsheepinfo.php', 'L_viewbeeninfo.php', 'L_viewpiginfo.php', 
                'L_viewfishinfo.php', 'L_viewfeedprocessinginfo.php', 'L_viewinseminationinfo.php',
                'L_viewmanimaltreated.php', 'L_viewmanimalreceivedvaccine.php', 'L_viewmcertificatedogreg.php',
                'L_viewmdogeliminate.php', 'L_viewmreportmeaslesvaccine.php', 'L_viewmsupport.php'
              ];
            ?>
            <li class="nav-item <?php echo in_array($current_page, $ld_pages) ? 'menu-open' : ''; ?>">
              <a href="#" class="nav-link <?php echo in_array($current_page, $ld_pages) ? 'active' : ''; ?>">
                <i class="nav-icon fas fa-paw"></i>
                <p>
                  LD Management
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="L_viewuserinformation.php" class="nav-link <?php echo ($current_page == 'L_viewuserinformation.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የተጠቃሚው መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewAssociation.php" class="nav-link <?php echo ($current_page == 'L_viewAssociation.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>ማህበር መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewInstitution.php" class="nav-link <?php echo ($current_page == 'L_viewInstitution.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የተቋም መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewmilkinfo.php" class="nav-link <?php echo ($current_page == 'L_viewmilkinfo.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የከብት መረጃ (ወተት)</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewmilkinfo1.php" class="nav-link <?php echo ($current_page == 'L_viewmilkinfo1.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የዳልጋ መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewchickeninfo1.php" class="nav-link <?php echo ($current_page == 'L_viewchickeninfo1.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የዶሮ መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewsheepinfo.php" class="nav-link <?php echo ($current_page == 'L_viewsheepinfo.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የበግና ፍየል መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewbeeninfo.php" class="nav-link <?php echo ($current_page == 'L_viewbeeninfo.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የንብ መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewpiginfo.php" class="nav-link <?php echo ($current_page == 'L_viewpiginfo.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የአሳማ መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewfishinfo.php" class="nav-link <?php echo ($current_page == 'L_viewfishinfo.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የአሳ መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewfeedprocessinginfo.php" class="nav-link <?php echo ($current_page == 'L_viewfeedprocessinginfo.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የመኖ ማቀነባበር መረጃ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="L_viewinseminationinfo.php" class="nav-link <?php echo ($current_page == 'L_viewinseminationinfo.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>የማዳቀል አገልግሎት መረጃ</p>
                  </a>
                </li>
                <!-- Health sub-menu -->
                <?php 
                  $health_pages = ['L_viewmanimaltreated.php', 'L_viewmanimalreceivedvaccine.php', 'L_viewmcertificatedogreg.php', 'L_viewmdogeliminate.php', 'L_viewmreportmeaslesvaccine.php', 'L_viewmsupport.php'];
                ?>
                <li class="nav-item <?php echo in_array($current_page, $health_pages) ? 'menu-open' : ''; ?>">
                  <a href="#" class="nav-link <?php echo in_array($current_page, $health_pages) ? 'active' : ''; ?>">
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
              </ul>
            </li>
          <?php endif; ?>

          <!-- DFR Module -->
          <?php if (($user_info['fdrModule'] ?? '') === 'on'): ?>
            <?php 
              $dfr_pages = [
                'viewFarmer.php', 'viewFarmerFamilyAll.php', 'viewFarmerPossessionAll.php',
                'viewFarmerUnclaimedPossession.php', 'viewAssociation.php', 'viewAssociationMember.php',
                'viewTraineesInformation.php', 'viewFinance.php', 'viewShopHouseInfo.php',
                'viewDirectSupport.php', 'viewMachinery.php', 'viewCondominiumLot.php',
                'viewYetawawaluAll.php', 'viewKulifnakartaYewosaduAll.php',
                'viewExisting_association_have_received_support.php', 'viewfarmers_engaged_in_investment.php'
              ];
            ?>
            <li class="nav-item <?php echo in_array($current_page, $dfr_pages) ? 'menu-open' : ''; ?>">
              <a href="#" class="nav-link <?php echo in_array($current_page, $dfr_pages) ? 'active' : ''; ?>">
                <i class="nav-icon fas fa-seedling"></i>
                <p>
                  DFR Management
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="viewFarmer.php" class="nav-link <?php echo ($current_page == 'viewFarmer.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Farmer Data</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewFarmerFamilyAll.php" class="nav-link <?php echo ($current_page == 'viewFarmerFamilyAll.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Farmer Family</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewFarmerPossessionAll.php" class="nav-link <?php echo ($current_page == 'viewFarmerPossessionAll.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Claimed Possession</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewFarmerUnclaimedPossession.php" class="nav-link <?php echo ($current_page == 'viewFarmerUnclaimedPossession.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Unclaimed Possession</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewAssociation.php" class="nav-link <?php echo ($current_page == 'viewAssociation.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Associations</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewAssociationMember.php" class="nav-link <?php echo ($current_page == 'viewAssociationMember.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Association Members</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewTraineesInformation.php" class="nav-link <?php echo ($current_page == 'viewTraineesInformation.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Trainees Info</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewFinance.php" class="nav-link <?php echo ($current_page == 'viewFinance.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Finance Info</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewShopHouseInfo.php" class="nav-link <?php echo ($current_page == 'viewShopHouseInfo.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Shop House Info</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewDirectSupport.php" class="nav-link <?php echo ($current_page == 'viewDirectSupport.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Direct Support</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewMachinery.php" class="nav-link <?php echo ($current_page == 'viewMachinery.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Machinery Info</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewCondominiumLot.php" class="nav-link <?php echo ($current_page == 'viewCondominiumLot.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Condominium Lot</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewYetawawaluAll.php" class="nav-link <?php echo ($current_page == 'viewYetawawaluAll.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View የተዋዋሉ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewKulifnakartaYewosaduAll.php" class="nav-link <?php echo ($current_page == 'viewKulifnakartaYewosaduAll.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View ቁልፍና ካርታ የወሰዱ</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewExisting_association_have_received_support.php" class="nav-link <?php echo ($current_page == 'viewExisting_association_have_received_support.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View ድጋፍ ያገኙ ነባር ማህበራት</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="viewfarmers_engaged_in_investment.php" class="nav-link <?php echo ($current_page == 'viewfarmers_engaged_in_investment.php') ? 'active' : ''; ?>">
                    <i class="far fa-circle nav-icon"></i>
                    <p>View Farmers for Investment</p>
                  </a>
                </li>
              </ul>
            </li>
          <?php endif; ?>

        <?php endif; ?>

        <!-- 4. Account Settings -->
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

        <!-- 5. Logout -->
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
