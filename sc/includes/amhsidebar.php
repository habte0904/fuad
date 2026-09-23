          
                      
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="index.php" class="brand-link">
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
                <?php $n = $row['workplace'];
                   if($n!="subcity"){
                        $qu=mysqli_query($con,"select * from subcity where id='$n' ");
                        
                          while($rm=mysqli_fetch_array($qu))
                          {
                        ?>   
                        <?php echo htmlentities($rm['subcityname']);}  
                     }else {?> 
                      Subcity <?php }?>
                    
                    <?php echo htmlentities($row['userStatus']);?></a>
                    
            </div>
          </div>
          <div class="form-inline">
           <div class="input-group" data-widget="sidebar-search">
              <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
              <div class="input-group-append">
                <button class="btn btn-sidebar">
                  <i class="fas fa-search fa-fw"></i>
                </button>
              </div>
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
                <a href="index.php" class="nav-link">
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
                  ?>
              <!--Account -->

              <?php $status = $row['userStatus'];
              if ($status=="admin") {
              ?>
              <li class="nav-item">
                <a href="#" class="nav-link">
                  <i class="nav-icon fas fa-user"></i>
                  <p>
                  አካዎንት
                    <i class="fas fa-angle-left right"></i>
                  </p>
                </a>
                <ul class="nav nav-treeview">
                  <li class="nav-item">
                    <a href="amhworeda.php" class="nav-link">
                    <i class="fas fa-angle-right left"></i>
                      <p>ወረዳ መዝግብ</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="amhuseraccount.php" class="nav-link">
                    <i class="fas fa-angle-right left"></i>
                      <p>አካዎንት ፍጠር</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="amhviewUsers.php" class="nav-link">
                    <i class="fas fa-angle-right left"></i>
                      <p>ተጠቃሚን ፍጠር</p>
                    </a>
                  </li>

                </ul>
              </li>
             <?php }?>
            
            <?php $status = $row['userStatus'];
              if ($status!="admin") {
              ?>
              <li class="nav-header">FUAD ይመልከቱ</li>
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
                          <li class="nav-item">
                          <a href="" class="nav-link">
                            <i class="far fa-circle nav-icon"></i>
                            <p>እጾዋት ልማት ይመልከቱ</p>
                          </a>
                          </li>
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
                      <p>አጠቃላይ</p>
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
                          <p>የአ/አደር መረጃ ይመልከቱ</p>
                        </a>
                      </li>
                     
                    <li class="nav-item">
                      <a href="amhviewFarmerFamilyAll.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>የቤተሰብ መረጃ ይመልከቱ </p>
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
                        <p>ማህበራትን ይመልከቱ</p> 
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
                        <p>የስልጣኞች መረጃ ይመልከቱ</p> 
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
                        <p>የጋራ መኖሪያ ቤት ሱቅ መረጃ ይመልከቱ</p> 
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
                        <p>የተዋዋሉ መረጃ ይመልከቱ</p> 
                      </a>
                    </li>

                    <li class="nav-item">
                      <a href="amhiewKulifnakartaYewosaduAll.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>ቁልፍና ካርታ የወሰዱ መረጃ ይመልከቱ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewExisting_association_have_received_support.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>ድጋፍ ያገኙ ነባር ማህበራት መረጃ ይመልከቱ</p> 
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="amhviewfarmers_engaged_in_investment.php" class="nav-link">
                        <i class="far fa-circle nav-icon"></i>
                        <p>በኢንቨስትመንት የተሰመሩ የአርሶ አደር መረጃ ይመልከቱ</p> 
                      </a>
                    </li>

                </ul>
              </li>
              <?php } ?>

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
                      የይልፍቃል
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="amhpasswordUD.php" class="nav-link">
                      <i class="far fa-circle nav-icon"></i>
                      <p>
                      የይልፍቃል
                        <i class="fas fa-angle-left right"></i>
                      </p>
                    </a>
                  </li>
                </ul>
              </li>
                <br><br>
            </ul>
          </nav>
          <!-- /.sidebar-menu -->
        </div>
    </aside>
<?php } ?>