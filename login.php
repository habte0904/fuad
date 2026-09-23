<?php
include_once 'database/includes/config.php';
session_start();

if (isset($_POST['login'])) 
{
$username = trim($_POST['username']);  
$pwd = trim($_POST['password']);  
$username = stripcslashes($username);  
$pwd = stripcslashes($pwd);  
$username = mysqli_real_escape_string($dbcon, $username);  
$pwd = mysqli_real_escape_string($dbcon, $pwd);  

$captcha = $_POST['captcha'];
if($_SESSION['captcha'] != $captcha){
echo "<script>alert('Insert correct captcha');
location.replace('index.php')</script>";
}else{

$result = mysqli_query($dbcon, "SELECT * FROM assetusers WHERE asstusername = '".$username."'");
if ($row = mysqli_fetch_array($result))
{


if($row['status']=='on' and $row['userroletype']=='syadmin' and password_verify($pwd, $row['pwd']))
{
$_SESSION['kpadminserssession'] = $row['asstusername'];
header("Location:supperadminspage/home.php");
}
elseif($row['status']=='on' and $row['userroletype']=='orgadmins' and password_verify($pwd, $row['pwd']))
{
$_SESSION['kpadminserssession'] = $row['asstusername'];
header("Location:orgadminspage/home.php");
}
elseif ($row['status']=='on' and $row['userroletype']=='reportviwer' and password_verify($pwd, $row['pwd'])) 
{
$_SESSION['storesession'] = $row['asstusername'];
header("Location:haeadoaffice/home.php");
}
elseif($row['status']=='on' and $row['userroletype']=='pharmacy' and password_verify($pwd, $row['pwd']))
{
$_SESSION['storesession'] = $row['asstusername'];
header("Location:assetownerspage/home.php");
}
elseif($row['status']=='on' and $row['userroletype']=='card' and password_verify($pwd, $row['pwd']))
{
$_SESSION['storesession'] = $row['asstusername'];
header("Location:petientreg/home.php");
}
elseif($row['status']=='on' and $row['userroletype']=='clinicuser' and password_verify($pwd, $row['pwd']))
{
$_SESSION['kpadminserssession'] = $row['asstusername'];
header("Location:assetrequestissue/home.php");
}
elseif($row['status']=='on' and $row['userroletype']=='triage' and password_verify($pwd, $row['pwd']))
{
$_SESSION['kpadminserssession'] = $row['asstusername'];
header("Location:triage/home.php");
}
elseif($row['status']=='on' and $row['userroletype']=='labratory' and password_verify($pwd, $row['pwd']))
{
$_SESSION['kpadminserssession'] = $row['asstusername'];
header("Location:labratory/home.php");
}
else
{
echo "<script>alert('Insert correct user name and password!');location.replace('index.php')</script>";	
}
} 
else
{
echo "<script>alert('Insert correct username and password!');location.replace('index.php')</script>";	
}
}
}
?>


<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>CMIS</title>
<meta content='width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no' name='viewport'>
<link href="image/logo.png" rel="icon">
<!-- bootstrap 3.0.2 -->
<link href="css/boot.css" rel="stylesheet" type="text/css" />
<link href="css/dtboot.css" rel="stylesheet" type="text/css" />
<!-- font Awesome -->
<link href="css/font.css" rel="stylesheet" type="text/css" />
<!-- Ionicons -->

<link href="css/icons.css" rel="stylesheet" type="text/css" />
<!-- Theme style -->
<link href="css/main.css" rel="stylesheet" type="text/css" />

<link href="assets/css/style.css" rel="stylesheet">

</head>
<body>
<section id="hero"style="height: 100vh;margin: 0;">

<!-- Slide 1 -->
<div class="carousel-item active" style="background-image: url(assets/img/slide/slide-1.jpg)">
<div class="carousel-container">
<div class="container">

<div class="form-box" id="login-box">
<div class="header"style="height: 50px;">
<style>
.c{
width: 100%; 
font-family: Power Geez Unicode1;font-size:15px;color: #3f0000ff;font-weight: bold;

}
.blink-soft {
animation: blinker 7s linear infinite;
}
@keyframes blinker {
50% {
opacity: 0;
}
}
</style>
<div class="c">
<a href="index.php" class=" blink-soft"style="color: #0d0f19ff;font-size: 20Px;font-weight: bolder;">CMIS</a>  
</div>
</div>

<form action="" method="post" style="text-align: justify;">
<div class="body">
<div class="form-group">
<label> User Name</label>
<input type="text" name="username" class="form-control" placeholder="Enter User Name"required=""/>
</div>

<div class="form-group">
<label> Password</label>
<input type="password" name="password" class="form-control" placeholder="Enter Password"required="" minlength="6" id="myInput">
<input type="checkbox" onclick="myFunction()">Show Password
</div>   
<center> <img src="captcha.php" style="width: 70%;"/></center>

<div class="form-group">
<input type="text" class="form-control" name="captcha" required="required"placeholder="Enter the above number"/>
</div>    
<br/><br/>
</div>
<div class="footer">                                                               
<button type="submit" class="btn bg-blue btn-block"name="login" style="background-color: darkgray;">Login</button>  
<br/><br/>
</div>
<br/><br/>
</form>


</div>
</div>
</div>
</div>


</section><!-- End Hero -->

</body>
<script>

function myFunction() {
  var x = document.getElementById("myInput");
  if (x.type === "password") {
    x.type = "text";
  } else {
    x.type = "password";
  }
}
</script>
</html>