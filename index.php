<?php
session_start();
error_reporting(0);
include("database/includes/config.php");
$errorReport="";
if (isset($_GET['deactivated'])) {
    $errorReport = "Your account has been deactivated. Please contact the administrator.";
}
$encryptpassword="";
$rand = rand(9999,1000);
$woreda="";

// Check if the CAPTCHA value is correct

  if(isset($_POST['submit']))
    {
          
      $em1 =  trim($_POST['email']);
      $p1 =  trim($_POST['password']);
      $em2 = stripcslashes($em1);
      $p2 = stripcslashes($p1);
      $pw3 = md5($p2);
      $email =mysqli_real_escape_string($con, $em2);
      $password =mysqli_real_escape_string($con, $pw3);
      $captcha = $_REQUEST['captcha'];
      $captcharandom = $_REQUEST['captcha-rand'];
      if($captcha!=$captcharandom){
        ?>
        <?php $errorReport = "Invalid captcha value!";?>
        <?php
      }
      else{

                  if (isset($email) && !empty($email)) 
                  {
                        $sql = mysqli_query($con, "SELECT * FROM users WHERE email = '$email' " );
                        $count = mysqli_num_rows($sql);

                        $s = mysqli_query($con, "SELECT * FROM users WHERE passwords = '$password' " );
                        $ct = mysqli_num_rows($s);

                        if($count <= 0 || $ct <= 0){
                            $errorReport = "Incorrect Username or password!.";
                          }
                        else{
                              // ---------------------------------------------------------------
                              // - Check users, Admin and directories using email and password -
                              // ---------------------------------------------------------------
                              
                              
                              $stmt = mysqli_query($con,"SELECT * FROM users WHERE email='$email' and passwords='$password'");
                              $num = mysqli_fetch_array($stmt);

                              if (!$num) {
                                  $errorReport = "Incorrect Username or password!.";
                              } else if (isset($num['activeStatus']) && (int)$num['activeStatus'] !== 1) {
                                  $errorReport = "Your account has been deactivated. Please contact the administrator.";
                              } else {
                                  // -----------------------------------------------------------------------
                                  // - Head office Account                                                 -
                                  // -----------------------------------------------------------------------
                                  if($num['wp_check']=="ho")
                                  {
                                      // ---------------------
                                      // - head office Admin -
                                      // ---------------------
                                      if($num>0 && $num['userStatus']=="admin")
                                      {
                                      $extra="ho/index.php";
                                      $_SESSION['hoadmin'] = $_POST['email'];
                                      $_SESSION['id'] = $num['id'];
                                      $host=$_SERVER['HTTP_HOST'];
                                      $uip=$_SERVER['REMOTE_ADDR'];
                                      $status=1;
                                      $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['hoadmin']."','$uip','$status')");
                                      $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                      header("location:http://$host$uri/$extra");
                                      exit();
                                      }
                                      // -------------------
                                      // - head offic user -
                                      // -------------------
                                      if($num>0 && $num['userStatus']=="user")
                                      {
                                      $extra="ho/indexhigher.php";
                                      $_SESSION['hoadmin']=$_POST['email'];
                                      $_SESSION['id']=$num['id'];
                                      $host=$_SERVER['HTTP_HOST'];
                                      $uip=$_SERVER['REMOTE_ADDR'];
                                      $status=1;
                                      $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['houadmin']."','$uip','$status')");
                                      $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                      header("location:http://$host$uri/$extra");
                                      exit();
                                      }

                                      // -------------------
                                      // - head offic directories -
                                      // -------------------
                                      if($num>0 && $num['userStatus']=="director")
                                      {
                                      $extra="ho/indexhigher.php";
                                      $_SESSION['hoadmin']=$_POST['email'];
                                      $_SESSION['id']=$num['id'];
                                      $host=$_SERVER['HTTP_HOST'];
                                      $uip=$_SERVER['REMOTE_ADDR'];
                                      $status=1;
                                      $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['houadmin']."','$uip','$status')");
                                      $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                      header("location:http://$host$uri/$extra");
                                      exit();
                                      }

                                       // -------------------
                                      // - head offic Sectors -
                                      // -------------------
                                      if($num>0 && $num['userStatus']=="sector")
                                      {
                                      $extra="ho/indexhigher.php";
                                      $_SESSION['hoadmin']=$_POST['email'];
                                      $_SESSION['id']=$num['id'];
                                      $host=$_SERVER['HTTP_HOST'];
                                      $uip=$_SERVER['REMOTE_ADDR'];
                                      $status=1;
                                      $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['houadmin']."','$uip','$status')");
                                      $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                      header("location:http://$host$uri/$extra");
                                      exit();
                                      }


                                       // -------------------
                                      // - head offic Commission -
                                      // -------------------
                                      if($num>0 && $num['userStatus']=="commission")
                                      {
                                      $extra="ho/indexhigher.php";
                                      $_SESSION['hoadmin']=$_POST['email'];
                                      $_SESSION['id']=$num['id'];
                                      $host=$_SERVER['HTTP_HOST'];
                                      $uip=$_SERVER['REMOTE_ADDR'];
                                      $status=1;
                                      $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['houadmin']."','$uip','$status')");
                                      $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                      header("location:http://$host$uri/$extra");
                                      exit();
                                      }
                                  }
                            
                                  // -----------------------------------------------------------------------
                                  // - Subcity Account                                                     -
                                  // -----------------------------------------------------------------------
                                else if($num['wp_check']=="sc")
                                {
                                    // -------------------
                                    // - Subcity Admin   -
                                    // -------------------
                                    if($num>0 && $num['userStatus']=="admin")
                                    {
                                    $extra="sc/index.php";
                                    $_SESSION['scadmin']=$_POST['email'];
                                    $_SESSION['id']=$num['id'];
                                    $host=$_SERVER['HTTP_HOST'];
                                    $uip=$_SERVER['REMOTE_ADDR'];
                                    $status=1;
                                    $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['scadmin']."','$uip','$status')");
                                    $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                    header("location:http://$host$uri/$extra");
                                    exit();
                                    }

                                    if($num>0 && $num['userStatus']=="user")
                                    {
                                    $extra="sc/index.php";
                                    $_SESSION['scadmin']=$_POST['email'];
                                    $_SESSION['id']=$num['id'];
                                    $host=$_SERVER['HTTP_HOST'];
                                    $uip=$_SERVER['REMOTE_ADDR'];
                                    $status=1;
                                    $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['scadmin']."','$uip','$status')");
                                    $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                    header("location:http://$host$uri/$extra");
                                    exit();
                                    }

                                  
                                   // - head offic directories -
                                      // -------------------
                                      if($num>0 && $num['userStatus']=="director")
                                      {
                                      $extra="sc/index.php";
                                      $_SESSION['scadmin']=$_POST['email'];
                                      $_SESSION['id']=$num['id'];
                                      $host=$_SERVER['HTTP_HOST'];
                                      $uip=$_SERVER['REMOTE_ADDR'];
                                      $status=1;
                                      $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['scadmin']."','$uip','$status')");
                                      $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                      header("location:http://$host$uri/$extra");
                                      exit();
                                      }

                                  }
                                  // -----------------------------------------------------------------------
                                  // - Woreda Account                                                      -
                                  // -----------------------------------------------------------------------
                                  else if($num['wp_check']=="wd")
                                  {
                                    
                                      // -------------------
                                      // - Woreda Admin    -
                                      // -------------------
                                      if($num>0 && $num['userStatus']=="admin" )
                                      {
                                      $extra="wd/index.php";
                                      $_SESSION['wadmin']=$_POST['email'];
                                      $_SESSION['id']=$num['id'];
                                      $host=$_SERVER['HTTP_HOST'];
                                      $uip=$_SERVER['REMOTE_ADDR'];
                                      $status=1;
                                      $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['wadmin']."','$uip','$status')");
                                      $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                      header("location:http://$host$uri/$extra");
                                      exit();
                                      }
                                      // -------------------
                                      // - Woreda user    -
                                      // -------------------
                                      if($num>0 && $num['userStatus']=="user" )
                                      {
                                      $extra="wd/index.php";
                                      $_SESSION['wadmin']=$_POST['email'];
                                      $_SESSION['id']=$num['id'];
                                      $host=$_SERVER['HTTP_HOST'];
                                      $uip=$_SERVER['REMOTE_ADDR'];
                                      $status=1;
                                      $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['wadmin']."','$uip','$status')");
                                      $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                      header("location:http://$host$uri/$extra");
                                      exit();
                                      }

                                      if($num>0 && $num['userStatus']=="director")
                                      {
                                      $extra="sc/index.php";
                                      $_SESSION['scadmin']=$_POST['email'];
                                      $_SESSION['id']=$num['id'];
                                      $host=$_SERVER['HTTP_HOST'];
                                      $uip=$_SERVER['REMOTE_ADDR'];
                                      $status=1;
                                      $log=mysqli_query($con,"insert into userlog(uid,username,userip,status) values('".$_SESSION['id']."','".$_SESSION['scadmin']."','$uip','$status')");
                                      $uri=rtrim(dirname($_SERVER['PHP_SELF']),'/\\');
                                      header("location:http://$host$uri/$extra");
                                      exit();
                                      }


                                    }

                                  else{
                                      $errorReport="Access denied: unrecognized account role or workplace configuration.";
                                  }
                              } // End activeStatus check
                              }
              
                    } 
                    else{
                      $errorReport="Please enter your username and password!";
                    }      
     }
  } 
  else{
    //$errorReport=" Are you HumanBeing!";
  }


 

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FUADIMS | Login</title>
<style>
/* Global font */
body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: #eaf4ee;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}

/* Container */
.login-box {
    display: flex;
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    max-width: 900px;
    width: 95%;
    flex-wrap: wrap;
    height: 570px; /* Ensure fixed height for full coverage */
}

/* Left side image */
/* .left {
    flex: 0 0 50%; 
    min-width: 0;
    background: #2f5d50;
    display: flex;
    align-items: stretch;
    justify-content: center;
    height: 100%; 
    position: relative;
    overflow: hidden;
}
.left img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
    vertical-align: bottom;
} */

    .left {
    flex: 0 0 50%; 
    min-width: 0;
    background: #2f5d50;
    display: flex;
    align-items: stretch;
    justify-content: center;
    height: 100%;
    position: relative;
    overflow: hidden;
    transition: opacity 0.3s ease;
}
.left video {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover; /* Ensures full coverage */
    object-position: center;
    display: block;
    z-index: 0;
    filter: brightness(0.85); /* optional: dark overlay for contrast */
}

/* Right side form */
.right {
    flex: 1;
    min-width: 300px;
    padding: 40px;
   /* Add a little top padding */
    display: flex;
    flex-direction: column;
    justify-content: center;
    text-align: center;
    margin: 10px 0 20px 0; 

}

/* Logo container */
.logo-box {
    position: relative;
    height: 80px;
    display: flex;
    justify-content: center;
    align-items: center;
    margin-bottom: 40px; /* Increase this value for more gap */
    overflow: visible;
    padding-top: 50px; /* less top padding */
}

/* Logo image */
.logo {
    width: 300px;
    height: 300px;
    object-fit: contain;
    position: absolute;
    top: 60%;
    transform: translateY(-60%);
}

/* Style for Sign In text
.right h2 {
    font-size: 32px;
    font-weight: 700;
    color: #40A516;
    margin: 10px 0 20px 0; 
    letter-spacing: 1px;
    text-transform: uppercase;
} */

/* Input styling */
.right input[type="email"], 
.right input[type="password"], 
.right input[type="text"] {
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid #ccc;
    margin-bottom: 14px;
    font-size: 14px;
    outline: none;
    width: 100%;
    transition: border 0.3s;
}
.right input:focus {
    border-color: #2f5d50;
    box-shadow: 0 0 0 2px rgba(47,93,80,0.2);
}

/* Captcha */
.captcha-container {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-bottom: 14px;
}
.captcha {
    width: 50%;
    background: #e6e600;
    text-align: center;
    font-size: 22px;
    font-weight: 700;
    border: 1px dashed #888;
    font-family: monospace;
    padding: 5px 0;
    border-radius: 6px;
}

/* Checkbox */
.checkbox {
    display: flex;
    align-items: center;
    font-size: 14px;
    margin-bottom: 16px;
    text-align: left;
}
.checkbox input {
    margin-right: 8px;
}

/* Button */
button {
    padding: 12px;
    background: #40A516;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    width: 100%;
    font-weight: 500;
    transition: background 0.3s;
}
button:hover {
    background: #24463e;
}

/* Alerts */
.alert {
    padding: 10px;
    margin-bottom: 15px;
    border-radius: 6px;
    font-size: 14px;
}
.alert-danger { background:#ffdddd; color:#900; }

/* Responsive */
@media(max-width: 768px) {
    .left {
        opacity: 0;
        visibility: hidden;
        position: absolute;
    }
}
</style>
</head>
<body>

<div class="login-box">
    <!-- <div class="left">
        <img src="assets/img/left.jpg" alt="Left Image">
    </div> -->
    <div class="left">
        <!-- Replace image with looping background video -->
        <video autoplay muted loop playsinline>
            <source src="assets/img/v.mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>
    </div>
    <div class="right">
        <!-- Logo just above Sign In -->
        <div class="logo-box">
            <img src="assets/img/image.png" alt="Logo" class="logo">
        </div>
        <!-- <h2>Sign In</h2> -->
       <div class="form">
        <?php if($errorReport){ echo "<div class='alert alert-danger'>$errorReport</div>"; } ?>
        
        <form method="post" action="">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" id="pass" placeholder="Password" required minlength="6">
            
            <div class="checkbox">
                <input type="checkbox" onclick="togglePassword()"> Show password
            </div>

            <div class="captcha-container">
                <input type="text" name="captcha" placeholder="Enter Captcha" required>
                <div class="captcha"><?php echo $rand; ?></div>
                <input type="hidden" name="captcha-rand" value="<?php echo $rand; ?>">
            </div>

            <button type="submit" name="submit">Sign In</button>
        </form>
        <p style="margin-top:10px;"><a href="forgot-password.php">I forgot my password</a></p>
        </div>
    </div>
</div>

<script>
function togglePassword(){
    var x = document.getElementById("pass");
    x.type = x.type === "password" ? "text" : "password";
}
</script>

</body>
</html>
