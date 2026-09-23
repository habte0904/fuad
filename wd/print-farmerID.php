<?php
session_start();
error_reporting(0);
include('../database/includes/config.php');
$errors="";
$succes = "";
$fillmessage="";
$uid=$_SESSION['id'];
if(strlen($_SESSION['wadmin'])==0)
  { 
    header('location:../index.php');
}
else {
          $memberId = $_GET['cid'];
          $selectQuery = "select * from farmersdb where id='$memberId'";
          $result = $con->query($selectQuery);

          if ($result->num_rows > 0) {
              $memberDetails = $result->fetch_assoc();

              $createdDate = new DateTime($memberDetails['update_time']);
              $currentDate = new DateTime();
              $interval = $createdDate->diff($currentDate);
              $daysSinceCreation = $interval->days;
              $membershipStatus = ($daysSinceCreation > 30) ? 'Expired' : 'Active';
          } else {
              header("Location: viewFarmer.php");
              exit();
          }
          // Visit codeastro.com for more projects
          $fetchSettingsQuery = "SELECT * FROM settings WHERE id = 1";
          $fetchSettingsResult = $con->query($fetchSettingsQuery);

          if ($fetchSettingsResult->num_rows > 0) {
              $settings = $fetchSettingsResult->fetch_assoc();
              $systemName = $settings['system_name'];
          } else {
              $systemName = 'FUADIMS';
          }

}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Farmer Card</title>
    <style>
        body {
            background: #222;
            padding: 2rem;
            font-family: helvetica;
        }

        .card {
            background: rgb(192, 178, 195);
            background: linear-gradient(36deg, rgba(192, 176, 195, 1) 0%, rgba(176, 243, 255, 1) 36%, rgba(246, 235, 248, 1) 64%, rgba(100, 187, 205, 1) 100%);
            border-radius: 10px;
            margin: auto;
            width: 520px;
            height: 330px;
            box-shadow: 2px 5px 15px 5px #00000030;
            display: flex;
            flex-flow: column;
            transition: all 1s;
        }

        .card:hover {
            box-shadow: 10px 10px 15px 5px #00000030;
        }

        img {
            width: 5rem;
            height: 4rem;
        }

        .title {
            display: flex;
            justify-content: space-between;
            flex-flow: row-reverse;
            padding: 0.5rem 1.5rem 0.5rem 1.5rem;
            text-transform: uppercase;
            font-size: 12px;
            color: #00000090;
        }

        .emboss {
            padding: 1rem 1.5rem 0 1.5rem;
            font-size: 18px;
            color: black;
            font-family: courier;
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        .emboss2 {
            padding: 1rem 1.5rem 0 10rem;
            font-size: 10px;
            color: black;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .hologram {
 
            width: 6.5rem; /* Adjust the width as needed */
            height: 6.5rem; /* Adjust the height as needed */
            background-size: 400%;
            float: right;
            /* border-radius: 10px; */
            margin-left: auto;
            margin: -5rem 1.5rem 0 auto;
            /* animation: Gradient 15s ease infinite; */
        }

        .photo {
        width: 5rem; /* Adjust the width as needed */
        height: 5rem; /* Adjust the height as needed */
        border-radius: 50%;
        overflow: hidden;
        margin: 1rem; /* Adjust margin as needed */
        float: right;
    }

    

    .photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

        @keyframes Gradient {
            0% {
                background-position: 30% 0%;
            }
            50% {
                background-position: 71% 100%;
            }
            100% {
                background-position: 30% 0%;
            }
        }

        
    </style>
</head>
<body>
    <div class="card">
        <span class="title">Farmer card : <?php echo $memberDetails['reg_code_no']; ?>
        <!-- <img src="https://i0.wp.com/revisewise.ie/wp-content/uploads/2019/07/Your-Logo-here.png?ssl=1" /> -->
        <?php
            $fetchLogoQuery = "SELECT logo FROM settings WHERE id = 1";
            $fetchLogoResult = $con->query($fetchLogoQuery);

            if ($fetchLogoResult->num_rows > 0) {
                $logoDetails = $fetchLogoResult->fetch_assoc();
                $logoUrl = $logoDetails['logo'];
                echo "<span class='logo'><img src='{$logoUrl}' alt='Logo'></span>";
            }
        ?>
    </span>
         
                    <strong style="margin-left:8px;">FullName: <?php echo $memberDetails['fullname']; ?></strong>
                    <hr>
            <div class="rightside">
                    <span class="emboss"><b>Code: <?php echo $memberDetails['reg_code_no']; ?></b></span><br>
       
                  <?php  $query=mysqli_query($con,"select * from users where id = '$uid'");
                  while($row=mysqli_fetch_array($query))
                  {
                    ?>
                    <span class="emboss"><b>Subcity: 
                    <?php $n = $row['workplace'];
                      $wn = $row['woreda_id'];

                    $qu=mysqli_query($con,"select * from subcity where id='$n' ");
                    
                      while($rm=mysqli_fetch_array($qu))
                      {
                    ?>   
                    <?php echo htmlentities($rm['subcityname']); 
                  
                    }?>
                    </b></span> 
                    <br>
                    <span class="emboss"><b>woreda : 
                    <?php $n = $row['workplace'];
                      $wn = $row['woreda_id'];

                    $qu=mysqli_query($con,"select * from woreda where id='$wn' ");
                    
                      while($rm=mysqli_fetch_array($qu))
                      {
                    ?>   
                    <?php echo htmlentities($rm['woredaname']); 
                   ?>
                   
                    </b></span> <br>
                    <span class="emboss"><b>Phone: <?php echo htmlentities($rm['phone']); ?><br>
                    </b></span>
                    <br>
                    <?php } ?>

                  <?php } ?>
                </div>

                
           
        
        <div class="leftside">
            <?php if (!empty($memberDetails['photo'])): ?>
                <?php $photoPath = '../dist/img/farmer_photos/' . $memberDetails['photo']; ?>
            <?php else: ?>
                <!-- Default photo if no photo is available -->
                <img src="../dist/img/farmer_photos/default.jpg" alt="Default Photo">
            <?php endif; ?>
        </div>
        
        <div>
        <hr><small>
        <span class="emboss2">Valid card issued: <?php
                     $dates = date('l, F j, Y');
                    echo htmlentities($dates); ?></span>
        </small>
    </div>

    </div>

    <script>
        window.onload = function () {
            window.print();
        }
    </script>
</body>
<!-- Visit codeastro.com for more projects -->
</html>
