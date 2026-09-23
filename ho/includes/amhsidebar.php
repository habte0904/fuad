          
                      
    <aside class="main-sidebar  elevation-4" style="background-color: #008785; ">
       <style>
      .main-sidebar,
      .main-sidebar .nav-item > a,
      .main-sidebar .brand-text,
      .main-sidebar .nav-header,
      .main-sidebar .nav-link,
      .main-sidebar .user-panel .info a {
        color: #fff !important;
      }
      .main-sidebar .nav-link.active {
        background-color: rgba(255,255,255,0.2);
        color: #fff !important;
      }
      .main-sidebar .nav-icon {
        color: #fff !important;
      }
    </style>
   

    <?php
$query=mysqli_query($con,"select * from users where id = '$uid'");
while($row=mysqli_fetch_array($query))
{
  ?> 
    
           <?php $st = $row['userStatus'];
              if ($st=="admin") {
              ?>
              <a href="amhindex.php" class="brand-link">
              <?php }
               if ($st=="user") {
                ?>
                  <a href="amhindexhigher.php" class="brand-link">
                <?php }
                if ($st=="director") {
                  ?>
                    <a href="amhindexhigher.php" class="brand-link">
                   
                  <?php }
                  if ($st=="sector") {
                  ?>
                
                    <a href="amhindexhigher.php" class="brand-link">
                    
                  <?php }
                  if ($st=="commission") {
                  ?>
                    <a href="amhindexhigher.php" class="brand-link">
                   
                  <?php }?>



<?php } ?>
        <img src="<?php echo getLogoUrl();?>" alt="FUA" class="brand-image img-circle elevation-3" style="opacity: .8"> 
          <span class="brand-text font-weight-bold"><b><?php echo getSystemName(); ?></b></span>
     </a>
     <?php
function getSystemName()
{
    global $con;

    $systemNameQuery = "SELECT system_name FROM settings";
    $systemNameResult = $con->query($systemNameQuery);

    if ($systemNameResult->num_rows > 0) {
        $systemNameRow = $systemNameResult->fetch_assoc();
        return $systemNameRow['system_name'];
    } else {
        return 'FUADIMS';
    }
}

function getLogoUrl()
{
    global $con;

    $logoQuery = "SELECT logo FROM settings";
    $logoResult = $con->query($logoQuery);

    if ($logoResult->num_rows > 0) {
        $logoRow = $logoResult->fetch_assoc();
        return $logoRow['logo'];
    } else {
        return '../../dist/img/logo.jpg';
    }
}
?>


<?php
$query=mysqli_query($con,"select * from users where id = '$uid'");
while($row=mysqli_fetch_array($query))
{
  ?> 
   
        <!-- Sidebar -->
        <div class="sidebar">
          <!-- Sidebar user panel (optional) -->
          <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
            <?php 
                $imgfile =$row['images'];
                if(!$imgfile){
               ?>
              <img src="includes/userimages/user.png" class="brand-image img-circle elevation-3" alt="User Image">
              <?php } else { ?>
                <img src="includes/userimages/<?php echo htmlentities($imgfile);?>" class="img-circle elevation-2" alt="User Image">
              <?php } ?>
            </div>
            <br><br>
            <div class="info">
            <a href="amhprofile.php" class="d-block brand-text font-weight-bold" style="text-transform: uppercase;"><?php echo htmlentities($row['firstname']);?> <?php echo htmlentities($row['lastname']);?></a>
              <a href="amhprofile.php" style="text-transform: uppercase;" class="d-block brand-text font-weight-light">
                   
              ዋ/መስሪያቤት <?php echo htmlentities($row['userStatus']);?> </a>
                    
            </div>
          </div>
         
       

          <!-- Sidebar Menu -->
          <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
              <!-- Add icons to the links using the .nav-icon class
                  with font-awesome or any other icon font library -->
            
                <!--Dashboard -->
                <?php $st = $row['userStatus'];
              if ($st=="admin") {
              ?>
              <li  class="nav-item">
                <a href="amhindex.php" class="nav-link">
                <i class="nav-icon fas fa-tachometer-alt"></i>
                <p>
                ዳሽቦርድ
                  </p>
                </a>
              </li>
              <?php }
               if ($st=="user") {
                ?>
                <li  class="nav-item">
                  <a href="amhindexhigher.php" class="nav-link">
                  <i class="nav-icon fas fa-tachometer-alt"></i>
                  <p>
                  ዳሽቦርድ
                    </p>
                  </a>
                </li>
                <?php }
                if ($st=="director") {
                  ?>
                  <li  class="nav-item">
                    <a href="amhindexhigher.php" class="nav-link">
                    <i class="nav-icon fas fa-tachometer-alt"></i>
                    <p>
                    ዳሽቦርድ
                      </p>
                    </a>
                  </li>
                  <?php }
                  if ($st=="sector") {
                  ?>
                  <li  class="nav-item">
                    <a href="amhindexhigher.php" class="nav-link">
                    <i class="nav-icon fas fa-tachometer-alt"></i>
                    <p>
                    ዳሽቦርድ
                      </p>
                    </a>
                  </li>
                  <?php }
                  if ($st=="commission") {
                  ?>
                  <li  class="nav-item">
                    <a href="amhindexhigher.php" class="nav-link">
                    <i class="nav-icon fas fa-tachometer-alt"></i>
                    <p>
                    ዳሽቦርድ
                      </p>
                    </a>
                  </li>
                  <?php }?>

              <!--Account -->

              <?php $status = $row['userStatus'];
              if ($status=="admin") {
              ?>
              <li class="nav-item">
                <a href="#" class="nav-link">
                  <i class="nav-icon fas fa-user"></i>
                  <p>
                  ኣካዎንት
                    <i class="fas fa-angle-left right"></i>
                  </p>
                </a>
                <ul class="nav nav-treeview">
                  <li class="nav-item">
                    <a href="amhsubcity.php" class="nav-link">
                    <i class="fas fa-angle-right left"></i>
                      <p>ክፍለ ከተማ ይጨምሩ</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="amhaccount.php" class="nav-link">
                    <i class="fas fa-angle-right left"></i>
                      <p>ኣካዎንት  ይጨምሩ</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="amhviewUsers.php" class="nav-link">
                    <i class="fas fa-angle-right left"></i>
                      <p>ተጠቃሚን ይመልከቱ</p>
                    </a>
                  </li>

                  
                </ul>
              </li>
            <?php }?>

            <?php $stat= $row['userStatus'];
              if ($stat!="admin") {
              ?>
                  <li class="nav-header">አ/አ/ከ/ግ/ልመት አስተዳድር</li>
                    <?php if ($row['adModule'] == 'on') {
                                $checked = 'checked';?>
                    <li class="nav-item">
                      <a href="#" class="nav-link">
                        <i class="nav-icon fas fa-registered"></i>
                        <p>
                        እጾዋት ልማት አስተዳደር
                          <i class="right fas fa-angle-left"></i>
                        </p>
                      </a>
                      <ul class="nav nav-treeview">
                      
                      </ul>
                    </li>
                      <?php } ?>

                    <?php if ($row['ldModule'] == 'on') {
                                $checked = 'checked';?>
                  <li class="nav-item">
                    <a href="#" class="nav-link">
                      <i class="nav-icon fas fa-sticky-note"></i>
                      <p>
                      እንስሳት ሀብት አስተዳደር
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                    <ul class="nav nav-treeview">
                      <li class="nav-item">
                        <a href="pages/UI/general.html" class="nav-link">
                          <i class="far fa-circle nav-icon"></i>
                          <p>እ/ሀብት ዳታ ይመልከቱ</p>
                        </a>
                      </li>
                     
                    </ul>
                  </li>
                      <?php }?>

                      <?php if ($row['fdrModule'] == 'on') {
                                $checked = 'checked';?>
                  <li class="nav-item">
                    <a href="#" class="nav-link">
                      <i class="nav-icon far fa-plus-square"></i>
                      <p>
                      አ/አ/መ/ማ/አስተዳደር
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                    <ul class="nav nav-treeview">
                      <li class="nav-item">
                        <a href="amhViewFarmer.php" class="nav-link">
                          <i class="far fa-circle nav-icon"></i>
                          <p> የአ/አደር መረጃ ይመልከቱ</p>
                        </a>
                      </li>
                     
                    <li class="nav-item">
                      <a href="amhviewFarmerFamilyAll.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>የቤተሰብ መረጃ ይመልከቱ</p>
                      </a>
                    </li>
                    
                    <li class="nav-item">
                      <a href="amhviewFarmerPossessionAll.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>የተወሰደ ይዞታን ይመልከቱ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewFarmerUnclaimedPossession.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>የልተወሰደ ይዞታን ይመልከቱ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewAssociation.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>ማህበር ይመልከቱ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewAssociationMember.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>የማህበር አባላትን ይመልከቱ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewTraineesInformation.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>የስልጣኞች መረጃ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewFinance.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>የፋይናንስ መረጃ ይመልከቱ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewShopHouseInfo.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>የጋራ መኖሪያ ቤት ሱቅ መረጃ ይመልከቱ </p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewDirectSupport.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>ቀጥታ ድጋፍ ይመልከቱ</p> 
                      </a>
                    </li> 

                    <li class="nav-item">
                      <a href="amhviewMachinery.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>ማሽነሪ መረጃ ይመልከቱ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewCondominiumLot.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>ኮንዶሚኒየም መረጃን ይመልከቱ</p> 
                      </a>
                    </li>
                   
                    <li class="nav-item">
                      <a href="amhviewYetawawaluAll.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>የተዋዋሉ መረጃ</p> 
                      </a>
                    </li>

                    <li class="nav-item">
                      <a href="amhviewKulifnakartaYewosaduAll.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p> ቁልፍና ካርታ የወሰዱ መረጃ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewExisting_association_have_received_support.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p> ድጋፍ ያገኙ ነባር ማህበራት መረጃ </p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewfarmers_engaged_in_investment.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>በኢንቨስትመንት የተሰመሩ የአርሶ አደር መረጃ</p> 
                      </a>
                    </li>
                    </ul>
                </li>
                    <?php } ?>
                  <br>
            <?php } ?>

            <!-- ================ -->
            <!-- ==== Report ==== -->
            <!-- ================ -->
      
            <?php $status = $row['userStatus'];
              if ($status!="admin") {
              ?>
              <li class="nav-header">ሪፖርት አስተዳደር</li>
              <li class="nav-item">
                <a href="#" class="nav-link">
                  <i class="nav-icon fas fa-user"></i>
                  <p>
                   ሪፖርት
                    <i class="fas fa-angle-left right"></i>
                  </p>
                </a>
                <ul class="nav nav-treeview">
                <li class="nav-item">
                    <a href="reportFarmers.php" class="nav-link">
                    <i class="fas fa-angle-right left"></i>
                      <p>Farmer Report</p>
                    </a>
                  </li>
                <li class="nav-item">
                    <a href="amhReportDynamic.php" class="nav-link">
                    <i class="fas fa-angle-right left"></i>
                      <p>ዳይናሚክ ሪፖርት</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="amhReportSummer.php" class="nav-link">
                    <i class="fas fa-angle-right left"></i>
                      <p>ጠቅላላ ሪፖርት</p>
                    </a>
                  </li>
                 
               
                  
                </ul>
              </li>
            <?php }?>
             
              <br>
              <li class="nav-header">ፕሮፋይል</li>
              
              <li class="nav-item">
                <a href="#" class="nav-link">
                  <i class="nav-icon fas fa-cog"></i>
                  <p>
                     ፕሮፋይል ይቀይሩ
                    <i class="fas fa-angle-left right"></i>
                  </p>
                </a>
                <ul class="nav nav-treeview">
                  <li class="nav-item">
                    <a href="amhprofile.php" class="nav-link">
                      <i class="far fa-circle nav-icon"></i>
                      <p>
                        ፕሮፋይል
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                  </li>
                  <?php $status = $row['userStatus'];
                  if ($status=="admin") {
                  ?>
                  <li class="nav-item">
                    <a href="amhpassword.php" class="nav-link">
                      <i class="far fa-circle nav-icon"></i>
                      <p>
                        የይልፍቃል
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                  </li>
                  <?php }else {?>
                    <li class="nav-item">
                    <a href="amhpasswordUD.php" class="nav-link">
                      <i class="far fa-circle nav-icon"></i>
                      <p>
                        የይልፍቃል 
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                  </li>
                  <?php }?>
                </ul>
              </li>
              <?php $status = $row['userStatus'];
              if ($status=="admin") {
              ?>
                <li class="nav-item">
                <a href="amhsettings.php" class="nav-link <?php echo ($current_page == 'settings.php') ? 'active' : ''; ?>">
                  <i class="nav-icon fas fa-cogs"></i>
                  <p>ሴቲንግ</p>
                </a>
              </li>
              <li  class="nav-item">
                <a href="amhlogreport.php" class="nav-link">
                <i class="fas fa-sign-out-alt mr-2" ></i>
                <p>
                    ሎግ ሪፖርት
                  </p>
                </a>
              </li>
            
              <?php }?>
                <br><br>
            </ul>
          </nav>
          <!-- /.sidebar-menu -->
        </div>
    </aside>
<?php } ?>